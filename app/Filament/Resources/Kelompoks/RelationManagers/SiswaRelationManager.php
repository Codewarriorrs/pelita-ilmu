<?php

namespace App\Filament\Resources\Kelompoks\RelationManagers;

use App\Models\ActivityLog;
use App\Models\Kelompok;
use App\Models\Siswa;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SiswaRelationManager extends RelationManager
{
    protected static string $relationship = 'siswa';

    protected static ?string $title = 'Daftar Siswa Anggota Kelompok Ini';

    protected static ?string $recordTitleAttribute = 'nama_lengkap';

    public function isReadOnly(): bool
    {
        return ! (auth()->user()?->isAdmin() ?? false);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama_lengkap')
                    ->label('Nama Lengkap')
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->where('siswa.status_siswa', '!=', 'NONAKTIF'))
            ->columns([
                TextColumn::make('nama_lengkap')
                    ->label('Nama Siswa')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('asal_sekolah')
                    ->label('Asal Sekolah')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('kategori_kelas')
                    ->label('Kelas / Jenjang')
                    ->toggleable(),

                TextColumn::make('no_telp_siswa')
                    ->label('No. Telp Siswa')
                    ->icon('heroicon-m-phone')
                    ->toggleable(),

                TextColumn::make('no_telp_ortu')
                    ->label('No. Telp Orang Tua')
                    ->icon('heroicon-m-phone')
                    ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                    ->toggleable(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->label('Tambah Siswa ke Kelompok Ini')
                    ->preloadRecordSelect()
                    ->recordSelectSearchColumns(['nama_lengkap', 'asal_sekolah'])
                    ->recordSelectOptionsQuery(function ($query) {
                        $query->where('siswa.status_siswa', '!=', 'NONAKTIF')
                            ->select(['siswa.id', 'siswa.nama_lengkap', 'siswa.asal_sekolah', 'siswa.kelas', 'siswa.kategori_kelas', 'siswa.status_siswa']);

                        /** @var Kelompok $kelompok */
                        $kelompok = $this->getOwnerRecord();
                        $groupScope = Kelompok::resolveClassScope($kelompok->tingkat_kelas ?: $kelompok->nama_kelompok, $kelompok->jenjang);

                        if ($groupScope['jenjang'] !== null || $groupScope['tingkat'] !== null) {
                            $matchingIds = Siswa::query()
                                ->where('status_siswa', '!=', 'NONAKTIF')
                                ->get(['id', 'kelas', 'kategori_kelas'])
                                ->filter(fn (Siswa $s): bool => $kelompok->matchesStudentClass($s->kelas, $s->kategori_kelas))
                                ->pluck('id')
                                ->all();

                            empty($matchingIds)
                                ? $query->whereRaw('1 = 0')
                                : $query->whereIn('siswa.id', $matchingIds);
                        }

                        return $query;
                    })
                    ->after(function (array $data, $livewire): void {
                        $ids = $data['recordId'] ?? [];
                        $ids = array_filter(is_array($ids) ? $ids : [$ids]);
                        $kelompok = $livewire->getOwnerRecord();

                        foreach (Siswa::whereIn('id', $ids)->get(['id', 'nama_lengkap']) as $siswa) {
                            ActivityLog::record('Tambah Anggota Kelompok', "{$siswa->nama_lengkap} ditambahkan ke {$kelompok->nama_kelompok}", $kelompok);
                        }
                    })
                    ->authorize(fn () => auth()->user()?->isAdmin() ?? false)
                    ->visible(fn () => auth()->user()?->isAdmin() ?? false),
            ])
            ->actions([
                DetachAction::make()
                    ->label('Keluarkan dari Kelompok')
                    ->after(function (Siswa $record, $livewire): void {
                        $kelompok = $livewire->getOwnerRecord();
                        ActivityLog::record('Keluarkan Anggota Kelompok', "{$record->nama_lengkap} dikeluarkan dari {$kelompok->nama_kelompok}", $kelompok);
                    })
                    ->authorize(fn () => auth()->user()?->isAdmin() ?? false)
                    ->visible(fn () => auth()->user()?->isAdmin() ?? false),
            ])
            ->emptyStateHeading('Belum Ada Siswa di Kelompok Ini')
            ->emptyStateDescription('Klik "Tambah Siswa ke Kelompok Ini" untuk mendaftarkan siswa.')
            ->emptyStateIcon('heroicon-o-user-group');
    }
}
