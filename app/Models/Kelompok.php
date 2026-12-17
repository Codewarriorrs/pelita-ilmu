<?php
namespace App\Models;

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

    /**
     * Ekstrak jenjang dan tingkat kelas dari string kelas/kategori.
     *
     * @return array{jenjang: ?string, tingkat: ?string}
     */
    public static function resolveClassScope(?string $rawKelas, ?string $rawKategori = null): array
    {
        $kelasUpper = strtoupper(trim((string) $rawKelas));
        $katUpper = strtoupper(trim((string) $rawKategori));
        $combined = trim($kelasUpper . ' ' . $katUpper);

        if ($combined === '') {
            return ['jenjang' => null, 'tingkat' => null];
        }

        if (str_contains($kelasUpper, 'TK A')) {
            return ['jenjang' => 'TK', 'tingkat' => 'TK A'];
        }
        if (str_contains($kelasUpper, 'TK B')) {
            return ['jenjang' => 'TK', 'tingkat' => 'TK B'];
        }
        if (str_contains($combined, 'TK') || str_contains($combined, 'PAUD')) {
            return ['jenjang' => 'TK', 'tingkat' => null];
        }

        if (str_contains($kelasUpper, 'ALUMNI') || str_contains($kelasUpper, 'GAP YEAR')) {
            return ['jenjang' => 'SMA', 'tingkat' => 'ALUMNI'];
        }

        $num = null;
        if (preg_match('/\b(10|11|12|[1-9])\b/', $kelasUpper, $m)) {
            $num = (int) $m[1];
        } elseif (preg_match('/\b(10|11|12|[1-9])\s*(SD|SMP|SMA|SMK)\b/', $katUpper, $m)) {
            $num = (int) $m[1];
        }

        if ($num !== null) {
            $jenjang = match (true) {
                $num <= 6 => 'SD',
                $num <= 9 => 'SMP',
                default => 'SMA',
            };

            return ['jenjang' => $jenjang, 'tingkat' => (string) $num];
        }

        if (str_contains($combined, 'SD')) {
            return ['jenjang' => 'SD', 'tingkat' => null];
        }
        if (str_contains($combined, 'SMP')) {
            return ['jenjang' => 'SMP', 'tingkat' => null];
        }
        if (str_contains($combined, 'SMA') || str_contains($combined, 'SMK') || str_contains($combined, 'UTBK') || str_contains($combined, 'SNBT')) {
            return ['jenjang' => 'SMA', 'tingkat' => null];
        }

        return ['jenjang' => null, 'tingkat' => null];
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

        $gJenjang = strtoupper(trim((string) $this->jenjang)) ?: null;
        $groupText = trim(($this->tingkat_kelas ?? '') . ' ' . ($this->nama_kelompok ?? ''));
        $groupScope = self::resolveClassScope($this->tingkat_kelas ?: $this->nama_kelompok, $gJenjang);
        $gJenjang ??= $groupScope['jenjang'];
        $gTingkat = $groupScope['tingkat'];

        if ($gJenjang === 'UTBK') {
            $gJenjang = 'SMA';
            $gTingkat ??= 'ALUMNI';
        }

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
            ->get(['id', 'nama_kelompok', 'jenjang', 'tingkat_kelas'])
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