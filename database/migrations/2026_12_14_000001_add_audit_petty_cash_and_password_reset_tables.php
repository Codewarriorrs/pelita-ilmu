<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('jadwal_kelompok')) {
            Schema::table('jadwal_kelompok', function (Blueprint $table) {
                if (! Schema::hasColumn('jadwal_kelompok', 'tentor_id')) {
                    $table->foreignId('tentor_id')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('jadwal_kelompok', 'created_by')) {
                    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('jadwal_kelompok', 'updated_by')) {
                    $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('detail_presensi')) {
            Schema::table('detail_presensi', function (Blueprint $table) {
                if (! Schema::hasColumn('detail_presensi', 'dicatat_oleh')) {
                    $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
                }
            });
        }

        if (! Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('user_name');
                $table->string('user_role', 30)->nullable();
                $table->string('action', 60);
                $table->string('subject_type', 100)->nullable();
                $table->unsignedBigInteger('subject_id')->nullable();
                $table->text('description');
                $table->timestamps();
                $table->index(['created_at']);
            });
        }

        if (! Schema::hasTable('petty_cashes')) {
            Schema::create('petty_cashes', function (Blueprint $table) {
                $table->id();
                $table->decimal('saldo', 14, 2)->default(0);
                $table->text('catatan')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('password_reset_requests')) {
            Schema::create('password_reset_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('email');
                $table->string('status', 20)->default('PENDING');
                $table->string('token', 100)->nullable()->unique();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
                $table->index(['email', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_requests');
        Schema::dropIfExists('petty_cashes');
        Schema::dropIfExists('activity_logs');
    }
};
