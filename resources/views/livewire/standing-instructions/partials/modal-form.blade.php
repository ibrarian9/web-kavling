@if($showModal)
    <div
        x-data
        @keydown.window.escape="$wire.closeModal()"
        role="dialog"
        aria-modal="true"
        aria-labelledby="si-modal-title"
        class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-2.5 sm:p-4 md:p-6"
    >
        <div class="bg-white border border-slate-200 rounded-2xl sm:rounded-3xl max-w-5xl w-full shadow-2xl flex flex-col max-h-[92vh]">
            <!-- Modal Header -->
            <div class="flex items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b border-slate-100 shrink-0">
                <div class="min-w-0">
                    <h2 id="si-modal-title" class="font-extrabold text-slate-900 text-base sm:text-lg truncate">
                        {{ $editingId ? 'Edit Surat Pemindahbukuan' : 'Buat Surat Pemindahbukuan Baru' }}
                    </h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Format resmi PT. Atlantik Perkasa Abadi untuk surat kuasa pemindahbukuan bank dan daftar konsumen akad.
                    </p>
                </div>
                <button
                    type="button"
                    wire:click="closeModal"
                    aria-label="Tutup modal"
                    class="min-w-[40px] min-h-[40px] inline-flex items-center justify-center text-slate-500 hover:text-slate-800 rounded-xl hover:bg-slate-100 transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-emerald-500"
                >
                    <svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Scrollable Form Body -->
            <form wire:submit.prevent="save" class="flex-1 overflow-y-auto custom-scrollbar px-4 sm:px-6 py-4 space-y-5 text-xs">

                <!-- 1. Identitas Pembuat Surat (Otomatis dari Akun Login) -->
                <div class="bg-purple-50/70 border border-purple-200 rounded-2xl p-3.5 sm:p-4 space-y-2.5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-purple-200/70 pb-2">
                        <div>
                            <h3 class="font-extrabold text-purple-950 text-xs uppercase tracking-wider">
                                Pembuat Surat (Otomatis dari Akun Login)
                            </h3>
                            <p class="text-[11px] text-purple-800/80 mt-0.5">
                                Identitas penandatangan diambil otomatis dari profil Founder yang sedang login.
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            @if($editingId)
                                <button
                                    type="button"
                                    wire:click="syncSignerFromLogin"
                                    class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-purple-100 text-purple-900 border border-purple-300 font-bold text-[11px] transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-purple-500"
                                >
                                    Sinkron dari Login
                                </button>
                            @endif
                            <a
                                href="{{ route('profile.index') }}"
                                wire:navigate
                                class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-purple-100 text-purple-900 border border-purple-300 font-bold text-[11px] transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-purple-500"
                            >
                                Ubah di Profil
                            </a>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div class="bg-white rounded-xl p-2.5 border border-purple-100">
                            <span class="block text-[10px] font-bold uppercase text-slate-500">Nama Penandatangan</span>
                            <span class="block font-extrabold text-slate-900 mt-0.5">{{ $signer_name }}</span>
                        </div>
                        <div class="bg-white rounded-xl p-2.5 border border-purple-100">
                            <span class="block text-[10px] font-bold uppercase text-slate-500">Jabatan</span>
                            <span class="block font-semibold text-slate-800 mt-0.5">{{ $signer_position }}</span>
                        </div>
                        <div class="bg-white rounded-xl p-2.5 border border-purple-100">
                            <span class="block text-[10px] font-bold uppercase text-slate-500">Alamat</span>
                            <span class="block font-medium text-slate-700 mt-0.5">{{ $signer_address }}</span>
                        </div>
                    </div>
                </div>

                <!-- 2. Nomor, Kota & Tanggal Surat -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="si_letter_number" class="block font-semibold text-slate-700 mb-1 text-[11px] uppercase tracking-wider">
                            Nomor Surat <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="si_letter_number"
                            type="text"
                            wire:model="letter_number"
                            required
                            placeholder="001/APA/BTNS/XII/2026"
                            class="input-clean w-full font-mono text-xs font-bold"
                        >
                        @error('letter_number') <span class="text-rose-600 text-[11px] mt-1 block font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="si_letter_city" class="block font-semibold text-slate-700 mb-1 text-[11px] uppercase tracking-wider">
                            Kota Penerbitan <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="si_letter_city"
                            type="text"
                            wire:model="letter_city"
                            required
                            placeholder="Pekanbaru"
                            class="input-clean w-full text-xs"
                        >
                        @error('letter_city') <span class="text-rose-600 text-[11px] mt-1 block font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="si_letter_date" class="block font-semibold text-slate-700 mb-1 text-[11px] uppercase tracking-wider">
                            Tanggal Surat <span class="text-rose-600">*</span>
                        </label>
                        <input
                            id="si_letter_date"
                            type="date"
                            wire:model="letter_date"
                            required
                            class="input-clean w-full font-mono text-xs"
                        >
                        @error('letter_date') <span class="text-rose-600 text-[11px] mt-1 block font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>

                <!-- 3. Detail Rekening Sumber & Rekening Tujuan -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <!-- Rekening Sumber (Giro Operasional) -->
                    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-3.5 space-y-3">
                        <h3 class="font-extrabold text-slate-800 text-xs uppercase tracking-wider border-b border-slate-200 pb-2">
                            Bank Penerima Kuasa &amp; Giro Sumber
                        </h3>

                        <div>
                            <label for="si_source_bank" class="block font-semibold text-slate-700 mb-1 text-[11px]">Nama Bank Pemberi Layanan / Cabang <span class="text-rose-600">*</span></label>
                            <input id="si_source_bank" type="text" wire:model="source_bank_name" required class="input-clean w-full text-xs bg-white">
                            @error('source_bank_name') <span class="text-rose-600 text-[11px] mt-1 block font-semibold">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div>
                                <label for="si_source_acc_no" class="block font-semibold text-slate-700 mb-1 text-[11px]">No. Rekening Giro <span class="text-rose-600">*</span></label>
                                <input id="si_source_acc_no" type="text" wire:model="source_account_number" required class="input-clean w-full font-mono text-xs bg-white">
                                @error('source_account_number') <span class="text-rose-600 text-[11px] mt-1 block font-semibold">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="si_source_acc_name" class="block font-semibold text-slate-700 mb-1 text-[11px]">Atas Nama Giro <span class="text-rose-600">*</span></label>
                                <input id="si_source_acc_name" type="text" wire:model="source_account_name" required class="input-clean w-full text-xs bg-white">
                                @error('source_account_name') <span class="text-rose-600 text-[11px] mt-1 block font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="si_purpose" class="block font-semibold text-slate-700 mb-1 text-[11px]">Keterangan Tujuan Pemindahbukuan <span class="text-rose-600">*</span></label>
                            <input id="si_purpose" type="text" wire:model="purpose_description" required placeholder="pengurangan pokok kredit" class="input-clean w-full text-xs bg-white">
                            @error('purpose_description') <span class="text-rose-600 text-[11px] mt-1 block font-semibold">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <!-- Rekening Tujuan -->
                    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-3.5 space-y-3">
                        <h3 class="font-extrabold text-slate-800 text-xs uppercase tracking-wider border-b border-slate-200 pb-2">
                            Rekening Tujuan Pemindahbukuan
                        </h3>

                        <div>
                            <label for="si_dest_acc_name" class="block font-semibold text-slate-700 mb-1 text-[11px]">Rekening Atas Nama <span class="text-rose-600">*</span></label>
                            <input id="si_dest_acc_name" type="text" wire:model="dest_account_name" required class="input-clean w-full text-xs bg-white">
                            @error('dest_account_name') <span class="text-rose-600 text-[11px] mt-1 block font-semibold">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div>
                                <label for="si_dest_bank" class="block font-semibold text-slate-700 mb-1 text-[11px]">Nama Bank Tujuan <span class="text-rose-600">*</span></label>
                                <input id="si_dest_bank" type="text" wire:model="dest_bank_name" required class="input-clean w-full text-xs bg-white">
                                @error('dest_bank_name') <span class="text-rose-600 text-[11px] mt-1 block font-semibold">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="si_dest_acc_no" class="block font-semibold text-slate-700 mb-1 text-[11px]">Nomor Rekening Tujuan <span class="text-rose-600">*</span></label>
                                <input id="si_dest_acc_no" type="text" wire:model="dest_account_number" required class="input-clean w-full font-mono text-xs bg-white">
                                @error('dest_account_number') <span class="text-rose-600 text-[11px] mt-1 block font-semibold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. Daftar Nama Konsumen Akad -->
                <div class="bg-white border border-slate-200 rounded-2xl p-3.5 sm:p-4 space-y-3">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-2.5 border-b border-slate-100 pb-3">
                        <div>
                            <h3 class="font-extrabold text-slate-900 text-xs uppercase tracking-wider">
                                Daftar Nama Konsumen Akad <span class="text-rose-600">*</span>
                            </h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Input manual pada baris di bawah atau pilih cepat dari data Unit/Konsumen yang sudah terdaftar.
                            </p>
                        </div>

                        <!-- Quick Pick Unit & Add Manual Button -->
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                            <div class="flex items-center gap-1.5">
                                <label for="si_quick_pick_unit" class="sr-only">Pilih cepat dari Unit yang ada</label>
                                <select
                                    id="si_quick_pick_unit"
                                    wire:model="selected_unit_id"
                                    class="select-clean text-xs max-w-full sm:max-w-[230px]"
                                >
                                    <option value="">-- Ambil dari Unit/Konsumen --</option>
                                    @foreach($selectableUnits as $u)
                                        @php
                                            $uBuyer = $u->officialDocument?->buyer_name
                                                ?? $u->activeBooking?->buyer_name
                                                ?? $u->bookings->sortByDesc('id')->first()?->buyer_name;
                                        @endphp
                                        <option value="{{ $u->id }}">
                                            {{ $u->code }}{{ $uBuyer ? ' - ' . $uBuyer : ' (Belum ada pembeli)' }}{{ $u->project ? ' [' . $u->project->name . ']' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <button
                                    type="button"
                                    wire:click="addUnitAsItem"
                                    class="px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-[11px] whitespace-nowrap transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-slate-500"
                                >
                                    Ambil Unit
                                </button>
                            </div>

                            <button
                                type="button"
                                wire:click="addItem"
                                class="px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold text-[11px] whitespace-nowrap transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-emerald-500"
                            >
                                + Tambah Baris Manual
                            </button>
                        </div>
                    </div>

                    @error('items')
                        <div class="p-2.5 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 font-semibold text-xs">{{ $message }}</div>
                    @enderror

                    <!-- Dynamic Rows (Desktop aligned grid, mobile stacked cards) -->
                    <div class="space-y-2.5">
                        <div class="hidden md:grid md:grid-cols-[36px_minmax(0,1.6fr)_105px_125px_190px_40px] gap-2 px-2 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            <div class="text-center">No</div>
                            <div>Nama Konsumen</div>
                            <div>Blok-No</div>
                            <div>No. SHM/IMB</div>
                            <div class="text-right">Dana Transfer (Rp)</div>
                            <div class="text-center">Hapus</div>
                        </div>

                        @foreach($items as $index => $row)
                            <div wire:key="si-item-{{ $index }}-{{ count($items) }}" class="grid grid-cols-1 md:grid-cols-[36px_minmax(0,1.6fr)_105px_125px_190px_40px] gap-2 items-start p-3 md:p-2 bg-slate-50/80 md:bg-transparent rounded-xl border border-slate-200/80 md:border-slate-100">
                                <div class="flex items-center justify-between md:justify-center md:pt-2">
                                    <span class="font-mono font-bold text-slate-600 text-xs">
                                        <span class="md:hidden text-slate-400 mr-1">Konsumen #</span>{{ $index + 1 }}
                                    </span>
                                    <button
                                        type="button"
                                        wire:click="removeItem({{ $index }})"
                                        aria-label="Hapus baris konsumen {{ $index + 1 }}"
                                        class="md:hidden px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 font-bold text-[11px] cursor-pointer"
                                    >
                                        Hapus
                                    </button>
                                </div>

                                <div>
                                    <label for="si_item_name_{{ $index }}" class="block md:hidden text-[10px] font-bold uppercase text-slate-500 mb-1">Nama Konsumen</label>
                                    <input
                                        id="si_item_name_{{ $index }}"
                                        type="text"
                                        wire:model.live.debounce.300ms="items.{{ $index }}.consumer_name"
                                        placeholder="Nama lengkap konsumen"
                                        class="input-clean w-full text-xs bg-white uppercase"
                                    >
                                    @error("items.{$index}.consumer_name") <span class="text-rose-600 text-[10px] mt-0.5 block font-semibold">{{ $message }}</span> @enderror
                                </div>

                                <div class="grid grid-cols-2 gap-2 md:contents">
                                    <div>
                                        <label for="si_item_block_{{ $index }}" class="block md:hidden text-[10px] font-bold uppercase text-slate-500 mb-1">Blok-No</label>
                                        <input
                                            id="si_item_block_{{ $index }}"
                                            type="text"
                                            wire:model="items.{{ $index }}.block_number"
                                            placeholder="00-07"
                                            class="input-clean w-full font-mono text-xs bg-white"
                                        >
                                        @error("items.{$index}.block_number") <span class="text-rose-600 text-[10px] mt-0.5 block font-semibold">{{ $message }}</span> @enderror
                                    </div>

                                    <div>
                                        <label for="si_item_shm_{{ $index }}" class="block md:hidden text-[10px] font-bold uppercase text-slate-500 mb-1">No. SHM/IMB</label>
                                        <input
                                            id="si_item_shm_{{ $index }}"
                                            type="text"
                                            wire:model="items.{{ $index }}.shm_imb_number"
                                            placeholder="-"
                                            class="input-clean w-full font-mono text-xs bg-white"
                                        >
                                    </div>
                                </div>

                                <div>
                                    <label for="si_item_amount_{{ $index }}" class="block md:hidden text-[10px] font-bold uppercase text-slate-500 mb-1">Dana yang Ditransfer (Rp)</label>
                                    <div
                                        x-data="{
                                            formatted: '',
                                            timer: null,
                                            formatDots(val) {
                                                let digits = String(val ?? '').replace(/[^0-9]/g, '');
                                                if (!digits) return '';
                                                digits = digits.replace(/^0+(?=\d)/, '');
                                                return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                                            },
                                            init() {
                                                this.formatted = this.formatDots($wire.get('items.{{ $index }}.transfer_amount'));
                                                $wire.watch('items.{{ $index }}.transfer_amount', (val) => {
                                                    let next = this.formatDots(val);
                                                    if (this.formatted !== next) {
                                                        this.formatted = next;
                                                    }
                                                });
                                            },
                                            onInput(e) {
                                                let el = e.target;
                                                let raw = el.value;
                                                let cursor = el.selectionStart ?? raw.length;
                                                let digitsBefore = raw.slice(0, cursor).replace(/[^0-9]/g, '').length;
                                                let next = this.formatDots(raw);
                                                this.formatted = next;
                                                el.value = next;
                                                let pos = 0, seen = 0;
                                                while (pos < next.length && seen < digitsBefore) {
                                                    if (/[0-9]/.test(next[pos])) seen++;
                                                    pos++;
                                                }
                                                el.setSelectionRange(pos, pos);
                                                clearTimeout(this.timer);
                                                this.timer = setTimeout(() => {
                                                    $wire.set('items.{{ $index }}.transfer_amount', next);
                                                }, 250);
                                            },
                                            syncNow() {
                                                clearTimeout(this.timer);
                                                $wire.set('items.{{ $index }}.transfer_amount', this.formatted);
                                            }
                                        }"
                                        class="flex items-center rounded-xl border border-slate-200 bg-white overflow-hidden focus-within:border-emerald-500 focus-within:ring-2 focus-within:ring-emerald-500/20 transition"
                                    >
                                        <span class="px-2 py-2 text-[11px] font-mono font-bold text-slate-500 bg-slate-50 border-r border-slate-200 select-none shrink-0">Rp</span>
                                        <input
                                            id="si_item_amount_{{ $index }}"
                                            type="text"
                                            inputmode="numeric"
                                            autocomplete="off"
                                            :value="formatted"
                                            @input="onInput($event)"
                                            @blur="syncNow()"
                                            @keydown.enter="syncNow()"
                                            placeholder="60.000.000"
                                            class="w-full px-2.5 py-2 font-mono text-xs text-right bg-transparent font-bold text-slate-900 focus:outline-none"
                                        >
                                    </div>
                                    @error("items.{$index}.transfer_amount") <span class="text-rose-600 text-[10px] mt-0.5 block font-semibold">{{ $message }}</span> @enderror
                                </div>

                                <div class="hidden md:flex justify-center pt-1">
                                    <button
                                        type="button"
                                        wire:click="removeItem({{ $index }})"
                                        aria-label="Hapus baris konsumen {{ $index + 1 }}"
                                        title="Hapus baris"
                                        class="p-2 rounded-xl text-rose-600 hover:bg-rose-50 hover:text-rose-800 transition cursor-pointer focus:outline-none focus:ring-2 focus:ring-rose-500"
                                    >
                                        <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Live Total & Paragraph Nominal Control -->
                    <div class="bg-emerald-50/80 border border-emerald-200 rounded-2xl p-3.5 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-800 block">
                                    Total Jumlah Tabel Konsumen ({{ count($items) }} baris)
                                </span>
                                <span class="text-lg font-extrabold font-mono text-emerald-900">
                                    Rp {{ number_format($totalTransferAmount, 0, ',', '.') }},-
                                </span>
                            </div>

                            <label for="si_custom_paragraph_toggle" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-800 cursor-pointer select-none">
                                <input
                                    id="si_custom_paragraph_toggle"
                                    type="checkbox"
                                    wire:model.live="use_custom_paragraph_amount"
                                    class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer"
                                >
                                <span>Atur nominal paragraf secara manual</span>
                            </label>
                        </div>

                        @if($use_custom_paragraph_amount)
                            <div class="pt-2 border-t border-emerald-200/80">
                                <label for="si_paragraph_amount" class="block font-semibold text-slate-700 mb-1 text-[11px]">
                                    Nominal Khusus pada Teks Paragraf (Rp) <span class="text-rose-600">*</span>
                                </label>
                                <div
                                    x-data="{
                                        formatted: '',
                                        timer: null,
                                        formatDots(val) {
                                            let digits = String(val ?? '').replace(/[^0-9]/g, '');
                                            if (!digits) return '';
                                            digits = digits.replace(/^0+(?=\d)/, '');
                                            return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                                        },
                                        init() {
                                            this.formatted = this.formatDots($wire.get('paragraph_amount'));
                                            $wire.watch('paragraph_amount', (val) => {
                                                let next = this.formatDots(val);
                                                if (this.formatted !== next) {
                                                    this.formatted = next;
                                                }
                                            });
                                        },
                                        onInput(e) {
                                            let el = e.target;
                                            let raw = el.value;
                                            let cursor = el.selectionStart ?? raw.length;
                                            let digitsBefore = raw.slice(0, cursor).replace(/[^0-9]/g, '').length;
                                            let next = this.formatDots(raw);
                                            this.formatted = next;
                                            el.value = next;
                                            let pos = 0, seen = 0;
                                            while (pos < next.length && seen < digitsBefore) {
                                                if (/[0-9]/.test(next[pos])) seen++;
                                                pos++;
                                            }
                                            el.setSelectionRange(pos, pos);
                                            clearTimeout(this.timer);
                                            this.timer = setTimeout(() => {
                                                $wire.set('paragraph_amount', next);
                                            }, 250);
                                        },
                                        syncNow() {
                                            clearTimeout(this.timer);
                                            $wire.set('paragraph_amount', this.formatted);
                                        }
                                    }"
                                    class="flex items-center w-full sm:w-72 rounded-xl border border-slate-200 bg-white overflow-hidden focus-within:border-emerald-500 focus-within:ring-2 focus-within:ring-emerald-500/20 transition"
                                >
                                    <span class="px-2.5 py-2 text-[11px] font-mono font-bold text-slate-500 bg-slate-50 border-r border-slate-200 select-none shrink-0">Rp</span>
                                    <input
                                        id="si_paragraph_amount"
                                        type="text"
                                        inputmode="numeric"
                                        autocomplete="off"
                                        :value="formatted"
                                        @input="onInput($event)"
                                        @blur="syncNow()"
                                        @keydown.enter="syncNow()"
                                        placeholder="60.000.000"
                                        class="w-full px-3 py-2 font-mono text-xs text-right bg-transparent font-bold text-slate-900 focus:outline-none"
                                    >
                                </div>
                                @error('paragraph_amount') <span class="text-rose-600 text-[11px] mt-1 block font-semibold">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        <div class="text-[11px] text-emerald-900 bg-white/80 rounded-xl px-3 py-2 border border-emerald-200/70">
                            <span class="font-bold">Pratinjau Teks Nominal di Paragraf:</span>
                            <span class="font-mono font-bold">Rp. {{ number_format($effectiveParagraphAmount, 0, ',', '.') }}</span>
                            <span class="italic text-slate-700">({{ $paragraphTerbilang }})</span>
                        </div>
                    </div>
                </div>

                <!-- 5. Penandatangan Pihak Bank (Mengetahui & Cabang) -->
                <div class="bg-slate-50 border border-slate-200 rounded-2xl p-3.5 sm:p-4 space-y-3">
                    <h3 class="font-extrabold text-slate-800 text-xs uppercase tracking-wider border-b border-slate-200 pb-2">
                        Kolom Tanda Tangan Pihak Bank (Opsional / Dapat Disesuaikan)
                    </h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Approver 1 (Right column: Mengetahui) -->
                        <div class="space-y-2.5">
                            <span class="text-[11px] font-bold text-slate-700 block">Pihak Bank 1 (Kanan: Mengetahui)</span>
                            <div>
                                <label for="si_app1_inst" class="block text-[11px] font-medium text-slate-600 mb-1">Instansi / Cabang</label>
                                <textarea id="si_app1_inst" wire:model="approver_1_institution" rows="2" class="input-clean w-full text-xs bg-white"></textarea>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label for="si_app1_name" class="block text-[11px] font-medium text-slate-600 mb-1">Nama Pejabat (Opsional)</label>
                                    <input id="si_app1_name" type="text" wire:model="approver_1_name" placeholder="Kosongkan jika manual" class="input-clean w-full text-xs bg-white">
                                </div>
                                <div>
                                    <label for="si_app1_title" class="block text-[11px] font-medium text-slate-600 mb-1">Jabatan</label>
                                    <input id="si_app1_title" type="text" wire:model="approver_1_title" placeholder="Branch Manager" class="input-clean w-full text-xs bg-white">
                                </div>
                            </div>
                        </div>

                        <!-- Approver 2 (Bottom center) -->
                        <div class="space-y-2.5">
                            <span class="text-[11px] font-bold text-slate-700 block">Pihak Bank 2 (Bawah Tengah)</span>
                            <div>
                                <label for="si_app2_inst" class="block text-[11px] font-medium text-slate-600 mb-1">Instansi / Cabang</label>
                                <textarea id="si_app2_inst" wire:model="approver_2_institution" rows="2" class="input-clean w-full text-xs bg-white"></textarea>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label for="si_app2_name" class="block text-[11px] font-medium text-slate-600 mb-1">Nama Pejabat</label>
                                    <input id="si_app2_name" type="text" wire:model="approver_2_name" placeholder="Nama lengkap pejabat" class="input-clean w-full text-xs bg-white">
                                </div>
                                <div>
                                    <label for="si_app2_title" class="block text-[11px] font-medium text-slate-600 mb-1">Jabatan</label>
                                    <input id="si_app2_title" type="text" wire:model="approver_2_title" placeholder="Branch Manager" class="input-clean w-full text-xs bg-white">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Footer -->
                <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2 sm:gap-3 pt-3 border-t border-slate-100">
                    <x-button type="button" variant="secondary" wire:click="closeModal" class="min-h-[42px]">
                        Batal
                    </x-button>
                    <x-button type="submit" variant="primary" loadingTarget="save" class="min-h-[42px]">
                        {{ $editingId ? 'Simpan Perubahan' : 'Simpan & Terbitkan Surat' }}
                    </x-button>
                </div>
            </form>
        </div>
    </div>
@endif

