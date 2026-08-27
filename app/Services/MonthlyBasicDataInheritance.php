<?php

namespace App\Services;

use App\Models\ProjectPlant;

class MonthlyBasicDataInheritance
{
    public const FIELDS = [
        'contract_headcount',
        'pricing_mode',
        'piece_rate_per_day',
        'shutdown_compensation_per_hour',
        'monthly_work_days',
        'estimated_output',
        'electricity_collection_threshold',
        'guarantee_due_at',
        'guarantee_receivable_amount',
        'guarantee_received_at',
        'guarantee_received_amount',
        'guarantee_overdue_days',
        'guarantee_overdue_days_manual',
    ];

    public function defaults(string $yearMonth, ?int $plantId, ?int $projectId): array
    {
        if (!$plantId || !$projectId || !$this->isNewPeriod($yearMonth)) {
            return [];
        }

        $previous = ProjectPlant::query()
            ->where('plant_id', $plantId)
            ->where('project_id', $projectId)
            ->where('year_month', '>=', '2026-01')
            ->where('year_month', '<', $yearMonth)
            ->orderByDesc('year_month')
            ->first();

        if (!$previous) {
            return [];
        }

        return collect(self::FIELDS)
            ->mapWithKeys(fn (string $field) => [$field => $previous->getRawOriginal($field)])
            ->all();
    }

    public function fillMissing(array $values, string $yearMonth, int $plantId, int $projectId): array
    {
        $defaults = $this->defaults($yearMonth, $plantId, $projectId);

        foreach ($defaults as $field => $value) {
            if (!array_key_exists($field, $values) || $values[$field] === null || $values[$field] === '') {
                $values[$field] = $value;
            }
        }

        return $values;
    }

    public function cascade(ProjectPlant $record, array $before): void
    {
        if (!$record->usesNewBasicData()) {
            return;
        }

        $changed = [];
        foreach (self::FIELDS as $field) {
            $oldValue = $before[$field] ?? null;
            $newValue = $record->getRawOriginal($field);
            if ((string) $oldValue !== (string) $newValue) {
                $changed[$field] = [$oldValue, $newValue];
            }
        }

        if ($changed === []) {
            return;
        }

        ProjectPlant::query()
            ->where('plant_id', $record->plant_id)
            ->where('project_id', $record->project_id)
            ->where('year_month', '>', $record->year_month)
            ->orderBy('year_month')
            ->each(function (ProjectPlant $future) use ($changed): void {
                $updates = [];
                foreach ($changed as $field => [$oldValue, $newValue]) {
                    // 只更新仍等于旧继承值的月份，保留已单独修改的月份。
                    if ((string) $future->getRawOriginal($field) === (string) $oldValue) {
                        $updates[$field] = $newValue;
                    }
                }

                if ($updates !== []) {
                    $future->forceFill($updates)->save();
                }
            });
    }

    private function isNewPeriod(string $yearMonth): bool
    {
        return (int) substr($yearMonth, 0, 4) >= 2026;
    }
}
