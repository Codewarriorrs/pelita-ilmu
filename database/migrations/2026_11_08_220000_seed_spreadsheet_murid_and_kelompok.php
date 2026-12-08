<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('siswa', 'kelas')) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->string('kelas')->nullable();
            });
        }
        if (!Schema::hasColumn('siswa', 'pilihan_mapel')) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->json('pilihan_mapel')->nullable();
            });
        }

        if (Schema::hasTable('ruangan')) {
            Artisan::call('db:seed', [
                '--class' => 'Database\\Seeders\\DatabaseSeeder',
                '--force' => true,
            ]);
        }
    }

    public function down(): void
    {
    }
};
