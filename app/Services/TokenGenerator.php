<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Config;

class TokenGenerator
{
    /**
     * Generates a deterministic HMAC-SHA256 token for graph ingestion.
     * 
     * @param string $value The raw value (e.g., national_id, msisdn)
     * @param string $tenantSecret The institution-specific secret key
     * @return string The hashed token
     */
    public static function generate(string $value, string $tenantSecret): string
    {
        $salt = Config::get('app.graph_salt', 'default-fallback-salt');
        
        // Combine tenant secret and platform salt
        $key = $tenantSecret . $salt;
        
        // Generate HMAC-SHA256
        return hash_hmac('sha256', trim($value), $key);
    }

    /**
     * Generates a composite token for complex entities (e.g., Device Fingerprint)
     */
    public static function generateComposite(array $values, string $tenantSecret): string
    {
        // Sort keys to ensure deterministic order regardless of input array order
        ksort($values);
        $payload = json_encode(array_filter($values, fn($v) => $v !== null));
        return self::generate($payload, $tenantSecret);
    }
}
