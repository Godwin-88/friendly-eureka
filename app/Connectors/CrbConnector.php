<?php

declare(strict_types=1);

namespace App\Connectors;

class CrbConnector extends AbstractConnector
{
    public function __construct()
    {
        parent::__construct('https://api.metropol.co.ke/v2/', env('METROPOL_API_KEY', 'mock_key'));
    }

    public function getModuleCode(): string { return 'crb'; }
    public function getTimeoutSeconds(): int { return 8; } // Spec: <8s
    public function getRetries(): int { return 2; }

    protected function callProvider(array $payload): array
    {
        $response = $this->client->post('credit_report', ['json' => ['id_number' => $payload['national_id'] ?? '']]);
        return json_decode($response->getBody()->getContents(), true) ?? [];
    }

    protected function normalizeResponse(array $raw, array $payload): array
    {
        return [
            'module' => 'crb',
            'status' => ($raw['found'] ?? false) ? 'success' : 'not_found',
            'data' => [
                'national_id' => $payload['national_id'] ?? null,
                'credit_score' => $raw['score'] ?? null,
                'npl_history' => $raw['npl_flags'] ?? [],
                'active_facilities' => $raw['active_loans'] ?? 0,
                'days_past_due' => $raw['dpd'] ?? 0,
                'listed' => $raw['blacklisted'] ?? false,
            ],
            'source' => 'Metropol CRB',
        ];
    }

    protected function fallbackResponse(\Exception $e): array
    {
        return [
            'module' => 'crb',
            'status' => 'timeout_or_error',
            'data' => null,
            'error' => $e->getMessage(),
            'source' => 'Metropol CRB',
        ];
    }
}
