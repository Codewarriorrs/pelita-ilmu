<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PendaftaranResource\Pages;
use App\Models\ActivityLog;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PendaftaranResource extends Resource
{
    protected static ?string $model = Pendaftaran::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-plus';

    protected static \UnitEnum|string|null $navigationGroup = 'Kesiswaan';
    protected static ?string $navigationLabel = 'Pendaftaran Online';
    protected static ?string $modelLabel = 'Pendaftaran Online';
    protected static ?string $pluralModelLabel = 'Pendaftaran Online';
    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = auth()->user();

        return $user?->isAdmin() ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama_lengkap')
                    ->label('Nama Lengkap')
                    ->required()
                    ->maxLength(255),

                TextInput::make('nama_panggilan')
                    ->label('Nama Panggilan')
                    ->maxLength(50),

                TextInput::make('asal_sekolah')
                    ->label('Asal Sekolah')
                    ->maxLength(255),

                Select::make('minat_program')
                    ->label('Minat Program / Kelas')
                    ->options(fn (?Pendaftaran $record): array => self::minatProgramOptions($record))
                    ->placeholder('-- Pilih Minat Program / Kelas --')
                    ->disabled(fn (?Pendaftaran $record): bool => self::isLockedAfterAccepted($record))
                    ->dehydrated(fn (?Pendaftaran $record): bool => ! self::isLockedAfterAccepted($record))
                    ->helperText(fn (?Pendaftaran $record): ?string => self::isLockedAfterAccepted($record)
                        ? 'Terkunci: Minat Program tidak dapat diubah setelah status DITERIMA.'
                        : null),

                Select::make('paket_pendaftaran')
                    ->label('Pilihan Pendaftaran')
                    ->options(fn (?Pendaftaran $record): array => self::paketPendaftaranOptions($record))
                    ->placeholder('-- Pilih Pilihan Pendaftaran --')
                    ->live()
                    ->afterStateUpdated(function (?string $state, Set $set): void {
                        if ($state === 'Hanya Pendaftaran') {
                            $set('ukuran_kaos', null);
                        }
                    })
                    ->disabled(fn (?Pendaftaran $record): bool => self::isLockedAfterAccepted($record))
                    ->dehydrated(fn (?Pendaftaran $record): bool => ! self::isLockedAfterAccepted($record))
                    ->helperText(fn (?Pendaftaran $record): ?string => self::isLockedAfterAccepted($record)
                        ? 'Terkunci: Pilihan Pendaftaran tidak dapat diubah setelah status DITERIMA.'
                        : null),

                Select::make('ukuran_kaos')
                    ->label('Ukuran Kaos')
                    ->options(fn (?Pendaftaran $record): array => self::ukuranKaosOptions($record))
                    ->placeholder('-- Tidak Memilih Kaos / Pilih Ukuran --')
                    ->nullable()
                    ->required(fn (?Pendaftaran $record, Get $get): bool => ! self::isLockedAfterAccepted($record)
                        && str_contains((string) $get('paket_pendaftaran'), 'Dengan Kaos'))
                    ->disabled(fn (?Pendaftaran $record, Get $get): bool => self::isLockedAfterAccepted($record)
                        || $get('paket_pendaftaran') === 'Hanya Pendaftaran')
                    ->dehydrated(fn (?Pendaftaran $record): bool => ! self::isLockedAfterAccepted($record))
                    ->helperText(fn (?Pendaftaran $record): ?string => self::isLockedAfterAccepted($record)
                        ? 'Terkunci: Ukuran Kaos tidak dapat diubah setelah status DITERIMA.'
                        : 'Wajib dipilih apabila Pilihan Pendaftaran menggunakan Kaos.'),

                TextInput::make('nomor_wa')
                    ->label('Nomor WhatsApp')
                    ->tel()
                    ->required()
                    ->maxLength(20),

                Select::make('status_tindak_lanjut')
                    ->label('Status Tindak Lanjut')
                    ->options([
                        'BARU' => 'Baru Masuk',
                        'DIHUBUNGI' => 'Sudah Dihubungi',
                        'DITERIMA' => 'Diterima Jadi Siswa',
                    ])
                    ->default('BARU')
                    ->required(),

                DateTimePicker::make('tanggal_masuk')
                    ->label('Tanggal Masuk')
                    ->default(now())
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('tanggal_masuk', 'desc')
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('nama_lengkap')
                    ->label('Calon Siswa')
                    ->html()
                    ->formatStateUsing(function (Pendaftaran $record): string {
                        $html = '<div class="space-y-1">';
                        $html .= '<div class="font-bold text-gray-900 leading-snug">' . e($record->nama_lengkap) . '</div>';

                        $details = [];
                        if (!empty($record->nama_panggilan)) {
                            $details[] = '<span class="text-gray-500 font-medium">Panggilan:</span> ' . e($record->nama_panggilan);
                        }
                        if (!empty($record->asal_sekolah)) {
                            $details[] = '<span class="text-gray-500 font-medium">Sekolah:</span> ' . e($record->asal_sekolah);
                        }
                        if (!empty($record->nama_ortu)) {
                            $details[] = '<span class="text-gray-500 font-medium">Ortu:</span> ' . e($record->nama_ortu);
                        }

                        if (!empty($details)) {
                            $html .= '<ul class="space-y-0.5 text-xs text-gray-600 list-disc list-inside">';
                            foreach ($details as $detail) {
                                $html .= '<li>' . $detail . '</li>';
                            }
                            $html .= '</ul>';
                        }

                        $html .= '</div>';
                        return $html;
                    })
                    ->searchable(['nama_lengkap', 'asal_sekolah', 'nama_ortu'])
                    ->sortable(),

                TextColumn::make('kelas')
                    ->label('Kelas & Jenjang')
                    ->html()
                    ->formatStateUsing(function (Pendaftaran $record): string {
                        $kelas = $record->kelas ?: '-';
                        $upper = strtoupper($kelas);

                        $badgeClass = 'inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-gray-100 text-gray-800';
                        if (str_contains($upper, 'SD')) {
                            $badgeClass = 'inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200';
                        } elseif (str_contains($upper, 'SMP')) {
                            $badgeClass = 'inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200';
                        } elseif (str_contains($upper, 'SMA') || str_contains($upper, 'SMK') || str_contains($upper, 'UTBK')) {
                            $badgeClass = 'inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200';
                        }

                        $html = '<div class="space-y-1">';
                        $html .= '<div><span class="' . $badgeClass . '">' . e($kelas) . '</span></div>';

                        $details = [];
                        if (!empty($record->kategori_kelas)) {
                            $details[] = e($record->kategori_kelas);
                        }

                        if (!empty($details)) {
                            $html .= '<ul class="space-y-0.5 text-xs text-gray-600 list-disc list-inside">';
                            foreach ($details as $detail) {
                                $html .= '<li>' . $detail . '</li>';
                            }
                            $html .= '</ul>';
                        }

                        $html .= '</div>';
                        return $html;
                    })
                    ->searchable(['kelas', 'kategori_kelas'])
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('program_belajar')
                    ->label('Program Belajar')
                    ->html()
                    ->formatStateUsing(function (Pendaftaran $record): string {
                        $progName = $record->program_belajar ?: $record->program_clean;

                        $html = '<div class="space-y-1">';
                        $html .= '<div class="font-semibold text-gray-900 leading-snug">' . e($progName) . '</div>';

                        $details = [];
                        if (!empty($record->mapel_list)) {
                            $details[] = e(implode(', ', $record->mapel_list));
                        }

                        if (!empty($record->minat_program) && preg_match('/(Dengan Kaos.*?)(?:\(|$)/i', $record->minat_program, $m)) {
                            $details[] = '<span class="text-gray-500 font-medium">Tambahan:</span> ' . e(trim($m[1]));
                        }

                        if (!empty($details)) {
                            $html .= '<ul class="space-y-0.5 text-xs text-gray-600 list-disc list-inside">';
                            foreach ($details as $detail) {
                                $html .= '<li>' . $detail . '</li>';
                            }
                            $html .= '</ul>';
                        }

                        $html .= '</div>';
                        return $html;
                    })
                    ->wrap()
                    ->searchable(['program_belajar', 'minat_program'])
                    ->toggleable(),

                TextColumn::make('status_tindak_lanjut')
                    ->label('Status & Tanggal')
                    ->html()
                    ->formatStateUsing(function (Pendaftaran $record): string {
                        $status = $record->status_tindak_lanjut ?: 'BARU';
                        $badgeStyle = match ($status) {
                            'DITERIMA' => 'display: inline-block; white-space: nowrap; padding: 3px 10px; font-size: 11px; font-weight: 800; color: #ffffff; background-color: #16a34a; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.03em;',
                            'DIHUBUNGI' => 'display: inline-block; white-space: nowrap; padding: 3px 10px; font-size: 11px; font-weight: 800; color: #ffffff; background-color: #2563eb; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.03em;',
                            'BARU' => 'display: inline-block; white-space: nowrap; padding: 3px 10px; font-size: 11px; font-weight: 800; color: #78350f; background-color: #eab308; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.03em;',
                            default => 'display: inline-block; white-space: nowrap; padding: 3px 10px; font-size: 11px; font-weight: 800; color: #ffffff; background-color: #4b5563; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.03em;',
                        };
                        $label = match ($status) {
                            'DITERIMA' => 'DITERIMA',
                            'DIHUBUNGI' => 'DIHUBUNGI',
                            'BARU' => 'BARU MASUK',
                            default => $status,
                        };

                        $html = '<div class="space-y-1 whitespace-nowrap">';
                        $html .= '<div><span style="' . $badgeStyle . '">' . e($label) . '</span></div>';

                        $tgl = $record->tanggal_masuk ? $record->tanggal_masuk->format('d M Y, H:i') : '-';
                        $html .= '<div class="text-xs text-gray-600 whitespace-nowrap">' . e($tgl) . '</div>';

                        $html .= '</div>';
                        return $html;
                    })
                    ->sortable(['tanggal_masuk'])
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status_tindak_lanjut')
                    ->label('Status Tindak Lanjut')
                    ->options([
                        'BARU' => 'Baru Masuk',
                        'DIHUBUNGI' => 'Sudah Dihubungi',
                        'DITERIMA' => 'Diterima',
                    ]),
            ])
            ->actions([
                Action::make('hubungi_wa')
                    ->label('WA')
                    ->tooltip('Hubungi via WhatsApp')
                    ->icon('heroicon-m-chat-bubble-left-right')
                    ->color('success')
                    ->button()
                    ->url(fn (Pendaftaran $record): string => $record->wa_url)
                    ->openUrlInNewTab()
                    ->action(function (Pendaftaran $record): void {
                        if ($record->status_tindak_lanjut === 'BARU') {
                            $record->update(['status_tindak_lanjut' => 'DIHUBUNGI']);
                        }
                    }),

                Action::make('tinjau_verifikasi')
                    ->label('Tinjau & Verifikasi')
                    ->icon('heroicon-o-check-badge')
                    ->color('primary')
                    ->disabled(fn (Pendaftaran $record): bool => $record->status_tindak_lanjut === 'DITERIMA')
                    ->tooltip(fn (Pendaftaran $record): ?string => $record->status_tindak_lanjut === 'DITERIMA' ? 'Sudah diverifikasi' : null)
                    ->modalHeading(fn (Pendaftaran $record): string => "Tinjau & Verifikasi Pendaftaran: {$record->nama_lengkap}")
                    ->modalDescription('Periksa kelengkapan data calon siswa, tentukan biaya bulanan, dan tempatkan ke kelompok belajar yang tersedia sebelum menerima siswa.')
                    ->modalSubmitActionLabel('Terima & Daftarkan Siswa')
                    ->form(function (Pendaftaran $record): array {
                        $mapels = is_array($record->pilihan_mapel) ? $record->pilihan_mapel : [];
                        $kelompokFields = [];

                        $isTkOrSd = ($record->program_belajar === 'TK')
                            || str_starts_with((string) $record->program_belajar, 'SD')
                            || str_contains(strtoupper((string) $record->kelas), 'SD')
                            || str_contains(strtoupper((string) $record->kelas), 'TK')
                            || str_contains(strtoupper((string) $record->kelas), 'PAUD');

                        // Ekstrak angka/level kelas calon siswa, misal "10 SMA" -> "10", "1 SD" -> "1", "TK A" -> "TK A"
                        preg_match('/\b(10|11|12|[1-9]|TK\s*[AB]?|Alumni)\b/i', (string) $record->kelas, $km);
                        $targetKelas = isset($km[1]) ? strtoupper(trim($km[1])) : null;

                        // Cari kelompok belajar: jika SMP/SMA dengan pilihan mapel spesifik
                        if (! $isTkOrSd && ! empty($mapels)) {
                            foreach ($mapels as $idx => $mapelName) {
                                $cleanMapel = trim(preg_replace('/^(TKA|SD|SMP|SMA|Kelas \d+)\s*/i', '', $mapelName));

                                $query = \App\Models\Kelompok::query();

                                // Filter tegas per tingkat kelas (PostgreSQL word-boundary agar kelas 1 tidak tembus 10/11/12)
                                if ($targetKelas) {
                                    $query->where(function ($sub) use ($targetKelas) {
                                        $sub->where('tingkat_kelas', $targetKelas)
                                            ->orWhere('nama_kelompok', '~*', "\\m{$targetKelas}\\M")
                                            ->orWhereHas('mapel', fn ($mq) => $mq->where('nama_mapel', '~*', "\\m{$targetKelas}\\M"));
                                    });
                                }

                                if (stripos($mapelName, 'UTBK') !== false || stripos($mapelName, 'Penalaran') !== false) {
                                    $query->where(function ($q) {
                                        $q->where('nama_kelompok', 'ILIKE', '%UTBK%')
                                          ->orWhere('nama_kelompok', 'ILIKE', '%PK&PM%')
                                          ->orWhere('nama_kelompok', 'ILIKE', '%TKA%')
                                          ->orWhereHas('mapel', fn ($mq) => $mq->where('nama_mapel', 'ILIKE', '%UTBK%'));
                                    });
                                } else {
                                    $lower = strtolower($mapelName);
                                    $mapelKeywords = [];

                                    if (str_contains($lower, 'fisika')) {
                                        $mapelKeywords = ['FISIKA', 'FIS'];
                                    } elseif (str_contains($lower, 'kimia')) {
                                        $mapelKeywords = ['KIMIA', 'KIM'];
                                    } elseif (str_contains($lower, 'biologi')) {
                                        $mapelKeywords = ['BIOLOGI', 'BIO'];
                                    } elseif (str_contains($lower, 'sosiologi')) {
                                        $mapelKeywords = ['SOSIOLOGI', 'SOSIO', 'IPS'];
                                    } elseif (str_contains($lower, 'ekonomi')) {
                                        $mapelKeywords = ['EKONOMI', 'EKO', 'AKUN', 'IPS'];
                                    } elseif (str_contains($lower, 'geografi') || str_contains($lower, 'sejarah')) {
                                        $mapelKeywords = ['IPS', 'SOSIO'];
                                    } elseif (str_contains($lower, 'indonesia')) {
                                        $mapelKeywords = ['B. INDO', 'B INDO', 'INDO'];
                                    } elseif (str_contains($lower, 'inggris')) {
                                        $mapelKeywords = ['B. ING', 'B ING', 'ING'];
                                    } elseif (str_contains($lower, 'matematika')) {
                                        if (str_contains($lower, 'lanjut')) {
                                            $mapelKeywords = ['MAT.LAN', 'MATLAN'];
                                        } elseif (str_contains($lower, 'wajib')) {
                                            $mapelKeywords = ['MAT.W', 'MAT W', 'MTK W'];
                                        } else {
                                            $mapelKeywords = ['MAT', 'MTK'];
                                        }
                                    } else {
                                        $mapelKeywords = [trim($mapelName)];
                                        if ($cleanMapel) $mapelKeywords[] = $cleanMapel;
                                    }

                                    $query->where(function ($sub) use ($mapelKeywords) {
                                        foreach ($mapelKeywords as $kw) {
                                            $sub->orWhere('nama_kelompok', 'ILIKE', "%{$kw}%")
                                                ->orWhereHas('mapel', fn ($mq) => $mq->where('nama_mapel', 'ILIKE', "%{$kw}%"));
                                        }
                                    });
                                }

                                $options = $query
                                    ->with(['mapel'])
                                    ->withCount('siswa')
                                    ->get()
                                    ->filter(fn ($k) => $k->siswa_count < 9
                                        && (\App\Models\Kelompok::resolveClassScope($record->kelas, $record->kategori_kelas)['jenjang'] === null
                                            || $k->matchesStudentClass($record->kelas, $record->kategori_kelas)))
                                    ->mapWithKeys(function ($k) {
                                        $sisa = 9 - $k->siswa_count;
                                        $mapelTitle = $k->mapel?->nama_mapel ?? '-';
                                        $jadwal = $k->jadwal_hari ? " ({$k->jadwal_hari})" : '';
                                        return [$k->id => "{$k->nama_kelompok} [{$mapelTitle}]{$jadwal} — {$k->siswa_count}/9 Siswa (Sisa {$sisa})"];
                                    })
                                    ->all();

                                // 2. Tidak memakai fallback yang menampilkan SEMUA kelompok acak jika mapel belum ada
                                $hasOptions = !empty($options);

                                $kelompokFields[] = Select::make("kelompok_mapel_{$idx}")
                                    ->label("Kelompok Belajar: {$mapelName}")
                                    ->options($options)
                                    ->placeholder($hasOptions ? "-- Pilih Kelompok untuk {$mapelName} --" : "Belum ada kelompok tersedia untuk mapel {$mapelName}")
                                    ->required($hasOptions)
                                    ->helperText($hasOptions
                                        ? "Hanya menampilkan kelompok belajar {$mapelName} kelas {$record->kelas} dengan kuota tersedia (< 9 siswa)."
                                        : "Peringatan: Belum ada kelompok belajar untuk mata pelajaran {$mapelName} di kelas ini. Anda dapat membuat kelompok belajar baru di menu Kelompok Belajar.");
                            }
                        } else {
                            // Untuk TK & SD (semua mapel) atau program paket tanpa per-mapel
                            $genQuery = \App\Models\Kelompok::query();
                            if ($targetKelas) {
                                $genQuery->where(function ($sub) use ($targetKelas) {
                                    $sub->where('tingkat_kelas', $targetKelas)
                                        ->orWhere('nama_kelompok', '~*', "\\m{$targetKelas}\\M")
                                        ->orWhereHas('mapel', fn ($mq) => $mq->where('nama_mapel', '~*', "\\m{$targetKelas}\\M"));
                                });
                            }

                            $options = $genQuery->with(['mapel'])
                                ->withCount('siswa')
                                ->get()
                                ->filter(fn ($k) => $k->siswa_count < 9
                                    && (\App\Models\Kelompok::resolveClassScope($record->kelas, $record->kategori_kelas)['jenjang'] === null
                                        || $k->matchesStudentClass($record->kelas, $record->kategori_kelas)))
                                ->mapWithKeys(function ($k) {
                                    $sisa = 9 - $k->siswa_count;
                                    $mapelTitle = $k->mapel?->nama_mapel ?? 'Semua Mapel';
                                    $jadwal = $k->jadwal_hari ? " ({$k->jadwal_hari})" : '';
                                    return [$k->id => "{$k->nama_kelompok} [{$mapelTitle}]{$jadwal} — {$k->siswa_count}/9 Siswa (Sisa {$sisa})"];
                                })
                                ->all();

                            $kelompokFields[] = Select::make('kelompok_ids')
                                ->label($isTkOrSd ? 'Pilih Kelompok Belajar (TK / SD - Semua Mapel)' : 'Pilih Kelompok Belajar')
                                ->multiple()
                                ->options($options)
                                ->placeholder('-- Pilih Kelompok Belajar Tersedia (< 9 Siswa) --')
                                ->helperText('Untuk jenjang TK & SD, seluruh mapel dibimbing dalam kelompok belajar umum / tematik.');
                        }

                        $mapelDisplay = !empty($mapels) ? implode(', ', $mapels) : ($record->program_belajar ?: 'Semua Mapel Pokok');
                        $tglDaftar = $record->tanggal_masuk ? $record->tanggal_masuk->translatedFormat('d F Y') : '-';
                        $invNo = 'REG-' . str_pad((string) $record->id, 5, '0', STR_PAD_LEFT);
                        $hasKaos = !empty($record->ukuran_kaos) || str_contains((string) $record->paket_pendaftaran, 'Dengan Kaos');
                        $biayaDaftar = $hasKaos ? 0 : 35000;
                        $biayaKaos = $hasKaos ? 75000 : 0;
                        $totalBiayaAwal = $biayaDaftar + $biayaKaos;
                        $biayaDaftarFmt = 'Rp ' . number_format($biayaDaftar, 0, ',', '.');
                        $biayaKaosFmt = 'Rp ' . number_format($biayaKaos, 0, ',', '.');
                        $totalAwalFmt = 'Rp ' . number_format($totalBiayaAwal, 0, ',', '.');
                        $ukuranKaosText = $record->ukuran_kaos ? "Ukuran: {$record->ukuran_kaos}" : 'Tanpa Kaos';

                        return [
                            \Filament\Forms\Components\Placeholder::make('info_pendaftar')
                                ->label('')
                                ->content(view('filament.resources.pendaftaran-resource.partials.nota-pendaftaran', [
                                    'record' => $record,
                                    'invNo' => $invNo,
                                    'tglDaftar' => $tglDaftar,
                                    'hasKaos' => $hasKaos,
                                    'biayaDaftarFmt' => $biayaDaftarFmt,
                                    'biayaKaosFmt' => $biayaKaosFmt,
                                    'ukuranKaosText' => $ukuranKaosText,
                                    'mapelDisplay' => $mapelDisplay,
                                    'totalAwalFmt' => $totalAwalFmt,
                                ])),

                            TextInput::make('biaya_bulanan')
                                ->label('Biaya Bulanan (SPP yang Disepakati)')
                                ->numeric()
                                ->minValue(0)
                                ->prefix('Rp')
                                ->default(fn (): ?int => self::resolveDefaultSpp($record))
                                ->required()
                                ->helperText(strtoupper(trim((string) $record->kategori_kelas)) === 'PRIVAT'
                                    ? 'Program Privat (Durasi 90 Menit): harap isi nominal SPP bulanan secara manual sesuai kesepakatan Admin & orang tua.'
                                    : 'Nominal SPP bulanan yang akan tercatat pada tagihan siswa.'),

                            Select::make('metode_bayar_pendaftaran')
                                ->label('Metode Bayar Pendaftaran')
                                ->options([
                                    'TUNAI' => 'Tunai / Cash',
                                    'TRANSFER' => 'Transfer Bank',
                                    'QRIS' => 'QRIS',
                                ])
                                ->default('TUNAI')
                                ->required(),

                            TextInput::make('nominal_pendaftaran')
                                ->label('Nominal Uang Pendaftaran')
                                ->numeric()
                                ->minValue(0)
                                ->prefix('Rp')
                                ->default($totalBiayaAwal)
                                ->required()
                                ->helperText('Default Rp 75.000 (paket kaos) atau Rp 35.000 (tanpa kaos).'),

                            ...$kelompokFields,
                        ];
                    })
                    ->action(function (Pendaftaran $record, array $data): void {
                        $siswa = DB::transaction(function () use ($record, $data): ?Siswa {
                            $freshRecord = Pendaftaran::query()
                                ->whereKey($record->id)
                                ->lockForUpdate()
                                ->first();

                            if (! $freshRecord || $freshRecord->status_tindak_lanjut === 'DITERIMA') {
                                return null;
                            }

                            $normalizedName = mb_strtolower(trim((string) $freshRecord->nama_lengkap));
                            $ortuPhone = trim((string) ($freshRecord->no_telp_ortu ?: $freshRecord->nomor_wa));
                            $siswaPhone = trim((string) $freshRecord->no_telp_siswa);

                            $existingSiswa = Siswa::query()
                                ->whereRaw('LOWER(TRIM(nama_lengkap)) = ?', [$normalizedName])
                                ->where(function (Builder $q) use ($ortuPhone, $siswaPhone, $freshRecord): void {
                                    if ($ortuPhone !== '' && $ortuPhone !== '-') {
                                        $q->orWhere('no_telp_ortu', $ortuPhone);
                                    }
                                    if ($siswaPhone !== '' && $siswaPhone !== '-') {
                                        $q->orWhere('no_telp_siswa', $siswaPhone);
                                    }
                                    if ($freshRecord->tanggal_lahir) {
                                        $q->orWhereDate('tanggal_lahir', $freshRecord->tanggal_lahir);
                                    }
                                })
                                ->first();

                            $tipeBelajar = strtoupper($freshRecord->kategori_kelas ?? '') === 'PRIVAT' ? 'PRIVAT' : 'KELOMPOK';

                            if ($existingSiswa) {
                                if ($existingSiswa->status_siswa === 'CALON') {
                                    $existingSiswa->update(['status_siswa' => 'AKTIF']);
                                }
                                $siswa = $existingSiswa;
                            } else {
                                $siswa = Siswa::create([
                                    'nama_lengkap' => trim((string) $freshRecord->nama_lengkap),
                                    'asal_sekolah' => $freshRecord->asal_sekolah,
                                    'kelas' => $freshRecord->kelas,
                                    'kategori_kelas' => $freshRecord->program_belajar ?: $freshRecord->kategori_kelas ?: 'Reguler',
                                    'pilihan_mapel' => $freshRecord->pilihan_mapel,
                                    'tipe_belajar' => $tipeBelajar,
                                    'tipe_jatuh_tempo' => 'AWAL BULAN',
                                    'status_siswa' => 'AKTIF',
                                    'tanggal_daftar' => now(),
                                    'tanggal_lahir' => $freshRecord->tanggal_lahir,
                                    'alamat_rumah' => $freshRecord->alamat_rumah,
                                    'no_telp_siswa' => $freshRecord->no_telp_siswa,
                                    'nama_ortu' => $freshRecord->nama_ortu,
                                    'no_telp_ortu' => $ortuPhone !== '' ? $ortuPhone : null,
                                    'biaya_bulanan' => $data['biaya_bulanan'] ?? 0,
                                ]);
                            }

                            $selectedKelompokIds = [];
                            foreach ($data as $key => $val) {
                                if (str_starts_with($key, 'kelompok_mapel_') && ! empty($val)) {
                                    $selectedKelompokIds[] = (int) $val;
                                }
                            }
                            if (isset($data['kelompok_ids']) && is_array($data['kelompok_ids'])) {
                                $selectedKelompokIds = array_merge($selectedKelompokIds, $data['kelompok_ids']);
                            }

                            $selectedKelompokIds = array_unique(array_filter($selectedKelompokIds));

                            if (! empty($selectedKelompokIds)) {
                                $siswa->kelompok()->syncWithoutDetaching($selectedKelompokIds);
                                ActivityLog::record('Tambah Anggota Kelompok', "{$siswa->nama_lengkap} didaftarkan ke kelompok ID ".implode(', ', $selectedKelompokIds), $siswa);
                            }

                            $freshRecord->update([
                                'status_tindak_lanjut' => 'DITERIMA',
                                'nominal_pendaftaran' => (int) ($data['nominal_pendaftaran'] ?? 0),
                                'metode_bayar_pendaftaran' => (string) ($data['metode_bayar_pendaftaran'] ?? 'TUNAI'),
                                'tanggal_bayar_pendaftaran' => now(),
                            ]);

                            return $siswa;
                        });

                        if (! $siswa) {
                            Notification::make()
                                ->title('Pendaftaran Sudah Diverifikasi')
                                ->body("Data {$record->nama_lengkap} sudah berstatus DITERIMA sebelumnya.")
                                ->warning()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title('Siswa Berhasil Diterima & Terpetakan!')
                            ->body("Data {$record->nama_lengkap} telah aktif dan ditempatkan ke kelompok belajar yang dipilih.")
                            ->success()
                            ->send();
                    }),

                ViewAction::make()->iconButton(),
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('Belum Ada Pendaftaran Online Baru')
            ->emptyStateDescription('Formulir pendaftaran dari Landing Page publik akan ditampilkan otomatis di sini.')
            ->emptyStateIcon('heroicon-o-user-plus');
    }

    public static function resolveDefaultSpp(Pendaftaran $record): ?int
    {
        if (strtoupper(trim((string) $record->kategori_kelas)) === 'PRIVAT') {
            return null;
        }

        if (str_contains((string) $record->program_belajar, 'SMA Kelas 12') || str_starts_with((string) $record->program_belajar, 'SMA 12')) {
            $mapels = is_array($record->pilihan_mapel) ? $record->pilihan_mapel : [];
            $utbkNames = [
                'PU',
                'PPU',
                'PBM',
                'PK',
                'Lit Indo',
                'Lit Inggris',
                'PM',
                'PU (Penalaran Umum)',
                'PPU (Pengetahuan & Pemahaman Umum)',
                'PBM (Pemahaman Bacaan & Menulis)',
                'PK (Pengetahuan Kuantitatif)',
                'Literasi B. Indonesia',
                'Literasi B. Inggris',
                'Penalaran Matematika (PM)',
                'Penalaran Umum',
                'Pengetahuan dan Pemahaman Umum',
                'Kemampuan Memahami Bacaan dan Menulis',
                'Pengetahuan Kuantitatif',
                'Literasi Bahasa Indonesia',
                'Literasi Bahasa Inggris',
                'Penalaran Matematika',
            ];
            $utbkCount = 0;
            $regCount = 0;
            foreach ($mapels as $m) {
                $name = (string) $m;
                if (str_starts_with($name, 'UTBK:') || in_array($name, $utbkNames, true)) {
                    $utbkCount++;
                } else {
                    $regCount++;
                }
            }
            $regHarga = [1 => 130000, 2 => 220000, 3 => 290000, 4 => 350000, 5 => 400000, 6 => 450000];
            $utbkStandalone = [1 => 130000, 2 => 230000, 3 => 320000, 4 => 410000, 5 => 490000, 6 => 570000, 7 => 640000];
            $utbkHemat = [1 => 120000, 2 => 200000, 3 => 280000, 4 => 340000, 5 => 400000, 6 => 450000, 7 => 500000];

            $regTotal = $regCount > 0 ? ($regHarga[$regCount] ?? (400000 + ($regCount - 5) * 50000)) : 0;
            $utbkTotal = 0;
            if ($utbkCount > 0) {
                $utbkTotal = $regCount > 0
                    ? ($utbkHemat[min($utbkCount, 7)] ?? 500000)
                    : ($utbkStandalone[min($utbkCount, 7)] ?? 640000);
            }

            $total = $regTotal + $utbkTotal;
            if ($total > 0) {
                return $total;
            }
        }

        $basePrices = [
            'TK' => 195000,
            'SD Kelas 1-5' => 195000,
            'SD Kelas 6' => 250000,
            'SD Khusus TKA' => 160000,
            'SD Kelas 6 TKA' => 210000,
            'SMP 1 Mapel' => 110000,
            'SMP 2 Mapel' => 180000,
            'SMP 3 Mapel' => 240000,
            'SMP 4 Mapel' => 290000,
            'SMP 5 Mapel' => 340000,
            'SMP 6 Mapel' => 390000,
            'SMP TKA 1 Mapel' => 130000,
            'SMP TKA 2 Mapel' => 210000,
            'SMA 1 Mapel' => 130000,
            'SMA 2 Mapel' => 220000,
            'SMA 3 Mapel' => 290000,
            'SMA 4 Mapel' => 350000,
            'SMA 5 Mapel' => 400000,
            'SMA 6 Mapel' => 450000,
            'SMA TKA 1 Mapel' => 150000,
            'SMA TKA 2 Mapel' => 250000,
            'SMA UTBK 1' => 130000,
            'SMA UTBK 2' => 230000,
            'SMA UTBK 3' => 320000,
            'SMA UTBK 4' => 410000,
            'SMA UTBK 5' => 490000,
            'SMA UTBK 6' => 570000,
            'SMA UTBK 7' => 640000,
            'SMA UTBK+Reg 1' => 250000,
            'SMA UTBK+Reg 2' => 330000,
            'SMA UTBK+Reg 3' => 410000,
            'SMA UTBK+Reg 4' => 470000,
        ];

        $program = trim((string) $record->program_belajar);
        $base = $basePrices[$program] ?? null;

        if ($base === null && ! empty($record->minat_program)) {
            foreach ($basePrices as $key => $price) {
                if (stripos($record->minat_program, $key) !== false) {
                    $base = $price;
                    break;
                }
            }
        }

        if ($base === null) {
            return 200000;
        }

        return $base;
    }

    public static function isLockedAfterAccepted(?Pendaftaran $record): bool
    {
        return $record !== null && strtoupper(trim((string) $record->status_tindak_lanjut)) === 'DITERIMA';
    }

    /**
     * Daftar program belajar terstruktur yang konsisten dengan form pendaftaran publik.
     *
     * @return array<string, array<string, string>>
     */
    public static function standardProgramOptions(?string $kategoriKelas = null): array
    {
        $isPrivat = strtoupper(trim((string) $kategoriKelas)) === 'PRIVAT';
        $suffix = static fn (string $price): string => $isPrivat
            ? 'Privat 90 Menit — Harga Ditentukan Admin'
            : $price;

        return [
            'TK (TK A & TK B)' => [
                'TK' => 'TK — Calistung, Mengaji, B. Inggris (' . $suffix('Rp 195.000/bln') . ')',
            ],
            'SD (Kelas 1–6)' => [
                'SD Kelas 1-5' => 'SD Kelas 1–5 — Semua Mapel (3x/minggu — ' . $suffix('Rp 195.000/bln') . ')',
                'SD Kelas 6' => 'SD Kelas 6 — Reguler + TKA (4x/minggu — ' . $suffix('Rp 250.000/bln') . ')',
                'SD Khusus TKA' => 'SD Hanya TKA — 2x Pertemuan/minggu (' . $suffix('Rp 160.000/bln') . ')',
            ],
            'SMP (Kelas 7–9)' => [
                'SMP 1 Mapel' => 'SMP — 1 Mata Pelajaran (' . $suffix('Rp 110.000/bln') . ')',
                'SMP 2 Mapel' => 'SMP — 2 Mata Pelajaran (' . $suffix('Rp 180.000/bln') . ')',
                'SMP 3 Mapel' => 'SMP — 3 Mata Pelajaran (' . $suffix('Rp 240.000/bln') . ')',
                'SMP 4 Mapel' => 'SMP — 4 Mata Pelajaran (' . $suffix('Rp 290.000/bln') . ')',
                'SMP 5 Mapel' => 'SMP — 5 Mata Pelajaran (' . $suffix('Rp 340.000/bln') . ')',
                'SMP 6 Mapel' => 'SMP — 6 Mata Pelajaran (' . $suffix('Rp 390.000/bln') . ')',
                'SMP TKA 1 Mapel' => 'SMP — 1 TKA (Kelas 8 & 9) (' . $suffix('Rp 130.000/bln') . ')',
                'SMP TKA 2 Mapel' => 'SMP — 2 TKA (Kelas 8 & 9) (' . $suffix('Rp 210.000/bln') . ')',
            ],
            'SMA / SMK & UTBK' => [
                'SMA 1 Mapel' => 'SMA / SMK — 1 Mata Pelajaran (' . $suffix('Rp 130.000/bln') . ')',
                'SMA 2 Mapel' => 'SMA / SMK — 2 Mata Pelajaran (' . $suffix('Rp 220.000/bln') . ')',
                'SMA 3 Mapel' => 'SMA / SMK — 3 Mata Pelajaran (' . $suffix('Rp 290.000/bln') . ')',
                'SMA 4 Mapel' => 'SMA / SMK — 4 Mata Pelajaran (' . $suffix('Rp 350.000/bln') . ')',
                'SMA 5 Mapel' => 'SMA / SMK — 5 Mata Pelajaran (' . $suffix('Rp 400.000/bln') . ')',
                'SMA 6 Mapel' => 'SMA / SMK — 6 Mata Pelajaran (' . $suffix('Rp 450.000/bln') . ')',
                'SMA TKA 1 Mapel' => 'SMA / SMK — 1 Mapel TKA (Kelas 11) (' . $suffix('Rp 150.000/bln') . ')',
                'SMA TKA 2 Mapel' => 'SMA / SMK — 2 Mapel TKA (Kelas 11) (' . $suffix('Rp 250.000/bln') . ')',
                'SMA Kelas 12 / UTBK' => 'SMA / SMK — Kelas 12 / Alumni / Persiapan UTBK',
            ],
        ];
    }

    /**
     * Daftar datar program standar untuk pencocokan cepat.
     *
     * @return array<string, string>
     */
    public static function flatProgramOptions(?string $kategoriKelas = null): array
    {
        return array_merge(...array_values(self::standardProgramOptions($kategoriKelas)));
    }

    /**
     * Pilihan Minat Program dengan preservasi nilai historis record yang sudah tersimpan.
     *
     * @return array<string, array<string, string>>
     */
    public static function minatProgramOptions(?Pendaftaran $record = null): array
    {
        $grouped = self::standardProgramOptions($record?->kategori_kelas);
        $flat = self::flatProgramOptions($record?->kategori_kelas);
        $current = $record?->minat_program;

        if (filled($current) && ! array_key_exists($current, $flat)) {
            return array_merge(
                ['Pilihan Tersimpan Saat Ini (Data Lama)' => [$current => $current]],
                $grouped
            );
        }

        return $grouped;
    }

    /**
     * Pilihan paket pendaftaran dengan preservasi nilai historis.
     *
     * @return array<string, string>
     */
    public static function paketPendaftaranOptions(?Pendaftaran $record = null): array
    {
        $options = [
            'Hanya Pendaftaran' => 'Hanya Pendaftaran (Rp 35.000)',
            'Dengan Kaos (+Rp75.000)' => 'Dengan Kaos (+Rp75.000)',
        ];

        $current = $record?->paket_pendaftaran;
        if (filled($current) && ! array_key_exists($current, $options)) {
            $options[$current] = "{$current} (Data Lama)";
        }

        return $options;
    }

    /**
     * Pilihan ukuran kaos terstruktur (Kids & Dewasa) dengan preservasi nilai historis.
     *
     * @return array<string, array<string, string>>
     */
    public static function ukuranKaosOptions(?Pendaftaran $record = null): array
    {
        $grouped = [
            'Ukuran Anak (Kids)' => [
                'Kids XS' => 'Kids XS (27 x 40 cm)',
                'Kids S' => 'Kids S (31 x 44 cm)',
                'Kids M' => 'Kids M (36 x 48 cm)',
                'Kids L' => 'Kids L (40 x 52 cm)',
                'Kids XL' => 'Kids XL (44 x 56 cm)',
            ],
            'Ukuran Dewasa' => [
                'Dewasa XS' => 'Dewasa XS (64 x 44 cm)',
                'Dewasa S' => 'Dewasa S (67 x 46 cm)',
                'Dewasa M' => 'Dewasa M (69 x 49 cm)',
                'Dewasa L' => 'Dewasa L (72 x 52 cm)',
                'Dewasa XL' => 'Dewasa XL (75 x 55 cm)',
                'Dewasa 2XL' => 'Dewasa 2XL (78 x 58 cm)',
            ],
        ];

        $flat = array_merge(...array_values($grouped));
        $current = $record?->ukuran_kaos;

        if (filled($current) && ! array_key_exists($current, $flat)) {
            return array_merge(
                ['Data Lama' => [$current => "{$current} (Data Lama)"]],
                $grouped
            );
        }

        return $grouped;
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPendaftarans::route('/'),
            'create' => Pages\CreatePendaftaran::route('/create'),
            'edit' => Pages\EditPendaftaran::route('/{record}/edit'),
        ];
    }
}
