<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('project_plant', function (Blueprint $table) {
            $table->id('project_plant_id');
            // 年月、工厂id、项目id
            $table->string('year_month');
            $table->foreignId('plant_id')->constrained('plants')->onDelete('cascade');
            $table->foreignId('project_id')->constrained('projects')->onDelete('cascade');
            // 组合主键
            $table->unique(['plant_id', 'project_id', 'year_month']); // 防止重复关联
            $table->index('plant_id');
            $table->index('project_id');
            $table->index('year_month');
            // 业务数据
            $table->dateTime('record_at')->comment('备案表-提交日期');
            $table->integer('record_day')->comment('备案表-天数');
            $table->boolean('is_recorded')->comment('备案表-正确性');
            $table->dateTime('pay_at')->nullable()->comment('结算凭证-提交日期');
            $table->integer('pay_day')->comment('结算凭证-天数');
            $table->boolean('is_pay')->comment('结算凭证-正确性');
            $table->dateTime('loan_at')->nullable()->comment('贷款回收日期');
            $table->integer('loan_day')->comment('贷款回收天数');
            $table->decimal('origin_money')->comment('应收保证金');
            $table->decimal('actual_money')->comment('应收保证金');
            $table->integer('cooperation_volume')->comment('合作规模');

            // created_at、updated_at
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_plant');
    }
};
