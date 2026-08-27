<?php

namespace App\Services;

use App\Models\ProjectPlant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ProjectPlantQuery
{
    public function filters(Request $request): array
    {
        return [
            'year_month' => $request->input('year_month'),
            'plant_id' => $request->input('plant_id'),
            'project_id' => $request->input('project_id'),
            'customer_code' => $request->input('customer_code'),
            'year' => $request->input('year', date('Y')),
        ];
    }

    public function build(array $filters): Builder
    {
        return ProjectPlant::query()
            ->leftJoin('plant_project_codes as customer_codes', function ($join) {
                $join->on('customer_codes.plant_id', '=', 'project_plant.plant_id')
                    ->on('customer_codes.project_id', '=', 'project_plant.project_id');
            })
            ->select([
                'project_plant.*',
                'customer_codes.customer_code',
                'customer_codes.short_name as customer_short_name',
            ])
            ->when(
                !empty($filters['year_month']),
                fn (Builder $query) => $query->where('project_plant.year_month', $filters['year_month']),
                fn (Builder $query) => $query->when(
                    !empty($filters['year']),
                    fn (Builder $query) => $query->where('project_plant.year_month', 'like', $filters['year'] . '%')
                )
            )
            ->when(
                !empty($filters['plant_id']),
                fn (Builder $query) => $query->where('project_plant.plant_id', $filters['plant_id'])
            )
            ->when(
                !empty($filters['project_id']),
                fn (Builder $query) => $query->where('project_plant.project_id', $filters['project_id'])
            )
            ->when(
                !empty($filters['customer_code']),
                fn (Builder $query) => $query->where('customer_codes.customer_code', 'like', '%'.trim($filters['customer_code']).'%')
            );
    }
}
