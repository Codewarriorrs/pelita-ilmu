<?php

namespace App\Filament\Pages;

use App\Models\DetailPresensi;
use App\Models\JadwalKelompok;
use App\Models\Kelompok;
use App\Models\Siswa;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapPresensiMatrix extends Page
{
    use WithPagination;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-table-cells';
    protected static \UnitEnum|string|null $navigationGroup = 'Presensi';
    protected static ?string $title = 'Rekap Presensi Bulanan (Matrix Format)';
    protected static ?string $navigationLabel = 'Rekap Presensi';
    protected string $view = 'filament.pages.rekap-presensi-matrix';

    public int|string|null $bulan = null;
    public int|string|null $tahun = null;
    public ?string $jenjang = 'ALL';
    public int|string|null $kelompokId = null;
    public ?string $jenjangKelas = null;
    public string $searchSiswa = '';

    public array $jenjangOptions = [
        'ALL'  => 'Semua Jenjang',
        'TK'   => 'TK / PAUD',
        'SD'   => 'SD (Kelas 1–6)',
        'SMP'  => 'SMP (Kelas 7–9)',
        'SMA'  => 'SMA / SMK (Kelas 10–12)',
        'UTBK' => 'Intensif UTBK / SNBT',
    ];

    public static function canAccess(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = auth()->user();

        return $user && ($user->isAdmin() || $user->isTentor());
    }

    public function boot(): void
    {
        if (! is_numeric($this->bulan) || (int) $this->bulan < 1 || (int) $this->bulan > 12) {
            $this->bulan = (int) date('m');
        }

        if (! is_numeric($this->tahun) || (int) $this->tahun < 2000 || (int) $this->tahun > 2100) {
            $this->tahun = (int) date('Y');
        }
    }

    public function mount(): void
    {
        $this->bulan = (int) date('m');
        $this->tahun = (int) date('Y');
    }

    public function updatedJenjang(): void
    {
        $this->kelompokId = null;
        $this->resetPage();
    }

    public function updatedKelompokId(mixed $value = null): void
    {
        $this->kelompokId = (filled($value) && is_numeric($value)) ? (int) $value : null;
        $this->resetPage();
    }

    public function updatedBulan(mixed $value = null): void
    {
        $this->bulan = is_numeric($value)
            ? max(1, min(12, (int) $value))
            : (int) date('m');
        $this->resetPage();
    }

    public function updatedTahun(mixed $value = null): void
    {
        $this->tahun = is_numeric($value)
            ? max(2000, min(2100, (int) $value))
            : (int) date('Y');
        $this->resetPage();
    }

    public function updatedSearchSiswa(): void
    {
        $this->resetPage();
    }

    public function updatedJenjangKelas(): void
    {
        $this->resetPage();
    }

    /**
     * Daftar pilihan tahun relevan berdasarkan data sesi jadwal & rentang aktif.
     *
     * @return array<int, string>
     */
    public function getTahunOptions(): array
    {
        $years = [];
        $currentYear = (int) now()->year;

        for ($y = $currentYear - 2; $y <= $currentYear + 1; $y++) {
            $years[$y] = (string) $y;
        }

        $minDate = JadwalKelompok::query()->min('tanggal_sesi');
        $maxDate = JadwalKelompok::query()->max('tanggal_sesi');

        if ($minDate && $maxDate) {
            $minYear = max(2000, (int) Carbon::parse($minDate)->year);
            $maxYear = min(2100, (int) Carbon::parse($maxDate)->year);

            for ($y = $minYear; $y <= $maxYear; $y++) {
                $years[$y] = (string) $y;
            }
        }

        if (is_numeric($this->tahun) && (int) $this->tahun >= 2000 && (int) $this->tahun <= 2100) {
            $selectedYear = (int) $this->tahun;
            $years[$selectedYear] = (string) $selectedYear;
        }

        ksort($years);

        return $years;
    }

    protected function getSafePeriod(): array
    {
        $bulan = (is_numeric($this->bulan) && (int) $this->bulan >= 1 && (int) $this->bulan <= 12)
            ? (int) $this->bulan
            : (int) now()->month;
        $tahun = (is_numeric($this->tahun) && (int) $this->tahun >= 2000 && (int) $this->tahun <= 2100)
            ? (int) $this->tahun
            : (int) now()->year;

        return [$bulan, $tahun];
    }

    protected function filterKelompokByJenjang(Builder $query, string $jenjang): void
    {
        if ($jenjang === 'TK') {
            $query->where(function ($q) {
                $q->where('nama_kelompok', 'ILIKE', '%TK%')
                    ->orWhere('nama_kelompok', 'ILIKE', '%PAUD%');
            });
        } elseif ($jenjang === 'SD') {
            $query->where('nama_kelompok', 'ILIKE', '%SD%');
        } elseif ($jenjang === 'SMP') {
            $query->where('nama_kelompok', 'ILIKE', '%SMP%');
        } elseif ($jenjang === 'SMA') {
            $query->where(function ($q) {
                $q->where('nama_kelompok', 'ILIKE', '%SMA%')
                    ->orWhere('nama_kelompok', 'ILIKE', '%SMK%');
            });
        } elseif ($jenjang === 'UTBK') {
            $query->where(function ($q) {
                $q->where('nama_kelompok', 'ILIKE', '%UTBK%')
                    ->orWhere('nama_kelompok', 'ILIKE', '%SNBT%')
                    ->orWhere('nama_kelompok', 'ILIKE', '%TPA%');
            });
        }
    }

    protected function filterSiswaByJenjang(Builder $query, string $jenjang): void
    {
        if ($jenjang === 'TK') {
            $query->where(function ($q) {
                $q->where('kelas', 'ILIKE', '%TK%')
                    ->orWhere('kelas', 'ILIKE', '%PAUD%')
                    ->orWhere('kategori_kelas', 'ILIKE', '%TK%')
                    ->orWhere('kategori_kelas', 'ILIKE', '%PAUD%');
            })->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('kelas')
                        ->orWhere(function ($s) {
                            $s->where('kelas', 'NOT ILIKE', '%SD%')
                                ->where('kelas', 'NOT ILIKE', '%SMP%')
                                ->where('kelas', 'NOT ILIKE', '%SMA%')
                                ->where('kelas', 'NOT ILIKE', '%SMK%');
                        });
                });
            });
        } elseif ($jenjang === 'SD') {
            $query->where(function ($q) {
                $q->where('kelas', 'ILIKE', '%SD%')
                    ->orWhere('kategori_kelas', 'ILIKE', '%SD%')
                    ->orWhere('kelas', 'ILIKE', 'Kelas 1%')
                    ->orWhere('kelas', 'ILIKE', 'Kelas 2%')
                    ->orWhere('kelas', 'ILIKE', 'Kelas 3%')
                    ->orWhere('kelas', 'ILIKE', 'Kelas 4%')
                    ->orWhere('kelas', 'ILIKE', 'Kelas 5%')
                    ->orWhere('kelas', 'ILIKE', 'Kelas 6%')
                    ->orWhere('kelas', 'ILIKE', '1 %')
                    ->orWhere('kelas', 'ILIKE', '2 %')
                    ->orWhere('kelas', 'ILIKE', '3 %')
                    ->orWhere('kelas', 'ILIKE', '4 %')
                    ->orWhere('kelas', 'ILIKE', '5 %')
                    ->orWhere('kelas', 'ILIKE', '6 %');
            })->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('kelas')
                        ->orWhere(function ($s) {
                            $s->where('kelas', 'NOT ILIKE', '%SMP%')
                                ->where('kelas', 'NOT ILIKE', '%SMA%')
                                ->where('kelas', 'NOT ILIKE', '%SMK%')
                                ->where('kelas', 'NOT ILIKE', '%TK%')
                                ->where('kelas', 'NOT ILIKE', '%PAUD%');
                        });
                })->where(function ($sub) {
                    $sub->whereNull('kategori_kelas')
                        ->orWhere(function ($s) {
                            $s->where('kategori_kelas', 'NOT ILIKE', '%SMP%')
                                ->where('kategori_kelas', 'NOT ILIKE', '%SMA%')
                                ->where('kategori_kelas', 'NOT ILIKE', '%SMK%');
                        });
                });
            });
        } elseif ($jenjang === 'SMP') {
            $query->where(function ($q) {
                $q->where('kelas', 'ILIKE', '%SMP%')
                    ->orWhere('kategori_kelas', 'ILIKE', '%SMP%')
                    ->orWhere('kelas', 'ILIKE', 'Kelas 7%')
                    ->orWhere('kelas', 'ILIKE', 'Kelas 8%')
                    ->orWhere('kelas', 'ILIKE', 'Kelas 9%')
                    ->orWhere('kelas', 'ILIKE', '7 %')
                    ->orWhere('kelas', 'ILIKE', '8 %')
                    ->orWhere('kelas', 'ILIKE', '9 %');
            })->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('kelas')
                        ->orWhere(function ($s) {
                            $s->where('kelas', 'NOT ILIKE', '%SMA%')
                                ->where('kelas', 'NOT ILIKE', '%SMK%')
                                ->where('kelas', 'NOT ILIKE', '%SD%')
                                ->where('kelas', 'NOT ILIKE', '%TK%');
                        });
                })->where(function ($sub) {
                    $sub->whereNull('kategori_kelas')
                        ->orWhere(function ($s) {
                            $s->where('kategori_kelas', 'NOT ILIKE', '%SMA%')
                                ->where('kategori_kelas', 'NOT ILIKE', '%SMK%')
                                ->where('kategori_kelas', 'NOT ILIKE', '%SD%');
                        });
                });
            });
        } elseif ($jenjang === 'SMA') {
            $query->where(function ($q) {
                $q->where('kelas', 'ILIKE', '%SMA%')
                    ->orWhere('kelas', 'ILIKE', '%SMK%')
                    ->orWhere('kategori_kelas', 'ILIKE', '%SMA%')
                    ->orWhere('kategori_kelas', 'ILIKE', '%SMK%')
                    ->orWhere('kelas', 'ILIKE', 'Kelas 10%')
                    ->orWhere('kelas', 'ILIKE', 'Kelas 11%')
                    ->orWhere('kelas', 'ILIKE', 'Kelas 12%')
                    ->orWhere('kelas', 'ILIKE', '10 %')
                    ->orWhere('kelas', 'ILIKE', '11 %')
                    ->orWhere('kelas', 'ILIKE', '12 %');
            })->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('kelas')
                        ->orWhere(function ($s) {
                            $s->where('kelas', 'NOT ILIKE', '%SMP%')
                                ->where('kelas', 'NOT ILIKE', '%SD%')
                                ->where('kelas', 'NOT ILIKE', '%TK%');
                        });
                })->where(function ($sub) {
                    $sub->whereNull('kategori_kelas')
                        ->orWhere(function ($s) {
                            $s->where('kategori_kelas', 'NOT ILIKE', '%SMP%')
                                ->where('kategori_kelas', 'NOT ILIKE', '%SD%');
                        });
                });
            });
        } elseif ($jenjang === 'UTBK') {
            $query->where(function ($q) {
                $q->where('kelas', 'ILIKE', '%UTBK%')
                    ->orWhere('kategori_kelas', 'ILIKE', '%UTBK%')
                    ->orWhere('kategori_kelas', 'ILIKE', '%SNBT%')
                    ->orWhere('kategori_kelas', 'ILIKE', '%TPA%')
                    ->orWhere('kelas', 'ILIKE', '%Alumni%')
                    ->orWhere('kelas', 'ILIKE', '%Gap Year%');
            });
        }
    }

    public function getMatrixData(bool $paginate = true): array
    {
        [$bulan, $tahun] = $this->getSafePeriod();

        $allKelompoksQuery = Kelompok::query()->with(['mapel']);
        if ($this->jenjang && $this->jenjang !== 'ALL') {
            $this->filterKelompokByJenjang($allKelompoksQuery, $this->jenjang);
        }
        $allKelompoks = $allKelompoksQuery->orderBy('nama_kelompok')->get();

        $kelompokId = (filled($this->kelompokId) && is_numeric($this->kelompokId))
            ? (int) $this->kelompokId
            : null;

        if ($kelompokId !== null && ! $allKelompoks->pluck('id')->contains($kelompokId)) {
            $kelompokId = null;
        }
        $this->kelompokId = $kelompokId;

        $startDate = Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth()->toDateString();
        $endDate = Carbon::createFromDate($tahun, $bulan, 1)->endOfMonth()->toDateString();

        $jadwalQuery = JadwalKelompok::with(['kelompok.mapel', 'tentor'])
            ->whereBetween('tanggal_sesi', [$startDate, $endDate]);

        if ($kelompokId !== null) {
            $jadwalQuery->where('kelompok_id', $kelompokId);
        } elseif ($this->jenjang && $this->jenjang !== 'ALL') {
            $jadwalQuery->whereHas('kelompok', function ($q) {
                $this->filterKelompokByJenjang($q, $this->jenjang);
            });
        }

        $jadwals = $jadwalQuery->orderBy('tanggal_sesi', 'asc')->orderBy('id', 'asc')->get();

        $mapelList = [];
        $sessionsByMapel = [];

        foreach ($jadwals as $jadwal) {
            $colKey = $jadwal->kelompok?->mapel_id ?? ('kelompok_' . $jadwal->kelompok_id);
            if (! isset($mapelList[$colKey])) {
                $colName = $kelompokId !== null
                    ? ($jadwal->kelompok?->mapel?->nama_mapel ?? $jadwal->kelompok?->nama_kelompok ?? 'Kelompok')
                    : ($jadwal->kelompok?->mapel?->nama_mapel ?? $jadwal->kelompok?->nama_kelompok ?? 'Mapel');

                $mapelList[$colKey] = [
                    'id' => $colKey,
                    'nama' => $colName,
                    'kelompok_id' => $jadwal->kelompok_id,
                ];
                $sessionsByMapel[$colKey] = [];
            }

            $sessionsByMapel[$colKey][] = $jadwal;
        }

        $siswaQuery = Siswa::query()->with('kelompok');

        if ($this->jenjang && $this->jenjang !== 'ALL') {
            $this->filterSiswaByJenjang($siswaQuery, $this->jenjang);
        }

        $allJadwalIds = $jadwals->pluck('id')->all();

        if ($kelompokId !== null) {
            $siswaQuery->where(function (Builder $q) use ($allJadwalIds, $kelompokId): void {
                $q->whereHas('kelompok', function ($kq) use ($kelompokId) {
                    $kq->where('kelompok.id', $kelompokId);
                });

                if (! empty($allJadwalIds)) {
                    $q->orWhereHas('detailPresensi', function ($dpq) use ($allJadwalIds): void {
                        $dpq->whereIn('jadwal_id', $allJadwalIds);
                    });
                }
            });
        }

        if (! empty($this->jenjangKelas)) {
            $val = trim($this->jenjangKelas);
            $siswaQuery->where(function ($q) use ($val) {
                $q->where('kelas', 'ILIKE', "%{$val}%")
                    ->orWhere('kategori_kelas', 'ILIKE', "%{$val}%");
            });
        }

        if (! empty(trim($this->searchSiswa))) {
            $siswaQuery->where('nama_lengkap', 'ILIKE', '%' . trim($this->searchSiswa) . '%');
        }

        $siswaQuery->aktifDiPeriode(
            Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth(),
            Carbon::createFromDate($tahun, $bulan, 1)->endOfMonth()
        );

        $siswaQuery->orderBy('nama_lengkap', 'asc');

        $siswas = $paginate
            ? $siswaQuery->paginate(25)
            : $siswaQuery->get();

        $visibleSiswaIds = $paginate
            ? $siswas->getCollection()->pluck('id')->all()
            : $siswas->pluck('id')->all();

        $presensis = [];

        if (! empty($allJadwalIds) && ! empty($visibleSiswaIds)) {
            $dpRecords = DetailPresensi::query()
                ->whereIn('jadwal_id', $allJadwalIds)
                ->whereIn('siswa_id', $visibleSiswaIds)
                ->get(['siswa_id', 'jadwal_id', 'status_kehadiran']);

            foreach ($dpRecords as $dp) {
                $presensis[$dp->siswa_id][$dp->jadwal_id] = $dp->status_kehadiran;
            }
        }

        return [
            'mapelList' => $mapelList,
            'sessionsByMapel' => $sessionsByMapel,
            'siswas' => $siswas,
            'presensis' => $presensis,
            'allKelompoks' => $allKelompoks,
            'bulan' => $bulan,
            'tahun' => $tahun,
        ];
    }

    private const XLSX_HEADER = 1;
    private const XLSX_TITLE = 2;
    private const XLSX_SUBTITLE = 3;
    private const XLSX_TEXT = 4;
    private const XLSX_CENTER = 5;
    private const XLSX_TOTAL = 10;
    private const XLSX_STATUS = ['H' => 6, 'I' => 7, 'S' => 8, 'A' => 9];

    public function exportExcel(): StreamedResponse
    {
        $matrix = $this->getMatrixData(paginate: false);
        $bulanNama = Carbon::createFromDate($matrix['tahun'], $matrix['bulan'], 1)->locale('id')->translatedFormat('F Y');

        $filename = 'Rekap_Presensi_'.str_replace(' ', '_', $bulanNama).'.xlsx';

        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
            'X-Content-Type-Options' => 'nosniff',
        ];

        $callback = function () use ($matrix, $bulanNama): void {
            $header = ['NO', 'NAMA SISWA', 'KELAS'];
            foreach ($matrix['mapelList'] as $mId => $m) {
                $mapelLabel = strtoupper((string) $m['nama']);
                $sessions = $matrix['sessionsByMapel'][$mId] ?? [];
                if (count($sessions) === 0) {
                    $header[] = $mapelLabel;
                    continue;
                }
                foreach ($sessions as $pIdx => $jadwal) {
                    $tglLabel = Carbon::parse($jadwal->tanggal_sesi)->format('d/m');
                    $header[] = $mapelLabel.' - P'.($pIdx + 1).' ('.$tglLabel.')';
                }
            }
            array_push($header, 'TOTAL HADIR (H)', 'TOTAL IZIN (I)', 'TOTAL SAKIT (S)', 'TOTAL ALPA (A)');

            $rows = [];
            $no = 1;
            foreach ($matrix['siswas'] as $s) {
                $counts = ['H' => 0, 'I' => 0, 'S' => 0, 'A' => 0];
                $kelasDisplay = $s->kelas ?: ($s->kategori_kelas ?: '-');

                $row = [
                    [$no++, self::XLSX_CENTER],
                    [(string) $s->nama_lengkap, self::XLSX_TEXT],
                    [(string) $kelasDisplay, self::XLSX_CENTER],
                ];

                foreach ($matrix['mapelList'] as $mId => $m) {
                    $sessions = $matrix['sessionsByMapel'][$mId] ?? [];
                    if (count($sessions) === 0) {
                        $row[] = ['-', self::XLSX_CENTER];
                        continue;
                    }
                    foreach ($sessions as $jadwal) {
                        $st = strtolower((string) ($matrix['presensis'][$s->id][$jadwal->id] ?? ''));
                        $code = match ($st) {
                            'hadir' => 'H',
                            'izin' => 'I',
                            'sakit' => 'S',
                            'alpa' => 'A',
                            default => '-',
                        };
                        if ($code !== '-') {
                            $counts[$code]++;
                        }
                        $row[] = [$code, self::XLSX_STATUS[$code] ?? self::XLSX_CENTER];
                    }
                }

                foreach (['H', 'I', 'S', 'A'] as $code) {
                    $row[] = [$counts[$code], self::XLSX_TOTAL];
                }

                $rows[] = $row;
            }

            $path = $this->writeXlsx('REKAPITULASI PRESENSI SISWA - PELITA ILMU', 'PERIODE: '.strtoupper($bulanNama), $header, $rows);
            try {
                readfile($path);
            } finally {
                @unlink($path);
            }
        };

        return new StreamedResponse($callback, 200, $headers);
    }

    private function writeXlsx(string $title, string $subtitle, array $header, array $rows): string
    {
        $headerRow = 4;
        $lastIndex = count($header) - 1;
        $lastLetter = self::xlsxColumn($lastIndex);
        $lastRow = $headerRow + count($rows);

        $sheetRows = [
            self::xlsxRow(1, [[$title, self::XLSX_TITLE]], 28),
            self::xlsxRow(2, [[$subtitle, self::XLSX_SUBTITLE]], 18),
            self::xlsxRow($headerRow, array_map(fn (string $text): array => [$text, self::XLSX_HEADER], $header), 42),
        ];
        foreach ($rows as $i => $cells) {
            $sheetRows[] = self::xlsxRow($headerRow + 1 + $i, $cells);
        }

        $cols = '';
        foreach (array_keys($header) as $i) {
            $width = match (true) {
                $i === 0 => 6,
                $i === 1 => 32,
                $i === 2 => 14,
                $i > $lastIndex - 4 => 14,
                default => 11,
            };
            $cols .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.$width.'" customWidth="1"/>';
        }

        $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $xmlHead = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';

        $sheet = $xmlHead
            .'<worksheet xmlns="'.$ns.'" xmlns:r="'.$rel.'">'
            .'<sheetViews><sheetView workbookViewId="0" showGridLines="0"><pane ySplit="'.$headerRow.'" topLeftCell="A'.($headerRow + 1).'" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .'<cols>'.$cols.'</cols>'
            .'<sheetData>'.implode('', $sheetRows).'</sheetData>'
            .'<autoFilter ref="A'.$headerRow.':'.$lastLetter.$lastRow.'"/>'
            .'<mergeCells count="2"><mergeCell ref="A1:'.$lastLetter.'1"/><mergeCell ref="A2:'.$lastLetter.'2"/></mergeCells>'
            .'</worksheet>';

        $workbook = $xmlHead
            .'<workbook xmlns="'.$ns.'" xmlns:r="'.$rel.'">'
            .'<bookViews><workbookView/></bookViews>'
            .'<sheets><sheet name="Rekap Presensi" sheetId="1" r:id="rId1"/></sheets>'
            .'<definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">\'Rekap Presensi\'!$A$'.$headerRow.':$'.$lastLetter.'$'.$lastRow.'</definedName></definedNames>'
            .'</workbook>';

        $files = [
            '[Content_Types].xml' => $xmlHead
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                .'</Types>',
            '_rels/.rels' => $xmlHead
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="'.$rel.'/officeDocument" Target="xl/workbook.xml"/>'
                .'</Relationships>',
            'xl/workbook.xml' => $workbook,
            'xl/_rels/workbook.xml.rels' => $xmlHead
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="'.$rel.'/worksheet" Target="worksheets/sheet1.xml"/>'
                .'<Relationship Id="rId2" Type="'.$rel.'/styles" Target="styles.xml"/>'
                .'</Relationships>',
            'xl/styles.xml' => self::xlsxStyles(),
            'xl/worksheets/sheet1.xml' => $sheet,
        ];

        $path = tempnam(sys_get_temp_dir(), 'rekap_xlsx_');
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat berkas Excel.');
        }
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();

        return $path;
    }

    private static function xlsxRow(int $rowNumber, array $cells, ?float $height = null): string
    {
        $attr = $height !== null ? ' ht="'.$height.'" customHeight="1"' : '';
        $xml = '<row r="'.$rowNumber.'"'.$attr.'>';

        foreach ($cells as $index => [$value, $style]) {
            $ref = self::xlsxColumn($index).$rowNumber;
            if (is_int($value)) {
                $xml .= '<c r="'.$ref.'" s="'.$style.'"><v>'.$value.'</v></c>';
            } else {
                $sanitized = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $value);
                $text = htmlspecialchars($sanitized, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $xml .= '<c r="'.$ref.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
            }
        }

        return $xml.'</row>';
    }

    private static function xlsxColumn(int $index): string
    {
        $letters = '';
        for ($n = $index + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $letters = chr(65 + (($n - 1) % 26)).$letters;
        }

        return $letters;
    }

    private static function xlsxStyles(): string
    {
        $border = '<border><left style="thin"><color rgb="FF94A3B8"/></left><right style="thin"><color rgb="FF94A3B8"/></right>'
            .'<top style="thin"><color rgb="FF94A3B8"/></top><bottom style="thin"><color rgb="FF94A3B8"/></bottom><diagonal/></border>';

        $fill = static fn (string $rgb): string => '<fill><patternFill patternType="solid"><fgColor rgb="FF'.$rgb.'"/><bgColor indexed="64"/></patternFill></fill>';

        $xf = static fn (int $font, int $fillId, int $borderId, string $align = ''): string => '<xf numFmtId="0" fontId="'.$font.'" fillId="'.$fillId.'" borderId="'.$borderId.'" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
            .($align !== '' ? '<alignment '.$align.'/>' : '').'</xf>';

        $center = 'horizontal="center" vertical="center" wrapText="1"';
        $left = 'horizontal="left" vertical="center" wrapText="1"';

        $xfs = [
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>',
            $xf(1, 2, 1, $center),
            $xf(2, 0, 0, 'horizontal="left" vertical="center"'),
            $xf(4, 0, 0, 'horizontal="left" vertical="center"'),
            $xf(0, 0, 1, $left),
            $xf(0, 0, 1, $center),
            $xf(3, 3, 1, $center),
            $xf(3, 4, 1, $center),
            $xf(3, 5, 1, $center),
            $xf(3, 6, 1, $center),
            $xf(3, 7, 1, $center),
        ];

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="5">'
            .'<font><sz val="11"/><color rgb="FF1F2937"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><color rgb="FF193836"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FF1F2937"/><name val="Calibri"/></font>'
            .'<font><i/><sz val="10"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="8">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .$fill('009688')
            .$fill('DCFCE7')
            .$fill('DBEAFE')
            .$fill('FEF3C7')
            .$fill('FEE2E2')
            .$fill('E6F4F3')
            .'</fills>'
            .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'.$border.'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="'.count($xfs).'">'.implode('', $xfs).'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }
}
