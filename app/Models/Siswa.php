<?php

namespace App\Models;

use App\Models\Concerns\Auditable;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property-read Collection<int, Pembayaran> $pembayarans
 * @property-read Collection<int, Kelompok> $kelompok
 * @property-read Collection<int, DetailPresensi> $detailPresensi
 * @property-read Collection<int, RiwayatStatusSiswa> $riwayatStatus
 */
class Siswa extends Model
{
    use Auditable;

    protected string $auditName = 'Siswa';

    use HasFactory;

    protected $table = 'siswa';

    protected $fillable = [
        'nama_lengkap',
        'asal_sekolah',
        'kelas',
        'kategori_kelas',
        'pilihan_mapel',
        'tipe_belajar',
        'tipe_jatuh_tempo',
        'status_siswa',
        'tanggal_daftar',
        'tanggal_keluar',
        'tanggal_lahir',
        'alamat_rumah',
        'no_telp_siswa',
        'nama_ortu',
        'no_telp_ortu',
        'biaya_bulanan',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_daftar' => 'date',
        'tanggal_keluar' => 'date',
        'tanggal_lahir' => 'date',
        'pilihan_mapel' => 'array',
        'biaya_bulanan' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::created(function (Siswa $siswa): void {
            if ($siswa->status_siswa === 'AKTIF') {
                $siswa->riwayatStatus()->create([
                    'tanggal_mulai' => $siswa->tanggal_daftar?->toDateString() ?? now()->toDateString(),
                    'tanggal_selesai' => null,
                    'catatan' => 'Periode aktif awal',
                ]);
            } elseif ($siswa->status_siswa === 'NONAKTIF' && $siswa->tanggal_keluar !== null) {
                $siswa->riwayatStatus()->create([
                    'tanggal_mulai' => $siswa->tanggal_daftar?->toDateString() ?? $siswa->tanggal_keluar->toDateString(),
                    'tanggal_selesai' => $siswa->tanggal_keluar->toDateString(),
                    'catatan' => 'Periode awal nonaktif',
                ]);
            }
        });

        static::updating(function (Siswa $siswa): void {
            if ($siswa->isDirty('status_siswa')
                && $siswa->getOriginal('status_siswa') === 'NONAKTIF'
                && $siswa->status_siswa === 'AKTIF'
                && ! $siswa->isDirty('tanggal_keluar')) {
                $siswa->tanggal_keluar = null;
            }
        });

        static::updated(function (Siswa $siswa): void {
            if ($siswa->wasChanged('status_siswa')) {
                $oldStatus = $siswa->getOriginal('status_siswa');
                $newStatus = $siswa->status_siswa;

                if ($oldStatus === 'AKTIF' && $newStatus === 'NONAKTIF') {
                    $tglSelesai = $siswa->tanggal_keluar?->toDateString() ?? now()->toDateString();
                    $open = $siswa->riwayatStatus()
                        ->whereNull('tanggal_selesai')
                        ->latest('tanggal_mulai')
                        ->latest('id')
                        ->first();

                    if ($open) {
                        $open->update(['tanggal_selesai' => $tglSelesai]);
                    } else {
                        $siswa->riwayatStatus()->create([
                            'tanggal_mulai' => $siswa->tanggal_daftar?->toDateString() ?? $tglSelesai,
                            'tanggal_selesai' => $tglSelesai,
                            'catatan' => 'Nonaktif',
                        ]);
                    }
                } elseif ($oldStatus === 'NONAKTIF' && $newStatus === 'AKTIF') {
                    $siswa->riwayatStatus()->create([
                        'tanggal_mulai' => now()->toDateString(),
                        'tanggal_selesai' => null,
                        'catatan' => 'Reaktivasi setelah cuti/nonaktif',
                    ]);
                } elseif ($newStatus === 'AKTIF' && ! $siswa->riwayatStatus()->whereNull('tanggal_selesai')->exists()) {
                    $siswa->riwayatStatus()->create([
                        'tanggal_mulai' => $siswa->tanggal_daftar?->toDateString() ?? now()->toDateString(),
                        'tanggal_selesai' => null,
                        'catatan' => 'Aktivasi siswa',
                    ]);
                }
            } elseif ($siswa->status_siswa === 'NONAKTIF'
                && $siswa->wasChanged('tanggal_keluar')
                && $siswa->tanggal_keluar !== null) {
                $latest = $siswa->riwayatStatus()->latest('tanggal_mulai')->latest('id')->first();
                if ($latest) {
                    $latest->update(['tanggal_selesai' => $siswa->tanggal_keluar->toDateString()]);
                }
            }
        });
    }

    /**
     * Scope siswa yang aktif terdaftar pada rentang periode tertentu.
     */
    public function scopeAktifDiPeriode(Builder $query, ?CarbonInterface $awalPeriode, ?CarbonInterface $akhirPeriode): Builder
    {
        if ($awalPeriode === null && $akhirPeriode === null) {
            return $query;
        }

        $startDate = $awalPeriode?->toDateString();
        $endDate = $akhirPeriode?->toDateString();

        return $query->where(function (Builder $outer) use ($startDate, $endDate, $akhirPeriode): void {
            $outer->whereHas('riwayatStatus', function (Builder $rq) use ($startDate, $endDate): void {
                if ($endDate !== null) {
                    $rq->where('tanggal_mulai', '<=', $endDate);
                }

                if ($startDate !== null) {
                    $rq->where(function (Builder $sq) use ($startDate): void {
                        $sq->whereNull('tanggal_selesai')
                            ->orWhere('tanggal_selesai', '>=', $startDate);
                    });
                }
            })->orWhere(function (Builder $fallback) use ($startDate, $akhirPeriode): void {
                $fallback->whereDoesntHave('riwayatStatus');

                if ($akhirPeriode !== null) {
                    $fallback->where(function (Builder $q) use ($akhirPeriode): void {
                        $q->whereNull('tanggal_daftar')
                            ->orWhere('tanggal_daftar', '<=', $akhirPeriode->toDateTimeString());
                    });
                }

                if ($startDate !== null) {
                    $fallback->where(function (Builder $q) use ($startDate): void {
                        $q->whereNull('tanggal_keluar')
                            ->orWhere('tanggal_keluar', '>=', $startDate);
                    });
                }
            });
        });
    }

    /**
     * @return HasMany<RiwayatStatusSiswa, $this>
     */
    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatusSiswa::class, 'siswa_id');
    }

    /**
     * Relasi ke Pembayaran.
     *
     * @return HasMany<Pembayaran, $this>
     */
    public function pembayarans(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'siswa_id');
    }

    /**
     * Relasi ke Kelompok belajar.
     *
     * @return BelongsToMany<Kelompok, $this, Pivot>
     */
    public function kelompok(): BelongsToMany
    {
        return $this->belongsToMany(Kelompok::class, 'pemetaan_kelompok', 'siswa_id', 'kelompok_id')
            ->withTimestamps();
    }

    /**
     * Alias relasi ke Kelompok belajar (plural).
     *
     * @return BelongsToMany<Kelompok, $this, Pivot>
     */
    public function kelompoks(): BelongsToMany
    {
        return $this->kelompok();
    }

    /**
     * @return HasMany<DetailPresensi, $this>
     */
    public function detailPresensi(): HasMany
    {
        return $this->hasMany(DetailPresensi::class, 'siswa_id');
    }
}
