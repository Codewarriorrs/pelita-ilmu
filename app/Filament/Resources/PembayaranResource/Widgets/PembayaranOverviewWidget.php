<?php

namespace App\Filament\Resources\PembayaranResource\Widgets;

use App\Filament\Resources\PembayaranResource\Pages\ListPembayarans;
use App\Models\Pembayaran;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use Carbon\Carbon;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class PembayaranOverviewWidget extends BaseWidget
{
    use InteractsWithPageTable;

    protected static bool $isLazy = false;

    public const SESSION_KEY = 'pembayaran_overview_visible_cards';

    public const CARD_OPTIONS = [
        'total' => 'Total Pemasukan',
        'tunai' => 'Pemasukan Tunai',
        'transfer' => 'Pemasukan Transfer',
        'qris' => 'Pemasukan QRIS',
        'pendaftaran' => 'Uang Pendaftaran',
        'tagihan' => 'Status Tagihan',
    ];

    protected ?string $pollingInterval = null;

    protected int | string | array $columnSpan = 'full';

    protected string $view = 'filament.resources.pembayaran-resource.widgets.pembayaran-overview-widget';

    protected function getTablePage(): string
    {
        return ListPembayarans::class;
    }

    public function getVisibleCards(): array
    {
        $saved = session(self::SESSION_KEY);

        if (! is_array($saved)) {
            return array_keys(self::CARD_OPTIONS);
        }

        return array_values(array_intersect(array_keys(self::CARD_OPTIONS), $saved));
    }

    public function toggleCard(string $cardKey): void
    {
        if (! array_key_exists($cardKey, self::CARD_OPTIONS)) {
            return;
        }

        $visible = $this->getVisibleCards();

        if (in_array($cardKey, $visible, true)) {
            $visible = array_values(array_diff($visible, [$cardKey]));
        } else {
            $visible[] = $cardKey;
            $visible = array_values(array_intersect(array_keys(self::CARD_OPTIONS), $visible));
        }

        session()->put(self::SESSION_KEY, $visible);
        $this->cachedStats = null;
        unset($this->cachedSchemas['content']);
    }

    public function showAllCards(): void
    {
        session()->put(self::SESSION_KEY, array_keys(self::CARD_OPTIONS));
        $this->cachedStats = null;
        unset($this->cachedSchemas['content']);
    }

    public function setPeriodeFilter(string $mode): void
    {
        $this->dispatch('set-periode-filter', mode: $mode);
    }

    public function setSpecificMonth(int|string $bulan): void
    {
        $raw = (string) $bulan;

        if (str_starts_with($raw, 'YEAR:')) {
            $year = (int) substr($raw, 5);
            if ($year >= 2000 && $year <= 2100) {
                $this->dispatch('set-specific-year', tahun: $year);
            }

            return;
        }

        if (is_numeric($raw) && (int) $raw >= 1 && (int) $raw <= 12) {
            $this->dispatch('set-specific-month', bulan: (int) $raw);
        }
    }

    protected function getColumns(): int | array | null
    {
        $count = count($this->getVisibleCards());

        return match ($count) {
            0, 1 => 1,
            2 => ['@xl' => 2, '!@lg' => 2],
            3, 6 => ['@xl' => 3, '!@lg' => 3],
            4 => ['@xl' => 4, '!@lg' => 4],
            default => ['@xl' => 5, '!@lg' => 5],
        };
    }

    protected function resolveFilterContext(): array
    {
        $periodeRaw = $this->tableFilters['periode_waktu']['value'] ?? null;
        $periodeWaktu = (filled($periodeRaw) && in_array((string) $periodeRaw, ['BULAN', 'HARI_INI', 'MINGGU_INI', 'TAHUN', 'SEMUA'], true))
            ? (string) $periodeRaw
            : 'BULAN';

        $bulanRaw = $this->tableFilters['untuk_bulan']['value'] ?? (string) (int) now()->month;
        $bulan = null;
        if ($periodeWaktu === 'BULAN' && (string) $bulanRaw !== 'ALL' && is_numeric($bulanRaw)) {
            $bulanInt = (int) $bulanRaw;
            if ($bulanInt >= 1 && $bulanInt <= 12) {
                $bulan = $bulanInt;
            }
        }

        $tahunRaw = $this->tableFilters['untuk_tahun']['value'] ?? null;
        $tahun = (filled($tahunRaw) && is_numeric($tahunRaw) && (int) $tahunRaw >= 2000 && (int) $tahunRaw <= 2100)
            ? (int) $tahunRaw
            : (int) now()->year;

        $metodeFilter = filled($this->tableFilters['metode_bayar']['value'] ?? null)
            ? (string) $this->tableFilters['metode_bayar']['value']
            : null;

        $cutoffStart = match ($periodeWaktu) {
            'HARI_INI' => Carbon::today()->startOfDay(),
            'MINGGU_INI' => Carbon::now()->startOfWeek()->startOfDay(),
            'SEMUA' => null,
            default => $bulan !== null
                ? Carbon::createFromDate($tahun, $bulan, 1)->startOfDay()
                : Carbon::createFromDate($tahun, 1, 1)->startOfDay(),
        };

        $cutoffEnd = match ($periodeWaktu) {
            'HARI_INI' => Carbon::today()->endOfDay(),
            'MINGGU_INI' => Carbon::now()->endOfWeek()->endOfDay(),
            'SEMUA' => null,
            default => $bulan !== null
                ? Carbon::createFromDate($tahun, $bulan, 1)->endOfMonth()->endOfDay()
                : Carbon::createFromDate($tahun, 12, 31)->endOfDay(),
        };

        $labelPeriode = match ($periodeWaktu) {
            'HARI_INI' => 'Hari Ini (' . Carbon::today()->locale('id')->translatedFormat('d M Y') . ')',
            'MINGGU_INI' => 'Minggu Ini (' . Carbon::now()->startOfWeek()->locale('id')->translatedFormat('d M') . ' - ' . Carbon::now()->endOfWeek()->locale('id')->translatedFormat('d M Y') . ')',
            'SEMUA' => 'Semua Periode',
            default => $bulan !== null
                ? Carbon::createFromDate($tahun, $bulan, 1)->locale('id')->translatedFormat('F Y')
                : "Tahun {$tahun}",
        };

        return [
            'periode_waktu' => $periodeWaktu,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'metode_filter' => $metodeFilter,
            'cutoff_start' => $cutoffStart,
            'cutoff_end' => $cutoffEnd,
            'label_periode' => $labelPeriode,
        ];
    }

    protected function getStats(): array
    {
        $ctx = $this->resolveFilterContext();
        $periodeWaktu = $ctx['periode_waktu'];
        $bulan = $ctx['bulan'];
        $tahun = $ctx['tahun'];
        $metodeFilter = $ctx['metode_filter'];
        $cutoffStart = $ctx['cutoff_start'];
        $cutoffEnd = $ctx['cutoff_end'];
        $labelPeriode = $ctx['label_periode'];

        $applyPeriod = function (Builder $query) use ($periodeWaktu, $bulan, $tahun): void {
            match ($periodeWaktu) {
                'HARI_INI' => $query->whereDate('tanggal_bayar', Carbon::today()->toDateString()),
                'MINGGU_INI' => $query->whereBetween('tanggal_bayar', [
                    Carbon::now()->startOfWeek()->startOfDay()->toDateTimeString(),
                    Carbon::now()->endOfWeek()->endOfDay()->toDateTimeString(),
                ]),
                'SEMUA' => $query,
                default => $bulan !== null
                    ? $query->where('untuk_bulan', $bulan)->where('untuk_tahun', $tahun)
                    : $query->where('untuk_tahun', $tahun),
            };
        };

        $pembayaranQuery = Pembayaran::query()
            ->where('status_bayar', 'LUNAS')
            ->whereHas('siswa', fn (Builder $sq) => $sq->where('status_siswa', '!=', 'CALON'));

        $applyPeriod($pembayaranQuery);

        if ($metodeFilter) {
            $pembayaranQuery->where('metode_bayar', $metodeFilter);
        }

        $rekapMetode = $pembayaranQuery
            ->selectRaw('metode_bayar, COALESCE(SUM(biaya_dibayar), 0) as total')
            ->groupBy('metode_bayar')
            ->pluck('total', 'metode_bayar')
            ->toArray();

        $tunai = (float) ($rekapMetode['TUNAI'] ?? 0);
        $transfer = (float) ($rekapMetode['TRANSFER'] ?? 0);
        $qris = (float) ($rekapMetode['QRIS'] ?? 0);

        $dateExpr = 'COALESCE(tanggal_bayar_pendaftaran, updated_at, tanggal_masuk)';
        $pendaftaranQuery = Pendaftaran::query()
            ->where('status_tindak_lanjut', 'DITERIMA');

        match ($periodeWaktu) {
            'HARI_INI' => $pendaftaranQuery->whereRaw("({$dateExpr})::date = ?", [Carbon::today()->toDateString()]),
            'MINGGU_INI' => $pendaftaranQuery->whereRaw("({$dateExpr}) BETWEEN ? AND ?", [
                Carbon::now()->startOfWeek()->startOfDay()->toDateTimeString(),
                Carbon::now()->endOfWeek()->endOfDay()->toDateTimeString(),
            ]),
            'SEMUA' => $pendaftaranQuery,
            default => $pendaftaranQuery->whereRaw("({$dateExpr}) BETWEEN ? AND ?", [
                $cutoffStart?->toDateTimeString() ?? Carbon::createFromDate($tahun, 1, 1)->startOfDay()->toDateTimeString(),
                $cutoffEnd?->toDateTimeString() ?? Carbon::createFromDate($tahun, 12, 31)->endOfDay()->toDateTimeString(),
            ]),
        };

        if ($metodeFilter) {
            $pendaftaranQuery->where('metode_bayar_pendaftaran', $metodeFilter);
        }

        $rekapPendaftaran = $pendaftaranQuery
            ->selectRaw("COALESCE(metode_bayar_pendaftaran, 'UNKNOWN') as metode, COUNT(*) as jumlah, COALESCE(SUM(nominal_pendaftaran), 0) as total")
            ->groupByRaw("COALESCE(metode_bayar_pendaftaran, 'UNKNOWN')")
            ->get();

        $jumlahPendaftar = 0;
        $totalPendaftaran = 0.0;

        foreach ($rekapPendaftaran as $row) {
            $jumlahPendaftar += (int) $row->jumlah;
            $nominal = (float) $row->total;
            $totalPendaftaran += $nominal;

            match (strtoupper((string) $row->metode)) {
                'TUNAI' => $tunai += $nominal,
                'TRANSFER' => $transfer += $nominal,
                'QRIS' => $qris += $nominal,
                default => null,
            };
        }

        $totalPeriode = $tunai + $transfer + $qris;

        $subteksPendaftaran = match ($periodeWaktu) {
            'HARI_INI' => "{$jumlahPendaftar} pendaftar hari ini",
            'MINGGU_INI' => "{$jumlahPendaftar} pendaftar minggu ini",
            'SEMUA' => "{$jumlahPendaftar} pendaftar semua periode",
            default => $bulan !== null
                ? (($bulan === (int) now()->month && $tahun === (int) now()->year)
                    ? "{$jumlahPendaftar} pendaftar bulan ini"
                    : "{$jumlahPendaftar} pendaftar " . Carbon::createFromDate($tahun, $bulan, 1)->locale('id')->translatedFormat('F Y'))
                : "{$jumlahPendaftar} pendaftar tahun {$tahun}",
        };

        $eligibleSiswaQuery = Siswa::query()
            ->where('status_siswa', '!=', 'CALON')
            ->aktifDiPeriode($cutoffStart, $cutoffEnd);

        $totalEligible = (clone $eligibleSiswaQuery)->count();
        $jumlahLunas = (clone $eligibleSiswaQuery)
            ->whereHas('pembayarans', function (Builder $q) use ($applyPeriod): void {
                $q->where('status_bayar', 'LUNAS');
                $applyPeriod($q);
            })
            ->count();
        $jumlahBelum = max(0, $totalEligible - $jumlahLunas);

        $formatRupiah = fn (float $amount): string => 'Rp ' . number_format($amount, 0, ',', '.');

        $allCards = [
            'total' => Stat::make('Total Pemasukan Periode Ini', $formatRupiah($totalPeriode))
                ->description($labelPeriode)
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('primary'),

            'tunai' => Stat::make('Pemasukan Tunai', $formatRupiah($tunai))
                ->description('Pembayaran Cash / Tunai')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('success'),

            'transfer' => Stat::make('Pemasukan Transfer', $formatRupiah($transfer))
                ->description('Transfer Rekening Bank')
                ->descriptionIcon('heroicon-m-credit-card')
                ->color('info'),

            'qris' => Stat::make('Pemasukan QRIS', $formatRupiah($qris))
                ->description('Pembayaran QRIS')
                ->descriptionIcon('heroicon-m-qr-code')
                ->color('warning'),

            'pendaftaran' => Stat::make('Uang Pendaftaran', $formatRupiah($totalPendaftaran))
                ->description($subteksPendaftaran)
                ->descriptionIcon('heroicon-m-user-plus')
                ->color('primary'),

            'tagihan' => Stat::make('Status Tagihan', "{$jumlahLunas} Lunas / {$jumlahBelum} Belum")
                ->description($cutoffEnd ? "Dari {$totalEligible} siswa terdaftar s.d. periode" : "Dari {$totalEligible} siswa terdaftar (semua periode)")
                ->descriptionIcon('heroicon-m-user-group')
                ->color($jumlahBelum > 0 ? 'warning' : 'success'),
        ];

        $visibleKeys = $this->getVisibleCards();

        return array_values(array_intersect_key($allCards, array_flip($visibleKeys)));
    }

    protected function getViewData(): array
    {
        $ctx = $this->resolveFilterContext();

        return [
            ...parent::getViewData(),
            'cardOptions' => self::CARD_OPTIONS,
            'visibleCards' => $this->getVisibleCards(),
            'labelPeriode' => $ctx['label_periode'],
            'periodeWaktu' => $ctx['periode_waktu'],
            'activeBulan' => $ctx['bulan'],
            'currentMonth' => $ctx['bulan'] ?? (int) now()->month,
            'currentYear' => $ctx['tahun'] ?? (int) now()->year,
            'tahunOptions' => \App\Filament\Resources\PembayaranResource::getTahunOptions(),
        ];
    }
}
