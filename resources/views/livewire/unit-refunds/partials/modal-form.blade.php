@if($showModal)
    <div
        x-data="{
            mobileTab: 'form',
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
            paidAmount() {
                return this.parseAmount($wire.total_paid_amount);
            },
            deductionAmount() {
                return this.parseAmount($wire.deduction_amount);
            },
            netRefundAmount() {
                return Math.max(0, this.paidAmount() - this.deductionAmount());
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
                if (!pos) return 'Admin / Manajemen';
                const cleaned = pos.replace(/\s+PT\.?\s+ATLANTIK\s+PERKASA\s+ABADI.*$/i, '').trim();
                return cleaned || pos;
            },
            applyEstimatedPreset(workingDays, label) {
                const base = $wire.refund_date ? new Date($wire.refund_date + 'T00:00:00') : new Date();
                let added = 0;
                const target = new Date(base);
                while (added < workingDays) {
                    target.setDate(target.getDate() + 1);
                    const day = target.getDay();
                    if (day !== 0 && day !== 6) added++;
                }
                const iso = target.getFullYear() + '-' + String(target.getMonth() + 1).padStart(2, '0') + '-' + String(target.getDate()).padStart(2, '0');
                $wire.set('estimated_refund_date', iso, false);
                $wire.set('estimated_refund_note', label, false);
            },
            estimatedRefundSummary() {
                const d = $wire.estimated_refund_date ? this.formatIdDate($wire.estimated_refund_date) : '';
                const n = String($wire.estimated_refund_note ?? '').trim();
                if (d && n) return d + ' (' + n + ')';
                return d || n;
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
                            {{ $editingId ? 'Edit Surat Refund Unit' : 'Proses Refund Unit & Terbitkan Surat Refund' }}
                        </h2>
                        <span class="px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-300 border border-rose-500/40 text-[10px] font-bold">
                            No. Surat Otomatis
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-0.5 truncate">
                        Saat disimpan, status unit otomatis kembali Tersedia, booking/cicilan aktif ditandai refund/dibatalkan, dan Surat Refund PDF siap dicetak.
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

            <!-- Mobile / Tablet Tab Switcher -->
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

            <!-- Split Body -->
            <div class="flex-1 flex flex-col lg:flex-row min-h-0 overflow-hidden">
                <!-- PANE KIRI: FORM INPUT -->
                <form
                    wire:submit="save"
                    :class="mobileTab === 'form' ? 'flex' : 'hidden lg:flex'"
                    class="w-full lg:w-[50%] xl:w-[49%] flex-col min-h-0 border-r border-slate-200 bg-white"
                >
                    <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-5">
                        <!-- Info Penandatangan & Nomor Surat Otomatis -->
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                            <div class="sm:col-span-7 rounded-2xl bg-indigo-50/75 border border-indigo-200/80 p-3.5 flex items-center justify-between gap-2.5">
                                <div class="min-w-0">
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-700 block">Penerbit Surat (QR Digital)</span>
                                    <p class="text-xs font-extrabold text-slate-900 truncate mt-0.5">{{ $signer_name }}</p>
                                    <p class="text-[11px] text-slate-600 truncate">{{ $signer_position }}</p>
                                </div>
                                <div class="flex flex-col gap-1 shrink-0">
                                    @if(auth()->user()?->isFounder())
                                        <a
                                            href="{{ route('profile.index') }}"
                                            wire:navigate
                                            class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-bold text-center transition"
                                        >
                                            Profil
                                        </a>
                                    @endif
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
                                <p class="text-xs font-mono font-extrabold text-indigo-800 mt-1 break-all" x-text="$wire.refund_number || 'Otomatis'"></p>
                                <span class="text-[10px] text-slate-500 mt-0.5">Urut seluruh surat tahun ini</span>
                            </div>
                        </div>

                        <!-- Bagian 1: Pilih Unit & Tanggal -->
                        <div class="space-y-3">
                            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200 pb-1.5">
                                1. Unit Properti &amp; Tanggal Refund
                            </h3>

                            @if(!$editingId)
                                @php
                                    $unitOptions = is_array($refundableUnitOptions ?? null) ? $refundableUnitOptions : [];
                                @endphp
                                <div
                                    wire:key="searchable-refund-unit-{{ count($unitOptions) }}-{{ $unit_id ?: 'none' }}"
                                    x-data="{
                                        open: false,
                                        query: '',
                                        options: @js($unitOptions),
                                        get filtered() {
                                            const q = this.query.trim().toLowerCase();
                                            if (!q) return this.options.slice(0, 40);
                                            return this.options.filter(o => o.search_text.includes(q)).slice(0, 40);
                                        },
                                        pick(item) {
                                            this.open = false;
                                            this.query = '';
                                            $wire.selectRefundUnit(item.id);
                                        }
                                    }"
                                    @click.outside="open = false"
                                    class="relative"
                                >
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Cari &amp; Pilih Unit yang Akan Direfund <span class="text-rose-500">*</span></label>

                                    @if($unit_id && $selected_unit_code)
                                        <div class="rounded-xl bg-indigo-50/80 border border-indigo-200 px-3.5 py-2.5 flex items-center justify-between gap-2">
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="font-mono font-extrabold text-xs text-indigo-900">Unit {{ $selected_unit_code }}</span>
                                                    <span class="text-xs font-semibold text-slate-700 truncate">{{ $selected_project_name }}</span>
                                                    <span class="px-1.5 py-0.5 rounded bg-white border border-indigo-200 text-[10px] font-bold text-indigo-700">{{ $selected_unit_status_label }}</span>
                                                </div>
                                                <p class="text-[11px] text-slate-600 truncate mt-0.5">Pembeli: <strong class="text-slate-800">{{ $buyer_name ?: '-' }}</strong></p>
                                            </div>
                                            <button
                                                type="button"
                                                wire:click="clearSelectedUnit"
                                                class="px-2.5 py-1 rounded-lg bg-white hover:bg-rose-50 text-slate-700 hover:text-rose-700 border border-slate-200 text-[11px] font-bold transition shrink-0"
                                            >
                                                Ganti Unit
                                            </button>
                                        </div>
                                    @else
                                        <div class="relative">
                                            <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none z-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                            <input
                                                type="text"
                                                x-model="query"
                                                @focus="open = true"
                                                @input="open = true"
                                                @keydown.escape.stop="open = false"
                                                @keydown.enter.prevent="if (filtered.length > 0) pick(filtered[0])"
                                                class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-9 py-2 text-sm text-slate-800 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition-all placeholder:text-slate-400"
                                                placeholder="Ketik kode unit, nama proyek, pembeli, atau status..."
                                                autocomplete="off"
                                            >
                                            <button
                                                type="button"
                                                x-show="query.length > 0"
                                                @click="query = ''; open = true"
                                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 p-1"
                                                title="Bersihkan pencarian"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                            </button>
                                        </div>

                                        <div
                                            x-show="open"
                                            x-transition.opacity.duration.120ms
                                            class="absolute z-30 left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-2xl shadow-xl max-h-60 overflow-y-auto divide-y divide-slate-100"
                                        >
                                            <template x-for="item in filtered" :key="item.id">
                                                <button
                                                    type="button"
                                                    @click="pick(item)"
                                                    class="w-full text-left px-3.5 py-2.5 hover:bg-indigo-50/70 transition flex items-center justify-between gap-2"
                                                >
                                                    <div class="min-w-0">
                                                        <div class="flex items-center gap-1.5 flex-wrap">
                                                            <span class="font-mono font-extrabold text-xs text-slate-900" x-text="'Unit ' + item.code"></span>
                                                            <span class="text-xs text-slate-600 truncate" x-text="item.project_name"></span>
                                                        </div>
                                                        <p class="text-[11px] text-slate-500 truncate mt-0.5" x-text="'Pembeli: ' + item.buyer_name"></p>
                                                    </div>
                                                    <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold shrink-0" x-text="item.status_label"></span>
                                                </button>
                                            </template>

                                            <div x-show="filtered.length === 0" class="px-4 py-4 text-center text-xs text-slate-500">
                                                <span x-show="options.length === 0">Saat ini belum ada unit berstatus Booked / Disetujui / Terjual yang dapat direfund.</span>
                                                <span x-show="options.length > 0">Unit tidak ditemukan untuk pencarian "<strong x-text="query"></strong>".</span>
                                            </div>
                                        </div>
                                    @endif

                                    @if(empty($unitOptions))
                                        <p class="text-[11px] text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2 mt-2">
                                            Saat ini belum ada unit berstatus Booked / Disetujui / Terjual yang dapat direfund.
                                        </p>
                                    @endif
                                    @error('unit_id') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            @else
                                <div class="rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-xs">
                                    <span class="text-slate-500 font-semibold">Unit Terkait:</span>
                                    <strong class="text-slate-900 ml-1">{{ $selected_project_name }} - Unit {{ $selected_unit_code }}</strong>
                                    <span class="text-slate-500 ml-1">({{ $selected_unit_status_label }} &rarr; Tersedia)</span>
                                </div>
                            @endif

                            @if($detected_payment_summary)
                                <div class="rounded-xl bg-blue-50 border border-blue-200 px-3 py-2 text-[11px] text-blue-800 font-semibold">
                                    {{ $detected_payment_summary }}
                                </div>
                            @endif

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Kota Penerbitan <span class="text-rose-500">*</span></label>
                                    <input type="text" wire:model="letter_city" class="input-clean w-full text-sm" placeholder="Pekanbaru">
                                    @error('letter_city') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Refund <span class="text-rose-500">*</span></label>
                                    <input type="date" wire:model.live="refund_date" class="input-clean w-full text-sm">
                                    @error('refund_date') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <!-- Estimasi Pengembalian Dana -->
                            <div class="rounded-2xl bg-amber-50/70 border border-amber-200/80 p-3.5 space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-amber-900">Estimasi Pengembalian Dana</span>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <button type="button" @click="applyEstimatedPreset(7, 'Maksimal 7 hari kerja')" class="px-2 py-0.5 rounded-lg bg-white hover:bg-amber-100 text-amber-800 border border-amber-200 text-[10px] font-bold transition">7 Hari Kerja</button>
                                        <button type="button" @click="applyEstimatedPreset(14, 'Maksimal 14 hari kerja')" class="px-2 py-0.5 rounded-lg bg-white hover:bg-amber-100 text-amber-800 border border-amber-200 text-[10px] font-bold transition">14 Hari Kerja</button>
                                        <button type="button" @click="applyEstimatedPreset(30, 'Maksimal 30 hari kerja')" class="px-2 py-0.5 rounded-lg bg-white hover:bg-amber-100 text-amber-800 border border-amber-200 text-[10px] font-bold transition">30 Hari Kerja</button>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Estimasi Pencairan</label>
                                        <input type="date" wire:model="estimated_refund_date" class="input-clean bg-white w-full text-sm">
                                        @error('estimated_refund_date') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan Estimasi</label>
                                        <input type="text" wire:model="estimated_refund_note" class="input-clean bg-white w-full text-sm" placeholder="Contoh: Maksimal 14 hari kerja">
                                        @error('estimated_refund_note') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Bagian 2: Data Konsumen -->
                        <div class="space-y-3">
                            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200 pb-1.5">
                                2. Data Konsumen Penerima Refund
                            </h3>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Konsumen <span class="text-rose-500">*</span></label>
                                    <input type="text" wire:model="buyer_name" class="input-clean w-full text-sm" placeholder="Nama lengkap pembeli">
                                    @error('buyer_name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">No. HP / WhatsApp</label>
                                    <input type="text" wire:model="buyer_phone" class="input-clean w-full text-sm" placeholder="08xxxxxxxxxx">
                                    @error('buyer_phone') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">NIK / No. KTP (Opsional)</label>
                                    <input type="text" wire:model="buyer_nik" class="input-clean w-full text-sm font-mono" placeholder="1471xxxxxxxxxxxx">
                                    @error('buyer_nik') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Konsumen (Opsional)</label>
                                    <input type="text" wire:model="buyer_address" class="input-clean w-full text-sm" placeholder="Alamat lengkap konsumen">
                                    @error('buyer_address') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Bagian 3: Perhitungan Dana Refund -->
                        <div class="space-y-3">
                            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200 pb-1.5">
                                3. Rincian Dana &amp; Metode Pengembalian
                            </h3>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <!-- Total Dana Masuk -->
                                <div
                                    wire:key="refund-paid-{{ $unit_id }}-{{ $editingId ?? 'new' }}"
                                    x-data="{
                                        display: @js((string) $total_paid_amount),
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
                                            $wire.set('total_paid_amount', formatted, false);
                                        },
                                        syncNow() {
                                            const formatted = this.formatNum(this.display);
                                            this.display = formatted;
                                            $wire.set('total_paid_amount', formatted, false);
                                        }
                                    }"
                                    x-init="display = formatNum(display)"
                                >
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Total Pembayaran Masuk (Rp) <span class="text-rose-500">*</span></label>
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
                                            class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-3.5 py-2 text-sm font-mono font-bold text-slate-800 text-right focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition-all placeholder:text-slate-400"
                                            placeholder="50.000.000"
                                        >
                                    </div>
                                    @error('total_paid_amount') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <!-- Potongan Administrasi -->
                                <div
                                    wire:key="refund-deduction-{{ $unit_id }}-{{ $editingId ?? 'new' }}"
                                    x-data="{
                                        display: @js((string) $deduction_amount),
                                        formatNum(raw) {
                                            const digits = String(raw ?? '').replace(/[^0-9]/g, '');
                                            if (!digits) return '0';
                                            return digits.replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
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
                                            $wire.set('deduction_amount', formatted, false);
                                        },
                                        syncNow() {
                                            const formatted = this.formatNum(this.display);
                                            this.display = formatted;
                                            $wire.set('deduction_amount', formatted, false);
                                        }
                                    }"
                                    x-init="display = formatNum(display)"
                                >
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Potongan Biaya Admin (Rp)</label>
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
                                            class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-3.5 py-2 text-sm font-mono font-bold text-slate-800 text-right focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition-all placeholder:text-slate-400"
                                            placeholder="0"
                                        >
                                    </div>
                                    @error('deduction_amount') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <!-- Summary Total Dana Refund -->
                            <div class="rounded-2xl bg-slate-900 text-white p-3.5 space-y-2">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold block">Total Dana Dikembalikan (Refund Bersih)</span>
                                        <p class="text-lg font-extrabold font-mono text-rose-400" x-text="formatRp(netRefundAmount())"></p>
                                    </div>
                                    <label class="inline-flex items-center gap-2 cursor-pointer bg-slate-800 border border-slate-700 px-3 py-1.5 rounded-xl shrink-0">
                                        <input type="checkbox" wire:model="record_cashflow" class="rounded border-slate-500 text-emerald-500 focus:ring-emerald-500">
                                        <span class="text-[11px] font-semibold text-slate-200">Catat Kas Keluar di Arus Kas</span>
                                    </label>
                                </div>
                                <p x-show="netRefundAmount() > 0" class="text-[11px] text-slate-300 italic" x-text="terbilangRupiah(netRefundAmount())"></p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Metode Pengembalian <span class="text-rose-500">*</span></label>
                                    <select wire:model="refund_method" class="select-clean w-full text-sm">
                                        @foreach($refundMethods as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div x-show="$wire.refund_method === 'Transfer Bank'">
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Bank Tujuan</label>
                                    <input type="text" wire:model="bank_name" class="input-clean w-full text-sm" placeholder="Contoh: BCA / Mandiri / BRI / BSI">
                                </div>

                                <div x-show="$wire.refund_method === 'Transfer Bank'">
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Rekening Tujuan</label>
                                    <input type="text" wire:model="account_number" class="input-clean w-full text-sm font-mono" placeholder="1234567890">
                                </div>

                                <div x-show="$wire.refund_method === 'Transfer Bank'">
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Atas Nama Rekening</label>
                                    <input type="text" wire:model="account_holder" class="input-clean w-full text-sm" placeholder="Nama pemilik rekening">
                                </div>
                            </div>
                        </div>

                        <!-- Bagian 4: Alasan & Ketentuan -->
                        <div class="space-y-3">
                            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200 pb-1.5">
                                4. Alasan Pembatalan &amp; Ketentuan Surat
                            </h3>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Pembatalan / Refund <span class="text-rose-500">*</span></label>
                                <textarea wire:model="reason" rows="2" class="input-clean w-full text-sm" placeholder="Contoh: Pembatalan pembelian atas permintaan konsumen karena kendala pembiayaan pribadi."></textarea>
                                @error('reason') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Pernyataan / Ketentuan Surat Refund</label>
                                <textarea wire:model="notes" rows="3" class="input-clean w-full text-sm"></textarea>
                                @error('notes') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Footer Tombol Simpan -->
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
                            class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold shadow-sm transition inline-flex items-center justify-center gap-2 disabled:opacity-60"
                        >
                            <span wire:loading.remove wire:target="save">{{ $editingId ? 'Simpan Perubahan' : 'Proses Refund & Terbitkan Surat' }}</span>
                            <span wire:loading wire:target="save">Memproses...</span>
                        </button>
                    </div>
                </form>

                <!-- PANE KANAN: LIVE PREVIEW SURAT REFUND (A4) -->
                <div
                    :class="mobileTab === 'preview' ? 'flex' : 'hidden lg:flex'"
                    class="w-full lg:w-[50%] xl:w-[51%] flex-col min-h-0 bg-slate-200/90"
                >
                    <div class="px-4 py-2.5 bg-slate-100 border-b border-slate-300/80 flex items-center justify-between gap-2 shrink-0">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span>
                            <span class="text-xs font-extrabold text-slate-800 truncate">Pratinjau Langsung Surat Refund (A4)</span>
                        </div>
                        <span class="text-[10px] font-semibold text-slate-500 bg-white border border-slate-200 px-2 py-0.5 rounded-full shrink-0">
                            Update Otomatis
                        </span>
                    </div>

                    <div class="flex-1 overflow-y-auto p-3 sm:p-5">
                        <div class="mx-auto w-full max-w-[680px] bg-white shadow-xl border border-slate-300/90 rounded-xs overflow-hidden flex flex-col min-h-[860px] text-slate-800">
                            <div class="p-6 sm:p-8 flex-1 flex flex-col text-[10.5px] leading-relaxed">
                                <!-- KOP SURAT -->
                                <div class="flex items-center gap-3 pb-2">
                                    <div class="w-11 h-11 shrink-0">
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
                                        <div class="text-lg sm:text-[20px] font-extrabold tracking-wide uppercase leading-tight" style="color: #6b3f8a;">
                                            {{ \App\Models\UnitRefund::DEFAULT_COMPANY_NAME }}
                                        </div>
                                        <div class="text-[10.5px] font-bold tracking-wider uppercase mt-0.5" style="color: #6b3f8a;">
                                            {{ \App\Models\UnitRefund::DEFAULT_COMPANY_TAGLINE }}
                                        </div>
                                    </div>
                                </div>
                                <div style="border-top: 2.5px solid #6b3f8a;" class="mb-0.5"></div>
                                <div style="border-top: 1px solid #6b3f8a;" class="mb-4"></div>

                                <!-- JUDUL SURAT -->
                                <div class="text-center mb-3.5">
                                    <span class="inline-block text-[8.5px] font-extrabold uppercase tracking-wider px-2.5 py-0.5 rounded bg-rose-50 text-rose-800 border border-rose-200 mb-1">
                                        Berita Acara Pembatalan &amp; Refund Unit
                                    </span>
                                    <h3 class="text-sm sm:text-[15px] font-extrabold text-slate-900 uppercase tracking-wide">
                                        SURAT PEMBATALAN &amp; PENGEMBALIAN DANA (REFUND)
                                    </h3>
                                    <div class="font-mono font-bold text-[10px] mt-0.5" style="color: #6b3f8a;">
                                        Nomor: <span x-text="$wire.refund_number || 'Otomatis'"></span>
                                    </div>
                                    <div class="text-[9.5px] text-slate-500 mt-0.5" x-text="($wire.letter_city || 'Pekanbaru') + ', ' + formatIdDate($wire.refund_date)"></div>
                                </div>

                                <p class="text-justify mb-3">
                                    Manajemen <strong>{{ \App\Models\UnitRefund::DEFAULT_COMPANY_NAME }}</strong> menerbitkan Surat Pembatalan &amp; Pengembalian Dana (Refund) sebagai bukti resmi pembatalan unit properti serta pengembalian dana kepada pihak konsumen dengan rincian berikut:
                                </p>

                                <!-- 2 KOLOM DATA UNIT & KONSUMEN -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                                    <div class="border border-slate-300 rounded-md p-2.5 bg-slate-50/80 space-y-1 text-[9.5px]">
                                        <div class="text-[8.5px] font-extrabold uppercase tracking-wider border-b border-slate-200 pb-1 mb-1" style="color: #6b3f8a;">
                                            Data Unit Properti
                                        </div>
                                        <div class="flex justify-between gap-2"><span class="text-slate-500">Proyek</span><strong class="text-slate-900 text-right" x-text="$wire.selected_project_name || '[Pilih Unit]'"></strong></div>
                                        <div class="flex justify-between gap-2"><span class="text-slate-500">Kode Unit</span><strong class="text-slate-900 text-right" x-text="$wire.selected_unit_code ? 'Unit ' + $wire.selected_unit_code : '-'"></strong></div>
                                        <div class="flex justify-between gap-2"><span class="text-slate-500">Kategori / Tipe</span><strong class="text-slate-900 text-right" x-text="($wire.selected_unit_category || '-') + ($wire.selected_unit_type ? ' (' + $wire.selected_unit_type + ')' : '')"></strong></div>
                                        <div class="flex justify-between gap-2"><span class="text-slate-500">Status</span><strong class="text-slate-900 text-right" x-text="($wire.selected_unit_status_label || '-') + ' → Tersedia'"></strong></div>
                                    </div>

                                    <div class="border border-slate-300 rounded-md p-2.5 bg-slate-50/80 space-y-1 text-[9.5px]">
                                        <div class="text-[8.5px] font-extrabold uppercase tracking-wider border-b border-slate-200 pb-1 mb-1" style="color: #6b3f8a;">
                                            Data Konsumen Penerima
                                        </div>
                                        <div class="flex justify-between gap-2"><span class="text-slate-500">Nama</span><strong class="text-slate-900 text-right break-words" x-text="$wire.buyer_name || '[Nama Konsumen]'"></strong></div>
                                        <div x-show="$wire.buyer_nik" class="flex justify-between gap-2"><span class="text-slate-500">NIK</span><strong class="font-mono text-slate-900 text-right" x-text="$wire.buyer_nik"></strong></div>
                                        <div class="flex justify-between gap-2"><span class="text-slate-500">Telepon</span><strong class="text-slate-900 text-right" x-text="$wire.buyer_phone || '-'"></strong></div>
                                        <div class="flex justify-between gap-2"><span class="text-slate-500">Alamat</span><span class="text-slate-700 text-right break-words" x-text="$wire.buyer_address || '-'"></span></div>
                                    </div>
                                </div>

                                <!-- TABEL PERHITUNGAN DANA -->
                                <table class="w-full border-collapse text-[10px] mb-2">
                                    <thead>
                                        <tr style="background-color: #2f3136;" class="text-white">
                                            <th class="py-1.5 px-2.5 text-left font-bold">Keterangan Komponen Dana</th>
                                            <th class="py-1.5 px-2.5 text-right font-bold whitespace-nowrap">Nominal (Rp)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr class="border-b border-slate-200">
                                            <td class="py-1.5 px-2.5">Total Pembayaran Konsumen Masuk (Booking / DP / Cicilan)</td>
                                            <td class="py-1.5 px-2.5 text-right font-bold whitespace-nowrap" x-text="formatRp(paidAmount())"></td>
                                        </tr>
                                        <tr class="border-b border-slate-200">
                                            <td class="py-1.5 px-2.5">Potongan Biaya Administrasi / Pembatalan</td>
                                            <td class="py-1.5 px-2.5 text-right font-bold text-rose-700 whitespace-nowrap" x-text="'- ' + formatRp(deductionAmount())"></td>
                                        </tr>
                                        <tr style="background-color: #f5f0fa; border-top: 1.5px solid #6b3f8a; border-bottom: 1.5px solid #6b3f8a; color: #4c2368;" class="font-bold">
                                            <td class="py-1.5 px-2.5 uppercase">Total Dana Dikembalikan (Refund Bersih)</td>
                                            <td class="py-1.5 px-2.5 text-right whitespace-nowrap" x-text="formatRp(netRefundAmount())"></td>
                                        </tr>
                                    </tbody>
                                </table>

                                <!-- TERBILANG -->
                                <div
                                    x-show="netRefundAmount() > 0"
                                    class="rounded px-2.5 py-1.5 text-[9.5px] italic mb-2.5"
                                    style="background-color: #faf7fd; border: 1px dashed #8a56ac; color: #3b1c52;"
                                >
                                    <strong class="not-italic">Terbilang:</strong>
                                    <span x-text="terbilangRupiah(netRefundAmount())"></span>
                                </div>

                                <!-- METODE & ALASAN -->
                                <div class="rounded border border-slate-200 bg-slate-50 px-2.5 py-2 text-[9.5px] space-y-1 mb-2.5">
                                    <div>
                                        <strong>Metode Pengembalian:</strong>
                                        <span x-text="$wire.refund_method"></span>
                                        <span x-show="$wire.refund_method === 'Transfer Bank' && ($wire.bank_name || $wire.account_number)">
                                            —
                                            <span x-text="$wire.bank_name || 'Bank'"></span>
                                            <span x-show="$wire.account_number" class="font-mono font-bold" x-text="' No. Rek: ' + $wire.account_number"></span>
                                            <span x-show="$wire.account_holder" x-text="' a.n. ' + $wire.account_holder"></span>
                                        </span>
                                    </div>
                                    <div x-show="$wire.estimated_refund_date || $wire.estimated_refund_note">
                                        <strong>Estimasi Pengembalian:</strong>
                                        <span class="font-semibold text-amber-800" x-text="estimatedRefundSummary()"></span>
                                    </div>
                                    <div>
                                        <strong>Alasan Pembatalan / Refund:</strong>
                                        <span :class="!$wire.reason ? 'italic text-slate-400' : ''" x-text="$wire.reason || '[Alasan pembatalan unit]'"></span>
                                    </div>
                                </div>

                                <!-- KETENTUAN -->
                                <p class="text-[9.5px] text-slate-600 text-justify whitespace-pre-line mb-4" x-text="$wire.notes || ''"></p>

                                <!-- TANDA TANGAN DUAL -->
                                <div class="grid grid-cols-2 gap-4 pt-2 mt-auto">
                                    <div class="space-y-1.5">
                                        <div class="font-bold text-slate-700 text-[9.5px]">Pihak Pertama (Penerbit Surat),</div>
                                        <div class="flex items-center gap-2 py-1">
                                            <div class="w-12 h-12 p-1 bg-white border border-slate-300 rounded-md shrink-0 flex items-center justify-center">
                                                <svg viewBox="0 0 29 29" class="w-full h-full text-slate-900" fill="currentColor" aria-hidden="true">
                                                    <path d="M1 1h7v7H1V1zm1 1v5h5V2H2zm1 1h3v3H3V3zm18-2h7v7h-7V1zm1 1v5h5V2h-5zm1 1h3v3h-3V3zM1 21h7v7H1v-7zm1 1v5h5v-5H2zm1 1h3v3H3v-3zm8-22h2v2h-2V1zm4 0h2v2h-2V1zm-2 2h2v2h-2V3zm-2 2h2v2h-2V5zm4 0h3v2h-3V5zm-6 4h2v2H9V9zm4 0h2v3h-2V9zm4 0h2v2h-2V9zM1 11h3v2H1v-2zm4 0h2v3H5v-3zm6 2h2v2h-2v-2zm6 0h3v2h-3v-2zm5 0h2v2h-2v-2zm3 0h3v2h-3v-2zM1 15h2v2H1v-2zm3 0h3v2H4v-2zm5 0h2v2H9v-2zm4 0h3v2h-3v-2zm5 0h2v3h-2v-3zm4 0h2v2h-2v-2zm3 0h3v2h-3v-2zM1 18h4v2H1v-2zm6 0h2v2H7v-2zm4 0h2v2h-2v-2zm4 0h2v2h-2v-2zm6 0h3v2h-3v-2zm5 0h2v2h-2v-2zM10 21h2v2h-2v-2zm3 0h3v2h-3v-2zm5 0h2v2h-2v-2zm4 0h2v2h-2v-2zm3 0h3v2h-3v-2zM10 24h3v4h-3v-4zm5 0h2v2h-2v-2zm3 1h3v3h-3v-3zm5-1h2v4h-2v-4zm3 2h2v2h-2v-2z"/>
                                                </svg>
                                            </div>
                                            <div class="space-y-0.5">
                                                <span class="inline-block px-1.5 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[8px] font-extrabold uppercase">
                                                    Ditandatangani Digital
                                                </span>
                                                <p class="text-[8.5px] text-slate-500 leading-tight">Scan QR untuk cek keaslian surat refund.</p>
                                            </div>
                                        </div>
                                        <div>
                                            <div class="font-extrabold uppercase underline text-slate-900 text-[10px]" x-text="String($wire.signer_name || '').toUpperCase()"></div>
                                            <div class="font-bold text-slate-700 text-[9.5px]" x-text="signerShortTitle()"></div>
                                            <div class="font-bold text-[9px]" style="color: #6b3f8a;">{{ \App\Models\UnitRefund::DEFAULT_COMPANY_NAME }}</div>
                                        </div>
                                    </div>

                                    <div class="text-center flex flex-col justify-between">
                                        <div class="font-bold text-slate-700 text-[9.5px]">Pihak Kedua (Penerima Refund),</div>
                                        <div class="h-14"></div>
                                        <div>
                                            <div class="font-extrabold uppercase underline text-slate-900 text-[10px]" x-text="String($wire.buyer_name || '[NAMA KONSUMEN]').toUpperCase()"></div>
                                            <div class="font-bold text-slate-600 text-[9.5px]">Konsumen / Penerima Dana</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Bottom Dark Strip -->
                            <div class="flex items-stretch text-[8.5px] text-slate-200" style="background-color: #2f3136;">
                                <div class="flex-1 px-4 py-2.5 flex items-center justify-between gap-2">
                                    <span class="font-bold tracking-wide truncate">{{ \App\Models\UnitRefund::DEFAULT_COMPANY_NAME }} &bull; {{ \App\Models\UnitRefund::DEFAULT_COMPANY_TAGLINE }}</span>
                                    <span class="font-mono text-slate-300 whitespace-nowrap" x-text="$wire.refund_number || 'Otomatis'"></span>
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

