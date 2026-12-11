<?php

namespace Tests\Unit;

use App\Models\TaskSubmission;
use Carbon\Carbon;
use Tests\TestCase;

class TaskSubmissionCooldownTest extends TestCase
{
    public function test_cooldown_last_for_exactly_24_hours_after_rejection(): void
    {
        $submission = new TaskSubmission();
        $rejectedAt = Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta');
        $submission->duration_extension_rejected_at = $rejectedAt;

        $this->assertTrue($submission->isDurationExtensionCooldownActive(
            Carbon::parse('2026-12-01 07:59:59', 'Asia/Jakarta')
        ));
        $this->assertFalse($submission->isDurationExtensionCooldownActive(
            Carbon::parse('2026-12-01 08:00:00', 'Asia/Jakarta')
        ));
        $this->assertSame(
            '2026-12-01 08:00:00',
            $submission->durationExtensionCooldownEndsAt()?->format('Y-m-d H:i:s')
        );
    }

    public function test_cooldown_is_independent_for_each_task_submission(): void
    {
        $rejectedSubmission = new TaskSubmission();
        $rejectedSubmission->duration_extension_rejected_at = Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta');
        $otherTaskSubmission = new TaskSubmission();

        $now = Carbon::parse('2026-11-30 09:00:00', 'Asia/Jakarta');

        $this->assertTrue($rejectedSubmission->isDurationExtensionCooldownActive($now));
        $this->assertFalse($otherTaskSubmission->isDurationExtensionCooldownActive($now));
    }
}
