@php
    $latest = \App\Models\PettyCash::query()->with('updater')->latest('id')->first();
    $currentSaldo = $latest ? (int) $latest->saldo : 0;
    $currentNote = $latest?->catatan;
    $updatedAt = $latest?->updated_at?->timezone('Asia/Jakarta')->format('d M Y H:i');
    $updaterName = $latest?->updater?->name;
@endphp

<x-filament-widgets::widget>
    <div class="relative rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <span data-new-badge="widget_petty_cash"
              class="new-feature-badge absolute -top-2 -right-2 px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider shadow-sm border border-black"
              style="background-color: #009688; color: #FFE500;">NEW</span>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-teal-50 text-teal-700 border border-teal-200">
                        <x-heroicon-o-wallet class="w-4 h-4" />
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                            Saldo Dompet / Petty Cash Operasional
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Uang kas lapangan yang dipegang admin (terpisah dari pemasukan SPP).
                        </p>
                    </div>
                </div>

                <div class="pt-2 flex flex-wrap items-baseline gap-3">
                    <span class="text-2xl font-extrabold tracking-tight text-teal-700 dark:text-teal-400">
                        Rp {{ number_format($currentSaldo, 0, ',', '.') }}
                    </span>
                    @if($updatedAt)
                        <span class="text-xs text-gray-500">
                            Terakhir diperbarui {{ $updatedAt }} WIB{{ $updaterName ? " oleh {$updaterName}" : '' }}
                        </span>
                    @endif
                </div>

                @if($currentNote)
                    <p class="text-xs text-gray-600 dark:text-gray-300">
                        Catatan: {{ $currentNote }}
                    </p>
                @endif
            </div>

            <div class="shrink-0">
                <button type="button"
                        wire:click="openEditModal"
                        data-dismiss-new-badge="widget_petty_cash"
                        class="relative inline-flex items-center gap-2 rounded-lg bg-teal-700 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-teal-800 transition-colors">
                    <x-heroicon-o-pencil-square class="w-4 h-4" />
                    <span>Sesuaikan Saldo Dompet</span>
                </button>
            </div>
        </div>

        @if($showModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl border border-gray-200 dark:bg-gray-900 dark:border-gray-700 space-y-4">
                    <div class="flex items-center justify-between">
                        <h4 class="text-base font-bold text-gray-900 dark:text-white">Sesuaikan Saldo Petty Cash</h4>
                        <button type="button" wire:click="$set('showModal', false)" class="text-gray-400 hover:text-gray-600 text-sm font-bold">✕</button>
                    </div>

                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                Nominal Uang di Dompet Sekarang (Rp)
                            </label>
                            <input type="number"
                                   wire:model="saldo"
                                   min="0"
                                   step="500"
                                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-teal-600 focus:ring-teal-600 dark:bg-gray-800 dark:border-gray-600 dark:text-white" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                Catatan / Keperluan Operasional
                            </label>
                            <textarea wire:model="catatan"
                                      rows="2"
                                      placeholder="Contoh: Sisa kas setelah beli spidol & fotokopi modul"
                                      class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-teal-600 focus:ring-teal-600 dark:bg-gray-800 dark:border-gray-600 dark:text-white"></textarea>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button"
                                wire:click="$set('showModal', false)"
                                class="rounded-lg border border-gray-300 px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                            Batal
                        </button>
                        <button type="button"
                                wire:click="savePettyCash"
                                class="rounded-lg bg-teal-700 px-4 py-2 text-xs font-bold text-white hover:bg-teal-800">
                            Simpan Saldo
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
