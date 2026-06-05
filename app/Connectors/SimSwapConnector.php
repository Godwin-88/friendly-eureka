<?php

declare(strict_types=1);

namespace App\Connectors;

class SimSwapConnector extends AbstractConnector
{
    public function __construct()
    {
        parent::__construct('https://api.safaricom.co.ke/v1/', env('SAFARICOM_API_KEY', 'mock_key'));
    }

    public function getModuleCode(): string { return 'sim_swap'; }
    public function getTimeoutSeconds(): int { return 4; } // Spec: <4s
    public function getRetries(): int { return 1; }

    protected function callProvider(array $payload): array
    {
        $response = $this->client->post('simswap/check', ['json' => ['msisdn' => $payload['msisdn'] ?? '']]);
        return json_decode($response->getBody()->getContents(), true) ?? [];
    }

    protected function normalizeResponse(array $raw, array $payload): array
    {
        return [
            'module' => 'sim_swap',
            'status' => 'success',
            'data' => [
                'msisdn' => $payload['msisdn'] ?? null,
                'swapped_last_30_days' => $raw['swapped_30d'] ?? false,
                'swapped_last_60_days' => $raw['swapped_60d'] ?? false,
                'swapped_last_90_days' => $raw['swapped_90d'] ?? false,
                'risk_flag' => ($raw['swapped_30d'] ?? false) ? 'HIGH' : 'LOW',
            ],
            'source' => 'Safaricom SIM Swap',
        ];
    }

    protected function fallbackResponse(\Exception $e): array
    {
        return [
            'module' => 'sim_swap',
            'status' => 'timeout_or_error',
            'data' => ['risk_flag' => 'UNKNOWN'],
            'error' => $e->getMessage(),
            'source' => 'Safaricom SIM Swap',
        ];
    }
}
