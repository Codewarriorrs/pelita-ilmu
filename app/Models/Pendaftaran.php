<?php

namespace App\Models;

use App\Models\Concerns\Auditable;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property ?Carbon $tanggal_masuk
 * @property ?int $nominal_pendaftaran
 * @property ?string $metode_bayar_pendaftaran
 * @property ?Carbon $tanggal_bayar_pendaftaran
 * @property ?array<int, string> $pilihan_mapel
 * @property-read array<int, string> $mapel_list
 * @property-read string $formatted_wa
 * @property-read string $wa_url
 * @property-read string $program_clean
 */
class Pendaftaran extends Model
{
    use Auditable;

    protected string $auditName = 'Pendaftaran';

    use HasFactory;

    protected $table = 'pendaftaran';

    /** @var list<string> */
    public const LOCKED_AFTER_ACCEPTED_FIELDS = [
        'paket_pendaftaran',
        'ukuran_kaos',
        'minat_program',
    ];

    protected $fillable = [
        'nama_lengkap',
        'nama_panggilan',
        'asal_sekolah',
        'kelas',
        'kategori_kelas',
        'program_belajar',
        'pilihan_mapel',
        'tanggal_lahir',
        'nama_ortu',
        'no_telp_ortu',
        'no_telp_siswa',
        'alamat_rumah',
        'minat_program',
        'paket_pendaftaran',
        'ukuran_kaos',
        'nominal_pendaftaran',
        'metode_bayar_pendaftaran',
        'tanggal_bayar_pendaftaran',
        'nomor_wa',
        'status_tindak_lanjut',
        'tanggal_masuk',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'tanggal_masuk' => 'datetime',
        'nominal_pendaftaran' => 'integer',
        'tanggal_bayar_pendaftaran' => 'datetime',
        'pilihan_mapel' => 'array',
    ];

    /**
     * Model lifecycle hooks.
     */
    protected static function booted(): void
    {
        static::updating(function (Pendaftaran $pendaftaran): void {
            $originalStatus = strtoupper(trim((string) $pendaftaran->getOriginal('status_tindak_lanjut')));
            if ($originalStatus !== 'DITERIMA') {
                return;
            }

            foreach (self::LOCKED_AFTER_ACCEPTED_FIELDS as $lockedField) {
                if ($pendaftaran->isDirty($lockedField)) {
                    $pendaftaran->setAttribute($lockedField, $pendaftaran->getOriginal($lockedField));
                }
            }
        });

        static::updated(function (Pendaftaran $pendaftaran) {
            if ($pendaftaran->wasChanged('status_tindak_lanjut')) {
                $oldStatus = $pendaftaran->getOriginal('status_tindak_lanjut');
                $newStatus = $pendaftaran->status_tindak_lanjut;

                // Jika status sebelumnya DITERIMA tetapi diubah kembali menjadi BARU / DIHUBUNGI
                if ($oldStatus === 'DITERIMA' && $newStatus !== 'DITERIMA') {
                    $normName = mb_strtolower(trim((string) $pendaftaran->nama_lengkap));
                    $phone = trim((string) ($pendaftaran->no_telp_ortu ?: $pendaftaran->nomor_wa ?: $pendaftaran->no_telp_siswa));

                    $siswa = Siswa::query()
                        ->whereRaw('LOWER(TRIM(nama_lengkap)) = ?', [$normName])
                        ->when($phone !== '', function ($q) use ($phone) {
                            $q->where(function ($sub) use ($phone) {
                                $sub->where('no_telp_ortu', $phone)
                                    ->orWhere('no_telp_siswa', $phone);
                            });
                        })
                        ->first();

                    if ($siswa) {
                        if ($siswa->pembayarans()->exists() || $siswa->detailPresensi()->exists()) {
                            $siswa->update([
                                'status_siswa' => 'NONAKTIF',
                                'tanggal_keluar' => now()->toDateString(),
                            ]);
                        } else {
                            $siswa->kelompok()->detach();
                            $siswa->delete();
                        }
                    }
                }
            }
        });
    }

    /**
     * Parse daftar mata pelajaran (dari array pilihan_mapel atau regex minat_program).
     *
     * @return array<int, string>
     */
    public function getMapelListAttribute(): array
    {
        if (!empty($this->pilihan_mapel) && is_array($this->pilihan_mapel)) {
            return array_values(array_filter(array_map('trim', $this->pilihan_mapel)));
        }

        if (!empty($this->minat_program) && preg_match('/\(Mapel:\s*(.*?)\)/i', $this->minat_program, $matches)) {
            $raw = explode(',', $matches[1]);
            return array_values(array_filter(array_map('trim', $raw)));
        }

        return [];
    }

    /**
     * Format nomor WhatsApp menjadi standar 628xxx (menghapus karakter non-angka).
     */
    public function getFormattedWaAttribute(): string
    {
        $raw = $this->no_telp_ortu ?: $this->nomor_wa ?: $this->no_telp_siswa ?: '';
        $digits = preg_replace('/[^\d]/', '', (string) $raw);

        if (empty($digits)) {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    /**
     * Link langsung ke WhatsApp wa.me.
     */
    public function getWaUrlAttribute(): string
    {
        $phone = $this->formatted_wa;
        if (empty($phone)) {
            return '#';
        }

        $hour = (int) now()->format('H');
        $sapaan = match (true) {
            $hour >= 4 && $hour < 11 => 'Pagi',
            $hour >= 11 && $hour < 15 => 'Siang',
            $hour >= 15 && $hour < 18 => 'Sore',
            default => 'Malam',
        };

        $namaOrtu = $this->nama_ortu ?: 'Bapak/Ibu';
        $namaSiswa = $this->nama_lengkap;
        $panggilan = $this->nama_panggilan ?: explode(' ', trim((string) $namaSiswa))[0];
        $program = $this->program_belajar ?: $this->minat_program ?: 'Bimbel';
        $tanggalDaftar = $this->tanggal_masuk ? $this->tanggal_masuk->translatedFormat('d F Y') : now()->translatedFormat('d F Y');

        $mapels = is_array($this->pilihan_mapel) ? $this->pilihan_mapel : [];
        $mapelList = !empty($mapels) ? implode(', ', $mapels) : ($this->program_belajar ?: '-');

        $kaosOrBiasa = !empty($this->ukuran_kaos)
            ? "Dengan Kaos (Ukuran {$this->ukuran_kaos})"
            : ($this->paket_pendaftaran ?: 'Pendaftaran Biasa (Tanpa Kaos)');

        $rincian = "• Program: {$program}\n• Mata Pelajaran: {$mapelList}\n• Paket: {$kaosOrBiasa}";

        $pesanTeks = "Selamat {$sapaan} Bapak/Ibu {$namaOrtu}, terima kasih telah mendaftarkan ananda {$namaSiswa} di Bimbel Pelita Ilmu untuk program {$program}. Kami ingin mengonfirmasi pendaftaran dan jadwal belajar ananda {$panggilan} yang baru saja mendaftar pada {$tanggalDaftar}. Apakah benar ananda {$namaSiswa} mendaftar pada Bimbingan Belajar kami dengan rincian sebagai berikut :\n\n{$rincian}\n\nkami akan verifikasi dan memroses pendaftaran ke proses selanjutnya.\nTerima Kasih!";

        return "https://wa.me/{$phone}?text=" . rawurlencode($pesanTeks);
    }

    /**
     * Teks program bersih tanpa embel-embel (Mapel: ...).
     */
    public function getProgramCleanAttribute(): string
    {
        if (!empty($this->minat_program)) {
            return trim(preg_replace('/\(Mapel:.*?\)/i', '', $this->minat_program));
        }

        $parts = [];
        if ($this->kelas) $parts[] = "[{$this->kelas}]";
        if ($this->kategori_kelas) $parts[] = $this->kategori_kelas;
        if ($this->program_belajar) $parts[] = "- {$this->program_belajar}";

        return implode(' ', $parts) ?: 'Bimbel';
    }
}
