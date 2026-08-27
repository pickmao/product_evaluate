<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use App\Models\Project;
use App\Models\ProjectPlant;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChartPageController extends Controller
{
    public function index(): View
    {
        $projects = $this->multiPlantProjects();
        $plants = Plant::all(['id', 'name']);
        $projectPlantMap = $this->buildYearGroupedMap('project_id', 'plant_id');
        $availableYears = $this->availableYears();

        return view('charts.index', compact('projects', 'plants', 'projectPlantMap', 'availableYears'));
    }

    public function pie(Request $request): View
    {
        $projects = Project::all(['id', 'name']);
        $plants = Plant::all(['id', 'name']);
        $availableYears = $this->availableYears();
        $plantProjectMap = $this->buildYearGroupedMap('plant_id', 'project_id');

        return view('charts.pie', compact('projects', 'plants', 'availableYears', 'plantProjectMap'));
    }

    public function index2(): View
    {
        $projects = Project::query()
            ->whereIn('id', ProjectPlant::query()->select('project_id')->distinct())
            ->orderBy('name')
            ->get(['id', 'name']);
        $plants = Plant::all(['id', 'name']);
        $plantProjectMap = $this->buildYearGroupedMap('plant_id', 'project_id');
        $availableYears = $this->availableYears();

        return view('charts.index2', compact('projects', 'plants', 'plantProjectMap', 'availableYears'));
    }

    private function multiPlantProjects()
    {
        return Project::query()
            ->whereIn('id', ProjectPlant::query()
                ->select('project_id')
                ->groupBy('project_id')
                ->havingRaw('COUNT(DISTINCT plant_id) >= 2'))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function buildYearGroupedMap(string $groupField, string $targetField): array
    {
        return ProjectPlant::query()
            ->select([$groupField, $targetField, 'year_month'])
            ->distinct()
            ->get()
            ->groupBy($groupField)
            ->map(function ($rows) use ($targetField) {
                return $rows
                    ->groupBy(fn ($row) => substr((string) $row->year_month, 0, 4))
                    ->map(fn ($yearRows) => $yearRows->pluck($targetField)
                        ->map(fn ($id) => (string) $id)
                        ->unique()
                        ->values()
                        ->all())
                    ->toArray();
            })
            ->mapWithKeys(fn ($yearMap, $groupId) => [(string) $groupId => $yearMap])
            ->toArray();
    }

    private function availableYears(): array
    {
        $years = ProjectPlant::query()
            ->select('year_month')
            ->distinct()
            ->orderBy('year_month')
            ->pluck('year_month')
            ->map(fn ($yearMonth) => substr((string) $yearMonth, 0, 4))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $years === [] ? [date('Y')] : $years;
    }
}
