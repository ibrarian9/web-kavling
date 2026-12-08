<div class="space-y-6">
    <!-- Header Halaman -->
    <div class="card-clean p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight flex flex-wrap items-center gap-2">
                <span>Refund Unit</span>
                <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[11px] font-extrabold border border-rose-200">Pembatalan &amp; Surat Refund</span>
            </h1>
            <p class="text-slate-500 text-xs mt-1">Proses pembatalan unit terbooking/terjual, kembalikan status unit menjadi Tersedia, catat pengeluaran kas refund, dan terbitkan Surat Refund PDF resmi ber-QR.</p>
        </div>

        <x-button variant="emerald" size="sm" wire:click="openCreateModal" icon="plus">
            Proses Refund Unit
        </x-button>
    </div>

    <!-- Kartu Ringkasan KPI -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="kpi-card-rose bg-white border border-slate-200/80 rounded-3xl p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Dana Direfund</span>
                <div class="p-2.5 rounded-2xl bg-rose-50 text-rose-600 border border-rose-100 shadow-2xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold font-mono text-rose-700 mt-2">Rp {{ number_format($totalRefundAmount, 0, ',', '.') }}</p>
            <span class="text-[11px] text-slate-500 mt-1 block">Akumulasi pengembalian dana bersih konsumen</span>
        </div>

        <div class="kpi-card-indigo bg-white border border-slate-200/80 rounded-3xl p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Unit Direfund</span>
                <div class="p-2.5 rounded-2xl bg-indigo-50 text-indigo-600 border border-indigo-100 shadow-2xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold font-mono text-indigo-700 mt-2">{{ number_format($totalRefundsCount, 0, ',', '.') }} Unit</p>
            <span class="text-[11px] text-slate-500 mt-1 block">Surat refund diterbitkan &amp; unit kembali tersedia</span>
        </div>

        <div class="kpi-card-amber bg-white border border-slate-200/80 rounded-3xl p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Potongan Admin</span>
                <div class="p-2.5 rounded-2xl bg-amber-50 text-amber-600 border border-amber-100 shadow-2xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold font-mono text-amber-700 mt-2">Rp {{ number_format($totalDeductionAmount, 0, ',', '.') }}</p>
            <span class="text-[11px] text-slate-500 mt-1 block">Biaya administrasi / pembatalan dari refund</span>
        </div>
    </div>

    <!-- Bar Filter & Pencarian -->
    <div class="card-clean p-4 border border-slate-200/80 rounded-3xl flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 w-full md:w-auto flex-wrap flex-1">
            <x-date-period-filter periodModel="datePeriod" startModel="startDate" endModel="endDate" :periodValue="$datePeriod" />

            <x-search-input placeholder="No. surat, unit, konsumen, alasan..." containerClass="w-full sm:w-64" />

            <select wire:model.live="projectFilter" class="select-clean text-xs font-bold">
                <option value="">Semua Proyek</option>
                @foreach($projects as $proj)
                    <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                @endforeach
            </select>
        </div>

        @if($search || $projectFilter || $datePeriod !== 'all' || $startDate || $endDate)
            <x-reset-filter-button wire:click="resetFilters" />
        @endif
    </div>

    <!-- Tabel Riwayat Refund Unit -->
    <x-table :headers="[
        'No',
        'No. Surat & Tanggal',
        'Unit & Proyek',
        'Konsumen Penerima',
        ['label' => 'Dana Masuk / Potongan', 'class' => 'p-3.5 text-right'],
        ['label' => 'Total Refund (Rp)', 'class' => 'p-3.5 text-right'],
        'Metode & Kas',
        ['label' => 'Aksi', 'class' => 'p-3.5 text-center']
    ]" loadingTarget="search, projectFilter, datePeriod, startDate, endDate, page">
        @forelse($refunds as $index => $refund)
            <tr class="hover:bg-slate-50/80 transition">
                <td data-label="No" class="p-3.5 font-mono text-slate-500 font-semibold text-xs">
                    {{ $refunds->firstItem() + $index }}
                </td>
                <td data-label="No. Surat & Tanggal" class="p-3.5">
                    <span class="font-mono font-bold text-slate-900 block text-xs">{{ $refund->refund_number }}</span>
                    <span class="text-slate-500 text-[11px] block mt-0.5">{{ $refund->letter_city }}, {{ format_id_date($refund->refund_date) }}</span>
                    @if($refund->estimated_refund_label)
                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-800 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-md mt-1">
                            Estimasi: {{ $refund->estimated_refund_date ? format_id_date($refund->estimated_refund_date) : $refund->estimated_refund_note }}
                            @if($refund->estimated_refund_date && filled($refund->estimated_refund_note))
                                <span class="font-normal text-amber-700">({{ $refund->estimated_refund_note }})</span>
                            @endif
                        </span>
                    @endif
                </td>
                <td data-label="Unit & Proyek" class="p-3.5">
                    <span class="font-bold text-slate-800 block text-xs">{{ $refund->project?->name ?? '-' }}</span>
                    <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                        <span class="font-mono font-bold text-indigo-700 text-[11px]">Unit {{ $refund->unit?->code ?? '-' }}</span>
                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-200 font-semibold">
                            {{ $refund->previous_status_label }} &rarr; Tersedia
                        </span>
                    </div>
                </td>
                <td data-label="Konsumen" class="p-3.5">
                    <span class="font-bold text-slate-800 block text-xs">{{ $refund->buyer_name }}</span>
                    @if($refund->buyer_phone)
                        <span class="text-slate-500 text-[11px] block">{{ $refund->buyer_phone }}</span>
                    @endif
                    <span class="text-slate-500 text-[10px] block truncate max-w-[200px]" title="{{ $refund->reason }}">{{ $refund->reason }}</span>
                </td>
                <td data-label="Dana Masuk / Potongan" class="p-3.5 text-right font-mono text-xs whitespace-nowrap">
                    <span class="text-slate-700 font-semibold block">Rp {{ number_format((float) $refund->total_paid_amount, 0, ',', '.') }}</span>
                    @if((float) $refund->deduction_amount > 0)
                        <span class="text-amber-700 text-[10px] font-bold block">Potongan: -Rp {{ number_format((float) $refund->deduction_amount, 0, ',', '.') }}</span>
                    @else
                        <span class="text-slate-400 text-[10px] block">Tanpa potongan</span>
                    @endif
                </td>
                <td data-label="Total Refund" class="p-3.5 text-right font-mono font-extrabold text-xs text-rose-700 whitespace-nowrap">
                    Rp {{ number_format((float) $refund->refund_amount, 0, ',', '.') }}
                </td>
                <td data-label="Metode & Kas" class="p-3.5">
                    <span class="font-semibold text-slate-800 text-xs block">{{ $refund->refund_method }}</span>
                    @if($refund->record_cashflow && (float) $refund->refund_amount > 0)
                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full mt-1">
                            Tercatat di Kas Keluar
                        </span>
                    @else
                        <span class="text-[10px] text-slate-400 block mt-0.5">Tidak dicatat kas</span>
                    @endif
                </td>
                <td data-card-action class="p-3.5 text-center whitespace-nowrap">
                    <div class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                        <x-button variant="pdf" size="xs" wire:click="openPdfPreview('{{ $refund->uuid }}')" title="Pratinjau & Cetak Surat Refund PDF" icon="pdf">
                            <span>Surat PDF</span>
                        </x-button>

                        <x-action-dropdown title="Menu Opsi Refund Unit" size="xs">
                            <div class="py-1">
                                <x-dropdown-item icon="edit" wire:click="editRefund({{ $refund->id }})">
                                    Edit Surat Refund
                                </x-dropdown-item>
                            </div>
                            @if(auth()->user()->isSuperAdmin())
                                <div class="py-1">
                                    <x-dropdown-item icon="delete" variant="danger" @click="confirmModalAction({
                                        title: 'Hapus Arsip Refund Unit',
                                        message: 'Yakin ingin menghapus arsip Surat Refund {{ $refund->refund_number }} beserta catatan kas keluar terkait?',
                                        confirmText: 'Hapus Arsip',
                                        btnClass: 'px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold text-xs shadow-sm transition flex items-center gap-1.5',
                                        onConfirm: () => $wire.deleteRefund({{ $refund->id }})
                                    })">
                                        Hapus Arsip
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
                title="Belum Ada Riwayat Refund Unit"
                message="Klik tombol 'Proses Refund Unit' untuk membatalkan unit yang sudah terbooking/terjual, mengembalikannya menjadi Tersedia, dan menerbitkan Surat Refund PDF resmi."
            />
        @endforelse
    </x-table>

    <div>{{ $refunds->links() }}</div>

    <!-- Modal Form Split-Screen Refund Unit & Live Preview Surat -->
    @include('livewire.unit-refunds.partials.modal-form')

    <!-- Modal Pratinjau PDF di dalam aplikasi -->
    <x-media-viewer-modal
        :show="$showViewerModal"
        :type="$viewerType"
        :url="$viewerUrl"
        :title="$viewerTitle"
        subtitle="Surat Pembatalan & Pengembalian Dana (Refund) resmi PT. Atlantik Perkasa Abadi dilengkapi QR verifikasi"
        maxWidth="max-w-5xl"
    />
</div>

