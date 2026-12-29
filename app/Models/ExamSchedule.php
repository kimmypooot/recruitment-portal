<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamSchedule extends Model
{
    protected $fillable = ['application_id', 'exam_type', 'scheduled_at', 'venue', 'notes'];

    // Office wall-clock time as typed. Sent without a zone, or browsers shift it by 8 hours.
    protected $casts = ['scheduled_at' => 'datetime:Y-m-d\TH:i:s', 'notified_at' => 'datetime'];

    protected static function booted(): void
    {
        // A notice already sent no longer matches a changed schedule.
        static::updating(function (ExamSchedule $schedule): void {
            if ($schedule->isDirty(['scheduled_at', 'venue', 'notes'])) {
                $schedule->notified_at = null;
            }
        });
    }

    public function application()
    {
        return $this->belongsTo(Application::class);
    }
}
