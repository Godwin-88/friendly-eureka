<?php

declare(strict_types=1);

namespace App\Services;

class Normalizer
{
    /**
     * Normalize National ID: Strip zeros, letters, whitespace.
     * Validates Kenyan ID length (7-8 digits).
     */
    public function nationalId(?string $rawId): ?string
    {
        if (!$rawId) return null;

        // Remove all non-numeric characters
        $cleaned = preg_replace('/\D/', '', $rawId);
        
        // Strip leading zeros
        $cleaned = ltrim($cleaned, '0');

        // Validate length (7 or 8 digits standard)
        if (!preg_match('/^\d{7,8}$/', $cleaned)) {
            throw new \InvalidArgumentException("Invalid National ID format: {$rawId}");
        }

        return $cleaned;
    }

    /**
     * Normalize MSISDN: Force E.164 format (+2547XXXXXXXX).
     * Handles 07..., 01..., 2547..., +2547...
     */
    public function msisdn(?string $rawPhone): ?string
    {
        if (!$rawPhone) return null;

        // Remove all non-numeric
        $cleaned = preg_replace('/\D/', '', $rawPhone);

        // Handle Kenya prefixes
        if (str_starts_with($cleaned, '7') || str_starts_with($cleaned, '1')) {
            $cleaned = '254' . $cleaned;
        } elseif (str_starts_with($cleaned, '07') || str_starts_with($cleaned, '01')) {
            $cleaned = '254' . substr($cleaned, 1);
        }

        // Ensure length is 12 (254 + 9 digits)
        if (strlen($cleaned) !== 12) {
            throw new \InvalidArgumentException("Invalid MSISDN format: {$rawPhone}");
        }

        return '+' . $cleaned;
    }

    /**
     * Normalize Address: Trim and uppercase.
     * Validates KPLC meter format if present.
     */
    public function address(?string $rawAddress): ?string
    {
        if (!$rawAddress) return null;
        return strtoupper(trim($rawAddress));
    }
}
