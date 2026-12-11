@extends('layouts.app')

@section('title', 'Rekap Presensi Intern - NawaTara InternTrack')



@section('content')
<div class="space-y-6">
    <!-- Attendance Filters -->
    <div class="card rounded-xl p-4">
        <h3 class="text-base font-semibold text-white mb-3">Filter Presensi</h3>
        <form action="{{ route('supervisor.attendance') }}" method="GET" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div>
                <label for="intern_id" class="mb-1 block text-xs text-gray-300">Nama Intern</label>
                <select id="intern_id" name="intern_id" onchange="this.form.requestSubmit()" class="w-full rounded-lg border border-gray-700 bg-[#111c3a] px-3 py-1.5 text-sm text-white focus:border-blue-500 focus:outline-none">
                    <option value="">Semua Intern</option>
                    @foreach($interns as $intern)
                    <option value="{{ $intern->id }}" {{ request('intern_id') == $intern->id ? 'selected' : '' }}>{{ $intern->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="attendance_date" class="mb-1 block text-xs text-gray-300">Tanggal</label>
                <input id="attendance_date" type="date" name="date" value="{{ request('date') }}" onchange="this.form.requestSubmit()" style="color-scheme: dark;" class="w-full rounded-lg border border-gray-700 bg-[#111c3a] px-3 py-1.5 text-sm text-white focus:border-blue-500 focus:outline-none">
            </div>
            <div>
                <label for="attendance_status" class="mb-1 block text-xs text-gray-300">Status</label>
                <select id="attendance_status" name="status" onchange="this.form.requestSubmit()" class="w-full rounded-lg border border-gray-700 bg-[#111c3a] px-3 py-1.5 text-sm text-white focus:border-blue-500 focus:outline-none">
                    <option value="">Semua Status</option>
                    <option value="Hadir" {{ request('status') === 'Hadir' ? 'selected' : '' }}>Hadir</option>
                    <option value="Terlambat" {{ request('status') === 'Terlambat' ? 'selected' : '' }}>Terlambat</option>
                </select>
            </div>
            <div class="flex items-end">
                <a href="{{ route('supervisor.attendance') }}" class="inline-flex h-[34px] w-full items-center justify-center rounded-lg border border-gray-600 px-3 text-sm text-gray-300 transition hover:bg-gray-800 hover:text-white">Reset</a>
            </div>
        </form>
    </div>

    <section class="card rounded-2xl p-5 sm:p-6" aria-labelledby="leave-review-heading">
        <div class="flex flex-col gap-5 border-b border-gray-800 pb-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-300">Enterprise HR review</p>
                <h3 id="leave-review-heading" class="mt-1 text-xl font-semibold tracking-tight text-white">Pengajuan Izin &amp; Sakit</h3>
                <p class="mt-1 max-w-2xl text-sm text-gray-400">Kelola pengajuan izin dan sakit intern dengan alur persetujuan yang terstruktur.</p>
            </div>
            <div class="flex shrink-0 items-center gap-3">
                <span class="rounded-full border border-gray-700 bg-[#111c3a] px-3 py-1.5 text-sm text-gray-300">{{ $leaveRequests->total() }} pengajuan</span>
                <span class="rounded-full border border-amber-500/30 bg-amber-500/10 px-3 py-1.5 text-sm font-semibold text-amber-300">{{ $leaveRequestStats['pending'] }} menunggu</span>
            </div>
        </div>

        <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
            @foreach([
                ['label' => 'Menunggu persetujuan', 'value' => $leaveRequestStats['pending'], 'icon' => 'fa-hourglass-half', 'tone' => 'amber'],
                ['label' => 'Disetujui', 'value' => $leaveRequestStats['approved'], 'icon' => 'fa-circle-check', 'tone' => 'emerald'],
                ['label' => 'Ditolak', 'value' => $leaveRequestStats['rejected'], 'icon' => 'fa-circle-xmark', 'tone' => 'rose'],
            ] as $stat)
                <div class="rounded-xl border border-gray-800 bg-[#111c3a]/60 p-4">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-xs font-medium text-gray-400">{{ $stat['label'] }}</p>
                        <i class="fas {{ $stat['icon'] }} text-{{ $stat['tone'] }}-300" aria-hidden="true"></i>
                    </div>
                    <p class="mt-2 text-2xl font-semibold text-white">{{ $stat['value'] }}</p>
                </div>
            @endforeach
        </div>

        <form action="{{ route('supervisor.attendance') }}" method="GET" class="mt-5 grid grid-cols-1 gap-3 rounded-xl border border-gray-800 bg-[#0d1731] p-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_180px_180px_auto_auto] lg:items-end">
            <div>
                <label for="leave_search" class="mb-1 block text-xs font-medium text-gray-400">Cari intern</label>
                <input id="leave_search" name="leave_search" value="{{ request('leave_search') }}" placeholder="Nama atau divisi" class="h-9 w-full rounded-lg border border-gray-700 bg-[#111c3a] px-3 text-sm text-white placeholder:text-gray-500 focus:border-blue-500 focus:outline-none">
            </div>
            <div>
                <label for="leave_type" class="mb-1 block text-xs font-medium text-gray-400">Jenis</label>
                <select id="leave_type" name="leave_type" class="h-9 w-full rounded-lg border border-gray-700 bg-[#111c3a] px-3 text-sm text-white focus:border-blue-500 focus:outline-none">
                    <option value="">Semua jenis</option><option value="Sakit" {{ request('leave_type') === 'Sakit' ? 'selected' : '' }}>Sakit</option><option value="Izin" {{ request('leave_type') === 'Izin' ? 'selected' : '' }}>Izin</option>
                </select>
            </div>
            <div>
                <label for="leave_status" class="mb-1 block text-xs font-medium text-gray-400">Status</label>
                <select id="leave_status" name="leave_status" class="h-9 w-full rounded-lg border border-gray-700 bg-[#111c3a] px-3 text-sm text-white focus:border-blue-500 focus:outline-none">
                    <option value="">Semua status</option><option value="Menunggu" {{ request('leave_status') === 'Menunggu' ? 'selected' : '' }}>Menunggu</option><option value="Disetujui" {{ request('leave_status') === 'Disetujui' ? 'selected' : '' }}>Disetujui</option><option value="Ditolak" {{ request('leave_status') === 'Ditolak' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>
            <button class="inline-flex h-9 items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white transition hover:bg-blue-500"><i class="fas fa-search" aria-hidden="true"></i> Cari</button>
            <a href="{{ route('supervisor.attendance') }}" class="inline-flex h-9 items-center justify-center rounded-lg border border-gray-700 px-4 text-sm text-gray-300 transition hover:border-gray-500 hover:bg-gray-800">Reset</a>
        </form>

        <div class="mt-5 hidden overflow-hidden rounded-xl border border-gray-800 lg:block">
            <table class="w-full table-fixed text-left text-sm">
                <colgroup><col class="w-[18%]"><col class="w-[17%]"><col class="w-[22%]"><col class="w-[18%]"><col class="w-[10%]"><col class="w-[15%]"></colgroup>
                <thead class="bg-[#111c3a] text-xs uppercase tracking-wider text-gray-400"><tr><th class="px-4 py-3">Intern</th><th class="px-4 py-3">Jenis &amp; tanggal</th><th class="px-4 py-3">Keterangan</th><th class="px-4 py-3">Bukti / status</th><th class="px-4 py-3">Reviewer</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
                <tbody class="divide-y divide-gray-800">
                    @forelse($leaveRequests as $leaveRequest)
                        <tr class="align-top transition hover:bg-white/[0.02]">
                            <td class="break-words px-4 py-4"><p class="font-semibold text-white">{{ $leaveRequest->user->name }}</p><p class="mt-1 text-xs text-gray-500">{{ $leaveRequest->user->division ?: 'Divisi belum diatur' }}</p></td>
                            <td class="px-4 py-4"><span class="inline-flex rounded-full {{ $leaveRequest->type === 'Sakit' ? 'bg-rose-500/15 text-rose-300' : 'bg-amber-500/15 text-amber-300' }} px-2.5 py-1 text-xs font-semibold">{{ $leaveRequest->type }}</span><p class="mt-2 whitespace-nowrap text-xs text-gray-400">{{ $leaveRequest->start_date->format('d M Y') }} - {{ $leaveRequest->end_date->format('d M Y') }}</p></td>
                            <td class="break-words px-4 py-4 leading-5 text-gray-400">{{ $leaveRequest->reason }}</td>
                            <td class="px-4 py-4"><div class="flex flex-col items-start gap-2">@if($leaveRequest->attachment_path)<a href="{{ route('supervisor.attendance.leave-requests.attachment', $leaveRequest->id) }}" data-leave-proof-preview data-file-name="{{ $leaveRequest->attachment_name ?: 'Bukti pengajuan' }}" data-file-type="{{ strtolower(pathinfo($leaveRequest->attachment_name ?: '', PATHINFO_EXTENSION)) }}" data-file-size="{{ Storage::disk('local')->exists($leaveRequest->attachment_path) ? Storage::disk('local')->size($leaveRequest->attachment_path) : '' }}" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-700 px-2.5 py-1.5 text-xs font-medium text-gray-300 transition hover:border-blue-400 hover:bg-blue-500/10 hover:text-blue-200" aria-haspopup="dialog"><i class="fas fa-eye" aria-hidden="true"></i>Lihat bukti</a>@else<span class="text-xs text-gray-600">Tanpa lampiran</span>@endif @if($leaveRequest->status === 'Disetujui')<span class="rounded-full border border-emerald-500/30 bg-emerald-500/10 px-2.5 py-1 text-xs text-emerald-300">Disetujui</span>@elseif($leaveRequest->status === 'Ditolak')<span class="rounded-full border border-rose-500/30 bg-rose-500/10 px-2.5 py-1 text-xs text-rose-300">Ditolak</span>@else<span class="rounded-full border border-amber-500/30 bg-amber-500/10 px-2.5 py-1 text-xs text-amber-300">Menunggu</span>@endif</div></td>
                            <td class="break-words px-4 py-4 text-xs text-gray-500">{{ $leaveRequest->reviewer?->name ?: 'Belum direview' }}@if($leaveRequest->supervisor_note)<p class="mt-1 text-gray-400">{{ $leaveRequest->supervisor_note }}</p>@endif</td>
                            <td class="px-4 py-4 text-right">@if($leaveRequest->status === 'Menunggu')<div class="flex flex-wrap justify-end gap-2"><button type="button" data-leave-review data-review-action="approve" data-review-url="{{ route('supervisor.attendance.leave-requests.review', $leaveRequest->id) }}" data-intern-name="{{ $leaveRequest->user->name }}" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-500"><i class="fas fa-check" aria-hidden="true"></i>Setujui</button><button type="button" data-leave-review data-review-action="reject" data-review-url="{{ route('supervisor.attendance.leave-requests.review', $leaveRequest->id) }}" data-intern-name="{{ $leaveRequest->user->name }}" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-500/50 px-3 py-2 text-xs font-semibold text-rose-300 transition hover:bg-rose-500/10"><i class="fas fa-xmark" aria-hidden="true"></i>Tolak</button></div>@else<span class="text-xs text-gray-600">Selesai</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-sm text-gray-500">Belum ada pengajuan yang sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4 space-y-3 lg:hidden">
            @forelse($leaveRequests as $leaveRequest)
                <article class="rounded-xl border border-gray-800 bg-[#111c3a]/60 p-4">
                    <div class="flex items-start justify-between gap-3"><div><p class="font-semibold text-white">{{ $leaveRequest->user->name }}</p><p class="mt-1 text-xs text-gray-500">{{ $leaveRequest->user->division ?: 'Divisi belum diatur' }}</p></div><span class="rounded-full {{ $leaveRequest->type === 'Sakit' ? 'bg-rose-500/15 text-rose-300' : 'bg-amber-500/15 text-amber-300' }} px-2.5 py-1 text-xs font-medium">{{ $leaveRequest->type }}</span></div>
                    <p class="mt-4 text-sm text-gray-300">{{ $leaveRequest->start_date->format('d M Y') }} - {{ $leaveRequest->end_date->format('d M Y') }}</p><p class="mt-2 text-sm leading-5 text-gray-400">{{ $leaveRequest->reason }}</p>
                    <div class="mt-4 flex flex-wrap items-center gap-2">@if($leaveRequest->attachment_path)<a href="{{ route('supervisor.attendance.leave-requests.attachment', $leaveRequest->id) }}" data-leave-proof-preview data-file-name="{{ $leaveRequest->attachment_name ?: 'Bukti pengajuan' }}" data-file-type="{{ strtolower(pathinfo($leaveRequest->attachment_name ?: '', PATHINFO_EXTENSION)) }}" data-file-size="{{ Storage::disk('local')->exists($leaveRequest->attachment_path) ? Storage::disk('local')->size($leaveRequest->attachment_path) : '' }}" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-700 px-3 py-2 text-xs text-gray-300 hover:border-blue-400" aria-haspopup="dialog"><i class="fas fa-eye"></i>Lihat bukti</a>@endif @if($leaveRequest->status === 'Disetujui')<span class="rounded-full bg-emerald-500/10 px-2.5 py-1 text-xs text-emerald-300">Disetujui</span>@elseif($leaveRequest->status === 'Ditolak')<span class="rounded-full bg-rose-500/10 px-2.5 py-1 text-xs text-rose-300">Ditolak</span>@else<span class="rounded-full bg-amber-500/10 px-2.5 py-1 text-xs text-amber-300">Menunggu</span>@endif</div>
                    @if($leaveRequest->status === 'Menunggu')<div class="mt-4 grid grid-cols-2 gap-2"><button type="button" data-leave-review data-review-action="approve" data-review-url="{{ route('supervisor.attendance.leave-requests.review', $leaveRequest->id) }}" data-intern-name="{{ $leaveRequest->user->name }}" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-500">Setujui</button><button type="button" data-leave-review data-review-action="reject" data-review-url="{{ route('supervisor.attendance.leave-requests.review', $leaveRequest->id) }}" data-intern-name="{{ $leaveRequest->user->name }}" class="rounded-lg border border-rose-500/50 px-3 py-2 text-xs font-semibold text-rose-300 hover:bg-rose-500/10">Tolak</button></div>@endif
                </article>
            @empty
                <p class="rounded-xl border border-gray-800 px-4 py-8 text-center text-sm text-gray-500">Belum ada pengajuan yang sesuai filter.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $leaveRequests->links() }}</div>
    </section>

    <div id="leave-review-modal" class="fixed inset-0 z-[65] hidden items-center justify-center bg-black/70 p-4" role="dialog" aria-modal="true" aria-labelledby="leave-review-title">
        <div class="w-full max-w-md rounded-2xl border border-gray-700 bg-[#0f1a35] p-5 shadow-2xl">
            <div class="flex items-start justify-between gap-4"><div><p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-300">Konfirmasi keputusan</p><h3 id="leave-review-title" class="mt-1 text-lg font-semibold text-white">Tinjau pengajuan</h3></div><button type="button" data-review-close class="text-gray-400 hover:text-white" aria-label="Tutup"><i class="fas fa-xmark text-lg"></i></button></div>
            <p class="mt-4 text-sm leading-6 text-gray-300" data-review-description></p>
            <form method="POST" class="mt-4" data-review-form>@csrf<input type="hidden" name="action" data-review-action-input><div data-review-note-wrap><label for="supervisor_note" class="mb-1 block text-xs font-medium text-gray-300">Alasan penolakan <span class="text-rose-300">*</span></label><textarea id="supervisor_note" name="supervisor_note" maxlength="1000" rows="4" class="w-full rounded-lg border border-gray-700 bg-[#111c3a] px-3 py-2 text-sm text-white placeholder:text-gray-500 focus:border-rose-400 focus:outline-none" placeholder="Tuliskan alasan yang dapat dipahami intern"></textarea></div><div class="mt-5 flex justify-end gap-2"><button type="button" data-review-close class="rounded-lg border border-gray-700 px-4 py-2 text-sm text-gray-300 hover:bg-gray-800">Batal</button><button type="submit" data-review-submit class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-500">Konfirmasi</button></div></form>
        </div>
    </div>
    @include('shared.leave-proof-modal')

    @if(false)
        <div class="mb-5 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-300">Review terpisah</p>
                <h3 id="leave-review-heading" class="mt-1 text-lg font-semibold text-white">Pengajuan Izin &amp; Sakit</h3>
                <p class="mt-1 text-sm text-gray-400">Tinjau pengajuan intern tanpa mencampurkannya dengan presensi kamera harian.</p>
            </div>
            <span class="text-xs text-gray-500">{{ $leaveRequests->total() }} pengajuan</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px]">
                <thead>
                    <tr class="border-b border-gray-700 text-left text-xs font-semibold uppercase tracking-wider text-gray-400">
                        <th class="pb-3">Intern</th>
                        <th class="pb-3">Jenis</th>
                        <th class="pb-3">Rentang tanggal</th>
                        <th class="pb-3">Keterangan</th>
                        <th class="pb-3">Bukti</th>
                        <th class="pb-3">Status</th>
                        <th class="pb-3 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    @forelse($leaveRequests as $leaveRequest)
                        <tr class="border-b border-gray-800 align-top">
                            <td class="py-4">
                                <p class="font-medium text-white">{{ $leaveRequest->user->name }}</p>
                                <p class="mt-1 text-xs text-gray-500">{{ $leaveRequest->user->division ?: 'Divisi belum diatur' }}</p>
                            </td>
                            <td class="py-4">
                                <span class="inline-flex rounded-full {{ $leaveRequest->type === 'Sakit' ? 'bg-rose-500/15 text-rose-300' : 'bg-amber-500/15 text-amber-300' }} px-2.5 py-1 text-xs font-medium">{{ $leaveRequest->type }}</span>
                            </td>
                            <td class="whitespace-nowrap py-4 text-gray-300">{{ $leaveRequest->start_date->format('d M Y') }} - {{ $leaveRequest->end_date->format('d M Y') }}</td>
                            <td class="max-w-xs whitespace-normal py-4 text-gray-400">{{ $leaveRequest->reason }}</td>
                            <td class="py-4">
                                @if($leaveRequest->attachment_path)
                                    <a href="{{ route('supervisor.attendance.leave-requests.attachment', $leaveRequest->id) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-700 px-2.5 py-1.5 text-xs font-medium text-gray-300 transition hover:border-blue-500 hover:text-blue-300" title="{{ $leaveRequest->attachment_name }}">
                                        <i class="fas fa-paperclip" aria-hidden="true"></i>Lihat bukti
                                    </a>
                                @else
                                    <span class="text-xs text-gray-600">-</span>
                                @endif
                            </td>
                            <td class="py-4">
                                @if($leaveRequest->status === 'Disetujui')
                                    <span class="inline-flex rounded-full border border-emerald-500/30 bg-emerald-500/10 px-2.5 py-1 text-xs font-medium text-emerald-300">Disetujui</span>
                                @elseif($leaveRequest->status === 'Ditolak')
                                    <span class="inline-flex rounded-full border border-rose-500/30 bg-rose-500/10 px-2.5 py-1 text-xs font-medium text-rose-300">Ditolak</span>
                                @else
                                    <span class="inline-flex rounded-full border border-amber-500/30 bg-amber-500/10 px-2.5 py-1 text-xs font-medium text-amber-300">Menunggu</span>
                                @endif
                                @if($leaveRequest->reviewer)
                                    <p class="mt-2 text-xs text-gray-500">{{ $leaveRequest->reviewer->name }}</p>
                                @endif
                            </td>
                            <td class="py-4 text-right">
                                @if($leaveRequest->status === 'Menunggu')
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <form action="{{ route('supervisor.attendance.leave-requests.review', $leaveRequest->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-400" title="Setujui pengajuan">
                                                <i class="fas fa-check" aria-hidden="true"></i>Setujui
                                            </button>
                                        </form>
                                        <form action="{{ route('supervisor.attendance.leave-requests.review', $leaveRequest->id) }}" method="POST" class="flex items-center gap-1.5">
                                            @csrf
                                            <input type="hidden" name="action" value="reject">
                                            <input type="text" name="supervisor_note" maxlength="1000" placeholder="Catatan (opsional)" class="w-36 rounded-lg border border-gray-700 bg-[#111c3a] px-2.5 py-1.5 text-xs text-white placeholder:text-gray-500 focus:border-rose-400 focus:outline-none">
                                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-500/50 px-3 py-1.5 text-xs font-semibold text-rose-300 transition hover:bg-rose-500/10 focus:outline-none focus:ring-2 focus:ring-rose-400" title="Tolak pengajuan">
                                                <i class="fas fa-xmark" aria-hidden="true"></i>Tolak
                                            </button>
                                        </form>
                                    </div>
                                @elseif($leaveRequest->supervisor_note)
                                    <span class="text-xs text-gray-500">{{ $leaveRequest->supervisor_note }}</span>
                                @else
                                    <span class="text-xs text-gray-600">Selesai</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-sm text-gray-500">Belum ada pengajuan Izin atau Sakit untuk direview.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $leaveRequests->links() }}</div>
    </div>

    @endif

    <section class="card rounded-2xl p-5 sm:p-6" aria-labelledby="leave-history-heading">
        <div class="flex flex-col gap-3 border-b border-gray-800 pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">Arsip keputusan</p>
                <h3 id="leave-history-heading" class="mt-1 text-xl font-semibold tracking-tight text-white">Riwayat Pengajuan Izin &amp; Sakit</h3>
                <p class="mt-1 text-sm text-gray-400">Pengajuan yang sudah diputuskan Supervisor, terpisah dari presensi kamera harian.</p>
            </div>
            <span class="shrink-0 rounded-full border border-gray-700 bg-[#111c3a] px-3 py-1.5 text-sm text-gray-300">{{ $leaveHistory->total() }} keputusan</span>
        </div>

        <div class="mt-5 hidden overflow-hidden rounded-xl border border-gray-800 lg:block">
            <table class="w-full table-fixed text-left text-sm">
                <colgroup><col class="w-[18%]"><col class="w-[14%]"><col class="w-[21%]"><col class="w-[19%]"><col class="w-[13%]"><col class="w-[15%]"></colgroup>
                <thead class="bg-[#111c3a] text-xs uppercase tracking-wider text-gray-400"><tr><th class="px-4 py-3">Intern</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Periode</th><th class="px-4 py-3">Alasan</th><th class="px-4 py-3">Keputusan</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
                <tbody class="divide-y divide-gray-800">
                    @forelse($leaveHistory as $leaveRequest)
                        <tr class="align-top transition hover:bg-white/[0.02]">
                            <td class="break-words px-4 py-4"><p class="font-semibold text-white">{{ $leaveRequest->user->name }}</p><p class="mt-1 text-xs text-gray-500">{{ $leaveRequest->user->division ?: 'Divisi belum diatur' }}</p></td>
                            <td class="px-4 py-4"><span class="inline-flex rounded-full {{ $leaveRequest->type === 'Sakit' ? 'bg-rose-500/15 text-rose-300' : 'bg-amber-500/15 text-amber-300' }} px-2.5 py-1 text-xs font-semibold">{{ $leaveRequest->type }}</span></td>
                            <td class="px-4 py-4 text-xs text-gray-300"><p>{{ $leaveRequest->start_date->format('d M Y') }}</p><p class="mt-1 text-gray-500">s/d {{ $leaveRequest->end_date->format('d M Y') }}</p></td>
                            <td class="break-words px-4 py-4 leading-5 text-gray-400">{{ $leaveRequest->reason }}</td>
                            <td class="px-4 py-4"><span class="inline-flex rounded-full {{ $leaveRequest->status === 'Disetujui' ? 'bg-emerald-500/10 text-emerald-300' : 'bg-rose-500/10 text-rose-300' }} px-2.5 py-1 text-xs font-medium">{{ $leaveRequest->status }}</span><p class="mt-2 text-xs text-gray-500">{{ $leaveRequest->reviewed_at?->format('d M Y, H:i') ?: '-' }}</p></td>
                            <td class="px-4 py-4 text-right"><button type="button" data-leave-detail data-intern-name="{{ $leaveRequest->user->name }}" data-intern-division="{{ $leaveRequest->user->division ?: 'Divisi belum diatur' }}" data-leave-type="{{ $leaveRequest->type }}" data-leave-start="{{ $leaveRequest->start_date->format('d M Y') }}" data-leave-end="{{ $leaveRequest->end_date->format('d M Y') }}" data-leave-reason="{{ $leaveRequest->reason }}" data-leave-status="{{ $leaveRequest->status }}" data-leave-reviewed="{{ $leaveRequest->reviewed_at?->format('d M Y, H:i') ?: '-' }}" data-leave-note="{{ $leaveRequest->supervisor_note ?: '' }}" data-proof-url="{{ $leaveRequest->attachment_path ? route('supervisor.attendance.leave-requests.attachment', $leaveRequest->id) : '' }}" data-proof-name="{{ $leaveRequest->attachment_name ?: '' }}" data-proof-type="{{ $leaveRequest->attachment_name ? strtolower(pathinfo($leaveRequest->attachment_name, PATHINFO_EXTENSION)) : '' }}" data-proof-size="{{ $leaveRequest->attachment_path && Storage::disk('local')->exists($leaveRequest->attachment_path) ? Storage::disk('local')->size($leaveRequest->attachment_path) : '' }}" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-700 px-3 py-2 text-xs font-semibold text-gray-200 transition hover:border-blue-400 hover:bg-blue-500/10 hover:text-blue-200"><i class="fas fa-eye" aria-hidden="true"></i>Lihat Detail</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-sm text-gray-500">Belum ada pengajuan yang sudah diputuskan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4 space-y-3 lg:hidden">
            @forelse($leaveHistory as $leaveRequest)
                <article class="rounded-xl border border-gray-800 bg-[#111c3a]/60 p-4">
                    <div class="flex items-start justify-between gap-3"><div><p class="font-semibold text-white">{{ $leaveRequest->user->name }}</p><p class="mt-1 text-xs text-gray-500">{{ $leaveRequest->user->division ?: 'Divisi belum diatur' }}</p></div><span class="rounded-full {{ $leaveRequest->status === 'Disetujui' ? 'bg-emerald-500/10 text-emerald-300' : 'bg-rose-500/10 text-rose-300' }} px-2.5 py-1 text-xs">{{ $leaveRequest->status }}</span></div>
                    <div class="mt-4 flex items-center justify-between gap-3"><span class="rounded-full {{ $leaveRequest->type === 'Sakit' ? 'bg-rose-500/15 text-rose-300' : 'bg-amber-500/15 text-amber-300' }} px-2.5 py-1 text-xs font-semibold">{{ $leaveRequest->type }}</span><span class="text-xs text-gray-400">{{ $leaveRequest->start_date->format('d M Y') }} - {{ $leaveRequest->end_date->format('d M Y') }}</span></div>
                    <p class="mt-3 line-clamp-2 text-sm text-gray-400">{{ $leaveRequest->reason }}</p>
                    <button type="button" data-leave-detail data-intern-name="{{ $leaveRequest->user->name }}" data-intern-division="{{ $leaveRequest->user->division ?: 'Divisi belum diatur' }}" data-leave-type="{{ $leaveRequest->type }}" data-leave-start="{{ $leaveRequest->start_date->format('d M Y') }}" data-leave-end="{{ $leaveRequest->end_date->format('d M Y') }}" data-leave-reason="{{ $leaveRequest->reason }}" data-leave-status="{{ $leaveRequest->status }}" data-leave-reviewed="{{ $leaveRequest->reviewed_at?->format('d M Y, H:i') ?: '-' }}" data-leave-note="{{ $leaveRequest->supervisor_note ?: '' }}" data-proof-url="{{ $leaveRequest->attachment_path ? route('supervisor.attendance.leave-requests.attachment', $leaveRequest->id) : '' }}" data-proof-name="{{ $leaveRequest->attachment_name ?: '' }}" data-proof-type="{{ $leaveRequest->attachment_name ? strtolower(pathinfo($leaveRequest->attachment_name, PATHINFO_EXTENSION)) : '' }}" data-proof-size="{{ $leaveRequest->attachment_path && Storage::disk('local')->exists($leaveRequest->attachment_path) ? Storage::disk('local')->size($leaveRequest->attachment_path) : '' }}" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg border border-gray-700 px-3 py-2 text-xs font-semibold text-gray-200 hover:border-blue-400"><i class="fas fa-eye"></i>Lihat Detail</button>
                </article>
            @empty
                <p class="rounded-xl border border-gray-800 px-4 py-8 text-center text-sm text-gray-500">Belum ada pengajuan yang sudah diputuskan.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $leaveHistory->links() }}</div>
    </section>

    <div id="leave-detail-modal" class="fixed inset-0 z-[65] hidden items-center justify-center bg-black/70 p-4" role="dialog" aria-modal="true" aria-labelledby="leave-detail-title">
        <div class="max-h-[88vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-gray-700 bg-[#0f1a35] p-5 shadow-2xl">
            <div class="flex items-start justify-between gap-4"><div><p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-300">Detail pengajuan</p><h3 id="leave-detail-title" class="mt-1 text-lg font-semibold text-white">Riwayat keputusan</h3></div><button type="button" data-detail-close class="text-gray-400 hover:text-white" aria-label="Tutup"><i class="fas fa-xmark text-lg"></i></button></div>
            <div class="mt-5 grid grid-cols-2 gap-x-4 gap-y-4 text-sm"><div class="col-span-2"><p class="text-xs text-gray-500">Intern</p><p class="mt-1 font-semibold text-white" data-detail-name>-</p><p class="mt-1 text-xs text-gray-400" data-detail-division>-</p></div><div><p class="text-xs text-gray-500">Jenis</p><p class="mt-1 text-gray-200" data-detail-type>-</p></div><div><p class="text-xs text-gray-500">Status</p><p class="mt-1 font-medium" data-detail-status>-</p></div><div><p class="text-xs text-gray-500">Tanggal mulai</p><p class="mt-1 text-gray-200" data-detail-start>-</p></div><div><p class="text-xs text-gray-500">Tanggal selesai</p><p class="mt-1 text-gray-200" data-detail-end>-</p></div><div class="col-span-2"><p class="text-xs text-gray-500">Tanggal keputusan</p><p class="mt-1 text-gray-200" data-detail-reviewed>-</p></div><div class="col-span-2"><p class="text-xs text-gray-500">Keterangan</p><p class="mt-1 whitespace-pre-line leading-6 text-gray-300" data-detail-reason>-</p></div><div class="col-span-2 hidden rounded-xl border border-rose-500/20 bg-rose-500/10 p-3" data-detail-note-wrap><p class="text-xs text-rose-300">Alasan penolakan</p><p class="mt-1 whitespace-pre-line text-sm leading-5 text-rose-100" data-detail-note></p></div></div>
            <div class="mt-5 flex justify-end"><a href="#" data-detail-proof data-leave-proof-preview data-file-name="" data-file-type="" data-file-size="" class="hidden inline-flex items-center gap-2 rounded-lg border border-gray-700 px-3 py-2 text-xs font-semibold text-gray-200 hover:border-blue-400" aria-haspopup="dialog"><i class="fas fa-paperclip"></i>Lihat lampiran</a></div>
        </div>
    </div>

    <!-- Attendance Table -->
    <div class="card rounded-xl p-6">
        <h3 class="mb-4 text-lg font-semibold text-white">Riwayat Presensi</h3>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="text-left text-gray-400 text-sm border-b border-gray-700">
                        <th class="pb-3">Nama</th>
                        <th class="pb-3">Tanggal</th>
                        <th class="pb-3">Status</th>
                        <th class="pb-3">Absen Masuk</th>
                        <th class="pb-3">Absen Pulang</th>
                        <th class="pb-3">Keterangan</th>
                        <th class="pb-3 text-center">Foto Kehadiran</th>
                        <th class="pb-3 text-center">Testing</th>
                    </tr>
                </thead>
                <tbody class="text-sm">
                    @forelse($attendances as $attendance)
                    <tr class="table-row border-b border-gray-800">
                        <td class="py-3 text-white">{{ $attendance->user->name }}</td>
                        <td class="py-3 text-gray-300">{{ $attendance->date->format('d M Y') }}</td>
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
                        <td class="py-3 text-gray-300">{{ $attendance->check_in_at ? substr($attendance->check_in_at, 0, 5) : '-' }}</td>
                        <td class="py-3 text-gray-300">{{ $attendance->check_out_at ? substr($attendance->check_out_at, 0, 5) : '-' }}</td>
                        <td class="py-3 text-gray-300">{{ $attendance->keterangan ?? '-' }}</td>
                        <td class="py-3 align-middle">
                            @if($attendance->attendance_photo)
                                <div class="flex items-center justify-center">
                                    <a href="{{ route('supervisor.attendance.photo', ['id' => $attendance->id, 'type' => 'check-in']) }}" class="block" data-attendance-photo aria-label="Lihat foto absen masuk">
                                        <img src="{{ route('supervisor.attendance.photo', ['id' => $attendance->id, 'type' => 'check-in']) }}" alt="Foto absen masuk" title="Foto absen masuk" loading="lazy" class="h-10 w-10 rounded-lg border border-gray-200 object-cover shadow-sm transition hover:scale-105">
                                    </a>
                                </div>
                            @endif
                            @if($attendance->check_out_photo)
                                <div class="mt-2 flex items-center justify-center">
                                    <a href="{{ route('supervisor.attendance.photo', ['id' => $attendance->id, 'type' => 'check-out']) }}" class="block" data-attendance-photo aria-label="Lihat foto absen pulang">
                                        <img src="{{ route('supervisor.attendance.photo', ['id' => $attendance->id, 'type' => 'check-out']) }}" alt="Foto absen pulang" title="Foto absen pulang" loading="lazy" class="h-10 w-10 rounded-lg border border-gray-200 object-cover shadow-sm transition hover:scale-105">
                                    </a>
                                </div>
                            @endif
                            @if(!$attendance->attendance_photo && !$attendance->check_out_photo)
                                <span class="block text-center text-gray-500">-</span>
                            @endif
                        </td>
                        <td class="py-3 text-center">
                            @if($attendance->date->toDateString() === now('Asia/Jakarta')->toDateString() && in_array($attendance->status, ['Hadir', 'Terlambat'], true))
                                <form action="{{ route('supervisor.attendance.reset', $attendance->id) }}" method="POST" onsubmit="return confirm('Reset presensi hari ini milik {{ addslashes($attendance->user->name) }}? Data masuk, pulang, koordinat, dan foto akan dihapus.')">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-amber-500/40 px-2.5 py-1.5 text-xs font-semibold text-amber-300 transition hover:bg-amber-500/10" title="Hapus presensi hari ini untuk testing">
                                        <i class="fas fa-rotate-left" aria-hidden="true"></i>Reset
                                    </button>
                                </form>
                            @else
                                <span class="text-xs text-gray-600">-</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-8 text-center text-gray-400">Belum ada data presensi</td>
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

@push('scripts')
<script>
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
        if (event.key === 'Escape') closeAttendancePhotoModal();
    });

    const reviewModal = document.getElementById('leave-review-modal');
    const reviewForm = reviewModal.querySelector('[data-review-form]');
    const reviewAction = reviewModal.querySelector('[data-review-action-input]');
    const reviewNoteWrap = reviewModal.querySelector('[data-review-note-wrap]');
    const reviewNote = reviewModal.querySelector('[name="supervisor_note"]');
    const reviewDescription = reviewModal.querySelector('[data-review-description]');
    const reviewSubmit = reviewModal.querySelector('[data-review-submit]');
    const closeReviewModal = () => {
        reviewModal.classList.add('hidden');
        reviewModal.classList.remove('flex');
        reviewForm.reset();
    };
    document.querySelectorAll('[data-leave-review]').forEach((button) => {
        button.addEventListener('click', () => {
            const rejecting = button.dataset.reviewAction === 'reject';
            reviewForm.action = button.dataset.reviewUrl;
            reviewAction.value = button.dataset.reviewAction;
            reviewDescription.textContent = rejecting
                ? `Tolak pengajuan ${button.dataset.internName}? Alasan penolakan wajib diisi.`
                : `Setujui pengajuan ${button.dataset.internName}? Status akan diperbarui menjadi Disetujui.`;
            reviewNoteWrap.classList.toggle('hidden', !rejecting);
            reviewNote.required = rejecting;
            reviewSubmit.className = rejecting
                ? 'rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500'
                : 'rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500';
            reviewSubmit.textContent = rejecting ? 'Tolak pengajuan' : 'Setujui pengajuan';
            reviewModal.classList.remove('hidden');
            reviewModal.classList.add('flex');
        });
    });
    reviewModal.querySelectorAll('[data-review-close]').forEach((button) => button.addEventListener('click', closeReviewModal));
    reviewModal.addEventListener('click', (event) => { if (event.target === reviewModal) closeReviewModal(); });

    const detailModal = document.getElementById('leave-detail-modal');
    const detailProof = detailModal.querySelector('[data-detail-proof]');
    const detailNoteWrap = detailModal.querySelector('[data-detail-note-wrap]');
    const detailStatus = detailModal.querySelector('[data-detail-status]');
    const closeDetailModal = () => {
        detailModal.classList.add('hidden');
        detailModal.classList.remove('flex');
    };
    document.querySelectorAll('[data-leave-detail]').forEach((button) => {
        button.addEventListener('click', () => {
            const data = button.dataset;
            detailModal.querySelector('[data-detail-name]').textContent = data.internName || '-';
            detailModal.querySelector('[data-detail-division]').textContent = data.internDivision || '-';
            detailModal.querySelector('[data-detail-type]').textContent = data.leaveType || '-';
            detailModal.querySelector('[data-detail-start]').textContent = data.leaveStart || '-';
            detailModal.querySelector('[data-detail-end]').textContent = data.leaveEnd || '-';
            detailModal.querySelector('[data-detail-reviewed]').textContent = data.leaveReviewed || '-';
            detailModal.querySelector('[data-detail-reason]').textContent = data.leaveReason || '-';
            detailStatus.textContent = data.leaveStatus || '-';
            detailStatus.className = `mt-1 font-medium ${data.leaveStatus === 'Disetujui' ? 'text-emerald-300' : 'text-rose-300'}`;
            detailNoteWrap.classList.toggle('hidden', !data.leaveNote);
            detailModal.querySelector('[data-detail-note]').textContent = data.leaveNote || '';
            detailProof.classList.toggle('hidden', !data.proofUrl);
            detailProof.href = data.proofUrl || '#';
            detailProof.dataset.fileName = data.proofName || 'Bukti pengajuan';
            detailProof.dataset.fileType = data.proofType || '';
            detailProof.dataset.fileSize = data.proofSize || '';
            detailModal.classList.remove('hidden');
            detailModal.classList.add('flex');
        });
    });
    detailModal.querySelectorAll('[data-detail-close]').forEach((button) => button.addEventListener('click', closeDetailModal));
    detailModal.addEventListener('click', (event) => { if (event.target === detailModal) closeDetailModal(); });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !detailModal.classList.contains('hidden')) closeDetailModal();
    });
</script>
@endpush
@endsection
