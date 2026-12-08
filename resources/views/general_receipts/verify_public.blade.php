<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Verifikasi Keabsahan Kwitansi Pembayaran - PT. Atlantik Perkasa Abadi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-900 font-sans text-slate-100 min-h-screen flex items-center justify-center p-4 antialiased">

    <main class="max-w-2xl w-full bg-slate-800 border border-slate-700/80 rounded-3xl p-5 sm:p-8 shadow-2xl space-y-6">
        <header class="text-center space-y-2">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-emerald-500/15 border border-emerald-400/40 text-emerald-300 font-extrabold text-2xl mb-1">
                A
            </div>
            <h1 class="text-xl font-bold text-white tracking-tight">PT. ATLANTIK PERKASA ABADI</h1>
            <p class="text-xs text-slate-300">Sistem Verifikasi Keabsahan Kwitansi Pembayaran Resmi</p>
        </header>

        <section class="bg-emerald-950/90 border border-emerald-500/60 rounded-2xl p-4 text-center space-y-2">
            <div class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-emerald-500 text-slate-950 font-bold mb-1">
                <svg aria-hidden="true" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            </div>
            <h2 class="text-sm font-extrabold text-emerald-300 uppercase tracking-wider">
                KWITANSI PEMBAYARAN TERVERIFIKASI RESMI &amp; SAH
            </h2>
            <p class="text-xs text-emerald-200/90 leading-relaxed">
                Dokumen kwitansi pembayaran ini terdaftar sah pada sistem resmi PT. Atlantik Perkasa Abadi.
            </p>
        </section>

        <section class="bg-slate-900/90 border border-slate-700/70 rounded-2xl p-4 sm:p-5 space-y-3 text-xs">
            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Nomor Kwitansi</span>
                <span class="font-mono font-bold text-emerald-400 sm:text-right">{{ $receipt->receipt_number }}</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Tanggal Kwitansi</span>
                <span class="font-mono text-slate-200 sm:text-right">{{ $receipt->receipt_city }}, {{ format_id_full_date($receipt->receipt_date) }}</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Kategori Pembayaran</span>
                <span class="font-bold text-white sm:text-right">{{ $receipt->category_label }}</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">{{ $receipt->type_label }}</span>
                <div class="sm:text-right">
                    <span class="font-bold text-white block">{{ $receipt->party_name }}</span>
                    @if($receipt->party_phone)
                        <span class="text-slate-400 text-[11px] font-mono block">{{ $receipt->party_phone }}</span>
                    @endif
                </div>
            </div>

            @if($receipt->project || $receipt->unit)
                <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                    <span class="text-slate-400">Proyek &amp; Unit</span>
                    <span class="font-bold text-white sm:text-right">
                        {{ $receipt->project?->name ?? '-' }}{{ $receipt->unit ? ' • Unit ' . $receipt->unit->code : '' }}
                    </span>
                </div>
            @endif

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Untuk Pembayaran</span>
                <span class="text-slate-200 sm:text-right max-w-sm">{{ $receipt->payment_for }}</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Nominal Pembayaran</span>
                <div class="sm:text-right">
                    <span class="font-mono font-extrabold text-emerald-400 text-sm block">Rp {{ number_format((float) $receipt->amount, 0, ',', '.') }}</span>
                    <span class="text-[11px] italic text-slate-400 block">({{ $terbilang }})</span>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Metode Pembayaran</span>
                <div class="sm:text-right text-slate-200">
                    <span class="font-bold block">{{ $receipt->payment_method }}</span>
                    @if($receipt->bank_name || $receipt->reference_no)
                        <span class="text-[11px] text-slate-400 block">{{ $receipt->bank_name }}{{ $receipt->reference_no ? ' (Ref: ' . $receipt->reference_no . ')' : '' }}</span>
                    @endif
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Penerbit / Penandatangan</span>
                <div class="sm:text-right">
                    <span class="font-bold text-white block">{{ strtoupper($receipt->signer_name) }}</span>
                    <span class="text-slate-400 text-[11px] block">{{ $receipt->signer_position }}</span>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-1.5">
                <span class="text-slate-400">Status Otorisasi</span>
                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 w-fit">
                    SAH &amp; TERDAFTAR DI SERVER RESMI
                </span>
            </div>
        </section>

        <footer class="text-center pt-1 text-[11px] text-slate-400 space-y-1">
            <p>&copy; {{ date('Y') }} PT. Atlantik Perkasa Abadi.</p>
            <p class="font-mono text-[10px] text-slate-500">Otentikasi Digital Sistem Server</p>
        </footer>
    </main>

</body>
</html>

