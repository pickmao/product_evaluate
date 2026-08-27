<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $canonicalId = DB::table('projects')->where('name', '四会市金日美')->value('id');
            $aliasId = DB::table('projects')->where('name', '金日美')->value('id');

            if (! $canonicalId || ! $aliasId || $canonicalId === $aliasId) {
                return;
            }

            $hasFactConflict = DB::table('project_plant as alias_rows')
                ->join('project_plant as canonical_rows', function ($join) use ($canonicalId) {
                    $join->on('canonical_rows.plant_id', '=', 'alias_rows.plant_id')
                        ->on('canonical_rows.year_month', '=', 'alias_rows.year_month')
                        ->where('canonical_rows.project_id', $canonicalId);
                })
                ->where('alias_rows.project_id', $aliasId)
                ->exists();

            if ($hasFactConflict) {
                throw new \RuntimeException('金日美与四会市金日美存在相同分厂、月份的重复基础数据，无法自动合并。');
            }

            $hasCodeConflict = DB::table('plant_project_codes as alias_codes')
                ->join('plant_project_codes as canonical_codes', function ($join) use ($canonicalId) {
                    $join->on('canonical_codes.plant_id', '=', 'alias_codes.plant_id')
                        ->where('canonical_codes.project_id', $canonicalId);
                })
                ->where('alias_codes.project_id', $aliasId)
                ->exists();

            if ($hasCodeConflict) {
                throw new \RuntimeException('金日美与四会市金日美存在同分厂的重复客户编号，无法自动合并。');
            }

            DB::table('project_plant')->where('project_id', $aliasId)->update([
                'project_id' => $canonicalId,
                'updated_at' => now(),
            ]);

            DB::table('plant_project_codes')->where('project_id', $aliasId)->update([
                'project_id' => $canonicalId,
                'short_name' => '金日美',
                'updated_at' => now(),
            ]);

            DB::table('projects')->where('id', $aliasId)->delete();
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $now = now();
            DB::table('projects')->insertOrIgnore([
                'name' => '金日美',
                'desc' => '',
                'budget' => 0,
                'actual_cost' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $canonicalId = DB::table('projects')->where('name', '四会市金日美')->value('id');
            $aliasId = DB::table('projects')->where('name', '金日美')->value('id');

            if (! $canonicalId || ! $aliasId) {
                return;
            }

            DB::table('project_plant')
                ->where('project_id', $canonicalId)
                ->whereBetween('year_month', ['2025-07', '2025-12'])
                ->update(['project_id' => $aliasId, 'updated_at' => $now]);

            DB::table('plant_project_codes')
                ->where('customer_code', '02006')
                ->update(['project_id' => $aliasId, 'updated_at' => $now]);
        });
    }
};
