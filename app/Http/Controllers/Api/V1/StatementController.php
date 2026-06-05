<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Jobs\ProcessStatementJob;
use App\Models\StatementJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class StatementController extends Controller
{
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:pdf|max:10240', // 10MB max
            'type' => 'required|in:mpesa,bank,till_paybill,combined',
            'applicant_reference' => 'nullable|string',
        ]);

        $file = $request->file('file');
        $fileName = Str::uuid() . '.pdf';
        
        // Store on secure disk
        $path = $file->storeAs('statements', $fileName, 'secure');

        $job = StatementJob::create([
            'id' => (string) Str::uuid(),
            'client_id' => $request->user()?->id ?? Client::first()?->id, // Fallback for dev
            'applicant_reference' => $request->applicant_reference,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'type' => $request->type,
            'status' => 'pending',
        ]);

        // Dispatch to queue
        ProcessStatementJob::dispatch($job);

        return response()->json([
            'job_id' => $job->id,
            'status' => 'pending',
            'message' => 'Statement upload accepted. Processing asynchronously.',
            'poll_url' => route('statement.status', ['jobId' => $job->id]),
        ], 202);
    }

    public function status(string $jobId): JsonResponse
    {
        $job = StatementJob::where('id', $jobId)->firstOrFail();
        
        return response()->json([
            'job_id' => $job->id,
            'status' => $job->status,
            'result' => $job->result,
            'error' => $job->error_message,
        ]);
    }

    public function handleWebhook(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'job_id' => 'required|uuid',
            'status' => 'required|in:completed,failed',
            'result' => 'nullable|array',
            'error' => 'nullable|string',
        ]);

        $job = StatementJob::where('id', $validated['job_id'])->firstOrFail();
        $job->update([
            'status' => $validated['status'],
            'result' => $validated['result'] ?? null,
            'error_message' => $validated['error'] ?? null,
        ]);

        return response()->json(['received' => true]);
    }
}
