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