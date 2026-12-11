@once
<div id="leave-proof-modal" class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-950/75 p-3 opacity-0 backdrop-blur-sm transition-opacity duration-200 ease-out sm:p-6" role="dialog" aria-modal="true" aria-labelledby="leave-proof-modal-title">
    <div class="flex max-h-[min(88vh,800px)] w-full max-w-3xl translate-y-1 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white opacity-0 shadow-2xl shadow-slate-950/30 transition duration-200 ease-out" data-leave-proof-panel>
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
            <div class="flex min-h-[220px] items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-100 p-3 sm:min-h-[390px] sm:p-5">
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
                    <p class="mt-0.5 text-xs uppercase tracking-wide text-slate-500"><span data-leave-proof-file-type>Dokumen</span><span class="mx-1 text-slate-300">&middot;</span><span data-leave-proof-file-size>Ukuran tidak tersedia</span></p>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(() => {
    const modal = document.getElementById('leave-proof-modal');
    if (!modal || modal.dataset.initialized === 'true') return;
    modal.dataset.initialized = 'true';
    const image = modal.querySelector('[data-leave-proof-image]');
    const pdf = modal.querySelector('[data-leave-proof-pdf]');
    const unavailable = modal.querySelector('[data-leave-proof-unavailable]');
    const panel = modal.querySelector('[data-leave-proof-panel]');
    const name = modal.querySelector('[data-leave-proof-file-name]');
    const type = modal.querySelector('[data-leave-proof-file-type]');
    const size = modal.querySelector('[data-leave-proof-file-size]');
    const icon = modal.querySelector('[data-leave-proof-file-icon] i');
    let trigger = null;
    let closeTimer = null;

    const close = () => {
        window.clearTimeout(closeTimer);
        modal.classList.add('opacity-0');
        panel.classList.add('translate-y-1', 'opacity-0');
        image.removeAttribute('src');
        pdf.removeAttribute('src');
        document.body.classList.remove('overflow-hidden');
        closeTimer = window.setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            trigger?.focus();
            trigger = null;
        }, 200);
    };

    const open = (button) => {
        const extension = (button.dataset.fileType || '').toLowerCase();
        const isImage = ['jpg', 'jpeg', 'png', 'webp'].includes(extension);
        const isPdf = extension === 'pdf';
        trigger = button;
        window.clearTimeout(closeTimer);
        image.classList.add('hidden');
        pdf.classList.add('hidden');
        unavailable.classList.add('hidden');
        unavailable.classList.remove('flex');
        image.removeAttribute('src');
        pdf.removeAttribute('src');
        name.textContent = button.dataset.fileName || 'Bukti pengajuan';
        type.textContent = isImage ? extension.toUpperCase() : (isPdf ? 'PDF' : 'Dokumen');
        const bytes = Number(button.dataset.fileSize || 0);
        size.textContent = bytes > 0 ? `${(bytes / 1024 / 1024).toFixed(2)} MB` : 'Ukuran tidak tersedia';
        icon.className = isPdf ? 'fas fa-file-pdf text-rose-600' : 'fas fa-file-image text-blue-700';
        if (isImage) {
            image.src = button.href;
            image.classList.remove('hidden');
        } else if (isPdf) {
            pdf.src = button.href;
            pdf.classList.remove('hidden');
        } else {
            unavailable.classList.remove('hidden');
            unavailable.classList.add('flex');
        }
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
        window.requestAnimationFrame(() => {
            modal.classList.remove('opacity-0');
            panel.classList.remove('translate-y-1', 'opacity-0');
            modal.querySelector('[data-leave-proof-close]').focus();
        });
    };

    document.querySelectorAll('[data-leave-proof-preview]').forEach((button) => button.addEventListener('click', (event) => {
        event.preventDefault();
        open(button);
    }));
    modal.querySelectorAll('[data-leave-proof-close]').forEach((button) => button.addEventListener('click', close));
    modal.addEventListener('click', (event) => { if (event.target === modal) close(); });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) close();
    });
})();
</script>
@endpush
@endonce
