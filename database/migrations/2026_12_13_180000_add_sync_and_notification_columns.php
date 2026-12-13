<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parent_messages', function (Blueprint $table) {
            if (!Schema::hasColumn('parent_messages', 'specialist_id')) {
                $table->unsignedBigInteger('specialist_id')->nullable()->after('child_id')->index();
            }
            if (!Schema::hasColumn('parent_messages', 'session_schedule_id')) {
                $table->unsignedBigInteger('session_schedule_id')->nullable()->after('specialist_id')->index();
            }
            if (!Schema::hasColumn('parent_messages', 'sender_role')) {
                $table->string('sender_role', 30)->default('parent')->after('recipient_type')->index();
            }
            if (!Schema::hasColumn('parent_messages', 'acknowledged_at')) {
                $table->timestamp('acknowledged_at')->nullable()->after('replied_at');
            }
            if (!Schema::hasColumn('parent_messages', 'read_at')) {
                $table->timestamp('read_at')->nullable()->after('acknowledged_at');
            }
        });

        Schema::table('specialists', function (Blueprint $table) {
            if (!Schema::hasColumn('specialists', 'monthly_salary')) {
                $table->decimal('monthly_salary', 10, 2)->nullable()->after('session_rate');
            }
            if (!Schema::hasColumn('specialists', 'payout_rate')) {
                $table->decimal('payout_rate', 10, 2)->nullable()->after('monthly_salary');
            }
        });

        // Clean backfill for existing data
        DB::table('parent_messages')
            ->where('parent_name', 'like', 'الأخصائي:%')
            ->update(['sender_role' => 'specialist']);

        DB::table('parent_messages')
            ->where('subject', 'like', '%استبدال أخصائي%')
            ->update(['sender_role' => 'system']);

        DB::table('parent_messages')
            ->whereNotNull('doctor_reply')
            ->where('status', 'new')
            ->update(['status' => 'resolved']);

        // Normalize old double-counted cancelled+absent apology rows
        DB::table('session_schedules')
            ->where('status', 'cancelled')
            ->where('attendance_status', 'absent')
            ->where('notes', 'like', '%اعتذار%')
            ->update(['attendance_status' => 'pending']);
    }

    public function down(): void
    {
        Schema::table('parent_messages', function (Blueprint $table) {
            $cols = array_filter(
                ['specialist_id', 'session_schedule_id', 'sender_role', 'acknowledged_at', 'read_at'],
                fn ($c) => Schema::hasColumn('parent_messages', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('specialists', function (Blueprint $table) {
            $cols = array_filter(
                ['monthly_salary', 'payout_rate'],
                fn ($c) => Schema::hasColumn('specialists', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
