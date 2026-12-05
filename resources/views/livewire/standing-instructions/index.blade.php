<div class="space-y-6">
    <!-- Header Page -->
    <div class="card-clean p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">
                Surat Pemindahbukuan
            </h1>
            <p class="text-slate-500 text-xs mt-1 leading-relaxed">
                Buat dan cetak surat kuasa pemindahbukuan bank beserta daftar konsumen akad. Pembuat surat diambil otomatis dari akun login.
            </p>
        </div>

        <div class="shrink-0">
            <x-button variant="emerald" size="sm" wire:click="openCreateModal" icon="plus" class="w-full sm:w-auto min-h-[40px]">
                Buat Surat Pemindahbukuan
            </x-button>
        </div>
    </div>

    <!-- Flash Feedback -->
    @if (session()->has('success'))
        <div role="status" class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl text-emerald-900 text-xs font-semibold flex items-center gap-2.5">
            <svg aria-hidden="true" class="w-4 h-4 text-emerald-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if (session()->has('error'))
        <div role="alert" class="p-4 bg-rose-50 border border-rose-200 rounded-2xl text-rose-900 text-xs font-semibold flex items-center gap-2.5">
            <svg aria-hidden="true" class="w-4 h-4 text-rose-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Real Data Summary Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="kpi-card-indigo bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Surat Terbit</span>
                <div class="p-2 rounded-xl bg-purple-50 text-purple-700 border border-purple-200 shrink-0">
                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold font-mono text-slate-900 mt-2">
                {{ number_format($totalDocuments, 0, ',', '.') }}
                <span class="text-xs font-sans font-semibold text-slate-500">Surat</span>
            </p>
            <p class="text-[11px] text-slate-500 mt-1">Arsip surat pemindahbukuan tersimpan</p>
        </div>

        <div class="kpi-card-blue bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Konsumen Akad</span>
                <div class="p-2 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 shrink-0">
                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold font-mono text-blue-700 mt-2">
                {{ number_format($totalConsumers, 0, ',', '.') }}
                <span class="text-xs font-sans font-semibold text-slate-500">Konsumen</span>
            </p>
            <p class="text-[11px] text-slate-500 mt-1">Tercatat pada seluruh daftar akad</p>
        </div>

        <div class="kpi-card-emerald bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Akumulasi Dana Transfer</span>
                <div class="p-2 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <p class="text-xl sm:text-2xl font-extrabold font-mono text-emerald-700 mt-2 truncate" title="Rp {{ number_format($totalTransferred, 0, ',', '.') }}">
                Rp {{ number_format($totalTransferred, 0, ',', '.') }}
            </p>
            <p class="text-[11px] text-slate-500 mt-1">Total nilai pemindahbukuan di tabel</p>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="card-clean p-4 border border-slate-200/80 rounded-2xl flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 w-full md:w-auto flex-wrap flex-1">
            <x-date-period-filter periodModel="datePeriod" startModel="startDate" endModel="endDate" :periodValue="$datePeriod" />
            <x-search-input placeholder="Cari no. surat, nama konsumen, blok, bank..." containerClass="w-full sm:w-80" />
        </div>

        @if($search || $datePeriod !== 'all' || $startDate || $endDate)
            <x-reset-filter-button wire:click="resetFilters" />
        @endif
    </div>

    <!-- Table of Standing Instructions -->
    @php
        $headers = [
            'No',
            'No. Surat & Tanggal',
            'Pembuat Surat',
            'Pemindahbukuan Bank',
            'Konsumen Akad',
            ['label' => 'Total Dana (Rp)', 'class' => 'p-3.5 text-right'],
            ['label' => 'Aksi', 'class' => 'p-3.5 text-center'],
        ];
    @endphp

    <x-table :headers="$headers" loadingTarget="search, datePeriod, startDate, endDate, page, gotoPage, nextPage, previousPage, resetFilters">
        @forelse($instructions as $idx => $si)
            @php
                $itemsCount = $si->items->count();
                $previewNames = $si->items->take(2)->pluck('consumer_name')->all();
            @endphp
            <tr class="hover:bg-slate-50/80 transition">
                <td data-label="No" class="p-3.5 font-mono text-slate-500 font-semibold">
                    {{ $instructions->firstItem() + $idx }}
                </td>

                <td data-label="No. Surat & Tanggal" class="p-3.5">
                    <span class="font-mono font-bold text-slate-900 text-xs block">{{ $si->letter_number }}</span>
                    <span class="text-slate-500 text-[11px] block mt-0.5">{{ $si->letter_city }}, {{ format_id_full_date($si->letter_date) }}</span>
                </td>

                <td data-label="Pembuat Surat" class="p-3.5">
                    <span class="font-bold text-slate-800 text-xs block">{{ $si->signer_name }}</span>
                    <span class="text-slate-500 text-[11px] block">{{ $si->signer_short_title }}</span>
                </td>

                <td data-label="Pemindahbukuan Bank" class="p-3.5 text-xs">
                    <div class="text-slate-700">
                        <span class="text-[10px] font-semibold uppercase text-slate-400 block">Giro Sumber</span>
                        <span class="font-mono font-semibold text-slate-800">{{ $si->source_account_number }}</span>
                    </div>
                    <div class="text-slate-600 mt-1">
                        <span class="text-[10px] font-semibold uppercase text-slate-400 block">Tujuan ({{ $si->dest_bank_name }})</span>
                        <span class="font-mono font-semibold text-slate-800">{{ $si->dest_account_number }}</span>
                    </div>
                </td>

                <td data-label="Konsumen Akad" class="p-3.5 text-xs">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-purple-50 text-purple-800 border border-purple-200">
                        {{ $itemsCount }} Konsumen
                    </span>
                    @if(!empty($previewNames))
                        <div class="text-[11px] text-slate-600 mt-1 leading-snug">
                            {{ implode(', ', $previewNames) }}@if($itemsCount > 2) <span class="text-slate-400 font-semibold">+{{ $itemsCount - 2 }} lainnya</span>@endif
                        </div>
                    @endif
                </td>

                <td data-label="Total Dana (Rp)" class="p-3.5 text-right whitespace-nowrap">
                    <span class="font-mono font-extrabold text-emerald-700 text-xs sm:text-sm block">
                        Rp {{ number_format($si->total_amount, 0, ',', '.') }}
                    </span>
                    @if($si->use_custom_paragraph_amount && (float) $si->paragraph_amount !== (float) $si->total_amount)
                        <span class="text-[10px] font-mono text-amber-700 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded inline-block mt-1" title="Nominal pada teks paragraf diatur manual">
                            Paragraf: Rp {{ number_format($si->paragraph_amount, 0, ',', '.') }}
                        </span>
                    @endif
                </td>

                <td data-card-action class="p-3.5 text-center whitespace-nowrap">
                    <div class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                        <x-button variant="pdf" size="xs" wire:click="openPdfPreview('{{ $si->uuid }}')" title="Pratinjau & Cetak PDF Surat Pemindahbukuan" icon="pdf">
                            <span>PDF</span>
                        </x-button>

                        <x-action-dropdown title="Menu Opsi Surat Pemindahbukuan" size="xs">
                            <div class="py-1">
                                <x-dropdown-item icon="edit" wire:click="editInstruction({{ $si->id }})">
                                    Edit Surat
                                </x-dropdown-item>
                                <x-dropdown-item icon="plus" wire:click="duplicateInstruction({{ $si->id }})">
                                    Salin Pengaturan Bank
                                </x-dropdown-item>
                            </div>
                            <div class="border-t border-slate-100 py-1">
                                <x-dropdown-item icon="delete" variant="danger" @click="confirmModalAction({
                                    title: 'Hapus Surat Pemindahbukuan',
                                    message: 'Yakin ingin menghapus surat pemindahbukuan {{ addslashes($si->letter_number) }} beserta seluruh daftar konsumen akadnya?',
                                    confirmText: 'Hapus Surat',
                                    btnClass: 'px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold text-xs shadow-sm transition flex items-center gap-1.5',
                                    onConfirm: () => $wire.deleteInstruction({{ $si->id }})
                                })">
                                    Hapus Surat
                                </x-dropdown-item>
                            </div>
                        </x-action-dropdown>
                    </div>
                </td>
            </tr>
        @empty
            @if($search || $datePeriod !== 'all' || $startDate || $endDate)
                <x-table-empty colspan="7" title="Tidak Ada Surat yang Cocok" message="Tidak ditemukan Surat Pemindahbukuan sesuai filter pencarian saat ini. Ubah kata kunci atau reset filter." />
            @else
                <x-table-empty colspan="7" title="Belum Ada Surat Pemindahbukuan" message="Klik tombol 'Buat Surat Pemindahbukuan' di kanan atas untuk membuat dokumen pemindahbukuan bank pertama Anda." />
            @endif
        @endforelse
    </x-table>

    <div>{{ $instructions->links() }}</div>

    <!-- Modal Form Create / Edit Standing Instruction -->
    @include('livewire.standing-instructions.partials.modal-form')

    <!-- Floating PDF Viewer Modal -->
    <x-media-viewer-modal
        :show="$showViewerModal"
        :type="$viewerType"
        :url="$viewerUrl"
        :title="$viewerTitle"
        closeAction="closeViewerModal"
    />
</div>
