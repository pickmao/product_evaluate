<?php

namespace App\Support;

final class BasicDataSchema
{
    public const NEW_PERIOD_START_YEAR = 2026;

    public const NEW_FIELD_RULES = [
        'record_due_at' => ['nullable', 'date'],
        'pay_due_at' => ['nullable', 'date'],
        'receivable_entry_at' => ['nullable', 'date'],
        'receivable_due_at' => ['nullable', 'date'],
        'receivable_recovered_at' => ['nullable', 'date'],
        'receivable_cycle_days' => ['nullable', 'integer', 'min:0'],
        'receivable_overdue_days' => ['nullable', 'integer', 'min:0'],
        'contract_headcount' => ['nullable', 'integer', 'min:0'],
        'pricing_mode' => ['nullable', 'string', 'max:32'],
        'piece_rate_per_day' => ['nullable', 'numeric', 'min:0'],
        'shutdown_compensation_per_hour' => ['nullable', 'numeric', 'min:0'],
        'monthly_work_days' => ['nullable', 'numeric', 'min:0'],
        'estimated_output' => ['nullable', 'numeric', 'min:0'],
        'actual_output' => ['nullable', 'numeric', 'min:0'],
        'electricity_collection_threshold' => ['nullable', 'numeric', 'min:0'],
        'actual_electricity_fee' => ['nullable', 'numeric', 'min:0'],
        'guarantee_due_at' => ['nullable', 'date'],
        'guarantee_receivable_amount' => ['nullable', 'numeric', 'min:0'],
        'guarantee_received_at' => ['nullable', 'date'],
        'guarantee_received_amount' => ['nullable', 'numeric', 'min:0'],
        'guarantee_overdue_days' => ['nullable', 'integer', 'min:0'],
    ];

    public const INHERITED_FIELDS = [
        'contract_headcount',
        'pricing_mode',
        'piece_rate_per_day',
        'shutdown_compensation_per_hour',
        'monthly_work_days',
        'estimated_output',
        'electricity_collection_threshold',
        'cooperation_volume',
        'guarantee_due_at',
        'guarantee_receivable_amount',
        'guarantee_received_at',
        'guarantee_received_amount',
        'guarantee_overdue_days',
        'guarantee_overdue_days_manual',
    ];

    public static function isNewPeriod(?string $yearMonth): bool
    {
        return (int) substr((string) $yearMonth, 0, 4) >= self::NEW_PERIOD_START_YEAR;
    }

    private function __construct()
    {
    }
}
