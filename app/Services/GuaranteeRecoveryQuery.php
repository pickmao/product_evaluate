<?php

namespace App\Services;

use App\Models\ProjectPlant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class GuaranteeRecoveryQuery
{
    public function reminders(?Carbon $today = null): Collection
    {
        $today = ($today ?? today())->copy()->startOfDay();

        return $this->unreceived($this->latestGuarantees())
            ->whereDate('pp.guarantee_due_at', '<=', $today->copy()->addDays(2)->toDateString())
            ->with(['plant:id,name', 'project:id,name'])
            ->orderBy('pp.guarantee_due_at')
            ->get()
            ->map(function (ProjectPlant $record) use ($today) {
                $dueAt = $record->guarantee_due_at->copy()->startOfDay();
                $record->setAttribute(
                    'reminder_status',
                    $dueAt->lt($today) ? 'overdue' : 'due_soon'
                );
                $record->setAttribute(
                    'reminder_days',
                    $dueAt->lt($today)
                        ? $dueAt->diffInDays($today)
                        : $today->diffInDays($dueAt)
                );

                return $record;
            });
    }

    public function overdueRecovered(): Builder
    {
        return $this->latestGuarantees()
            ->whereNotNull('pp.guarantee_received_at')
            ->whereColumn('pp.guarantee_received_at', '>', 'pp.guarantee_due_at');
    }

    public function latestGuarantees(): Builder
    {
        return ProjectPlant::query()
            ->from('project_plant as pp')
            ->select('pp.*')
            ->whereNotNull('pp.guarantee_due_at')
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('project_plant as newer')
                    ->whereColumn('newer.plant_id', 'pp.plant_id')
                    ->whereColumn('newer.project_id', 'pp.project_id')
                    ->whereColumn('newer.guarantee_due_at', 'pp.guarantee_due_at')
                    ->where(function ($query) {
                        $query->whereColumn('newer.year_month', '>', 'pp.year_month')
                            ->orWhere(function ($query) {
                                $query->whereColumn('newer.year_month', 'pp.year_month')
                                    ->whereColumn('newer.project_plant_id', '>', 'pp.project_plant_id');
                            });
                    });
            });
    }

    private function unreceived(Builder $query): Builder
    {
        return $query->where(function ($query) {
            $query->where(function ($query) {
                $query->whereNotNull('pp.guarantee_receivable_amount')
                    ->where(function ($query) {
                        $query->whereNull('pp.guarantee_received_amount')
                            ->orWhereColumn(
                                'pp.guarantee_received_amount',
                                '<',
                                'pp.guarantee_receivable_amount'
                            );
                    });
            })->orWhere(function ($query) {
                $query->whereNull('pp.guarantee_receivable_amount')
                    ->whereNull('pp.guarantee_received_at');
            });
        });
    }
}
