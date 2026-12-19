<?php
namespace App\Models;

use App\Models\Concerns\Auditable;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property-read ?MataPelajaran $mapel
 * @property-read ?User $tentor
 * @property-read Collection<int, Siswa> $siswa
 * @property-read Collection<int, JadwalKelompok> $jadwalKelompok
 */
class Kelompok extends Model
{
    use Auditable;

    protected string $auditName = 'Kelompok';

    protected $table = 'kelompok';

    protected $fillable = [
        'nama_kelompok',
        'mapel_id',
        'tentor_id',
        'jenjang',
        'tingkat_kelas',
        'jadwal_hari',
        'jam_mulai',
        'jam_selesai',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $kelompok): void {
            if ($kelompok->mapel_id && ! $kelompok->relationLoaded('mapel')) {
                $kelompok->load('mapel');
            }

            $resolvedJenjang = $kelompok->resolvedJenjang();
            if ($resolvedJenjang !== null) {
                $kelompok->jenjang = $resolvedJenjang;
            }

            if (blank($kelompok->tingkat_kelas)) {
                $resolvedTingkat = $kelompok->resolvedTingkatKelas();
                if ($resolvedTingkat !== null) {
                    $kelompok->tingkat_kelas = $resolvedTingkat;
                }
            }
        });
    }

    /**
     * Ekstrak jenjang dan tingkat kelas dari string kelas/kategori dengan word-boundary tegas.
     *
     * @return array{jenjang: ?string, tingkat: ?string}
     */
    public static function resolveClassScope(?string $rawKelas, ?string $rawKategori = null): array
    {
        $kelasUpper = strtoupper(trim((string) $rawKelas));
        $katUpper = strtoupper(trim((string) $rawKategori));

        if ($kelasUpper === '' && $katUpper === '') {
            return ['jenjang' => null, 'tingkat' => null];
        }

        if ($kelasUpper !== '') {
            if (preg_match('/\bTK(?:\s+|-)A\b/i', $kelasUpper)) {
                return ['jenjang' => 'TK', 'tingkat' => 'TK A'];
            }
            if (preg_match('/\bTK(?:\s+|-)B\b/i', $kelasUpper)) {
                return ['jenjang' => 'TK', 'tingkat' => 'TK B'];
            }
            if (preg_match('/\b(?:TK|PAUD)\b/i', $kelasUpper)) {
                return ['jenjang' => 'TK', 'tingkat' => null];
            }

            if (preg_match('/\b(10|11|12|[1-9])\s*-\s*(10|11|12|[1-9])\b/', $kelasUpper, $rangeMatch)) {
                $endNum = (int) $rangeMatch[2];
                $jenjang = match (true) {
                    $endNum <= 6 => 'SD',
                    $endNum <= 9 => 'SMP',
                    default => 'SMA',
                };

                return ['jenjang' => $jenjang, 'tingkat' => null];
            }

            $explicitNum = null;
            if (preg_match('/\b(?:KELAS|KLS)\.?\s*(10|11|12|[1-9])\b/i', $kelasUpper, $m)) {
                $explicitNum = (int) $m[1];
            } elseif (preg_match('/\b(10|11|12|[1-9])\s*(?:SD|SMP|SMA|SMK)\b/i', $kelasUpper, $m)) {
                $explicitNum = (int) $m[1];
            } elseif (preg_match('/\b(?:SD|SMP|SMA|SMK)\s*(?:KLS|KELAS)?\.?\s*(10|11|12|[1-9])\b/i', $kelasUpper, $m)) {
                $explicitNum = (int) $m[1];
            }

            if ($explicitNum !== null) {
                $jenjang = match (true) {
                    $explicitNum <= 6 => 'SD',
                    $explicitNum <= 9 => 'SMP',
                    default => 'SMA',
                };

                return ['jenjang' => $jenjang, 'tingkat' => (string) $explicitNum];
            }

            if (preg_match('/\b(?:ALUMNI|GAP\s*YEAR|UTBK|SNBT)\b|PK\s*&\s*PM/i', $kelasUpper)) {
                return ['jenjang' => 'SMA', 'tingkat' => 'ALUMNI'];
            }

            if (preg_match('/\bSD\b/i', $kelasUpper)) {
                return ['jenjang' => 'SD', 'tingkat' => null];
            }
            if (preg_match('/\bSMP\b/i', $kelasUpper)) {
                return ['jenjang' => 'SMP', 'tingkat' => null];
            }
            if (preg_match('/\b(?:SMA|SMK)\b/i', $kelasUpper)) {
                return ['jenjang' => 'SMA', 'tingkat' => null];
            }

            if (preg_match('/\b(10|11|12|[1-9])\b/', $kelasUpper, $m)) {
                $num = (int) $m[1];
                $jenjang = match (true) {
                    $num <= 6 => 'SD',
                    $num <= 9 => 'SMP',
                    default => 'SMA',
                };

                return ['jenjang' => $jenjang, 'tingkat' => (string) $num];
            }
        }

        if ($katUpper !== '') {
            if (preg_match('/\bTK(?:\s+|-)A\b/i', $katUpper)) {
                return ['jenjang' => 'TK', 'tingkat' => 'TK A'];
            }
            if (preg_match('/\bTK(?:\s+|-)B\b/i', $katUpper)) {
                return ['jenjang' => 'TK', 'tingkat' => 'TK B'];
            }
            if (preg_match('/\b(?:TK|PAUD)\b/i', $katUpper)) {
                return ['jenjang' => 'TK', 'tingkat' => null];
            }
            if (preg_match('/\b(10|11|12|[1-9])\s*(?:SD|SMP|SMA|SMK)\b/i', $katUpper, $m)) {
                $num = (int) $m[1];
                $jenjang = match (true) {
                    $num <= 6 => 'SD',
                    $num <= 9 => 'SMP',
                    default => 'SMA',
                };

                return ['jenjang' => $jenjang, 'tingkat' => (string) $num];
            }
            if (preg_match('/\bSD\b/i', $katUpper)) {
                return ['jenjang' => 'SD', 'tingkat' => null];
            }
            if (preg_match('/\bSMP\b/i', $katUpper)) {
                return ['jenjang' => 'SMP', 'tingkat' => null];
            }
            if (preg_match('/\b(?:SMA|SMK|UTBK|SNBT|ALUMNI)\b/i', $katUpper)) {
                return ['jenjang' => 'SMA', 'tingkat' => null];
            }
        }

        return ['jenjang' => null, 'tingkat' => null];
    }

    /**
     * Resolusi jenjang & tingkat kelas otoritatif kelompok belajar (mencegah salah klasifikasi seperti MTK -> TK).
     *
     * @return array{jenjang: ?string, tingkat: ?string}
     */
    public function resolvedClassScope(): array
    {
        $primaryText = trim(implode(' ', array_filter([
            $this->tingkat_kelas,
            $this->nama_kelompok,
            $this->relationLoaded('mapel') ? $this->mapel?->nama_mapel : null,
        ])));

        $dbJenjang = strtoupper(trim((string) $this->jenjang));
        if (in_array($dbJenjang, ['SMK', 'UTBK', 'SNBT'], true)) {
            $dbJenjang = 'SMA';
        }

        return self::resolveClassScope($primaryText, $dbJenjang ?: null);
    }

    public function resolvedJenjang(): ?string
    {
        return $this->resolvedClassScope()['jenjang'];
    }

    public function resolvedTingkatKelas(): ?string
    {
        $scope = $this->resolvedClassScope();
        $raw = trim((string) $this->tingkat_kelas);

        if ($scope['tingkat'] === 'ALUMNI') {
            return str_contains(strtoupper($raw), 'ALUMNI') ? 'Alumni' : ($raw ?: 'Alumni');
        }

        if (in_array($scope['tingkat'], ['TK A', 'TK B'], true)) {
            return $scope['tingkat'];
        }

        if ($scope['tingkat'] !== null && $scope['jenjang'] !== null) {
            return "{$scope['tingkat']} {$scope['jenjang']}";
        }

        return $raw !== '' ? $raw : null;
    }

    /**
     * Ambil ID seluruh kelompok belajar pada jenjang tertentu (TK, SD, SMP, SMA).
     *
     * @return list<int>
     */
    public static function matchingIdsForJenjang(string $jenjang): array
    {
        $target = strtoupper(trim($jenjang));
        if (! in_array($target, ['TK', 'SD', 'SMP', 'SMA'], true)) {
            return [];
        }

        return self::query()
            ->with(['mapel'])
            ->get(['id', 'nama_kelompok', 'jenjang', 'tingkat_kelas', 'mapel_id'])
            ->filter(fn (self $kelompok): bool => $kelompok->resolvedJenjang() === $target)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Cek kecocokan kelompok belajar dengan kelas & kategori kelas siswa.
     */
    public function matchesStudentClass(?string $siswaKelas, ?string $siswaKategori = null): bool
    {
        $studentScope = self::resolveClassScope($siswaKelas, $siswaKategori);
        $sJenjang = $studentScope['jenjang'];
        $sTingkat = $studentScope['tingkat'];

        if ($sJenjang === null && $sTingkat === null) {
            return false;
        }

        $groupScope = $this->resolvedClassScope();
        $gJenjang = $groupScope['jenjang'];
        $gTingkat = $groupScope['tingkat'];
        $groupText = trim(($this->tingkat_kelas ?? '') . ' ' . ($this->nama_kelompok ?? ''));

        if ($sJenjang !== null && $gJenjang !== null && $sJenjang !== $gJenjang) {
            return false;
        }

        if ($sTingkat === null) {
            return true;
        }

        $upperGroupText = strtoupper($groupText);
        $isUtbkOrAlumniGroup = $gTingkat === 'ALUMNI'
            || str_contains($upperGroupText, 'ALUMNI')
            || str_contains($upperGroupText, 'GAP YEAR')
            || str_contains($upperGroupText, 'UTBK')
            || str_contains($upperGroupText, 'SNBT')
            || str_contains($upperGroupText, 'PK&PM');
        $isTkaGroup = str_contains($upperGroupText, 'TKA');

        if ($sJenjang === 'SMP' && $sTingkat === '7' && $isTkaGroup) {
            return false;
        }

        if ($sJenjang === 'SMA' && in_array($sTingkat, ['10', '11'], true) && $isUtbkOrAlumniGroup) {
            return false;
        }

        if ($sJenjang === 'SMA' && $sTingkat === '10' && $isTkaGroup) {
            return false;
        }

        if ($sTingkat === 'ALUMNI') {
            return $isUtbkOrAlumniGroup || $gTingkat === '12';
        }

        if ($sTingkat === '12') {
            return $gTingkat === '12' || $isUtbkOrAlumniGroup;
        }

        if ($gTingkat !== null) {
            return $gTingkat === $sTingkat;
        }

        if (is_numeric($sTingkat) && preg_match('/\b(10|11|12|[1-9])\s*-\s*(10|11|12|[1-9])\b/', (string) ($this->tingkat_kelas ?? ''), $range)) {
            return (int) $sTingkat >= (int) $range[1] && (int) $sTingkat <= (int) $range[2];
        }

        return $gJenjang === $sJenjang && ! $isUtbkOrAlumniGroup;
    }

    /**
     * Ambil ID seluruh kelompok belajar yang sesuai dengan kelas siswa.
     *
     * @return list<int>
     */
    public static function matchingIdsForClass(?string $siswaKelas, ?string $siswaKategori = null): array
    {
        $studentScope = self::resolveClassScope($siswaKelas, $siswaKategori);
        if ($studentScope['jenjang'] === null && $studentScope['tingkat'] === null) {
            return [];
        }

        return self::query()
            ->with(['mapel'])
            ->get(['id', 'nama_kelompok', 'jenjang', 'tingkat_kelas', 'mapel_id'])
            ->filter(fn (self $kelompok): bool => $kelompok->matchesStudentClass($siswaKelas, $siswaKategori))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * @return BelongsTo<MataPelajaran, $this>
     */
    public function mapel(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mapel_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function tentor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tentor_id');
    }

    /**
     * @return BelongsToMany<Siswa, $this, Pivot>
     */
    public function siswa(): BelongsToMany
    {
        return $this->belongsToMany(Siswa::class, 'pemetaan_kelompok', 'kelompok_id', 'siswa_id')
            ->withTimestamps();
    }

    /**
     * @return HasMany<JadwalKelompok, $this>
     */
    public function jadwalKelompok(): HasMany
    {
        return $this->hasMany(JadwalKelompok::class, 'kelompok_id');
    }
}