<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

return new class extends Migration
{
    public function up(): void
    {
        $rows = DB::table('project_plant')->select('project_plant_id', 'year_month')->get();

        foreach ($rows as $row) {
            $normalized = $this->normalizeYearMonth($row->year_month);
            if ($normalized && $normalized !== $row->year_month) {
                DB::table('project_plant')
                    ->where('project_plant_id', $row->project_plant_id)
                    ->update(['year_month' => $normalized]);
            }
        }

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE `project_plant` MODIFY `year_month` CHAR(7) NOT NULL');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE `project_plant` MODIFY `year_month` VARCHAR(255) NOT NULL');
        }
    }

    private function normalizeYearMonth($value): ?string
    {
        $normalized = trim((string) $value);
        if ($normalized === '') {
            return null;
        }

        if (preg_match('/^(\d{4})[-\/\.年](\d{1,2})(?:月)?$/u', $normalized, $matches)) {
            return sprintf('%04d-%02d', (int) $matches[1], (int) $matches[2]);
        }

        if (preg_match('/^(\d{4})[-\/\.](\d{1,2})[-\/\.](\d{1,2})$/u', $normalized, $matches)) {
            return sprintf('%04d-%02d', (int) $matches[1], (int) $matches[2]);
        }

        if (preg_match('/^[A-Za-z]{3}-\d{2}$/', $normalized)) {
            try {
                return Carbon::createFromFormat('M-y', $normalized)->format('Y-m');
            } catch (\Throwable) {
                return null;
            }
        }

        if (is_numeric($normalized)) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $normalized)->format('Y-m');
            } catch (\Throwable) {
                return null;
            }
        }

        try {
            return Carbon::parse($normalized)->format('Y-m');
        } catch (\Throwable) {
            return null;
        }
    }
};
