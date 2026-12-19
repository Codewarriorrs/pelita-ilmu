<?php

namespace App\Models;

use App\Models\Concerns\Auditable;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read ?JadwalKelompok $jadwal
 * @property-read ?Siswa $siswa
 */
class DetailPresensi extends Model
{
    use Auditable;

    protected string $auditName = 'Presensi';

    use HasFactory;

    // Supaya Eloquent tidak mencari tabel jamak 'detail_presensis'
    protected $table = 'detail_presensi';

    protected $fillable = [
        'jadwal_id',
        'siswa_id',
        'status_kehadiran',
    ];

    /**
     * @return BelongsTo<JadwalKelompok, $this>
     */
    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalKelompok::class, 'jadwal_id');
    }

    /**
     * @return BelongsTo<Siswa, $this>
     */
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }
}