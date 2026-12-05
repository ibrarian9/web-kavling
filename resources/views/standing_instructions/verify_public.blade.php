<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Keabsahan Surat Pemindahbukuan - PT. Atlantik Perkasa Abadi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-900 font-sans text-slate-100 min-h-screen flex items-center justify-center p-4 antialiased">

    <main class="max-w-2xl w-full bg-slate-800 border border-slate-700/80 rounded-3xl p-5 sm:p-8 shadow-2xl space-y-6">
        <!-- Header Brand -->
        <header class="text-center space-y-2">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-purple-500/20 border border-purple-400/40 text-purple-300 font-extrabold text-2xl mb-1">
                A
            </div>
            <h1 class="text-xl font-bold text-white tracking-tight">PT. ATLANTIK PERKASA ABADI</h1>
            <p class="text-xs text-slate-300">Sistem Verifikasi Keabsahan Surat Pemindahbukuan (Standing Instruction)</p>
        </header>

        <!-- Verification Status Badge -->
        <section class="bg-emerald-950/90 border border-emerald-500/60 rounded-2xl p-4 text-center space-y-2">
            <div class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-emerald-500 text-slate-950 font-bold mb-1">
                <svg aria-hidden="true" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            </div>
            <h2 class="text-sm font-extrabold text-emerald-300 uppercase tracking-wider">
                SURAT PEMINDAHBUKUAN TERVERIFIKASI RESMI &amp; SAH
            </h2>
            <p class="text-xs text-emerald-200/90 leading-relaxed">
                Dokumen Standing Instruction ini terdaftar sah dalam sistem resmi PT. Atlantik Perkasa Abadi dan diterbitkan langsung oleh pihak berwenang.
            </p>
        </section>

        <!-- Document Details -->
        <section class="bg-slate-900/90 border border-slate-700/70 rounded-2xl p-4 sm:p-5 space-y-3 text-xs">
            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Nomor Surat</span>
                <span class="font-mono font-bold text-emerald-400 sm:text-right">{{ $instruction->letter_number }}</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Kota &amp; Tanggal Surat</span>
                <span class="font-mono text-slate-200 sm:text-right">{{ $instruction->letter_city }}, {{ format_id_full_date($instruction->letter_date) }}</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Pembuat / Penandatangan Surat</span>
                <div class="sm:text-right">
                    <span class="font-bold text-white block">{{ strtoupper($instruction->signer_name) }}</span>
                    <span class="text-slate-400 text-[11px] block">{{ $instruction->signer_position }}</span>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Bank Penerima Kuasa</span>
                <span class="font-semibold text-slate-200 sm:text-right max-w-sm">{{ $instruction->source_bank_name }}</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Giro Sumber</span>
                <span class="font-mono text-slate-200 sm:text-right">{{ $instruction->source_account_number }} (a.n. {{ $instruction->source_account_name }})</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Rekening Tujuan</span>
                <span class="font-mono text-slate-200 sm:text-right">{{ $instruction->dest_bank_name }} - {{ $instruction->dest_account_number }} (a.n. {{ $instruction->dest_account_name }})</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Nominal Instruksi Paragraf</span>
                <div class="sm:text-right">
                    <span class="font-mono font-bold text-slate-100 block">Rp {{ number_format($effectiveParagraphAmount, 0, ',', '.') }}</span>
                    <span class="text-[11px] italic text-slate-400 block">({{ $paragraphTerbilang }})</span>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Total Dana Transfer ({{ $instruction->items->count() }} Konsumen)</span>
                <span class="font-mono font-extrabold text-emerald-400 text-sm sm:text-right">Rp {{ number_format($totalAmount, 0, ',', '.') }},-</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-1.5">
                <span class="text-slate-400">Status Otorisasi</span>
                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 w-fit">
                    SAH &amp; TERDAFTAR DI SERVER RESMI
                </span>
            </div>
        </section>

        <!-- Consumer Table Verification Cross-check -->
        <section class="bg-slate-900/90 border border-slate-700/70 rounded-2xl p-4 sm:p-5 space-y-3">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-200">
                Daftar Nama Konsumen Akad Terdaftar
            </h3>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-700 text-slate-400 text-[10px] uppercase tracking-wider">
                            <th class="py-2 pr-2">No</th>
                            <th class="py-2 px-2">Nama Konsumen</th>
                            <th class="py-2 px-2 text-center">Blok-No</th>
                            <th class="py-2 px-2 text-center">SHM/IMB</th>
                            <th class="py-2 pl-2 text-right">Dana Transfer</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @foreach($instruction->items as $idx => $item)
                            <tr>
                                <td class="py-2 pr-2 font-mono text-slate-400">{{ $idx + 1 }}</td>
                                <td class="py-2 px-2 font-semibold text-slate-100 uppercase">{{ $item->consumer_name }}</td>
                                <td class="py-2 px-2 font-mono text-center text-slate-300">{{ $item->block_number }}</td>
                                <td class="py-2 px-2 font-mono text-center text-slate-400">{{ $item->shm_imb_number ?: '-' }}</td>
                                <td class="py-2 pl-2 font-mono font-bold text-right text-emerald-300 whitespace-nowrap">Rp {{ number_format($item->transfer_amount, 0, ',', '.') }},-</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-slate-700 font-bold">
                            <td colspan="4" class="py-2.5 text-center text-slate-200 uppercase">Jumlah</td>
                            <td class="py-2.5 pl-2 font-mono text-right text-emerald-400 whitespace-nowrap">Rp {{ number_format($totalAmount, 0, ',', '.') }},-</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <!-- Footer Notice -->
        <footer class="text-center pt-1 text-[11px] text-slate-400 space-y-1">
            <p>&copy; {{ date('Y') }} PT. Atlantik Perkasa Abadi.</p>
            <p class="font-mono text-[10px] text-slate-500">Pekanbaru, Riau, Indonesia | Otentikasi Digital Sistem Server</p>
        </footer>
    </main>

</body>
</html>

