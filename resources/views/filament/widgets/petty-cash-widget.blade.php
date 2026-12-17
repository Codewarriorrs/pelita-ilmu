@php
    $latest = \App\Models\PettyCash::query()->with('updater')->latest('id')->first();
    $currentSaldo = $latest ? (int) $latest->saldo : 0;
    $currentNote = $latest?->catatan;
    $updatedAt = $latest?->updated_at?->timezone('Asia/Jakarta')->format('d M Y H:i');
    $updaterName = $latest?->updater?->name;
@endphp

<x-filament-widgets::widget>
    <div style="position: relative; border-radius: 0.75rem; border: 1px solid #e2e8f0; background-color: #ffffff; padding: 1.25rem; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);">
        <span data-new-badge="widget_petty_cash"
              class="new-feature-badge"
              style="position: absolute; top: -9px; right: 14px;">NEW</span>

        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;">
            <div style="min-width: 0; flex: 1 1 260px;">
                <div style="display: flex; align-items: center; gap: 0.625rem;">
                    <span style="display: inline-flex; width: 34px; height: 34px; min-width: 34px; align-items: center; justify-content: center; border-radius: 0.5rem; background-color: #f0fdfa; color: #0f766e; border: 1px solid #99f6e4; flex-shrink: 0;">
                        <x-heroicon-o-wallet style="width: 18px; height: 18px; min-width: 18px; max-width: 18px; flex-shrink: 0;" />
                    </span>
                    <div style="min-width: 0;">
                        <h3 style="margin: 0; font-size: 0.875rem; font-weight: 700; color: #0f172a; line-height: 1.3;">
                            Saldo Dompet / Petty Cash Operasional
                        </h3>
                        <p style="margin: 2px 0 0 0; font-size: 0.75rem; color: #64748b; line-height: 1.4;">
                            Uang kas lapangan yang dipegang admin (terpisah dari pemasukan SPP).
                        </p>
                    </div>
                </div>

                <div style="padding-top: 0.625rem; display: flex; flex-wrap: wrap; align-items: baseline; gap: 0.75rem;">
                    <span style="font-size: 1.5rem; font-weight: 800; letter-spacing: -0.025em; color: #0f766e; line-height: 1.2;">
                        Rp {{ number_format($currentSaldo, 0, ',', '.') }}
                    </span>
                    @if($updatedAt)
                        <span style="font-size: 0.75rem; color: #64748b;">
                            Terakhir diperbarui {{ $updatedAt }} WIB{{ $updaterName ? " oleh {$updaterName}" : '' }}
                        </span>
                    @endif
                </div>

                @if($currentNote)
                    <p style="margin: 0.375rem 0 0 0; font-size: 0.75rem; color: #475569;">
                        Catatan: {{ $currentNote }}
                    </p>
                @endif
            </div>

            <div style="flex-shrink: 0;">
                <button type="button"
                        wire:click="openEditModal"
                        data-dismiss-new-badge="widget_petty_cash"
                        style="display: inline-flex; align-items: center; gap: 0.5rem; border-radius: 0.5rem; background-color: #0f766e; padding: 0.55rem 1rem; font-size: 0.75rem; font-weight: 700; color: #ffffff; border: none; cursor: pointer; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);">
                    <x-heroicon-o-pencil-square style="width: 16px; height: 16px; min-width: 16px; max-width: 16px; flex-shrink: 0;" />
                    <span>Sesuaikan Saldo Dompet</span>
                </button>
            </div>
        </div>

        @if($showModal)
            <div style="position: fixed; inset: 0; z-index: 9999; display: flex; align-items: center; justify-content: center; background-color: rgba(0, 0, 0, 0.5); padding: 1rem;">
                <div style="width: 100%; max-width: 28rem; border-radius: 1rem; background-color: #ffffff; padding: 1.5rem; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15); border: 1px solid #e2e8f0;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
                        <h4 style="margin: 0; font-size: 1rem; font-weight: 700; color: #0f172a;">Sesuaikan Saldo Petty Cash</h4>
                        <button type="button" wire:click="$set('showModal', false)" style="background: transparent; border: none; color: #94a3b8; font-size: 1rem; font-weight: 700; cursor: pointer;">✕</button>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #334155; margin-bottom: 0.25rem;">
                                Nominal Uang di Dompet Sekarang (Rp)
                            </label>
                            <input type="number"
                                   wire:model="saldo"
                                   min="0"
                                   step="500"
                                   style="width: 100%; box-sizing: border-box; border-radius: 0.5rem; border: 1px solid #cbd5e1; padding: 0.5rem 0.75rem; font-size: 0.875rem; color: #0f172a;" />
                        </div>

                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #334155; margin-bottom: 0.25rem;">
                                Catatan / Keperluan Operasional
                            </label>
                            <textarea wire:model="catatan"
                                      rows="2"
                                      placeholder="Contoh: Sisa kas setelah beli spidol & fotokopi modul"
                                      style="width: 100%; box-sizing: border-box; border-radius: 0.5rem; border: 1px solid #cbd5e1; padding: 0.5rem 0.75rem; font-size: 0.875rem; color: #0f172a;"></textarea>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 0.5rem; padding-top: 1rem;">
                        <button type="button"
                                wire:click="$set('showModal', false)"
                                style="border-radius: 0.5rem; border: 1px solid #cbd5e1; background-color: #ffffff; padding: 0.5rem 1rem; font-size: 0.75rem; font-weight: 600; color: #334155; cursor: pointer;">
                            Batal
                        </button>
                        <button type="button"
                                wire:click="savePettyCash"
                                style="border-radius: 0.5rem; border: none; background-color: #0f766e; padding: 0.5rem 1rem; font-size: 0.75rem; font-weight: 700; color: #ffffff; cursor: pointer;">
                            Simpan Saldo
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
