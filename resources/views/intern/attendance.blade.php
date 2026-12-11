@extends('layouts.app')

@section('title', 'Presensi - NawaTara InternTrack')

@section('header', 'Presensi')

@section('content')
<div class="space-y-6">
    <section class="card overflow-hidden rounded-xl p-4 sm:p-5 lg:p-6">
        <div class="grid items-stretch gap-4 lg:grid-cols-2 lg:gap-6">
            <div class="attendance-intro-panel">
                <div>
                    <p class="text-sm font-medium text-blue">{{ now('Asia/Jakarta')->translatedFormat('l, d F Y') }} · WIB</p>
                    <h2 class="mt-2 text-2xl font-bold text-white">Presensi Harian</h2>
                    <p class="mt-2 text-sm leading-6 text-gray-400">Catat waktu masuk dan pulang Anda. Absen masuk setelah pukul 08.00 WIB akan tercatat sebagai terlambat.</p>
                </div>
                <div class="attendance-clock-panel mt-6 rounded-lg border border-gray-200 bg-gray-50 px-4 py-4">
                    <p class="text-[11px] font-medium uppercase tracking-wider text-gray-500">Waktu saat ini</p>
                    <div class="mt-1 flex flex-wrap items-baseline justify-between gap-2">
                        <div class="flex items-baseline gap-2">
                            <time id="attendance-live-clock" class="font-mono text-2xl font-semibold tabular-nums tracking-tight text-white sm:text-3xl" aria-label="Jam saat ini">--:--:--</time>
                            <span class="text-xs font-semibold text-blue">WIB</span>
                        </div>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-3 border-t border-gray-200 pt-3 text-xs">
                        <div class="rounded-lg bg-white px-3 py-2">
                            <p class="text-gray-500">Jam masuk</p>
                            <p class="mt-1 font-semibold text-gray-800">08.00 WIB</p>
                        </div>
                        <div class="rounded-lg bg-white px-3 py-2">
                            <p class="text-gray-500">Jam pulang</p>
                            <p class="mt-1 font-semibold text-gray-800">17.00 WIB</p>
                        </div>
                    </div>
                </div>
                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm font-semibold text-red-800">Reset Absen (Uji Coba)</p>
                            <p class="mt-1 text-xs leading-5 text-red-700">Hapus presensi dan foto hari ini agar alur WFO/WFH dapat diuji ulang.</p>
                        </div>
                        <form action="{{ route('intern.attendance.reset-today') }}" method="POST" onsubmit="return confirm('Reset presensi hari ini? Data masuk, pulang, koordinat, dan foto akan dihapus.')">
                            @csrf
                            <button type="submit" class="inline-flex min-h-9 w-full shrink-0 items-center justify-center gap-2 rounded-lg border border-red-300 bg-white px-3 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-400 sm:w-auto">
                                <i class="fas fa-rotate-left" aria-hidden="true"></i>Reset Absen (Uji Coba)
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="attendance-form-panel w-full rounded-xl border border-gray-200 bg-white p-4 sm:p-5">

                @if(!$todayAttendance)
                    <form action="{{ route('intern.attendance.check-in') }}" method="POST" enctype="multipart/form-data" class="space-y-3" data-attendance-form data-geofence-active="{{ $geofence?->is_active ? '1' : '0' }}" data-geofence-office-latitude="{{ $geofence?->latitude }}" data-geofence-office-longitude="{{ $geofence?->longitude }}" data-geofence-office-radius="{{ $geofence?->radius_meters }}" data-geofence-office-name="{{ $geofence?->name }}">
                        @csrf
                        <div>
                            <label for="attendance-work-mode" class="mb-1.5 block text-sm font-medium text-gray-300">Mode kerja</label>
                            <select id="attendance-work-mode" name="keterangan" required class="w-full rounded-lg border border-gray-700 bg-[#0B132B] px-3 py-3 text-sm text-white transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                                <option value="" disabled {{ old('keterangan') ? '' : 'selected' }}>Pilih mode kerja</option>
                                <option value="WFO" {{ old('keterangan') === 'WFO' ? 'selected' : '' }}>WFO (Work From Office)</option>
                                <option value="WFH" {{ old('keterangan') === 'WFH' ? 'selected' : '' }}>WFH (Work From Home)</option>
                            </select>
                        </div>
                        <input type="hidden" name="latitude" data-geofence-latitude value="{{ old('latitude') }}">
                        <input type="hidden" name="longitude" data-geofence-longitude value="{{ old('longitude') }}">
                        <div class="hidden rounded-lg border border-blue-200 bg-blue-50 px-3 py-3 text-xs text-blue-800" data-geofence-panel role="status" aria-live="polite">
                            <div class="flex items-start gap-2"><i class="fas fa-location-crosshairs mt-0.5" data-geofence-icon aria-hidden="true"></i><div class="min-w-0"><p class="font-semibold" data-geofence-title>Lokasi WFO diperlukan</p><p class="mt-0.5" data-geofence-status>Izinkan akses lokasi untuk memeriksa jarak dari kantor.</p></div></div>
                            <button type="button" class="mt-2 hidden rounded-md border border-blue-300 bg-white px-2.5 py-1.5 font-semibold text-blue-700 transition hover:bg-blue-100" data-geofence-retry>Coba Cek Lokasi Ulang</button>
                        </div>
                        @error('latitude')<p class="text-xs text-red-600" role="alert">{{ $message }}</p>@enderror
                        @error('longitude')<p class="text-xs text-red-600" role="alert">{{ $message }}</p>@enderror
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-3">
                            <div>
                                <p class="text-sm font-medium text-gray-900">Bukti foto kehadiran</p>
                                <p class="mt-1 text-xs leading-5 text-gray-600">Ambil foto langsung dengan kamera sebelum melakukan presensi.</p>
                            </div>
                            <div class="space-y-2">
                                <p class="text-sm font-medium text-gray-700">Foto kehadiran (wajib)</p>
                                <div class="relative overflow-hidden rounded-lg border border-gray-200 bg-gray-900">
                                    <video class="hidden max-h-64 w-full object-cover" data-camera-video autoplay playsinline muted></video>
                                    <img class="hidden max-h-64 w-full object-contain" data-camera-preview alt="Pratinjau foto kehadiran">
                                    <canvas class="hidden" data-camera-canvas></canvas>
                                    <div class="flex min-h-32 items-center justify-center px-4 py-6 text-center text-sm text-gray-300" data-camera-placeholder>
                                        Kamera belum diaktifkan.
                                    </div>
                                    <div class="absolute inset-0 hidden items-center justify-center bg-gray-950/85 px-5 text-center text-sm font-semibold text-red-200" data-camera-lock role="status" aria-live="polite">
                                        Kamera terkunci sampai lokasi WFO tervalidasi.
                                    </div>
                                </div>
                                <input type="file" name="attendance_photo" accept="image/jpeg" class="hidden" data-camera-photo>
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" class="inline-flex min-h-9 items-center gap-2 rounded-lg bg-blue px-3 py-2 text-sm font-medium text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500" data-camera-start>
                                        <i class="fas fa-camera" aria-hidden="true"></i>Aktifkan Kamera
                                    </button>
                                    <button type="button" class="hidden min-h-9 items-center gap-2 rounded-lg bg-blue px-3 py-2 text-sm font-medium text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500" data-camera-capture>
                                        <i class="fas fa-circle" aria-hidden="true"></i>Ambil Foto
                                    </button>
                                    <button type="button" class="hidden min-h-9 items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500" data-camera-retake>
                                        <i class="fas fa-rotate-left" aria-hidden="true"></i>Ambil Ulang
                                    </button>
                                </div>
                                <p class="text-xs text-gray-600" data-camera-status role="status" aria-live="polite">Foto kamera langsung diperlukan untuk melanjutkan.</p>
                                @error('attendance_photo')
                                    <p class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-lg bg-blue px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue/10 transition hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:ring-offset-[#0F1829]">
                            <i class="fas fa-sign-in-alt" aria-hidden="true"></i><span>Absen Masuk</span>
                        </button>
                    </form>
                @elseif($todayAttendance->check_in_at && !$todayAttendance->check_out_at)
                    <form action="{{ route('intern.attendance.check-out') }}" method="POST" enctype="multipart/form-data" class="space-y-3" data-attendance-form>
                            @csrf
                            <div class="rounded-lg border border-gray-200 bg-gray-50 p-3">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">Bukti foto kehadiran</p>
                                    <p class="mt-1 text-xs leading-5 text-gray-600">Ambil foto langsung dengan kamera sebelum melakukan presensi.</p>
                                </div>
                                <div class="space-y-2">
                                    <p class="text-sm font-medium text-gray-700">Foto kehadiran (wajib)</p>
                                    <div class="overflow-hidden rounded-lg border border-gray-200 bg-gray-900">
                                        <video class="hidden max-h-64 w-full object-cover" data-camera-video autoplay playsinline muted></video>
                                        <img class="hidden max-h-64 w-full object-contain" data-camera-preview alt="Pratinjau foto kehadiran">
                                        <canvas class="hidden" data-camera-canvas></canvas>
                                        <div class="flex min-h-32 items-center justify-center px-4 py-6 text-center text-sm text-gray-300" data-camera-placeholder>
                                            Kamera belum diaktifkan.
                                        </div>
                                    </div>
                                    <input type="file" name="check_out_photo" accept="image/jpeg" class="hidden" data-camera-photo>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" class="inline-flex min-h-9 items-center gap-2 rounded-lg bg-blue px-3 py-2 text-sm font-medium text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500" data-camera-start>
                                            <i class="fas fa-camera" aria-hidden="true"></i>Aktifkan Kamera
                                        </button>
                                        <button type="button" class="hidden min-h-9 items-center gap-2 rounded-lg bg-blue px-3 py-2 text-sm font-medium text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500" data-camera-capture>
                                            <i class="fas fa-circle" aria-hidden="true"></i>Ambil Foto
                                        </button>
                                        <button type="button" class="hidden min-h-9 items-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500" data-camera-retake>
                                            <i class="fas fa-rotate-left" aria-hidden="true"></i>Ambil Ulang
                                        </button>
                                    </div>
                                    <p class="text-xs text-gray-600" data-camera-status role="status" aria-live="polite">Foto kamera langsung diperlukan untuk melanjutkan.</p>
                                    @error('check_out_photo')
                                        <p class="mt-1 text-xs text-red-600" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-lg bg-amber-500 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-amber-500/10 transition hover:bg-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2 focus:ring-offset-[#0F1829]">
                                <i class="fas fa-sign-out-alt" aria-hidden="true"></i><span>Absen Pulang</span>
                            </button>
                    </form>
                @elseif($todayAttendance->check_out_at)
                    <div class="flex items-center gap-3 rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-4 text-green-300" role="status">
                        <i class="fas fa-check-circle text-xl" aria-hidden="true"></i>
                        <div>
                            <p class="font-semibold">Presensi Hari Ini Selesai</p>
                            <p class="mt-1 text-sm text-green-200/80">Masuk {{ substr($todayAttendance->check_in_at, 0, 5) }} · Pulang {{ substr($todayAttendance->check_out_at, 0, 5) }} WIB</p>
                        </div>
                    </div>
                @else
                    <div class="flex items-center gap-3 rounded-lg border border-gray-700 bg-[#0B132B]/70 px-4 py-4 text-gray-300" role="status">
                        <i class="fas fa-info-circle text-blue" aria-hidden="true"></i>
                        Presensi hari ini sudah tercatat.
                    </div>
                @endif
            </div>
        </div>
    </section>

    <section class="card rounded-xl border border-slate-700/60 p-5 sm:p-6" aria-labelledby="leave-request-heading">
        <div class="flex flex-col gap-2 border-b border-gray-700 pb-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue">Pengajuan ketidakhadiran</p>
                <h2 id="leave-request-heading" class="mt-1 text-xl font-semibold text-white">Ajukan Izin atau Sakit</h2>
                <p class="mt-1 max-w-2xl text-sm leading-6 text-gray-400">Gunakan formulir ini untuk pengajuan terjadwal. Alur ini terpisah dari presensi harian dengan kamera.</p>
            </div>
            <span class="inline-flex w-fit items-center gap-1.5 rounded-full border border-gray-700 bg-[#111c3a] px-3 py-1.5 text-xs text-gray-300">
                <i class="fas fa-shield-halved text-blue" aria-hidden="true"></i> Ditinjau supervisor
            </span>
        </div>

        <form action="{{ route('intern.attendance.leave-requests.store') }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-5" id="leave-request-form" novalidate>
            @csrf
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label for="leave-type" class="mb-1.5 block text-sm font-medium text-gray-200">Jenis pengajuan</label>
                    <select id="leave-type" name="type" required class="w-full rounded-lg border border-gray-700 bg-[#0B132B] px-3 py-3 text-sm text-white transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                        <option value="Izin" {{ old('type', 'Izin') === 'Izin' ? 'selected' : '' }}>Izin</option>
                        <option value="Sakit" {{ old('type') === 'Sakit' ? 'selected' : '' }}>Sakit</option>
                    </select>
                    @error('type')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
                    <p class="mt-1 hidden text-xs text-red-400" data-leave-client-error="type"></p>
                </div>
                <div>
                    <label for="leave-start-date" class="mb-1.5 block text-sm font-medium text-gray-200">Tanggal mulai</label>
                    <input id="leave-start-date" type="date" name="start_date" value="{{ old('start_date') }}" min="{{ now('Asia/Jakarta')->toDateString() }}" required class="w-full rounded-lg border border-gray-700 bg-[#0B132B] px-3 py-3 text-sm text-white transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    @error('start_date')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
                    <p class="mt-1 hidden text-xs text-red-400" data-leave-client-error="start_date"></p>
                </div>
                <div>
                    <label for="leave-end-date" class="mb-1.5 block text-sm font-medium text-gray-200">Tanggal selesai</label>
                    <input id="leave-end-date" type="date" name="end_date" value="{{ old('end_date') }}" min="{{ now('Asia/Jakarta')->toDateString() }}" required class="w-full rounded-lg border border-gray-700 bg-[#0B132B] px-3 py-3 text-sm text-white transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    @error('end_date')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
                    <p class="mt-1 hidden text-xs text-red-400" data-leave-client-error="end_date"></p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(18rem,0.75fr)]">
                <div>
                    <label for="leave-reason" class="mb-1.5 block text-sm font-medium text-gray-200">Keterangan / alasan</label>
                    <textarea id="leave-reason" name="reason" rows="4" required maxlength="2000" placeholder="Tuliskan alasan pengajuan secara singkat dan jelas..." class="w-full resize-y rounded-lg border border-gray-700 bg-[#0B132B] px-3 py-3 text-sm leading-6 text-white placeholder:text-gray-500 transition focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">{{ old('reason') }}</textarea>
                    @error('reason')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
                    <p class="mt-1 hidden text-xs text-red-400" data-leave-client-error="reason"></p>
                </div>
                <div>
                    <label for="leave-attachment" class="mb-1.5 block text-sm font-medium text-gray-200">Lampiran bukti <span class="text-gray-500">(wajib untuk Sakit)</span></label>
                    <label for="leave-attachment" class="block min-h-[132px] cursor-pointer rounded-lg border border-dashed border-gray-600 bg-[#0B132B] p-3 text-center transition hover:border-blue-500 hover:bg-[#101b39]">
                        <div class="flex min-h-[106px] flex-col items-center justify-center" data-leave-attachment-empty>
                        <i class="fas fa-cloud-arrow-up text-xl text-blue" aria-hidden="true"></i>
                        <span class="mt-2 text-sm font-medium text-gray-200">Pilih file bukti</span>
                        <span class="mt-1 text-xs text-gray-500">JPG, JPEG, PNG, WEBP, atau PDF · maks. 5 MB</span>
                        </div>
                        <div class="hidden" data-leave-attachment-image-preview>
                            <img src="" alt="Pratinjau lampiran bukti" class="mx-auto h-28 w-full rounded-lg bg-gray-900 object-contain sm:h-36" data-leave-attachment-image>
                            <div class="mt-2 flex items-center justify-between gap-2 text-left">
                                <span class="min-w-0 truncate text-xs text-blue-300" data-leave-attachment-image-name></span>
                                <span class="shrink-0 text-xs font-medium text-gray-300">Ganti file</span>
                            </div>
                        </div>
                        <div class="hidden min-h-[106px] flex-col items-center justify-center" data-leave-attachment-pdf-preview>
                            <i class="fas fa-file-pdf text-3xl text-rose-400" aria-hidden="true"></i>
                            <span class="mt-2 max-w-full truncate text-sm font-medium text-gray-200" data-leave-attachment-pdf-name></span>
                            <span class="mt-1 text-xs text-gray-500">Dokumen PDF dipilih - klik untuk mengganti</span>
                        </div>
                    </label>
                    <input id="leave-attachment" type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" class="sr-only">
                    <div class="mt-2 flex items-center justify-between gap-3">
                        <p class="min-h-5 text-xs text-gray-500" data-leave-attachment-status aria-live="polite"></p>
                        <button type="button" class="hidden shrink-0 rounded-lg border border-gray-700 px-2.5 py-1.5 text-xs font-medium text-gray-300 transition hover:border-rose-400 hover:text-rose-300 focus:outline-none focus:ring-2 focus:ring-blue-500" data-leave-attachment-clear>Hapus file</button>
                    </div>
                    @error('attachment')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
                    <p class="mt-1 hidden text-xs text-red-400" data-leave-client-error="attachment"></p>
                </div>
            </div>

            <div class="flex flex-col gap-3 border-t border-gray-700 pt-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs leading-5 text-gray-500">Pengajuan akan berstatus <span class="font-medium text-gray-300">Menunggu</span> sampai ditinjau supervisor.</p>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-blue px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue/10 transition hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:ring-offset-[#0F1829]" data-leave-submit>
                    <i class="fas fa-paper-plane" aria-hidden="true"></i><span data-leave-submit-label>Kirim Pengajuan</span>
                </button>
            </div>
        </form>
    </section>

    <section class="card rounded-xl p-5 sm:p-6" aria-labelledby="leave-history-heading">
        <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 id="leave-history-heading" class="text-lg font-semibold text-white">Riwayat Izin &amp; Sakit</h2>
                <p class="mt-1 text-xs text-gray-500">Pantau status pengajuan dan bukti yang pernah dikirim.</p>
            </div>
            <span class="text-xs text-gray-500">{{ $leaveRequests->total() }} pengajuan</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px]">
                <thead>
                    <tr class="border-b border-gray-700 text-left text-xs font-semibold uppercase tracking-wider text-gray-400">
                        <th class="pb-3">Jenis</th>
                        <th class="pb-3">Rentang tanggal</th>
                        <th class="pb-3">Keterangan</th>
                        <th class="pb-3">Status</th>
                        <th class="pb-3 text-center">Bukti</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    @forelse($leaveRequests as $leaveRequest)
                        <tr class="border-b border-gray-800 align-top">
                            <td class="py-4 font-semibold text-white">{{ $leaveRequest->type }}</td>
                            <td class="whitespace-nowrap py-4 text-gray-300">{{ $leaveRequest->start_date->format('d M Y') }} - {{ $leaveRequest->end_date->format('d M Y') }}</td>
                            <td class="max-w-xs whitespace-normal py-4 text-gray-400">{{ $leaveRequest->reason }}</td>
                            <td class="py-4">
                                @if($leaveRequest->status === 'Disetujui')
                                    <span class="inline-flex rounded-full border border-emerald-500/30 bg-emerald-500/10 px-2.5 py-1 text-xs font-medium text-emerald-300">Disetujui</span>
                                @elseif($leaveRequest->status === 'Ditolak')
                                    <span class="inline-flex rounded-full border border-rose-500/30 bg-rose-500/10 px-2.5 py-1 text-xs font-medium text-rose-300">Ditolak</span>
                                @else
                                    <span class="inline-flex rounded-full border border-amber-500/30 bg-amber-500/10 px-2.5 py-1 text-xs font-medium text-amber-300">Menunggu</span>
                                @endif
                                @if($leaveRequest->supervisor_note)
                                    <p class="mt-2 max-w-xs text-xs leading-5 text-gray-500">Catatan: {{ $leaveRequest->supervisor_note }}</p>
                                @endif
                            </td>
                            <td class="py-4 text-center">
                                @if($leaveRequest->attachment_path)
                                    <a href="{{ route('intern.attendance.leave-requests.attachment', $leaveRequest->id) }}" data-leave-proof-preview data-file-name="{{ $leaveRequest->attachment_name ?: 'Bukti pengajuan' }}" data-file-type="{{ strtolower(pathinfo($leaveRequest->attachment_name ?: '', PATHINFO_EXTENSION)) }}" data-file-size="{{ \Illuminate\Support\Facades\Storage::disk('local')->exists($leaveRequest->attachment_path) ? \Illuminate\Support\Facades\Storage::disk('local')->size($leaveRequest->attachment_path) : '' }}" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-700 px-2.5 py-1.5 text-xs font-medium text-gray-300 transition hover:border-blue-500 hover:text-blue-300" aria-haspopup="dialog">
                                        <i class="fas fa-eye" aria-hidden="true"></i>Lihat
                                    </a>
                                @else
                                    <span class="text-xs text-gray-600">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-sm text-gray-500">Belum ada pengajuan Izin atau Sakit.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $leaveRequests->links() }}</div>
    </section>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="intern-attendance-stat card cursor-default rounded-xl p-5 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-md sm:p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-gray-400 text-sm">Total Hadir</p>
                    <p class="text-3xl font-bold text-white mt-1">{{ $attendanceCounts->get('Hadir', 0) + $attendanceCounts->get('Terlambat', 0) }}</p>
                </div>
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-green-50 text-green-700">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="m8.5 12 2.25 2.25L15.75 9"></path>
                    </svg>
                </div>
            </div>
        </div>
        <div class="intern-attendance-stat card cursor-default rounded-xl p-5 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-md sm:p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-gray-400 text-sm">Total Izin</p>
                    <p class="text-3xl font-bold text-white mt-1">{{ $attendanceCounts->get('Izin', 0) }}</p>
                </div>
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="M12 7v5l3 2"></path>
                    </svg>
                </div>
            </div>
        </div>
        <div class="intern-attendance-stat card cursor-default rounded-xl p-5 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-md sm:p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-gray-400 text-sm">Total Sakit</p>
                    <p class="text-3xl font-bold text-white mt-1">{{ $attendanceCounts->get('Sakit', 0) }}</p>
                </div>
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-700">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M10 5h4v5h5v4h-5v5h-4v-5H5v-4h5z"></path>
                    </svg>
                </div>
            </div>
        </div>
        <div class="intern-attendance-stat card cursor-default rounded-xl p-5 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-md sm:p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-gray-400 text-sm">Persentase Kehadiran</p>
                    <p class="text-3xl font-bold text-white mt-1">{{ number_format($attendancePercentage, 1) }}%</p>
                </div>
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3v9h9"></path>
                        <path d="M20.2 15A9 9 0 1 1 9 3.8"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <div class="card rounded-xl p-5 sm:p-6">
        <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <h3 class="text-lg font-semibold text-white">Riwayat Kehadiran</h3>
            <p class="text-xs text-gray-500">Jam ditampilkan dalam WIB</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="text-left text-gray-400 text-sm border-b border-gray-700">
                        <th class="pb-3">Tanggal</th>
                        <th class="pb-3">Status</th>
                        <th class="pb-3">Absen Masuk</th>
                        <th class="pb-3">Absen Pulang</th>
                        <th class="pb-3">Keterangan</th>
                        <th class="pb-3 text-center">Foto Kehadiran</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    @forelse($attendances as $attendance)
                    <tr class="table-row border-b border-gray-800">
                        <td class="py-3 text-white">{{ $attendance->date->format('d M Y') }}</td>
                        <td class="py-3">
                            @if($attendance->status === 'Hadir')
                                <span class="px-2 py-1 bg-green-500/20 text-green-400 rounded text-xs">Hadir</span>
                            @elseif($attendance->status === 'Terlambat')
                                <span class="px-2 py-1 bg-orange-500/20 text-orange-300 rounded text-xs">Terlambat</span>
                            @elseif($attendance->status === 'Izin')
                                <span class="px-2 py-1 bg-yellow-500/20 text-yellow-400 rounded text-xs">Izin</span>
                            @else
                                <span class="px-2 py-1 bg-red-500/20 text-red-400 rounded text-xs">Sakit</span>
                            @endif
                        </td>
                        <td class="py-3 text-gray-300">{{ $attendance->check_in_at ? substr($attendance->check_in_at, 0, 5) . ' WIB' : '-' }}</td>
                        <td class="py-3 text-gray-300">{{ $attendance->check_out_at ? substr($attendance->check_out_at, 0, 5) . ' WIB' : '-' }}</td>
                        <td class="py-3 text-gray-300">{{ $attendance->keterangan ?? '-' }}</td>
                        <td class="py-3 align-middle">
                            @if($attendance->attendance_photo)
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('intern.attendance.photo', ['id' => $attendance->id, 'type' => 'check-in']) }}" class="block" data-attendance-photo aria-label="Lihat foto absen masuk">
                                        <img src="{{ route('intern.attendance.photo', ['id' => $attendance->id, 'type' => 'check-in']) }}" alt="Foto absen masuk" title="Foto absen masuk" loading="lazy" class="h-10 w-10 rounded-lg border border-gray-200 object-cover shadow-sm transition hover:scale-105">
                                    </a>
                                </div>
                            @endif
                            @if($attendance->check_out_photo)
                                <div class="mt-2 flex items-center justify-center gap-2">
                                    <a href="{{ route('intern.attendance.photo', ['id' => $attendance->id, 'type' => 'check-out']) }}" class="block" data-attendance-photo aria-label="Lihat foto absen pulang">
                                        <img src="{{ route('intern.attendance.photo', ['id' => $attendance->id, 'type' => 'check-out']) }}" alt="Foto absen pulang" title="Foto absen pulang" loading="lazy" class="h-10 w-10 rounded-lg border border-gray-200 object-cover shadow-sm transition hover:scale-105">
                                    </a>
                                </div>
                            @endif
                            @if(!$attendance->attendance_photo && !$attendance->check_out_photo)
                                <span class="text-gray-500">-</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-gray-400">Belum ada data presensi</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $attendances->links() }}
    </div>
</div>

<div id="attendance-photo-modal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/75 p-4" role="dialog" aria-modal="true" aria-label="Foto bukti presensi">
    <div class="relative w-full max-w-3xl rounded-xl bg-white p-3 shadow-2xl sm:p-4">
        <button type="button" class="absolute right-5 top-5 z-10 rounded-full bg-black/60 px-3 py-1.5 text-sm font-medium text-white hover:bg-black/80" data-photo-modal-close aria-label="Tutup foto">Tutup</button>
        <img class="mx-auto max-h-[85vh] w-full rounded-lg object-contain" data-photo-modal-image alt="Foto bukti presensi ukuran penuh">
    </div>
</div>

@include('shared.leave-proof-modal')
{{-- Shared proof preview modal is rendered above. --}}
<!--
    <div class="flex max-h-[min(88vh,800px)] w-full max-w-3xl translate-y-1 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl shadow-slate-950/30 opacity-0 transition duration-200 ease-out" data-leave-proof-panel>
        <header class="flex shrink-0 items-start justify-between gap-4 border-b border-slate-200 px-5 py-4 sm:px-6 sm:py-5">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-blue-700">NawaTara InternTrack</p>
                <h2 id="leave-proof-modal-title" class="mt-1 text-lg font-semibold tracking-tight text-slate-900 sm:text-xl">Preview Lampiran</h2>
                <p class="mt-1 text-xs text-slate-500 sm:text-sm">Dokumen pendukung pengajuan Izin / Sakit</p>
            </div>
            <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2" data-leave-proof-close aria-label="Tutup preview bukti">
                <i class="fas fa-xmark text-lg" aria-hidden="true"></i>
            </button>
        </header>
        <div class="min-h-0 overflow-x-hidden overflow-y-auto bg-slate-50 p-4 sm:p-6">
            <div class="flex min-h-[220px] items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-100 p-3 sm:min-h-[390px] sm:p-5" data-leave-proof-stage>
                <img src="" alt="Preview bukti pengajuan" class="hidden max-h-[54vh] max-w-full rounded-lg object-contain shadow-sm" data-leave-proof-image>
                <iframe src="" title="Preview PDF bukti pengajuan" class="hidden h-[54vh] min-h-[320px] w-full max-w-2xl rounded-lg border border-slate-200 bg-white shadow-sm" data-leave-proof-pdf></iframe>
                <div class="hidden flex-col items-center justify-center text-center text-slate-500" data-leave-proof-unavailable>
                    <i class="fas fa-file-circle-exclamation text-3xl text-slate-400" aria-hidden="true"></i>
                    <p class="mt-3 text-sm">Format bukti tidak dapat dipratinjau.</p>
                </div>
            </div>
            <div class="mt-4 flex items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700" data-leave-proof-file-icon>
                    <i class="fas fa-file-lines" aria-hidden="true"></i>
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900" data-leave-proof-file-name>Bukti pengajuan</p>
                    <p class="mt-0.5 text-xs uppercase tracking-wide text-slate-500"><span data-leave-proof-file-type>Dokumen</span><span class="mx-1 text-slate-300">·</span><span data-leave-proof-file-size>Ukuran tidak tersedia</span></p>
                </div>
            </div>
        </div>
    </div>
</div>
-->

@push('scripts')
<script>
    const leaveRequestForm = document.getElementById('leave-request-form');
    if (leaveRequestForm) {
        const leaveType = document.getElementById('leave-type');
        const leaveStartDate = document.getElementById('leave-start-date');
        const leaveEndDate = document.getElementById('leave-end-date');
        const leaveAttachment = document.getElementById('leave-attachment');
        const leaveAttachmentEmpty = leaveRequestForm.querySelector('[data-leave-attachment-empty]');
        const leaveAttachmentImagePreview = leaveRequestForm.querySelector('[data-leave-attachment-image-preview]');
        const leaveAttachmentImage = leaveRequestForm.querySelector('[data-leave-attachment-image]');
        const leaveAttachmentImageName = leaveRequestForm.querySelector('[data-leave-attachment-image-name]');
        const leaveAttachmentPdfPreview = leaveRequestForm.querySelector('[data-leave-attachment-pdf-preview]');
        const leaveAttachmentPdfName = leaveRequestForm.querySelector('[data-leave-attachment-pdf-name]');
        const leaveAttachmentStatus = leaveRequestForm.querySelector('[data-leave-attachment-status]');
        const leaveAttachmentClear = leaveRequestForm.querySelector('[data-leave-attachment-clear]');
        const leaveSubmit = leaveRequestForm.querySelector('[data-leave-submit]');
        const leaveSubmitLabel = leaveRequestForm.querySelector('[data-leave-submit-label]');
        const leaveToday = '{{ now('Asia/Jakarta')->toDateString() }}';
        const leaveClientErrors = {};
        leaveRequestForm.querySelectorAll('[data-leave-client-error]').forEach((element) => {
            leaveClientErrors[element.dataset.leaveClientError] = element;
        });
        let leaveAttachmentPreviewUrl = null;

        const clearLeaveClientError = (field) => {
            const error = leaveClientErrors[field];
            if (!error) return;

            error.textContent = '';
            error.classList.add('hidden');
        };

        const setLeaveClientError = (field, message, input) => {
            const error = leaveClientErrors[field];
            if (error) {
                error.textContent = message;
                error.classList.remove('hidden');
            }
            if (input) input.setAttribute('aria-invalid', 'true');
        };

        const clearLeaveClientErrors = () => {
            Object.keys(leaveClientErrors).forEach((field) => clearLeaveClientError(field));
            [leaveType, leaveStartDate, leaveEndDate, document.getElementById('leave-reason'), leaveAttachment]
                .forEach((input) => input?.removeAttribute('aria-invalid'));
        };

        const syncAttachmentRequirement = () => {
            leaveAttachment.required = leaveType.value === 'Sakit';
        };

        const syncLeaveDateRange = () => {
            const minimumEndDate = leaveStartDate.value && leaveStartDate.value > leaveToday
                ? leaveStartDate.value
                : leaveToday;

            leaveEndDate.min = minimumEndDate;
            if (leaveEndDate.value && leaveEndDate.value < minimumEndDate) {
                leaveEndDate.value = minimumEndDate;
            }
        };

        leaveStartDate.addEventListener('change', syncLeaveDateRange);
        leaveStartDate.addEventListener('input', syncLeaveDateRange);
        syncLeaveDateRange();
        leaveType.addEventListener('change', () => {
            syncAttachmentRequirement();
            clearLeaveClientError('type');
            clearLeaveClientError('attachment');
        });
        syncAttachmentRequirement();

        leaveStartDate.addEventListener('input', () => clearLeaveClientError('start_date'));
        leaveEndDate.addEventListener('input', () => clearLeaveClientError('end_date'));
        document.getElementById('leave-reason').addEventListener('input', () => clearLeaveClientError('reason'));

        const resetLeaveAttachmentPreview = () => {
            if (leaveAttachmentPreviewUrl) {
                URL.revokeObjectURL(leaveAttachmentPreviewUrl);
                leaveAttachmentPreviewUrl = null;
            }

            leaveAttachmentEmpty.classList.remove('hidden');
            leaveAttachmentImagePreview.classList.add('hidden');
            leaveAttachmentPdfPreview.classList.add('hidden');
            leaveAttachmentPdfPreview.classList.remove('flex');
            leaveAttachmentClear.classList.add('hidden');
            leaveAttachmentImage.removeAttribute('src');
            leaveAttachmentImageName.textContent = '';
            leaveAttachmentPdfName.textContent = '';
            leaveAttachmentStatus.textContent = '';
            leaveAttachmentStatus.classList.remove('text-red-400', 'text-emerald-300');
        };

        const showLeaveAttachment = (file) => {
            const imageTypes = ['image/jpeg', 'image/png', 'image/webp'];
            const isImage = imageTypes.includes(file.type);
            const isPdf = file.type === 'application/pdf' || file.name.toLocaleLowerCase().endsWith('.pdf');

            if ((!isImage && !isPdf) || file.size > 5 * 1024 * 1024) {
                leaveAttachment.value = '';
                resetLeaveAttachmentPreview();
                leaveAttachmentStatus.textContent = !isImage && !isPdf
                    ? 'Format file tidak didukung.'
                    : 'Ukuran file maksimal 5 MB.';
                leaveAttachmentStatus.classList.add('text-red-400');
                return;
            }

            resetLeaveAttachmentPreview();
            leaveAttachmentClear.classList.remove('hidden');
            leaveAttachmentStatus.textContent = 'File siap dikirim.';
            leaveAttachmentStatus.classList.add('text-emerald-300');

            if (isImage) {
                leaveAttachmentPreviewUrl = URL.createObjectURL(file);
                leaveAttachmentImage.src = leaveAttachmentPreviewUrl;
                leaveAttachmentImageName.textContent = file.name;
                leaveAttachmentEmpty.classList.add('hidden');
                leaveAttachmentImagePreview.classList.remove('hidden');
                return;
            }

            leaveAttachmentPdfName.textContent = file.name;
            leaveAttachmentEmpty.classList.add('hidden');
            leaveAttachmentPdfPreview.classList.remove('hidden');
            leaveAttachmentPdfPreview.classList.add('flex');
        };

        leaveAttachment.addEventListener('change', () => {
            if (leaveAttachment.files[0]) showLeaveAttachment(leaveAttachment.files[0]);
        });

        leaveAttachmentClear.addEventListener('click', (event) => {
            event.preventDefault();
            leaveAttachment.value = '';
            resetLeaveAttachmentPreview();
            clearLeaveClientError('attachment');
        });

        window.addEventListener('pagehide', () => {
            if (leaveAttachmentPreviewUrl) URL.revokeObjectURL(leaveAttachmentPreviewUrl);
        }, { once: true });

        const resetLeaveSubmitState = () => {
            leaveSubmit.disabled = false;
            leaveSubmit.classList.remove('cursor-not-allowed', 'opacity-70');
            leaveSubmit.querySelector('i').className = 'fas fa-paper-plane';
            leaveSubmitLabel.textContent = 'Kirim Pengajuan';
        };

        const validateLeaveRequest = () => {
            clearLeaveClientErrors();
            let firstInvalid = null;
            const reason = document.getElementById('leave-reason');
            const selectedFile = leaveAttachment.files[0];
            const minimumEndDate = leaveStartDate.value && leaveStartDate.value > leaveToday
                ? leaveStartDate.value
                : leaveToday;

            const invalid = (field, message, input) => {
                setLeaveClientError(field, message, input);
                if (!firstInvalid) firstInvalid = input;
            };

            if (!leaveType.value) invalid('type', 'Pilih jenis pengajuan.', leaveType);
            if (!leaveStartDate.value) {
                invalid('start_date', 'Tanggal mulai wajib diisi.', leaveStartDate);
            } else if (leaveStartDate.value < leaveToday) {
                invalid('start_date', 'Tanggal mulai harus hari ini atau setelahnya.', leaveStartDate);
            }

            if (!leaveEndDate.value) {
                invalid('end_date', 'Tanggal selesai wajib diisi.', leaveEndDate);
            } else if (leaveEndDate.value < minimumEndDate) {
                invalid('end_date', 'Tanggal selesai tidak boleh sebelum tanggal mulai.', leaveEndDate);
            }

            if (!reason.value.trim()) invalid('reason', 'Keterangan atau alasan wajib diisi.', reason);

            if (leaveType.value === 'Sakit' && !selectedFile) {
                invalid('attachment', 'Lampiran bukti wajib diisi untuk pengajuan sakit.', leaveAttachment);
            }

            return { valid: !firstInvalid, firstInvalid };
        };

        leaveRequestForm.addEventListener('submit', (event) => {
            const validation = validateLeaveRequest();
            if (!validation.valid) {
                event.preventDefault();
                resetLeaveSubmitState();
                validation.firstInvalid?.focus();
                return;
            }

            leaveSubmit.disabled = true;
            leaveSubmit.classList.add('cursor-not-allowed', 'opacity-70');
            leaveSubmit.querySelector('i').className = 'fas fa-spinner fa-spin';
            leaveSubmitLabel.textContent = 'Mengirim...';
        });

        window.addEventListener('pageshow', resetLeaveSubmitState);
    }

    /* Shared leave-proof preview behavior is loaded by the partial.
    const leaveProofModal = document.getElementById('leave-proof-modal');
    const leaveProofImage = leaveProofModal.querySelector('[data-leave-proof-image]');
    const leaveProofPdf = leaveProofModal.querySelector('[data-leave-proof-pdf]');
    const leaveProofUnavailable = leaveProofModal.querySelector('[data-leave-proof-unavailable]');
    const leaveProofPanel = leaveProofModal.querySelector('[data-leave-proof-panel]');
    const leaveProofFileName = leaveProofModal.querySelector('[data-leave-proof-file-name]');
    const leaveProofFileType = leaveProofModal.querySelector('[data-leave-proof-file-type]');
    const leaveProofFileSize = leaveProofModal.querySelector('[data-leave-proof-file-size]');
    const leaveProofFileIcon = leaveProofModal.querySelector('[data-leave-proof-file-icon] i');
    let activeLeaveProofTrigger = null;
    let leaveProofCloseTimer = null;

    const closeLeaveProofModal = () => {
        window.clearTimeout(leaveProofCloseTimer);
        leaveProofModal.classList.add('opacity-0');
        leaveProofPanel.classList.add('translate-y-1', 'opacity-0');
        leaveProofImage.removeAttribute('src');
        leaveProofPdf.removeAttribute('src');
        document.body.classList.remove('overflow-hidden');
        leaveProofCloseTimer = window.setTimeout(() => {
            leaveProofModal.classList.add('hidden');
            leaveProofModal.classList.remove('flex');
            activeLeaveProofTrigger?.focus();
            activeLeaveProofTrigger = null;
        }, 200);
    };

    const openLeaveProofModal = (trigger) => {
        const fileType = (trigger.dataset.fileType || '').toLowerCase();
        const isImage = ['jpg', 'jpeg', 'png', 'webp'].includes(fileType);
        const isPdf = fileType === 'pdf';

        activeLeaveProofTrigger = trigger;
        window.clearTimeout(leaveProofCloseTimer);
        leaveProofImage.classList.add('hidden');
        leaveProofPdf.classList.add('hidden');
        leaveProofUnavailable.classList.add('hidden');
        leaveProofUnavailable.classList.remove('flex');
        leaveProofImage.removeAttribute('src');
        leaveProofPdf.removeAttribute('src');
        leaveProofFileName.textContent = trigger.dataset.fileName || 'Bukti pengajuan';
        const readableType = isImage ? fileType.toUpperCase() : (isPdf ? 'PDF' : 'Dokumen');
        const sizeInBytes = Number(trigger.dataset.fileSize || 0);
        leaveProofFileType.textContent = readableType;
        leaveProofFileSize.textContent = sizeInBytes > 0
            ? `${(sizeInBytes / 1024 / 1024).toFixed(2)} MB`
            : 'Ukuran tidak tersedia';
        leaveProofFileIcon.className = isPdf ? 'fas fa-file-pdf text-rose-600' : 'fas fa-file-image text-blue-700';

        if (isImage) {
            leaveProofImage.src = trigger.href;
            leaveProofImage.classList.remove('hidden');
        } else if (isPdf) {
            leaveProofPdf.src = trigger.href;
            leaveProofPdf.classList.remove('hidden');
        } else {
            leaveProofUnavailable.classList.remove('hidden');
            leaveProofUnavailable.classList.add('flex');
        }

        leaveProofModal.classList.remove('hidden');
        leaveProofModal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
        window.requestAnimationFrame(() => {
            leaveProofModal.classList.remove('opacity-0');
            leaveProofPanel.classList.remove('translate-y-1', 'opacity-0');
            leaveProofModal.querySelector('[data-leave-proof-close]').focus();
        });
    };

    document.querySelectorAll('[data-leave-proof-preview]').forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            event.preventDefault();
            openLeaveProofModal(trigger);
        });
    });

    leaveProofModal.querySelectorAll('[data-leave-proof-close]').forEach((button) => {
        button.addEventListener('click', closeLeaveProofModal);
    });

    leaveProofModal.addEventListener('click', (event) => {
        if (event.target === leaveProofModal) closeLeaveProofModal();
    });

    */
    const attendancePhotoModal = document.getElementById('attendance-photo-modal');
    const attendancePhotoModalImage = attendancePhotoModal.querySelector('[data-photo-modal-image]');
    const closeAttendancePhotoModal = () => {
        attendancePhotoModal.classList.add('hidden');
        attendancePhotoModal.classList.remove('flex');
        attendancePhotoModalImage.removeAttribute('src');
    };
    document.querySelectorAll('[data-attendance-photo]').forEach((photoLink) => {
        photoLink.addEventListener('click', (event) => {
            event.preventDefault();
            attendancePhotoModalImage.src = photoLink.href;
            attendancePhotoModal.classList.remove('hidden');
            attendancePhotoModal.classList.add('flex');
        });
    });
    attendancePhotoModal.querySelectorAll('[data-photo-modal-close]').forEach((button) => {
        button.addEventListener('click', closeAttendancePhotoModal);
    });
    attendancePhotoModal.addEventListener('click', (event) => {
        if (event.target === attendancePhotoModal) closeAttendancePhotoModal();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAttendancePhotoModal();
            if (!leaveProofModal.classList.contains('hidden')) closeLeaveProofModal();
        }
    });

    document.querySelectorAll('[data-attendance-form]').forEach((form) => {
        const cameraStartButton = form.querySelector('[data-camera-start]');
        const cameraCaptureButton = form.querySelector('[data-camera-capture]');
        const cameraRetakeButton = form.querySelector('[data-camera-retake]');
        const cameraVideo = form.querySelector('[data-camera-video]');
        const cameraPreview = form.querySelector('[data-camera-preview]');
        const cameraCanvas = form.querySelector('[data-camera-canvas]');
        const cameraPlaceholder = form.querySelector('[data-camera-placeholder]');
        const cameraPhoto = form.querySelector('[data-camera-photo]');
        const cameraStatus = form.querySelector('[data-camera-status]');
        const cameraLock = form.querySelector('[data-camera-lock]');
        let cameraStream = null;
        let cameraPreviewUrl = null;
        let cameraLocked = false;

        const stopCamera = () => {
            if (cameraStream) {
                cameraStream.getTracks().forEach((track) => track.stop());
                cameraStream = null;
            }
            cameraVideo.srcObject = null;
        };

        const clearPhoto = () => {
            cameraPhoto.value = '';
            if (cameraPreviewUrl) URL.revokeObjectURL(cameraPreviewUrl);
            cameraPreviewUrl = null;
            cameraPreview.removeAttribute('src');
            cameraVideo.classList.add('hidden');
            cameraPreview.classList.add('hidden');
            cameraCaptureButton.classList.add('hidden');
            cameraRetakeButton.classList.add('hidden');
            cameraStartButton.classList.remove('hidden');
            cameraPlaceholder.classList.remove('hidden');
            stopCamera();
        };

        const setCameraLocked = (locked, message = 'Kamera terkunci sampai lokasi WFO tervalidasi.') => {
            cameraLocked = locked;
            if (locked) {
                clearPhoto();
                cameraStartButton.disabled = true;
                cameraCaptureButton.disabled = true;
                cameraRetakeButton.disabled = true;
                [cameraStartButton, cameraCaptureButton, cameraRetakeButton].forEach((button) => button.classList.add('pointer-events-none', 'cursor-not-allowed', 'opacity-50'));
                if (cameraLock) {
                    cameraLock.textContent = message;
                    cameraLock.classList.remove('hidden');
                    cameraLock.classList.add('flex');
                }
                cameraStatus.textContent = message;
                cameraStatus.classList.remove('text-green-700');
                cameraStatus.classList.add('text-red-600');
                return;
            }

            cameraStartButton.disabled = false;
            cameraCaptureButton.disabled = false;
            cameraRetakeButton.disabled = false;
            [cameraStartButton, cameraCaptureButton, cameraRetakeButton].forEach((button) => button.classList.remove('pointer-events-none', 'cursor-not-allowed', 'opacity-50'));
            if (cameraLock) {
                cameraLock.classList.add('hidden');
                cameraLock.classList.remove('flex');
            }
            if (!cameraPhoto.files.length) {
                cameraStatus.textContent = 'Foto kamera langsung diperlukan untuk melanjutkan.';
                cameraStatus.classList.remove('text-red-600', 'text-green-700');
            }
        };
        form.setCameraLocked = setCameraLocked;

        const startCamera = async () => {
            if (cameraLocked) return;
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                cameraStatus.textContent = 'Kamera tidak tersedia. Buka halaman melalui HTTPS atau localhost dan gunakan browser yang mendukung kamera.';
                cameraStatus.classList.add('text-red-600');
                return;
            }

            cameraStartButton.disabled = true;
            cameraStatus.classList.remove('text-red-600', 'text-green-700');
            cameraStatus.textContent = 'Meminta izin kamera...';
            try {
                stopCamera();
                cameraStream = await navigator.mediaDevices.getUserMedia({
                    audio: false,
                    video: { facingMode: 'user' }
                });
                cameraVideo.srcObject = cameraStream;
                await cameraVideo.play();
                cameraVideo.classList.remove('hidden');
                cameraPreview.classList.add('hidden');
                cameraPlaceholder.classList.add('hidden');
                cameraCaptureButton.classList.remove('hidden');
                cameraStartButton.classList.add('hidden');
                cameraRetakeButton.classList.add('hidden');
                cameraStatus.textContent = 'Posisikan wajah di dalam bingkai, lalu ambil foto.';
            } catch (error) {
                stopCamera();
                const messages = {
                    NotAllowedError: 'Izin kamera ditolak. Aktifkan izin kamera pada browser untuk melanjutkan.',
                    NotFoundError: 'Kamera tidak ditemukan pada perangkat ini.',
                    NotReadableError: 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.'
                };
                cameraStatus.textContent = messages[error.name] || 'Kamera gagal diaktifkan. Periksa izin perangkat lalu coba lagi.';
                cameraStatus.classList.add('text-red-600');
                cameraStartButton.disabled = false;
            }
        };

        cameraStartButton.addEventListener('click', startCamera);
        cameraRetakeButton.addEventListener('click', () => {
            if (cameraLocked) return;
            clearPhoto();
            cameraStatus.textContent = 'Ambil foto ulang untuk melanjutkan presensi.';
            startCamera();
        });
        cameraCaptureButton.addEventListener('click', () => {
            if (cameraLocked) return;
            if (!cameraVideo.videoWidth || !cameraVideo.videoHeight) {
                cameraStatus.textContent = 'Kamera belum siap. Tunggu sebentar lalu coba lagi.';
                cameraStatus.classList.add('text-red-600');
                return;
            }

            const scale = Math.min(1, 1280 / cameraVideo.videoWidth, 1280 / cameraVideo.videoHeight);
            cameraCanvas.width = Math.round(cameraVideo.videoWidth * scale);
            cameraCanvas.height = Math.round(cameraVideo.videoHeight * scale);
            cameraCanvas.getContext('2d').drawImage(cameraVideo, 0, 0, cameraCanvas.width, cameraCanvas.height);
            cameraCaptureButton.disabled = true;
            cameraCanvas.toBlob((blob) => {
                if (!blob) {
                    cameraStatus.textContent = 'Foto gagal diproses. Silakan ambil ulang.';
                    cameraStatus.classList.add('text-red-600');
                    cameraCaptureButton.disabled = false;
                    return;
                }

                try {
                    const file = new File([blob], 'attendance-selfie.jpg', { type: 'image/jpeg' });
                    const transfer = new DataTransfer();
                    transfer.items.add(file);
                    cameraPhoto.files = transfer.files;
                    cameraPreviewUrl = URL.createObjectURL(blob);
                    cameraPreview.src = cameraPreviewUrl;
                    cameraVideo.classList.add('hidden');
                    cameraPreview.classList.remove('hidden');
                    cameraCaptureButton.classList.add('hidden');
                    cameraRetakeButton.classList.remove('hidden');
                    cameraCaptureButton.disabled = false;
                    cameraStatus.textContent = 'Foto siap digunakan. Anda dapat mengambil ulang sebelum mengirim presensi.';
                    cameraStatus.classList.remove('text-red-600');
                    cameraStatus.classList.add('text-green-700');
                    stopCamera();
                } catch (error) {
                    cameraStatus.textContent = 'Browser tidak dapat menyiapkan foto kamera. Gunakan browser versi terbaru lalu coba lagi.';
                    cameraStatus.classList.add('text-red-600');
                    cameraCaptureButton.disabled = false;
                }
            }, 'image/jpeg', 0.82);
        });

        form.addEventListener('submit', (event) => {
            if (cameraLocked) {
                event.preventDefault();
                cameraStatus.textContent = 'Kamera terkunci. Presensi WFO memerlukan lokasi yang berada dalam radius kantor.';
                return;
            }
            if (!cameraPhoto.files.length) {
                event.preventDefault();
                cameraStatus.textContent = 'Ambil foto langsung dengan kamera sebelum mengirim presensi.';
                cameraStatus.classList.add('text-red-600');
                cameraStartButton.focus();
            }
        });

        window.addEventListener('pagehide', () => {
            stopCamera();
            if (cameraPreviewUrl) URL.revokeObjectURL(cameraPreviewUrl);
        }, { once: true });
    });

    const attendanceLiveClock = document.getElementById('attendance-live-clock');
    if (attendanceLiveClock) {
        const updateAttendanceClock = () => {
            attendanceLiveClock.textContent = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hourCycle: 'h23'
            }).format(new Date());
        };
        updateAttendanceClock();
        window.setInterval(updateAttendanceClock, 1000);
    }

    const checkInForm = document.querySelector('form[data-geofence-active]');
    if (checkInForm) {
        const workMode = checkInForm.querySelector('#attendance-work-mode');
        const geofencePanel = checkInForm.querySelector('[data-geofence-panel]');
        const geofenceTitle = checkInForm.querySelector('[data-geofence-title]');
        const geofenceIcon = checkInForm.querySelector('[data-geofence-icon]');
        const geofenceStatus = checkInForm.querySelector('[data-geofence-status]');
        const geofenceRetry = checkInForm.querySelector('[data-geofence-retry]');
        const latitudeInput = checkInForm.querySelector('[data-geofence-latitude]');
        const longitudeInput = checkInForm.querySelector('[data-geofence-longitude]');
        const geofenceActive = checkInForm.dataset.geofenceActive === '1';
        const officeLatitude = Number(checkInForm.dataset.geofenceOfficeLatitude);
        const officeLongitude = Number(checkInForm.dataset.geofenceOfficeLongitude);
        const officeRadius = Number(checkInForm.dataset.geofenceOfficeRadius);
        const officeName = checkInForm.dataset.geofenceOfficeName || 'lokasi kantor';
        let locationValid = false;
        let locationRequestId = 0;
        const selectedModeText = () => workMode.options[workMode.selectedIndex]?.text?.toUpperCase() || '';
        const isWfoMode = () => {
            const value = workMode.value.trim().toUpperCase();
            const text = selectedModeText();
            return value === 'WFO' || text.includes('WFO') || text.includes('WORK FROM OFFICE');
        };
        const isWfhMode = () => {
            const value = workMode.value.trim().toUpperCase();
            const text = selectedModeText();
            return value === 'WFH' || text.includes('WFH') || text.includes('WORK FROM HOME');
        };
        const setCameraAccess = (locked, message) => {
            if (typeof checkInForm.setCameraLocked === 'function') {
                checkInForm.setCameraLocked(locked, message);
            }
        };
        const distanceInMeters = (latitude, longitude) => {
            const earthRadius = 6371000;
            const latitudeDelta = (officeLatitude - latitude) * Math.PI / 180;
            const longitudeDelta = (officeLongitude - longitude) * Math.PI / 180;
            const a = Math.sin(latitudeDelta / 2) ** 2 + Math.cos(latitude * Math.PI / 180) * Math.cos(officeLatitude * Math.PI / 180) * Math.sin(longitudeDelta / 2) ** 2;
            return 2 * earthRadius * Math.asin(Math.min(1, Math.sqrt(a)));
        };
        const setLocationStatus = (message, isError = false, isValid = false) => {
            geofenceStatus.textContent = message;
            geofencePanel.classList.remove('border-red-300', 'bg-red-50', 'text-red-800', 'border-emerald-300', 'bg-emerald-50', 'text-emerald-800', 'border-blue-200', 'bg-blue-50', 'text-blue-800');
            if (isError) {
                geofencePanel.classList.add('border-red-300', 'bg-red-50', 'text-red-800');
                geofenceTitle.textContent = 'Di luar jangkauan';
                geofenceIcon.className = 'fas fa-circle-exclamation mt-0.5';
            } else if (isValid) {
                geofencePanel.classList.add('border-emerald-300', 'bg-emerald-50', 'text-emerald-800');
                geofenceTitle.textContent = 'Dalam jangkauan';
                geofenceIcon.className = 'fas fa-circle-check mt-0.5';
            } else {
                geofencePanel.classList.add('border-blue-200', 'bg-blue-50', 'text-blue-800');
                geofenceTitle.textContent = 'Memeriksa jangkauan';
                geofenceIcon.className = 'fas fa-location-crosshairs mt-0.5';
            }
        };
        const outsideRangeMessage = (detail = 'Koordinat: belum terbaca. Jarak: tidak tersedia.') =>
            `Di luar jangkauan area ${officeName} — presensi WFO tidak dapat dilakukan. ${detail} Batas ${officeRadius} m.`;
        const requestPosition = (options) => new Promise((resolve, reject) => {
            let settled = false;
            const finish = (callback, value) => {
                if (settled) return;
                settled = true;
                window.clearTimeout(watchdog);
                callback(value);
            };
            const watchdog = window.setTimeout(() => {
                finish(reject, { code: 3 });
            }, options.timeout + 250);

            try {
                navigator.geolocation.getCurrentPosition(
                    (position) => finish(resolve, position),
                    (error) => finish(reject, error),
                    options
                );
            } catch (error) {
                finish(reject, error);
            }
        });
        const locationErrorMessage = (error) => {
            switch (error?.code) {
                case 1:
                    return 'Izin lokasi browser diblokir. Aktifkan izin Location untuk situs ini lalu muat ulang halaman.';
                case 2:
                    return 'Lokasi perangkat tidak tersedia. Aktifkan Location/GPS dan pastikan perangkat terhubung ke jaringan.';
                case 3:
                    return 'Pengecekan lokasi melewati batas waktu. Pastikan Location/GPS aktif lalu coba lagi.';
                default:
                    return 'Lokasi perangkat gagal dibaca. Periksa izin Location/GPS lalu coba lagi.';
            }
        };
        const requestLocation = async () => {
            const requestId = ++locationRequestId;
            if (!isWfoMode() || !geofenceActive) return;
            if (!navigator.geolocation) {
                locationValid = false;
                setLocationStatus(outsideRangeMessage(), true);
                setCameraAccess(true, 'Kamera terkunci karena browser tidak mendukung akses lokasi WFO.');
                geofenceRetry.classList.remove('hidden');
                return;
            }
            geofenceRetry.classList.add('hidden');
            setLocationStatus('Memeriksa lokasi perangkat...');
            setCameraAccess(true, 'Kamera terkunci sampai lokasi WFO berhasil divalidasi.');
            let position;
            try {
                position = await requestPosition({
                    enableHighAccuracy: true,
                    timeout: 5000,
                    maximumAge: 10000,
                });
            } catch (firstError) {
                if (requestId !== locationRequestId || !isWfoMode() || !geofenceActive) return;
                if (firstError?.code !== 2 && firstError?.code !== 3) {
                    locationValid = false;
                    latitudeInput.value = '';
                    longitudeInput.value = '';
                    setLocationStatus(outsideRangeMessage(`Koordinat: belum terbaca (${locationErrorMessage(firstError)}). Jarak: tidak tersedia.`), true);
                    setCameraAccess(true, 'Kamera terkunci karena lokasi WFO gagal dideteksi atau ditolak.');
                    geofenceRetry.classList.remove('hidden');
                    return;
                }

                setLocationStatus('Sinyal lokasi presisi belum tersedia. Mencoba metode lokasi alternatif...');
                try {
                    position = await requestPosition({
                        enableHighAccuracy: false,
                        timeout: 8000,
                        maximumAge: 30000,
                    });
                } catch (secondError) {
                    if (requestId !== locationRequestId || !isWfoMode() || !geofenceActive) return;
                    locationValid = false;
                    latitudeInput.value = '';
                    longitudeInput.value = '';
                    setLocationStatus(outsideRangeMessage(`Koordinat: belum terbaca (${locationErrorMessage(secondError)}). Jarak: tidak tersedia.`), true);
                    setCameraAccess(true, 'Kamera terkunci karena lokasi WFO gagal dideteksi atau ditolak.');
                    geofenceRetry.classList.remove('hidden');
                    return;
                }
            }

            if (requestId !== locationRequestId || !isWfoMode() || !geofenceActive) return;
            const latitude = position.coords.latitude;
            const longitude = position.coords.longitude;
            latitudeInput.value = latitude;
            longitudeInput.value = longitude;
            const distance = distanceInMeters(latitude, longitude);
            locationValid = distance <= officeRadius;
            const coordinateText = `Koordinat: ${latitude.toFixed(6)}, ${longitude.toFixed(6)}.`;
            if (locationValid) {
                setLocationStatus(`Dalam jangkauan area ${officeName} — presensi WFO dapat dilakukan. ${coordinateText} Jarak: ${Math.round(distance)} m / batas ${officeRadius} m.`, false, true);
                setCameraAccess(false);
            } else {
                setLocationStatus(`Di luar jangkauan area ${officeName} — presensi WFO tidak dapat dilakukan. ${coordinateText} Jarak: ${Math.round(distance)} m / batas ${officeRadius} m.`, true);
                setCameraAccess(true, 'Kamera terkunci karena lokasi berada di luar radius kantor WFO.');
            }
        };
        const syncMode = () => {
            const isWfo = isWfoMode();
            const isWfh = isWfhMode();
            locationRequestId += 1;
            geofencePanel.classList.toggle('hidden', !isWfo || !geofenceActive);
            if (isWfo && geofenceActive) {
                setCameraAccess(true, 'Kamera terkunci sampai lokasi WFO berhasil divalidasi.');
                requestLocation();
            } else {
                locationValid = false;
                setCameraAccess(false);
            }
            if (!isWfo || isWfh) {
                latitudeInput.value = '';
                longitudeInput.value = '';
            }
        };
        workMode.addEventListener('change', syncMode);
        geofenceRetry.addEventListener('click', requestLocation);
        checkInForm.addEventListener('submit', (event) => {
            if (isWfoMode() && geofenceActive && (!latitudeInput.value || !longitudeInput.value || !locationValid)) {
                event.preventDefault();
                setLocationStatus(locationValid
                    ? `Di luar jangkauan area ${officeName} — presensi WFO tidak dapat dilakukan. Koordinat: ${latitudeInput.value}, ${longitudeInput.value}. Jarak: tidak tersedia / batas ${officeRadius} m.`
                    : outsideRangeMessage('Koordinat: belum terbaca. Jarak: tidak tersedia.'), true);
                requestLocation();
            }
        });
        syncMode();
    }
</script>
@endpush
@endsection
