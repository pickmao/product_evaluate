<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plants', function (Blueprint $table) {
            $table->unique('name', 'plants_name_unique');
        });
        Schema::table('projects', function (Blueprint $table) {
            $table->unique('name', 'projects_name_unique');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE `project_plant` MODIFY `pay_at` DATETIME NULL');
            DB::statement('ALTER TABLE `project_plant` MODIFY `loan_at` DATETIME NULL');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE `project_plant` MODIFY `pay_at` DATETIME NOT NULL');
            DB::statement('ALTER TABLE `project_plant` MODIFY `loan_at` DATETIME NOT NULL');
        }
        Schema::table('projects', function (Blueprint $table) {
            $table->dropUnique('projects_name_unique');
        });
        Schema::table('plants', function (Blueprint $table) {
            $table->dropUnique('plants_name_unique');
        });
    }
};
