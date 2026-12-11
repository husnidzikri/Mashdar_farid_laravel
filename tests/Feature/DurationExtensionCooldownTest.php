<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DurationExtensionCooldownTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => false,
            ],
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role');
            $table->string('division')->nullable();
            $table->string('phone')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->string('category');
            $table->string('priority');
            $table->date('deadline');
            $table->unsignedBigInteger('supervisor_id');
            $table->string('duration_extension_status')->nullable();
            $table->date('duration_extension_requested_deadline')->nullable();
            $table->text('duration_extension_reason')->nullable();
            $table->text('duration_extension_rejection_reason')->nullable();
            $table->timestamp('duration_extension_rejected_at')->nullable();
            $table->unsignedBigInteger('duration_extension_requested_by')->nullable();
            $table->timestamps();
        });

        Schema::create('task_submissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('task_id');
            $table->unsignedBigInteger('intern_id');
            $table->string('status')->default('Belum Dikerjakan');
            $table->text('link_submission')->nullable();
            $table->text('notes')->nullable();
            $table->text('supervisor_feedback')->nullable();
            $table->timestamps();
        });

        $cooldownMigration = require base_path('database/migrations/2026_11_30_081000_add_per_intern_extension_cooldowns_to_task_submissions.php');
        $cooldownMigration->up();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        DB::purge('sqlite');

        parent::tearDown();
    }

    public function test_supervisor_rejection_starts_cooldown_and_backend_rejects_until_24_hours(): void
    {
        $supervisor = $this->createUser('supervisor');
        $intern = $this->createUser('intern');
        $task = $this->createTask($supervisor, 'Menunggu Persetujuan Durasi', $intern->id);
        $submission = $this->createSubmission($task, $intern);
        $rejectedAt = Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta');
        Carbon::setTestNow($rejectedAt);

        $this->actingAs($supervisor)
            ->post("/supervisor/tasks/{$task->id}/duration-extension", [
                'action' => 'reject',
                'rejection_reason' => 'Alasan penolakan pengujian.',
            ])
            ->assertRedirect('/supervisor/tasks');

        $submission->refresh();
        $this->assertSame('2026-11-30 08:00:00', $submission->duration_extension_rejected_at->format('Y-m-d H:i:s'));
        $this->assertSame('Alasan penolakan pengujian.', $submission->duration_extension_rejection_reason);
        $this->assertSame('2026-11-30 08:00:00', $task->fresh()->duration_extension_rejected_at->format('Y-m-d H:i:s'));

        Carbon::setTestNow($rejectedAt->copy()->addMinute());
        $this->actingAs($intern)->get('/intern/tasks')
            ->assertOk()
            ->assertSee('Pengajuan dapat dilakukan kembali dalam 23 jam 59 menit')
            ->assertSee('Alasan penolakan pengujian.')
            ->assertSee('disabled', false);

        Carbon::setTestNow($rejectedAt->copy()->addHours(24)->subSecond());
        $this->from('/intern/tasks')
            ->actingAs($intern)
            ->post("/intern/tasks/{$task->id}/duration-extension", [
                'requested_deadline' => '2026-12-20',
                'reason' => 'Pengajuan ulang sebelum cooldown berakhir.',
            ])
            ->assertRedirect('/intern/tasks')
            ->assertSessionHas('error');
        $this->assertSame('Perpanjangan Ditolak', $task->fresh()->duration_extension_status);

        Carbon::setTestNow($rejectedAt->copy()->addHours(24));
        $this->from('/intern/tasks')
            ->actingAs($intern)
            ->post("/intern/tasks/{$task->id}/duration-extension", [
                'requested_deadline' => '2026-12-20',
                'reason' => 'Pengajuan ulang setelah cooldown.',
            ])
            ->assertRedirect('/intern/tasks')
            ->assertSessionHas('success');
        $this->assertSame('Menunggu Persetujuan Durasi', $task->fresh()->duration_extension_status);

        $secondRejectionAt = $rejectedAt->copy()->addHours(25);
        Carbon::setTestNow($secondRejectionAt);
        $this->actingAs($supervisor)
            ->post("/supervisor/tasks/{$task->id}/duration-extension", [
                'action' => 'reject',
                'rejection_reason' => 'Penolakan kedua.',
            ])
            ->assertRedirect('/supervisor/tasks');
        $this->assertSame(
            $secondRejectionAt->format('Y-m-d H:i:s'),
            $submission->fresh()->duration_extension_rejected_at->format('Y-m-d H:i:s')
        );
    }

    public function test_cooldown_is_scoped_to_the_intern_and_task(): void
    {
        $supervisor = $this->createUser('supervisor');
        $intern = $this->createUser('intern');
        $otherIntern = $this->createUser('intern');
        $rejectedAt = Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta');
        Carbon::setTestNow($rejectedAt->copy()->addHour());

        $taskWithThisInternCooldown = $this->createTask($supervisor, 'Perpanjangan Ditolak', $intern->id);
        $this->createSubmission($taskWithThisInternCooldown, $intern, [
            'duration_extension_rejected_at' => $rejectedAt,
            'duration_extension_rejection_reason' => 'Tugas pertama ditolak.',
        ]);

        $taskRejectedForAnotherIntern = $this->createTask($supervisor, 'Perpanjangan Ditolak', $otherIntern->id);
        $this->createSubmission($taskRejectedForAnotherIntern, $otherIntern, [
            'duration_extension_rejected_at' => $rejectedAt,
            'duration_extension_rejection_reason' => 'Penolakan intern lain.',
        ]);
        $this->createSubmission($taskRejectedForAnotherIntern, $intern);

        $this->from('/intern/tasks')
            ->actingAs($intern)
            ->post("/intern/tasks/{$taskWithThisInternCooldown->id}/duration-extension", [
                'requested_deadline' => '2026-12-20',
                'reason' => 'Tidak boleh sebelum cooldown selesai.',
            ])
            ->assertRedirect('/intern/tasks')
            ->assertSessionHas('error');

        $this->from('/intern/tasks')
            ->actingAs($intern)
            ->post("/intern/tasks/{$taskRejectedForAnotherIntern->id}/duration-extension", [
                'requested_deadline' => '2026-12-20',
                'reason' => 'Intern ini belum pernah ditolak untuk tugas ini.',
            ])
            ->assertRedirect('/intern/tasks')
            ->assertSessionHas('success');

        $this->assertSame('Perpanjangan Ditolak', $taskWithThisInternCooldown->fresh()->duration_extension_status);
        $this->assertSame('Menunggu Persetujuan Durasi', $taskRejectedForAnotherIntern->fresh()->duration_extension_status);
    }

    public function test_migration_backfills_the_latest_rejection_to_its_intern_assignment(): void
    {
        $migrationPath = base_path('database/migrations/2026_11_30_081000_add_per_intern_extension_cooldowns_to_task_submissions.php');
        (require $migrationPath)->down();

        $supervisor = $this->createUser('supervisor');
        $intern = $this->createUser('intern');
        $task = $this->createTask($supervisor, 'Perpanjangan Ditolak', $intern->id);
        $rejectedAt = Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta');
        $task->update([
            'duration_extension_rejected_at' => $rejectedAt,
            'duration_extension_rejection_reason' => 'Penolakan sebelum migrasi.',
        ]);
        $submission = $this->createSubmission($task, $intern);

        (require $migrationPath)->up();
        $submission->refresh();

        $this->assertSame(
            $rejectedAt->format('Y-m-d H:i:s'),
            $submission->duration_extension_rejected_at->format('Y-m-d H:i:s')
        );
        $this->assertSame('Penolakan sebelum migrasi.', $submission->duration_extension_rejection_reason);
    }

    private function createUser(string $role): User
    {
        static $userIndex = 0;
        $userIndex++;

        return User::create([
            'name' => ucfirst($role) . ' ' . $userIndex,
            'email' => $role . $userIndex . '@example.test',
            'password' => 'password',
            'role' => $role,
        ]);
    }

    private function createTask(User $supervisor, string $extensionStatus, int $requesterId): Task
    {
        return Task::create([
            'title' => 'Tugas pengujian cooldown',
            'description' => 'Deskripsi tugas.',
            'category' => 'Coding',
            'priority' => 'Sedang',
            'deadline' => '2026-12-10',
            'supervisor_id' => $supervisor->id,
            'duration_extension_status' => $extensionStatus,
            'duration_extension_requested_deadline' => '2026-12-20',
            'duration_extension_reason' => 'Alasan pengajuan.',
            'duration_extension_rejection_reason' => 'Alasan penolakan.',
            'duration_extension_requested_by' => $requesterId,
        ]);
    }

    private function createSubmission(Task $task, User $intern, array $attributes = []): TaskSubmission
    {
        return TaskSubmission::create(array_merge([
            'task_id' => $task->id,
            'intern_id' => $intern->id,
            'status' => 'Dalam Proses',
        ], $attributes));
    }
}
