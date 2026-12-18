<?php

namespace App\Http\Controllers;

use App\Models\JadwalKelompok;
use App\Models\PasswordResetRequest;
use App\Models\Pendaftaran;
use App\Models\Siswa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class NotificationFeedController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        /** @var \App\Models\User|null $user */
        $user = auth()->user();
        if (! $user || (! $user->isAdmin() && ! $user->isTentor())) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();
        $isAdmin = $user->isAdmin();
        $isTentor = $user->isTentor();

        $notifications = [];

        if ($isAdmin) {
            $newRegistrations = Pendaftaran::where('status_tindak_lanjut', 'BARU')
                ->latest('tanggal_masuk')
                ->limit(5)
                ->get();

            foreach ($newRegistrations as $reg) {
                $notifications[] = [
                    'id' => 'reg_' . $reg->id,
                    'type' => 'pendaftaran',
                    'title' => 'Pendaftar Baru Masuk',
                    'message' => $reg->nama_lengkap . ' mendaftar program ' . ($reg->program_belajar ?: $reg->kelas),
                    'time' => $reg->tanggal_masuk ? $reg->tanggal_masuk->diffForHumans() : 'Baru saja',
                    'created_at' => $reg->tanggal_masuk ? $reg->tanggal_masuk->toIso8601String() : $now->toIso8601String(),
                    'url' => url('/behindpelita/pendaftarans'),
                    'color' => '#eab308', // Kuning
                    'icon' => 'user-plus',
                ];
            }

            $pwRequests = PasswordResetRequest::with('user')
                ->where('status', 'PENDING')
                ->latest('id')
                ->limit(5)
                ->get();

            foreach ($pwRequests as $pwReq) {
                $notifications[] = [
                    'id' => 'pw_req_' . $pwReq->id,
                    'type' => 'password_request',
                    'title' => 'Pengajuan Ubah Password',
                    'message' => ($pwReq->user?->name ?? $pwReq->email) . ' mengajukan perubahan password.',
                    'time' => $pwReq->created_at ? $pwReq->created_at->diffForHumans() : 'Baru saja',
                    'created_at' => $pwReq->created_at ? $pwReq->created_at->toIso8601String() : $now->toIso8601String(),
                    'url' => url('/behindpelita/users'),
                    'color' => '#009688',
                    'icon' => 'key',
                ];
            }
        }

        // 2. Sesi Sedang Berlangsung Hari Ini (Tentor hanya melihat sesinya sendiri)
        $activeSessions = JadwalKelompok::with(['kelompok.mapel', 'tentor'])
            ->whereDate('tanggal_sesi', $today)
            ->where('status_sesi', '!=', 'BATAL')
            ->when(! $isAdmin, fn ($q) => $q->where(function ($sub) use ($user): void {
                $sub->where('tentor_id', $user->id)
                    ->orWhereHas('kelompok', fn ($kq) => $kq->where('tentor_id', $user->id));
            }))
            ->get();

        foreach ($activeSessions as $sesi) {
            $jamMulai = $sesi->effective_jam_mulai;
            $jamSelesai = $sesi->effective_jam_selesai;
            $namaKelompok = $sesi->kelompok?->nama_kelompok ?? 'Sesi Bimbingan';
            $ruang = $sesi->ruang_kelas ? " ({$sesi->ruang_kelas})" : '';

            $isOngoing = false;
            if ($jamMulai && $jamSelesai) {
                $start = Carbon::parse($today . ' ' . $jamMulai, 'Asia/Jakarta');
                $end = Carbon::parse($today . ' ' . $jamSelesai, 'Asia/Jakarta');
                $isOngoing = $now->between($start, $end);
            }

            if ($isOngoing && $sesi->status_sesi === 'TERJADWAL') {
                $notifications[] = [
                    'id' => 'sesi_live_' . $sesi->id,
                    'type' => 'sesi_berlangsung',
                    'title' => 'Sesi Sedang Berlangsung',
                    'message' => $namaKelompok . $ruang . ' sedang berjalan (' . substr((string) $jamMulai, 0, 5) . ' - ' . substr((string) $jamSelesai, 0, 5) . ')',
                    'time' => 'Sedang berlangsung',
                    'created_at' => $now->toIso8601String(),
                    'url' => url('/behindpelita/jadwal-kelompoks'),
                    'color' => '#16a34a',
                    'icon' => 'play',
                ];
            } elseif ($sesi->status_sesi === 'TERJADWAL') {
                $notifications[] = [
                    'id' => 'sesi_today_' . $sesi->id,
                    'type' => 'sesi_jadwal',
                    'title' => 'Jadwal Sesi Hari Ini',
                    'message' => $namaKelompok . $ruang . ' pukul ' . substr((string) ($jamMulai ?? '00:00'), 0, 5),
                    'time' => 'Hari ini',
                    'created_at' => $now->toIso8601String(),
                    'url' => url('/behindpelita/jadwal-kelompoks'),
                    'color' => '#0284c7',
                    'icon' => 'calendar',
                ];
            }
        }

        if ($isAdmin) {
            $currentMonth = (int) $now->month;
            $currentYear = (int) $now->year;

            $unpaidStudents = Siswa::where('status_siswa', 'AKTIF')
                ->whereDoesntHave('pembayarans', function ($query) use ($currentMonth, $currentYear): void {
                    $query->where('untuk_bulan', $currentMonth)
                        ->where('untuk_tahun', $currentYear)
                        ->where('status_bayar', 'LUNAS');
                })
                ->orderBy('nama_lengkap')
                ->limit(5)
                ->get(['id', 'nama_lengkap', 'kelas']);

            foreach ($unpaidStudents as $s) {
                $isLate = $now->day > 10;
                $title = $isLate ? 'Tagihan SPP Telat Bayar' : 'Tagihan SPP Jatuh Tempo';
                $color = $isLate ? '#dc2626' : '#f97316'; // Merah / Oranye

                $notifications[] = [
                    'id' => 'due_siswa_' . $s->id . '_' . $currentMonth,
                    'type' => 'pembayaran',
                    'title' => $title,
                    'message' => $s->nama_lengkap . ' (' . ($s->kelas ?: 'Siswa') . ') belum lunas bulan ' . $now->translatedFormat('F'),
                    'time' => $isLate ? 'Lewat Jatuh Tempo' : 'Jatuh Tempo',
                    'created_at' => $now->toIso8601String(),
                    'url' => url('/behindpelita/pembayarans'),
                    'color' => $color,
                    'icon' => 'cash',
                ];
            }
        }

        return response()->json([
            'items' => array_values($notifications),
            'unread_count' => count($notifications),
        ]);
    }
}
