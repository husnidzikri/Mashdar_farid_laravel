<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaskSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'task_id',
        'intern_id',
        'link_submission',
        'notes',
        'status',
        'supervisor_feedback',
        'duration_extension_rejected_at',
        'duration_extension_rejection_reason',
    ];

    protected $casts = [
        'duration_extension_rejected_at' => 'datetime',
    ];

    public function durationExtensionCooldownEndsAt(): ?Carbon
    {
        return $this->duration_extension_rejected_at?->copy()->addHours(24);
    }

    public function isDurationExtensionCooldownActive(?Carbon $now = null): bool
    {
        $cooldownEndsAt = $this->durationExtensionCooldownEndsAt();

        return $cooldownEndsAt !== null
            && ($now ?? Carbon::now('Asia/Jakarta'))->lt($cooldownEndsAt);
    }

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function intern()
    {
        return $this->belongsTo(User::class, 'intern_id');
    }
}
