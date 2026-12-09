<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Keabsahan Surat Refund Unit - PT. Atlantik Perkasa Abadi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-900 font-sans text-slate-100 min-h-screen flex items-center justify-center p-4 antialiased">

    <main class="max-w-2xl w-full bg-slate-800 border border-slate-700/80 rounded-3xl p-5 sm:p-8 shadow-2xl space-y-6">
        <header class="text-center space-y-2">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-purple-500/20 border border-purple-400/40 text-purple-300 font-extrabold text-2xl mb-1">
                A
            </div>
            <h1 class="text-xl font-bold text-white tracking-tight">PT. ATLANTIK PERKASA ABADI</h1>
            <p class="text-xs text-slate-300">Sistem Verifikasi Keabsahan Surat Pembatalan &amp; Refund Unit</p>
        </header>

        <section class="bg-emerald-950/90 border border-emerald-500/60 rounded-2xl p-4 text-center space-y-2">
            <div class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-emerald-500 text-slate-950 font-bold mb-1">
                <svg aria-hidden="true" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            </div>
            <h2 class="text-sm font-extrabold text-emerald-300 uppercase tracking-wider">
                SURAT REFUND UNIT TERVERIFIKASI RESMI &amp; SAH
            </h2>
            <p class="text-xs text-emerald-200/90 leading-relaxed">
                Dokumen pembatalan dan pengembalian dana unit ini terdaftar sah dalam sistem resmi PT. Atlantik Perkasa Abadi.
            </p>
        </section>

        <section class="bg-slate-900/90 border border-slate-700/70 rounded-2xl p-4 sm:p-5 space-y-3 text-xs">
            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Nomor Surat Refund</span>
                <span class="font-mono font-bold text-emerald-400 sm:text-right">{{ $refund->refund_number }}</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Tanggal Surat</span>
                <span class="font-mono text-slate-200 sm:text-right">{{ $refund->letter_city }}, {{ format_id_full_date($refund->refund_date) }}</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Proyek &amp; Unit</span>
                <div class="sm:text-right">
                    <span class="font-bold text-white block">{{ $refund->project?->name ?? '-' }}</span>
                    <span class="text-slate-300 block">Unit {{ $refund->unit?->code ?? '-' }} (Status sebelum: {{ $refund->previous_status_label }})</span>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Konsumen Penerima Refund</span>
                <div class="sm:text-right">
                    <span class="font-bold text-white block">{{ $refund->buyer_name }}</span>
                    @if($refund->buyer_phone)
                        <span class="text-slate-400 text-[11px] block">{{ $refund->buyer_phone }}</span>
                    @endif
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Total Pembayaran Masuk</span>
                <span class="font-mono font-bold text-slate-200 sm:text-right">Rp {{ number_format((float) $refund->total_paid_amount, 0, ',', '.') }}</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Potongan Biaya Administrasi</span>
                <span class="font-mono font-bold text-rose-400 sm:text-right">- Rp {{ number_format((float) $refund->deduction_amount, 0, ',', '.') }}</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Total Dana Refund</span>
                <div class="sm:text-right">
                    <span class="font-mono font-extrabold text-emerald-400 text-sm block">Rp {{ number_format((float) $refund->refund_amount, 0, ',', '.') }}</span>
                    @if((float) $refund->refund_amount > 0)
                        <span class="text-[11px] italic text-slate-400 block">({{ $terbilang }})</span>
                    @endif
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Metode Pengembalian</span>
                <div class="sm:text-right text-slate-200">
                    <span class="font-bold block">{{ $refund->refund_method }}</span>
                    @if($refund->refund_method === 'Transfer Bank' && ($refund->bank_name || $refund->account_number))
                        <span class="text-[11px] text-slate-400 block">{{ $refund->bank_name }} {{ $refund->account_number ? '- ' . $refund->account_number : '' }} {{ $refund->account_holder ? '(a.n. ' . $refund->account_holder . ')' : '' }}</span>
                    @endif
                </div>
            </div>

            @if($refund->estimated_refund_label)
                <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                    <span class="text-slate-400">Estimasi Pengembalian</span>
                    <span class="font-bold text-amber-300 sm:text-right">{{ $refund->estimated_refund_label }}</span>
                </div>
            @endif

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Alasan Refund</span>
                <span class="text-slate-200 sm:text-right max-w-sm">{{ $refund->reason }}</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Penerbit / Penandatangan</span>
                <div class="sm:text-right">
                    <span class="font-bold text-white block">{{ strtoupper($refund->signer_name) }}</span>
                    <span class="text-slate-400 text-[11px] block">{{ $refund->signer_position }}</span>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-1.5">
                <span class="text-slate-400">Status Otorisasi</span>
                <div class="flex flex-wrap items-center gap-1.5 sm:justify-end">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 w-fit">
                        SAH &amp; TERDAFTAR DI SERVER RESMI
                    </span>
                    @if($refund->has_signed_letter)
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[10px] font-bold bg-indigo-500/20 text-indigo-200 border border-indigo-400/40 w-fit">
                            SURAT TTD PIHAK KEDUA TERARSIP
                        </span>
                    @endif
                </div>
            </div>
        </section>

        <footer class="text-center pt-1 text-[11px] text-slate-400 space-y-1">
            <p>&copy; {{ date('Y') }} PT. Atlantik Perkasa Abadi.</p>
            <p class="font-mono text-[10px] text-slate-500">Otentikasi Digital Sistem Server</p>
        </footer>
    </main>

</body>
</html>

