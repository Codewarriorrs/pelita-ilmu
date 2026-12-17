<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kelompok') && Schema::hasColumn('kelompok', 'tentor_id')) {
            Schema::table('kelompok', function (Blueprint $table) {
                $table->unsignedBigInteger('tentor_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
    }
};
