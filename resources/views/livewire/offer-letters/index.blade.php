<div class="space-y-6">
    <!-- Header Halaman -->
    <div class="card-clean p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight flex flex-wrap items-center gap-2">
                <span>Surat Penawaran</span>
                <span class="px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 text-[11px] font-extrabold border border-indigo-200">Khusus Founder</span>
            </h1>
            <p class="text-slate-500 text-xs mt-1">Buat dan kelola surat pengajuan penawaran harga kavling, tanah perumahan, tanah kavling, rumah, maupun kerja sama dengan kop surat resmi dan QR verifikasi.</p>
        </div>

        <x-button variant="emerald" size="sm" wire:click="openCreateModal" icon="plus">
            Buat Surat Penawaran
        </x-button>
    </div>

    <!-- Kartu Ringkasan KPI -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="kpi-card-indigo bg-white border border-slate-200/80 rounded-3xl p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Surat Penawaran</span>
                <div class="p-2.5 rounded-2xl bg-indigo-50 text-indigo-600 border border-indigo-100 shadow-2xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold font-mono text-indigo-700 mt-2">{{ number_format($totalLetters, 0, ',', '.') }}</p>
            <span class="text-[11px] text-slate-500 mt-1 block">Dokumen tersimpan dan siap cetak PDF</span>
        </div>

        <div class="kpi-card-blue bg-white border border-slate-200/80 rounded-3xl p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Terbit Bulan Ini</span>
                <div class="p-2.5 rounded-2xl bg-blue-50 text-blue-600 border border-blue-100 shadow-2xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold font-mono text-blue-700 mt-2">{{ number_format($thisMonthLetters, 0, ',', '.') }}</p>
            <span class="text-[11px] text-slate-500 mt-1 block">Surat penawaran periode {{ format_id_month_year(now()) }}</span>
        </div>

        <div class="kpi-card-emerald bg-white border border-slate-200/80 rounded-3xl p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Akumulasi Nilai Penawaran</span>
                <div class="p-2.5 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-100 shadow-2xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold font-mono text-emerald-700 mt-2">Rp {{ number_format($totalOfferValue, 0, ',', '.') }}</p>
            <span class="text-[11px] text-slate-500 mt-1 block">Total nilai penawaran seluruh kategori</span>
        </div>
    </div>

    <!-- Bar Filter & Pencarian -->
    <div class="card-clean p-4 border border-slate-200/80 rounded-3xl flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 w-full md:w-auto flex-wrap flex-1">
            <x-date-period-filter periodModel="datePeriod" startModel="startDate" endModel="endDate" :periodValue="$datePeriod" />

            <x-search-input placeholder="No. surat, tujuan, perihal, item..." containerClass="w-full sm:w-64" />

            <select wire:model.live="categoryFilter" class="select-clean text-xs font-bold">
                <option value="">Semua Kategori</option>
                @foreach($filterCategories as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        @if($search || $categoryFilter || $datePeriod !== 'all' || $startDate || $endDate)
            <x-reset-filter-button wire:click="resetFilters" />
        @endif
    </div>

    <!-- Tabel Daftar Surat Penawaran -->
    <x-table :headers="[
        'No',
        'Nomor & Tanggal Surat',
        'Kategori',
        'Tujuan Penerima',
        'Perihal & Rincian Item',
        ['label' => 'Total Nilai (Rp)', 'class' => 'p-3.5 text-right'],
        'Penandatangan',
        ['label' => 'Aksi', 'class' => 'p-3.5 text-center']
    ]" loadingTarget="search, categoryFilter, datePeriod, startDate, endDate, page">
        @forelse($offers as $index => $offer)
            @php
                $presetKey = \App\Models\OfferLetter::resolvePresetKey((string) $offer->category);
                $badgeColor = match ($presetKey) {
                    'kavling' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                    'tanah_perumahan' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
                    'tanah_kavling' => 'bg-teal-50 text-teal-800 border-teal-200',
                    'rumah' => 'bg-blue-50 text-blue-800 border-blue-200',
                    'kerjasama_lainnya' => 'bg-amber-50 text-amber-800 border-amber-200',
                    default => 'bg-purple-50 text-purple-800 border-purple-200',
                };
            @endphp
            <tr class="hover:bg-slate-50/80 transition">
                <td data-label="No" class="p-3.5 font-mono text-slate-500 font-semibold text-xs">
                    {{ $offers->firstItem() + $index }}
                </td>
                <td data-label="Nomor & Tanggal" class="p-3.5">
                    <span class="font-mono font-bold text-slate-900 block text-xs">{{ $offer->letter_number }}</span>
                    <span class="text-slate-500 text-[11px] block mt-0.5">{{ $offer->letter_city }}, {{ format_id_date($offer->letter_date) }}</span>
                </td>
                <td data-label="Kategori" class="p-3.5">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $badgeColor }}">
                        {{ $offer->category_label }}
                    </span>
                </td>
                <td data-label="Tujuan Penerima" class="p-3.5">
                    <span class="font-bold text-slate-800 block text-xs">{{ $offer->recipient_name }}</span>
                    @if($offer->recipient_title)
                        <span class="text-slate-500 text-[11px] block">{{ $offer->recipient_title }}</span>
                    @endif
                </td>
                <td data-label="Perihal & Item" class="p-3.5 max-w-xs">
                    <span class="font-semibold text-slate-800 block text-xs truncate" title="{{ $offer->subject }}">{{ $offer->subject }}</span>
                    <span class="text-slate-500 text-[11px] block mt-0.5 truncate">
                        {{ $offer->items->count() }} item
                        @if($offer->items->isNotEmpty())
                            ({{ $offer->items->first()->description }}{{ $offer->items->count() > 1 ? ', +' . ($offer->items->count() - 1) . ' lainnya' : '' }})
                        @endif
                    </span>
                </td>
                <td data-label="Total Nilai" class="p-3.5 text-right font-mono font-extrabold text-xs text-slate-900 whitespace-nowrap">
                    Rp {{ number_format((float) $offer->total_amount, 0, ',', '.') }}
                </td>
                <td data-label="Penandatangan" class="p-3.5">
                    <span class="font-semibold text-slate-800 block text-xs">{{ $offer->signer_name }}</span>
                    <span class="text-slate-500 text-[10px] block">{{ $offer->signer_short_title }}</span>
                </td>
                <td data-card-action class="p-3.5 text-center whitespace-nowrap">
                    <div class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                        <x-button variant="pdf" size="xs" wire:click="openPdfPreview('{{ $offer->uuid }}')" title="Pratinjau & Cetak PDF Surat Penawaran" icon="pdf">
                            <span>PDF</span>
                        </x-button>

                        <x-action-dropdown title="Menu Opsi Surat Penawaran" size="xs">
                            <div class="py-1">
                                <x-dropdown-item icon="edit" wire:click="editOffer({{ $offer->id }})">
                                    Edit Surat
                                </x-dropdown-item>
                                <x-dropdown-item icon="plus" wire:click="duplicateOffer({{ $offer->id }})">
                                    Duplikat Surat
                                </x-dropdown-item>
                            </div>
                            <div class="py-1">
                                <x-dropdown-item icon="delete" variant="danger" @click="confirmModalAction({
                                    title: 'Hapus Surat Penawaran',
                                    message: 'Yakin ingin menghapus Surat Penawaran {{ $offer->letter_number }} kepada {{ addslashes($offer->recipient_name) }}? Data yang dihapus tidak dapat dikembalikan.',
                                    confirmText: 'Hapus Surat',
                                    btnClass: 'px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold text-xs shadow-sm transition flex items-center gap-1.5',
                                    onConfirm: () => $wire.deleteOffer({{ $offer->id }})
                                })">
                                    Hapus Surat
                                </x-dropdown-item>
                            </div>
                        </x-action-dropdown>
                    </div>
                </td>
            </tr>
        @empty
            <x-table-empty
                colspan="8"
                title="Belum Ada Surat Penawaran"
                message="Klik tombol 'Buat Surat Penawaran' untuk membuat surat pengajuan penawaran harga kavling, tanah perumahan, tanah kavling, atau kerja sama."
            />
        @endforelse
    </x-table>

    <div>{{ $offers->links() }}</div>

    <!-- Modal Form Tambah & Edit Surat Penawaran -->
    @include('livewire.offer-letters.partials.modal-form')

    <!-- Modal Pratinjau PDF di dalam aplikasi -->
    <x-media-viewer-modal
        :show="$showViewerModal"
        :type="$viewerType"
        :url="$viewerUrl"
        :title="$viewerTitle"
        subtitle="Surat Penawaran resmi PT. Atlantik Perkasa Abadi dilengkapi QR verifikasi keabsahan"
        maxWidth="max-w-5xl"
    />
</div>

