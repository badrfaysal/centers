<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Expand invoices.payment_status enum to include 'refunded'
        DB::statement("ALTER TABLE `invoices` MODIFY `payment_status` ENUM('paid','partial','unpaid','refunded') NOT NULL DEFAULT 'unpaid'");

        Schema::table('invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('invoices', 'refunded_amount')) {
                $table->decimal('refunded_amount', 10, 2)->default(0)->after('remaining_amount');
            }
            if (!Schema::hasColumn('invoices', 'refund_reason')) {
                $table->string('refund_reason', 500)->nullable()->after('refunded_amount');
            }
            if (!Schema::hasColumn('invoices', 'refunded_at')) {
                $table->timestamp('refunded_at')->nullable()->after('refund_reason');
            }
            if (!Schema::hasColumn('invoices', 'refunded_by')) {
                $table->string('refunded_by', 100)->nullable()->after('refunded_at');
            }
        });

        Schema::table('session_schedules', function (Blueprint $table) {
            if (!Schema::hasColumn('session_schedules', 'invoice_consumed')) {
                $table->boolean('invoice_consumed')->default(false)->after('invoice_id');
            }
        });

        // Mark already-attended schedules with an invoice as consumed so past data stays consistent
        DB::table('session_schedules')
            ->whereNotNull('invoice_id')
            ->where('attendance_status', 'attended')
            ->update(['invoice_consumed' => true]);
    }

    public function down(): void
    {
        Schema::table('session_schedules', function (Blueprint $table) {
            if (Schema::hasColumn('session_schedules', 'invoice_consumed')) {
                $table->dropColumn('invoice_consumed');
            }
        });

        Schema::table('invoices', function (Blueprint $table) {
            $cols = array_filter(
                ['refunded_amount', 'refund_reason', 'refunded_at', 'refunded_by'],
                fn ($c) => Schema::hasColumn('invoices', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        DB::statement("ALTER TABLE `invoices` MODIFY `payment_status` ENUM('paid','partial','unpaid') NOT NULL DEFAULT 'unpaid'");
    }
};
