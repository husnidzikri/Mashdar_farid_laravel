@extends('layouts.app')

@section('title', 'Task Management - NawaTara InternTrack')

@section('header', 'Task Management')

@section('content')
<style>
    .task-deadline-input::-webkit-calendar-picker-indicator {
        cursor: pointer;
        opacity: 1;
        filter: invert(68%) sepia(11%) saturate(460%) hue-rotate(177deg) brightness(92%) contrast(88%);
    }
</style>

<div class="space-y-6">
    <!-- Search and Filter -->
    <div class="task-filter-card card cursor-default rounded-xl border border-slate-200 p-4 shadow-sm transition-all duration-300 ease-in-out hover:border-blue-200 hover:shadow-md">
        <div class="flex flex-col items-stretch justify-between gap-3 md:flex-row md:items-center">
            <div class="w-full flex-1">
                <label for="search" class="sr-only">Cari tugas</label>
                <input type="text" id="search" placeholder="Cari tugas..."
                    class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 shadow-sm placeholder:text-slate-400 transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
            </div>
            <div class="flex w-full flex-col gap-2 sm:flex-row md:w-auto">
                <label for="filterCategory" class="sr-only">Filter kategori tugas</label>
                <select id="filterCategory" class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/30 sm:min-w-44 md:w-auto">
                    <option value="">Semua Kategori</option>
                    <option value="Konten">Konten</option>
                    <option value="Coding">Coding</option>
                    <option value="Design">Design</option>
                    <option value="Lainnya">Lainnya</option>
                </select>
                <button type="button" onclick="openModal()" class="inline-flex min-h-10 items-center justify-center whitespace-nowrap rounded-lg bg-blue px-4 py-2 text-sm font-semibold text-white shadow-sm transition-all duration-200 hover:bg-blue-600 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <i class="fas fa-plus mr-2" aria-hidden="true"></i>Buat Task Baru
                </button>
            </div>
        </div>
    </div>

    <!-- Tasks Table -->
    <div class="card rounded-xl p-6">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] table-fixed" id="tasksTable">
                <colgroup>
                    <col class="w-[4%]">
                    <col class="w-[14%]">
                    <col class="w-[10%]">
                    <col class="w-[20%]">
                    <col class="w-[12%]">
                    <col class="w-[17%]">
                    <col class="w-[13%]">
                    <col class="w-[10%]">
                </colgroup>
                <thead>
                    <tr class="border-b border-gray-700 text-left text-sm text-gray-400">
                        <th class="whitespace-nowrap px-2 py-4 text-center font-medium">NO.</th>
                        <th class="px-4 py-4 font-medium">Judul Tugas</th>
                        <th class="whitespace-nowrap px-4 py-4 font-medium">Kategori</th>
                        <th class="whitespace-nowrap px-4 py-4 font-medium">Durasi</th>
                        <th class="whitespace-nowrap px-4 py-4 font-medium">Prioritas</th>
                        <th class="px-4 py-4 font-medium">Perpanjangan Durasi</th>
                        <th class="px-4 py-4 font-medium">Assignee</th>
                        <th class="whitespace-nowrap px-4 py-4 text-center font-medium">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($tasks as $task)
                    @php
                        $taskCreatedAt = $task->created_at;
                        $taskDeadline = $task->deadline;
                        $taskDateRange = $task->durationLabel();
                        $extensionStatus = $task->duration_extension_status;
                        $extensionBadge = match ($extensionStatus) {
                            'Menunggu Persetujuan Durasi' => ['Menunggu Persetujuan Durasi', 'border-amber-200 bg-amber-50 text-amber-800'],
                            'Perpanjangan Disetujui' => ['Durasi Diperpanjang', 'border-emerald-200 bg-emerald-50 text-emerald-800'],
                            'Perpanjangan Ditolak' => ['Perpanjangan Ditolak', 'border-rose-200 bg-rose-50 text-rose-800'],
                            default => null,
                        };
                        $taskSubmissions = $task->submissions->map(fn ($submission) => [
                            'name' => $submission->intern?->name ?? 'Intern tidak tersedia',
                            'status' => $submission->status ?? 'Belum ada status',
                            'link' => $submission->link_submission,
                        ])->values();
                    @endphp
                    <tr class="table-row">
                        <td class="whitespace-nowrap px-2 py-4 text-center align-middle text-gray-400">{{ $task->display_number }}</td>
                        <td class="max-w-[260px] px-4 py-4 align-middle text-white" title="{{ $task->title }}">
                            <span class="line-clamp-2 leading-6">{{ $task->title }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-4 align-middle text-gray-300">
                            <span class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700">{{ $task->category }}</span>
                        </td>
                        <td class="px-4 py-4 align-middle text-sm font-medium text-gray-300" title="{{ $taskDateRange }}">
                            <span class="block break-words leading-5">{{ $taskDateRange }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-4 align-middle text-gray-300">
                            @if($task->priority === 'Tinggi')
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-3 py-1 text-xs font-semibold text-red-700"><svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19V5"/><path d="M5 6h11l-2 4 2 4H5"/></svg>Tinggi</span>
                            @elseif($task->priority === 'Sedang')
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800"><svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19V5"/><path d="M5 6h11l-2 4 2 4H5"/></svg>Sedang</span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800"><svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19V5"/><path d="M5 6h11l-2 4 2 4H5"/></svg>Rendah</span>
                            @endif
                        </td>
                        <td class="px-4 py-4 align-middle">
                            @if($extensionStatus === 'Menunggu Persetujuan Durasi')
                                <button type="button" data-open-extension-review class="inline-flex items-center text-xs font-medium px-3 py-1.5 rounded-lg whitespace-nowrap border border-amber-200 bg-amber-50 text-amber-800 transition hover:bg-amber-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500" aria-label="Tinjau pengajuan perpanjangan durasi untuk {{ $task->title }}">Tinjau Pengajuan</button>
                            @elseif($extensionBadge)
                                <span title="{{ $extensionStatus }}" class="text-xs font-medium leading-none px-3 py-1.5 rounded-full inline-flex items-center justify-center whitespace-nowrap border {{ $extensionBadge[1] }}">{{ $extensionBadge[0] }}</span>
                            @else
                                <span class="text-sm text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="break-words px-4 py-4 align-middle leading-6 text-gray-300">
                            {{ $task->submissions->pluck('intern.name')->implode(', ') }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-4 text-center align-middle">
                            <div class="flex items-center justify-center gap-1">
                                <button
                                    type="button"
                                    data-task-detail
                                    data-title="{{ $task->title }}"
                                    data-description="{{ $task->description }}"
                                    data-category="{{ $task->category }}"
                                    data-priority="{{ $task->priority }}"
                                    data-duration="{{ $taskDateRange }}"
                                    data-task-id="{{ $task->id }}"
                                    data-extension-status="{{ $extensionStatus ?? '' }}"
                                    data-extension-deadline="{{ $task->duration_extension_requested_deadline?->format('Y-m-d') ?? '' }}"
                                    data-extension-reason="{{ $task->duration_extension_reason ?? '' }}"
                                    data-extension-rejection="{{ $task->duration_extension_rejection_reason ?? '' }}"
                                    data-extension-requester="{{ $task->durationExtensionRequester?->name ?? '' }}"
                                    data-submissions="{{ $taskSubmissions->toJson() }}"
                                    title="Lihat detail tugas"
                                    aria-label="Lihat detail tugas {{ $task->title }}"
                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-blue-50 hover:text-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                                </button>
                            <button type="button" data-delete-task data-delete-url="{{ route('supervisor.tasks.delete', $task->id) }}" data-task-title="{{ $task->title }}" aria-label="Hapus tugas {{ $task->title }}" class="rounded-lg p-2 text-slate-400 transition hover:bg-red-50 hover:text-red-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16"/><path d="M10 11v6M14 11v6"/><path d="M6 7l1 13h10l1-13"/><path d="M9 7V4h6v3"/></svg>
                            </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-5 py-10 text-center text-gray-400">Belum ada tugas</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="deleteTaskModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/50 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="delete-task-title" aria-describedby="delete-task-description">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl shadow-black/20 sm:p-7">
        <div class="flex flex-col items-center text-center">
            <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-600">
                <i class="fas fa-trash-can text-lg" aria-hidden="true"></i>
            </div>
            <h2 id="delete-task-title" class="text-lg font-semibold text-gray-900">Hapus tugas?</h2>
            <p id="delete-task-description" class="mt-2 text-sm leading-6 text-gray-600">
                Apakah Anda yakin ingin menghapus tugas <span class="font-semibold text-gray-900" data-delete-task-name></span>? Tindakan ini tidak dapat dibatalkan.
            </p>
        </div>
        <form id="delete-task-form" method="POST" class="mt-7 grid grid-cols-2 items-center gap-3">
            @csrf
            @method('DELETE')
            <button type="button" data-delete-cancel class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-400">
                Batal
            </button>
            <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2">
                <i class="fas fa-trash-can" aria-hidden="true"></i>Ya, Hapus
            </button>
        </form>
    </div>
</div>

<div id="taskDetailModal" class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-950/70 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="task-detail-title">
    <div class="w-full max-w-2xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
        <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-5">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-600">Detail tugas</p>
                <h2 id="task-detail-title" class="mt-1 break-words text-xl font-bold text-slate-900"></h2>
            </div>
            <button type="button" data-close-task-detail title="Tutup detail tugas" aria-label="Tutup detail tugas" class="shrink-0 rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>
        <div class="max-h-[70vh] space-y-5 overflow-y-auto px-6 py-6">
            <div class="flex flex-wrap gap-2">
                <span id="task-detail-category" class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700"></span>
                <span id="task-detail-priority" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold"></span>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Durasi</p>
                <p id="task-detail-duration" class="mt-1 text-sm font-medium text-slate-800"></p>
            </div>
            <section id="task-duration-extension-panel" class="hidden space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
                <div><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pengajuan Perpanjangan Durasi</p><span id="task-extension-status" class="mt-2 inline-flex rounded-full border px-3 py-1 text-xs font-semibold"></span><p id="task-extension-summary" class="mt-2 text-sm text-slate-700"></p></div>
                <div id="task-extension-requester-wrap" class="hidden"><p class="text-xs font-semibold text-slate-500">Diajukan oleh</p><p id="task-extension-requester" class="mt-1 text-sm font-medium text-slate-800"></p></div>
                <div id="task-extension-request-reason-wrap" class="hidden"><p class="text-xs font-semibold text-slate-500">Alasan intern</p><p id="task-extension-request-reason" class="mt-1 whitespace-pre-line break-words text-sm leading-6 text-slate-800"></p></div>
                <div id="task-extension-rejection-wrap" class="hidden rounded-lg border border-rose-200 bg-rose-50 p-3"><p class="text-xs font-semibold text-rose-800">Alasan penolakan</p><p id="task-extension-rejection" class="mt-1 whitespace-pre-line break-words text-sm leading-6 text-slate-800"></p></div>
                <form id="task-extension-review-form" method="POST" action="#" class="hidden space-y-3 border-t border-slate-200 pt-3">
                    @csrf
                    <div><label for="task-extension-rejection-input" class="block text-xs font-semibold text-slate-700">Alasan penolakan</label><textarea id="task-extension-rejection-input" name="rejection_reason" rows="2" maxlength="2000" data-app-trimmed-required="true" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100" placeholder="Jelaskan alasan penolakan..."></textarea><p class="mt-1 text-xs text-slate-500">Wajib diisi saat menolak pengajuan.</p></div>
                    <div class="flex flex-wrap justify-end gap-2"><button type="submit" name="action" value="reject" data-duration-extension-action class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-semibold text-rose-800 hover:bg-rose-100">Tolak Pengajuan</button><button type="submit" name="action" value="approve" data-duration-extension-action class="rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Setujui Perpanjangan</button></div>
                </form>
            </section>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Deskripsi</p>
                <p id="task-detail-description" class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700"></p>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Assignee & status pengumpulan</p>
                <div id="task-detail-submissions" class="mt-2 space-y-2"></div>
            </div>
        </div>
        <div class="flex justify-end border-t border-slate-200 px-6 py-4">
            <button type="button" data-close-task-detail class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">Tutup</button>
        </div>
    </div>
</div>

<!-- Create Task Modal -->
<div id="taskModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-[#0b1329] rounded-xl p-6 w-full max-w-lg mx-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-xl font-semibold text-white">Buat Task Baru</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-white">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form action="{{ route('supervisor.tasks.store') }}" method="POST">
            @csrf
            <div class="space-y-4">
                <div>
                    <label class="block text-sm text-gray-400 mb-2">Judul Tugas</label>
                    <input type="text" name="title" required class="w-full px-4 py-2 bg-[#111c3a] border border-gray-700 rounded-lg text-white focus:outline-none focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-sm text-gray-400 mb-2">Deskripsi</label>
                    <textarea name="description" required rows="3" class="w-full px-4 py-2 bg-[#111c3a] border border-gray-700 rounded-lg text-white focus:outline-none focus:border-blue-500"></textarea>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-sm text-gray-400 mb-2">Kategori</label>
                        <select name="category" required class="w-full px-4 py-2 bg-[#111c3a] border border-gray-700 rounded-lg text-white focus:outline-none focus:border-blue-500">
                            <option value="Konten">Konten</option>
                            <option value="Coding">Coding</option>
                            <option value="Design">Design</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-400 mb-2">Tanggal target selesai</label>
                        <input id="task-deadline" type="date" name="deadline" value="{{ old('deadline') }}" min="{{ now()->toDateString() }}" required style="color-scheme: dark;" class="task-deadline-input w-full rounded-lg border border-gray-700 bg-[#111c3a] px-4 py-2 text-white focus:border-blue-500 focus:outline-none">
                    </div>
                </div>
                @error('deadline')
                        <p class="mt-1 text-sm text-red-400" role="alert">{{ $message }}</p>
                @enderror
                <div>
                    <label class="block text-sm text-gray-400 mb-2">Assign ke Intern</label>
                    <div class="space-y-2 max-h-40 overflow-y-auto">
                        @foreach($interns as $intern)
                        <label class="flex items-center text-gray-300">
                            <input type="checkbox" name="interns[]" value="{{ $intern->id }}" class="mr-2">
                            {{ $intern->name }} ({{ $intern->division }})
                        </label>
                        @endforeach
                    </div>
                </div>
                <button type="submit" class="w-full bg-blue hover-blue text-white py-2 rounded-lg transition">
                    Simpan Tugas
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const deadlineInput = document.querySelector('input[name="deadline"]');
    const pastDeadlineMessage = 'Durasi tugas tidak boleh berakhir sebelum hari ini.';

    deadlineInput.addEventListener('input', () => {
        deadlineInput.setCustomValidity(
            deadlineInput.value && deadlineInput.value < deadlineInput.min ? pastDeadlineMessage : ''
        );
    });
    deadlineInput.addEventListener('invalid', () => {
        if (deadlineInput.validity.rangeUnderflow) {
            deadlineInput.setCustomValidity(pastDeadlineMessage);
        }
    });

    @if($errors->has('deadline'))
        openModal();
    @endif

    function openModal() {
        document.getElementById('taskModal').classList.remove('hidden');
        document.getElementById('taskModal').classList.add('flex');
    }

    function closeModal() {
        document.getElementById('taskModal').classList.add('hidden');
        document.getElementById('taskModal').classList.remove('flex');
    }

    const taskDetailModal = document.getElementById('taskDetailModal');
    const taskDetailPriority = document.getElementById('task-detail-priority');
    const taskDetailSubmissions = document.getElementById('task-detail-submissions');
    const durationExtensionPanel = document.getElementById('task-duration-extension-panel');
    const durationExtensionReviewForm = document.getElementById('task-extension-review-form');
    const durationExtensionRejectionInput = document.getElementById('task-extension-rejection-input');

    function closeTaskDetail() {
        taskDetailModal.classList.add('hidden');
        taskDetailModal.classList.remove('flex');
    }

    function openTaskDetail(button) {
        const detail = button.dataset;
        document.getElementById('task-detail-title').textContent = detail.title;
        document.getElementById('task-detail-category').textContent = detail.category;
        document.getElementById('task-detail-duration').textContent = detail.duration || '-';
        document.getElementById('task-detail-description').textContent = detail.description || 'Tidak ada deskripsi tugas.';

        const extensionStatus = detail.extensionStatus || '';
        durationExtensionPanel.classList.toggle('hidden', !extensionStatus);
        const extensionBadge = {
            'Menunggu Persetujuan Durasi': ['Menunggu Persetujuan Durasi', 'border-amber-200 bg-amber-50 text-amber-800'],
            'Perpanjangan Disetujui': ['Durasi Diperpanjang', 'border-emerald-200 bg-emerald-50 text-emerald-800'],
            'Perpanjangan Ditolak': ['Perpanjangan Ditolak', 'border-rose-200 bg-rose-50 text-rose-800'],
        };
        const [extensionLabel, extensionTone] = extensionBadge[extensionStatus] || ['Belum Ada Pengajuan', 'border-slate-200 bg-slate-50 text-slate-700'];
        const extensionStatusBadge = document.getElementById('task-extension-status');
        extensionStatusBadge.className = `mt-2 inline-flex rounded-full border px-3 py-1 text-xs font-semibold ${extensionTone}`;
        extensionStatusBadge.textContent = extensionLabel;
        const extensionDate = detail.extensionDeadline ? new Date(`${detail.extensionDeadline}T00:00:00`) : null;
        const formattedExtensionDate = extensionDate && !Number.isNaN(extensionDate.getTime())
            ? new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }).format(extensionDate)
            : '';
        document.getElementById('task-extension-summary').textContent = extensionStatus === 'Menunggu Persetujuan Durasi'
            ? `Intern mengajukan tanggal selesai ${formattedExtensionDate || 'baru'} dan menunggu keputusan supervisor.`
            : extensionStatus === 'Perpanjangan Disetujui'
                ? `Durasi diperpanjang sampai ${formattedExtensionDate || 'tanggal yang disetujui'}. Prioritas tugas dihitung ulang.`
                : 'Pengajuan ditolak. Deadline dan prioritas tugas tetap seperti semula.';
        document.getElementById('task-extension-requester').textContent = detail.extensionRequester || '-';
        document.getElementById('task-extension-requester-wrap').classList.toggle('hidden', !detail.extensionRequester);
        document.getElementById('task-extension-request-reason').textContent = detail.extensionReason || '';
        document.getElementById('task-extension-request-reason-wrap').classList.toggle('hidden', !detail.extensionReason);
        document.getElementById('task-extension-rejection').textContent = detail.extensionRejection || '';
        document.getElementById('task-extension-rejection-wrap').classList.toggle('hidden', !detail.extensionRejection);
        const canReviewExtension = extensionStatus === 'Menunggu Persetujuan Durasi';
        durationExtensionReviewForm.classList.toggle('hidden', !canReviewExtension);
        durationExtensionReviewForm.action = `/supervisor/tasks/${detail.taskId}/duration-extension`;
        durationExtensionRejectionInput.value = '';
        durationExtensionRejectionInput.required = false;
        durationExtensionRejectionInput.removeAttribute('data-app-validation-invalid');
        durationExtensionRejectionInput.removeAttribute('aria-invalid');
        durationExtensionRejectionInput.removeAttribute('aria-describedby');
        const rejectionValidationMessage = Array.from(durationExtensionReviewForm.querySelectorAll('[data-app-validation-message]'))
            .find((message) => message.dataset.appValidationMessage === durationExtensionRejectionInput.id);
        if (rejectionValidationMessage) rejectionValidationMessage.remove();

        const priorityStyles = {
            Tinggi: 'border-red-200 bg-red-50 text-red-700',
            Sedang: 'border-amber-200 bg-amber-50 text-amber-800',
            Rendah: 'border-emerald-200 bg-emerald-50 text-emerald-800',
        };
        taskDetailPriority.className = `inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold ${priorityStyles[detail.priority] || priorityStyles.Rendah}`;
        taskDetailPriority.innerHTML = '<svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19V5"/><path d="M5 6h11l-2 4 2 4H5"/></svg>';
        taskDetailPriority.append(document.createTextNode(detail.priority || 'Rendah'));

        taskDetailSubmissions.replaceChildren();
        let submissions = [];
        try {
            submissions = JSON.parse(detail.submissions || '[]');
        } catch (error) {
            console.error('Unable to read task submission details.', error);
        }
        if (!submissions.length) {
            const empty = document.createElement('p');
            empty.className = 'text-sm text-slate-500';
            empty.textContent = 'Belum ada intern yang ditugaskan.';
            taskDetailSubmissions.append(empty);
        } else {
            submissions.forEach((submission) => {
                const item = document.createElement('div');
                item.className = 'flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5';
                const name = document.createElement('span');
                name.className = 'text-sm font-semibold text-slate-800';
                name.textContent = submission.name;
                const status = document.createElement('span');
                status.className = 'text-xs font-medium text-slate-600';
                status.textContent = submission.status;
                item.append(name, status);
                if (submission.link) {
                    const link = document.createElement('a');
                    link.href = submission.link;
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                    link.className = 'w-full text-xs font-semibold text-blue-700 hover:text-blue-900 sm:w-auto';
                    link.textContent = 'Buka hasil pengumpulan';
                    item.append(link);
                }
                taskDetailSubmissions.append(item);
            });
        }

        taskDetailModal.classList.remove('hidden');
        taskDetailModal.classList.add('flex');
        taskDetailModal.querySelector('[data-close-task-detail]').focus();
    }

    document.querySelectorAll('[data-task-detail]').forEach((button) => {
        button.addEventListener('click', () => openTaskDetail(button));
    });
    document.querySelectorAll('[data-open-extension-review]').forEach((button) => {
        button.addEventListener('click', () => {
            const taskDetailButton = button.closest('tr')?.querySelector('[data-task-detail]');
            if (!taskDetailButton) return;
            openTaskDetail(taskDetailButton);
            durationExtensionPanel.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        });
    });
    document.querySelectorAll('[data-close-task-detail]').forEach((button) => {
        button.addEventListener('click', closeTaskDetail);
    });
    taskDetailModal.addEventListener('click', (event) => {
        if (event.target === taskDetailModal) closeTaskDetail();
    });

    durationExtensionReviewForm.querySelectorAll('[data-duration-extension-action]').forEach((button) => {
        button.addEventListener('click', () => {
            durationExtensionRejectionInput.required = button.value === 'reject';
        });
    });

    const deleteTaskModal = document.getElementById('deleteTaskModal');
    const deleteTaskForm = document.getElementById('delete-task-form');
    const deleteTaskName = deleteTaskModal.querySelector('[data-delete-task-name]');
    const deleteTaskCancel = deleteTaskModal.querySelector('[data-delete-cancel]');
    let deleteTaskTrigger = null;

    function closeDeleteTaskModal() {
        deleteTaskModal.classList.add('hidden');
        deleteTaskModal.classList.remove('flex');
        deleteTaskForm.removeAttribute('action');
        if (deleteTaskTrigger) deleteTaskTrigger.focus();
    }

    document.querySelectorAll('[data-delete-task]').forEach((button) => {
        button.addEventListener('click', () => {
            deleteTaskTrigger = button;
            deleteTaskForm.action = button.dataset.deleteUrl;
            deleteTaskName.textContent = button.dataset.taskTitle;
            deleteTaskModal.classList.remove('hidden');
            deleteTaskModal.classList.add('flex');
            deleteTaskCancel.focus();
        });
    });

    deleteTaskCancel.addEventListener('click', closeDeleteTaskModal);
    deleteTaskModal.addEventListener('click', (event) => {
        if (event.target === deleteTaskModal) closeDeleteTaskModal();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !deleteTaskModal.classList.contains('hidden')) {
            closeDeleteTaskModal();
        }
        if (event.key === 'Escape' && !taskDetailModal.classList.contains('hidden')) {
            closeTaskDetail();
        }
    });

    // Search and Filter
    document.getElementById('search').addEventListener('input', filterTasks);
    document.getElementById('filterCategory').addEventListener('change', filterTasks);

    function filterTasks() {
        const search = document.getElementById('search').value.toLowerCase();
        const category = document.getElementById('filterCategory').value;
        const rows = document.querySelectorAll('#tasksTable tbody tr');

        rows.forEach(row => {
            const title = row.cells[1].textContent.toLowerCase();
            const taskCategory = row.cells[2].textContent;
            const matchesSearch = title.includes(search);
            const matchesCategory = !category || taskCategory.includes(category);
            row.style.display = matchesSearch && matchesCategory ? '' : 'none';
        });
    }
</script>
@endpush
@endsection
