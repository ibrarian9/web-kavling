<div class="space-y-6">
    <!-- Header Halaman -->
    <div class="card-clean p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">
                Kwitansi Pembayaran Umum
            </h1>
            <p class="text-slate-500 text-xs mt-1">
                Terbitkan dan arsipkan kwitansi pembayaran resmi ber-QR untuk pembayaran unit properti, gaji/upah, operasional/vendor, maupun keperluan umum lainnya.
            </p>
        </div>

        <x-button variant="emerald" size="sm" wire:click="openCreateModal" icon="plus">
            Buat Kwitansi Baru
        </x-button>
    </div>

    <!-- Kartu Ringkasan KPI -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="kpi-card-emerald bg-white border border-slate-200/80 rounded-3xl p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Diterima (Masuk)</span>
                <div class="p-2.5 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold font-mono text-emerald-700 mt-2">Rp {{ number_format($totalMasuk, 0, ',', '.') }}</p>
            <span class="text-[11px] text-slate-500 mt-1 block">Kwitansi penerimaan dana (unit, pelunasan, umum)</span>
        </div>

        <div class="kpi-card-rose bg-white border border-slate-200/80 rounded-3xl p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Dibayarkan (Keluar)</span>
                <div class="p-2.5 rounded-2xl bg-rose-50 text-rose-600 border border-rose-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold font-mono text-rose-700 mt-2">Rp {{ number_format($totalKeluar, 0, ',', '.') }}</p>
            <span class="text-[11px] text-slate-500 mt-1 block">Kwitansi pembayaran gaji, vendor, &amp; biaya lain</span>
        </div>

        <div class="kpi-card-indigo bg-white border border-slate-200/80 rounded-3xl p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Kwitansi Terbit</span>
                <div class="p-2.5 rounded-2xl bg-slate-100 text-slate-700 border border-slate-200">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold font-mono text-slate-900 mt-2">{{ number_format($totalCount, 0, ',', '.') }} Dokumen</p>
            <span class="text-[11px] text-slate-500 mt-1 block">Dilengkapi nomor resmi KWT &amp; QR verifikasi</span>
        </div>
    </div>

    <!-- Bar Filter & Pencarian -->
    <div class="card-clean p-4 border border-slate-200/80 rounded-3xl flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 w-full md:w-auto flex-wrap flex-1">
            <x-date-period-filter periodModel="datePeriod" startModel="startDate" endModel="endDate" :periodValue="$datePeriod" />

            <x-search-input placeholder="No. kwitansi, nama pihak, keperluan..." containerClass="w-full sm:w-64" />

            <select wire:model.live="categoryFilter" class="select-clean text-xs font-bold">
                <option value="">Semua Kategori</option>
                @foreach($categories as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>

            <select wire:model.live="typeFilter" class="select-clean text-xs font-bold">
                <option value="">Semua Aliran</option>
                <option value="masuk">Diterima Dari (Masuk)</option>
                <option value="keluar">Dibayarkan Kepada (Keluar)</option>
            </select>

            <select wire:model.live="projectFilter" class="select-clean text-xs font-bold">
                <option value="">Semua Proyek</option>
                @foreach($projects as $proj)
                    <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                @endforeach
            </select>
        </div>

        @if($search || $categoryFilter || $typeFilter || $projectFilter || $datePeriod !== 'all' || $startDate || $endDate)
            <x-reset-filter-button wire:click="resetFilters" />
        @endif
    </div>

    <!-- Tabel Riwayat Kwitansi Umum -->
    <x-table :headers="[
        'No',
        'No. Kwitansi & Tanggal',
        'Kategori & Aliran',
        'Pihak Terkait',
        'Untuk Pembayaran',
        ['label' => 'Nominal (Rp)', 'class' => 'p-3.5 text-right'],
        'Metode & Kas',
        ['label' => 'Aksi', 'class' => 'p-3.5 text-center']
    ]" loadingTarget="search, categoryFilter, typeFilter, projectFilter, datePeriod, startDate, endDate, page">
        @forelse($receipts as $index => $rcp)
            <tr wire:key="gen-rcp-{{ $rcp->id }}" class="hover:bg-slate-50/80 transition">
                <td data-label="No" class="p-3.5 font-mono text-slate-500 font-semibold text-xs">
                    {{ $receipts->firstItem() + $index }}
                </td>
                <td data-label="No. Kwitansi" class="p-3.5">
                    <span class="font-mono font-bold text-slate-900 block text-xs">{{ $rcp->receipt_number }}</span>
                    <span class="text-slate-500 text-[11px] block mt-0.5">{{ $rcp->receipt_city }}, {{ format_id_date($rcp->receipt_date) }}</span>
                </td>
                <td data-label="Kategori" class="p-3.5">
                    <div class="space-y-1 flex flex-col items-start">
                        @if($rcp->type === 'masuk')
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200 uppercase">
                                Diterima (Masuk)
                            </span>
                        @else
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-rose-50 text-rose-800 border border-rose-200 uppercase">
                                Dibayarkan (Keluar)
                            </span>
                        @endif
                        <span class="text-[11px] font-semibold text-slate-600">{{ $rcp->category_label }}</span>
                    </div>
                </td>
                <td data-label="Pihak Terkait" class="p-3.5">
                    <span class="font-bold text-slate-800 block text-xs">{{ $rcp->party_name }}</span>
                    @if($rcp->party_phone)
                        <span class="text-slate-500 text-[11px] block font-mono">{{ $rcp->party_phone }}</span>
                    @endif
                    @if($rcp->project || $rcp->unit)
                        <span class="text-teal-700 text-[10px] font-semibold block mt-0.5">
                            {{ $rcp->project?->name ?? '' }}{{ $rcp->unit ? ' • Unit ' . $rcp->unit->code : '' }}
                        </span>
                    @endif
                </td>
                <td data-label="Untuk Pembayaran" class="p-3.5">
                    <p class="text-xs text-slate-800 font-medium max-w-[260px] line-clamp-2" title="{{ $rcp->payment_for }}">{{ $rcp->payment_for }}</p>
                    @if($rcp->reference_no)
                        <span class="text-[10px] font-mono text-slate-500 block mt-0.5">Ref: {{ $rcp->reference_no }}</span>
                    @endif
                </td>
                <td data-label="Nominal (Rp)" class="p-3.5 text-right font-mono font-extrabold text-xs whitespace-nowrap {{ $rcp->type === 'masuk' ? 'text-emerald-700' : 'text-rose-700' }}">
                    {{ $rcp->type === 'masuk' ? '+' : '-' }} Rp {{ number_format((float) $rcp->amount, 0, ',', '.') }}
                </td>
                <td data-label="Metode & Kas" class="p-3.5">
                    <span class="font-semibold text-slate-800 text-xs block">{{ $rcp->payment_method }}</span>
                    @if($rcp->record_cashflow)
                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full mt-1">
                            Tersinkron Arus Kas
                        </span>
                    @else
                        <span class="text-[10px] text-slate-400 block mt-0.5">Dokumen mandiri</span>
                    @endif
                </td>
                <td data-card-action class="p-3.5 text-center whitespace-nowrap">
                    <div class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                        <x-button variant="pdf" size="xs" wire:click="openPdfPreview('{{ $rcp->uuid }}')" title="Pratinjau & Cetak Kwitansi PDF" icon="pdf">
                            <span>Kwitansi PDF</span>
                        </x-button>

                        <x-action-dropdown title="Menu Opsi Kwitansi" size="xs">
                            <div class="py-1">
                                <x-dropdown-item icon="edit" wire:click="editReceipt({{ $rcp->id }})">
                                    Edit Kwitansi
                                </x-dropdown-item>
                            </div>
                            @if(auth()->user()->isSuperAdmin())
                                <div class="py-1">
                                    <x-dropdown-item icon="delete" variant="danger" @click="confirmModalAction({
                                        title: 'Hapus Arsip Kwitansi',
                                        message: 'Yakin ingin menghapus kwitansi {{ $rcp->receipt_number }} atas nama {{ $rcp->party_name }} beserta catatan arus kas terkait (jika ada)?',
                                        confirmText: 'Hapus Kwitansi',
                                        btnClass: 'px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold text-xs shadow-sm transition flex items-center gap-1.5',
                                        onConfirm: () => $wire.deleteReceipt({{ $rcp->id }})
                                    })">
                                        Hapus Kwitansi
                                    </x-dropdown-item>
                                </div>
                            @endif
                        </x-action-dropdown>
                    </div>
                </td>
            </tr>
        @empty
            <x-table-empty
                colspan="8"
                title="Belum Ada Kwitansi Pembayaran Umum"
                message="Klik tombol 'Buat Kwitansi Baru' untuk menerbitkan kwitansi resmi pembayaran unit, gaji, vendor, atau transaksi lainnya."
            />
        @endforelse
    </x-table>

    <div>{{ $receipts->links() }}</div>

    <!-- Modal Split-Screen Kwitansi Pembayaran Umum & Live Preview A4 -->
    @include('livewire.general-receipts.partials.modal-form')

    <!-- Modal Pratinjau PDF -->
    <x-media-viewer-modal
        :show="$showViewerModal"
        :type="$viewerType"
        :url="$viewerUrl"
        :title="$viewerTitle"
        subtitle="Kwitansi Pembayaran resmi PT. Atlantik Perkasa Abadi dilengkapi QR verifikasi"
        maxWidth="max-w-5xl"
    />
</div>

