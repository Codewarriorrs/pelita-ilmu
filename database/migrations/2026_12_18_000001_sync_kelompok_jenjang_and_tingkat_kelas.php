<?php

use App\Models\Kelompok;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kelompok') || ! Schema::hasColumn('kelompok', 'jenjang')) {
            return;
        }

        Kelompok::with(['mapel'])
            ->get(['id', 'nama_kelompok', 'jenjang', 'tingkat_kelas', 'mapel_id'])
            ->each(function (Kelompok $kelompok): void {
                $resolvedJenjang = $kelompok->resolvedJenjang();
                $resolvedTingkat = $kelompok->resolvedTingkatKelas();

                $updates = [];
                if ($resolvedJenjang !== null && $kelompok->jenjang !== $resolvedJenjang) {
                    $updates['jenjang'] = $resolvedJenjang;
                }

                if ($resolvedTingkat !== null && blank($kelompok->tingkat_kelas)) {
                    $updates['tingkat_kelas'] = $resolvedTingkat;
                }

                if (! empty($updates)) {
                    DB::table('kelompok')->where('id', $kelompok->id)->update($updates);
                }
            });
    }

    public function down(): void
    {
        // Data normalization only; intentionally non-destructive.
    }
};
