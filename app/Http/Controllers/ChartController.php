<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use App\Models\Project;
use App\Models\ProjectPlant;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ChartController extends Controller
{
    public static $LINE = 'line';
    public static $BAR = 'bar';
    public static $PIE = 'pie';
    public static $RANGE_YEAR = 'year';
    public static $RANGE_TO_DATE = 'to_date';

    // 显示图表页面
    public function index()
    {
        $projects = Project::all(['id', 'name']);
        $plants = Plant::all(['id', 'name']);
        $projectPlantMap = $this->buildYearGroupedMap('project_id', 'plant_id');
        $availableYears = $this->availableYears();

        return view('charts.index', compact('projects', 'plants', 'projectPlantMap', 'availableYears'));
    }

    public function pie(Request $request)
    {
        $projects = Project::all(['id', 'name']);
        $plants = Plant::all(['id', 'name']);
        $availableYears = $this->availableYears();
        $plantProjectMap = $this->buildYearGroupedMap('plant_id', 'project_id');

        return view('charts.pie', compact('projects', 'plants', 'availableYears', 'plantProjectMap'));
    }

    public function index2()
    {
        $projects = Project::all(['id', 'name']);
        $plants = Plant::all(['id', 'name']);
        $plantProjectMap = $this->buildYearGroupedMap('plant_id', 'project_id');
        $availableYears = $this->availableYears();

        return view('charts.index2', compact('projects', 'plants', 'plantProjectMap', 'availableYears'));
    }

    /**
     * Build a nested map keyed by the primary entity id and year.
     *
     * Result shape:
     * [
     *   'plantId' => ['2026' => [projectIds...], '2025' => [...]],
     * ]
     */
    private function buildYearGroupedMap(string $groupField, string $targetField): array
    {
        return ProjectPlant::query()
            ->select([$groupField, $targetField, 'year_month'])
            ->distinct()
            ->get()
            ->groupBy($groupField)
            ->map(function ($rows) use ($targetField) {
                return $rows
                    ->groupBy(function ($row) {
                        return substr((string) $row->year_month, 0, 4);
                    })
                    ->map(function ($yearRows) use ($targetField) {
                        return $yearRows->pluck($targetField)->map(function ($id) {
                            return (string) $id;
                        })->unique()->values()->all();
                    })
                    ->toArray();
            })
            ->mapWithKeys(function ($yearMap, $groupId) {
                return [(string) $groupId => $yearMap];
            })
            ->toArray();
    }

    private function availableYears(): array
    {
        $years = ProjectPlant::query()
            ->select('year_month')
            ->distinct()
            ->orderBy('year_month')
            ->pluck('year_month')
            ->map(function ($yearMonth) {
                return substr((string) $yearMonth, 0, 4);
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        return empty($years) ? [date('Y')] : $years;
    }

    // 提供图表数据 API
    public function contrast(Request $request)
    {
        $validated = $request->validate([
            'year' => ['required'],
            'plant_id' => ['required', 'array', 'min:2'],
            'plant_id.*' => ['integer', 'distinct', 'exists:plants,id'],
            'project_id' => ['required', 'integer', 'exists:projects,id'],
        ]);

        $plantIds = array_values(array_unique(array_map('intval', $validated['plant_id'])));
        if (count($plantIds) < 2) {
            throw ValidationException::withMessages(['plant_id' => '请至少选择两个不同分厂。']);
        }

        $rangeType = $this->normalizeRangeType($request->input('range_type'));
        $coveredPlants = $this->applyRangeFilter(ProjectPlant::query(), (string) $validated['year'], $rangeType)
            ->where('project_id', $validated['project_id'])
            ->whereIn('plant_id', $plantIds)
            ->distinct()->count('plant_id');
        if ($coveredPlants !== count($plantIds)) {
            throw ValidationException::withMessages(['project_id' => '该客户并未覆盖全部所选分厂。']);
        }

        switch ($request->input('chart_type')) {
            case self::$LINE:
                $data = $this->line($request);
                break;
            case self::$BAR:
                $data = $this->bar($request);
                break;
            case self::$PIE:
                $data = $this->pieChartData($request);
                break;
            default:
                $data = $this->line($request);
                break;
        }


        return response()->json([
            'success' => true,
            'data' => $data,
            'timestamp' => now()->toDateTimeString()
        ]);
    }


    // 提供图表数据 API2
    public function contrast2(Request $request)
    {
        switch ($request->input('chart_type')) {
            case self::$LINE:
                $data = $this->line2($request);
                break;
            case self::$BAR:
                $data = $this->bar2($request);
                break;
            default:
                $data = $this->line2($request);
                break;
        }


        return response()->json([
            'success' => true,
            'data' => $data,
            'timestamp' => now()->toDateTimeString()
        ]);
    }

    /**
     * 
     * 折线图
     * @param Request $request
     * @return array<array|int|null>|array{chart_type: string, legend: array, months: array<int|string>, project_name: mixed, year: mixed}
     */
    public function line(Request $request)
    {
        $year = $request->input('year');
        $rangeType = $this->normalizeRangeType($request->input('range_type'));
        $plantIds = array_values(array_filter((array) $request->input('plant_id')));
        $projectId = $request->input('project_id');
        $plants = Plant::whereIn('id', $plantIds)->get()->pluck('name', 'id')->all();
        $projectName = '所有客户';
        $query = $this->applyRangeFilter(ProjectPlant::query(), $year, $rangeType)
            ->whereIn('plant_id', $plantIds)
            ->orderBy('plant_id')
            ->orderBy('year_month');

        if (filled($projectId)) {
            $project = Project::findOrFail($projectId);
            $projectName = $project->name;
            $query->where('project_id', '=', $projectId);
        }

        $results = $query->get();
        $months = $this->buildMonthAxis($year, $rangeType, $results);
        $monthIndexMap = array_flip($months);
        $results = $results->groupBy('plant_id')->all();
        $data = [
            'year' => $year,
            'range_type' => $rangeType,
            'period_label' => $this->buildPeriodLabel($year, $rangeType),
            'range_type' => $rangeType,
            'period_label' => $this->buildPeriodLabel($year, $rangeType),
            'plant_name' => implode('，', $plants),
            'project_name' => $projectName,
            'chart_type' => 'line',
            'months' => $months,
            'legend' => [
                'data' => array_values($plants),
                'bottom' => 0,
                'left' => 'center',
            ],
        ];
        $scores = [];
        foreach ($results as $plantId => $result) {
            $row = array_fill(0, count($months), null);
            $monthlyScores = $result->groupBy('year_month')->map(function ($items) {
                return round((float) $items->avg('score'), 2);
            });

            foreach ($monthlyScores as $yearMonth => $score) {
                $position = $monthIndexMap[$yearMonth] ?? null;
                if ($position === null) {
                    continue;
                }

                $row[$position] = $score;
            }
            $scores[] = [
                'name' => $plants[$plantId] ?? '',
                'type' => 'line',
                'data' => $row,
                'showSymbol' => true,
                'symbolSize' => 8,
                'symbol' => 'circle',
                'label' => [
                    'show' => true,
                    'position' => 'insideTopRight',
                    'fontSize' => 12,
                ],
            ];
        }
        $data['scores'] = array_values($scores);
        return $data;
    }

    /**
     * 
     * 折线图2
     * @param Request $request
     * @return array<array|int|null>|array{chart_type: string, legend: array, months: array<int|string>, project_name: mixed, year: mixed}
     */
    public function line2(Request $request)
    {
        $year = $request->input('year');
        $rangeType = $this->normalizeRangeType($request->input('range_type'));
        $plantId = $request->input('plant_id');
        $projectIds = $request->input('project_id');
        $projects = Project::whereIn('id', $projectIds)->get()->pluck('name', 'id')->all();
        $plant = Plant::findOrFail($plantId);
        $results = $this->applyRangeFilter(ProjectPlant::query(), $year, $rangeType)
            ->whereIn('project_id', $projectIds)
            ->where('plant_id', '=', $plantId)
            ->orderBy('project_id')
            ->orderBy('year_month')
            ->get();
        $months = $this->buildMonthAxis($year, $rangeType, $results);
        $monthIndexMap = array_flip($months);
        $results = $results->groupBy('project_id')->all();
        $data = [
            'year' => $year,
            'range_type' => $rangeType,
            'period_label' => $this->buildPeriodLabel($year, $rangeType),
            'range_type' => $rangeType,
            'period_label' => $this->buildPeriodLabel($year, $rangeType),
            'project_name' => implode('，', $projects),
            'plant_name' => $plant ? $plant->name : '',
            'chart_type' => 'line',
            'months' => $months,
            'legend' => [
                'data' => array_values($projects),
                'bottom' => 0,
                'left' => 'center',
            ],
        ];
        $scores = [];
        foreach ($results as $index => $result) {
            $row = array_fill(0, count($months), null);
            foreach ($result->all() as $item) {
                $position = $monthIndexMap[$item->year_month] ?? null;
                if ($position === null) {
                    continue;
                }

                $row[$position] = $item->score;
            }
            $scores[$index] = [
                'name' => $projects[$index] ?? '',
                'type' => 'line',
                'data' => $row,
                'showSymbol' => true,
                'symbolSize' => 8,
                'symbol' => 'circle',
                'label' => [
                    'show' => true,
                    'position' => 'insideTopRight',
                    'fontSize' => 12,
                ],
            ];
        }
        $data['scores'] = array_values($scores);
        return $data;
    }

    /**
     * 
     * 柱状图 
     * @param Request $request
     * @return array<array|int|null>|array{chart_type: string, legend: array, months: array<int|string>, project_name: mixed, year: mixed}
     */
    public function bar(Request $request)
    {
        $year = $request->input('year');
        $rangeType = $this->normalizeRangeType($request->input('range_type'));
        $plantIds = array_values(array_filter((array) $request->input('plant_id')));
        $projectId = $request->input('project_id');
        $plants = Plant::whereIn('id', $plantIds)->get()->pluck('name', 'id')->all();
        $projectName = '所有客户';
        $query = $this->applyRangeFilter(ProjectPlant::query(), $year, $rangeType)
            ->whereIn('plant_id', $plantIds)
            ->orderBy('plant_id')
            ->orderBy('year_month');

        if (filled($projectId)) {
            $project = Project::findOrFail($projectId);
            $projectName = $project->name;
            $query->where('project_id', '=', $projectId);
        }

        $results = $query->get();
        $months = $this->buildMonthAxis($year, $rangeType, $results);
        $monthIndexMap = array_flip($months);
        $results = $results->groupBy('plant_id');
        $data = [
            'year' => $year,
            'range_type' => $rangeType,
            'period_label' => $this->buildPeriodLabel($year, $rangeType),
            'range_type' => $rangeType,
            'period_label' => $this->buildPeriodLabel($year, $rangeType),
            'plant_name' => implode('，', $plants),
            'project_name' => $projectName,
            'chart_type' => 'bar',
            'months' => $months,
            'legend' => [
                'data' => array_values($plants),
                'bottom' => 0,
                'left' => 'center',
            ],
        ];
        $scores = [];
        foreach ($results as $plantId => $result) {
            $row = array_fill(0, count($months), null);
            $monthlyScores = $result->groupBy('year_month')->map(function ($items) {
                return round((float) $items->avg('score'), 2);
            });

            foreach ($monthlyScores as $yearMonth => $score) {
                $position = $monthIndexMap[$yearMonth] ?? null;
                if ($position === null) {
                    continue;
                }

                $row[$position] = $score;
            }
            $scores[] = [
                'name' => $plants[$plantId] ?? '',
                'type' => 'bar',
                'barGap' => 0,
                'data' => $row,
                'emphasis' => [
                    'focus' => 'series',
                ],
                'barWidth' => '20%',
                'label' => [
                    'rotate' => [
                        'min' => -90,
                        'max' => 90,
                    ],
                    'align' => [
                        'options' => [
                            'left' => 'left',
                            'center' => 'center',
                            'right' => 'right',
                        ],
                    ],
                    'verticalAlign' => [
                        'options' => [
                            'top' => 'top',
                            'middle' => 'middle',
                            'bottom' => 'bottom',
                        ],
                    ],
                    'distance' => [
                        'min' => 0,
                        'max' => 100,
                    ],
                ],
            ];
        }
        $data['scores'] = array_values($scores);
        return $data;
    }

    /**
     * 
     * 柱状图2
     * @param Request $request
     * @return array<array|int|null>|array{chart_type: string, legend: array, months: array<int|string>, project_name: mixed, year: mixed}
     */
    public function bar2(Request $request)
    {
        $year = $request->input('year');
        $rangeType = $this->normalizeRangeType($request->input('range_type'));
        $plantId = $request->input('plant_id');
        $projectIds = $request->input('project_id');
        $projects = Project::whereIn('id', $projectIds)->get()->pluck('name', 'id')->all();
        $plant = Plant::findOrFail($plantId);
        $results = $this->applyRangeFilter(ProjectPlant::query(), $year, $rangeType)
            ->whereIn('project_id', $projectIds)
            ->where('plant_id', '=', $plantId)
            ->orderBy('project_id')
            ->orderBy('year_month')
            ->get();
        $months = $this->buildMonthAxis($year, $rangeType, $results);
        $monthIndexMap = array_flip($months);
        $results = $results->groupBy('project_id');
        $data = [
            'year' => $year,
            'range_type' => $rangeType,
            'period_label' => $this->buildPeriodLabel($year, $rangeType),
            'range_type' => $rangeType,
            'period_label' => $this->buildPeriodLabel($year, $rangeType),
            'plant_name' => $plant ? $plant->name : '',
            'project_name' => implode('，', $projects),
            'chart_type' => 'bar',
            'months' => $months,
            'legend' => [
                'data' => array_values($projects),
                'bottom' => 0,
                'left' => 'center',
            ],
        ];
        $scores = [];
        foreach ($results as $index => $result) {
            $row = array_fill(0, count($months), null);
            foreach ($result->all() as $item) {
                $position = $monthIndexMap[$item->year_month] ?? null;
                if ($position === null) {
                    continue;
                }

                $row[$position] = $item->score;
            }
            $scores[$index] = [
                'name' => $projects[$index] ?? '',
                'type' => 'bar',
                'barGap' => 0,
                'data' => $row,
                'emphasis' => [
                    'focus' => 'series',
                ],
                'barWidth' => '20%',
                'label' => [
                    'rotate' => [
                        'min' => -90,
                        'max' => 90,
                    ],
                    'align' => [
                        'options' => [
                            'left' => 'left',
                            'center' => 'center',
                            'right' => 'right',
                        ],
                    ],
                    'verticalAlign' => [
                        'options' => [
                            'top' => 'top',
                            'middle' => 'middle',
                            'bottom' => 'bottom',
                        ],
                    ],
                    'distance' => [
                        'min' => 0,
                        'max' => 100,
                    ],
                ],
            ];
        }
        $data['scores'] = array_values($scores);
        return $data;
    }

    private function pie1(Request $request)
    {
        $year = $request->input('year');
        $plantId = $request->input('plant_id');
        $projectId = $request->input('project_id');
        $results = $this->applyRangeFilter(ProjectPlant::query(), $year, $this->normalizeRangeType($request->input('range_type')))
            ->where('plant_id', '=', $plantId)
            ->where('project_id', '=', $projectId)
            ->orderBy('year_month')
            ->get();
        $data = [];
        foreach ($results as $index => $result) {
            $yearMonth = $result->year_month;
            $recordAt = $result->record_at;
            $isRecord = $result->is_recorded;
            $payAt = $result->pay_at;
            $isPay = $result->is_pay;
            $loanAt = $result->loan_at;
            $originMoney = $result->origin_money;
            $actualMoney = $result->actual_money;
            $volume = $result->cooperation_volume;
            $data[$index] = [
                'month' => $yearMonth,
                'values' => [
                    [
                        'value' => $isRecord ? ($this->calRecordScore($recordAt, $result->record_day, $isRecord) - 5) : 0,
                        'name' => '结算备案表提交得分情况',
                    ],
                    [
                        'value' => $isRecord ? 5 : 0,
                        'name' => '结算备案表是否正确',
                    ],
                    [
                        'value' => $isPay ? ($this->calPayScore($payAt, $result->pay_day) - 5) : 0,
                        'name' => '结算原单提交得分情况',
                    ],
                    [
                        'value' => $isPay ? 5 : 0,
                        'name' => '结算原单是否正确',
                    ],
                    [
                        'value' => $this->calLoanScore($loanAt, $result->loan_day),
                        'name' => '货款回收天数得分情况',
                    ],
                    [
                        'value' => ($actualMoney > 0) ? ($originMoney <= $actualMoney ? 5 : 2) : 0,
                        'name' => '保证金交纳得分情况',
                    ],
                    [
                        'value' => $this->calVolumeScore($volume),
                        'name' => '合作规模得分情况',
                    ],
                ],
            ];
        }
        return $data;
    }

    private function normalizeRangeType(?string $rangeType): string
    {
        return $rangeType === self::$RANGE_TO_DATE ? self::$RANGE_TO_DATE : self::$RANGE_YEAR;
    }

    private function applyRangeFilter($query, string $year, string $rangeType)
    {
        return $rangeType === self::$RANGE_TO_DATE
            ? $query->where('year_month', '>=', $year . '-01')
            : $query->where('year_month', 'like', $year . '%');
    }

    private function buildPeriodLabel(string $year, string $rangeType): string
    {
        return $rangeType === self::$RANGE_TO_DATE ? $year . '年至今' : $year . '年';
    }

    private function buildMonthAxis(string $year, string $rangeType, $results): array
    {
        if ($rangeType !== self::$RANGE_TO_DATE) {
            return collect(range(1, 12))->map(fn ($month) => sprintf('%s-%02d', $year, $month))->all();
        }
        $start = Carbon::createFromFormat('Y-m', $year . '-01')->startOfMonth();
        $end = Carbon::createFromFormat('Y-m', $results->max('year_month') ?: ($year . '-12'))->startOfMonth();
        if ($end->lt($start)) $end = $start->copy();
        $months = [];
        for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addMonth()) $months[] = $cursor->format('Y-m');
        return $months;
    }

    private function score($yearMonth, $recordAt, $isRecord, $payAt, $isPay, $loanAt, $originMoney, $actualMoney, $volume)
    {
        $score = 0;
        $score += $this->calRecordScore($yearMonth, $recordAt, $isRecord); // 计算备案表得分
        $score += $this->calPayScore($yearMonth, $payAt, $isPay);   // 计算结算凭证得分
        $score += $this->calLoanScore($yearMonth, $loanAt);     // 计算贷款回收得分
        $score += $this->calVolumeScore($volume); // 合作规模(15%)
        // 履约保证金(5%)
        if ($actualMoney > 0) {
            if ($originMoney <= $actualMoney) {
                $score += 5;
            } else {
                $score += 2;
            }
        }
        return $score;
    }

    private function rank(int $score)
    {
        $rank = 'D';
        if ($score >= 90) {
            $rank = 'A';
        } else if ($score >= 75) {
            $rank = 'B';
        } else if ($score >= 60) {
            $rank = 'C';
        }
        return $rank;
    }

    /**
     * 计算备案表得分
     * @param $yearMonth
     * @param $recordAt
     * @param $isRecord
     * @return int
     */
    private function calRecordScore($yearMonth, $recordAt, $isRecord)
    {
        $score = $isRecord ? 5 : 0;
        if (!$recordAt || str_contains($recordAt, '1970')) {
            return $score;
        }
        $ym = Carbon::parse($yearMonth)->setDay(28)->setHour(0)->setMinute(0)->setSecond(0);
        $recordAt = Carbon::parse($recordAt);
        if ($recordAt->lte($ym->copy()->setDay(25))) {
            $score += 2;
        }
        if ($recordAt->lte($ym)) {
            $score += 15;
        } else if ($recordAt->gt($ym) && $recordAt->lte($ym->copy()->setDay($ym->daysInMonth))) {
            $score += 10;
        } else {
            $score += 5;
        }

        return $score;
    }

    /**
     * 计算结算凭证得分
     * @param $yearMonth
     * @param $payAt
     * @param $isPay
     * @return int
     */
    private function calPayScore($yearMonth, $payAt, $isPay)
    {
        $score = $isPay ? 5 : 0;
        if (!$payAt || str_contains($payAt, '1970')) {
            return $score;
        }
        $ym = Carbon::parse($yearMonth)->addMonth()->setDay(5)->setHour(0)->setMinute(0)->setSecond(0);
        $payAt = Carbon::parse($payAt);
        if ($payAt->lte($ym)) {
            $score += 15;
        } else if ($payAt->gt($ym) && $payAt->lte($ym->copy()->setDay(25))) {
            $score += 10;
        } else if ($payAt->gt($ym->copy()->setDay(25)) && $payAt->lte($ym->copy()->setDay($ym->daysInMonth))) {
            $score += 5;
        }
        return $score;
    }

    /**
     * 计算贷款回收得分
     * @param $yearMonth
     * @param $loanAt
     * @return int
     */
    private function calLoanScore($yearMonth, $loanAt)
    {
        if (!$loanAt || str_contains($loanAt, '1970')) {
            return 0;
        }
        $ym = Carbon::parse($yearMonth)->addMonth()->setDay(15)->setHour(0)->setMinute(0)->setSecond(0);
        $loanAt = Carbon::parse($loanAt);
        if ($loanAt->lte($ym)) {
            return 42;
        } else if ($loanAt->gt($ym) && $loanAt->lte($ym->copy()->setDay(25))) {
            return 30;
        } else if ($loanAt->gt($ym->copy()->setDay(25))) {
            //$loanAt->gt($ym->copy()->setDay(25)) && $loanAt->lte($ym->copy()->setDay($ym->daysInMonth))
            return 20;
        }
        return 0;
    }


    /**
     * 计算合作规模得分情况
     * 
     * @param mixed $volume
     * @return int
     */
    private function calVolumeScore($volume)
    {
        $score = 0;
        // 合作规模(15%)
        if ($volume >= 0 && $volume <= 50) {
            $score += 5;
        } else if ($volume >= 51 && $volume <= 100) {
            $score += 8;
        } else if ($volume > 100 && $volume <= 150) {
            $score += 10;
        } else if ($volume > 150 && $volume <= 200) {
            $score += 12;
        } else {
            $score += 15;
        }
        return $score;
    }
}
