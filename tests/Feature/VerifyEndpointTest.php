<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class VerifyEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_verify_with_nrs()
    {
        // 1. Create Client
        $client = Client::factory()->create([
            'tokenization_secret' => 'test-secret'
        ]);
        Passport::actingAs($client, ['*']);

        // 2. Mock Connector Orchestrator
        $this->mock(\App\Services\ConnectorOrchestrator::class, function ($mock) {
            $mock->shouldReceive('run')->once()->andReturn(collect([
                'iprs' => [
                    'module' => 'iprs',
                    'status' => 'success', 
                    'data' => [
                        'national_id' => '12345678',
                        'full_name' => 'JOHN DOE',
                        'verified' => true
                    ],
                    'source' => 'IPRS'
                ],
                'sim_swap' => [
                    'module' => 'sim_swap',
                    'status' => 'success', 
                    'data' => [
                        'msisdn' => '+254712345678',
                        'risk_flag' => 'LOW'
                    ],
                    'source' => 'Safaricom SIM Swap'
                ]
            ]));
        });

        // 3. Mock Graph Engine
        $this->mock(\App\Services\GraphEngineClient::class, function ($mock) {
            $mock->shouldReceive('getNetworkRiskScore')->once()->andReturn([
                'nrs' => 15,
                'band' => 'CLEAN',
                'components' => []
            ]);
        });

        // 4. Call Endpoint
        $this->withoutExceptionHandling();
        $response = $this->postJson('/api/v1/verify', [
            'applicant' => ['national_id' => '12345678', 'msisdn' => '+254712345678'],
            'modules' => ['iprs', 'sim_swap'],
            'consent_given' => true
        ]);

        // 5. Assertions
        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'request_id',
                     'status',
                     'processing_time_ms',
                     'modules',
                     'network_risk_score' => ['score', 'band', 'contributing_factors'],
                     'fraud_signals',
                     'message'
                 ])
                 ->assertJsonPath('network_risk_score.band', 'CLEAN')
                 ->assertJsonPath('status', 'success');
    }
}
