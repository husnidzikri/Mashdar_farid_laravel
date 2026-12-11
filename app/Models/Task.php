<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'category',
        'priority',
        'deadline',
        'supervisor_id',
        'duration_extension_status',
        'duration_extension_requested_deadline',
        'duration_extension_reason',
        'duration_extension_rejection_reason',
        'duration_extension_rejected_at',
        'duration_extension_requested_by',
    ];

    protected $casts = [
        'deadline' => 'date',
        'duration_extension_requested_deadline' => 'date',
        'duration_extension_rejected_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (Task $task) {
            if ($task->deadline) {
                $task->priority = static::priorityForDuration($task->durationInDays());
            }
        });
    }

    public static function priorityForDuration(int $days): string
    {
        return match (true) {
            $days <= 14 => 'Tinggi',
            $days <= 30 => 'Sedang',
            default => 'Rendah',
        };
    }

    public function durationInDays(): int
    {
        $start = $this->created_at
            ? Carbon::parse($this->created_at)->startOfDay()
            : Carbon::now('Asia/Jakarta')->startOfDay();

        return max(0, $start->diffInDays(Carbon::parse($this->deadline)->startOfDay()));
    }

    public function durationLabel(): string
    {
        if (! $this->deadline) {
            return '-';
        }

        $start = $this->created_at ? Carbon::parse($this->created_at) : Carbon::now('Asia/Jakarta');
        $deadline = Carbon::parse($this->deadline);
        $range = $start->isSameYear($deadline)
            ? $start->format('d M') . ' - ' . $deadline->format('d M')
            : $start->format('d M Y') . ' - ' . $deadline->format('d M Y');

        return $range . ' (' . $this->durationInDays() . ' hari)';
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function durationExtensionRequester()
    {
        return $this->belongsTo(User::class, 'duration_extension_requested_by');
    }

    public function submissions()
    {
        return $this->hasMany(TaskSubmission::class);
    }

    public function assignedUsers()
    {
        return $this->belongsToMany(User::class, 'task_submissions')->withPivot('status', 'progress', 'work_link', 'notes', 'supervisor_comment');
    }
}
