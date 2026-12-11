<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\Announcement;
use App\Models\GeofenceSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class InternController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:intern');
    }

    public function dashboard()
    {
        $user = auth()->user();
        $totalTasks = $user->submissions()->count();
        $completedTasks = $user->submissions()->whereIn('status', ['Disetujui', 'Selesai'])->count();
        $openTasks = $user->submissions()
            ->whereIn('status', ['Belum Dikerjakan', 'Dalam Proses', 'Revisi'])
            ->count();
        $awaitingReviewTasks = $user->submissions()->where('status', 'Menunggu Review')->count();

        $upcomingDeadlines = $user->submissions()
            ->with('task')
            ->whereNotIn('status', ['Disetujui', 'Selesai'])
            ->whereHas('task')
            ->get()
            ->sortBy(fn ($submission) => $submission->task->deadline)
            ->take(5)
            ->values();

        $latestFeedback = $user->submissions()
            ->with('task')
            ->whereNotNull('supervisor_feedback')
            ->where('supervisor_feedback', '!=', '')
            ->orderByDesc('updated_at')
            ->take(4)
            ->get();

        $announcements = Announcement::with('supervisor')
            ->latest()
            ->take(5)
            ->get();

        return view('intern.dashboard', compact(
            'totalTasks',
            'completedTasks',
            'openTasks',
            'awaitingReviewTasks',
            'upcomingDeadlines',
            'latestFeedback',
            'announcements'
        ));
    }

    public function tasks()
    {
        $user = auth()->user();
        $submissions = $user->submissions()
            ->with('task')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
        $submissionNumbers = $submissions
            ->sortBy([
                ['created_at', 'asc'],
                ['id', 'asc'],
            ])
            ->values()
            ->mapWithKeys(fn (TaskSubmission $submission, int $index) => [$submission->getKey() => $index + 1]);
        $submissions->each(function (TaskSubmission $submission) use ($submissionNumbers) {
            $submission->setAttribute('display_number', $submissionNumbers->get($submission->getKey()));
        });
        $taskCategories = $submissions
            ->map(fn ($submission) => $submission->task?->category)
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return view('intern.tasks', compact('submissions', 'taskCategories'));
    }

    public function progress()
    {
        $user = auth()->user();
        $submissions = $user->submissions()
            ->with('task')
            ->orderByDesc('updated_at')
            ->get();

        $totalTasks = $submissions->count();
        $completedTasks = $submissions->whereIn('status', ['Disetujui', 'Selesai'])->count();
        $awaitingReviewTasks = $submissions->where('status', 'Menunggu Review')->count();
        $revisionTasks = $submissions->where('status', 'Revisi')->count();
        $completionPercentage = $totalTasks > 0 ? ($completedTasks / $totalTasks) * 100 : 0;
        $evaluations = $submissions->whereIn('status', ['Disetujui', 'Revisi'])->values();

        return view('intern.progress', compact(
            'submissions',
            'totalTasks',
            'completedTasks',
            'awaitingReviewTasks',
            'revisionTasks',
            'completionPercentage',
            'evaluations'
        ));
    }

    public function attendance()
    {
        $user = auth()->user();
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $attendances = $user->attendances()
            ->orderBy('date', 'desc')
            ->orderByDesc('id')
            ->paginate(20);
        $attendanceCounts = $user->attendances()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $totalAttendance = $attendanceCounts->sum();
        $presentAttendance = $attendanceCounts->get('Hadir', 0) + $attendanceCounts->get('Terlambat', 0);
        $attendancePercentage = $totalAttendance > 0 ? ($presentAttendance / $totalAttendance) * 100 : 0;
        // Record Izin/Sakit dapat ada pada hari ini tanpa check-in kamera.
        // Hanya presensi dengan waktu masuk yang boleh mengunci form absen harian.
        $todayAttendance = $user->attendances()
            ->whereDate('date', $today)
            ->whereNotNull('check_in_at')
            ->first();
        $leaveRequests = $user->leaveRequests()
            ->orderByDesc('created_at')
            ->paginate(10, ['*'], 'leave_page');
        $geofence = GeofenceSetting::query()->first();

        return view('intern.attendance', compact(
            'attendances',
            'attendanceCounts',
            'attendancePercentage',
            'todayAttendance',
            'leaveRequests',
            'geofence'
        ));
    }

    public function storeLeaveRequest(Request $request)
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $validated = $request->validate([
            'type' => 'required|in:Izin,Sakit',
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . $today],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:' . $today, 'after_or_equal:start_date'],
            'reason' => 'required|string|max:2000',
            'attachment' => 'required_if:type,Sakit|nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ], [
            'type.required' => 'Pilih jenis pengajuan terlebih dahulu.',
            'type.in' => 'Jenis pengajuan tidak valid.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'start_date.after_or_equal' => 'Tanggal mulai harus hari ini atau tanggal yang akan datang.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai harus hari ini atau setelah tanggal mulai.',
            'reason.required' => 'Keterangan atau alasan wajib diisi.',
            'reason.max' => 'Keterangan maksimal 2.000 karakter.',
            'attachment.required_if' => 'Lampiran bukti wajib disertakan untuk pengajuan sakit.',
            'attachment.file' => 'Lampiran bukti tidak valid.',
            'attachment.mimes' => 'Lampiran harus berformat JPG, JPEG, PNG, WEBP, atau PDF.',
            'attachment.max' => 'Ukuran lampiran maksimal 5 MB.',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('leave-requests', 'local');
            if (!is_string($attachmentPath) || $attachmentPath === '') {
                throw new RuntimeException('Lampiran bukti gagal disimpan.');
            }
        }

        try {
            LeaveRequest::create([
                'user_id' => auth()->id(),
                'type' => $validated['type'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'reason' => $validated['reason'],
                'attachment_path' => $attachmentPath,
                'attachment_name' => $request->file('attachment')?->getClientOriginalName(),
                'status' => 'Menunggu',
            ]);
        } catch (Throwable $exception) {
            if ($attachmentPath && Storage::disk('local')->exists($attachmentPath)) {
                Storage::disk('local')->delete($attachmentPath);
            }

            throw $exception;
        }

        return back()->with('leave_request_success', 'Pengajuan berhasil dikirim dan menunggu review supervisor.');
    }

    public function leaveRequestAttachment($id)
    {
        $leaveRequest = auth()->user()->leaveRequests()->findOrFail($id);
        abort_unless($leaveRequest->attachment_path && Storage::disk('local')->exists($leaveRequest->attachment_path), 404);

        return response()->file(Storage::disk('local')->path($leaveRequest->attachment_path), [
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function checkIn(Request $request)
    {
        $geofence = GeofenceSetting::query()->first();
        $requiresGeofence = $request->input('keterangan') === 'WFO' && $geofence?->is_active;
        $validated = $request->validate([
            'keterangan' => 'required|in:WFO,WFH',
            'attendance_photo' => 'required|image|mimes:jpg,jpeg|max:5120',
            'latitude' => [$requiresGeofence ? 'required' : 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => [$requiresGeofence ? 'required' : 'nullable', 'numeric', 'between:-180,180'],
        ], [
            'keterangan.required' => 'Silakan pilih lokasi kerja sebelum absen masuk.',
            'keterangan.in' => 'Pilihan lokasi kerja tidak valid.',
            'attendance_photo.required' => 'Ambil foto langsung menggunakan kamera sebelum absen masuk.',
            'attendance_photo.image' => 'Foto kamera tidak valid. Silakan ambil ulang.',
            'attendance_photo.mimes' => 'Foto kehadiran harus berformat JPEG.',
            'attendance_photo.max' => 'Ukuran foto maksimal 5 MB.',
            'latitude.required' => 'Lokasi perangkat diperlukan untuk presensi WFO.',
            'longitude.required' => 'Lokasi perangkat diperlukan untuk presensi WFO.',
        ]);

        if ($requiresGeofence) {
            if (!$geofence || (int) $geofence->radius_meters < 1) {
                return back()->withInput()->with('error', 'Presensi WFO ditolak karena konfigurasi lokasi kantor belum valid. Hubungi supervisor.');
            }

            $distance = $this->distanceInMeters(
                (float) $validated['latitude'],
                (float) $validated['longitude'],
                (float) $geofence->latitude,
                (float) $geofence->longitude
            );

            if ($distance > $geofence->radius_meters) {
                return back()->withInput()->with('error', sprintf(
                    'Presensi WFO ditolak. Anda berada sekitar %d meter dari %s, sedangkan radius yang diizinkan %d meter.',
                    round($distance),
                    $geofence->name,
                    $geofence->radius_meters
                ));
            }
        }

        $now = Carbon::now('Asia/Jakarta');
        $photoPath = $this->storeAttendancePhoto($request->file('attendance_photo'));
        try {
            $checkedIn = DB::transaction(function () use ($now, $validated, $photoPath) {
                $attendance = Attendance::where('user_id', auth()->id())
                    ->whereDate('date', $now->toDateString())
                    ->lockForUpdate()
                    ->first();

                if ($attendance && ($attendance->check_in_at || in_array($attendance->status, ['Izin', 'Sakit'], true))) {
                    return false;
                }

                $attributes = [
                    'status' => $now->format('H:i:s') > '08:00:00' ? 'Terlambat' : 'Hadir',
                    'keterangan' => $validated['keterangan'],
                    'latitude' => $validated['latitude'] ?? null,
                    'longitude' => $validated['longitude'] ?? null,
                    'check_in_at' => $now->format('H:i:s'),
                    'attendance_photo' => $photoPath,
                ];

                if ($attendance) {
                    $attendance->update($attributes);
                } else {
                    Attendance::create(array_merge([
                        'user_id' => auth()->id(),
                        'date' => $now->toDateString(),
                    ], $attributes));
                }

                return true;
            });
        } catch (Throwable $exception) {
            $this->deleteAttendancePhoto($photoPath);
            throw $exception;
        }

        if (!$checkedIn) {
            $this->deleteAttendancePhoto($photoPath);
        }

        return back()->with(
            $checkedIn ? 'attendance_check_in_success' : 'error',
            $checkedIn ? 'Absen masuk berhasil dicatat.' : 'Presensi hari ini sudah dimulai.'
        );
    }

    public function checkOut(Request $request)
    {
        $validated = $request->validate([
            'check_out_photo' => 'required|image|mimes:jpg,jpeg|max:5120',
        ], [
            'check_out_photo.required' => 'Ambil foto langsung menggunakan kamera sebelum absen pulang.',
            'check_out_photo.image' => 'Foto kamera tidak valid. Silakan ambil ulang.',
            'check_out_photo.mimes' => 'Foto kehadiran harus berformat JPEG.',
            'check_out_photo.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        $now = Carbon::now('Asia/Jakarta');
        $photoPath = $this->storeAttendancePhoto($request->file('check_out_photo'));
        try {
            $checkedOut = DB::transaction(function () use ($now, $validated, $photoPath) {
                $attendance = Attendance::where('user_id', auth()->id())
                    ->where('date', $now->toDateString())
                    ->lockForUpdate()
                    ->first();

                if (!$attendance || !$attendance->check_in_at || $attendance->check_out_at) {
                    return false;
                }

                $attendance->update([
                    'check_out_at' => $now->format('H:i:s'),
                    'check_out_photo' => $photoPath,
                ]);

                return true;
            });
        } catch (Throwable $exception) {
            $this->deleteAttendancePhoto($photoPath);
            throw $exception;
        }
        if (!$checkedOut) {
            $this->deleteAttendancePhoto($photoPath);
        }

        return back()->with(
            $checkedOut ? 'success' : 'error',
            $checkedOut ? 'Absen pulang berhasil dicatat.' : 'Absen masuk belum dilakukan atau presensi hari ini sudah selesai.'
        );
    }

    public function resetTodayAttendance()
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $attendance = auth()->user()->attendances()
            ->whereDate('date', $today)
            ->where(function ($query) {
                $query->whereNotNull('check_in_at')
                    ->orWhereNotNull('check_out_at')
                    ->orWhereIn('status', ['Hadir', 'Terlambat']);
            })
            ->first();

        if (!$attendance) {
            return back()->with('error', 'Belum ada presensi masuk/pulang hari ini yang dapat direset.');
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

        return back()->with('success', 'Presensi hari ini berhasil direset untuk uji coba. Form absen masuk siap digunakan kembali.');
    }

    public function attendancePhoto($id, $type)
    {
        abort_unless(in_array($type, ['check-in', 'check-out'], true), 404);

        $attendance = auth()->user()->attendances()->findOrFail($id);
        $photoPath = $type === 'check-in'
            ? $attendance->attendance_photo
            : $attendance->check_out_photo;

        abort_unless($photoPath && Storage::disk('local')->exists($photoPath), 404);

        return response()->file(Storage::disk('local')->path($photoPath), [
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private function deleteAttendancePhoto(?string $photoPath): void
    {
        if ($photoPath && Storage::disk('local')->exists($photoPath) && !Storage::disk('local')->delete($photoPath)) {
            throw new RuntimeException('Foto bukti presensi gagal dibersihkan.');
        }
    }

    private function storeAttendancePhoto(UploadedFile $photo): string
    {
        $photoPath = $photo->store('attendance', 'local');
        if (!is_string($photoPath) || $photoPath === '') {
            throw new RuntimeException('Foto bukti presensi gagal disimpan.');
        }

        return $photoPath;
    }

    private function distanceInMeters(float $latitude, float $longitude, float $targetLatitude, float $targetLongitude): float
    {
        $earthRadius = 6371000;
        $latitudeDelta = deg2rad($targetLatitude - $latitude);
        $longitudeDelta = deg2rad($targetLongitude - $longitude);
        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitude)) * cos(deg2rad($targetLatitude)) * sin($longitudeDelta / 2) ** 2;

        return 2 * $earthRadius * asin(min(1, sqrt($a)));
    }



    public function updateSubmission(Request $request, $id)
    {
        $submission = TaskSubmission::findOrFail($id);

        if ($submission->intern_id !== auth()->id()) {
            return back()->with('error', 'Unauthorized access');
        }

        if (!in_array($submission->status, ['Belum Dikerjakan', 'Dalam Proses', 'Revisi'], true)) {
            return back()->with('error', 'Tugas ini belum dapat diperbarui.');
        }

        $validated = $request->validate([
            'link_submission' => 'nullable|url',
            'notes' => 'nullable|string',
        ]);

        $submission->update([
            'link_submission' => $validated['link_submission'] ?? $submission->link_submission,
            'notes' => $validated['notes'] ?? $submission->notes,
            'status' => 'Menunggu Review',
        ]);

        return back()->with('success', 'Tugas berhasil dikirim');
    }

    public function requestDurationExtension(Request $request, $id)
    {
        $task = Task::findOrFail($id);
        $submission = TaskSubmission::where('task_id', $task->id)
            ->where('intern_id', auth()->id())
            ->firstOrFail();

        if (in_array($submission->status, ['Disetujui', 'Selesai'], true)) {
            return back()->with('error', 'Perpanjangan durasi tidak tersedia untuk tugas yang sudah selesai.');
        }

        if ($task->duration_extension_status === 'Menunggu Persetujuan Durasi') {
            return back()->with('error', 'Pengajuan perpanjangan durasi tugas ini masih menunggu persetujuan supervisor.');
        }

        $now = Carbon::now('Asia/Jakarta');
        $cooldownEndsAt = $submission->durationExtensionCooldownEndsAt();
        if ($cooldownEndsAt && $submission->isDurationExtensionCooldownActive($now)) {
            $remainingSeconds = $cooldownEndsAt->getTimestamp() - $now->getTimestamp();
            $remainingMinutes = (int) ceil($remainingSeconds / 60);
            $hoursLeft = intdiv($remainingMinutes, 60);
            $minutesLeft = $remainingMinutes % 60;

            return back()->with('error', "Pengajuan dapat dilakukan kembali dalam {$hoursLeft} jam {$minutesLeft} menit.");
        }

        $validated = $request->validate([
            'requested_deadline' => ['required', 'date', 'after:' . $task->deadline->toDateString()],
            'reason' => 'required|string|max:2000',
        ], [
            'requested_deadline.after' => 'Tanggal selesai baru harus setelah tanggal selesai saat ini.',
            'reason.required' => 'Alasan pengajuan wajib diisi.',
        ]);

        DB::transaction(function () use ($task, $submission, $validated) {
            $task->update([
                'duration_extension_status' => 'Menunggu Persetujuan Durasi',
                'duration_extension_requested_deadline' => $validated['requested_deadline'],
                'duration_extension_reason' => $validated['reason'],
                'duration_extension_rejection_reason' => null,
                'duration_extension_requested_by' => auth()->id(),
            ]);
            $submission->update([
                'duration_extension_rejection_reason' => null,
            ]);
        });

        return back()->with('success', 'Pengajuan perpanjangan durasi berhasil dikirim ke supervisor.');
    }
}
