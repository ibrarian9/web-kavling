<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Keabsahan {{ $doc_title }} - PT. Atlantik Perkasa Abadi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-900 font-sans text-slate-100 min-h-screen flex items-center justify-center p-4 antialiased">

    <main class="max-w-xl w-full bg-slate-800 border border-slate-700/80 rounded-3xl p-5 sm:p-8 shadow-2xl space-y-6">
        <!-- Header Brand -->
        <header class="text-center space-y-2">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 font-extrabold text-2xl mb-1">
                A
            </div>
            <h1 class="text-xl font-bold text-white tracking-tight">PT. ATLANTIK PERKASA ABADI</h1>
            <p class="text-xs text-slate-300">Sistem Verifikasi Keabsahan Bukti Resi Pembayaran Resmi</p>
        </header>

        <!-- Verification Status Badge -->
        <section class="bg-emerald-950/90 border border-emerald-500/60 rounded-2xl p-4 text-center space-y-2">
            <div class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-emerald-500 text-slate-950 font-bold mb-1">
                <svg aria-hidden="true" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            </div>
            <h2 class="text-sm font-extrabold text-emerald-300 uppercase tracking-wider">
                {{ $doc_title }} TERVERIFIKASI SAH &amp; ASLI
            </h2>
            <p class="text-xs text-emerald-200/90 leading-relaxed">
                Transaksi pembayaran ini terdaftar secara resmi dan valid pada sistem pencatatan keuangan PT. Atlantik Perkasa Abadi.
            </p>
        </section>

        <!-- Details Card -->
        <section class="bg-slate-900/90 border border-slate-700/70 rounded-2xl p-4 sm:p-5 space-y-3 text-xs">
            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Nomor Resi</span>
                <span class="font-mono font-bold text-emerald-400 sm:text-right">{{ $receipt_number }}</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Tanggal Transaksi</span>
                <span class="font-mono text-slate-200 sm:text-right">{{ format_id_full_date($transaction_date) }}</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">{{ $party_label }}</span>
                <div class="sm:text-right">
                    <span class="font-bold text-white block">{{ $party_name }}</span>
                    @if(!empty($party_sub))
                        <span class="text-slate-400 text-[11px] block">{{ $party_sub }}</span>
                    @endif
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">{{ $context_label }}</span>
                <div class="sm:text-right">
                    <span class="font-semibold text-slate-200 block">{{ $context_title }}</span>
                    @if(!empty($context_sub))
                        <span class="text-slate-400 text-[11px] block">{{ $context_sub }}</span>
                    @endif
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Nominal Pembayaran</span>
                <div class="sm:text-right">
                    <span class="font-mono font-extrabold text-emerald-400 text-sm block">Rp {{ number_format($amount, 0, ',', '.') }}</span>
                    <span class="text-[11px] italic text-slate-400 block">({{ $terbilang }})</span>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Metode &amp; Pencatat</span>
                <span class="text-slate-200 sm:text-right">{{ $payment_method }} ({{ $creator_name }})</span>
            </div>

            @if(!empty($summary_line))
                <div class="border-b border-slate-800 pb-2.5 text-[11px] text-slate-300 leading-relaxed">
                    {{ $summary_line }}
                </div>
            @endif

            @if(!empty($notes))
                <div class="border-b border-slate-800 pb-2.5 text-[11px] text-slate-300">
                    <span class="text-slate-400">Catatan:</span> {{ $notes }}
                </div>
            @endif

            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-1.5">
                <span class="text-slate-400">Status</span>
                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 w-fit">
                    {{ $status_badge }}
                </span>
            </div>
        </section>

        <!-- Footer -->
        <footer class="text-center pt-1 text-[11px] text-slate-400 space-y-1">
            <p>&copy; {{ date('Y') }} PT. Atlantik Perkasa Abadi.</p>
            <p class="font-mono text-[10px] text-slate-500">Pekanbaru, Riau, Indonesia | Otentikasi Digital Sistem Server</p>
        </footer>
    </main>

</body>
</html>

