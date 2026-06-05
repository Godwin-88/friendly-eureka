<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('endpoint'); // e.g., "/v1/verify"
            $table->string('method');    // e.g., "POST"
            $table->json('sanitized_request'); // PII stripped
            $table->json('sanitized_response'); // PII stripped
            $table->integer('response_time_ms');
            $table->integer('http_status');
            $table->string('signature'); // HMAC-SHA256 of the log entry for immutability
            $table->timestamp('logged_at')->useCurrent();
            
            $table->index(['client_id', 'logged_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};