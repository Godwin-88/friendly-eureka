<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuditLogMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);

        $response = $next($request);

        $endTime = microtime(true);
        $responseTimeMs = (int)(($endTime - $startTime) * 1000);

        // Defer logging to after response is sent to not block the client
        app()->terminating(function () use ($request, $response, $responseTimeMs) {
            $this->logAudit($request, $response, $responseTimeMs);
        });

        return $response;
    }

    private function logAudit(Request $request, Response $response, int $responseTimeMs): void
    {
        try {
            $client = $request->user();
            if (!$client) return; // Skip if not authenticated

            $requestData = $request->all();
            $responseData = json_decode($response->getContent(), true) ?? [];

            // 1. KDPA Compliance: Strip/Mask PII before logging
            $sanitizedRequest = $this->maskPii($requestData);
            $sanitizedResponse = $this->maskPii($responseData);

            // 2. Create Log Entry
            $log = new AuditLog([
                'client_id' => $client->id,
                'endpoint' => $request->path(),
                'method' => $request->method(),
                'sanitized_request' => $sanitizedRequest,
                'sanitized_response' => $sanitizedResponse,
                'response_time_ms' => $responseTimeMs,
                'http_status' => $response->getStatusCode(),
            ]);

            // 3. Cryptographic Signing (Tamper-evident)
            $log->signature = $this->generateSignature($log);
            $log->save();

        } catch (\Exception $e) {
            Log::error('Audit Log Failed: ' . $e->getMessage());
        }
    }

    private function maskPii(array $data): array
    {
        $maskFields = ['national_id', 'id_number', 'msisdn', 'phone', 'passport_number', 'name'];
        
        foreach ($maskFields as $field) {
            if (isset($data[$field])) {
                $data[$field] = '***REDACTED***';
            }
        }
        
        // Recursively mask nested arrays
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->maskPii($value);
            }
        }

        return $data;
    }

    private function generateSignature(AuditLog $log): string
    {
        $payload = json_encode([
            $log->client_id,
            $log->endpoint,
            $log->method,
            json_encode($log->sanitized_request),
            json_encode($log->sanitized_response),
            $log->response_time_ms,
            $log->http_status,
            $log->logged_at,
        ]);

        return hash_hmac('sha256', $payload, config('app.audit_secret'));
    }
}