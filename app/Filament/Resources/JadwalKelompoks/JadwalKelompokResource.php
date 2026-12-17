<?php

namespace App\Filament\Resources\JadwalKelompoks;

use App\Filament\Resources\JadwalKelompoks\Pages;
use App\Models\DetailPresensi;
use App\Models\JadwalKelompok;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class JadwalKelompokResource extends Resource
{
    protected static ?string $model = JadwalKelompok::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationLabel = 'Jadwal & Presensi';
    protected static ?string $modelLabel = 'Jadwal Sesi';
    protected static ?string $pluralModelLabel = 'Jadwal & Presensi';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('kelompok_id')
                    ->label('Kelompok Belajar')
                    ->relationship(
                        name: 'kelompok',
                        titleAttribute: 'nama_kelompok',
                    )
                    ->live()
                    ->afterStateUpdated(function ($state, Set $set) {
                        if ($state) {
                            $k = \App\Models\Kelompok::find($state);
                            if ($k) {
                                if ($k->jam_mulai) $set('jam_mulai', substr((string) $k->jam_mulai, 0, 5));
                                if ($k->jam_selesai) $set('jam_selesai', substr((string) $k->jam_selesai, 0, 5));
                            }
                        }
                    })
                    ->searchable()
                    ->preload()
                    ->required(),

                Select::make('tentor_id')
                    ->label('Tentor Pengajar')
                    ->options(fn () => \App\Models\User::query()->whereIn('role', ['TENTOR', 'ADMIN'])->orderBy('name')->pluck('name', 'id')->all())
                    ->default(fn () => auth()->user()?->isTentor() ? auth()->id() : null)
                    ->searchable()
                    ->preload()
                    ->placeholder('-- Pilih Tentor Pengajar --')
                    ->helperText('Catat tentor yang mengajar pada sesi pertemuan ini.'),

                DatePicker::make('tanggal_sesi')
                    ->label('Tanggal Pertemuan')
                    ->default(now())
                    ->required()
                    ->rule(fn (Get $get, ?JadwalKelompok $record): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($get, $record): void {
                        $kelompokId = (int) $get('kelompok_id');
                        if (! $kelompokId || blank($value)) {
                            return;
                        }

                        $date = Carbon::parse($value)->toDateString();

                        $duplicateSession = JadwalKelompok::query()
                            ->where('kelompok_id', $kelompokId)
                            ->whereDate('tanggal_sesi', $date)
                            ->when($record, fn (Builder $q) => $q->where('id', '!=', $record->id))
                            ->exists();

                        if ($duplicateSession) {
                            $fail('Jadwal untuk kelompok ini pada tanggal tersebut sudah terdaftar.');

                            return;
                        }

                        $ruang = trim((string) $get('ruang_kelas'));
                        $statusSesi = (string) ($get('status_sesi') ?? 'TERJADWAL');
                        if ($ruang === '' || $statusSesi === 'BATAL') {
                            return;
                        }

                        $targetKelompok = \App\Models\Kelompok::find($kelompokId);
                        $targetStart = $get('jam_mulai') ?: ($targetKelompok?->jam_mulai);
                        $targetEnd = $get('jam_selesai') ?: ($targetKelompok?->jam_selesai);
                        if (! $targetStart || ! $targetEnd) {
                            return;
                        }

                        $roomConflict = JadwalKelompok::query()
                            ->with('kelompok:id,nama_kelompok,jam_mulai,jam_selesai')
                            ->whereDate('tanggal_sesi', $date)
                            ->where('ruang_kelas', $ruang)
                            ->where('status_sesi', '!=', 'BATAL')
                            ->when($record, fn (Builder $q) => $q->where('id', '!=', $record->id))
                            ->get()
                            ->first(function (JadwalKelompok $other) use ($targetStart, $targetEnd): bool {
                                $otherStart = $other->jam_mulai ?: ($other->kelompok?->jam_mulai);
                                $otherEnd = $other->jam_selesai ?: ($other->kelompok?->jam_selesai);
                                if (! $otherStart || ! $otherEnd) {
                                    return false;
                                }

                                return $otherStart < $targetEnd && $otherEnd > $targetStart;
                            });

                        if ($roomConflict) {
                            $fail("Ruang {$ruang} sudah digunakan oleh {$roomConflict->kelompok?->nama_kelompok} pada tanggal dan jam tersebut.");
                        }
                    }),

                TimePicker::make('jam_mulai')
                    ->label('Jam Mulai')
                    ->default('15:30')
                    ->seconds(false)
                    ->live()
                    ->required(),

                TimePicker::make('jam_selesai')
                    ->label('Jam Selesai')
                    ->default('17:00')
                    ->seconds(false)
                    ->live()
                    ->required(),

                Select::make('ruang_kelas')
                    ->label('Ruang Kelas')
                    ->options(function (Get $get, ?JadwalKelompok $record) {
                        $allRooms = \App\Models\Ruangan::pluck('nama_ruangan', 'nama_ruangan')->toArray();
                        if (empty($allRooms)) {
                            $allRooms = [
                                'Ruang 1 (Utama)' => 'Ruang 1 (Utama)',
                                'Ruang 2 (AC)' => 'Ruang 2 (AC)',
                                'Ruang 3' => 'Ruang 3',
                                'Ruang Privat' => 'Ruang Privat',
                            ];
                        }

                        $date = $get('tanggal_sesi') ? Carbon::parse($get('tanggal_sesi'))->toDateString() : null;
                        $kelompokId = (int) $get('kelompok_id');
                        $targetKelompok = $kelompokId ? \App\Models\Kelompok::find($kelompokId) : null;
                        $targetStart = $get('jam_mulai') ?: ($targetKelompok?->jam_mulai);
                        $targetEnd = $get('jam_selesai') ?: ($targetKelompok?->jam_selesai);

                        if (! $date || ! $targetStart || ! $targetEnd) {
                            return $allRooms;
                        }

                        // Cari ruangan yang sedang bentrok/dipakai sesi lain pada tanggal & jam tersebut
                        $occupiedRooms = JadwalKelompok::query()
                            ->with('kelompok:id,nama_kelompok,jam_mulai,jam_selesai')
                            ->whereDate('tanggal_sesi', $date)
                            ->where('status_sesi', '!=', 'BATAL')
                            ->when($record, fn (Builder $q) => $q->where('id', '!=', $record->id))
                            ->get()
                            ->filter(function (JadwalKelompok $other) use ($targetStart, $targetEnd): bool {
                                $otherStart = $other->jam_mulai ?: ($other->kelompok?->jam_mulai);
                                $otherEnd = $other->jam_selesai ?: ($other->kelompok?->jam_selesai);
                                if (! $otherStart || ! $otherEnd) {
                                    return false;
                                }

                                return $otherStart < $targetEnd && $otherEnd > $targetStart;
                            })
                            ->pluck('ruang_kelas')
                            ->filter()
                            ->toArray();

                        // Saring ruangan yang bentrok sehingga tidak bisa dipilih
                        $availableRooms = [];
                        foreach ($allRooms as $rKey => $rLabel) {
                            if (! in_array($rKey, $occupiedRooms, true)) {
                                $availableRooms[$rKey] = $rLabel;
                            }
                        }

                        return $availableRooms;
                    })
                    ->searchable()
                    ->preload()
                    ->live(),

                Select::make('status_sesi')
                    ->label('Status Pertemuan')
                    ->options([
                        'TERJADWAL' => 'Terjadwal',
                        'SELESAI'   => 'Selesai',
                        'BATAL'     => 'Batal',
                    ])
                    ->default('TERJADWAL')
                    ->visibleOn('edit')
                    ->required(),

                TextInput::make('materi_pembahasan')
                    ->label('Materi Pembahasan')
                    ->placeholder('Contoh: Aljabar Linier & Matriks')
                    ->columnSpanFull(),

                Textarea::make('catatan_tentor')
                    ->label('Catatan Tentor')
                    ->placeholder('Catatan kendala atau tugas tambahan')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['kelompok', 'tentor', 'creator', 'updater']))
            ->defaultSort('tanggal_sesi', 'desc')
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading('Belum Ada Sesi Pertemuan')
            ->emptyStateDescription('Buat jadwal pertemuan baru untuk memulai pencatatan absensi.')
            ->columns([
                TextColumn::make('tanggal_sesi')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('kelompok.nama_kelompok')
                    ->label('Kelompok Belajar')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('tentor.name')
                    ->label('Tentor')
                    ->placeholder('-')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('ruang_kelas')
                    ->label('Ruangan')
                    ->badge()
                    ->color('info')
                    ->placeholder('-')
                    ->toggleable(),

                TextColumn::make('jam_sesi')
                    ->label('Waktu / Jam')
                    ->state(function (JadwalKelompok $record): string {
                        $mulai = $record->jam_mulai ? substr((string) $record->jam_mulai, 0, 5) : ($record->kelompok?->jam_mulai ? substr((string) $record->kelompok->jam_mulai, 0, 5) : '-');
                        $selesai = $record->jam_selesai ? substr((string) $record->jam_selesai, 0, 5) : ($record->kelompok?->jam_selesai ? substr((string) $record->kelompok->jam_selesai, 0, 5) : '-');
                        return ($mulai !== '-' && $selesai !== '-') ? "{$mulai} - {$selesai}" : ($record->kelompok?->jadwal_hari ?? '15:30 - 17:00 WIB');
                    })
                    ->icon('heroicon-m-clock')
                    ->color('gray')
                    ->toggleable(),

                TextColumn::make('status_sesi')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'SELESAI'   => 'success',
                        'TERJADWAL' => 'info',
                        'BATAL'     => 'danger',
                        default     => 'gray',
                    })
                    ->toggleable(),

                TextColumn::make('materi_pembahasan')
                    ->label('Materi')
                    ->limit(25)
                    ->placeholder('Belum diisi')
                    ->toggleable(),

                TextColumn::make('creator.name')
                    ->label('Dibuat Oleh')
                    ->placeholder('-')
                    ->description(fn (JadwalKelompok $record): ?string => $record->updater && $record->updated_by !== $record->created_by ? "Diubah: {$record->updater->name}" : null)
                    ->toggleable(),
            ])
            ->filters([
                \Filament\Tables\Filters\SelectFilter::make('kelompok_id')
                    ->label('Kelompok Belajar')
                    ->relationship('kelompok', 'nama_kelompok')
                    ->searchable()
                    ->preload(),
                \Filament\Tables\Filters\SelectFilter::make('tentor_id')
                    ->label('Tentor Pengajar')
                    ->relationship('tentor', 'name')
                    ->searchable()
                    ->preload(),
                \Filament\Tables\Filters\SelectFilter::make('status_sesi')
                    ->label('Status Sesi')
                    ->options([
                        'TERJADWAL' => 'Terjadwal',
                        'SELESAI' => 'Selesai',
                        'BATAL' => 'Batal',
                    ]),
            ])
            ->actions([
                // Action interaktif: Pop-up Modal Presensi Siswa (Admin bebas, Tentor +30m toleransi)
                Action::make('presensi')
                    ->iconButton()
                    ->icon('heroicon-o-clipboard-document-check')
                    ->color(fn (JadwalKelompok $record): string => $record->canDoPresensi(auth()->user()) ? 'success' : 'gray')
                    ->tooltip(fn (JadwalKelompok $record): string => $record->getPresensiStatusText(auth()->user()))
                    ->disabled(fn (JadwalKelompok $record): bool => ! $record->canDoPresensi(auth()->user()))
                    ->before(function (Action $action, JadwalKelompok $record): void {
                        if (! $record->canDoPresensi(auth()->user())) {
                            Notification::make()
                                ->title('Presensi Tidak Tersedia')
                                ->body($record->getPresensiStatusText(auth()->user()))
                                ->danger()
                                ->send();
                            $action->halt();
                        }
                    })
                    ->visible(function (JadwalKelompok $record): bool {
                        $user = auth()->user();

                        return (bool) ($user && ($user->isAdmin() || $user->isTentor()));
                    })
                    ->modalHeading(fn (JadwalKelompok $record) => 'Presensi Sesi: ' . ($record->kelompok?->nama_kelompok ?? '-'))
                    ->modalDescription('Tentukan status kehadiran untuk setiap siswa di kelompok ini.')
                    ->fillForm(function (JadwalKelompok $record): array {
                        // Tarik daftar siswa & presensi hanya saat modal presensi dibuka
                        $record->loadMissing(['kelompok.siswa', 'detailPresensi']);
                        $daftarSiswa = $record->kelompok?->siswa ?? collect();
                        $presensiTersimpan = $record->detailPresensi->keyBy('siswa_id');

                        return [
                            'daftar_kehadiran' => $daftarSiswa->map(function ($siswa) use ($presensiTersimpan) {
                                return [
                                    'siswa_id'   => $siswa->id,
                                    'nama_siswa' => $siswa->nama_lengkap . ($siswa->status_siswa !== 'AKTIF' ? " ({$siswa->status_siswa})" : ''),
                                    'status'     => $presensiTersimpan[$siswa->id]->status_kehadiran ?? 'HADIR',
                                ];
                            })->toArray(),
                        ];
                    })
                    ->form(fn () => [
                        Repeater::make('daftar_kehadiran')
                            ->label('Daftar Murid')
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false)
                            ->schema([
                                Hidden::make('siswa_id')
                                    ->required(),

                                TextInput::make('nama_siswa')
                                    ->label('Nama Siswa')
                                    ->disabled(),

                                Radio::make('status')
                                    ->label('Kehadiran')
                                    ->options([
                                        'HADIR' => 'Hadir',
                                        'IZIN'  => 'Izin',
                                        'SAKIT' => 'Sakit',
                                        'ALPA'  => 'Alpa',
                                    ])
                                    ->inline()
                                    ->required(),
                            ]),
                    ])
                    ->action(function (array $data, JadwalKelompok $record): void {
                        $user = auth()->user();
                        abort_unless(
                            $user && ($user->isAdmin() || $user->isTentor()),
                            403
                        );

                        $allowedSiswaIds = $record->kelompok()->first()?->siswa()->pluck('siswa.id')->all() ?? [];

                        foreach ($data['daftar_kehadiran'] as $item) {
                            $siswaId = (int) ($item['siswa_id'] ?? 0);
                            if (! in_array($siswaId, $allowedSiswaIds, true)) {
                                continue;
                            }

                            DetailPresensi::updateOrCreate(
                                [
                                    'jadwal_id' => $record->id,
                                    'siswa_id'  => $siswaId,
                                ],
                                [
                                    'status_kehadiran' => $item['status'],
                                    'dicatat_oleh'     => $user->id,
                                ]
                            );
                        }

                        $record->update(['status_sesi' => 'SELESAI']);
                        \App\Models\ActivityLog::record(
                            'Catat Presensi',
                            "Merekap presensi {$record->kelompok?->nama_kelompok} tanggal " . ($record->tanggal_sesi?->format('d/m/Y') ?? '-'),
                            $record
                        );

                        Notification::make()
                            ->title('Presensi berhasil disimpan')
                            ->success()
                            ->send();
                    }),

                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton()->visible(fn () => auth()->user()?->isAdmin() ?? false),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->visible(fn () => auth()->user()?->isAdmin() ?? false),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListJadwalKelompoks::route('/'),
            'create' => Pages\CreateJadwalKelompok::route('/create'),
            'edit'   => Pages\EditJadwalKelompok::route('/{record}/edit'),
        ];
    }
}