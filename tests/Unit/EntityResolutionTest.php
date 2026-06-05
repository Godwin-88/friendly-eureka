<?php

namespace Tests\Unit;

use App\Services\Normalizer;
use App\Services\TokenGenerator;
use Tests\TestCase;

class EntityResolutionTest extends TestCase
{
    public function test_national_id_normalization(): void
    {
        $normalizer = new Normalizer();

        // Strip leading zeros and whitespace
        $this->assertEquals('12345678', $normalizer->nationalId(' 0012345678 '));
        $this->assertEquals('12345678', $normalizer->nationalId('12345678'));
        
        // Remove letters
        $this->assertEquals('12345678', $normalizer->nationalId('123-45-678A'));

        // Throw on invalid length
        $this->expectException(\InvalidArgumentException::class);
        $normalizer->nationalId('123');
    }

    public function test_msisdn_normalization(): void
    {
        $normalizer = new Normalizer();

        // Convert 07... to +2547...
        $this->assertEquals('+254712345678', $normalizer->msisdn('0712345678'));
        $this->assertEquals('+254712345678', $normalizer->msisdn('712345678'));
        
        // Already formatted
        $this->assertEquals('+254712345678', $normalizer->msisdn('+254712345678'));

        // Throw on invalid length
        $this->expectException(\InvalidArgumentException::class);
        $normalizer->msisdn('123');
    }

    public function test_deterministic_tokenization(): void
    {
        $token1 = TokenGenerator::generate('254712345678', 'secret-key-1');
        $token2 = TokenGenerator::generate('254712345678', 'secret-key-1');

        // Same input + same key = same token
        $this->assertEquals($token1, $token2);
        $this->assertEquals(64, strlen($token1)); // SHA256 length
    }

    public function test_different_keys_produce_different_tokens(): void
    {
        $token1 = TokenGenerator::generate('254712345678', 'secret-key-1');
        $token2 = TokenGenerator::generate('254712345678', 'secret-key-2');

        // Different key = different token (privacy preservation)
        $this->assertNotEquals($token1, $token2);
    }
}
