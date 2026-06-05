<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatementJob extends Model
{
    use HasUuids;

    protected $fillable = [
        'id',
        'client_id',
        'applicant_reference',
        'file_name',
        'file_path',
        'type',
        'status',
        'result',
        'error_message',
    ];

    protected $casts = [
        'result' => 'json',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
