<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('activity_logs') || Schema::hasColumn('activity_logs', 'event')) {
            return;
        }

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->string('event', 20)->nullable()->after('action');
            $table->string('subject_label', 255)->nullable()->after('subject_id');
            $table->json('changes')->nullable()->after('description');
            $table->index(['subject_type', 'subject_id'], 'activity_logs_subject_index');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('activity_logs') || ! Schema::hasColumn('activity_logs', 'event')) {
            return;
        }

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex('activity_logs_subject_index');
            $table->dropColumn(['event', 'subject_label', 'changes']);
        });
    }
};
