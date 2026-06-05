<?php

declare(strict_types=1);

namespace App\Connectors;

use App\Connectors\Contracts\ConnectorInterface;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

abstract class AbstractConnector implements ConnectorInterface
{
    protected Client $client;

    public function __construct(protected string $baseUrl, protected string $apiKey)
    {
        $this->client = new Client([
            'base_uri' => $this->baseUrl,
            'timeout' => $this->getTimeoutSeconds(),
            'headers' => [
                'Authorization' => "Bearer {$this->apiKey}",
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
            'http_errors' => false, // We handle errors manually for graceful degradation
        ]);
    }

    public function execute(array $payload): array
    {
        $attempts = 0;
        $maxRetries = $this->getRetries();

        while ($attempts <= $maxRetries) {
            try {
                $response = $this->callProvider($payload);
                return $this->normalizeResponse($response, $payload);
            } catch (GuzzleException $e) {
                $attempts++;
                if ($attempts > $maxRetries) {
                    Log::error("Connector {$this->getModuleCode()} failed after {$maxRetries} retries.", [
                        'error' => $e->getMessage(),
                        'code' => $e->getCode()
                    ]);
                    return $this->fallbackResponse($e);
                }
                // Exponential backoff (only in queue/sync context; we skip sleep in web request for performance)
            } catch (\Throwable $e) {
                 Log::error("Connector {$this->getModuleCode()} critical failure.", [
                    'error' => $e->getMessage(),
                    'code' => $e->getCode()
                ]);
                return $this->fallbackResponse(new \Exception($e->getMessage()));
            }
        }

        return $this->fallbackResponse(new \Exception('Unexpected connector failure'));
    }

    abstract protected function callProvider(array $payload): array;
    abstract protected function normalizeResponse(array $raw, array $payload): array;
    abstract protected function fallbackResponse(\Exception $e): array;
}
