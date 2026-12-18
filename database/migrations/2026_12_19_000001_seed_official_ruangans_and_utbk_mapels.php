<?php

use App\Models\MataPelajaran;
use App\Models\Ruangan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        if (Schema::hasTable('ruangan')) {
            $rooms = [
                'A1.1' => 8, 'A1.2' => 8, 'A1.3' => 15, 'A1.4' => 15,
                'A2.1' => 26, 'A2.2' => 15, 'A2.3' => 18, 'A2.4' => 18,
                'A2.5' => 15, 'A2.6' => 15, 'A2.7' => 10,
                'B2' => 10, 'B3' => 13, 'B4' => 14, 'B5' => 11, 'B6' => 14,
                'C3' => 10, 'C5' => 18,
            ];

            foreach ($rooms as $nama => $kapasitas) {
                Ruangan::updateOrCreate(
                    ['nama_ruangan' => $nama],
                    ['kapasitas' => $kapasitas]
                );
            }
        }

        if (Schema::hasTable('mata_pelajaran')) {
            $utbkMapels = [
                'Penalaran Umum',
                'Pengetahuan dan Pemahaman Umum',
                'Kemampuan Memahami Bacaan dan Menulis',
                'Pengetahuan Kuantitatif',
                'Literasi Bahasa Indonesia',
                'Literasi Bahasa Inggris',
                'Penalaran Matematika',
            ];

            foreach ($utbkMapels as $nama) {
                MataPelajaran::firstOrCreate(
                    ['nama_mapel' => $nama, 'jenjang' => 'SMA'],
                    ['tingkat_kelas' => 'Kelas 12 SMA / UTBK']
                );
            }
        }
    }

    public function down(): void
    {
    }
};
