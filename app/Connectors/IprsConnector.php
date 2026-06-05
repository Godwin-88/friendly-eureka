<?php

declare(strict_types=1);

namespace App\Connectors;

class IprsConnector extends AbstractConnector
{
    public function __construct()
    {
        // Swap with real IPRS base URL & env key later
        parent::__construct('https://api.iprs.go.ke/v1/', env('IPRS_API_KEY', 'mock_key'));
    }

    public function getModuleCode(): string { return 'iprs'; }
    public function getTimeoutSeconds(): int { return 5; } // Spec: <5s
    public function getRetries(): int { return 2; }

    protected function callProvider(array $payload): array
    {
        $response = $this->client->post('validate', ['json' => ['id_number' => $payload['national_id'] ?? '']]);
        return json_decode($response->getBody()->getContents(), true) ?? [];
    }

    protected function normalizeResponse(array $raw, array $payload): array
    {
        return [
            'module' => 'iprs',
            'status' => ($raw['success'] ?? false) ? 'success' : 'failed',
            'data' => [
                'national_id' => $payload['national_id'] ?? null,
                'full_name' => $raw['name'] ?? null,
                'dob' => $raw['dob'] ?? null,
                'gender' => $raw['gender'] ?? null,
                'id_series' => $raw['id_series'] ?? null,
                'verified' => $raw['success'] ?? false,
            ],
            'source' => 'IPRS',
        ];
    }

    protected function fallbackResponse(\Exception $e): array
    {
        return [
            'module' => 'iprs',
            'status' => 'timeout_or_error',
            'data' => null,
            'error' => $e->getMessage(),
            'source' => 'IPRS',
        ];
    }
}
