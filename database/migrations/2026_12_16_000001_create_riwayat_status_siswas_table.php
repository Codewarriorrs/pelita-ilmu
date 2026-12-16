<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('riwayat_status_siswas')) {
            Schema::create('riwayat_status_siswas', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
                $table->date('tanggal_mulai');
                $table->date('tanggal_selesai')->nullable();
                $table->string('catatan')->nullable();
                $table->timestamps();

                $table->index(['siswa_id', 'tanggal_mulai', 'tanggal_selesai'], 'riwayat_status_siswa_periode_idx');
            });
        }

        if (Schema::hasTable('siswa') && DB::table('riwayat_status_siswas')->count() === 0) {
            DB::statement("
                INSERT INTO riwayat_status_siswas (siswa_id, tanggal_mulai, tanggal_selesai, catatan, created_at, updated_at)
                SELECT
                    id,
                    COALESCE(tanggal_daftar::date, created_at::date, CURRENT_DATE),
                    CASE
                        WHEN status_siswa = 'NONAKTIF' THEN COALESCE(tanggal_keluar::date, updated_at::date, CURRENT_DATE)
                        ELSE NULL
                    END,
                    'Backfill periode awal',
                    NOW(),
                    NOW()
                FROM siswa
                WHERE COALESCE(status_siswa, 'AKTIF') != 'CALON'
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_status_siswas');
    }
};
