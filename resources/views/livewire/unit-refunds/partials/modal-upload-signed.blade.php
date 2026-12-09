@if($showSignedUploadModal)
    <div
        x-data="{ isUploading: false, progress: 0 }"
        x-on:livewire-upload-start="isUploading = true; progress = 0"
        x-on:livewire-upload-finish="isUploading = false; progress = 100"
        x-on:livewire-upload-cancel="isUploading = false; progress = 0"
        x-on:livewire-upload-error="isUploading = false; progress = 0"
        x-on:livewire-upload-progress="progress = $event.detail.progress"
        class="fixed inset-0 z-50 bg-slate-950/75 p-3 sm:p-4 flex items-center justify-center"
        @keydown.escape.window="$wire.closeSignedUploadModal()"
        @click.self="$wire.closeSignedUploadModal()"
    >
        <div class="bg-white border border-slate-200 rounded-3xl max-w-lg w-full shadow-2xl overflow-hidden flex flex-col">
            <!-- Header -->
            <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between gap-3 border-b border-slate-800">
                <div class="min-w-0">
                    <h2 class="text-sm sm:text-base font-extrabold tracking-tight truncate">
                        Upload Surat Refund Bertanda Tangan Pihak Kedua
                    </h2>
                    <p class="text-[11px] text-slate-400 mt-0.5 truncate">
                        Arsipkan hasil scan atau foto surat refund yang sudah ditandatangani konsumen.
                    </p>
                </div>

                <button
                    type="button"
                    wire:click="closeSignedUploadModal"
                    class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white transition shrink-0"
                    title="Tutup (ESC)"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Body -->
            <form wire:submit="saveSignedLetter" class="p-5 space-y-4">
                <!-- Info Transaksi Refund -->
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-3.5 space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Nomor Surat Refund</span>
                        <span class="font-mono font-bold text-xs text-slate-900">{{ $signedUploadRefundNumber }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Pihak Kedua (Konsumen)</span>
                        <span class="font-bold text-xs text-slate-800">{{ $signedUploadBuyerName }}</span>
                    </div>
                </div>

                @if($signedUploadExistingName)
                    <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-3.5 flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <span class="inline-flex items-center gap-1 text-[10px] font-extrabold uppercase tracking-wider text-emerald-800">
                                Berkas Saat Ini Tersimpan
                            </span>
                            <p class="text-xs font-bold text-emerald-950 truncate mt-0.5" title="{{ $signedUploadExistingName }}">
                                {{ $signedUploadExistingName }}
                            </p>
                            @if($signedUploadExistingAt)
                                <p class="text-[10px] text-emerald-700 mt-0.5">Diunggah pada {{ $signedUploadExistingAt }} WIB</p>
                            @endif
                        </div>

                        <button
                            type="button"
                            @click="confirmModalAction({
                                title: 'Hapus Berkas Surat TTD',
                                message: 'Yakin ingin menghapus berkas surat refund bertanda tangan Pihak Kedua ini?',
                                confirmText: 'Hapus Berkas',
                                btnClass: 'px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold text-xs shadow-sm transition flex items-center gap-1.5',
                                onConfirm: () => $wire.removeSignedLetter({{ $signedUploadRefundId }})
                            })"
                            class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 text-[11px] font-bold transition shrink-0"
                        >
                            Hapus
                        </button>
                    </div>
                @endif

                <!-- Input File -->
                <div class="space-y-2">
                    <label for="signed_letter_file_input" class="block text-xs font-bold text-slate-700">
                        {{ $signedUploadExistingName ? 'Ganti Berkas Surat Bertanda Tangan' : 'Pilih Berkas Surat Bertanda Tangan' }}
                        <span class="text-rose-500">*</span>
                    </label>

                    <label
                        for="signed_letter_file_input"
                        class="flex flex-col items-center justify-center w-full rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/80 hover:bg-emerald-50/40 hover:border-emerald-400 px-4 py-6 text-center cursor-pointer transition"
                    >
                        <div class="w-10 h-10 rounded-xl bg-white border border-slate-200 text-slate-600 flex items-center justify-center mb-2 shadow-2xs">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        </div>

                        @if($signed_letter_file)
                            <span class="text-xs font-extrabold text-emerald-800 break-all max-w-full">
                                {{ $signed_letter_file->getClientOriginalName() }}
                            </span>
                            <span class="text-[11px] text-slate-500 mt-1">
                                {{ number_format($signed_letter_file->getSize() / 1024, 0, ',', '.') }} KB &bull; Klik untuk mengganti file
                            </span>
                        @else
                            <span class="text-xs font-bold text-slate-700">
                                Klik untuk memilih file PDF atau Foto Surat TTD
                            </span>
                            <span class="text-[11px] text-slate-500 mt-1">
                                Format: PDF, JPG, JPEG, PNG, WEBP &bull; Maksimal 10 MB
                            </span>
                        @endif

                        <input
                            id="signed_letter_file_input"
                            type="file"
                            wire:model="signed_letter_file"
                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                            class="sr-only"
                        >
                    </label>

                    <!-- Progress Upload Livewire -->
                    <div x-show="isUploading" x-cloak class="space-y-1">
                        <div class="flex items-center justify-between text-[11px] font-semibold text-emerald-700">
                            <span>Mengunggah berkas...</span>
                            <span class="font-mono" x-text="progress + '%'"></span>
                        </div>
                        <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                            <div class="h-full bg-emerald-600 transition-all duration-150" :style="'width: ' + progress + '%'"></div>
                        </div>
                    </div>

                    @error('signed_letter_file')
                        <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Footer -->
                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2.5">
                    <button
                        type="button"
                        wire:click="closeSignedUploadModal"
                        class="px-4 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold transition"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="saveSignedLetter, signed_letter_file"
                        :disabled="isUploading"
                        class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm transition inline-flex items-center gap-2 disabled:opacity-60"
                    >
                        <span wire:loading.remove wire:target="saveSignedLetter">
                            {{ $signedUploadExistingName ? 'Simpan Berkas Baru' : 'Upload Surat TTD' }}
                        </span>
                        <span wire:loading wire:target="saveSignedLetter">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif

