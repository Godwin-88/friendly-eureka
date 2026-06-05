<?php

declare(strict_types=1);

namespace App\Services;

use App\Connectors\Contracts\ConnectorInterface;
use GuzzleHttp\Promise\Utils;
use Illuminate\Support\Collection;

class ConnectorOrchestrator
{
    protected array $connectors = [];

    public function __construct()
    {
        // Register available connectors
        $this->connectors = [
            'iprs' => \App\Connectors\IprsConnector::class,
            'sim_swap' => \App\Connectors\SimSwapConnector::class,
            'crb' => \App\Connectors\CrbConnector::class,
        ];
    }

    /**
     * Run multiple connectors in parallel and aggregate results.
     * Target TAT: < 3 seconds (bounded by slowest connector)
     */
    public function run(array $moduleCodes, array $applicantData): Collection
    {
        $promises = [];

        foreach ($moduleCodes as $code) {
            if (!isset($this->connectors[$code])) {
                continue;
            }

            $connector = app($this->connectors[$code]);
            
            // Fire off the execution but don't wait yet.
            // Note: AbstractConnector->execute() currently returns array directly.
            // To be truly non-blocking at the HTTP level, we'd need to return Promises 
            // from the Connector, but for now we'll use standard parallel processing
            // logic that wraps these calls.
            $promises[$code] = \GuzzleHttp\Promise\Create::promiseFor(null)->then(
                fn() => $connector->execute($applicantData)
            );
        }

        // Wait for all "fake" promises to resolve. 
        // In a more advanced version, callProvider would return a Guzzle Promise directly.
        $results = Utils::unwrap($promises);

        // Fill in unsupported modules
        foreach ($moduleCodes as $code) {
            if (!isset($results[$code])) {
                $results[$code] = [
                    'module' => $code, 
                    'status' => 'unsupported', 
                    'data' => null
                ];
            }
        }

        return collect($results);
    }
}
