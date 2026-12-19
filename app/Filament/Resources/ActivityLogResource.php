<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ActivityLogResource\Pages;
use App\Models\ActivityLog;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ActivityLogResource extends Resource
{
    protected static ?string $model = ActivityLog::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static \UnitEnum|string|null $navigationGroup = 'Sistem';
    protected static ?string $navigationLabel = 'Riwayat Perubahan';
    protected static ?string $modelLabel = 'Riwayat';
    protected static ?string $pluralModelLabel = 'Riwayat Perubahan';
    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user !== null && ($user->isAdmin() || $user->isTentor());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        /** @var User|null $user */
        $user = auth()->user();
        if ($user && ! $user->isAdmin()) {
            $query->whereIn('subject_type', [
                'JadwalKelompok',
                'DetailPresensi',
                'Kelompok',
                'MataPelajaran',
                'Ruangan',
                'Siswa',
            ]);
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu (WIB)')
                    ->timezone('Asia/Jakarta')
                    ->dateTime('d M Y H:i:s')
                    ->sortable(),

                TextColumn::make('user_name')
                    ->label('Pengguna')
                    ->searchable(),

                TextColumn::make('user_role')
                    ->label('Peran')
                    ->badge()
                    ->placeholder('-'),

                TextColumn::make('action')
                    ->label('Aksi')
                    ->badge()
                    ->color(fn (ActivityLog $record): string => match ($record->event) {
                        'created' => 'success',
                        'updated' => 'info',
                        'deleted' => 'danger',
                        'restored' => 'warning',
                        default => 'gray',
                    })
                    ->searchable(),

                TextColumn::make('description')
                    ->label('Keterangan')
                    ->wrap()
                    ->searchable()
                    ->description(fn (ActivityLog $record): ?string => $record->changeSummary(), position: 'below'),
            ])
            ->filters([
                SelectFilter::make('subject_type')
                    ->label('Jenis Data')
                    ->options(fn (): array => self::getEloquentQuery()
                        ->whereNotNull('subject_type')
                        ->distinct()
                        ->orderBy('subject_type')
                        ->pluck('subject_type', 'subject_type')
                        ->all()),

                SelectFilter::make('event')
                    ->label('Jenis Aksi')
                    ->options([
                        'created' => 'Tambah',
                        'updated' => 'Ubah',
                        'deleted' => 'Hapus',
                        'restored' => 'Pulihkan',
                    ]),

                SelectFilter::make('user_id')
                    ->label('Pengguna')
                    ->relationship('user', 'name')
                    ->searchable(),
            ])
            ->recordActions([])
            ->toolbarActions([])
            ->emptyStateHeading('Belum Ada Riwayat')
            ->emptyStateDescription('Setiap tambah, ubah, atau hapus data akan tercatat di sini.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActivityLogs::route('/'),
        ];
    }
}
