<?php

namespace App\Filament\Widgets;

use App\Models\ActivityLog;
use App\Models\PettyCash;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;

class PettyCashWidget extends Widget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.petty-cash-widget';

    public int|float|string $saldo = 0;

    public string $catatan = '';

    public bool $showModal = false;

    public static function canView(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    protected function getViewData(): array
    {
        return [
            'latestPettyCash' => PettyCash::query()->with('updater')->latest('id')->first(),
        ];
    }

    public function mount(): void
    {
        $latest = PettyCash::query()->with('updater')->latest('id')->first();
        $this->saldo = $latest ? (int) $latest->saldo : 0;
        $this->catatan = (string) ($latest?->catatan ?? '');
    }

    public function openEditModal(): void
    {
        $latest = PettyCash::query()->latest('id')->first();
        $this->saldo = $latest ? (int) $latest->saldo : 0;
        $this->catatan = (string) ($latest?->catatan ?? '');
        $this->showModal = true;
    }

    public function savePettyCash(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $cleanSaldo = max(0, (int) preg_replace('/[^0-9]/', '', (string) $this->saldo));
        $cleanNote = trim($this->catatan);

        $record = PettyCash::create([
            'saldo' => $cleanSaldo,
            'catatan' => $cleanNote !== '' ? $cleanNote : null,
            'updated_by' => auth()->id(),
        ]);

        ActivityLog::record(
            'Update Petty Cash',
            'Memperbarui Saldo Dompet / Petty Cash menjadi Rp ' . number_format($cleanSaldo, 0, ',', '.') . ($cleanNote !== '' ? " ({$cleanNote})" : ''),
            $record
        );

        $this->saldo = $cleanSaldo;
        $this->showModal = false;

        Notification::make()
            ->title('Saldo Petty Cash diperbarui')
            ->body('Saldo dompet operasional berhasil disimpan: Rp ' . number_format($cleanSaldo, 0, ',', '.'))
            ->success()
            ->send();
    }
}
