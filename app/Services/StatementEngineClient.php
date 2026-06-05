<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;

class StatementEngineClient
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.statement_engine.url', 'http://localhost:8001');
    }

    public function processStatement(array $payload): \Illuminate\Http\Client\Response
    {
        return Http::timeout(10)
            ->asJson()
            ->post("{$this->baseUrl}/v1/process", $payload);
    }
}
