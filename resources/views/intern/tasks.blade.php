@extends('layouts.app')

@section('title', 'Task Saya - NawaTara InternTrack')

@section('header', 'Task Saya')

@section('content')
<div class="space-y-6">
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-4 border-b border-slate-200 px-5 py-5 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">Arsip Tugas Saya</h2>
                <p class="mt-1 text-sm text-slate-500">Ruang penyimpanan pribadi untuk tugas, hasil pekerjaan, dan catatan review Anda.</p>
            </div>
            <p class="text-sm text-slate-500"><span id="task-visible-count" class="font-semibold text-slate-800">{{ $submissions->count() }}</span> tugas</p>
        </div>

        <div class="grid grid-cols-1 gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4 sm:px-6 md:grid-cols-3">
            <label class="relative md:col-span-1">
                <span class="sr-only">Cari tugas</span>
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path stroke-linecap="round" d="m16 16 4 4"></path>
                </svg>
                <input id="task-search" type="search" placeholder="Cari judul tugas..." class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-3 text-sm text-slate-800 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10">
            </label>
            <label>
                <span class="sr-only">Filter kategori</span>
                <select id="task-category-filter" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10">
                    <option value="">Semua kategori</option>
                    @foreach($taskCategories as $category)
                        <option value="{{ \Illuminate\Support\Str::lower($category) }}">{{ $category }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="sr-only">Filter status</span>
                <select id="task-status-filter" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10">
                    <option value="">Semua status</option>
                    <option value="dalam proses">Dalam Proses</option>
                    <option value="menunggu review">Menunggu Review</option>
                    <option value="perlu revisi">Perlu Revisi</option>
                    <option value="disetujui">Disetujui</option>
                </select>
            </label>
        </div>

        <div class="w-full overflow-x-auto">
            <table class="w-auto table-auto">
                <thead class="bg-white">
                    <tr class="text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <th class="whitespace-nowrap px-2.5 py-3.5 text-center align-middle">NO.</th>
                        <th class="min-w-[150px] px-2.5 py-3.5 text-left align-middle">Judul Tugas</th>
                        <th class="min-w-[96px] px-2.5 py-3.5 text-left align-middle">Kategori</th>
                        <th class="min-w-[240px] whitespace-nowrap px-2.5 py-3.5 text-left align-middle">Durasi</th>
                        <th class="min-w-[110px] px-2.5 py-3.5 text-left align-middle">Prioritas</th>
                        <th class="min-w-[150px] px-2.5 py-3.5 text-left align-middle">Status</th>
                        <th class="whitespace-nowrap px-2.5 py-3.5 text-left align-middle">Perpanjangan Durasi</th>
                        <th class="min-w-[160px] px-2.5 py-3.5 text-left align-middle">Aksi</th>
                    </tr>
                </thead>
                <tbody id="task-table-body" class="divide-y divide-slate-100 text-sm">
                    @forelse($submissions as $submission)
                    @php
                        $taskTitle = $submission->task->title ?? 'Tugas';
                        $taskCategory = $submission->task->category ?? '-';
                        $taskPriority = $submission->task->priority ?? 'Rendah';
                        $taskDeadlineDate = $submission->task?->deadline;
                        $taskCreatedAt = $submission->task?->created_at;
                        $taskDateRange = $submission->task?->durationLabel() ?? '-';
                        $taskDurationDays = $taskCreatedAt && $taskDeadlineDate ? $taskCreatedAt->copy()->startOfDay()->diffInDays($taskDeadlineDate->copy()->startOfDay()) + 1 : null;
                        $extensionStatus = $submission->task?->duration_extension_status;
                        $durationExtensionRejectedAt = $submission->duration_extension_rejected_at;
                        $durationExtensionRejectionReason = $submission->duration_extension_rejection_reason;
                        $durationExtensionCooldownUntil = $submission->durationExtensionCooldownEndsAt();
                        $cooldownNow = now('Asia/Jakarta');
                        $durationExtensionCooldownActive = $submission->isDurationExtensionCooldownActive($cooldownNow);
                        $cooldownRemainingMinutes = $durationExtensionCooldownActive
                            ? max(1, (int) ceil(($durationExtensionCooldownUntil->getTimestamp() - $cooldownNow->getTimestamp()) / 60))
                            : 0;
                        $canRequestDurationExtensionByStatus = !in_array($submission->status, ['Disetujui', 'Selesai'], true)
                            && !in_array($extensionStatus, ['Menunggu Persetujuan Durasi', 'Perpanjangan Disetujui'], true);
                        $statusFilterValue = match ($submission->status) {
                            'Belum Dikerjakan', 'Dalam Proses' => 'dalam proses',
                            'Menunggu Review' => 'menunggu review',
                            'Revisi' => 'perlu revisi',
                            'Disetujui', 'Selesai' => 'disetujui',
                            default => \Illuminate\Support\Str::lower($submission->status),
                        };
                    @endphp
                    <tr
                        class="task-table-row transition-colors hover:bg-slate-50/80"
                        data-title="{{ \Illuminate\Support\Str::lower($taskTitle) }}"
                        data-category="{{ \Illuminate\Support\Str::lower($taskCategory) }}"
                        data-status="{{ $statusFilterValue }}"
                    >
                        <td class="whitespace-nowrap px-2.5 py-3.5 text-center align-middle text-slate-400">{{ $submission->display_number }}</td>
                        <td class="min-w-[150px] px-2.5 py-3.5 text-left align-middle">
                            <button type="button" data-task-detail class="block w-full max-w-[200px] min-w-0 text-left font-semibold text-slate-900 hover:text-blue-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600" title="{{ $taskTitle }}"
                                data-title="{{ $taskTitle }}" data-category="{{ $taskCategory }}" data-priority="{{ $taskPriority }}" data-duration="{{ $taskDateRange }}" data-days="{{ $taskDurationDays ?? '' }}"
                                data-task-id="{{ $submission->task_id }}" data-task-deadline="{{ $taskDeadlineDate?->format('Y-m-d') ?? '' }}" data-extension-status="{{ $extensionStatus ?? '' }}" data-extension-deadline="{{ $submission->task?->duration_extension_requested_deadline?->format('Y-m-d') ?? '' }}" data-extension-reason="{{ $submission->task?->duration_extension_reason ?? '' }}" data-extension-rejection="{{ $durationExtensionRejectionReason ?? '' }}" data-extension-rejected-at="{{ $durationExtensionRejectedAt?->toIso8601String() ?? '' }}" data-can-request-extension="{{ $canRequestDurationExtensionByStatus ? '1' : '0' }}"
                                data-description="{{ $submission->task->description ?? '' }}" data-status="{{ $submission->status }}" data-link="{{ $submission->link_submission }}" data-notes="{{ $submission->notes }}" data-feedback="{{ $submission->supervisor_feedback }}" data-submission-id="{{ $submission->id }}" data-can-update="{{ in_array($submission->status, ['Belum Dikerjakan', 'Dalam Proses', 'Revisi'], true) ? '1' : '0' }}">
                                <span class="line-clamp-2 break-words">{{ $taskTitle }}</span>
                            </button>
                        </td>
                        <td class="min-w-[96px] px-2.5 py-3.5 text-left align-middle">
                            <span class="inline-flex w-fit whitespace-nowrap items-center rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-[10px] font-medium text-blue-700 sm:text-xs">{{ $taskCategory }}</span>
                        </td>
                        <td class="min-w-[240px] whitespace-nowrap px-2.5 py-3.5 text-left align-middle text-xs font-medium text-slate-600">{{ $taskDateRange }}</td>
                        <td class="min-w-[110px] px-2.5 py-3.5 text-left align-middle">
                            @if(($submission->task->priority ?? null) === 'Tinggi')
                                <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border border-red-200 bg-red-50 px-3 py-1 text-xs font-semibold text-red-700"><svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19V5"/><path d="M5 6h11l-2 4 2 4H5"/></svg>Tinggi</span>
                            @elseif(($submission->task->priority ?? null) === 'Sedang')
                                <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800"><svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19V5"/><path d="M5 6h11l-2 4 2 4H5"/></svg>Sedang</span>
                            @else
                                <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800"><svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19V5"/><path d="M5 6h11l-2 4 2 4H5"/></svg>Rendah</span>
                            @endif
                        </td>
                        <td class="min-w-[150px] px-2.5 py-3.5 text-left align-middle">
                            @if($submission->status === 'Disetujui' || $submission->status === 'Selesai')
                                <span class="inline-flex items-center justify-center whitespace-nowrap rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-medium leading-none text-emerald-700">Disetujui</span>
                            @elseif($submission->status === 'Revisi')
                                <span class="inline-flex items-center justify-center whitespace-nowrap rounded-full border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium leading-none text-rose-700">Perlu Revisi</span>
                            @elseif($submission->status === 'Menunggu Review')
                                <span class="inline-flex items-center justify-center whitespace-nowrap rounded-full border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-medium leading-none text-amber-700">Menunggu Review</span>
                            @elseif(in_array($submission->status, ['Belum Dikerjakan', 'Dalam Proses'], true))
                                <span class="inline-flex items-center justify-center whitespace-nowrap rounded-full border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-medium leading-none text-sky-700">Dalam Proses</span>
                            @else
                                <span class="inline-flex items-center justify-center whitespace-nowrap rounded-full border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs font-medium leading-none text-slate-700">{{ $submission->status }}</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-2.5 py-3.5 text-left align-middle">
                            <div class="flex items-center gap-1.5 whitespace-nowrap">
                            @if($extensionStatus)
                                @php
                                    $extensionBadge = match ($extensionStatus) {
                                        'Menunggu Persetujuan Durasi' => ['Menunggu Persetujuan Durasi', 'border-amber-200 bg-amber-50 text-amber-800'],
                                        'Perpanjangan Disetujui' => ['Durasi Diperpanjang', 'border-emerald-200 bg-emerald-50 text-emerald-800'],
                                        'Perpanjangan Ditolak' => ['Perpanjangan Ditolak', 'border-rose-200 bg-rose-50 text-rose-800'],
                                        default => [$extensionStatus, 'border-slate-200 bg-slate-50 text-slate-700'],
                                    };
                                @endphp
                                <span title="{{ $extensionStatus }}" class="inline-flex items-center justify-center whitespace-nowrap rounded-full border px-3 py-1.5 text-xs font-medium leading-none {{ $extensionBadge[1] }}">{{ $extensionBadge[0] }}</span>
                            @elseif(!$canRequestDurationExtensionByStatus)
                                <span class="text-sm text-slate-400">-</span>
                            @endif
                            @if($canRequestDurationExtensionByStatus)
                                <button type="button" data-task-detail data-open-extension-request data-extension-request-button
                                    data-available-label="{{ $extensionStatus === 'Perpanjangan Ditolak' ? 'Ajukan Ulang Perpanjangan Durasi' : 'Ajukan Perpanjangan' }}"
                                    data-cooldown-label="Ajukan Ulang Perpanjangan Durasi"
                                    {{ $durationExtensionCooldownActive ? 'disabled' : '' }}
                                    title="Ajukan perpanjangan durasi" aria-label="Ajukan perpanjangan durasi untuk {{ $taskTitle }}"
                                    data-title="{{ $taskTitle }}" data-category="{{ $taskCategory }}" data-priority="{{ $taskPriority }}" data-duration="{{ $taskDateRange }}" data-days="{{ $taskDurationDays ?? '' }}"
                                    data-task-id="{{ $submission->task_id }}" data-task-deadline="{{ $taskDeadlineDate?->format('Y-m-d') ?? '' }}" data-extension-status="{{ $extensionStatus ?? '' }}" data-extension-deadline="{{ $submission->task?->duration_extension_requested_deadline?->format('Y-m-d') ?? '' }}" data-extension-reason="{{ $submission->task?->duration_extension_reason ?? '' }}" data-extension-rejection="{{ $durationExtensionRejectionReason ?? '' }}" data-extension-rejected-at="{{ $durationExtensionRejectedAt?->toIso8601String() ?? '' }}" data-can-request-extension="{{ $canRequestDurationExtensionByStatus ? '1' : '0' }}"
                                    data-description="{{ $submission->task->description ?? '' }}" data-status="{{ $submission->status }}" data-link="{{ $submission->link_submission }}" data-notes="{{ $submission->notes }}" data-feedback="{{ $submission->supervisor_feedback }}" data-submission-id="{{ $submission->id }}" data-can-update="{{ in_array($submission->status, ['Belum Dikerjakan', 'Dalam Proses', 'Revisi'], true) ? '1' : '0' }}"
                                    class="inline-flex shrink-0 items-center whitespace-nowrap rounded-lg border border-blue-200 bg-blue-50 px-1.5 py-1 text-[9px] font-semibold text-blue-800 transition hover:border-blue-300 hover:bg-blue-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 disabled:cursor-not-allowed disabled:opacity-60">{{ $extensionStatus === 'Perpanjangan Ditolak' ? 'Ajukan Ulang Perpanjangan Durasi' : 'Ajukan Perpanjangan' }}</button>
                            @endif
                            </div>
                            @if($durationExtensionCooldownActive)
                                <p data-extension-countdown data-rejected-at="{{ $durationExtensionRejectedAt->toIso8601String() }}" class="mt-1 text-[10px] font-medium text-rose-700">Pengajuan dapat dilakukan kembali dalam {{ intdiv($cooldownRemainingMinutes, 60) }} jam {{ $cooldownRemainingMinutes % 60 }} menit</p>
                            @endif
                        </td>
                        <td class="min-w-[160px] px-2.5 py-3.5 text-left align-middle">
                            <div class="flex items-center justify-start gap-1.5 shrink-0">
                                <button type="button" data-task-detail title="Lihat detail tugas" aria-label="Lihat detail tugas {{ $taskTitle }}"
                                    data-title="{{ $taskTitle }}" data-category="{{ $taskCategory }}" data-priority="{{ $taskPriority }}" data-duration="{{ $taskDateRange }}" data-days="{{ $taskDurationDays ?? '' }}"
                                    data-task-id="{{ $submission->task_id }}" data-task-deadline="{{ $taskDeadlineDate?->format('Y-m-d') ?? '' }}" data-extension-status="{{ $extensionStatus ?? '' }}" data-extension-deadline="{{ $submission->task?->duration_extension_requested_deadline?->format('Y-m-d') ?? '' }}" data-extension-reason="{{ $submission->task?->duration_extension_reason ?? '' }}" data-extension-rejection="{{ $durationExtensionRejectionReason ?? '' }}" data-extension-rejected-at="{{ $durationExtensionRejectedAt?->toIso8601String() ?? '' }}" data-can-request-extension="{{ $canRequestDurationExtensionByStatus ? '1' : '0' }}"
                                    data-description="{{ $submission->task->description ?? '' }}" data-status="{{ $submission->status }}" data-link="{{ $submission->link_submission }}" data-notes="{{ $submission->notes }}" data-feedback="{{ $submission->supervisor_feedback }}" data-submission-id="{{ $submission->id }}" data-can-update="{{ in_array($submission->status, ['Belum Dikerjakan', 'Dalam Proses', 'Revisi'], true) ? '1' : '0' }}"
                                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                                </button>
                            @if(in_array($submission->status, ['Belum Dikerjakan', 'Dalam Proses', 'Revisi'], true))
                                <button
                                    type="button"
                                    data-update-submission
                                    data-id="{{ $submission->id }}"
                                    data-link="{{ $submission->link_submission }}"
                                    data-notes="{{ $submission->notes }}"
                                    class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1.5 text-xs font-semibold text-blue-800 transition hover:border-blue-300 hover:bg-blue-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                                >
                                    <i class="fas fa-arrow-up-from-bracket" aria-hidden="true"></i>
                                    {{ $submission->status === 'Belum Dikerjakan' ? 'Kumpulkan' : 'Update' }}
                                </button>
                            @elseif($submission->status === 'Menunggu Review')
                                <span class="inline-flex items-center gap-1 text-xs font-medium text-amber-700"><i class="fas fa-clock" aria-hidden="true"></i><span class="hidden sm:inline">Terkirim</span></span>
                            @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr id="task-empty-state">
                        <td colspan="8" class="px-6 py-12 text-center">
                            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"><i class="fas fa-clipboard-list" aria-hidden="true"></i></div>
                            <p class="mt-3 font-medium text-slate-700">Belum ada tugas</p>
                            <p class="mt-1 text-sm text-slate-500">Tugas yang diberikan akan muncul di sini.</p>
                        </td>
                    </tr>
                    @endforelse
                    <tr id="task-no-results" class="hidden">
                        <td colspan="8" class="px-6 py-10 text-center text-sm text-slate-500">Tidak ada tugas yang cocok dengan pencarian atau filter.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<div id="taskDetailModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/70 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="task-detail-title">
    <div class="w-full max-w-2xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
        <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-5 sm:px-6">
            <div class="min-w-0"><p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-700">Lihat Detail Tugas</p><h2 id="task-detail-title" class="mt-1 break-words text-xl font-bold text-slate-900"></h2></div>
            <button type="button" data-close-task-detail aria-label="Tutup detail tugas" class="shrink-0 rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-800"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
        </div>
        <div class="max-h-[70vh] space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
            <div class="flex flex-wrap gap-2"><span id="task-detail-category" class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700"></span><span id="task-detail-priority" class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold"></span><span id="task-detail-status" class="inline-flex items-center whitespace-nowrap rounded-full border px-3 py-1 text-xs font-semibold"></span></div>
            <section class="rounded-xl border border-slate-200 bg-slate-50 p-4"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Deskripsi tugas</p><p id="task-detail-description" class="mt-2 whitespace-pre-line break-words text-sm leading-6 text-slate-800"></p></section>
            <section><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Durasi</p><p id="task-detail-duration" class="mt-1 text-sm font-medium text-slate-800"></p></section>
            <section class="space-y-3 rounded-xl border border-slate-200 bg-white p-4">
                <div><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pengajuan Perpanjangan Durasi</p><span id="task-extension-status" class="mt-2 inline-flex rounded-full border px-3 py-1 text-xs font-semibold"></span><p id="task-extension-summary" class="mt-2 text-sm text-slate-700"></p><p id="task-extension-cooldown" class="mt-2 hidden rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-medium text-rose-800"></p></div>
                <div id="task-extension-request-reason-wrap" class="hidden"><p class="text-xs font-semibold text-slate-500">Alasan pengajuan</p><p id="task-extension-request-reason" class="mt-1 whitespace-pre-line break-words text-sm leading-6 text-slate-800"></p></div>
                <div id="task-extension-rejection-wrap" class="hidden rounded-lg border border-rose-200 bg-rose-50 p-3"><p class="text-xs font-semibold text-rose-800">Alasan penolakan supervisor</p><p id="task-extension-rejection" class="mt-1 whitespace-pre-line break-words text-sm leading-6 text-slate-800"></p></div>
                <button type="button" id="task-extension-toggle" class="hidden rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-800 hover:bg-blue-100 disabled:cursor-not-allowed disabled:opacity-60">Ajukan Perpanjangan Durasi</button>
                <form id="task-extension-form" method="POST" action="#" class="hidden space-y-3 rounded-lg bg-slate-50 p-3">
                    @csrf
                    <div><label for="task-extension-deadline" class="block text-xs font-semibold text-slate-700">Tanggal selesai yang diajukan</label><input id="task-extension-deadline" type="date" name="requested_deadline" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100"></div>
                    <div><label for="task-extension-reason" class="block text-xs font-semibold text-slate-700">Alasan perpanjangan</label><textarea id="task-extension-reason" name="reason" rows="3" required maxlength="2000" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100" placeholder="Jelaskan alasan dan kendala pengerjaan..."></textarea></div>
                    <div class="flex justify-end gap-2"><button type="button" id="task-extension-cancel" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Batal</button><button type="submit" class="rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-800">Kirim Pengajuan</button></div>
                </form>
            </section>
            <section class="space-y-3 rounded-xl border border-slate-200 p-4"><div><h3 class="text-sm font-semibold text-slate-900">Arsip Pengerjaan</h3><a id="task-detail-link" href="#" target="_blank" rel="noopener noreferrer" class="mt-2 hidden inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-800 hover:bg-blue-100"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9"/><path d="M18 13v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h5"/></svg>Buka hasil pekerjaan</a><p id="task-detail-no-link" class="mt-2 text-sm text-slate-500">Belum ada link hasil pekerjaan.</p></div><div id="task-detail-notes-wrap" class="hidden border-t border-slate-200 pt-3"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Catatan intern</p><p id="task-detail-notes" class="mt-1 whitespace-pre-line break-words text-sm leading-6 text-slate-800"></p></div><div id="task-detail-feedback-wrap" class="hidden border-t border-slate-200 pt-3"><p class="text-xs font-semibold uppercase tracking-wide text-rose-700">Catatan revisi supervisor</p><p id="task-detail-feedback" class="mt-1 whitespace-pre-line break-words text-sm leading-6 text-slate-800"></p></div></section>
        </div>
        <div class="flex flex-col-reverse gap-2 border-t border-slate-200 px-5 py-4 sm:flex-row sm:justify-end sm:px-6"><button type="button" data-close-task-detail class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Tutup</button><button type="button" id="task-detail-update" class="hidden rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Kumpulkan / Update Tugas</button></div>
    </div>
</div>

<!-- Update Submission Modal -->
<div id="updateModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-[#0b1329] rounded-xl p-6 w-full max-w-lg mx-4">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-xl font-semibold text-white">Update Tugas</h3>
            <button onclick="closeUpdateModal()" class="text-gray-400 hover:text-white">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="updateForm" method="POST">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm text-gray-400 mb-2">Link Pengerjaan (Google Docs, Canva, GitHub)</label>
                    <input type="url" name="link_submission" id="link_submission" class="w-full px-4 py-2 bg-[#111c3a] border border-gray-700 rounded-lg text-white focus:outline-none focus:border-blue-500" placeholder="https://...">
                </div>
                <div>
                    <label class="block text-sm text-gray-400 mb-2">Catatan</label>
                    <textarea name="notes" id="notes" rows="3" class="w-full px-4 py-2 bg-[#111c3a] border border-gray-700 rounded-lg text-white focus:outline-none focus:border-blue-500" placeholder="Catatan pengerjaan..."></textarea>
                </div>
                <button type="submit" class="w-full bg-blue hover-blue text-white py-2 rounded-lg transition">
                    Kirim Pengerjaan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const updateModal = document.getElementById('updateModal');
    const updateForm = document.getElementById('updateForm');
    const taskDetailModal = document.getElementById('taskDetailModal');
    const taskDetailStatus = document.getElementById('task-detail-status');
    const taskDetailLink = document.getElementById('task-detail-link');
    const taskDetailUpdate = document.getElementById('task-detail-update');
    const taskExtensionForm = document.getElementById('task-extension-form');
    const taskExtensionToggle = document.getElementById('task-extension-toggle');
    const taskExtensionDeadline = document.getElementById('task-extension-deadline');
    let activeTaskDetail = null;
    const cooldownClockOffset = {{ now('Asia/Jakarta')->getTimestamp() * 1000 }} - Date.now();

    function getExtensionCooldownRemaining(rejectedAt) {
        if (!rejectedAt) return 0;

        const rejectedAtTimestamp = Date.parse(rejectedAt);
        if (!Number.isFinite(rejectedAtTimestamp)) return 0;

        return Math.max(0, rejectedAtTimestamp + 24 * 60 * 60 * 1000 - (Date.now() + cooldownClockOffset));
    }

    function formatExtensionCooldown(remainingMilliseconds) {
        const remainingMinutes = Math.ceil(remainingMilliseconds / 60000);
        const hours = Math.floor(remainingMinutes / 60);
        const minutes = remainingMinutes % 60;

        return `${hours} jam ${minutes} menit`;
    }

    function updateExtensionCooldowns() {
        document.querySelectorAll('[data-extension-countdown]').forEach((notice) => {
            const remaining = getExtensionCooldownRemaining(notice.dataset.rejectedAt);
            notice.classList.toggle('hidden', remaining <= 0);
            if (remaining > 0) {
                notice.textContent = `Pengajuan dapat dilakukan kembali dalam ${formatExtensionCooldown(remaining)}`;
            }
        });

        document.querySelectorAll('[data-extension-request-button]').forEach((button) => {
            const remaining = getExtensionCooldownRemaining(button.dataset.extensionRejectedAt);
            button.disabled = remaining > 0;
            button.textContent = remaining > 0 ? button.dataset.cooldownLabel : button.dataset.availableLabel;
        });

        if (!activeTaskDetail) return;

        const remaining = getExtensionCooldownRemaining(activeTaskDetail.extensionRejectedAt);
        const cooldownActive = remaining > 0;
        const extensionCooldownNotice = document.getElementById('task-extension-cooldown');
        extensionCooldownNotice.textContent = cooldownActive
            ? `Pengajuan dapat dilakukan kembali dalam ${formatExtensionCooldown(remaining)}.`
            : '';
        extensionCooldownNotice.classList.toggle('hidden', !cooldownActive);
        taskExtensionToggle.classList.toggle('hidden', activeTaskDetail.canRequestExtension !== '1');
        taskExtensionToggle.disabled = cooldownActive;
        taskExtensionToggle.textContent = activeTaskDetail.extensionStatus === 'Perpanjangan Ditolak'
            ? 'Ajukan Ulang Perpanjangan Durasi'
            : 'Ajukan Perpanjangan Durasi';
    }

    window.setInterval(updateExtensionCooldowns, 1000);

    function openUpdateModal(id, link, notes) {
        document.getElementById('link_submission').value = link;
        document.getElementById('notes').value = notes;
        updateModal.classList.remove('hidden');
        updateModal.classList.add('flex');
        updateForm.action = `/intern/submission/${id}`;
    }

    function closeUpdateModal() {
        updateModal.classList.add('hidden');
        updateModal.classList.remove('flex');
    }

    function openTaskDetail(button) {
        const detail = button.dataset;
        activeTaskDetail = detail;
        document.getElementById('task-detail-title').textContent = detail.title;
        document.getElementById('task-detail-category').textContent = detail.category || '-';
        document.getElementById('task-detail-description').textContent = detail.description || 'Tidak ada deskripsi tugas.';
        document.getElementById('task-detail-duration').textContent = `${detail.duration || '-'}${detail.days ? ` (${detail.days} hari)` : ''}`;
        const extensionStatus = detail.extensionStatus || '';
        const extensionStatusBadge = document.getElementById('task-extension-status');
        const extensionSummary = document.getElementById('task-extension-summary');
        const extensionRequestedDate = detail.extensionDeadline ? new Date(`${detail.extensionDeadline}T00:00:00`) : null;
        const formattedExtensionDate = extensionRequestedDate && !Number.isNaN(extensionRequestedDate.getTime())
            ? new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }).format(extensionRequestedDate)
            : '';
        const extensionBadge = {
            'Menunggu Persetujuan Durasi': ['Menunggu Persetujuan Durasi', 'border-amber-200 bg-amber-50 text-amber-800'],
            'Perpanjangan Disetujui': ['Durasi Diperpanjang', 'border-emerald-200 bg-emerald-50 text-emerald-800'],
            'Perpanjangan Ditolak': ['Perpanjangan Ditolak', 'border-rose-200 bg-rose-50 text-rose-800'],
        };
        const [extensionLabel, extensionTone] = extensionBadge[extensionStatus] || ['Belum Ada Pengajuan', 'border-slate-200 bg-slate-50 text-slate-700'];
        extensionStatusBadge.className = `mt-2 inline-flex rounded-full border px-3 py-1 text-xs font-semibold ${extensionTone}`;
        extensionStatusBadge.textContent = extensionLabel;
        extensionSummary.textContent = extensionStatus === 'Menunggu Persetujuan Durasi'
            ? `Menunggu persetujuan supervisor untuk tanggal selesai ${formattedExtensionDate || 'yang diajukan'}.`
            : extensionStatus === 'Perpanjangan Disetujui'
                ? `Tanggal selesai diperbarui menjadi ${formattedExtensionDate || 'tanggal yang disetujui'}; durasi dan prioritas telah disesuaikan.`
                : extensionStatus === 'Perpanjangan Ditolak'
                    ? 'Pengajuan ditolak. Tanggal selesai dan durasi tetap menggunakan jadwal sebelumnya.'
                    : 'Belum ada pengajuan perpanjangan durasi untuk tugas ini.';
        const requestReason = detail.extensionReason || '';
        document.getElementById('task-extension-request-reason').textContent = requestReason;
        document.getElementById('task-extension-request-reason-wrap').classList.toggle('hidden', !requestReason);
        const rejectionReason = detail.extensionRejection || '';
        document.getElementById('task-extension-rejection').textContent = rejectionReason;
        document.getElementById('task-extension-rejection-wrap').classList.toggle('hidden', !rejectionReason);
        taskExtensionForm.classList.add('hidden');
        taskExtensionForm.reset();
        taskExtensionForm.action = `/intern/tasks/${detail.taskId}/duration-extension`;
        updateExtensionCooldowns();
        if (detail.taskDeadline) {
            const nextDay = new Date(`${detail.taskDeadline}T00:00:00`);
            nextDay.setDate(nextDay.getDate() + 1);
            taskExtensionDeadline.min = `${nextDay.getFullYear()}-${String(nextDay.getMonth() + 1).padStart(2, '0')}-${String(nextDay.getDate()).padStart(2, '0')}`;
        } else {
            taskExtensionDeadline.removeAttribute('min');
        }
        const statusLabel = { 'Belum Dikerjakan': 'Dalam Proses', 'Dalam Proses': 'Dalam Proses', 'Revisi': 'Perlu Revisi', 'Menunggu Review': 'Menunggu Review', 'Disetujui': 'Disetujui', 'Selesai': 'Disetujui' };
        const statusStyles = { 'Disetujui': 'border-emerald-200 bg-emerald-50 text-emerald-700', 'Perlu Revisi': 'border-rose-200 bg-rose-50 text-rose-700', 'Menunggu Review': 'border-amber-200 bg-amber-50 text-amber-700', 'Dalam Proses': 'border-sky-200 bg-sky-50 text-sky-700' };
        const normalizedStatus = statusLabel[detail.status] || detail.status;
        taskDetailStatus.className = `inline-flex items-center whitespace-nowrap rounded-full border px-3 py-1 text-xs font-semibold ${statusStyles[normalizedStatus] || 'border-slate-200 bg-slate-100 text-slate-700'}`;
        taskDetailStatus.textContent = normalizedStatus;
        const priorityStyles = { Tinggi: 'border-red-200 bg-red-50 text-red-700', Sedang: 'border-amber-200 bg-amber-50 text-amber-800', Rendah: 'border-emerald-200 bg-emerald-50 text-emerald-800' };
        const priorityBadge = document.getElementById('task-detail-priority');
        const priority = detail.priority || 'Rendah';
        priorityBadge.className = `inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold ${priorityStyles[priority] || priorityStyles.Rendah}`;
        priorityBadge.textContent = priority;

        const notesWrap = document.getElementById('task-detail-notes-wrap');
        const notes = document.getElementById('task-detail-notes');
        notes.textContent = detail.notes || '';
        notesWrap.classList.toggle('hidden', !detail.notes);
        document.getElementById('task-detail-feedback').textContent = detail.feedback || '';
        document.getElementById('task-detail-feedback-wrap').classList.toggle('hidden', !detail.feedback);

        taskDetailLink.classList.add('hidden');
        taskDetailLink.removeAttribute('href');
        document.getElementById('task-detail-no-link').classList.remove('hidden');
        if (detail.link) {
            try {
                const url = new URL(detail.link, window.location.origin);
                if (url.protocol === 'https:' || url.protocol === 'http:') {
                    taskDetailLink.href = url.href;
                    taskDetailLink.classList.remove('hidden');
                    document.getElementById('task-detail-no-link').classList.add('hidden');
                }
            } catch (error) {
                console.error('Unable to open the saved task submission link.', error);
            }
        }

        taskDetailUpdate.classList.toggle('hidden', detail.canUpdate !== '1');

        taskDetailModal.classList.remove('hidden');
        taskDetailModal.classList.add('flex');
        taskDetailModal.querySelector('[data-close-task-detail]').focus();
    }

    function closeTaskDetail() {
        taskDetailModal.classList.add('hidden');
        taskDetailModal.classList.remove('flex');
    }

    document.querySelectorAll('[data-update-submission]').forEach((button) => {
        button.addEventListener('click', () => {
            openUpdateModal(button.dataset.id, button.dataset.link || '', button.dataset.notes || '');
        });
    });

    document.querySelectorAll('[data-task-detail]').forEach((button) => {
        button.addEventListener('click', () => {
            openTaskDetail(button);
            if (button.hasAttribute('data-open-extension-request')) {
                taskExtensionForm.classList.remove('hidden');
                taskExtensionForm.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            }
        });
    });

    document.querySelectorAll('[data-close-task-detail]').forEach((button) => {
        button.addEventListener('click', closeTaskDetail);
    });

    taskDetailUpdate.addEventListener('click', () => {
        if (!activeTaskDetail) return;
        const detail = activeTaskDetail;
        closeTaskDetail();
        openUpdateModal(detail.submissionId, detail.link || '', detail.notes || '');
    });

    taskExtensionToggle.addEventListener('click', () => {
        taskExtensionForm.classList.toggle('hidden');
    });
    document.getElementById('task-extension-cancel').addEventListener('click', () => {
        taskExtensionForm.classList.add('hidden');
        taskExtensionForm.reset();
    });

    taskDetailModal.addEventListener('click', (event) => {
        if (event.target === taskDetailModal) closeTaskDetail();
    });

    const taskSearch = document.getElementById('task-search');
    const taskCategoryFilter = document.getElementById('task-category-filter');
    const taskStatusFilter = document.getElementById('task-status-filter');
    const taskRows = Array.from(document.querySelectorAll('.task-table-row'));
    const taskVisibleCount = document.getElementById('task-visible-count');
    const taskNoResults = document.getElementById('task-no-results');

    function filterTasks() {
        const query = taskSearch.value.trim().toLocaleLowerCase('id');
        const category = taskCategoryFilter.value;
        const status = taskStatusFilter.value;
        let visibleCount = 0;

        taskRows.forEach((row) => {
            const matches = row.dataset.title.includes(query)
                && (!category || row.dataset.category === category)
                && (!status || row.dataset.status === status);
            row.classList.toggle('hidden', !matches);
            if (matches) visibleCount += 1;
        });

        taskVisibleCount.textContent = visibleCount;
        taskNoResults.classList.toggle('hidden', visibleCount > 0 || taskRows.length === 0);
    }

    taskSearch.addEventListener('input', filterTasks);
    taskCategoryFilter.addEventListener('change', filterTasks);
    taskStatusFilter.addEventListener('change', filterTasks);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeUpdateModal();
            closeTaskDetail();
        }
    });
</script>
@endpush
