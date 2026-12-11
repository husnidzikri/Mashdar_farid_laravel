@extends('layouts.app')

@section('title', 'Drive Pekerjaan Intern - NawaTara InternTrack')
@section('header', 'Review Pekerjaan')

@section('content')
<div class="space-y-6">
    @if(!$selectedDrive)
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-blue-700">Ruang kerja supervisor</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950">Drive Pekerjaan Intern</h1>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Pilih folder intern untuk melihat seluruh tugas, hasil pekerjaan, dan proses review dalam satu tempat.</p>
                </div>
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl border border-blue-200 bg-blue-50 text-blue-700 shadow-sm"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.75 7.75A2.25 2.25 0 0 1 6 5.5h4l2 2h6A2.25 2.25 0 0 1 20.25 9.75v7.5A2.25 2.25 0 0 1 18 19.5H6a2.25 2.25 0 0 1-2.25-2.25v-9.5Z"></path><path d="M3.9 9.5h16.2"></path></svg></div>
            </div>
        </section>

        <section aria-labelledby="intern-drive-list-heading">
            <div class="mb-3 flex items-center justify-between gap-3">
                <div><h2 id="intern-drive-list-heading" class="text-lg font-bold text-slate-950">Folder per intern</h2><p class="mt-1 text-sm text-slate-600">{{ $internDrives->count() }} intern memiliki tugas yang dikeluarkan.</p></div>
            </div>
            @if($internDrives->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center shadow-sm"><svg class="mx-auto h-10 w-10 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.75 7.75A2.25 2.25 0 0 1 6 5.5h4l2 2h6A2.25 2.25 0 0 1 20.25 9.75v7.5A2.25 2.25 0 0 1 18 19.5H6a2.25 2.25 0 0 1-2.25-2.25v-9.5Z"></path><path d="M3.9 9.5h16.2"></path></svg><p class="mt-3 font-semibold text-slate-800">Belum ada drive intern</p><p class="mt-1 text-sm text-slate-600">Tugas yang diberikan kepada intern akan muncul di sini.</p></div>
            @else
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach($internDrives as $drive)
                        <a href="{{ route('supervisor.reviews', ['intern' => $drive->id]) }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-blue-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                            <div class="flex items-start justify-between gap-4"><span class="flex h-12 w-12 items-center justify-center rounded-xl border border-blue-200 bg-blue-50 text-blue-600 shadow-sm transition duration-200 group-hover:border-blue-300 group-hover:bg-blue-100 group-hover:text-indigo-600"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.75 7.75A2.25 2.25 0 0 1 6 5.5h4l2 2h6A2.25 2.25 0 0 1 20.25 9.75v7.5A2.25 2.25 0 0 1 18 19.5H6a2.25 2.25 0 0 1-2.25-2.25v-9.5Z"></path><path d="M3.9 9.5h16.2"></path></svg></span><svg class="h-5 w-5 text-slate-400 transition duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"></path><path d="M9 7h8v8"></path></svg></div>
                            <h3 class="mt-4 truncate text-lg font-bold text-slate-950">{{ $drive->name }}</h3>
                            <p class="mt-1 text-sm text-slate-600">{{ $drive->division ?: 'Intern' }} · {{ $drive->total }} tugas dikeluarkan</p>
                            @if($drive->total === 0)
                                <p class="mt-4 text-sm font-medium text-slate-500">Belum ada tugas yang dikumpulkan.</p>
                            @else
                                <div class="mt-4 grid grid-cols-2 gap-2 text-xs font-semibold"><span class="rounded-full bg-amber-50 px-2.5 py-1 text-amber-800">{{ $drive->waiting_supervisor }} Menunggu respon</span><span class="rounded-full bg-rose-50 px-2.5 py-1 text-rose-800">{{ $drive->revision }} Menunggu perbaikan</span><span class="rounded-full bg-emerald-50 px-2.5 py-1 text-emerald-800">{{ $drive->approved }} Disetujui</span></div>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    @else
        <div><a href="{{ route('supervisor.reviews') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-blue-700 transition hover:text-blue-900"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"></path><path d="m11 18-6-6 6-6"></path></svg>Kembali ke semua drive</a></div>
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-5 md:flex-row md:items-center md:justify-between">
                <div class="flex items-center gap-4"><span class="flex h-14 w-14 items-center justify-center rounded-2xl border border-blue-200 bg-blue-50 text-blue-600 shadow-sm"><svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.75 7.75A2.25 2.25 0 0 1 6 5.5h4l2 2h6A2.25 2.25 0 0 1 20.25 9.75v7.5A2.25 2.25 0 0 1 18 19.5H6a2.25 2.25 0 0 1-2.25-2.25v-9.5Z"></path><path d="M3.9 9.5h16.2"></path></svg></span><div><p class="text-xs font-bold uppercase tracking-[0.18em] text-blue-700">Drive intern</p><h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950">{{ $selectedDrive->name }}</h1><p class="mt-1 text-sm text-slate-600">{{ $selectedDrive->division ?: 'Intern' }} · arsip seluruh tugas yang diberikan</p></div></div>
                <div class="grid grid-cols-2 gap-2 text-center sm:grid-cols-4 sm:gap-3"><div class="rounded-xl bg-slate-100 px-3 py-2"><p class="text-lg font-bold text-slate-950">{{ $selectedDrive->total }}</p><p class="text-[11px] font-semibold text-slate-600">Total dikumpulkan</p></div><div class="rounded-xl bg-amber-50 px-3 py-2"><p class="text-lg font-bold text-amber-800">{{ $selectedDrive->waiting_supervisor }}</p><p class="text-[11px] font-semibold text-amber-800">Menunggu respon</p></div><div class="rounded-xl bg-rose-50 px-3 py-2"><p class="text-lg font-bold text-rose-800">{{ $selectedDrive->revision }}</p><p class="text-[11px] font-semibold text-rose-800">Perlu perbaikan</p></div><div class="rounded-xl bg-emerald-50 px-3 py-2"><p class="text-lg font-bold text-emerald-800">{{ $selectedDrive->approved }}</p><p class="text-[11px] font-semibold text-emerald-800">Disetujui</p></div></div>
            </div>
        </section>

        <section class="space-y-4" aria-labelledby="intern-task-archive-heading">
            <div><h2 id="intern-task-archive-heading" class="text-lg font-bold text-slate-950">Arsip tugas {{ $selectedDrive->name }}</h2><p class="mt-1 text-sm text-slate-600">Buka hasil pekerjaan atau lakukan review langsung dari kartu tugas.</p></div>
            @forelse($selectedDrive->submissions as $submission)
                @php
                    $statusTone = match ($submission->status) {
                        'Disetujui', 'Selesai' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                        'Revisi' => 'border-rose-200 bg-rose-50 text-rose-800',
                        'Menunggu Review' => 'border-amber-200 bg-amber-50 text-amber-800',
                        default => 'border-sky-200 bg-sky-50 text-sky-800',
                    };
                    $statusLabel = match ($submission->status) {
                        'Disetujui', 'Selesai' => 'Disetujui',
                        'Revisi' => 'Menunggu Perbaikan Intern',
                        'Menunggu Review' => 'Menunggu Respon Supervisor',
                        'Dalam Proses' => 'Menunggu Respon Supervisor',
                        default => 'Menunggu Respon Supervisor',
                    };
                    $statusDescription = match ($submission->status) {
                        'Disetujui', 'Selesai' => 'Pekerjaan sudah disetujui supervisor.',
                        'Revisi' => 'Supervisor meminta perbaikan; menunggu intern mengirimkan hasil terbaru.',
                        'Menunggu Review' => 'Link sudah dikumpulkan dan menunggu ACC atau catatan revisi supervisor.',
                        'Dalam Proses' => 'Hasil pekerjaan sudah dikumpulkan dan menunggu respons supervisor.',
                        default => 'Hasil pekerjaan sudah dikumpulkan dan menunggu respons supervisor.',
                    };
                @endphp
                <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <header class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"><div><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $submission->task?->category ?: 'Tugas Intern' }} · deadline {{ $submission->task?->deadline?->format('d M Y') ?: 'Tidak ditentukan' }}</p><h3 class="mt-1 text-lg font-bold text-slate-950">{{ $submission->task?->title ?: 'Tugas tidak tersedia' }}</h3></div><span class="inline-flex w-fit rounded-full border px-3 py-1 text-xs font-bold {{ $statusTone }}">{{ $submission->status }}</span></header>
                    <div class="border-b border-slate-100 bg-slate-50/70 px-5 py-3"><p class="text-sm font-semibold text-slate-800">{{ $statusLabel }}</p><p class="mt-1 text-xs leading-5 text-slate-600">{{ $statusDescription }}</p></div>
                    <div class="grid gap-5 p-5 lg:grid-cols-[minmax(0,1fr)_minmax(300px,0.8fr)]">
                        <div class="space-y-4">
                            <div><p class="text-xs font-bold uppercase tracking-wide text-slate-500">Hasil pekerjaan</p>@if($submission->link_submission)<a href="{{ $submission->link_submission }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-sm font-bold text-blue-800 transition hover:bg-blue-100"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"></path><path d="M9 7h8v8"></path></svg>Buka hasil pekerjaan</a>@else<p class="mt-1 text-sm text-slate-600">Belum ada link pengerjaan.</p>@endif</div>
                            <div><p class="text-xs font-bold uppercase tracking-wide text-slate-500">Catatan intern</p><p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $submission->notes ?: 'Tidak ada catatan.' }}</p></div>
                            @if($submission->supervisor_feedback)<div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3"><p class="text-xs font-bold uppercase tracking-wide text-blue-800">Catatan revisi sebelumnya</p><p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $submission->supervisor_feedback }}</p></div>@endif
                        </div>
                        @if(!in_array($submission->status, ['Disetujui', 'Selesai'], true))
                            <form action="{{ route('supervisor.reviews.submit', $submission->id) }}" method="POST" class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                @csrf
                                <input type="hidden" name="return_filter" value="all"><input type="hidden" name="return_search" value=""><input type="hidden" name="return_intern" value="{{ $selectedDrive->id }}">
                                <label for="supervisor-feedback-{{ $submission->id }}" class="block text-sm font-bold text-slate-900">Catatan Revisi</label>
                                <textarea id="supervisor-feedback-{{ $submission->id }}" name="supervisor_feedback" rows="4" class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-200" placeholder="Masukkan catatan atau instruksi revisi...">{{ old('supervisor_feedback', $submission->status === 'Revisi' ? $submission->supervisor_feedback : '') }}</textarea>
                                <div class="mt-3 grid grid-cols-1 gap-2 {{ $submission->status === 'Revisi' ? '' : 'sm:grid-cols-2' }}"><button type="submit" name="action" value="revise" class="inline-flex items-center justify-center gap-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-bold text-rose-800 transition hover:bg-rose-100"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12a8 8 0 1 0 2.34-5.66L4 8.5"></path><path d="M4 4v4.5h4.5"></path></svg>Minta Revisi</button>@if($submission->status !== 'Revisi')<button type="submit" name="action" value="approve" class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-bold text-white transition hover:bg-emerald-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"></path></svg>Setujui</button>@endif</div>
                            </form>
                        @else
                            <div class="flex items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-center text-sm font-semibold text-emerald-800"><svg class="mr-2 h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"></path></svg>Pekerjaan ini sudah disetujui.</div>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center shadow-sm"><svg class="mx-auto h-10 w-10 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16v14H4z"></path><path d="M8 9h8M8 13h5"></path></svg><p class="mt-3 font-semibold text-slate-800">Belum ada tugas yang dikumpulkan</p><p class="mt-1 text-sm text-slate-600">Kartu review akan muncul setelah intern mengirimkan hasil pekerjaan atau catatan pengerjaan.</p></div>
            @endforelse
        </section>
    @endif
</div>
@endsection
