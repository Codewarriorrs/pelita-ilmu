<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pendaftaran')) {
            return;
        }

        Schema::table('pendaftaran', function (Blueprint $table): void {
            if (! Schema::hasColumn('pendaftaran', 'nominal_pendaftaran')) {
                $table->unsignedBigInteger('nominal_pendaftaran')->nullable()->after('ukuran_kaos');
            }

            if (! Schema::hasColumn('pendaftaran', 'metode_bayar_pendaftaran')) {
                $table->string('metode_bayar_pendaftaran', 20)->nullable()->after('nominal_pendaftaran');
            }

            if (! Schema::hasColumn('pendaftaran', 'tanggal_bayar_pendaftaran')) {
                $table->timestamp('tanggal_bayar_pendaftaran')->nullable()->after('metode_bayar_pendaftaran');
            }
        });

        Schema::table('pendaftaran', function (Blueprint $table): void {
            $table->index(['status_tindak_lanjut', 'tanggal_bayar_pendaftaran'], 'pendaftaran_status_tgl_bayar_idx');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('pendaftaran')) {
            return;
        }

        Schema::table('pendaftaran', function (Blueprint $table): void {
            $table->dropIndex('pendaftaran_status_tgl_bayar_idx');

            foreach (['tanggal_bayar_pendaftaran', 'metode_bayar_pendaftaran', 'nominal_pendaftaran'] as $column) {
                if (Schema::hasColumn('pendaftaran', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
