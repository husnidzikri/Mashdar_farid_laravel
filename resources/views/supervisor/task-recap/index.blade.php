@extends('layouts.app')

@section('title', 'Rekap Tugas - NawaTara InternTrack')
@section('header', 'Rekap Tugas')

@section('content')
<style>
    .task-recap-print-only { display: none; }

    @media print {
        @page {
            size: A4 portrait;
            margin: 15mm 13mm 20mm;
            @bottom-center { content: "Halaman " counter(page) " dari " counter(pages); color: #475569; font-size: 9pt; }
        }

        html, body { background: #fff !important; color: #0f172a !important; }
        body { font-family: Arial, sans-serif !important; }
        html, body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        #app-sidebar, header, #logout-modal, .task-recap-screen-only, .task-recap-filter, .task-recap-summary { display: none !important; }
        #main-content { margin-left: 0 !important; width: 100% !important; }
        #main-content > div { padding: 0 !important; }
        .task-recap-print-only { display: block !important; }
        .task-recap-report { max-width: none !important; margin: 0 !important; }
        .task-recap-document-header { margin: 0 0 2mm !important; padding: 0; break-inside: avoid; page-break-inside: avoid; }
        .task-recap-brand { display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, 0.9fr); align-items: center; gap: 5mm; padding-bottom: 4mm; border-bottom: 2.5pt solid #1e293b; }
        .task-recap-brand-identity { display: flex; min-width: 0; align-items: center; gap: 4mm; }
        .task-recap-brand-mark { display: flex; width: 15mm; height: 15mm; align-items: center; justify-content: center; border: 1.5pt solid #1e3a5f; background: #1e3a5f; color: #fff; font-size: 17pt; font-weight: 700; }
        .task-recap-brand-name { margin: 0; color: #1e293b; font-size: 13pt; font-weight: 700; letter-spacing: 0.04em; }
        .task-recap-brand-caption { margin: 1mm 0 0; color: #334155; font-size: 8pt; font-weight: 700; }
        .task-recap-brand-description { margin: 0.7mm 0 0; color: #64748b; font-size: 7.5pt; line-height: 1.3; }
        .task-recap-document-title { margin: 4mm 0 2mm; color: #0f172a; font-size: 16pt; font-weight: 700; line-height: 1.2; text-align: center; }
        .task-recap-metadata { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 2mm 3mm; min-width: 0; margin: 0; }
        .task-recap-metadata-item { min-width: 0; }
        .task-recap-metadata dt { margin: 0 0 0.5mm; color: #64748b; font-size: 6.5pt; font-weight: 700; text-transform: uppercase; }
        .task-recap-metadata dd { margin: 0; color: #0f172a; font-size: 7.5pt; font-weight: 600; overflow-wrap: anywhere; }
        .task-recap-table-card { overflow: visible !important; border: 0 !important; border-radius: 0 !important; box-shadow: none !important; padding: 0 !important; margin-top: 0 !important; }
        .task-recap-table-card > div { overflow: visible !important; }
        .task-recap-table { border: 0.7pt solid #475569 !important; border-collapse: collapse !important; width: 100% !important; min-width: 0 !important; table-layout: fixed !important; }
        .task-recap-table colgroup col:nth-child(1) { width: 6% !important; }
        .task-recap-table colgroup col:nth-child(2) { width: 39% !important; }
        .task-recap-table colgroup col:nth-child(3) { width: 16% !important; }
        .task-recap-table colgroup col:nth-child(4) { width: 18% !important; }
        .task-recap-table colgroup col:nth-child(5) { width: 21% !important; }
        .task-recap-table-all-interns colgroup col:nth-child(1) { width: 6% !important; }
        .task-recap-table-all-interns colgroup col:nth-child(2) { width: 17% !important; }
        .task-recap-table-all-interns colgroup col:nth-child(3) { width: 29% !important; }
        .task-recap-table-all-interns colgroup col:nth-child(4) { width: 14% !important; }
        .task-recap-table-all-interns colgroup col:nth-child(5) { width: 19% !important; }
        .task-recap-table-all-interns colgroup col:nth-child(6) { width: 15% !important; }
        .task-recap-table thead { display: table-header-group; }
        .task-recap-table tr { break-inside: avoid; page-break-inside: avoid; }
        .task-recap-table th, .task-recap-table td { border: 0.6pt solid #64748b !important; color: #0f172a !important; padding: 2.4mm 2mm !important; font-size: 9pt !important; line-height: 1.35 !important; vertical-align: top !important; }
        .task-recap-table th { background: #e2e8f0 !important; font-size: 8pt !important; font-weight: 700 !important; text-transform: uppercase; }
        .task-recap-table th:first-child, .task-recap-table td:first-child { text-align: center; }
        .task-recap-table td:nth-child(2) { overflow-wrap: anywhere; }
        .task-recap-table-all-interns td:nth-child(3) { overflow-wrap: anywhere; }
        .task-recap-table td:nth-child(5) { white-space: nowrap; }
        .task-recap-table-all-interns td:nth-child(6) { white-space: nowrap; }
        .task-recap-deadline { white-space: normal !important; }
        .task-recap-status { display: inline-flex !important; max-width: 100%; white-space: nowrap; border: 0 !important; background: transparent !important; padding: 0 !important; color: #0f172a !important; }
        .task-recap-signature { display: flex !important; justify-content: flex-end; margin-top: 8mm; break-inside: avoid; page-break-inside: avoid; }
        .task-recap-signature-box { width: 62mm; text-align: center; }
        .task-recap-signature-space { height: 15mm; }
        .task-recap-signature-name { display: inline-block; border-bottom: 0.8pt solid #334155; padding-bottom: 1mm; }
    }
</style>

<div class="task-recap-report space-y-5">
    <div class="task-recap-filter card rounded-xl border border-slate-200 p-4 shadow-sm">
        <form method="GET" action="{{ route('supervisor.task-recap') }}" class="flex flex-col gap-3 xl:flex-row xl:items-end">
            <div class="min-w-0 flex-1">
                <label for="intern_id" class="mb-1.5 block text-xs font-semibold text-slate-600">Pilih intern</label>
                <select id="intern_id" name="intern_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    <option value="all" @selected($isAllInterns)>Semua Intern</option>
                    @foreach($interns as $intern)
                        <option value="{{ $intern->id }}" @selected((string) $selectedInternId === (string) $intern->id)>{{ $intern->name }}{{ $intern->division ? ' · '.$intern->division : '' }}</option>
                    @endforeach
                    @if($interns->isEmpty())<option value="" disabled>Belum ada data intern</option>@endif
                </select>
            </div>
            <div class="min-w-0 flex-1">
                <label for="status" class="mb-1.5 block text-xs font-semibold text-slate-600">Bagian tugas</label>
                <select id="status" name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @foreach($statusLabels as $value => $label)
                        <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 3H2l8 9.46V19l4 2v-8.54L22 3z"/></svg>
                    Terapkan Filter
                </button>
                <button type="button" onclick="window.print()" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 8V4h10v4M7 17H5a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/><path d="M7 14h10v6H7z"/><path d="M17 11h.01"/></svg>
                    Cetak / PDF
                </button>
            </div>
        </form>
    </div>

    <div class="task-recap-print-only task-recap-document-header">
        <div class="task-recap-brand">
            <div class="task-recap-brand-identity">
                <div class="task-recap-brand-mark" role="img" aria-label="Logo NawaTara">NT</div>
                <div>
                    <p class="task-recap-brand-name">NAWATARA INTERNTRACK</p>
                    <p class="task-recap-brand-caption">Human Resources &amp; Internship Development</p>
                    <p class="task-recap-brand-description">Sistem Informasi dan Monitoring Program Magang</p>
                </div>
            </div>
            <dl class="task-recap-metadata">
                <div class="task-recap-metadata-item"><dt>Nama Intern</dt><dd>{{ $isAllInterns ? 'Semua Intern' : ($selectedIntern?->name ?? 'Belum ada intern') }}</dd></div>
                <div class="task-recap-metadata-item"><dt>Bidang</dt><dd>{{ $isAllInterns ? 'Semua Bidang' : ($selectedIntern?->division ?: '-') }}</dd></div>
                <div class="task-recap-metadata-item"><dt>Bagian / Status Tugas</dt><dd>{{ $statusLabels[$selectedStatus] ?? 'Semua Tugas' }}</dd></div>
                <div class="task-recap-metadata-item"><dt>Tanggal Cetak</dt><dd>{{ now('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB</dd></div>
            </dl>
        </div>
        <h1 class="task-recap-document-title">REKAPITULASI TUGAS INTERN</h1>
    </div>

    <div class="task-recap-summary grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        @foreach([
            ['label' => 'Total Tugas', 'value' => $summary['total'], 'tone' => 'text-slate-900'],
            ['label' => 'Disetujui', 'value' => $summary['approved'], 'tone' => 'text-emerald-700'],
            ['label' => 'Belum Selesai', 'value' => $summary['unfinished'], 'tone' => 'text-slate-700'],
            ['label' => 'Menunggu Review', 'value' => $summary['review'], 'tone' => 'text-amber-700'],
            ['label' => 'Perlu Revisi', 'value' => $summary['revision'], 'tone' => 'text-rose-700'],
        ] as $item)
            <div class="card rounded-xl border border-slate-200 p-3.5">
                <p class="text-xs font-medium text-slate-500">{{ $item['label'] }}</p>
                <p class="mt-1 text-2xl font-bold {{ $item['tone'] }}">{{ $item['value'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="task-recap-table-card card overflow-hidden rounded-xl border border-slate-200 shadow-sm">
        <div class="overflow-x-auto">
            <table class="task-recap-table {{ $isAllInterns ? 'task-recap-table-all-interns' : '' }} w-full min-w-[760px] text-left text-sm">
                <colgroup>
                    @if($isAllInterns)
                        <col style="width: 6%">
                        <col style="width: 15%">
                        <col style="width: 32%">
                        <col style="width: 15%">
                        <col style="width: 17%">
                        <col style="width: 15%">
                    @else
                        <col style="width: 6%">
                        <col style="width: 41%">
                        <col style="width: 17%">
                        <col style="width: 18%">
                        <col style="width: 18%">
                    @endif
                </colgroup>
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-3 py-3 font-semibold">No.</th>
                        @if($isAllInterns)<th class="px-3 py-3 font-semibold">Intern</th>@endif
                        <th class="px-3 py-3 font-semibold">Tugas</th>
                        <th class="px-3 py-3 font-semibold">Kategori</th>
                        <th class="px-3 py-3 font-semibold">Deadline</th>
                        <th class="px-3 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($submissions as $submission)
                        @php
                            $status = $submission->status ?: 'Belum Dikerjakan';
                            $statusTone = match ($status) {
                                'Disetujui', 'Selesai' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                'Menunggu Review' => 'border-amber-200 bg-amber-50 text-amber-700',
                                'Revisi' => 'border-rose-200 bg-rose-50 text-rose-700',
                                'Dalam Proses' => 'border-blue-200 bg-blue-50 text-blue-700',
                                default => 'border-slate-200 bg-slate-50 text-slate-700',
                            };
                        @endphp
                        <tr class="text-slate-700">
                            <td class="px-3 py-2.5 align-middle text-slate-400">{{ $loop->iteration }}</td>
                            @if($isAllInterns)
                                <td class="px-3 py-2.5 align-middle">{{ $submission->intern?->name ?? '-' }}</td>
                            @endif
                            <td class="max-w-[280px] px-3 py-2.5 align-middle font-semibold text-slate-900">{{ $submission->task?->title ?? 'Tugas tidak tersedia' }}</td>
                            <td class="px-3 py-2.5 align-middle">{{ $submission->task?->category ?? '-' }}</td>
                            <td class="task-recap-deadline px-3 py-2.5 align-middle">
                                <div class="space-y-1 text-xs leading-4">
                                    <p><span class="font-medium text-slate-500">Dibuat:</span> <span class="font-medium text-slate-700">{{ $submission->task?->created_at?->format('d M Y') ?? '-' }}</span></p>
                                    <p><span class="font-medium text-slate-500">Deadline:</span> <span class="font-medium text-slate-700">{{ $submission->task?->deadline?->format('d M Y') ?? '-' }}</span></p>
                                </div>
                            </td>
                            <td class="px-3 py-2.5 align-middle"><span class="task-recap-status inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold {{ $statusTone }}">{{ $status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $isAllInterns ? 6 : 5 }}" class="px-3 py-12 text-center text-sm text-slate-500">Belum ada tugas yang sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="task-recap-signature hidden print:flex">
        <div class="task-recap-signature-box text-sm text-slate-700">
            <p>Supervisor,</p>
            <div class="task-recap-signature-space"></div>
            <p class="font-bold text-slate-900"><span class="task-recap-signature-name">Muhammad Husni DZ</span></p>
            <p>Supervisor</p>
        </div>
    </div>
</div>
@endsection
