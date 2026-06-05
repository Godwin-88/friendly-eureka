<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

class VerifyResponseData extends Data
{
    public function __construct(
        public string $request_id,
        public string $status, // 'success', 'partial', 'failed'
        public int $processing_time_ms,
        public array $modules, // e.g., ['iprs', 'crb', 'sim_swap']
        public ?NetworkRiskScoreData $network_risk_score = null,
        public array $fraud_signals = [],
        public string $message = 'Verification completed successfully'
    ) {}
}

class NetworkRiskScoreData extends Data
{
    public function __construct(
        public int $score, // 0-100
        public string $band, // 'CLEAN', 'LOW', 'MODERATE', 'HIGH', 'CRITICAL'
        public array $contributing_factors = [] // e.g., ['Direct connection to confirmed bad actor']
    ) {}
}