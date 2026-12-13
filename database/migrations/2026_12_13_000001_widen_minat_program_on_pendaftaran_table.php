<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pendaftaran') && Schema::hasColumn('pendaftaran', 'minat_program')) {
            Schema::table('pendaftaran', function (Blueprint $table) {
                $table->text('minat_program')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pendaftaran') && Schema::hasColumn('pendaftaran', 'minat_program')) {
            Schema::table('pendaftaran', function (Blueprint $table) {
                $table->string('minat_program')->nullable()->change();
            });
        }
    }
};
