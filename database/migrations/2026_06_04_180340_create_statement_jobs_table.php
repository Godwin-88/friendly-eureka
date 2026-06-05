<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('statement_jobs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('applicant_reference')->nullable(); // LMS loan app ID
            $table->string('file_name');
            $table->string('file_path'); // Encrypted storage path
            $table->enum('type', ['mpesa', 'bank', 'till_paybill', 'combined']);
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending');
            $table->json('result')->nullable(); // Final analysis payload
            $table->string('error_message')->nullable();
            $table->timestamps();
            
            $table->index(['client_id', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statement_jobs');
    }
};
