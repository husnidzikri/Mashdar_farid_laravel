<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TaskRecapAllInternsTest extends TestCase
{
    private int $userIndex = 0;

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
            $table->timestamps();
        });

        Schema::create('task_submissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('task_id');
            $table->unsignedBigInteger('intern_id');
            $table->string('status')->default('Belum Dikerjakan');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');

        parent::tearDown();
    }

    public function test_all_interns_and_status_filter_are_applied_to_rows_and_summaries(): void
    {
        $supervisor = $this->createUser('Supervisor', 'supervisor');
        $firstIntern = $this->createUser('Intern Satu', 'intern', 'Coding');
        $secondIntern = $this->createUser('Intern Dua', 'intern', 'Design');
        $this->createSubmission($supervisor, $firstIntern, 'Tugas selesai', 'Disetujui');
        $this->createSubmission($supervisor, $secondIntern, 'Tugas menunggu', 'Menunggu Review');

        $this->actingAs($supervisor)
            ->get(route('supervisor.task-recap'))
            ->assertOk()
            ->assertViewHas('isAllInterns', true)
            ->assertSee('Semua Intern')
            ->assertSee('Semua Bidang')
            ->assertSee('>Intern</th>', false)
            ->assertSee('Intern Satu')
            ->assertSee('Intern Dua')
            ->assertSee('Tugas selesai')
            ->assertSee('Tugas menunggu');

        $this->actingAs($supervisor)
            ->get(route('supervisor.task-recap', ['intern_id' => 'all', 'status' => 'approved']))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary) => $summary['total'] === 1
                && $summary['approved'] === 1
                && $summary['review'] === 0)
            ->assertSee('Intern Satu')
            ->assertSee('Tugas selesai')
            ->assertDontSee('Tugas menunggu');
    }

    public function test_specific_intern_recap_keeps_existing_table_without_intern_column(): void
    {
        $supervisor = $this->createUser('Supervisor', 'supervisor');
        $intern = $this->createUser('Intern Satu', 'intern');
        $this->createSubmission($supervisor, $intern, 'Tugas intern satu', 'Dalam Proses');

        $this->actingAs($supervisor)
            ->get(route('supervisor.task-recap', ['intern_id' => $intern->id]))
            ->assertOk()
            ->assertViewHas('isAllInterns', false)
            ->assertDontSee('>Intern</th>', false)
            ->assertSee('Tugas intern satu');
    }

    private function createUser(string $name, string $role, ?string $division = null): User
    {
        $this->userIndex++;

        return User::create([
            'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)) . $this->userIndex . '@example.test',
            'password' => 'password',
            'role' => $role,
            'division' => $division,
        ]);
    }

    private function createSubmission(User $supervisor, User $intern, string $title, string $status): TaskSubmission
    {
        $task = Task::create([
            'title' => $title,
            'description' => 'Deskripsi tugas.',
            'category' => 'Coding',
            'priority' => 'Sedang',
            'deadline' => '2026-12-10',
            'supervisor_id' => $supervisor->id,
        ]);

        return TaskSubmission::create([
            'task_id' => $task->id,
            'intern_id' => $intern->id,
            'status' => $status,
        ]);
    }
}
