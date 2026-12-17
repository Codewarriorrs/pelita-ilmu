<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ruangan')) {
            return;
        }

        $rooms = [
            'A1.1' => 8,
            'A1.2' => 8,
            'A1.3' => 15,
            'A1.4' => 15,
            'A2.1' => 26,
            'A2.2' => 15,
            'A2.3' => 18,
            'A2.4' => 18,
            'A2.5' => 15,
            'A2.6' => 15,
            'A2.7' => 10,
            'B2' => 10,
            'B3' => 13,
            'B4' => 14,
            'B5' => 11,
            'B6' => 14,
            'C3' => 10,
            'C5' => 18,
        ];

        $now = now();

        foreach ($rooms as $nama => $kapasitas) {
            DB::table('ruangan')->updateOrInsert(
                ['nama_ruangan' => $nama],
                [
                    'kapasitas' => $kapasitas,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }

    public function down(): void
    {
    }
};
