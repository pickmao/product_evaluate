<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use App\Models\Project;
use App\Models\ProjectPlant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class DeviationChartController extends Controller
{
    public function byPlant()
    {
        return $this->page('plant');
    }

    public function byProject()
    {
        return $this->page('project');
    }

    public function data(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $records = $this->query($filters)->get();

        return response()->json([
            'success' => true,
            'data' => $this->chartPayload($records, $filters),
        ]);
    }

    public function export(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $records = $this->query($filters)->get();
        $payload = $this->chartPayload($records, $filters);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('偏离分析明细');
        $sheet->fromArray([
            '月份',
            $filters['mode'] === 'plant' ? '分厂' : '客户',
            $filters['mode'] === 'plant' ? '客户' : '分厂',
            '预估月产值',
            '实际产值',
            '偏离值',
        ], null, 'A1');

        $row = 2;
        foreach ($records as $record) {
            $sheet->fromArray([
                $record->year_month,
                $filters['mode'] === 'plant' ? ($record->plant->name ?? '') : ($record->project->name ?? ''),
                $filters['mode'] === 'plant' ? ($record->project->name ?? '') : ($record->plant->name ?? ''),
                $record->estimated_output,
                $record->actual_output,
                $record->deviation_rate === null ? null : $record->deviation_rate / 100,
            ], null, "A{$row}");
            $row++;
        }

        $lastRow = max(1, $row - 1);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:F{$lastRow}");
        $sheet->getStyle('A1:F1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:F1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('163A5F');
        $sheet->getStyle("D2:E{$lastRow}")->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle("F2:F{$lastRow}")->getNumberFormat()->setFormatCode('0.00%');
        foreach (['A' => 12, 'B' => 22, 'C' => 22, 'D' => 16, 'E' => 16, 'F' => 12] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $scopeName = $filters['mode'] === 'plant'
            ? Plant::find($filters['plant_id'])?->name
            : Project::find($filters['project_id'])?->name;
        $fileName = sprintf(
            '偏离分析_%s_%d年1-%d月.xlsx',
            $scopeName ?: '未命名',
            $filters['year'],
            $filters['end_month']
        );

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function page(string $mode)
    {
        $years = ProjectPlant::query()
            ->where('year_month', '>=', '2026-01')
            ->select('year_month')
            ->distinct()
            ->orderBy('year_month')
            ->pluck('year_month')
            ->map(fn (string $yearMonth) => (int) substr($yearMonth, 0, 4))
            ->unique()
            ->values()
            ->all();

        if ($years === []) {
            $years = [max(2026, (int) date('Y'))];
        }

        $entityField = $mode === 'plant' ? 'plant_id' : 'project_id';
        $counterpartField = $mode === 'plant' ? 'project_id' : 'plant_id';
        $yearEntityMap = ProjectPlant::query()
            ->where('year_month', '>=', '2026-01')
            ->get(['year_month', $entityField, $counterpartField])
            ->groupBy(fn (ProjectPlant $record) => substr((string) $record->year_month, 0, 4))
            ->map(function (Collection $records) use ($mode, $entityField, $counterpartField) {
                return $records->groupBy($entityField)
                    ->filter(fn (Collection $rows) => $mode === 'plant' || $rows->pluck($counterpartField)->unique()->count() >= 2)
                    ->keys()->map(fn ($id) => (string) $id)->values()->all();
            })->toArray();

        $projectIds = collect($yearEntityMap)->flatten()->unique()->values()->all();

        return view('charts.deviation', [
            'mode' => $mode,
            'years' => $years,
            'plants' => Plant::orderBy('name')->get(['id', 'name']),
            'projects' => $mode === 'project'
                ? Project::whereIn('id', $projectIds)->orderBy('name')->get(['id', 'name'])
                : Project::orderBy('name')->get(['id', 'name']),
            'yearEntityMap' => $yearEntityMap,
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        $filters = $request->validate([
            'mode' => ['required', Rule::in(['plant', 'project'])],
            'year' => ['required', 'integer', 'min:2026', 'max:2100'],
            'end_month' => ['required', 'integer', 'min:1', 'max:12'],
            'plant_id' => ['required_if:mode,plant', 'nullable', 'integer', 'exists:plants,id'],
            'project_id' => ['required_if:mode,project', 'nullable', 'integer', 'exists:projects,id'],
        ]);

        if ($filters['mode'] === 'project') {
            $plantCount = ProjectPlant::query()
                ->where('project_id', $filters['project_id'])
                ->whereBetween('year_month', [
                    sprintf('%04d-01', $filters['year']),
                    sprintf('%04d-12', $filters['year']),
                ])
                ->distinct()
                ->count('plant_id');

            if ($plantCount < 2) {
                throw ValidationException::withMessages([
                    'project_id' => '该客户在所选年份只有一个合作分厂，没有对比意义。',
                ]);
            }
        }

        return $filters;
    }

    private function query(array $filters): Builder
    {
        $start = sprintf('%04d-01', $filters['year']);
        $end = sprintf('%04d-%02d', $filters['year'], $filters['end_month']);

        return ProjectPlant::query()
            ->with(['plant:id,name', 'project:id,name'])
            ->whereBetween('year_month', [$start, $end])
            ->when(
                $filters['mode'] === 'plant',
                fn (Builder $query) => $query->where('plant_id', $filters['plant_id']),
                fn (Builder $query) => $query->where('project_id', $filters['project_id'])
            )
            ->orderBy('year_month')
            ->orderBy($filters['mode'] === 'plant' ? 'project_id' : 'plant_id');
    }

    private function chartPayload(Collection $records, array $filters): array
    {
        $months = collect(range(1, $filters['end_month']))
            ->map(fn (int $month) => sprintf('%04d-%02d', $filters['year'], $month))
            ->all();

        $groupField = $filters['mode'] === 'plant' ? 'project_id' : 'plant_id';
        $entities = $records
            ->groupBy($groupField)
            ->map(function (Collection $rows) use ($months, $filters): array {
                $byMonth = $rows->keyBy('year_month');
                $first = $rows->first();

                return [
                    'id' => (int) $first->{$filters['mode'] === 'plant' ? 'project_id' : 'plant_id'},
                    'name' => $filters['mode'] === 'plant'
                        ? ($first->project->name ?? '')
                        : ($first->plant->name ?? ''),
                    'deviation' => collect($months)->map(function (string $month) use ($byMonth) {
                        $record = $byMonth->get($month);
                        return $record?->deviation_rate;
                    })->all(),
                    'actual_output' => collect($months)->map(function (string $month) use ($byMonth) {
                        $record = $byMonth->get($month);
                        return $record?->actual_output === null ? null : (float) $record->actual_output;
                    })->all(),
                ];
            })
            ->values()
            ->all();

        $scope = $filters['mode'] === 'plant'
            ? Plant::find($filters['plant_id'])?->name
            : Project::find($filters['project_id'])?->name;

        return [
            'mode' => $filters['mode'],
            'scope_name' => $scope ?: '',
            'period_label' => sprintf('%d年1-%d月', $filters['year'], $filters['end_month']),
            'months' => $months,
            'entities' => $entities,
        ];
    }
}
