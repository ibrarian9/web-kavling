<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Keabsahan Surat Penawaran - PT. Atlantik Perkasa Abadi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-900 font-sans text-slate-100 min-h-screen flex items-center justify-center p-4 antialiased">

    <main class="max-w-2xl w-full bg-slate-800 border border-slate-700/80 rounded-3xl p-5 sm:p-8 shadow-2xl space-y-6">
        <header class="text-center space-y-2">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-purple-500/20 border border-purple-400/40 text-purple-300 font-extrabold text-2xl mb-1">
                A
            </div>
            <h1 class="text-xl font-bold text-white tracking-tight">PT. ATLANTIK PERKASA ABADI</h1>
            <p class="text-xs text-slate-300">Sistem Verifikasi Keabsahan Surat Pengajuan Penawaran Resmi</p>
        </header>

        <section class="bg-emerald-950/90 border border-emerald-500/60 rounded-2xl p-4 text-center space-y-2">
            <div class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-emerald-500 text-slate-950 font-bold mb-1">
                <svg aria-hidden="true" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            </div>
            <h2 class="text-sm font-extrabold text-emerald-300 uppercase tracking-wider">
                SURAT PENAWARAN TERVERIFIKASI RESMI &amp; SAH
            </h2>
            <p class="text-xs text-emerald-200/90 leading-relaxed">
                Dokumen surat penawaran ini terdaftar sah dalam sistem resmi PT. Atlantik Perkasa Abadi dan diterbitkan langsung oleh manajemen berwenang.
            </p>
        </section>

        <section class="bg-slate-900/90 border border-slate-700/70 rounded-2xl p-4 sm:p-5 space-y-3 text-xs">
            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Nomor Surat</span>
                <span class="font-mono font-bold text-emerald-400 sm:text-right">{{ $offer->letter_number }}</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Kategori &amp; Perihal</span>
                <div class="sm:text-right">
                    <span class="inline-block px-2 py-0.5 rounded bg-purple-500/20 text-purple-300 border border-purple-400/40 text-[10px] font-bold mb-1">{{ $offer->category_label }}</span>
                    <span class="font-semibold text-white block">{{ $offer->subject }}</span>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Tanggal Surat</span>
                <span class="font-mono text-slate-200 sm:text-right">{{ $offer->letter_city }}, {{ format_id_full_date($offer->letter_date) }}</span>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Ditujukan Kepada</span>
                <div class="sm:text-right">
                    <span class="font-bold text-white block">{{ $offer->recipient_name }}</span>
                    @if($offer->recipient_title)
                        <span class="text-slate-400 text-[11px] block">{{ $offer->recipient_title }}</span>
                    @endif
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                <span class="text-slate-400">Penandatangan / Penerbit</span>
                <div class="sm:text-right">
                    <span class="font-bold text-white block">{{ strtoupper($offer->signer_name) }}</span>
                    <span class="text-slate-400 text-[11px] block">{{ $offer->signer_position }}</span>
                </div>
            </div>

            @if($offer->show_total_row)
                <div class="flex flex-col sm:flex-row sm:justify-between gap-1 border-b border-slate-800 pb-2.5">
                    <span class="text-slate-400">Total Nilai Penawaran</span>
                    <div class="sm:text-right">
                        <span class="font-mono font-extrabold text-emerald-400 text-sm block">Rp {{ number_format($totalAmount, 0, ',', '.') }}</span>
                        <span class="text-[11px] italic text-slate-400 block">({{ $terbilang }})</span>
                    </div>
                </div>
            @endif

            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-1.5">
                <span class="text-slate-400">Status Otorisasi</span>
                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 w-fit">
                    SAH &amp; TERDAFTAR DI SERVER RESMI
                </span>
            </div>
        </section>

        <!-- Rincian Penawaran -->
        <section class="bg-slate-900/90 border border-slate-700/70 rounded-2xl p-4 sm:p-5 space-y-3">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-200">
                Rincian Item Penawaran Terdaftar
            </h3>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-700 text-slate-400 text-[10px] uppercase tracking-wider">
                            <th class="py-2 pr-2">No</th>
                            <th class="py-2 px-2">Uraian Penawaran</th>
                            <th class="py-2 px-2 text-right">Harga Penawaran</th>
                            <th class="py-2 pl-2 text-center">Unit / Satuan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @foreach($offer->items as $idx => $item)
                            <tr>
                                <td class="py-2 pr-2 font-mono text-slate-400">{{ $idx + 1 }}</td>
                                <td class="py-2 px-2">
                                    <span class="font-semibold text-slate-100 block">{{ $item->description }}</span>
                                    @if($item->specification)
                                        <span class="text-[11px] text-slate-400 block">{{ $item->specification }}</span>
                                    @endif
                                </td>
                                <td class="py-2 px-2 font-mono font-bold text-right text-emerald-300 whitespace-nowrap">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                                <td class="py-2 pl-2 text-center text-slate-300 whitespace-nowrap">{{ $item->unit_label ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    @if($offer->show_total_row)
                        <tfoot>
                            <tr class="border-t-2 border-slate-700 font-bold">
                                <td colspan="2" class="py-2.5 text-center text-slate-200 uppercase">Total Penawaran</td>
                                <td class="py-2.5 px-2 font-mono text-right text-emerald-400 whitespace-nowrap">Rp {{ number_format($totalAmount, 0, ',', '.') }}</td>
                                <td class="py-2.5 pl-2 text-center text-slate-400">{{ $offer->items->count() }} Item</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </section>

        <footer class="text-center pt-1 text-[11px] text-slate-400 space-y-1">
            <p>&copy; {{ date('Y') }} PT. Atlantik Perkasa Abadi.</p>
            <p class="font-mono text-[10px] text-slate-500">Pekanbaru, Riau, Indonesia | Otentikasi Digital Sistem Server</p>
        </footer>
    </main>

</body>
</html>

