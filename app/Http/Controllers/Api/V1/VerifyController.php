<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Data\NetworkRiskScoreData;
use App\Data\VerifyResponseData;
use App\Services\ConnectorOrchestrator;
use App\Services\EntityResolutionService;
use App\Services\GraphEngineClient;
use App\Services\TokenGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class VerifyController extends Controller
{
    public function __construct(
        protected ConnectorOrchestrator $orchestrator,
        protected EntityResolutionService $resolver,
        protected GraphEngineClient $graphEngine
    ) {}

    public function verify(Request $request): JsonResponse
    {
        $requestId = (string) Str::uuid();
        $startTime = microtime(true);

        // 1. Validate
        $validated = $request->validate([
            'applicant' => ['required', 'array', 'min:1'],
            'applicant.national_id' => ['required', 'string', 'regex:/^[0-9]{7,8}$/'],
            'applicant.msisdn' => ['required', 'string', 'regex:/^\+?[0-9]{10,13}$/'],
            'modules' => ['required', 'array', 'min:1'],
            'modules.*' => 'string|in:iprs,crb,sim_swap,pep,kra_pin',
            'consent_given' => ['required', 'boolean', 'accepted'],
        ]);

        try {
            // 2. Run Parallel Connectors (Phase 2)
            $connectorResults = $this->orchestrator->run(
                $validated['modules'],
                $validated['applicant']
            );

            // 3. Entity Resolution & Tokenization (Phase 3)
            $tenantSecret = $request->user()?->tokenization_secret ?? config('app.key');
            $graphEntities = $this->resolver->resolve($connectorResults, $tenantSecret);
            
            // Extract the primary applicant token for Graph query
            $applicantToken = $graphEntities
                ->first(fn($e) => $e->label === 'Person')?->uniqueValue 
                ?? TokenGenerator::generate($validated['applicant']['national_id'], $tenantSecret);

            // 4. Get Network Risk Score from Python Engine (Phase 4)
            $nrsResponse = $this->graphEngine->getNetworkRiskScore($applicantToken);

            // 5. Assemble Response
            $endTime = microtime(true);
            $processingTimeMs = (int)(($endTime - $startTime) * 1000);

            // Determine overall status
            $failedModules = $connectorResults->filter(fn($r) => str_contains((string)($r['status'] ?? ''), 'error') || ($r['status'] ?? '') === 'failed');
            $overallStatus = $failedModules->isEmpty() ? 'success' : ($failedModules->count() < count($validated['modules']) ? 'partial' : 'failed');

            return response()->json(new VerifyResponseData(
                request_id: $requestId,
                status: $overallStatus,
                processing_time_ms: $processingTimeMs,
                modules: $connectorResults->values()->toArray(),
                network_risk_score: new NetworkRiskScoreData(
                    score: $nrsResponse['nrs'] ?? 0,
                    band: $nrsResponse['band'] ?? 'UNKNOWN',
                    contributing_factors: $nrsResponse['components'] ?? []
                ),
                fraud_signals: $this->extractFraudSignals($connectorResults),
                message: 'Verification completed successfully'
            ), 200);

        } catch (\Throwable $e) {
            Log::error("Verify failed: {$e->getMessage()}");
            return response()->json([
                'status' => 'error',
                'message' => 'Internal processing error',
                'request_id' => $requestId
            ], 500);
        }
    }

    protected function extractFraudSignals($results): array
    {
        $signals = [];
        if (($results->get('sim_swap')['data']['risk_flag'] ?? '') === 'HIGH') {
            $signals[] = 'SIM_SWAP_DETECTED';
        }
        if ($results->get('crb')['data']['listed'] ?? false) {
            $signals[] = 'CRB_LISTED';
        }
        return $signals;
    }

    public function getStatus(string $id): array
    {
        return ['request_id' => $id, 'status' => 'not_implemented'];
    }

    public function getGraphScore(string $applicantId): array
    {
        return ['applicant_id' => $applicantId, 'status' => 'not_implemented'];
    }
}
