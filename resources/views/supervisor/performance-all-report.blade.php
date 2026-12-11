<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Performa Semua Intern - NawaTara InternTrack</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page {
            size: A4;
            margin: 16mm 14mm 18mm;
            @bottom-right {
                content: "Halaman " counter(page) " dari " counter(pages);
                color: #64748b;
                font-size: 8pt;
            }
        }

        .report-row,
        .summary-block,
        .notes-block {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        thead {
            display: table-header-group;
        }

        tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        @media print {
            html,
            body {
                background: #fff !important;
                color: #0f172a !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            body {
                padding: 0 !important;
                font-size: 10pt;
            }

            .no-print {
                display: none !important;
            }

            .report-shell {
                max-width: none !important;
                margin: 0 !important;
            }

            .report-card {
                border-color: #cbd5e1 !important;
                box-shadow: none !important;
            }

            .stat-card {
                background: #f8fafc !important;
            }

            .report-footer {
                color: #64748b !important;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-100 px-4 py-8 font-sans text-slate-900 antialiased sm:px-6">
    @php
        $printedAt = now()->timezone('Asia/Jakarta');
        $totalInterns = $interns->count();
        $totalTasks = 0;
        $totalApproved = 0;
        $totalInProgress = 0;
        $totalRevisions = 0;
        $completionRates = [];
        $approvalRates = [];

        foreach ($interns as $intern) {
            $submissions = $intern->submissions;
            $total = $submissions->count();
            $approved = $submissions->whereIn('status', ['Disetujui', 'Selesai'])->count();
            $inProgress = $submissions->whereIn('status', ['Belum Dikerjakan', 'Dalam Proses', 'Menunggu Review'])->count();
            $revisions = $submissions->where('status', 'Revisi')->count();
            $reviewed = $approved + $revisions;

            $totalTasks += $total;
            $totalApproved += $approved;
            $totalInProgress += $inProgress;
            $totalRevisions += $revisions;
            $completionRates[] = $total > 0 ? ($approved / $total) * 100 : 0;
            $approvalRates[] = $reviewed > 0 ? ($approved / $reviewed) * 100 : 0;
        }

        $averageCompletion = $totalInterns > 0 ? array_sum($completionRates) / $totalInterns : 0;
        $reviewedTasks = $totalApproved + $totalRevisions;
        $overallApproval = $reviewedTasks > 0 ? ($totalApproved / $reviewedTasks) * 100 : 0;
    @endphp

    <main class="report-shell mx-auto max-w-5xl">
        <div class="no-print mb-5 flex items-center justify-between gap-3">
            <a href="{{ route('supervisor.performance') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-600">
                <span aria-hidden="true">&larr;</span> Kembali
            </a>
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-600">
                <i class="fas fa-print" aria-hidden="true"></i>
                Cetak / Simpan PDF
            </button>
        </div>

        <article class="report-card rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
            <header class="border-b-2 border-slate-800 pb-5">
                <div class="flex items-start justify-between gap-5">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-blue-800">NawaTara InternTrack</p>
                        <p class="mt-1 text-sm text-slate-500">Human Resources &amp; Internship Development</p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dokumen internal</p>
                        <p class="mt-1 text-xs font-medium text-slate-700">Dicetak {{ $printedAt->translatedFormat('d F Y, H:i') }} WIB</p>
                    </div>
                </div>
                <div class="mt-7">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-500">Laporan performa</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Rekap Performa Semua Intern</h1>
                    <p class="mt-2 text-sm text-slate-600">Ringkasan penyelesaian tugas dan hasil evaluasi seluruh intern.</p>
                </div>
            </header>

            <section class="summary-block mt-6" aria-labelledby="summary-heading">
                <div class="mb-3 flex items-end justify-between gap-3">
                    <div>
                        <h2 id="summary-heading" class="text-base font-bold text-slate-900">Ringkasan Statistik</h2>
                        <p class="mt-1 text-xs text-slate-500">Dihitung dari data performa yang tersedia saat laporan dibuat.</p>
                    </div>
                    <span class="text-xs font-medium text-slate-500">{{ $printedAt->translatedFormat('F Y') }}</span>
                </div>
                <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
                    <div class="stat-card rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-2xl font-bold tracking-tight text-slate-900">{{ $totalInterns }}</p>
                        <p class="mt-1 text-xs font-medium text-slate-600">Total Intern</p>
                    </div>
                    <div class="stat-card rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-2xl font-bold tracking-tight text-blue-800">{{ $totalTasks }}</p>
                        <p class="mt-1 text-xs font-medium text-slate-600">Total Tugas</p>
                    </div>
                    <div class="stat-card rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-2xl font-bold tracking-tight text-emerald-700">{{ number_format($averageCompletion, 1) }}%</p>
                        <p class="mt-1 text-xs font-medium text-slate-600">Rata-rata Selesai</p>
                    </div>
                    <div class="stat-card rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-2xl font-bold tracking-tight text-emerald-700">{{ $totalApproved }}</p>
                        <p class="mt-1 text-xs font-medium text-slate-600">Disetujui</p>
                    </div>
                    <div class="stat-card rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-2xl font-bold tracking-tight text-slate-900">{{ number_format($overallApproval, 1) }}%</p>
                        <p class="mt-1 text-xs font-medium text-slate-600">Rasio Persetujuan</p>
                    </div>
                </div>
            </section>

            <section class="mt-8" aria-labelledby="intern-table-heading">
                <div class="mb-3">
                    <h2 id="intern-table-heading" class="text-base font-bold text-slate-900">Tabel Ringkasan Seluruh Intern</h2>
                    <p class="mt-1 text-xs text-slate-500">Persentase selesai dihitung dari tugas disetujui dibandingkan seluruh tugas.</p>
                </div>
                <div class="overflow-hidden rounded-xl border border-slate-200">
                    <table class="w-full border-collapse text-sm">
                        <thead class="bg-slate-800 text-left text-xs font-semibold uppercase tracking-wider text-white">
                            <tr>
                                <th class="px-4 py-3 text-center">No.</th>
                                <th class="px-4 py-3">Nama Intern</th>
                                <th class="px-4 py-3">Bidang</th>
                                <th class="px-4 py-3 text-center">Tugas</th>
                                <th class="px-4 py-3 text-center">Selesai</th>
                                <th class="px-4 py-3 text-center">Persetujuan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse($interns as $index => $intern)
                                @php
                                    $submissions = $intern->submissions;
                                    $total = $submissions->count();
                                    $approved = $submissions->whereIn('status', ['Disetujui', 'Selesai'])->count();
                                    $revisions = $submissions->where('status', 'Revisi')->count();
                                    $reviewed = $approved + $revisions;
                                    $progress = $total > 0 ? ($approved / $total) * 100 : 0;
                                    $approval = $reviewed > 0 ? ($approved / $reviewed) * 100 : 0;
                                @endphp
                                <tr class="report-row {{ $index % 2 === 0 ? 'bg-white' : 'bg-slate-50' }}">
                                    <td class="px-4 py-3 text-center tabular-nums text-slate-500">{{ $index + 1 }}</td>
                                    <td class="px-4 py-3 font-semibold text-slate-900">{{ $intern->name }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $intern->division ?: '-' }}</td>
                                    <td class="px-4 py-3 text-center tabular-nums text-slate-700">{{ $total }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-flex min-w-[4.5rem] items-center justify-center rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold tabular-nums text-blue-800">{{ number_format($progress, 0) }}%</span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="inline-flex min-w-[4.5rem] items-center justify-center rounded-full {{ $approval >= 75 ? 'bg-emerald-50 text-emerald-700' : ($approval >= 50 ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700') }} px-2.5 py-1 text-xs font-semibold tabular-nums">{{ number_format($approval, 0) }}%</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada data intern untuk dirangkum.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="notes-block mt-8 rounded-xl border border-blue-100 bg-blue-50/60 p-5" aria-labelledby="notes-heading">
                <h2 id="notes-heading" class="text-sm font-bold text-slate-900">Catatan Evaluasi</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">Laporan ini merupakan rekapitulasi otomatis berdasarkan status tugas yang tersimpan di NawaTara InternTrack. Gunakan persentase selesai dan rasio persetujuan sebagai bahan evaluasi bersama, dengan mempertimbangkan konteks tugas dan periode penilaian.</p>
                <div class="mt-4 grid grid-cols-1 gap-2 text-xs text-slate-600 sm:grid-cols-3">
                    <span><strong class="text-slate-800">Dalam proses:</strong> {{ $totalInProgress }} tugas</span>
                    <span><strong class="text-slate-800">Perlu revisi:</strong> {{ $totalRevisions }} tugas</span>
                    <span><strong class="text-slate-800">Tugas ditinjau:</strong> {{ $reviewedTasks }} tugas</span>
                </div>
            </section>

            <footer class="report-footer mt-8 border-t border-slate-200 pt-4 text-center text-xs text-slate-500">
                Dokumen ini dibuat secara otomatis melalui NawaTara InternTrack pada {{ $printedAt->translatedFormat('d F Y, H:i') }} WIB.
            </footer>
        </article>
    </main>
</body>
</html>
