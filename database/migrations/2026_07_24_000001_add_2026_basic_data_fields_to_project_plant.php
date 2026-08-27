<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_plant', function (Blueprint $table) {
            // 备案表、结算凭证：到期日用于自动计算超期天数；
            // 原 record_day/pay_day 继续保存最终值，manual 标识导入/编辑是否优先。
            $table->date('record_due_at')->nullable()->after('record_at');
            $table->boolean('record_day_manual')->default(false)->after('record_day');
            $table->date('pay_due_at')->nullable()->after('pay_at');
            $table->boolean('pay_day_manual')->default(false)->after('pay_day');

            // 应收账款（2026 年及以后）。
            $table->date('receivable_entry_at')->nullable()->after('loan_day');
            $table->date('receivable_due_at')->nullable()->after('receivable_entry_at');
            $table->date('receivable_recovered_at')->nullable()->after('receivable_due_at');
            $table->integer('receivable_cycle_days')->nullable()->after('receivable_recovered_at');
            $table->boolean('receivable_cycle_days_manual')->default(false)->after('receivable_cycle_days');
            $table->integer('receivable_overdue_days')->nullable()->after('receivable_cycle_days_manual');
            $table->boolean('receivable_overdue_days_manual')->default(false)->after('receivable_overdue_days');

            // 合同结算与电费结算（2026 年及以后）。
            $table->unsignedInteger('contract_headcount')->nullable()->after('cooperation_volume');
            $table->string('pricing_mode', 32)->nullable()->after('contract_headcount');
            $table->decimal('piece_rate_per_day', 15, 2)->nullable()->after('pricing_mode');
            $table->decimal('shutdown_compensation_per_hour', 15, 2)->nullable()->after('piece_rate_per_day');
            $table->decimal('monthly_work_days', 8, 2)->nullable()->after('shutdown_compensation_per_hour');
            $table->decimal('estimated_output', 15, 2)->nullable()->after('monthly_work_days');
            $table->decimal('actual_output', 15, 2)->nullable()->after('estimated_output');
            $table->decimal('electricity_collection_threshold', 15, 2)->nullable()->after('actual_output');
            $table->decimal('actual_electricity_fee', 15, 2)->nullable()->after('electricity_collection_threshold');

            // 履约保证金（2026 年及以后）；未收金额由模型实时计算。
            $table->date('guarantee_due_at')->nullable()->after('actual_electricity_fee');
            $table->decimal('guarantee_receivable_amount', 15, 2)->nullable()->after('guarantee_due_at');
            $table->date('guarantee_received_at')->nullable()->after('guarantee_receivable_amount');
            $table->decimal('guarantee_received_amount', 15, 2)->nullable()->after('guarantee_received_at');
            $table->integer('guarantee_overdue_days')->nullable()->after('guarantee_received_amount');
            $table->boolean('guarantee_overdue_days_manual')->default(false)->after('guarantee_overdue_days');

            $table->index(['year_month', 'plant_id', 'project_id'], 'project_plant_month_lookup');
        });
    }

    public function down(): void
    {
        Schema::table('project_plant', function (Blueprint $table) {
            $table->dropIndex('project_plant_month_lookup');
            $table->dropColumn([
                'record_due_at',
                'record_day_manual',
                'pay_due_at',
                'pay_day_manual',
                'receivable_entry_at',
                'receivable_due_at',
                'receivable_recovered_at',
                'receivable_cycle_days',
                'receivable_cycle_days_manual',
                'receivable_overdue_days',
                'receivable_overdue_days_manual',
                'contract_headcount',
                'pricing_mode',
                'piece_rate_per_day',
                'shutdown_compensation_per_hour',
                'monthly_work_days',
                'estimated_output',
                'actual_output',
                'electricity_collection_threshold',
                'actual_electricity_fee',
                'guarantee_due_at',
                'guarantee_receivable_amount',
                'guarantee_received_at',
                'guarantee_received_amount',
                'guarantee_overdue_days',
                'guarantee_overdue_days_manual',
            ]);
        });
    }
};
