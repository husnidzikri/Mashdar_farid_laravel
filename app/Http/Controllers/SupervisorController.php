<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\Announcement;
use App\Models\GeofenceSetting;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SupervisorController extends Controller
{
    public function dashboard()
    {
        $totalInterns = User::where('role', 'intern')->count();
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $todayAttendance = Attendance::where('date', $today)->whereIn('status', ['Hadir', 'Terlambat'])->count();
        $pendingTasks = TaskSubmission::where('status', 'Menunggu Review')->count();
        $revisionTasks = TaskSubmission::where('status', 'Revisi')->count();
        $completedTasks = TaskSubmission::where('status', 'Disetujui')->count();

        $weekEnd = Carbon::now('Asia/Jakarta')->endOfDay();
        $weekStart = $weekEnd->copy()->subDays(6)->startOfDay();
        $weeklySubmissions = TaskSubmission::with(['task', 'intern'])
            ->where('status', 'Disetujui')
            ->whereBetween('updated_at', [
                $weekStart->copy()->utc(),
                $weekEnd->copy()->utc(),
            ])
            ->get()
            ->groupBy(fn ($submission) => $submission->updated_at->timezone('Asia/Jakarta')->toDateString());
        $weeklyActivityLabels = [];
        $weeklyActivityCounts = [];
        $weeklyActivityDetails = [];
        for ($day = $weekStart->copy(); $day->lte($weekEnd); $day->addDay()) {
            $date = $day->toDateString();
            $dailySubmissions = $weeklySubmissions->get($date, collect());
            $weeklyActivityLabels[] = $day->translatedFormat('D');
            $weeklyActivityCounts[] = $dailySubmissions->count();
            $weeklyActivityDetails[] = [
                'date' => $day->translatedFormat('l, d F Y'),
                'count' => $dailySubmissions->count(),
                'tasks' => $dailySubmissions->map(fn ($submission) => [
                    'title' => $submission->task?->title ?? 'Tugas tanpa judul',
                    'intern' => $submission->intern?->name ?? 'Intern tidak tersedia',
                ])->values(),
            ];
        }

        $recentTasks = Task::with('supervisor')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        $interns = User::where('role', 'intern')->get();
        foreach($interns as $intern) {
            $intern->submissions_count = TaskSubmission::where('intern_id', $intern->id)->count();
        }

        return view('supervisor.dashboard', compact(
            'totalInterns',
            'todayAttendance',
            'pendingTasks',
            'revisionTasks',
            'completedTasks',
            'weeklyActivityLabels',
            'weeklyActivityCounts',
            'weeklyActivityDetails',
            'recentTasks',
            'interns'
        ));
    }

    public function storeAnnouncement(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        Announcement::create([
            'supervisor_id' => auth()->id(),
            'message' => $validated['message'],
        ]);

        return redirect()->route('supervisor.dashboard')->with('success', 'Pengumuman berhasil diterbitkan.');
    }

    public function tasks()
    {
        $tasks = Task::with(['supervisor', 'submissions.intern', 'durationExtensionRequester'])
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();
        $tasks->sortBy([
            ['created_at', 'asc'],
            ['id', 'asc'],
        ])->values()->each(function (Task $task, int $index) {
            $task->setAttribute('display_number', $index + 1);
        });
        $interns = User::where('role', 'intern')->get();

        return view('supervisor.tasks.index', compact('tasks', 'interns'));
    }

    public function taskRecap(Request $request)
    {
        $interns = User::where('role', 'intern')->orderBy('name')->get(['id', 'name', 'division']);
        $filters = $request->validate([
            'intern_id' => ['nullable', Rule::in(array_merge(['all'], $interns->pluck('id')->map(static fn ($id) => (string) $id)->all()))],
            'status' => 'nullable|in:all,approved,unfinished,review,revision',
        ]);

        $selectedInternId = $filters['intern_id'] ?? 'all';
        $isAllInterns = $selectedInternId === 'all';
        $selectedIntern = $isAllInterns ? null : $interns->firstWhere('id', (int) $selectedInternId);

        $statusMap = [
            'approved' => ['Disetujui', 'Selesai'],
            'unfinished' => ['Belum Dikerjakan', 'Dalam Proses'],
            'review' => ['Menunggu Review'],
            'revision' => ['Revisi'],
        ];
        $selectedStatus = $filters['status'] ?? 'all';

        $allInternSubmissions = TaskSubmission::with(['task', 'intern'])
            ->whereHas('task', fn ($query) => $query->where('supervisor_id', auth()->id()))
            ->whereHas('intern', fn ($query) => $query->where('role', 'intern'))
            ->when(! $isAllInterns, fn ($query) => $query->where('intern_id', $selectedInternId))
            ->get();

        $filteredSubmissions = $allInternSubmissions
            ->when($selectedStatus !== 'all', function ($collection) use ($statusMap, $selectedStatus) {
                return $collection->whereIn('status', $statusMap[$selectedStatus]);
            });

        $submissions = $filteredSubmissions
            ->sortBy([
                ['intern.name', 'asc'],
                ['task.deadline', 'asc'],
                ['task.title', 'asc'],
            ])
            ->values();

        $statusLabels = [
            'all' => 'Semua Tugas',
            'approved' => 'Sudah Selesai / Disetujui',
            'unfinished' => 'Belum Selesai',
            'review' => 'Menunggu Review',
            'revision' => 'Perlu Revisi',
        ];

        $summary = [
            'total' => $filteredSubmissions->count(),
            'approved' => $filteredSubmissions->whereIn('status', ['Disetujui', 'Selesai'])->count(),
            'unfinished' => $filteredSubmissions->whereIn('status', ['Belum Dikerjakan', 'Dalam Proses'])->count(),
            'review' => $filteredSubmissions->where('status', 'Menunggu Review')->count(),
            'revision' => $filteredSubmissions->where('status', 'Revisi')->count(),
        ];

        return view('supervisor.task-recap.index', compact(
            'submissions',
            'interns',
            'selectedIntern',
            'selectedInternId',
            'isAllInterns',
            'selectedStatus',
            'statusLabels',
            'summary'
        ));
    }

    public function interns()
    {
        $interns = User::where('role', 'intern')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'division', 'phone']);

        return view('supervisor.interns.index', compact('interns'));
    }

    public function internDetail($id)
    {
        $intern = User::where('role', 'intern')->findOrFail($id);
        
        $submissions = TaskSubmission::where('intern_id', $intern->id)
            ->with('task')
            ->get();
        
        $attendances = Attendance::where('user_id', $intern->id)
            ->orderBy('date', 'desc')
            ->get();

        return view('supervisor.interns.detail', compact('intern', 'submissions', 'attendances'));
    }

    public function attendance(Request $request)
    {
        $filters = $request->validate([
            'intern_id' => 'nullable|integer|exists:users,id,role,intern',
            'date' => 'nullable|date_format:Y-m-d',
            'status' => 'nullable|in:Hadir,Terlambat,Izin,Sakit',
            'leave_search' => 'nullable|string|max:100',
            'leave_type' => 'nullable|in:Izin,Sakit',
            'leave_status' => 'nullable|in:Menunggu,Disetujui,Ditolak',
        ]);

        $interns = User::where('role', 'intern')->orderBy('name')->get();
        $attendances = Attendance::with('user')
            ->whereIn('status', ['Hadir', 'Terlambat'])
            ->when($filters['intern_id'] ?? null, function ($query, $internId) {
                $query->where('user_id', $internId);
            })
            ->when($filters['date'] ?? null, function ($query, $date) {
                $query->whereDate('date', $date);
            })
            ->when($filters['status'] ?? null, function ($query, $status) {
                $query->where('status', $status);
            })
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(20)
            ->appends($request->query());

        $leaveRequests = LeaveRequest::with(['user', 'reviewer'])
            ->where('status', 'Menunggu')
            ->when($filters['leave_search'] ?? null, function ($query, $search) {
                $query->whereHas('user', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('division', 'like', "%{$search}%");
                });
            })
            ->when($filters['leave_type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->orderByDesc('created_at')
            ->paginate(20, ['*'], 'leave_page')
            ->appends($request->query());

        $leaveHistory = LeaveRequest::with(['user', 'reviewer'])
            ->whereIn('status', ['Disetujui', 'Ditolak'])
            ->when($filters['leave_search'] ?? null, function ($query, $search) {
                $query->whereHas('user', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('division', 'like', "%{$search}%");
                });
            })
            ->when($filters['leave_type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($filters['leave_status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('reviewed_at')
            ->orderByDesc('updated_at')
            ->paginate(20, ['*'], 'leave_history_page')
            ->appends($request->query());

        $leaveRequestStats = [
            'pending' => LeaveRequest::where('status', 'Menunggu')->count(),
            'approved' => LeaveRequest::where('status', 'Disetujui')->count(),
            'rejected' => LeaveRequest::where('status', 'Ditolak')->count(),
        ];

        return view('supervisor.attendance.index', compact('interns', 'attendances', 'leaveRequests', 'leaveHistory', 'leaveRequestStats'));
    }

    public function resetAttendance($id)
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $attendance = Attendance::with('user')
            ->whereKey($id)
            ->whereDate('date', $today)
            ->whereIn('status', ['Hadir', 'Terlambat'])
            ->whereHas('user', fn ($query) => $query->where('role', 'intern'))
            ->first();

        if (!$attendance) {
            return back()->with('error', 'Reset hanya tersedia untuk presensi hadir intern pada hari ini.');
        }

        $photoPaths = array_filter([
            $attendance->attendance_photo,
            $attendance->check_out_photo,
        ]);

        DB::transaction(fn () => $attendance->delete());
        foreach ($photoPaths as $photoPath) {
            if (Storage::disk('local')->exists($photoPath)) {
                Storage::disk('local')->delete($photoPath);
            }
        }

        return back()->with('success', "Presensi hari ini milik {$attendance->user->name} berhasil direset untuk pengujian.");
    }

    public function geofence()
    {
        $geofence = GeofenceSetting::query()->first();
        if (!$geofence) {
            $geofence = GeofenceSetting::create([
                'name' => GeofenceSetting::OFFICE_NAME,
                'latitude' => GeofenceSetting::OFFICE_LATITUDE,
                'longitude' => GeofenceSetting::OFFICE_LONGITUDE,
                'radius_meters' => 150,
                'is_active' => false,
            ]);
        }

        return view('supervisor.geofence.index', compact('geofence'));
    }

    public function updateGeofence(Request $request)
    {
        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius_meters' => 'required|integer|min:10|max:50000',
            'is_active' => 'nullable|boolean',
        ], [
            'latitude.required' => 'Latitude wajib diisi.',
            'latitude.between' => 'Latitude harus berada antara -90 dan 90.',
            'longitude.required' => 'Longitude wajib diisi.',
            'longitude.between' => 'Longitude harus berada antara -180 dan 180.',
            'radius_meters.min' => 'Radius minimal 10 meter.',
            'radius_meters.max' => 'Radius maksimal 50.000 meter.',
        ]);

        $latitude = (float) $validated['latitude'];
        $longitude = (float) $validated['longitude'];

        GeofenceSetting::updateOrCreate(
            ['id' => 1],
            [
                'name' => $this->resolveGeofenceName($latitude, $longitude),
                'latitude' => $latitude,
                'longitude' => $longitude,
                'radius_meters' => $validated['radius_meters'],
                'is_active' => $request->boolean('is_active'),
            ]
        );

        return back()->with('success', 'Pengaturan geofence berhasil disimpan.');
    }

    private function resolveGeofenceName(float $latitude, float $longitude): string
    {
        if (abs($latitude - GeofenceSetting::OFFICE_LATITUDE) < 0.00001
            && abs($longitude - GeofenceSetting::OFFICE_LONGITUDE) < 0.00001) {
            return GeofenceSetting::OFFICE_NAME;
        }

        $fallback = sprintf('Area Kantor (%s, %s)', $latitude, $longitude);

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'NawaTara-InternTrack/1.0 (geofence reverse geocoding)',
                'Accept-Language' => 'id',
            ])->timeout(4)->get('https://nominatim.openstreetmap.org/reverse', [
                'format' => 'json',
                'lat' => $latitude,
                'lon' => $longitude,
                'zoom' => 18,
                'addressdetails' => 1,
            ]);

            if (! $response->successful()) {
                return $fallback;
            }

            $data = $response->json();
            $address = is_array($data['address'] ?? null) ? $data['address'] : [];
            $parts = [];
            foreach ([
                $data['name'] ?? null,
                $address['suburb'] ?? $address['village'] ?? $address['town'] ?? null,
                $address['city'] ?? $address['municipality'] ?? $address['county'] ?? null,
            ] as $part) {
                $part = trim((string) $part);
                if ($part !== '' && ! in_array($part, $parts, true)) {
                    $parts[] = $part;
                }
            }

            return $parts ? implode(', ', $parts) : $fallback;
        } catch (\Throwable) {
            return $fallback;
        }
    }

    public function reviewLeaveRequest(Request $request, $id)
    {
        $validated = $request->validate([
            'action' => 'required|in:approve,reject',
            'supervisor_note' => 'required_if:action,reject|nullable|string|max:1000',
        ], [
            'supervisor_note.required_if' => 'Alasan penolakan wajib diisi.',
        ]);

        $approved = $validated['action'] === 'approve';

        $processed = DB::transaction(function () use ($id, $validated, $approved) {
            $leaveRequest = LeaveRequest::query()->lockForUpdate()->findOrFail($id);
            if ($leaveRequest->status !== 'Menunggu') {
                return false;
            }

            $leaveRequest->update([
                'status' => $approved ? 'Disetujui' : 'Ditolak',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now('Asia/Jakarta'),
                'supervisor_note' => $validated['supervisor_note'] ?? null,
            ]);

            if ($approved) {
                $this->syncApprovedLeaveAttendance($leaveRequest);
            }

            return true;
        });

        if (! $processed) {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        return back()->with('success', $approved
            ? 'Pengajuan berhasil disetujui.'
            : 'Pengajuan berhasil ditolak.');
    }

    private function syncApprovedLeaveAttendance(LeaveRequest $leaveRequest): void
    {
        $status = $leaveRequest->type === 'Sakit' ? 'Sakit' : 'Izin';
        $keterangan = sprintf(
            'Pengajuan %s #%d: %s',
            $leaveRequest->type,
            $leaveRequest->id,
            $leaveRequest->reason
        );

        foreach (CarbonPeriod::create(
            $leaveRequest->start_date->copy()->startOfDay(),
            $leaveRequest->end_date->copy()->startOfDay()
        ) as $date) {
            $attendance = Attendance::query()
                ->where('user_id', $leaveRequest->user_id)
                ->whereDate('date', $date->toDateString())
                ->lockForUpdate()
                ->first();

            if (! $attendance) {
                Attendance::create([
                    'user_id' => $leaveRequest->user_id,
                    'date' => $date->toDateString(),
                    'status' => $status,
                    'keterangan' => $keterangan,
                ]);
                continue;
            }

            // Presensi kamera selalu dipertahankan dan tidak ditimpa pengajuan.
            if ($attendance->check_in_at || $attendance->attendance_photo || in_array($attendance->status, ['Hadir', 'Terlambat'], true)) {
                continue;
            }

            // Sinkronisasi ulang tetap idempotent; sumber presensi lain tidak diubah.
            if ($attendance->status === $status && str_contains((string) $attendance->keterangan, "Pengajuan {$leaveRequest->type} #{$leaveRequest->id}:")) {
                continue;
            }

            if (in_array($attendance->status, ['Izin', 'Sakit'], true)) {
                continue;
            }
        }
    }

    public function leaveRequestAttachment($id)
    {
        $leaveRequest = LeaveRequest::findOrFail($id);
        abort_unless($leaveRequest->attachment_path && Storage::disk('local')->exists($leaveRequest->attachment_path), 404);

        return response()->file(Storage::disk('local')->path($leaveRequest->attachment_path), [
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function attendancePhoto($id, $type)
    {
        abort_unless(in_array($type, ['check-in', 'check-out'], true), 404);

        $attendance = Attendance::findOrFail($id);
        $photoPath = $type === 'check-in'
            ? $attendance->attendance_photo
            : $attendance->check_out_photo;

        abort_unless($photoPath && Storage::disk('local')->exists($photoPath), 404);

        return response()->file(Storage::disk('local')->path($photoPath), [
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function storeTask(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'category' => 'required|in:Konten,Coding,Design,Lainnya',
            'deadline' => 'required|date|after_or_equal:today',
            'interns' => 'required|array|min:1',
            'interns.*' => 'exists:users,id,role,intern',
        ], [
            'deadline.after_or_equal' => 'Durasi tugas tidak boleh berakhir sebelum hari ini.',
        ]);

        $task = Task::create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'category' => $validated['category'],
            'priority' => Task::priorityForDuration(
                Carbon::today('Asia/Jakarta')->diffInDays(Carbon::parse($validated['deadline'])->startOfDay())
            ),
            'deadline' => $validated['deadline'],
            'supervisor_id' => auth()->id(),
        ]);

        foreach ($validated['interns'] as $internId) {
            TaskSubmission::create([
                'task_id' => $task->id,
                'intern_id' => $internId,
                'status' => 'Belum Dikerjakan',
            ]);
        }

        return redirect()->route('supervisor.tasks')->with('success', 'Tugas berhasil dibuat');
    }

    public function deleteTask($id)
    {
        $task = Task::findOrFail($id);
        $task->delete();
        return redirect()->route('supervisor.tasks')->with('success', 'Tugas berhasil dihapus');
    }

    public function reviewDurationExtension(Request $request, $id)
    {
        $task = Task::where('supervisor_id', auth()->id())->findOrFail($id);
        $validated = $request->validate([
            'action' => 'required|in:approve,reject',
            'rejection_reason' => 'required_if:action,reject|nullable|string|max:2000',
        ], [
            'rejection_reason.required_if' => 'Alasan penolakan wajib diisi.',
        ]);

        if ($task->duration_extension_status !== 'Menunggu Persetujuan Durasi') {
            return back()->with('error', 'Tidak ada pengajuan perpanjangan durasi yang menunggu persetujuan.');
        }

        if ($validated['action'] === 'approve') {
            if (! $task->duration_extension_requested_deadline) {
                return back()->with('error', 'Tanggal baru pada pengajuan perpanjangan tidak tersedia.');
            }

            $task->deadline = $task->duration_extension_requested_deadline;
            $task->duration_extension_status = 'Perpanjangan Disetujui';
            $task->duration_extension_rejection_reason = null;
            $task->save();

            return redirect()->route('supervisor.tasks')->with('success', 'Perpanjangan durasi disetujui. Durasi dan prioritas tugas telah diperbarui.');
        }

        $requesterId = $task->duration_extension_requested_by;
        if (! $requesterId) {
            return back()->with('error', 'Pemohon pengajuan perpanjangan durasi tidak ditemukan.');
        }

        $submission = $task->submissions()
            ->where('intern_id', $requesterId)
            ->first();
        if (! $submission) {
            return back()->with('error', 'Data penugasan pemohon perpanjangan durasi tidak ditemukan.');
        }

        $rejectedAt = Carbon::now('Asia/Jakarta');
        DB::transaction(function () use ($task, $submission, $validated, $rejectedAt) {
            $task->update([
                'duration_extension_status' => 'Perpanjangan Ditolak',
                'duration_extension_rejection_reason' => $validated['rejection_reason'],
                'duration_extension_rejected_at' => $rejectedAt,
            ]);
            $submission->update([
                'duration_extension_rejection_reason' => $validated['rejection_reason'],
                'duration_extension_rejected_at' => $rejectedAt,
            ]);
        });

        return redirect()->route('supervisor.tasks')->with('success', 'Pengajuan perpanjangan durasi ditolak.');
    }

    public function reviews(Request $request)
    {
        $submissions = TaskSubmission::with(['task', 'intern'])
            ->where(function ($query) {
                $query->where(function ($query) {
                    $query->whereNotNull('link_submission')
                        ->where('link_submission', '!=', '');
                })
                ->orWhere(function ($query) {
                    $query->whereNotNull('notes')
                        ->where('notes', '!=', '');
                })
                ->orWhereIn('status', ['Menunggu Review', 'Revisi', 'Disetujui', 'Selesai']);
            })
            ->orderBy('created_at', 'desc')
            ->get();

        $interns = User::where('role', 'intern')
            ->orderBy('name')
            ->get(['id', 'name', 'division']);

        $internDrives = $interns
            ->map(function ($intern) use ($submissions) {
                $internSubmissions = $submissions
                    ->where('intern_id', $intern->id)
                    ->values();

                return (object) [
                    'id' => $intern->id,
                    'name' => $intern->name,
                    'division' => $intern->division,
                    'total' => $internSubmissions->count(),
                    'waiting_supervisor' => $internSubmissions->whereNotIn('status', ['Revisi', 'Disetujui', 'Selesai'])->count(),
                    'revision' => $internSubmissions->where('status', 'Revisi')->count(),
                    'approved' => $internSubmissions->whereIn('status', ['Disetujui', 'Selesai'])->count(),
                    'submissions' => $internSubmissions,
                ];
            })
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $selectedInternId = $request->integer('intern');
        $selectedDrive = $internDrives->firstWhere('id', $selectedInternId);

        return view('supervisor.reviews.index', compact('submissions', 'internDrives', 'selectedDrive'));
    }

    public function reviewSubmission(Request $request, $id)
    {
        $validated = $request->validate(
            [
                'action' => 'required|in:approve,revise',
                'supervisor_feedback' => 'required_if:action,revise|nullable|string',
            ],
            [
                'action.required' => 'Pilih tindakan yang ingin dilakukan.',
                'action.in' => 'Tindakan review tidak valid.',
                'supervisor_feedback.required_if' => 'Catatan revisi wajib diisi jika meminta revisi.',
                'supervisor_feedback.string' => 'Catatan revisi harus berupa teks.',
            ],
            [
                'supervisor_feedback' => 'catatan revisi',
            ]
        );
        $status = $validated['action'] === 'approve'
            ? 'Disetujui'
            : 'Revisi';

        $submission = TaskSubmission::findOrFail($id);
        $updates = ['status' => $status];
        if ($status === 'Revisi') {
            $updates['supervisor_feedback'] = $validated['supervisor_feedback'];
        }
        $submission->update($updates);

        $filter = $request->input('return_filter', 'pending');
        if (! in_array($filter, ['all', 'pending', 'approved', 'revision'], true)) {
            $filter = 'pending';
        }
        $search = trim((string) $request->input('return_search', ''));
        $internId = $request->integer('return_intern');

        return redirect()->route('supervisor.reviews', array_filter([
            'filter' => $filter,
            'search' => $search,
            'updated' => $submission->id,
            'intern' => $internId ?: null,
        ], fn ($value) => $value !== ''))->with(
            'success',
            $status === 'Disetujui'
                ? 'Pekerjaan berhasil disetujui.'
                : 'Catatan revisi berhasil dikirim.'
        );
    }

   public function performance()
    {
        $interns = User::where('role', 'intern')
            ->with(['submissions' => function ($query) {
                $query->select('id', 'intern_id', 'status');
            }])
            ->orderBy('name')
            ->get(['id', 'name', 'division']);

        return view('supervisor.performance.index', compact('interns'));
    }

    public function performanceAllReport()
    {
        $interns = User::where('role', 'intern')
            ->with(['submissions' => function ($query) {
                $query->select('id', 'intern_id', 'status');
            }])
            ->orderBy('name')
            ->get(['id', 'name', 'division']);

        return view('supervisor.performance-all-report', compact('interns'));
    }

    public function performanceReport($id)
    {
        $intern = User::where('role', 'intern')->findOrFail($id);
        
        $submissions = TaskSubmission::where('intern_id', $intern->id)
            ->with('task')
            ->get();
        
        $attendances = Attendance::where('user_id', $intern->id)->get();

        return view('supervisor.performance-report', compact('intern', 'submissions', 'attendances'));
    }
}
