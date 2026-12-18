<?php

namespace App\Filament\Resources\Kelompoks;

use App\Filament\Resources\Kelompoks\Pages;
use App\Filament\Resources\Kelompoks\RelationManagers\SiswaRelationManager;
use App\Models\Kelompok;
use App\Models\MataPelajaran;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class KelompokResource extends Resource
{
    protected static ?string $model = Kelompok::class;

    protected static ?string $recordTitleAttribute = 'nama_kelompok';

    public static function canCreate(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationLabel = 'Kelompok Belajar';
    protected static ?string $modelLabel = 'Kelompok';
    protected static ?string $pluralModelLabel = 'Kelompok Belajar';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama_kelompok')
                    ->label('Nama Kelompok')
                    ->required()
                    ->placeholder('Contoh: Reguler 10 SMA Mat-1')
                    ->maxLength(255)
                    ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : $state)
                    ->unique(table: 'kelompok', column: 'nama_kelompok', ignoreRecord: true)
                    ->rule(fn (?Kelompok $record): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($record): void {
                        $normalized = mb_strtolower(trim((string) $value));
                        if ($normalized === '') {
                            return;
                        }

                        $exists = Kelompok::query()
                            ->when($record, fn (Builder $q) => $q->where('id', '!=', $record->id))
                            ->whereRaw('LOWER(TRIM(nama_kelompok)) = ?', [$normalized])
                            ->exists();

                        if ($exists) {
                            $fail('Nama kelompok belajar tersebut sudah terdaftar.');
                        }
                    }),

                // 1. Relasi BelongsTo ke Mata Pelajaran
                Select::make('mapel_id')
                    ->label('Mata Pelajaran')
                    ->relationship('mapel', 'nama_mapel')
                    ->searchable()
                    ->preload()
                    ->createOptionForm([
                        TextInput::make('nama_mapel')
                            ->label('Nama Mata Pelajaran')
                            ->placeholder('Contoh: Fisika / Kimia / Sosiologi')
                            ->required()
                            ->maxLength(255)
                            ->dehydrateStateUsing(fn (?string $state): ?string => filled($state) ? trim($state) : $state)
                            ->unique(table: 'mata_pelajaran', column: 'nama_mapel')
                            ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                                $normalized = mb_strtolower(trim((string) $value));
                                if ($normalized === '') {
                                    return;
                                }

                                $exists = MataPelajaran::query()
                                    ->whereRaw('LOWER(TRIM(nama_mapel)) = ?', [$normalized])
                                    ->exists();

                                if ($exists) {
                                    $fail('Mata pelajaran dengan nama tersebut sudah terdaftar.');
                                }
                            }),
                    ])
                    ->required(),

                Select::make('jenjang')
                    ->label('Jenjang')
                    ->options([
                        'TK' => 'TK',
                        'SD' => 'SD',
                        'SMP' => 'SMP',
                        'SMA' => 'SMA/SMK',
                    ])
                    ->live()
                    ->afterStateUpdated(fn ($set) => $set('tingkat_kelas', null))
                    ->placeholder('-- Pilih Jenjang --')
                    ->searchable()
                    ->required(),

                Select::make('tingkat_kelas')
                    ->label('Tingkat Kelas')
                    ->options(function ($get): array {
                        return match ($get('jenjang')) {
                            'TK' => ['TK A' => 'TK A', 'TK B' => 'TK B'],
                            'SD' => ['1 SD' => '1 SD', '2 SD' => '2 SD', '3 SD' => '3 SD', '4 SD' => '4 SD', '5 SD' => '5 SD', '6 SD' => '6 SD'],
                            'SMP' => ['7 SMP' => '7 SMP', '8 SMP' => '8 SMP', '9 SMP' => '9 SMP'],
                            'SMA' => ['10 SMA' => '10 SMA / SMK', '11 SMA' => '11 SMA / SMK', '12 SMA' => '12 SMA / SMK', 'Alumni' => 'Alumni'],
                            default => [],
                        };
                    })
                    ->placeholder('-- Pilih Tingkat Kelas --')
                    ->searchable()
                    ->required(),

                TextInput::make('jadwal_hari')
                    ->label('Jadwal Hari')
                    ->placeholder('Contoh: Senin & Rabu')
                    ->required(),

                TimePicker::make('jam_mulai')
                    ->label('Jam Mulai')
                    ->required(),

                TimePicker::make('jam_selesai')
                    ->label('Jam Selesai')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn($query) => $query->with(['mapel']))
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('nama_kelompok')
                    ->label('Kelompok')
                    ->searchable(isIndividual: false)
                    ->sortable(),

                TextColumn::make('mapel.nama_mapel')
                    ->label('Mata Pelajaran')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('jenjang')
                    ->label('Jenjang')
                    ->state(fn (Kelompok $record): ?string => $record->resolvedJenjang())
                    ->formatStateUsing(fn (?string $state): string => in_array(strtoupper((string) $state), ['SMA', 'SMK', 'UTBK'], true) ? 'SMA/SMK' : (string) $state)
                    ->badge()
                    ->color(fn (?string $state): string => match (strtoupper((string) $state)) {
                        'TK' => 'warning',
                        'SD' => 'info',
                        'SMP' => 'primary',
                        'SMA', 'SMA/SMK', 'SMK', 'UTBK' => 'success',
                        default => 'gray',
                    })
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('tingkat_kelas')
                    ->label('Kelas')
                    ->state(fn (Kelompok $record): string => $record->resolvedTingkatKelas() ?: '-')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('jadwal_hari')
                    ->label('Hari')
                    ->toggleable(),

                TextColumn::make('jam_mulai')
                    ->label('Jam')
                    ->formatStateUsing(fn ($record) => substr($record->jam_mulai, 0, 5) . ' - ' . substr($record->jam_selesai, 0, 5))
                    ->toggleable(),

                // Menghitung jumlah siswa dalam kelompok
                TextColumn::make('siswa_count')
                    ->counts('siswa')
                    ->label('Jml Siswa')
                    ->alignCenter()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('jenjang')
                    ->label('Filter Jenjang')
                    ->options([
                        'TK' => 'TK',
                        'SD' => 'SD',
                        'SMP' => 'SMP',
                        'SMA' => 'SMA/SMK',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = strtoupper(trim((string) ($data['value'] ?? '')));
                        if ($value === '') {
                            return $query;
                        }

                        $matchingIds = Kelompok::matchingIdsForJenjang($value);

                        return empty($matchingIds)
                            ? $query->whereRaw('1 = 0')
                            : $query->whereIn('kelompok.id', $matchingIds);
                    }),
            ])
            ->actions([
                ViewAction::make()->iconButton(),
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton()->visible(fn () => auth()->user()?->isAdmin() ?? false),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])->emptyStateHeading('Belum Ada Data Kelompok');
    }

    public static function getRelations(): array
    {
        return [
            SiswaRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListKelompoks::route('/'),
            'create' => Pages\CreateKelompok::route('/create'),
            'view' => Pages\ViewKelompok::route('/{record}'),
            'edit' => Pages\EditKelompok::route('/{record}/edit'),
        ];
    }
}