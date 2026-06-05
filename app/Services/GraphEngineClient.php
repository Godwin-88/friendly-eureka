<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GraphEngineClient
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.graph_engine.url', 'http://localhost:8000');
    }

    public function getNetworkRiskScore(string $applicantToken): array
    {
        try {
            $response = Http::timeout(5)
                ->asJson()
                ->post("{$this->baseUrl}/v1/nrs/compute", [
                    'applicant_token' => $applicantToken
                ]);

            if ($response->successful()) {
                return $response->json();
            }

            Log::warning('Graph Engine NRS failed', ['status' => $response->status()]);
            return ['nrs' => 0, 'band' => 'UNKNOWN', 'components' => []];
            
        } catch (\Throwable $e) {
            Log::error('Graph Engine connection failed', ['error' => $e->getMessage()]);
            return ['nrs' => 0, 'band' => 'ERROR', 'components' => []];
        }
    }

    public function triggerNightlyPrecompute(): bool
    {
        try {
            $response = Http::timeout(300)->post("{$this->baseUrl}/v1/graph/precompute");
            return $response->successful();
        } catch (\Throwable $e) {
            Log::error('Graph Engine precompute failed', ['error' => $e->getMessage()]);
            return false;
        }
    }
}
