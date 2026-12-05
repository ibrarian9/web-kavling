@if($showModal)
    <div
        x-data="{
            mobileTab: 'form',
            categories: @js($categories),
            categoryLabel(val) {
                const raw = String(val ?? '').trim();
                if (!raw) return 'Penawaran';
                return this.categories[raw] || raw;
            },
            parseAmount(val) {
                if (typeof val === 'number') return Math.max(0, val);
                const s = String(val ?? '').trim();
                if (!s) return 0;
                if (/^\d+\.\d{1,2}$/.test(s)) return Math.max(0, parseFloat(s));
                const d = s.replace(/[^0-9]/g, '');
                return d ? parseFloat(d) : 0;
            },
            formatRp(num) {
                const n = Math.round(Number(num) || 0);
                return 'Rp ' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            },
            totalAmount() {
                const list = Array.isArray($wire.items) ? $wire.items : [];
                return list.reduce((sum, item) => sum + this.parseAmount(item?.price), 0);
            },
            terbilangCore(n) {
                n = Math.floor(Math.abs(n));
                const w = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
                if (n < 12) return w[n];
                if (n < 20) return this.terbilangCore(n - 10) + ' Belas';
                if (n < 100) return this.terbilangCore(Math.floor(n / 10)) + ' Puluh' + (n % 10 ? ' ' + this.terbilangCore(n % 10) : '');
                if (n < 200) return 'Seratus' + (n - 100 ? ' ' + this.terbilangCore(n - 100) : '');
                if (n < 1000) return this.terbilangCore(Math.floor(n / 100)) + ' Ratus' + (n % 100 ? ' ' + this.terbilangCore(n % 100) : '');
                if (n < 2000) return 'Seribu' + (n - 1000 ? ' ' + this.terbilangCore(n - 1000) : '');
                if (n < 1000000) return this.terbilangCore(Math.floor(n / 1000)) + ' Ribu' + (n % 1000 ? ' ' + this.terbilangCore(n % 1000) : '');
                if (n < 1000000000) return this.terbilangCore(Math.floor(n / 1000000)) + ' Juta' + (n % 1000000 ? ' ' + this.terbilangCore(n % 1000000) : '');
                if (n < 1000000000000) return this.terbilangCore(Math.floor(n / 1000000000)) + ' Milyar' + (n % 1000000000 ? ' ' + this.terbilangCore(n % 1000000000) : '');
                return this.terbilangCore(Math.floor(n / 1000000000000)) + ' Triliun' + (n % 1000000000000 ? ' ' + this.terbilangCore(n % 1000000000000) : '');
            },
            terbilangRupiah(num) {
                const n = Math.round(Number(num) || 0);
                if (n <= 0) return '';
                return this.terbilangCore(n).replace(/\s+/g, ' ').trim() + ' Rupiah';
            },
            formatIdDate(iso) {
                if (!iso) return '-';
                const parts = String(iso).split('-');
                if (parts.length !== 3) return iso;
                const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                const y = parseInt(parts[0], 10);
                const m = parseInt(parts[1], 10) - 1;
                const d = parseInt(parts[2], 10);
                if (isNaN(y) || isNaN(m) || isNaN(d) || !months[m]) return iso;
                return d + ' ' + months[m] + ' ' + y;
            },
            signerShortTitle() {
                const pos = String($wire.signer_position ?? '').trim();
                if (!pos) return 'Direktur';
                const cleaned = pos.replace(/\s+PT\.?\s+ATLANTIK\s+PERKASA\s+ABADI.*$/i, '').trim();
                return cleaned || pos;
            }
        }"
        class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs p-2 sm:p-4 flex items-center justify-center"
        @keydown.escape.window="$wire.closeModal()"
        @click.self="$wire.closeModal()"
    >
        <div class="bg-white border border-slate-200 rounded-3xl max-w-[96vw] xl:max-w-[1440px] w-full h-[94vh] shadow-2xl overflow-hidden flex flex-col">
            <!-- Header Modal -->
            <div class="px-4 sm:px-6 py-3.5 bg-slate-900 text-white flex items-center justify-between gap-3 shrink-0 border-b border-slate-800">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-sm sm:text-base font-extrabold tracking-tight truncate">
                            {{ $editingId ? 'Edit Surat Penawaran' : 'Buat Surat Penawaran Baru' }}
                        </h2>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 text-[10px] font-bold">
                            No. Surat Otomatis
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-0.5 truncate">
                        Tanda tangan menggunakan barcode QR verifikasi keaslian otomatis. Isi form di kiri dan pantau hasil surat secara langsung di kanan.
                    </p>
                </div>

                <button
                    type="button"
                    wire:click="closeModal"
                    class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white transition shrink-0"
                    title="Tutup Form (ESC)"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Mobile / Tablet Tab Switcher (< lg) -->
            <div class="lg:hidden px-4 py-2 bg-slate-100 border-b border-slate-200 flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    @click="mobileTab = 'form'"
                    :class="mobileTab === 'form' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-700 border border-slate-200'"
                    class="flex-1 py-2 px-3 rounded-xl text-xs font-bold transition"
                >
                    Form Input
                </button>
                <button
                    type="button"
                    @click="mobileTab = 'preview'"
                    :class="mobileTab === 'preview' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white text-slate-700 border border-slate-200'"
                    class="flex-1 py-2 px-3 rounded-xl text-xs font-bold transition"
                >
                    Pratinjau Surat (A4)
                </button>
            </div>

            <!-- Split Body: Kiri Form Input | Kanan Live Preview A4 -->
            <div class="flex-1 flex flex-col lg:flex-row min-h-0 overflow-hidden">
                <!-- PANE KIRI: FORM INPUT -->
                <form
                    wire:submit="save"
                    :class="mobileTab === 'form' ? 'flex' : 'hidden lg:flex'"
                    class="w-full lg:w-[50%] xl:w-[49%] flex-col min-h-0 border-r border-slate-200 bg-white"
                >
                    <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-5">
                        <!-- Info Penandatangan Otomatis & Nomor Surat Otomatis -->
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                            <div class="sm:col-span-7 rounded-2xl bg-indigo-50/75 border border-indigo-200/80 p-3.5 flex items-center justify-between gap-2.5">
                                <div class="min-w-0">
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-700 block">Penandatangan (QR Digital)</span>
                                    <p class="text-xs font-extrabold text-slate-900 truncate mt-0.5">{{ $signer_name }}</p>
                                    <p class="text-[11px] text-slate-600 truncate">{{ $signer_position }}</p>
                                </div>
                                <div class="flex flex-col gap-1 shrink-0">
                                    <a
                                        href="{{ route('profile.index') }}"
                                        wire:navigate
                                        class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-bold text-center transition"
                                    >
                                        Profil
                                    </a>
                                    @if($editingId)
                                        <button
                                            type="button"
                                            wire:click="syncSignerFromLogin"
                                            class="px-2.5 py-1 rounded-lg bg-white hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[10px] font-bold transition"
                                        >
                                            Sinkron
                                        </button>
                                    @endif
                                </div>
                            </div>

                            <div class="sm:col-span-5 rounded-2xl bg-slate-50 border border-slate-200/90 p-3.5 flex flex-col justify-center">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Nomor Surat</span>
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px] font-extrabold uppercase">Otomatis</span>
                                </div>
                                <p class="text-xs font-mono font-extrabold text-indigo-800 mt-1 break-all" x-text="$wire.letter_number || 'Otomatis saat disimpan'"></p>
                                <span class="text-[10px] text-slate-500 mt-0.5">Mengikuti bulan &amp; tahun surat</span>
                            </div>
                        </div>

                        <!-- Bagian 1: Identitas & Jenis Penawaran -->
                        <div class="space-y-3">
                            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200 pb-1.5">
                                1. Jenis &amp; Tanggal Surat
                            </h3>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Kategori Penawaran (Ketik Bebas / Pilih Cepat) <span class="text-rose-500">*</span></label>
                                    <input
                                        type="text"
                                        wire:model="category"
                                        class="input-clean w-full text-sm"
                                        placeholder="Contoh: Kavling, Tanah untuk Perumahan, Ruko Komersial, Kerja Sama..."
                                    >
                                    <div class="flex items-center gap-1.5 flex-wrap mt-2">
                                        <span class="text-[10px] font-bold text-slate-400">Pilihan cepat:</span>
                                        @foreach($categories as $key => $label)
                                            <button
                                                type="button"
                                                wire:click="selectCategoryPreset('{{ $label }}')"
                                                :class="String($wire.category || '').toLowerCase() === '{{ strtolower($label) }}' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-slate-50 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 border-slate-200'"
                                                class="px-2 py-0.5 rounded-full border text-[10px] font-bold transition"
                                            >
                                                {{ $label }}
                                            </button>
                                        @endforeach
                                    </div>
                                    @error('category') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Judul Surat (Kop Kanan) <span class="text-rose-500">*</span></label>
                                    <input type="text" wire:model="document_title" class="input-clean w-full text-sm" placeholder="PENAWARAN HARGA">
                                    @error('document_title') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Kota Penerbitan <span class="text-rose-500">*</span></label>
                                    <input type="text" wire:model="letter_city" class="input-clean w-full text-sm" placeholder="Pekanbaru">
                                    @error('letter_city') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Surat <span class="text-rose-500">*</span></label>
                                    <input type="date" wire:model.live="letter_date" class="input-clean w-full text-sm">
                                    @error('letter_date') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Lampiran</label>
                                    <input type="text" wire:model="attachment" class="input-clean w-full text-sm" placeholder="- atau 1 Berkas Siteplan">
                                    @error('attachment') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Bagian 2: Tujuan Penerima & Perihal -->
                        <div class="space-y-3">
                            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200 pb-1.5">
                                2. Tujuan Penerima &amp; Perihal
                            </h3>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Kepada Yth. (Nama / Instansi) <span class="text-rose-500">*</span></label>
                                    <input type="text" wire:model="recipient_name" class="input-clean w-full text-sm" placeholder="Bapak H. Ahmad Syahroni">
                                    @error('recipient_name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Jabatan / Keterangan (Opsional)</label>
                                    <input type="text" wire:model="recipient_title" class="input-clean w-full text-sm" placeholder="Pemilik Lahan / Direktur">
                                    @error('recipient_title') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Penerima (Opsional)</label>
                                    <textarea wire:model="recipient_address" rows="2" class="input-clean w-full text-sm" placeholder="Jl. Sudirman No. 45, Pekanbaru"></textarea>
                                    @error('recipient_address') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Perihal Surat <span class="text-rose-500">*</span></label>
                                    <textarea wire:model="subject" rows="2" class="input-clean w-full text-sm" placeholder="Pengajuan Penawaran Harga ..."></textarea>
                                    @error('subject') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Paragraf Pembuka <span class="text-rose-500">*</span></label>
                                <textarea wire:model="opening_paragraph" rows="3" class="input-clean w-full text-sm"></textarea>
                                @error('opening_paragraph') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <!-- Bagian 3: Rincian Item Penawaran -->
                        <div class="space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-200 pb-1.5">
                                <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">
                                    3. Rincian Penawaran Harga
                                </h3>

                                <div class="flex items-center gap-1.5 flex-wrap">
                                    @if($selectableUnits->isNotEmpty())
                                        <select wire:model="selected_unit_id" class="select-clean text-xs py-1 max-w-[190px]">
                                            <option value="">Ambil dari Unit...</option>
                                            @foreach($selectableUnits as $unit)
                                                <option value="{{ $unit->id }}">
                                                    {{ $unit->project?->name ? $unit->project->name . ' - ' : '' }}Unit {{ $unit->code }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <button
                                            type="button"
                                            wire:click="addUnitAsItem"
                                            class="px-2.5 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[11px] font-bold transition whitespace-nowrap"
                                        >
                                            + Unit
                                        </button>
                                    @endif

                                    <button
                                        type="button"
                                        wire:click="addItem"
                                        class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition whitespace-nowrap"
                                    >
                                        + Baris Manual
                                    </button>
                                </div>
                            </div>

                            @error('items') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror

                            <div class="space-y-2.5">
                                @foreach($items as $index => $item)
                                    <div
                                        wire:key="ol-item-{{ $index }}-{{ count($items) }}-{{ $item['unit_id'] ?? 'm' }}"
                                        class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/90 space-y-2.5"
                                    >
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="inline-flex items-center gap-1.5 text-xs font-extrabold text-slate-700">
                                                <span class="w-5 h-5 rounded-full bg-slate-800 text-white inline-flex items-center justify-center text-[10px]">{{ $index + 1 }}</span>
                                                <span>Item #{{ $index + 1 }}</span>
                                                @if(!empty($item['unit_id']))
                                                    <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-bold">Unit Sistem</span>
                                                @endif
                                            </span>

                                            @if(count($items) > 1)
                                                <button
                                                    type="button"
                                                    wire:click="removeItem({{ $index }})"
                                                    class="text-[11px] font-bold text-rose-600 hover:text-rose-700 px-2 py-0.5 rounded-lg hover:bg-rose-50 transition"
                                                >
                                                    Hapus
                                                </button>
                                            @endif
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                                            <div class="sm:col-span-12">
                                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Uraian Penawaran <span class="text-rose-500">*</span></label>
                                                <input
                                                    type="text"
                                                    wire:model="items.{{ $index }}.description"
                                                    class="input-clean w-full text-sm bg-white"
                                                    placeholder="Contoh: Tanah Pengembangan Perumahan / Kavling Blok A-01"
                                                >
                                                @error("items.{$index}.description") <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                            </div>

                                            <div
                                                class="sm:col-span-7"
                                                x-data="{
                                                    display: @js((string) ($item['price'] ?? '')),
                                                    formatNum(raw) {
                                                        const digits = String(raw ?? '').replace(/[^0-9]/g, '');
                                                        if (!digits) return '';
                                                        return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                                                    },
                                                    onInput(e) {
                                                        const input = e.target;
                                                        const start = input.selectionStart ?? input.value.length;
                                                        const digitsBefore = input.value.slice(0, start).replace(/[^0-9]/g, '').length;
                                                        const formatted = this.formatNum(input.value);
                                                        this.display = formatted;
                                                        input.value = formatted;

                                                        let pos = 0;
                                                        let seen = 0;
                                                        while (pos < formatted.length && seen < digitsBefore) {
                                                            if (/[0-9]/.test(formatted[pos])) seen++;
                                                            pos++;
                                                        }
                                                        input.setSelectionRange(pos, pos);
                                                        $wire.set('items.{{ $index }}.price', formatted, false);
                                                    },
                                                    syncNow() {
                                                        const formatted = this.formatNum(this.display);
                                                        this.display = formatted;
                                                        $wire.set('items.{{ $index }}.price', formatted, false);
                                                    }
                                                }"
                                                x-init="display = formatNum(display)"
                                            >
                                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Harga Penawaran (Rp) <span class="text-rose-500">*</span></label>
                                                <div class="relative">
                                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-extrabold text-slate-500 select-none">Rp</span>
                                                    <input
                                                        type="text"
                                                        inputmode="numeric"
                                                        autocomplete="off"
                                                        x-model="display"
                                                        @input="onInput($event)"
                                                        @blur="syncNow()"
                                                        @keydown.enter="syncNow()"
                                                        class="input-clean w-full text-sm font-mono font-bold bg-white pl-9 text-right"
                                                        placeholder="150.000.000"
                                                    >
                                                </div>
                                                @error("items.{$index}.price") <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                            </div>

                                            <div class="sm:col-span-5">
                                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Unit / Satuan</label>
                                                <input
                                                    type="text"
                                                    wire:model="items.{{ $index }}.unit_label"
                                                    class="input-clean w-full text-sm bg-white"
                                                    placeholder="1 Unit / 2.500 m²"
                                                >
                                                @error("items.{$index}.unit_label") <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                            </div>

                                            <div class="sm:col-span-12">
                                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Spesifikasi Tambahan (Opsional)</label>
                                                <input
                                                    type="text"
                                                    wire:model="items.{{ $index }}.specification"
                                                    class="input-clean w-full text-xs bg-white"
                                                    placeholder="Contoh: SHM, Luas 2.500 m², Akses Jalan Aspal 8 Meter"
                                                >
                                                @error("items.{$index}.specification") <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Ringkasan Total Live -->
                            <div class="rounded-2xl bg-slate-900 text-white p-3.5 space-y-2.5">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold block">Total Nilai Penawaran</span>
                                        <p class="text-lg font-extrabold font-mono text-emerald-400" x-text="formatRp(totalAmount())"></p>
                                    </div>
                                    <label class="inline-flex items-center gap-2 cursor-pointer bg-slate-800 border border-slate-700 px-3 py-1.5 rounded-xl shrink-0">
                                        <input type="checkbox" wire:model="show_total_row" class="rounded border-slate-500 text-emerald-500 focus:ring-emerald-500">
                                        <span class="text-[11px] font-semibold text-slate-200">Tampilkan Total di Surat</span>
                                    </label>
                                </div>
                                <p x-show="totalAmount() > 0" class="text-[11px] text-slate-300 italic" x-text="terbilangRupiah(totalAmount())"></p>
                            </div>
                        </div>

                        <!-- Bagian 4: Catatan & Penutup -->
                        <div class="space-y-3">
                            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200 pb-1.5">
                                4. Catatan &amp; Paragraf Penutup
                            </h3>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan / Ketentuan Penawaran (Opsional)</label>
                                <textarea wire:model="notes" rows="2" class="input-clean w-full text-sm" placeholder="Contoh: Penawaran berlaku selama 14 hari kerja sejak tanggal surat."></textarea>
                                @error('notes') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Paragraf Penutup <span class="text-rose-500">*</span></label>
                                <textarea wire:model="closing_paragraph" rows="3" class="input-clean w-full text-sm"></textarea>
                                @error('closing_paragraph') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Footer Tombol Simpan Sticky -->
                    <div class="px-4 sm:px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5 shrink-0">
                        <button
                            type="button"
                            wire:click="closeModal"
                            class="px-4 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold transition"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm transition inline-flex items-center justify-center gap-2 disabled:opacity-60"
                        >
                            <span wire:loading.remove wire:target="save">{{ $editingId ? 'Simpan Perubahan' : 'Simpan Surat Penawaran' }}</span>
                            <span wire:loading wire:target="save">Menyimpan...</span>
                        </button>
                    </div>
                </form>

                <!-- PANE KANAN: LIVE PREVIEW SURAT A4 -->
                <div
                    :class="mobileTab === 'preview' ? 'flex' : 'hidden lg:flex'"
                    class="w-full lg:w-[50%] xl:w-[51%] flex-col min-h-0 bg-slate-200/90"
                >
                    <!-- Mini Toolbar Preview -->
                    <div class="px-4 py-2.5 bg-slate-100 border-b border-slate-300/80 flex items-center justify-between gap-2 shrink-0">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                            <span class="text-xs font-extrabold text-slate-800 truncate">Pratinjau Langsung Surat (A4)</span>
                        </div>
                        <span class="text-[10px] font-semibold text-slate-500 bg-white border border-slate-200 px-2 py-0.5 rounded-full shrink-0">
                            Update Otomatis
                        </span>
                    </div>

                    <!-- Area Kertas A4 Scrollable -->
                    <div class="flex-1 overflow-y-auto p-3 sm:p-5">
                        <div class="mx-auto w-full max-w-[680px] bg-white shadow-xl border border-slate-300/90 rounded-xs overflow-hidden flex flex-col min-h-[860px] text-slate-800">
                            <!-- Isi Halaman Kertas -->
                            <div class="p-6 sm:p-8 flex-1 flex flex-col">
                                <!-- KOP SURAT PT. ATLANTIK PERKASA ABADI -->
                                <div class="flex items-center gap-3 pb-2">
                                    <div class="w-12 h-12 shrink-0">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 96" class="w-full h-full">
                                            <g fill="#6b3f8a">
                                                <path d="M8 58 C18 46, 30 33, 46 13 C50 9, 53 7, 56 6 C41 28, 28 45, 16 61 Z"/>
                                                <path d="M13 70 C25 54, 40 37, 58 15 C62 11, 65 9, 68 8 C52 32, 36 52, 22 72 Z"/>
                                                <path d="M21 81 C35 63, 52 44, 71 20 C75 16, 78 14, 81 13 C63 39, 46 61, 30 82 Z"/>
                                                <path d="M33 88 C47 71, 64 53, 83 30 C86 26, 89 24, 92 23 C75 48, 58 68, 42 88 Z"/>
                                            </g>
                                        </svg>
                                    </div>
                                    <div class="flex-1 text-center">
                                        <div class="text-lg sm:text-[21px] font-extrabold tracking-wide uppercase leading-tight" style="color: #6b3f8a;">
                                            {{ \App\Models\OfferLetter::DEFAULT_COMPANY_NAME }}
                                        </div>
                                        <div class="text-[11px] font-bold tracking-wider uppercase mt-0.5" style="color: #6b3f8a;">
                                            {{ \App\Models\OfferLetter::DEFAULT_COMPANY_TAGLINE }}
                                        </div>
                                        <div class="text-[9.5px] font-bold mt-0.5" style="color: #6b3f8a;">
                                            {{ \App\Models\OfferLetter::DEFAULT_COMPANY_CONTACT }}
                                        </div>
                                    </div>
                                </div>
                                <div style="border-top: 2.5px solid #6b3f8a;" class="mb-0.5"></div>
                                <div style="border-top: 1px solid #6b3f8a;" class="mb-4"></div>

                                <!-- JUDUL SURAT & KATEGORI -->
                                <div class="flex items-center justify-between gap-3 mb-4">
                                    <span
                                        class="inline-block text-[9px] font-extrabold uppercase tracking-wider px-2.5 py-1 rounded"
                                        style="color: #6b3f8a; background-color: #f5f0fa; border: 1px solid #d8c5e8;"
                                        x-text="categoryLabel($wire.category)"
                                    ></span>
                                    <div
                                        class="text-base sm:text-lg font-extrabold text-slate-900 uppercase tracking-wider text-right leading-tight"
                                        x-text="($wire.document_title || 'PENAWARAN HARGA')"
                                    ></div>
                                </div>

                                <!-- KONTEN 2 KOLOM EDITORIAL -->
                                <div class="grid grid-cols-12 gap-4 flex-1 text-[10.5px] leading-relaxed">
                                    <!-- Kolom Kiri Meta (3.5/12 -> col-span-4) -->
                                    <div class="col-span-4 pr-2 space-y-2.5 text-slate-700">
                                        <div>
                                            <div class="text-slate-600">Kepada Yth.</div>
                                            <div
                                                class="font-bold text-slate-900 text-[11px] break-words"
                                                :class="!$wire.recipient_name ? 'italic text-slate-400 font-normal' : ''"
                                                x-text="$wire.recipient_name || '[Nama Penerima]'"
                                            ></div>
                                            <div x-show="$wire.recipient_title" class="font-bold text-slate-700 text-[10px] break-words" x-text="$wire.recipient_title"></div>
                                            <div x-show="$wire.recipient_address" class="text-slate-600 text-[9.5px] mt-1 whitespace-pre-line break-words" x-text="$wire.recipient_address"></div>
                                        </div>

                                        <div style="border-top: 2px solid #8a56ac;" class="w-3/4"></div>

                                        <div>
                                            <div class="text-[8.5px] font-bold uppercase tracking-wider text-slate-500">Tanggal Surat</div>
                                            <div class="text-slate-900 text-[10px]" x-text="($wire.letter_city || 'Pekanbaru') + ', ' + formatIdDate($wire.letter_date)"></div>
                                        </div>

                                        <div style="border-top: 2px solid #8a56ac;" class="w-3/4"></div>

                                        <div>
                                            <div class="text-[8.5px] font-bold uppercase tracking-wider text-slate-500">Nomor</div>
                                            <div class="font-mono font-bold text-[9.5px] break-all" style="color: #6b3f8a;" x-text="$wire.letter_number || 'Otomatis'"></div>
                                        </div>

                                        <div>
                                            <div class="text-[8.5px] font-bold uppercase tracking-wider text-slate-500">Lampiran</div>
                                            <div class="text-slate-900 text-[10px] break-words" x-text="$wire.attachment || '-'"></div>
                                        </div>

                                        <div>
                                            <div class="text-[8.5px] font-bold uppercase tracking-wider text-slate-500">Perihal</div>
                                            <div class="font-bold text-slate-900 text-[10px] break-words" x-text="$wire.subject || '-'"></div>
                                        </div>
                                    </div>

                                    <!-- Kolom Kanan Konten Utama (col-span-8) -->
                                    <div class="col-span-8 space-y-2.5 text-slate-800">
                                        <p class="font-bold text-slate-900">Dengan hormat,</p>

                                        <p class="text-justify whitespace-pre-line break-words" x-text="$wire.opening_paragraph || ''"></p>

                                        <!-- Tabel Rincian Penawaran -->
                                        <div class="overflow-x-auto">
                                            <table class="w-full border-collapse text-[10px]">
                                                <thead>
                                                    <tr style="background-color: #2f3136;" class="text-white">
                                                        <th class="py-1.5 px-2 text-center font-bold w-7">No</th>
                                                        <th class="py-1.5 px-2 text-left font-bold">Uraian Penawaran</th>
                                                        <th class="py-1.5 px-2 text-right font-bold whitespace-nowrap">Harga</th>
                                                        <th class="py-1.5 px-2 text-center font-bold whitespace-nowrap">Unit</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <template x-for="(item, idx) in ($wire.items || [])" :key="idx">
                                                        <tr class="border-b border-slate-200">
                                                            <td class="py-1.5 px-2 text-center text-slate-600 align-top" x-text="idx + 1"></td>
                                                            <td class="py-1.5 px-2 align-top">
                                                                <div
                                                                    class="font-bold text-slate-900 break-words"
                                                                    :class="!item.description ? 'italic text-slate-400 font-normal' : ''"
                                                                    x-text="item.description || '[Uraian item penawaran]'"
                                                                ></div>
                                                                <div x-show="item.specification" class="text-[9px] text-slate-500 mt-0.5 break-words" x-text="item.specification"></div>
                                                            </td>
                                                            <td class="py-1.5 px-2 text-right font-bold text-slate-900 whitespace-nowrap align-top" x-text="formatRp(parseAmount(item.price))"></td>
                                                            <td class="py-1.5 px-2 text-center text-slate-700 whitespace-nowrap align-top" x-text="item.unit_label || '-'"></td>
                                                        </tr>
                                                    </template>

                                                    <tr x-show="$wire.show_total_row" style="background-color: #f5f0fa; border-top: 1.5px solid #6b3f8a; border-bottom: 1.5px solid #6b3f8a; color: #4c2368;" class="font-bold">
                                                        <td colspan="2" class="py-1.5 px-2 text-center uppercase text-[9.5px]">Total Nilai Penawaran</td>
                                                        <td class="py-1.5 px-2 text-right whitespace-nowrap" x-text="formatRp(totalAmount())"></td>
                                                        <td class="py-1.5 px-2 text-center whitespace-nowrap" x-text="(($wire.items || []).length) + ' Item'"></td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>

                                        <!-- Box Terbilang -->
                                        <div
                                            x-show="$wire.show_total_row && totalAmount() > 0"
                                            class="rounded px-2.5 py-1.5 text-[9.5px] italic"
                                            style="background-color: #faf7fd; border: 1px dashed #8a56ac; color: #3b1c52;"
                                        >
                                            <strong class="not-italic">Terbilang:</strong>
                                            <span x-text="terbilangRupiah(totalAmount())"></span>
                                        </div>

                                        <!-- Box Catatan -->
                                        <div
                                            x-show="$wire.notes && String($wire.notes).trim() !== ''"
                                            class="rounded px-2.5 py-1.5 text-[9.5px] bg-slate-50 border border-slate-200 text-slate-600"
                                        >
                                            <strong class="text-slate-800 block">Catatan / Ketentuan Penawaran:</strong>
                                            <span class="whitespace-pre-line break-words" x-text="$wire.notes"></span>
                                        </div>

                                        <!-- Paragraf Penutup -->
                                        <p class="text-justify whitespace-pre-line break-words" x-text="$wire.closing_paragraph || ''"></p>

                                        <!-- Blok Tanda Tangan Digital berbasis Barcode QR -->
                                        <div class="pt-2 space-y-1.5">
                                            <div>Hormat kami,</div>

                                            <div class="flex items-center gap-2.5 py-1">
                                                <div class="w-14 h-14 p-1 bg-white border border-slate-300 rounded-md shrink-0 flex items-center justify-center">
                                                    <svg viewBox="0 0 29 29" class="w-full h-full text-slate-900" fill="currentColor" aria-hidden="true">
                                                        <path d="M1 1h7v7H1V1zm1 1v5h5V2H2zm1 1h3v3H3V3zm18-2h7v7h-7V1zm1 1v5h5V2h-5zm1 1h3v3h-3V3zM1 21h7v7H1v-7zm1 1v5h5v-5H2zm1 1h3v3H3v-3zm8-22h2v2h-2V1zm4 0h2v2h-2V1zm-2 2h2v2h-2V3zm-2 2h2v2h-2V5zm4 0h3v2h-3V5zm-6 4h2v2H9V9zm4 0h2v3h-2V9zm4 0h2v2h-2V9zM1 11h3v2H1v-2zm4 0h2v3H5v-3zm6 2h2v2h-2v-2zm6 0h3v2h-3v-2zm5 0h2v2h-2v-2zm3 0h3v2h-3v-2zM1 15h2v2H1v-2zm3 0h3v2H4v-2zm5 0h2v2H9v-2zm4 0h3v2h-3v-2zm5 0h2v3h-2v-3zm4 0h2v2h-2v-2zm3 0h3v2h-3v-2zM1 18h4v2H1v-2zm6 0h2v2H7v-2zm4 0h2v2h-2v-2zm4 0h2v2h-2v-2zm6 0h3v2h-3v-2zm5 0h2v2h-2v-2zM10 21h2v2h-2v-2zm3 0h3v2h-3v-2zm5 0h2v2h-2v-2zm4 0h2v2h-2v-2zm3 0h3v2h-3v-2zM10 24h3v4h-3v-4zm5 0h2v2h-2v-2zm3 1h3v3h-3v-3zm5-1h2v4h-2v-4zm3 2h2v2h-2v-2z"/>
                                                    </svg>
                                                </div>
                                                <div class="space-y-0.5">
                                                    <span class="inline-block px-1.5 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[8.5px] font-extrabold uppercase tracking-wider">
                                                        Ditandatangani Secara Digital
                                                    </span>
                                                    <p class="text-[9px] text-slate-500 leading-snug">
                                                        Pindai barcode QR ini untuk memverifikasi keaslian &amp; keabsahan surat pada server resmi.
                                                    </p>
                                                </div>
                                            </div>

                                            <div>
                                                <div class="font-extrabold uppercase underline text-slate-900 text-[10.5px]" x-text="String($wire.signer_name || '').toUpperCase()"></div>
                                                <div class="font-bold text-slate-700 text-[10px]" x-text="signerShortTitle()"></div>
                                                <div class="font-bold text-[9.5px]" style="color: #6b3f8a;">{{ \App\Models\OfferLetter::DEFAULT_COMPANY_NAME }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Bottom Dark Corporate Strip -->
                            <div class="flex items-stretch text-[8.5px] text-slate-200" style="background-color: #2f3136;">
                                <div class="flex-1 px-4 py-2.5 flex items-center justify-between gap-2">
                                    <span class="truncate">{{ \App\Models\OfferLetter::DEFAULT_COMPANY_ADDRESS }}</span>
                                    <span class="whitespace-nowrap">Telp / WA: {{ \App\Models\OfferLetter::DEFAULT_COMPANY_PHONE }}</span>
                                    <span class="font-mono text-slate-300 whitespace-nowrap" x-text="$wire.letter_number || 'Otomatis'"></span>
                                </div>
                                <div class="w-10 shrink-0" style="background-color: #6b3f8a;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
