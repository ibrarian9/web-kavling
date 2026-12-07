<div class="space-y-6">

    <!-- Top Navigation, Header & Metric Cards -->
    @include('livewire.units.partials.header-actions')

    @if(auth()->user()->isAdminOrFounder() && $unit->refunds->isNotEmpty())
        <div class="rounded-2xl bg-rose-50/80 border border-rose-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-extrabold text-rose-900">Riwayat Surat Refund Unit ({{ $unit->refunds->count() }})</p>
                <p class="text-[11px] text-rose-700 mt-0.5 truncate">
                    Terakhir: <span class="font-mono font-bold">{{ $unit->refunds->first()->refund_number }}</span> ({{ $unit->refunds->first()->buyer_name }} - Rp {{ number_format((float) $unit->refunds->first()->refund_amount, 0, ',', '.') }})
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                <x-button variant="pdf" size="xs" icon="pdf" wire:click="openViewerModal('pdf', '{{ route('unit-refunds.pdf', $unit->refunds->first()->uuid) }}', 'Surat Refund Unit - {{ $unit->refunds->first()->refund_number }}')">
                    <span>Lihat Surat Refund Terakhir</span>
                </x-button>
                <a href="{{ route('unit-refunds.index', ['search' => $unit->code]) }}" wire:navigate class="px-3 py-1.5 rounded-xl bg-white hover:bg-rose-100 text-rose-800 border border-rose-200 text-xs font-bold transition">
                    Semua Riwayat
                </a>
            </div>
        </div>
    @endif

    <!-- Main Grid Structure: Left Column (Physical & Workers) & Right Column (Sales, Installment, Expenses) -->
    @if(auth()->user()->isAdmin())
        <!-- Administrator View: Clean Specs & Worker Management Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Physical Specifications Card -->
            <div>
                @include('livewire.units.partials.section-specifications')
            </div>

            <!-- Assigned Workers (Mandor & Tukang) Card -->
            <div>
                @include('livewire.units.partials.section-workers')
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

            <!-- Left Column: Specs & Physical Details & Worker Management -->
            <div class="space-y-6 xl:col-span-1">
                <!-- Physical Specifications Card -->
                @include('livewire.units.partials.section-specifications')

                <!-- Assigned Workers (Mandor & Tukang) Card -->
                @include('livewire.units.partials.section-workers')

                @if($canViewUnitExpenses)
                    <!-- Gaji Borongan Worker Unit Card -->
                    @include('livewire.units.partials.section-payroll-borongan')
                @endif
            </div>

            <!-- Right Column: Proposals, SPP, Financials & Costs -->
            <div class="space-y-6 xl:col-span-2">
                @if($unit->category !== 'infrastruktur' && auth()->user()->canViewSalesPrices())
                    <!-- Proposal & Official Document (SPP) Status Card -->
                    @include('livewire.units.partials.section-proposals-spp')

                    @if($canViewUnitInstallments)
                        <!-- Installment & Buyer Payments Card -->
                        @include('livewire.units.partials.section-installments')
                    @endif

                    @if(!auth()->user()->isMarketing() || $canViewUnitInstallments)
                        <!-- Unit Seller Commission & Installments Card -->
                        @include('livewire.units.partials.section-commissions', ['unitCommissions' => $unitCommissions ?? collect()])
                    @endif
                @endif

                @if($canViewUnitExpenses)
                    <!-- Unit Expenses & Material Purchases Combined Table Card -->
                    @include('livewire.units.partials.section-expenses')
                @endif
            </div>
        </div>
    @endif

    <!-- Include Floating Modals -->
    @include('livewire.units.partials.modal-worker-assignment')
    @include('livewire.units.partials.modal-payroll-setup')
    @include('livewire.units.partials.modal-payroll-payment')
    @include('livewire.units.partials.modal-material-purchase')
    @include('livewire.units.partials.modal-viewer')
    @include('livewire.units.partials.modal-edit-unit')

    @if($unit->category !== 'infrastruktur' && !auth()->user()->isAdmin())
        @if(!auth()->user()->isMarketing())
            @include('livewire.units.partials.modal-booking')
            @include('livewire.units.partials.modal-direct-proposal')
        @endif
        @include('livewire.units.partials.modal-installment-payment')
        @include('livewire.units.partials.modal-setup-installment')
        @include('livewire.units.partials.modal-commission')
        @include('livewire.units.partials.modal-commission-payment')
        @include('livewire.units.partials.modal-convert-to-cash')
        @include('livewire.units.partials.modal-direct-spp')
    @endif
</div>
