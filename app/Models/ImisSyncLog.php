<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImisSyncLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'sync_type',
        'user_id',
        'vacancy_id',
        'status',
        'details',
        'triggered_by',
        'error_message',
        'completed_at',
    ];

    protected $casts = [
        'details' => 'array',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }

    public static function log(
        string $syncType,
        string $status,
        array $details = [],
        ?string $triggeredBy = null,
        ?int $userId = null,
        ?int $vacancyId = null,
        ?string $errorMessage = null,
    ): self {
        return self::create([
            'sync_type' => $syncType,
            'user_id' => $userId,
            'vacancy_id' => $vacancyId,
            'status' => $status,
            'details' => $details ?: null,
            'triggered_by' => $triggeredBy,
            'error_message' => $errorMessage,
            'completed_at' => now(),
        ]);
    }
}
