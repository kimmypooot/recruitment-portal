<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InterviewSchedule extends Model
{
    protected $fillable = ['application_id', 'scheduled_at', 'venue', 'notes'];

    // Office wall-clock time as typed. Sent without a zone, or browsers shift it by 8 hours.
    protected $casts = ['scheduled_at' => 'datetime:Y-m-d\TH:i:s'];

    public function application()
    {
        return $this->belongsTo(Application::class);
    }
}
