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
            amountNum() {
                return this.parseAmount($wire.amount);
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
                if (!pos) return 'Manajemen / Keuangan';
                const cleaned = pos.replace(/\s+PT\.?\s+ATLANTIK\s+PERKASA\s+ABADI.*$/i, '').trim();
                return cleaned || pos;
            },
            categoryLabel() {
                const raw = String($wire.category ?? '').trim();
                if (!raw) return 'Pembayaran Umum';
                const map = {
                    unit: 'Pembayaran Unit / Properti',
                    gaji: 'Pembayaran Gaji / Upah / Komisi',
                    operasional: 'Operasional / Material / Vendor',
                    lainnya: 'Pembayaran Umum / Lainnya'
                };
                return map[raw] || raw;
            },
            isSalaryCategory() {
                const raw = String($wire.category ?? '').toLowerCase();
                return /(gaji|upah|komisi|staf|karyawan|pekerja|tukang|mandor|honor|bonus|thr)/.test(raw);
            },
            signerPartyHeading() {
                return $wire.type === 'masuk'
                    ? 'Penerima Pembayaran,'
                    : 'Pihak yang Membayar,';
            },
            counterpartyHeading() {
                return $wire.type === 'masuk'
                    ? 'Pihak yang Membayar,'
                    : 'Pihak Penerima,';
            },
            counterpartySubtitle() {
                return $wire.type === 'masuk'
                    ? 'Pembayar / Penyetor'
                    : 'Penerima Pembayaran';
            }
        }"
        class="fixed inset-0 z-50 bg-slate-950/75 p-2 sm:p-4 flex items-center justify-center"
        @keydown.escape.window="$wire.closeModal()"
        @click.self="$wire.closeModal()"
    >
        <div class="bg-white border border-slate-200 rounded-3xl max-w-[96vw] xl:max-w-[1440px] w-full h-[94vh] shadow-2xl overflow-hidden flex flex-col">
            <!-- Header Modal -->
            <div class="px-4 sm:px-6 py-3.5 bg-slate-900 text-white flex items-center justify-between gap-3 shrink-0 border-b border-slate-800">
                <div class="min-w-0">
                    <h2 class="text-sm sm:text-base font-extrabold tracking-tight truncate">
                        {{ $editingId ? 'Edit Kwitansi Pembayaran Umum' : 'Buat Kwitansi Pembayaran Umum' }}
                    </h2>
                    <p class="text-[11px] text-slate-400 mt-0.5 truncate">
                        Nomor kwitansi KWT otomatis, dilengkapi Terbilang, QR verifikasi digital, dan opsi pencatatan Arus Kas.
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
                    :class="mobileTab === 'preview' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white text-slate-700 border border-slate-200'"
                    class="flex-1 py-2 px-3 rounded-xl text-xs font-bold transition"
                >
                    Pratinjau Kwitansi (A4)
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
                        <!-- Penerbit & Nomor Kwitansi -->
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                            <div class="sm:col-span-7 rounded-2xl bg-slate-50 border border-slate-200 p-3.5 flex items-center justify-between gap-2.5">
                                <div class="min-w-0">
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 block">Penerbit Kwitansi (QR Digital)</span>
                                    <p class="text-xs font-extrabold text-slate-900 truncate mt-0.5">{{ $signer_name }}</p>
                                    <p class="text-[11px] text-slate-600 truncate">{{ $signer_position }}</p>
                                </div>
                                @if($editingId)
                                    <button
                                        type="button"
                                        wire:click="syncSignerFromLogin"
                                        class="px-2.5 py-1 rounded-lg bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-[10px] font-bold transition shrink-0"
                                    >
                                        Sinkron
                                    </button>
                                @endif
                            </div>

                            <div class="sm:col-span-5 rounded-2xl bg-slate-50 border border-slate-200 p-3.5 flex flex-col justify-center">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Nomor Kwitansi</span>
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px] font-extrabold uppercase">Otomatis</span>
                                </div>
                                <p class="text-xs font-mono font-extrabold text-slate-900 mt-1 break-all" x-text="$wire.receipt_number || 'Otomatis'"></p>
                                <span class="text-[10px] text-slate-500 mt-0.5">Format resmi tahun berjalan</span>
                            </div>
                        </div>

                        <!-- Bagian 1: Kategori, Aliran & Referensi Opsional -->
                        <div class="space-y-3">
                            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200 pb-1.5">
                                1. Kategori &amp; Jenis Transaksi
                            </h3>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Kategori Kwitansi <span class="text-rose-500">*</span></label>
                                    <input
                                        type="text"
                                        wire:model="category"
                                        maxlength="120"
                                        class="input-clean w-full text-sm font-semibold"
                                        placeholder="Ketik kategori (mis. Pembayaran Refund Unit, Gaji, Notaris...)"
                                    >
                                    @error('category') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Aliran Dana <span class="text-rose-500">*</span></label>
                                    <select wire:model.live="type" class="select-clean w-full text-sm font-semibold">
                                        @foreach($types as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('type') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <!-- Pilihan Cepat Kategori (Opsional — tetap bisa diedit manual) -->
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mr-0.5">Isi Cepat:</span>
                                @foreach($presetCategories as $presetLabel)
                                    <button
                                        type="button"
                                        @click="$wire.set('category', @js($presetLabel), false)"
                                        :class="String($wire.category ?? '').trim() === @js($presetLabel) ? 'bg-emerald-50 border-emerald-400 text-emerald-800' : 'bg-slate-50 hover:bg-slate-100 border-slate-200 text-slate-600'"
                                        class="px-2 py-0.5 rounded-lg border text-[10.5px] font-semibold transition"
                                    >
                                        {{ $presetLabel }}
                                    </button>
                                @endforeach
                            </div>

                            <!-- Pengisian Cepat Proyek / Unit / Staf (Opsional) -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Proyek Terkait (Opsional)</label>
                                    <select wire:model.live="project_id" class="select-clean w-full text-sm">
                                        <option value="">-- Umum / Tanpa Proyek --</option>
                                        @foreach($projects as $proj)
                                            <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Unit Properti (Opsional — Auto-Isi)</label>
                                    <select wire:model.live="unit_id" class="select-clean w-full text-sm" {{ empty($project_id) ? 'disabled' : '' }}>
                                        <option value="">{{ empty($project_id) ? 'Pilih proyek dulu...' : '-- Pilih Unit --' }}</option>
                                        @foreach($availableUnits as $u)
                                            <option value="{{ $u->id }}">Unit {{ $u->code }} ({{ ucfirst($u->status) }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div x-show="isSalaryCategory()" x-cloak>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Isi Cepat Staf / Pekerja (Opsional)</label>
                                <select wire:model.live="quick_payee_ref" class="select-clean w-full text-sm">
                                    <option value="">-- Ketik Manual / Pilih Staf atau Pekerja --</option>
                                    @if($employeeSalaries->isNotEmpty())
                                        <optgroup label="Karyawan / Staf">
                                            @foreach($employeeSalaries as $sal)
                                                <option value="salary:{{ $sal->id }}">{{ $sal->employee_name }}{{ $sal->position ? ' (' . $sal->position . ')' : '' }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                    @if($workers->isNotEmpty())
                                        <optgroup label="Mandor / Tukang">
                                            @foreach($workers as $w)
                                                <option value="worker:{{ $w->id }}">{{ $w->name }} ({{ ucfirst($w->type) }})</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                </select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Kota Penerbitan <span class="text-rose-500">*</span></label>
                                    <input type="text" wire:model="receipt_city" class="input-clean w-full text-sm" placeholder="Pekanbaru">
                                    @error('receipt_city') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Kwitansi <span class="text-rose-500">*</span></label>
                                    <input type="date" wire:model.live="receipt_date" class="input-clean w-full text-sm">
                                    @error('receipt_date') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Bagian 2: Data Pihak Pembayar / Penerima -->
                        <div class="space-y-3">
                            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200 pb-1.5" x-text="$wire.type === 'keluar' ? '2. Data Pihak Penerima Pembayaran' : '2. Data Pihak Penyetor / Pembayar'"></h3>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">
                                        <span x-text="$wire.type === 'keluar' ? 'Telah Dibayarkan Kepada' : 'Sudah Terima Dari'"></span>
                                        <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" wire:model="party_name" class="input-clean w-full text-sm" placeholder="Nama lengkap / perusahaan">
                                    @error('party_name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">No. HP / WhatsApp (Opsional)</label>
                                    <input type="text" wire:model="party_phone" class="input-clean w-full text-sm font-mono" placeholder="08xxxxxxxxxx">
                                    @error('party_phone') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Alamat (Opsional)</label>
                                <input type="text" wire:model="party_address" class="input-clean w-full text-sm" placeholder="Alamat pihak pembayar / penerima">
                                @error('party_address') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <!-- Bagian 3: Nominal, Keperluan & Metode -->
                        <div class="space-y-3">
                            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 border-b border-slate-200 pb-1.5">
                                3. Rincian Nominal &amp; Keperluan Pembayaran
                            </h3>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Untuk Pembayaran <span class="text-rose-500">*</span></label>
                                <textarea wire:model="payment_for" rows="2" class="input-clean w-full text-sm" placeholder="Contoh: Pembayaran DP Unit A-01 / Gaji Bulan Desember 2026 / Jasa Notaris..."></textarea>
                                @error('payment_for') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <!-- Nominal Pembayaran (Deferred Alpine formatting, 0 AJAX spam) -->
                            <div
                                wire:key="gen-receipt-amount-{{ $editingId ?? 'new' }}-{{ $quick_payee_ref ?: 'manual' }}"
                                x-data="{
                                    display: @js((string) $amount),
                                    formatNum(raw) {
                                        const digits = String(raw ?? '').replace(/[^0-9]/g, '');
                                        if (!digits) return '';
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
                                        $wire.set('amount', formatted, false);
                                    },
                                    syncNow() {
                                        const formatted = this.formatNum(this.display);
                                        this.display = formatted;
                                        $wire.set('amount', formatted, false);
                                    }
                                }"
                                x-init="display = formatNum(display)"
                            >
                                <label class="block text-xs font-bold text-slate-700 mb-1">Nominal Pembayaran (Rp) <span class="text-rose-500">*</span></label>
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
                                        class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-3.5 py-2.5 text-sm font-mono font-extrabold text-slate-900 text-right focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 transition-all placeholder:text-slate-400"
                                        placeholder="10.000.000"
                                    >
                                </div>
                                @error('amount') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <!-- Ringkasan Nominal & Terbilang + Opsi Arus Kas -->
                            <div class="rounded-2xl bg-slate-900 text-white p-3.5 space-y-2">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div>
                                        <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold block">Jumlah Terbilang Kwitansi</span>
                                        <p class="text-lg font-extrabold font-mono text-emerald-400" x-text="formatRp(amountNum())"></p>
                                    </div>
                                    @if($canSyncCashflow)
                                        <label class="inline-flex items-center gap-2 cursor-pointer bg-slate-800 border border-slate-700 px-3 py-1.5 rounded-xl shrink-0" title="Centang hanya jika transaksi ini belum dicatat di modul lain">
                                            <input type="checkbox" wire:model="record_cashflow" class="rounded border-slate-500 text-emerald-500 focus:ring-emerald-500">
                                            <span class="text-[11px] font-semibold text-slate-200">Catat ke Arus Kas Global</span>
                                        </label>
                                    @endif
                                </div>
                                <p x-show="amountNum() > 0" class="text-[11px] text-slate-300 italic" x-text="terbilangRupiah(amountNum())"></p>
                                @if($canSyncCashflow)
                                    <p class="text-[10px] text-slate-400">
                                        Biarkan tidak tercentang jika kwitansi ini hanya cetak bukti untuk transaksi unit/gaji yang sudah tercatat di modul lain.
                                    </p>
                                @endif
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Metode Pembayaran <span class="text-rose-500">*</span></label>
                                    <select wire:model="payment_method" class="select-clean w-full text-sm">
                                        @foreach($paymentMethods as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Bank (Opsional)</label>
                                    <input type="text" wire:model="bank_name" class="input-clean w-full text-sm" placeholder="BCA / Mandiri / BSI">
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">No. Ref / Rek (Opsional)</label>
                                    <input type="text" wire:model="reference_no" class="input-clean w-full text-sm font-mono" placeholder="No. ref / rekening">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Tambahan (Opsional)</label>
                                <textarea wire:model="notes" rows="2" class="input-clean w-full text-sm" placeholder="Catatan tambahan yang ingin dicetak di bagian bawah kwitansi..."></textarea>
                                @error('notes') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <!-- Pilihan Tanda Tangan Penerima (QR Penerbit Wajib Ada) -->
                            <div class="rounded-2xl bg-slate-50 border border-slate-200 p-3.5 space-y-2" role="radiogroup" aria-label="Opsi Tanda Tangan Penerima">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600">Opsi Tanda Tangan Penerima</span>
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[9.5px] font-extrabold uppercase shrink-0">QR Penerbit Wajib</span>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <button
                                        type="button"
                                        role="radio"
                                        :aria-checked="!$wire.show_signature ? 'true' : 'false'"
                                        @click="$wire.set('show_signature', false, false)"
                                        :class="!$wire.show_signature ? 'bg-emerald-50 border-emerald-500 text-emerald-900 ring-1 ring-emerald-500/30' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-100'"
                                        class="px-3 py-2.5 rounded-xl border text-left transition flex items-start gap-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
                                    >
                                        <span class="mt-0.5 w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0" :class="!$wire.show_signature ? 'border-emerald-600' : 'border-slate-300'">
                                            <span x-show="!$wire.show_signature" class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block text-xs font-bold">Tanpa Tanda Tangan Penerima</span>
                                            <span class="block text-[10px] text-slate-500 mt-0.5">Hanya tampilkan QR penerbit (wajib)</span>
                                        </span>
                                    </button>

                                    <button
                                        type="button"
                                        role="radio"
                                        :aria-checked="$wire.show_signature ? 'true' : 'false'"
                                        @click="$wire.set('show_signature', true, false)"
                                        :class="$wire.show_signature ? 'bg-emerald-50 border-emerald-500 text-emerald-900 ring-1 ring-emerald-500/30' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-100'"
                                        class="px-3 py-2.5 rounded-xl border text-left transition flex items-start gap-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
                                    >
                                        <span class="mt-0.5 w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0" :class="$wire.show_signature ? 'border-emerald-600' : 'border-slate-300'">
                                            <span x-show="$wire.show_signature" class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block text-xs font-bold">Pakai Tanda Tangan Penerima</span>
                                            <span class="block text-[10px] text-slate-500 mt-0.5" x-text="'QR penerbit + kolom TTD ' + ($wire.type === 'masuk' ? 'penyetor / pembayar' : 'penerima pembayaran')"></span>
                                        </span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Form -->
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
                            <span wire:loading.remove wire:target="save">{{ $editingId ? 'Simpan Perubahan' : 'Terbitkan Kwitansi PDF' }}</span>
                            <span wire:loading wire:target="save">Menyimpan...</span>
                        </button>
                    </div>
                </form>

                <!-- PANE KANAN: LIVE PREVIEW KWITANSI PEMBAYARAN (A4) -->
                <div
                    :class="mobileTab === 'preview' ? 'flex' : 'hidden lg:flex'"
                    class="w-full lg:w-[50%] xl:w-[51%] flex-col min-h-0 bg-slate-200/90"
                >
                    <div class="px-4 py-2.5 bg-slate-100 border-b border-slate-300/80 flex items-center justify-between gap-2 shrink-0">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2 h-2 rounded-full bg-emerald-600 shrink-0"></span>
                            <span class="text-xs font-extrabold text-slate-800 truncate">Pratinjau Langsung Kwitansi Pembayaran (A4)</span>
                        </div>
                        <span class="text-[10px] font-semibold text-slate-500 bg-white border border-slate-200 px-2 py-0.5 rounded-full shrink-0">
                            Update Otomatis
                        </span>
                    </div>

                    <div class="flex-1 overflow-y-auto p-3 sm:p-5">
                        <div class="mx-auto w-full max-w-[680px] bg-white shadow-xl border border-slate-300/90 rounded-xs overflow-hidden flex flex-col min-h-[760px] text-slate-800">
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
                                            {{ \App\Models\GeneralReceipt::DEFAULT_COMPANY_NAME }}
                                        </div>
                                        <div class="text-[10.5px] font-bold tracking-wider uppercase mt-0.5" style="color: #6b3f8a;">
                                            {{ \App\Models\GeneralReceipt::DEFAULT_COMPANY_TAGLINE }}
                                        </div>
                                    </div>
                                </div>
                                <div style="border-top: 2.5px solid #6b3f8a;" class="mb-0.5"></div>
                                <div style="border-top: 1px solid #6b3f8a;" class="mb-4"></div>

                                <!-- JUDUL KWITANSI -->
                                <div class="flex items-start justify-between gap-4 border-b border-slate-200 pb-3 mb-4">
                                    <div>
                                        <h3 class="text-base font-extrabold text-slate-900 uppercase tracking-wide">
                                            KWITANSI PEMBAYARAN
                                        </h3>
                                        <div class="text-[10px] font-semibold text-slate-600 mt-0.5" x-text="categoryLabel()"></div>
                                    </div>
                                    <div class="text-right">
                                        <div class="font-mono font-bold text-[10.5px]" style="color: #6b3f8a;" x-text="$wire.receipt_number || 'Otomatis'"></div>
                                        <div class="text-[9.5px] text-slate-500 mt-0.5" x-text="($wire.receipt_city || 'Pekanbaru') + ', ' + formatIdDate($wire.receipt_date)"></div>
                                    </div>
                                </div>

                                <!-- ISI KWITANSI -->
                                <div class="space-y-3 mb-4">
                                    <div class="grid grid-cols-12 gap-2 border-b border-slate-100 pb-2">
                                        <div class="col-span-4 font-bold text-slate-600" x-text="$wire.type === 'keluar' ? 'Telah Dibayarkan Kepada' : 'Sudah Terima Dari'"></div>
                                        <div class="col-span-8">
                                            <div class="font-extrabold text-slate-900 text-xs" x-text="$wire.party_name || '[Nama Pembayar / Penerima]'"></div>
                                            <div x-show="$wire.party_phone || $wire.party_address" class="text-[9.5px] text-slate-500 mt-0.5">
                                                <span x-show="$wire.party_phone" class="font-mono" x-text="$wire.party_phone"></span>
                                                <span x-show="$wire.party_phone && $wire.party_address"> &bull; </span>
                                                <span x-show="$wire.party_address" x-text="$wire.party_address"></span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-12 gap-2 border-b border-slate-100 pb-2">
                                        <div class="col-span-4 font-bold text-slate-600">Uang Sejumlah</div>
                                        <div class="col-span-8">
                                            <div class="rounded px-3 py-2 italic font-semibold text-[10px]" style="background-color: #faf7fd; border: 1px dashed #8a56ac; color: #3b1c52;" x-text="amountNum() > 0 ? terbilangRupiah(amountNum()) : '[Terbilang Rupiah]'"></div>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-12 gap-2 border-b border-slate-100 pb-2">
                                        <div class="col-span-4 font-bold text-slate-600">Untuk Pembayaran</div>
                                        <div class="col-span-8">
                                            <p class="font-semibold text-slate-900 whitespace-pre-line" x-text="$wire.payment_for || '[Keterangan keperluan pembayaran]'"></p>
                                            <div x-show="$wire.selected_project_name || $wire.selected_unit_code" class="text-[9.5px] text-slate-500 mt-1">
                                                <span x-show="$wire.selected_project_name" x-text="'Proyek: ' + $wire.selected_project_name"></span>
                                                <span x-show="$wire.selected_project_name && $wire.selected_unit_code"> &bull; </span>
                                                <span x-show="$wire.selected_unit_code" class="font-mono font-bold text-slate-700" x-text="'Unit ' + $wire.selected_unit_code"></span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-12 gap-2 border-b border-slate-100 pb-2">
                                        <div class="col-span-4 font-bold text-slate-600">Metode Pembayaran</div>
                                        <div class="col-span-8 text-slate-800">
                                            <span class="font-bold" x-text="$wire.payment_method"></span>
                                            <span x-show="$wire.bank_name" x-text="' — ' + $wire.bank_name"></span>
                                            <span x-show="$wire.reference_no" class="font-mono text-[9.5px] text-slate-600" x-text="' (Ref: ' + $wire.reference_no + ')'"></span>
                                        </div>
                                    </div>
                                </div>

                                <!-- KOTAK NOMINAL UTAMA -->
                                <div class="rounded-lg p-3.5 mb-4 flex items-center justify-between border-2" style="background-color: #f5f0fa; border-color: #6b3f8a;">
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #4c2368;">Jumlah Pembayaran</span>
                                    <span class="font-mono text-lg font-black" style="color: #4c2368;" x-text="formatRp(amountNum())"></span>
                                </div>

                                <div x-show="$wire.notes" class="rounded border border-slate-200 bg-slate-50 px-3 py-2 text-[9.5px] text-slate-600 mb-4 whitespace-pre-line">
                                    <strong class="text-slate-800">Catatan:</strong> <span x-text="$wire.notes"></span>
                                </div>

                                <!-- PENGESAHAN: QR PENERBIT (WAJIB) + OPSIONAL TANDA TANGAN PENERIMA/PENYETOR -->
                                <div :class="$wire.show_signature ? 'grid-cols-2' : 'grid-cols-1'" class="grid gap-4 pt-3 mt-auto">
                                    <div class="space-y-1.5">
                                        <div class="font-bold text-slate-700 text-[9.5px]" x-text="signerPartyHeading()"></div>
                                        <div class="flex items-center gap-2 py-1">
                                            <div class="w-12 h-12 p-1 bg-white border border-slate-300 rounded-md shrink-0 flex items-center justify-center">
                                                <svg viewBox="0 0 29 29" class="w-full h-full text-slate-900" fill="currentColor" aria-hidden="true">
                                                    <path d="M1 1h7v7H1V1zm1 1v5h5V2H2zm1 1h3v3H3V3zm18-2h7v7h-7V1zm1 1v5h5V2h-5zm1 1h3v3h-3V3zM1 21h7v7H1v-7zm1 1v5h5v-5H2zm1 1h3v3H3v-3zm8-22h2v2h-2V1zm4 0h2v2h-2V1zm-2 2h2v2h-2V3zm-2 2h2v2h-2V5zm4 0h3v2h-3V5zm-6 4h2v2H9V9zm4 0h2v3h-2V9zm4 0h2v2h-2V9zM1 11h3v2H1v-2zm4 0h2v3H5v-3zm6 2h2v2h-2v-2zm6 0h3v2h-3v-2zm5 0h2v2h-2v-2zm3 0h3v2h-3v-2zM1 15h2v2H1v-2zm3 0h3v2H4v-2zm5 0h2v2H9v-2zm4 0h3v2h-3v-2zm5 0h2v3h-2v-3zm4 0h2v2h-2v-2zm3 0h3v2h-3v-2zM1 18h4v2H1v-2zm6 0h2v2H7v-2zm4 0h2v2h-2v-2zm4 0h2v2h-2v-2zm6 0h3v2h-3v-2zm5 0h2v2h-2v-2zM10 21h2v2h-2v-2zm3 0h3v2h-3v-2zm5 0h2v2h-2v-2zm4 0h2v2h-2v-2zm3 0h3v2h-3v-2zM10 24h3v4h-3v-4zm5 0h2v2h-2v-2zm3 1h3v3h-3v-3zm5-1h2v4h-2v-4zm3 2h2v2h-2v-2z"/>
                                                </svg>
                                            </div>
                                            <div class="space-y-0.5">
                                                <span class="inline-block px-1.5 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[8px] font-extrabold uppercase">
                                                    Terverifikasi Digital
                                                </span>
                                                <p class="text-[8.5px] text-slate-500 leading-tight">Scan QR untuk cek keaslian kwitansi.</p>
                                            </div>
                                        </div>
                                        <div>
                                            <div class="font-extrabold uppercase underline text-slate-900 text-[10px]" x-text="String($wire.signer_name || '').toUpperCase()"></div>
                                            <div class="font-bold text-slate-700 text-[9.5px]" x-text="signerShortTitle()"></div>
                                            <div class="font-bold text-[9px]" style="color: #6b3f8a;">{{ \App\Models\GeneralReceipt::DEFAULT_COMPANY_NAME }}</div>
                                        </div>
                                    </div>

                                    <div x-show="$wire.show_signature" class="text-center flex flex-col justify-between">
                                        <div class="font-bold text-slate-700 text-[9.5px]" x-text="counterpartyHeading()"></div>
                                        <div class="h-14"></div>
                                        <div>
                                            <div class="font-extrabold uppercase underline text-slate-900 text-[10px]" x-text="String($wire.party_name || '[NAMA PIHAK]').toUpperCase()"></div>
                                            <div class="font-bold text-slate-600 text-[9.5px]" x-text="counterpartySubtitle()"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Bottom Dark Strip -->
                            <div class="flex items-stretch text-[8.5px] text-slate-200" style="background-color: #2f3136;">
                                <div class="flex-1 px-4 py-2.5 flex items-center justify-between gap-2">
                                    <span class="font-bold tracking-wide truncate">{{ \App\Models\GeneralReceipt::DEFAULT_COMPANY_NAME }} &bull; {{ \App\Models\GeneralReceipt::DEFAULT_COMPANY_TAGLINE }}</span>
                                    <span class="font-mono text-slate-300 whitespace-nowrap" x-text="$wire.receipt_number || 'Otomatis'"></span>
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

