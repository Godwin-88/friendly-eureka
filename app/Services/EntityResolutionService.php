<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\Graph\GraphEntity;
use Illuminate\Support\Collection;

class EntityResolutionService
{
    protected Normalizer $normalizer;

    public function __construct()
    {
        $this->normalizer = new Normalizer();
    }

    /**
     * Resolves raw connector data into a list of Graph Entities.
     * 
     * @param Collection $connectorResults The output from Phase 2
     * @param string $tenantSecret The current client's HMAC key
     * @return Collection<GraphEntity>
     */
    public function resolve(Collection $connectorResults, string $tenantSecret): Collection
    {
        $entities = collect();

        // 1. Extract Primary Applicant Data from IPRS
        $iprs = $connectorResults->get('iprs');
        if ($iprs && $iprs['status'] === 'success') {
            // Note: The key in the connector response should match how the data is structured
            // Based on IprsConnector.php, 'data' contains the fields.
            $rawId = $iprs['data']['national_id'] ?? null;
            $rawName = $iprs['data']['full_name'] ?? null;
            
            try {
                if ($rawId) {
                    $cleanId = $this->normalizer->nationalId($rawId);
                    $idToken = TokenGenerator::generate($cleanId, $tenantSecret);

                    // Add Person Node
                    $entities->push(new GraphEntity(
                        label: 'Person',
                        uniqueKey: 'national_id_token',
                        uniqueValue: $idToken,
                        properties: [
                            'name_token' => $rawName ? TokenGenerator::generate($rawName, $tenantSecret) : null,
                            'iprs_verified' => true,
                            'last_updated' => now()->toISOString()
                        ]
                    ));
                }

            } catch (\InvalidArgumentException $e) {
                report($e);
            }
        }

        // 2. Extract Phone Data from SIM Swap
        $simSwap = $connectorResults->get('sim_swap');
        if ($simSwap && $simSwap['status'] === 'success') {
            // Check where MSISDN comes from. In the request it was 'applicant.msisdn'.
            // In the connector callProvider, it uses $payload['msisdn'].
            // We should ensure the connector returns the MSISDN it checked if we want it here.
            $rawMsisdn = $simSwap['data']['msisdn'] ?? null;
            
            try {
                if ($rawMsisdn) {
                    $cleanMsisdn = $this->normalizer->msisdn($rawMsisdn);
                    $phoneToken = TokenGenerator::generate($cleanMsisdn, $tenantSecret);

                    // Add Phone Node
                    $entities->push(new GraphEntity(
                        label: 'Phone',
                        uniqueKey: 'msisdn_token',
                        uniqueValue: $phoneToken,
                        properties: [
                            'carrier' => 'Safaricom',
                            'sim_swap_30d' => $simSwap['data']['swapped_last_30_days'] ?? false,
                            'last_seen' => now()->toISOString()
                        ]
                    ));
                }

            } catch (\InvalidArgumentException $e) {
                report($e);
            }
        }

        return $entities;
    }
}
