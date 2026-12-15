<?php

namespace App\Http\Controllers;

use App\Models\JadwalKelompok;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class TodayScheduleController extends Controller
{
    public function __invoke(): View
    {
        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();

        $sessions = JadwalKelompok::query()
            ->with(['kelompok.mapel', 'kelompok.tentor', 'tentor'])
            ->whereDate('tanggal_sesi', $today)
            ->orderByRaw('COALESCE(jam_mulai, \'00:00:00\') asc')
            ->get()
            ->sortBy(fn (JadwalKelompok $s) => $s->effective_jam_mulai ?? '99:99:99')
            ->values();

        return view('jadwal-hari-ini', [
            'today' => $now,
            'sessions' => $sessions,
        ]);
    }
}
