<?php

namespace Database\Seeders;

use App\Models\Kelompok;
use App\Models\MataPelajaran;
use App\Models\Pembayaran;
use App\Models\Ruangan;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use ZipArchive;

class RealDataImportSeeder extends Seeder
{
    public function run(): void
    {
        if (! class_exists(ZipArchive::class)) {
            $message = 'Ekstensi PHP ext-zip (ZipArchive) belum aktif. Aktifkan ext-zip sebelum menjalankan RealDataImportSeeder.';
            if ($this->command) {
                $this->command->error($message);
                return;
            }
            throw new \RuntimeException($message);
        }

        $this->seedRolesAndPermissions();
        $this->seedRuangans();
        $this->seedOfficialUtbkMapels();

        $pendataanLookup = $this->parsePendataanUlang();
        $csvStudents = $this->parseRekapPembayaranCsv();
        $groups = $this->parseKelompokSheet1();

        if (empty($csvStudents) && empty($groups)) {
            return;
        }

        $adminId = User::where('role', 'ADMIN')->value('id') ?? User::value('id');

        DB::transaction(function () use ($pendataanLookup, $csvStudents, $groups, $adminId): void {
            // Sinkronkan siswa + pembayaran Desember + kelompok tanpa menghapus detail_presensi yang sudah tercatat.

            // 2. Sinkronkan seluruh siswa dari Master Rekap Pembayaran + lengkapi Nama Lengkap dari Pendataan Ulang
            $siswaByUid = [];
            $siswaByName = [];

            foreach ($csvStudents as $row) {
                $uid = $row['uid'];
                $rawName = $row['nama'];
                $cleanNick = $this->cleanNickname($rawName);
                $matched = $this->matchPendataan($cleanNick, $row['sekolah'], $row['kelas'], $pendataanLookup);

                $fullName = $matched['nama_lengkap'] ?? $this->stripTrailingTags($rawName);
                $status = match (strtoupper($row['status_aktif'])) {
                    'OFF', 'NONAKTIF' => 'NONAKTIF',
                    'BELUM MULAI' => 'BELUM_MULAI',
                    default => 'AKTIF',
                };
                $tipeBelajar = stripos($row['tipe'], 'Privat') !== false ? 'PRIVAT' : 'KELOMPOK';
                $jatuhTempo = stripos($row['awal_akhir'], 'AKHIR') !== false ? 'AKHIR BULAN' : 'AWAL BULAN';
                $kelasDisplay = $this->formatKelasDisplay($row['kelas'], $row['kategori']);
                $biaya = $this->parseNominal($row['dec_biaya']) ?: ($tipeBelajar === 'PRIVAT' ? 350000 : 195000);

                $siswa = Siswa::updateOrCreate(
                    ['nama_lengkap' => $fullName, 'kelas' => $kelasDisplay],
                    [
                        'asal_sekolah' => $row['sekolah'] ?: ($matched['asal_sekolah'] ?? '-'),
                        'kategori_kelas' => trim(($row['kategori'] ?: 'Umum') . ' - ' . $tipeBelajar),
                        'tipe_belajar' => $tipeBelajar,
                        'tipe_jatuh_tempo' => $jatuhTempo,
                        'biaya_bulanan' => $biaya,
                        'status_siswa' => $status,
                        'tanggal_keluar' => $status === 'NONAKTIF' ? '2026-12-01' : null,
                        'nama_ortu' => $matched['ortu'] ?? null,
                        'no_telp_ortu' => $this->sanitizePhone($matched['hp_ortu'] ?? null),
                        'no_telp_siswa' => $this->sanitizePhone($matched['hp_siswa'] ?? null),
                        'alamat_rumah' => $matched['alamat'] ?? null,
                        'keterangan' => $uid ? "ID: {$uid}" : null,
                        'tanggal_daftar' => $this->parseBulanMulai($row['bulan_mulai']),
                    ]
                );

                if ($uid !== '') {
                    $siswaByUid[$uid] = $siswa;
                }
                $siswaByName[mb_strtolower($cleanNick)] = $siswa;
                $siswaByName[mb_strtolower($fullName)] = $siswa;

                // 3. Import Pembayaran Desember 2026 sesuai Excel
                if (stripos($row['dec_status'], 'LUNAS') !== false) {
                    $nominalDec = $this->parseNominal($row['dec_biaya']) ?: $biaya;
                    $metodeDec = match (strtoupper(trim($row['dec_metode']))) {
                        'TRANSFER' => 'TRANSFER',
                        'QRIS' => 'QRIS',
                        default => 'TUNAI',
                    };
                    $tglBayar = $this->parseTanggalBayar($row['dec_tanggal']) ?? '2026-12-01';

                    Pembayaran::updateOrCreate(
                        [
                            'siswa_id' => $siswa->id,
                            'untuk_bulan' => 12,
                            'untuk_tahun' => 2026,
                        ],
                        [
                            'admin_pencatat_id' => $adminId,
                            'biaya_dibayar' => $nominalDec,
                            'status_bayar' => 'LUNAS',
                            'metode_bayar' => $metodeDec,
                            'tanggal_bayar' => $tglBayar,
                            'keterangan' => 'Import Rekap Desember 2026',
                        ]
                    );
                }
            }

            // 4. Import seluruh Kelompok Belajar & anggota siswanya dari sheet1.xml
            $hariPool = ['Senin & Rabu', 'Selasa & Kamis', 'Rabu & Jumat', 'Senin & Kamis', 'Selasa & Jumat'];
            $jamPool = [
                ['15:30:00', '17:00:00'],
                ['16:00:00', '17:30:00'],
                ['17:00:00', '18:30:00'],
            ];

            foreach ($groups as $idx => $g) {
                $meta = $this->resolveGroupMeta($g['kelas'], $g['mapel'], $g['name']);

                $mapelModel = MataPelajaran::firstOrCreate(
                    [
                        'nama_mapel' => $meta['mapel'],
                        'jenjang' => $meta['jenjang'],
                    ],
                    [
                        'tingkat_kelas' => $meta['tingkat_kelas'],
                    ]
                );

                $slotHari = $hariPool[$idx % count($hariPool)];
                $slotJam = $jamPool[$idx % count($jamPool)];

                $kelompok = Kelompok::updateOrCreate(
                    ['nama_kelompok' => $g['name']],
                    [
                        'mapel_id' => $mapelModel->id,
                        'jenjang' => $meta['jenjang'],
                        'tingkat_kelas' => $meta['tingkat_kelas'],
                        'tentor_id' => null,
                        'jadwal_hari' => $slotHari,
                        'jam_mulai' => $slotJam[0],
                        'jam_selesai' => $slotJam[1],
                    ]
                );

                $memberIds = [];
                foreach ($g['members'] as $m) {
                    $uid = ltrim($m['uid'], '0');
                    $uidPadded = str_pad($uid, 5, '0', STR_PAD_LEFT);
                    $cleanMemberNick = $this->cleanNickname($m['nama']);

                    $siswa = $siswaByUid[$m['uid']]
                        ?? $siswaByUid[$uidPadded]
                        ?? $siswaByName[mb_strtolower($cleanMemberNick)]
                        ?? null;

                    if (! $siswa) {
                        $matched = $this->matchPendataan($cleanMemberNick, $m['sekolah'], $meta['tingkat_kelas'], $pendataanLookup);
                        $fullName = $matched['nama_lengkap'] ?? $this->stripTrailingTags($m['nama']);
                        $siswa = Siswa::firstOrCreate(
                            ['nama_lengkap' => $fullName, 'kelas' => $meta['tingkat_kelas']],
                            [
                                'asal_sekolah' => $m['sekolah'] ?: ($matched['asal_sekolah'] ?? '-'),
                                'kategori_kelas' => $meta['jenjang'] . ' - KELOMPOK',
                                'tipe_belajar' => 'KELOMPOK',
                                'tipe_jatuh_tempo' => 'AWAL BULAN',
                                'biaya_bulanan' => 195000,
                                'status_siswa' => 'AKTIF',
                                'nama_ortu' => $matched['ortu'] ?? null,
                                'no_telp_ortu' => $this->sanitizePhone($matched['hp_ortu'] ?? null),
                                'no_telp_siswa' => $this->sanitizePhone($matched['hp_siswa'] ?? null),
                                'alamat_rumah' => $matched['alamat'] ?? null,
                                'keterangan' => $m['uid'] ? "ID: {$m['uid']}" : null,
                                'tanggal_daftar' => '2026-07-01',
                            ]
                        );
                        if ($m['uid'] !== '') {
                            $siswaByUid[$m['uid']] = $siswa;
                        }
                        $siswaByName[mb_strtolower($cleanMemberNick)] = $siswa;
                    }

                    $memberIds[] = $siswa->id;
                }

                if (! empty($memberIds)) {
                    $kelompok->siswa()->sync(array_unique($memberIds));
                }
            }
        });
    }

    protected function seedRolesAndPermissions(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        Role::firstOrCreate(['name' => 'ADMIN', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'TENTOR', 'guard_name' => 'web']);
    }

    protected function seedRuangans(): void
    {
        if (! Schema::hasTable('ruangan')) {
            return;
        }

        $rooms = [
            'A1.1' => 8,
            'A1.2' => 8,
            'A1.3' => 15,
            'A1.4' => 15,
            'A2.1' => 26,
            'A2.2' => 15,
            'A2.3' => 18,
            'A2.4' => 18,
            'A2.5' => 15,
            'A2.6' => 15,
            'A2.7' => 10,
            'B2' => 10,
            'B3' => 13,
            'B4' => 14,
            'B5' => 11,
            'B6' => 14,
            'C3' => 10,
            'C5' => 18,
        ];

        foreach ($rooms as $nama => $kapasitas) {
            Ruangan::updateOrCreate(
                ['nama_ruangan' => $nama],
                ['kapasitas' => $kapasitas]
            );
        }
    }

    protected function seedOfficialUtbkMapels(): void
    {
        $utbkMapels = [
            'Penalaran Umum',
            'Pengetahuan dan Pemahaman Umum',
            'Kemampuan Memahami Bacaan dan Menulis',
            'Pengetahuan Kuantitatif',
            'Literasi Bahasa Indonesia',
            'Literasi Bahasa Inggris',
            'Penalaran Matematika',
        ];

        foreach ($utbkMapels as $nama) {
            MataPelajaran::firstOrCreate(
                [
                    'nama_mapel' => $nama,
                    'jenjang' => 'SMA',
                ],
                [
                    'tingkat_kelas' => 'Kelas 12 SMA / UTBK',
                ]
            );
        }
    }

    protected function parsePendataanUlang(): array
    {
        $file = database_path('data/PENDATAAN ULANG MURID PELITA ILMU BIMBEL 2026 (Jawaban) (1).xlsx');
        if (! file_exists($file)) {
            return [];
        }

        $zip = new ZipArchive();
        if ($zip->open($file) !== true) {
            return [];
        }

        $ss = $this->readSharedStrings($zip);
        $wsXml = simplexml_load_string((string) $zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->close();

        if (! $wsXml) {
            return [];
        }

        $entries = [];
        foreach ($wsXml->sheetData->row as $idx => $row) {
            if ((int) $row['r'] <= 1) {
                continue;
            }
            $r = [];
            foreach ($row->c as $c) {
                $col = preg_replace('/\d+/', '', (string) $c['r']);
                $val = (string) $c->v;
                $t = (string) $c['t'];
                $r[$col] = trim(($t === 's' && isset($ss[(int) $val])) ? $ss[(int) $val] : $val);
            }

            $nama = trim($r['C'] ?? '');
            if (! $nama || strcasecmp($nama, 'Nama Lengkap Murid') === 0) {
                continue;
            }

            $entries[] = [
                'nama_lengkap' => $nama,
                'panggilan' => mb_strtolower($this->cleanNickname($r['D'] ?? '')),
                'asal_sekolah' => trim($r['F'] ?? ''),
                'kelas' => trim($r['H'] ?? ''),
                'hp_siswa' => trim($r['J'] ?? ''),
                'ortu' => trim($r['K'] ?? ''),
                'hp_ortu' => trim($r['L'] ?? ''),
                'alamat' => trim($r['M'] ?? ''),
            ];
        }

        return $entries;
    }

    protected function parseRekapPembayaranCsv(): array
    {
        $file = database_path('data/rekap_pembayaran_2026.csv');
        if (! file_exists($file)) {
            return [];
        }

        $handle = fopen($file, 'r');
        if (! $handle) {
            return [];
        }

        fgetcsv($handle);
        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            $nama = trim((string) ($row[3] ?? ''));
            if ($nama === '') {
                continue;
            }

            $rows[] = [
                'uid' => trim((string) ($row[1] ?? '')),
                'nama' => $nama,
                'bulan_mulai' => trim((string) ($row[4] ?? '')),
                'status_aktif' => trim((string) ($row[5] ?? 'AKTIF')),
                'kelas' => trim((string) ($row[6] ?? '')),
                'tipe' => trim((string) ($row[7] ?? 'Kelompok')),
                'kategori' => trim((string) ($row[8] ?? '')),
                'sekolah' => trim((string) ($row[9] ?? '')),
                'awal_akhir' => trim((string) ($row[10] ?? 'AWAL')),
                'dec_status' => trim((string) ($row[31] ?? '')),
                'dec_tanggal' => trim((string) ($row[32] ?? '')),
                'dec_biaya' => trim((string) ($row[33] ?? '')),
                'dec_metode' => trim((string) ($row[34] ?? '')),
            ];
        }
        fclose($handle);

        return $rows;
    }

    protected function parseKelompokSheet1(): array
    {
        $latestFile = database_path('data/Data Kelompok Siswa All Pelita Ilmu Terbaru.xlsx');
        $legacyFile = database_path('data/Data Kelompok Siswa All Pelita Ilmu 19092026.xlsx');
        $file = file_exists($latestFile) ? $latestFile : $legacyFile;
        if (! file_exists($file)) {
            return [];
        }

        $zip = new ZipArchive();
        if ($zip->open($file) !== true) {
            return [];
        }

        $ss = $this->readSharedStrings($zip);
        $wsXml = simplexml_load_string((string) $zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->close();

        if (! $wsXml) {
            return [];
        }

        $rows = [];
        $maxRow = 0;
        $maxCol = 0;
        foreach ($wsXml->sheetData->row as $row) {
            $rNum = (int) $row['r'];
            if ($rNum > $maxRow) {
                $maxRow = $rNum;
            }
            foreach ($row->c as $cell) {
                $col = preg_replace('/\d+/', '', (string) $cell['r']);
                $ci = $this->colToIndex($col);
                if ($ci > $maxCol) {
                    $maxCol = $ci;
                }
                $v = (string) $cell->v;
                $t = (string) $cell['t'];
                if ($t === 's' && isset($ss[(int) $v])) {
                    $v = $ss[(int) $v];
                } elseif ($t === 'inlineStr') {
                    $v = (string) $cell->is->t;
                }
                $rows[$rNum][$ci] = trim($v);
            }
        }

        $skipTokens = ['NO', 'NAMA', 'NAMA/MAPEL', 'SEKOLAH', 'UNIQUE ID', 'UNIQUEID'];
        $cleanHeader = function (string $val) use ($skipTokens): string {
            $trimmed = trim($val);

            return in_array(strtoupper($trimmed), $skipTokens, true) ? '' : $trimmed;
        };

        $groups = [];
        for ($c = 1; $c <= $maxCol; $c++) {
            $colMapel = '';
            $colKelas = '';
            for ($r = 1; $r <= $maxRow; $r++) {
                $val = strtoupper($rows[$r][$c] ?? '');
                if ($val !== 'UNIQUE ID' && $val !== 'UNIQUEID') {
                    continue;
                }

                $cPrev = $c - 1;
                if ($r === 5) {
                    $mapel = $cleanHeader($rows[2][$cPrev] ?? '') ?: $cleanHeader($rows[2][$c] ?? '');
                    $kelas = $cleanHeader($rows[3][$cPrev] ?? '') ?: $cleanHeader($rows[3][$c] ?? '');
                    $kelLabel = $cleanHeader($rows[4][$cPrev] ?? '') ?: $cleanHeader($rows[4][$c] ?? '');
                    if ($mapel !== '') {
                        $colMapel = $mapel;
                    }
                    if ($kelas !== '') {
                        $colKelas = $kelas;
                    }
                } else {
                    $above1 = $cleanHeader($rows[$r - 1][$cPrev] ?? '') ?: $cleanHeader($rows[$r - 1][$c] ?? '');
                    $above2 = $cleanHeader($rows[$r - 2][$cPrev] ?? '') ?: $cleanHeader($rows[$r - 2][$c] ?? '');
                    $above3 = $cleanHeader($rows[$r - 3][$cPrev] ?? '') ?: $cleanHeader($rows[$r - 3][$c] ?? '');
                    $kelLabel = $above1 ?: ($above2 ?: $above3);
                    $mapel = $colMapel;
                    $kelas = $colKelas;
                }

                $groupName = trim(implode(' ', array_filter([$kelas, $mapel, $kelLabel], fn ($x) => $x !== '')));
                $members = [];
                for ($sr = $r + 1; $sr <= $maxRow; $sr++) {
                    $nextHdr = strtoupper($rows[$sr][$c] ?? '');
                    if ($nextHdr === 'UNIQUE ID' || $nextHdr === 'UNIQUEID') {
                        break;
                    }
                    $uid = $rows[$sr][$c] ?? '';
                    $nama = $rows[$sr][$c + 1] ?? '';
                    $sek = $rows[$sr][$c + 2] ?? '';
                    if ($uid === '' && $nama === '') {
                        if (strtoupper($rows[$sr + 1][$c] ?? '') === 'UNIQUE ID' || strtoupper($rows[$sr + 2][$c] ?? '') === 'UNIQUE ID') {
                            break;
                        }
                        continue;
                    }
                    if ($nama !== '') {
                        $members[] = ['uid' => $uid, 'nama' => $nama, 'sekolah' => $sek];
                    }
                }

                if ($groupName !== '') {
                    $groups[] = [
                        'name' => $groupName,
                        'kelas' => $kelas,
                        'mapel' => $mapel,
                        'members' => $members,
                    ];
                }
            }
        }

        return $groups;
    }

    protected function readSharedStrings(ZipArchive $zip): array
    {
        $ss = [];
        $ssContent = $zip->getFromName('xl/sharedStrings.xml');
        if (! $ssContent) {
            return $ss;
        }
        $ssXml = simplexml_load_string($ssContent);
        if (! $ssXml) {
            return $ss;
        }
        foreach ($ssXml->si as $si) {
            if (isset($si->t)) {
                $ss[] = (string) $si->t;
            } elseif (isset($si->r)) {
                $t = '';
                foreach ($si->r as $r) {
                    $t .= (string) $r->t;
                }
                $ss[] = $t;
            } else {
                $ss[] = '';
            }
        }
        return $ss;
    }

    protected function colToIndex(string $col): int
    {
        $res = 0;
        for ($i = 0; $i < strlen($col); $i++) {
            $res = $res * 26 + (ord($col[$i]) - ord('A') + 1);
        }
        return $res;
    }

    protected function cleanNickname(string $raw): string
    {
        $stripped = preg_replace('/\([^)]*\)/', '', $raw);
        return trim((string) preg_replace('/\s+/', ' ', (string) $stripped));
    }

    protected function stripTrailingTags(string $raw): string
    {
        return trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/\((privat|priv|free|tgl[^)]*)\)/i', '', $raw)));
    }

    protected function matchPendataan(string $nick, string $school, string $kelas, array $pendataan): ?array
    {
        $needle = mb_strtolower($nick);
        if ($needle === '') {
            return null;
        }

        $candidates = array_filter($pendataan, function ($p) use ($needle): bool {
            return $p['panggilan'] === $needle || str_contains(mb_strtolower($p['nama_lengkap']), $needle);
        });

        if (count($candidates) === 1) {
            return array_values($candidates)[0];
        }

        if (count($candidates) > 1 && $school !== '') {
            $schoolLower = mb_strtolower(trim($school));
            foreach ($candidates as $c) {
                if ($c['asal_sekolah'] !== '' && str_contains(mb_strtolower($c['asal_sekolah']), $schoolLower)) {
                    return $c;
                }
            }
        }

        return ! empty($candidates) ? array_values($candidates)[0] : null;
    }

    protected function formatKelasDisplay(string $kelas, string $kategori): string
    {
        $k = trim($kelas);
        $kat = strtoupper(trim($kategori));
        if ($k === '' && $kat === '') {
            return 'Umum';
        }
        if (stripos($k, 'TK') !== false || $kat === 'TK') {
            return stripos($k, 'TK A') !== false ? 'TK A' : (stripos($k, 'TK B') !== false ? 'TK B' : 'TK');
        }
        if (is_numeric($k)) {
            $n = (int) $k;
            if ($n <= 6) {
                return "Kelas {$n} SD";
            }
            if ($n <= 9) {
                return "Kelas {$n} SMP";
            }
            return "Kelas {$n} SMA";
        }
        return $k ?: $kat;
    }

    protected function resolveGroupMeta(string $kelas, string $mapel, string $name): array
    {
        $upper = strtoupper($name . ' ' . $kelas);
        $jenjang = 'SD';
        $tingkat = 'Kelas 1 SD';

        if (str_contains($upper, 'TK A') || str_contains($upper, 'TK B')) {
            $jenjang = 'TK';
            $tingkat = str_contains($upper, 'TK A') ? 'TK A' : 'TK B';
            $mapelName = 'Calistung & Tematik TK';
        } elseif (preg_match('/KELAS\s*([1-6])\b/i', $upper, $m)) {
            $jenjang = 'SD';
            $tingkat = "Kelas {$m[1]} SD";
            $mapelName = 'Tematik & Mapel Pokok SD';
        } elseif (preg_match('/KELAS\s*([7-9])\b/i', $upper, $m)) {
            $jenjang = 'SMP';
            $tingkat = "Kelas {$m[1]} SMP";
            $mapelName = $this->normalizeMapelName($mapel, 'SMP');
        } else {
            $jenjang = 'SMA';
            if (preg_match('/(10|11|12)/', $upper, $m)) {
                $tingkat = "Kelas {$m[1]} SMA";
            } else {
                $tingkat = 'Kelas 12 SMA';
            }
            $mapelName = $this->normalizeMapelName($mapel, 'SMA');
        }

        return [
            'jenjang' => $jenjang,
            'tingkat_kelas' => $tingkat,
            'mapel' => $mapelName,
        ];
    }

    protected function normalizeMapelName(string $rawMapel, string $jenjang): string
    {
        $u = strtoupper(trim($rawMapel));
        if ($u === '') {
            return $jenjang === 'SMP' ? 'Matematika' : 'Matematika Wajib';
        }
        return match (true) {
            str_contains($u, 'TKA MAT') => 'TKA Matematika',
            str_contains($u, 'TKA B') => 'TKA Bahasa Indonesia',
            str_contains($u, 'MATLAN') || str_contains($u, 'LANJUT') => 'Matematika Lanjut',
            str_contains($u, 'MATWA') || str_contains($u, 'WAJIB') || $u === 'MATEMATIKA' => $jenjang === 'SMP' ? 'Matematika' : 'Matematika Wajib',
            str_contains($u, 'FISIKA') => 'Fisika',
            str_contains($u, 'KIMIA') => 'Kimia',
            str_contains($u, 'BIOLOGI') => 'Biologi',
            str_contains($u, 'EKO') => 'Ekonomi',
            str_contains($u, 'SOSIO') => 'Sosiologi',
            str_contains($u, 'ING') => 'Bahasa Inggris',
            str_contains($u, 'INDO') => 'Bahasa Indonesia',
            $u === 'IPA' => 'IPA',
            $u === 'IPS' => 'IPS',
            $u === 'PU' => 'Penalaran Umum',
            $u === 'PK' => 'Pengetahuan Kuantitatif',
            $u === 'PM' => 'Penalaran Matematika',
            str_contains($u, 'PPU') => 'Pengetahuan dan Pemahaman Umum',
            str_contains($u, 'KMBM') || str_contains($u, 'PBM') => 'Kemampuan Memahami Bacaan dan Menulis',
            default => ucwords(mb_strtolower(trim($rawMapel))),
        };
    }

    protected function sanitizePhone(?string $raw): ?string
    {
        if (! $raw) {
            return null;
        }
        $first = preg_split('/[\/,;]/', trim($raw))[0] ?? '';
        $digits = preg_replace('/[^\d+]/', '', $first);
        return $digits !== '' ? substr($digits, 0, 20) : null;
    }

    protected function parseNominal(string $raw): float
    {
        $digits = preg_replace('/[^\d]/', '', $raw);
        return $digits !== '' ? (float) $digits : 0.0;
    }

    protected function parseTanggalBayar(string $raw): ?string
    {
        $clean = trim($raw);
        if ($clean === '' || stripos($clean, 'Belum') !== false || stripos($clean, 'Free') !== false || stripos($clean, 'Off') !== false || stripos($clean, 'priv') !== false) {
            return null;
        }

        $months = [
            'januari' => '01', 'jan' => '01',
            'februari' => '02', 'feb' => '02',
            'maret' => '03', 'mar' => '03',
            'april' => '04', 'apr' => '04',
            'mei' => '05',
            'juni' => '06', 'jun' => '06',
            'juli' => '07', 'jul' => '07',
            'agustus' => '08', 'agu' => '08', 'agt' => '08',
            'september' => '09', 'sep' => '09',
            'oktober' => '10', 'okt' => '10',
            'november' => '11', 'nov' => '11',
            'desember' => '12', 'des' => '12',
        ];

        if (preg_match('/(\d{1,2})\s+([A-Za-z]+)\s+(\d{2,4})/', $clean, $m)) {
            $day = str_pad($m[1], 2, '0', STR_PAD_LEFT);
            $mon = $months[mb_strtolower($m[2])] ?? '12';
            $yr = strlen($m[3]) === 2 ? '20' . $m[3] : $m[3];
            return "{$yr}-{$mon}-{$day}";
        }

        if (preg_match('/(\d{1,2})\/(\d{1,2})\/(\d{4})/', $clean, $m)) {
            return sprintf('%s-%02d-%02d', $m[3], (int) $m[2], (int) $m[1]);
        }

        try {
            return Carbon::parse($clean)->toDateString();
        } catch (\Throwable) {
            return '2026-12-01';
        }
    }

    protected function parseBulanMulai(string $raw): string
    {
        return $this->parseTanggalBayar('1 ' . $raw) ?? '2026-07-01';
    }
}
