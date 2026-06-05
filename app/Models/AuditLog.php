<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'client_id',
        'endpoint',
        'method',
        'sanitized_request',
        'sanitized_response',
        'response_time_ms',
        'http_status',
        'signature',
    ];

    protected $casts = [
        'sanitized_request' => 'json',
        'sanitized_response' => 'json',
        'logged_at' => 'datetime',
    ];

    protected $attributes = [
        'logged_at' => 'now',
    ];
}
