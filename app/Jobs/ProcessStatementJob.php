<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\StatementJob;
use App\Services\StatementEngineClient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProcessStatementJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 180; // 3 minutes max per spec
    public $tries = 2;

    public function __construct(public StatementJob $statementJob) {}

    public function handle(StatementEngineClient $engine): void
    {
        try {
            $this->statementJob->update(['status' => 'processing']);
            
            $response = $engine->processStatement([
                'job_id' => $this->statementJob->id,
                'file_path' => Storage::disk('secure')->path($this->statementJob->file_path),
                'type' => $this->statementJob->type,
                'webhook_url' => route('webhooks.statement-complete'),
            ]);

            if ($response->successful()) {
                // The actual result will come via webhook, but we log the acceptance
                Log::info('Statement processing initiated', ['job_id' => $this->statementJob->id]);
            } else {
                throw new \Exception($response->body());
            }
        } catch (\Throwable $e) {
            Log::error('Statement processing failed', ['job_id' => $this->statementJob->id, 'error' => $e->getMessage()]);
            $this->statementJob->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
            $this->fail($e);
        }
    }
}
