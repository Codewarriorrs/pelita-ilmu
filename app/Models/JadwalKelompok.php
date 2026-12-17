<?php

namespace App\Models;

use App\Models\DetailPresensi;
use App\Models\Kelompok;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property ?Carbon $tanggal_sesi
 * @property-read ?string $effective_jam_mulai
 * @property-read ?string $effective_jam_selesai
 * @property-read ?Kelompok $kelompok
 * @property-read Collection<int, DetailPresensi> $detailPresensi
 */
class JadwalKelompok extends Model
{
    use HasFactory;

    protected $table = 'jadwal_kelompok';

    protected $fillable = [
        'kelompok_id',
        'tentor_id',
        'created_by',
        'updated_by',
        'tanggal_sesi',
        'jam_mulai',
        'jam_selesai',
        'ruang_kelas',
        'status_sesi',
        'materi_pembahasan',
        'catatan_tentor',
        'catatan',
    ];

    protected $casts = [
        'tanggal_sesi' => 'date',
    ];

    protected static function booted(): void
    {
        static::creating(function (JadwalKelompok $jadwal) {
            if (auth()->check()) {
                $jadwal->created_by ??= auth()->id();
                $jadwal->updated_by ??= auth()->id();
            }
        });

        static::updating(function (JadwalKelompok $jadwal) {
            if (auth()->check()) {
                $jadwal->updated_by = auth()->id();
            }
        });

        static::created(function (JadwalKelompok $jadwal) {
            $kelompokNama = $jadwal->kelompok?->nama_kelompok ?? "Kelompok #{$jadwal->kelompok_id}";
            $tgl = $jadwal->tanggal_sesi?->format('d/m/Y') ?? '-';
            ActivityLog::record('Buat Sesi Jadwal', "Membuat sesi {$kelompokNama} tanggal {$tgl}", $jadwal);
        });

        static::updated(function (JadwalKelompok $jadwal) {
            $kelompokNama = $jadwal->kelompok?->nama_kelompok ?? "Kelompok #{$jadwal->kelompok_id}";
            $tgl = $jadwal->tanggal_sesi?->format('d/m/Y') ?? '-';
            ActivityLog::record('Ubah Sesi Jadwal', "Memperbarui sesi {$kelompokNama} tanggal {$tgl}", $jadwal);
        });

        static::deleted(function (JadwalKelompok $jadwal) {
            $kelompokNama = $jadwal->kelompok?->nama_kelompok ?? "Kelompok #{$jadwal->kelompok_id}";
            $tgl = $jadwal->tanggal_sesi?->format('d/m/Y') ?? '-';
            ActivityLog::record('Hapus Sesi Jadwal', "Menghapus sesi {$kelompokNama} tanggal {$tgl}");
        });
    }

    /**
     * Cek apakah presensi diizinkan: Admin bebas kapan saja, Tentor dalam rentang jam mulai s.d. +30 menit setelah jam selesai (WIB).
     */
    public function canDoPresensi(?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if ($user?->isAdmin()) {
            return true;
        }

        if (! $this->tanggal_sesi) {
            return false;
        }

        $sesiDate = $this->tanggal_sesi->toDateString();
        $jamMulai = $this->effective_jam_mulai ?? '00:00:00';
        $jamSelesai = $this->effective_jam_selesai ?? '23:59:59';

        $sesiStartTime = Carbon::parse("{$sesiDate} {$jamMulai}", 'Asia/Jakarta');
        $sesiEndTime = Carbon::parse("{$sesiDate} {$jamSelesai}", 'Asia/Jakarta')->addMinutes(30);
        $now = Carbon::now('Asia/Jakarta');

        return $now->gte($sesiStartTime) && $now->lte($sesiEndTime);
    }

    public function getPresensiStatusText(?User $user = null): string
    {
        $user = $user ?? auth()->user();
        if ($user?->isAdmin()) {
            return 'Isi / Edit Presensi (Akses Penuh Admin)';
        }

        if (! $this->tanggal_sesi) {
            return 'Tanggal sesi belum ditentukan';
        }

        $sesiDate = $this->tanggal_sesi->toDateString();
        $jamMulai = $this->effective_jam_mulai ?? '00:00:00';
        $jamSelesai = $this->effective_jam_selesai ?? '23:59:59';

        $sesiStart = Carbon::parse("{$sesiDate} {$jamMulai}", 'Asia/Jakarta');
        $sesiEndWithGrace = Carbon::parse("{$sesiDate} {$jamSelesai}", 'Asia/Jakarta')->addMinutes(30);
        $now = Carbon::now('Asia/Jakarta');

        if ($now->lt($sesiStart)) {
            $jam = substr($jamMulai, 0, 5);
            $tgl = $this->tanggal_sesi->format('d M Y');
            return "Presensi terkunci. Sesi baru dibuka pada {$tgl} pk {$jam} WIB.";
        }

        if ($now->gt($sesiEndWithGrace)) {
            $jamTutup = $sesiEndWithGrace->format('H:i');
            return "Presensi ditutup. Batas toleransi (+30 menit) berakhir pada pk {$jamTutup} WIB.";
        }

        return 'Isi / Edit Presensi (Aktif s.d. +30 menit setelah selesai)';
    }

    public function getEffectiveJamMulaiAttribute(): ?string
    {
        return $this->jam_mulai ?? $this->kelompok?->jam_mulai;
    }

    public function getEffectiveJamSelesaiAttribute(): ?string
    {
        return $this->jam_selesai ?? $this->kelompok?->jam_selesai;
    }

    /**
     * @return BelongsTo<Kelompok, $this>
     */
    public function kelompok(): BelongsTo
    {
        return $this->belongsTo(Kelompok::class, 'kelompok_id');
    }

    public function tentor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tentor_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return HasMany<DetailPresensi, $this>
     */
    public function detailPresensi(): HasMany
    {
        return $this->hasMany(DetailPresensi::class, 'jadwal_id');
    }
}
