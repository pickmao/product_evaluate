<?php

namespace App\Services;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class SpreadsheetValueParser
{
    public function dateTime($value, ?string $yearMonth = null): ?string
    {
        $normalized = $this->cell($value);
        if ($normalized === '') {
            return null;
        }

        try {
            if (preg_match('/^(\d{1,2})[月\-\/](\d{1,2})日?$/u', $normalized, $matches)) {
                $year = $yearMonth ? substr($yearMonth, 0, 4) : date('Y');
                $normalized = sprintf('%s-%02d-%02d', $year, (int) $matches[1], (int) $matches[2]);
            }

            return Carbon::parse($normalized)->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }

    public function yearMonth($value): ?string
    {
        $normalized = $this->cell($value);
        if ($normalized === '') {
            return null;
        }

        if (preg_match('/^(\d{4})[-\/\.年](\d{1,2})(?:月)?$/u', $normalized, $matches)
            || preg_match('/^(\d{4})[-\/\.](\d{1,2})[-\/\.](\d{1,2})$/u', $normalized, $matches)) {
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

    public function integer($value): int
    {
        $normalized = $this->cell($value);

        return $normalized !== '' && is_numeric($normalized) ? (int) $normalized : 0;
    }

    public function nullableInteger($value): ?int
    {
        $normalized = $this->cell($value);

        return $normalized !== '' && is_numeric($normalized)
            ? max(0, (int) $normalized)
            : null;
    }

    public function decimal($value): float
    {
        return $this->nullableNumber($value) ?? 0.0;
    }

    public function nullableDecimal($value): ?float
    {
        $number = $this->nullableNumber($value);

        return $number === null ? null : max(0, $number);
    }

    public function pricingMode($value): ?string
    {
        $normalized = $this->cell($value);
        if ($normalized === '') {
            return null;
        }

        $compact = str_replace([' ', '　', '＋'], ['', '', '+'], mb_strtolower($normalized));

        return match ($compact) {
            'piece_rate', '保底计件', '计件' => 'piece_rate',
            'piece_and_shutdown', '计件+停工补偿', '保底计件+停工补偿' => 'piece_and_shutdown',
            default => $normalized,
        };
    }

    public function date($value): ?string
    {
        $dateTime = $this->dateTime($value);

        return $dateTime ? Carbon::parse($dateTime)->format('Y-m-d') : null;
    }

    public function boolean($value): bool
    {
        return in_array(
            mb_strtolower($this->cell($value)),
            ['1', 'true', 'yes', 'y', '是', '对', 'yes!'],
            true
        );
    }

    public function cell($value): string
    {
        $text = trim((string) $value);

        return preg_replace('/^\xEF\xBB\xBF/u', '', $text) ?? $text;
    }

    public function rowIsEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if ($this->cell($value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function nullableNumber($value): ?float
    {
        $normalized = preg_replace('/[,\s%￥]/u', '', $this->cell($value)) ?? '';

        return $normalized !== '' && is_numeric($normalized) ? (float) $normalized : null;
    }
}
