<?php

namespace App\Filament\Widgets;

use App\Models\ActivityLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class ActivityLogWidget extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->check();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(ActivityLog::query()->with('user')->latest('id'))
            ->heading('Log Aktivitas Tentor & Admin')
            ->description('Rekaman perubahan jadwal, presensi, dan operasional bimbel secara real-time.')
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu (WIB)')
                    ->timezone('Asia/Jakarta')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label('Pengguna')
                    ->default('Sistem')
                    ->searchable(),

                TextColumn::make('user_role')
                    ->label('Peran')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'ADMIN' => 'warning',
                        'TENTOR' => 'info',
                        default => 'gray',
                    })
                    ->placeholder('-'),

                TextColumn::make('action')
                    ->label('Aksi')
                    ->badge()
                    ->color('success')
                    ->searchable(),

                TextColumn::make('description')
                    ->label('Keterangan')
                    ->wrap()
                    ->searchable(),
            ])
            ->emptyStateHeading('Belum Ada Aktivitas Tercatat')
            ->emptyStateDescription('Aktivitas pembuatan sesi, pencatatan presensi, dan perubahan data akan muncul di sini.');
    }
}
