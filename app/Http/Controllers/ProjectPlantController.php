<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectPlantRequest;
use App\Models\Plant;
use App\Models\Project;
use App\Models\ProjectPlant;
use App\Services\MonthlyBasicDataInheritance;
use App\Services\NewBasicDataExporter;
use App\Services\ProjectPlantImporter;
use App\Services\ProjectPlantQuery;
use App\Services\SpreadsheetValueParser;
use App\Support\BasicDataSchema;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ProjectPlantController extends Controller
{
    public function __construct(
        private readonly MonthlyBasicDataInheritance $inheritance,
        private readonly ProjectPlantQuery $projectPlantQuery,
        private readonly NewBasicDataExporter $newBasicDataExporter,
        private readonly ProjectPlantImporter $projectPlantImporter,
        private readonly SpreadsheetValueParser $spreadsheetValueParser
    ) {
    }

    private const IMPORT_HEADER_MAP = [
        'year_month' => ['year_month', '年月', '月度', '月份'],
        'plant_id' => ['plant_id', '工厂id', '工厂编号'],
        'plant_name' => ['plant_name', '工厂名称', '工厂', '分厂', '厂区'],
        'project_id' => ['project_id', '项目id', '编号'],
        'project_name' => ['project_name', '客户名称', '项目名称', '客户', '名称'],
        'record_at' => ['record_at', '备案表提交日期', '提交日期1', '备案日期'],
        'record_day' => ['record_day', '备案表天数', '天数(以月25日起算)', '天数'],
        'is_recorded' => ['is_recorded', '备案表正确性', '正确性'],
        'pay_at' => ['pay_at', '结算凭证提交日期', '提交日期2', '结算日期'],
        'pay_day' => ['pay_day', '结算凭证天数', '天数2', '天数(以月25日起算2)'],
        'is_pay' => ['is_pay', '结算凭证正确性', '正确性2'],
        'loan_at' => ['loan_at', '货款回收日期', '回收日期'],
        'loan_day' => ['loan_day', '货款回收天数', '回收天数'],
        'origin_money' => ['origin_money', '应收', '应收保证金'],
        'actual_money' => ['actual_money', '实收', '实收保证金'],
        'cooperation_volume' => ['cooperation_volume', '合作规模', '规模'],
        'remark' => ['remark', '备注'],
    ];

    public function index(Request $request)
    {
        $filters = $this->projectPlantQuery->filters($request);
        $data = $this->projectPlantQuery->build($filters)
            ->with(['plant', 'project'])
            ->orderBy('year_month')
            ->orderBy('project_plant_id')
            ->get();

        $plants = Plant::orderBy('id')->get(['id', 'name']);
        $projects = Project::orderBy('id')->get(['id', 'name']);

        return view('data.index', compact('data', 'projects', 'plants', 'filters'));
    }

    public function import(Request $request)
    {
        return view('data.import', [
            'defaultYearMonth' => $request->input('year_month', now()->format('Y-m')),
        ]);
    }

    public function storeImport(Request $request)
    {
        $data = $request->validate([
            'source_file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls'],
            'year_month' => ['nullable', 'date_format:Y-m'],
            'replace' => ['nullable', 'boolean'],
        ]);

        $result = $this->projectPlantImporter->import(
            $request->file('source_file')->getRealPath(),
            $data['year_month'] ?? null,
            (bool) ($data['replace'] ?? false)
        );

        return redirect()
            ->route('data.index', array_filter(['year_month' => $result['year_month'] ?? $data['year_month'] ?? null]))
            ->with('success', sprintf(
                '导入完成：成功 %d 条，跳过 %d 条。',
                $result['inserted'],
                $result['skipped']
            ))
            ->with('import_warnings', $result['warnings']);
    }

    public function create(Request $request)
    {
        $plants = Plant::orderBy('name')->get(['id', 'name']);
        $projects = Project::orderBy('name')->get(['id', 'name']);
        $projectId = $request->integer('project_id') ?: null;

        $defaults = [
            'year_month' => $request->input('year_month', now()->format('Y-m')),
            'plant_id' => $request->integer('plant_id') ?: null,
            'project_id' => $projectId,
            'project_name' => $request->input('project_name')
                ?? ($projectId ? Project::find($projectId)?->name : null),
        ];

        return view('data.create', [
            'plants' => $plants,
            'projects' => $projects,
            'defaults' => $defaults,
            'record' => null,
            'editing' => false,
            'formAction' => route('data.store'),
            'submitLabel' => '保存数据',
        ]);
    }

    public function inheritanceDefaults(Request $request)
    {
        $data = $request->validate([
            'year_month' => ['required', 'date_format:Y-m'],
            'plant_id' => ['required', 'integer', 'exists:plants,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'project_name' => ['nullable', 'string', 'max:255'],
        ]);

        $projectId = $data['project_id'] ?? null;
        if (!$projectId && !empty($data['project_name'])) {
            $projectId = Project::query()
                ->where('name', trim($data['project_name']))
                ->orWhere('desc', trim($data['project_name']))
                ->value('id');
        }

        return response()->json([
            'data' => $this->inheritance->defaults(
                $data['year_month'],
                (int) $data['plant_id'],
                $projectId ? (int) $projectId : null
            ),
        ]);
    }

    public function edit(ProjectPlant $projectPlant)
    {
        $plants = Plant::orderBy('name')->get(['id', 'name']);
        $projects = Project::orderBy('name')->get(['id', 'name']);

        return view('data.edit', [
            'plants' => $plants,
            'projects' => $projects,
            'defaults' => [
                'year_month' => $projectPlant->year_month,
                'plant_id' => $projectPlant->plant_id,
                'project_id' => $projectPlant->project_id,
                'project_name' => $projectPlant->project?->name,
                'record_at' => optional($projectPlant->record_at)->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i'),
                'record_day' => $projectPlant->usesNewBasicData() && !$projectPlant->record_day_manual
                    ? null
                    : $projectPlant->record_day,
                'is_recorded' => $projectPlant->is_recorded,
                'pay_at' => optional($projectPlant->pay_at)->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i'),
                'pay_day' => $projectPlant->usesNewBasicData() && !$projectPlant->pay_day_manual
                    ? null
                    : $projectPlant->pay_day,
                'is_pay' => $projectPlant->is_pay,
                'loan_at' => optional($projectPlant->loan_at)->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i'),
                'loan_day' => $projectPlant->loan_day,
                'origin_money' => $projectPlant->origin_money,
                'actual_money' => $projectPlant->actual_money,
                'cooperation_volume' => $projectPlant->cooperation_volume,
            ],
            'record' => $projectPlant,
            'editing' => true,
            'formAction' => route('data.update', $projectPlant),
            'submitLabel' => '保存修改',
        ]);
    }

    public function store(ProjectPlantRequest $request)
    {
        $data = $request->validated();

        $projectId = $this->resolveOrCreateProjectId($data['project_id'] ?? null, $data['project_name'] ?? null);
        if (!$projectId) {
            return back()
                ->withInput()
                ->with('error', '请输入项目名称或选择已有项目。');
        }

        $exists = ProjectPlant::where('year_month', $data['year_month'])
            ->where('plant_id', $data['plant_id'])
            ->where('project_id', $projectId)
            ->exists();

        if ($exists) {
            return back()
                ->withInput()
                ->with('error', '该工厂和项目在此年月的记录已经存在。');
        }

        $payload = $this->recordPayload($data, $projectId, $request);
        if ($this->usesNewBasicData($data['year_month'])) {
            $payload = $this->inheritance->fillMissing($payload, $data['year_month'], (int) $data['plant_id'], $projectId);
        }
        ProjectPlant::create($payload);

        return redirect()
            ->route('data.index', ['year_month' => $data['year_month']])
            ->with('success', '数据已保存。');
    }

    public function update(ProjectPlantRequest $request, ProjectPlant $projectPlant)
    {
        $data = $request->validated();

        $projectId = $this->resolveOrCreateProjectId($data['project_id'] ?? null, $data['project_name'] ?? null);
        if (!$projectId) {
            return back()
                ->withInput()
                ->with('error', '请输入项目名称或选择已有项目。');
        }

        $exists = ProjectPlant::where('year_month', $data['year_month'])
            ->where('plant_id', $data['plant_id'])
            ->where('project_id', $projectId)
            ->where('project_plant_id', '!=', $projectPlant->project_plant_id)
            ->exists();

        if ($exists) {
            return back()
                ->withInput()
                ->with('error', '该工厂和项目在此年月的记录已经存在。');
        }

        $before = $projectPlant->getRawOriginal();
        $projectPlant->update($this->recordPayload($data, $projectId, $request));
        $this->inheritance->cascade($projectPlant->fresh(), $before);

        return redirect()
            ->route('data.index', ['year_month' => $data['year_month']])
            ->with('success', '数据已更新。');
    }

    public function destroy(ProjectPlant $projectPlant)
    {
        $yearMonth = $projectPlant->year_month;
        $projectPlant->delete();

        return redirect()
            ->route('data.index', ['year_month' => $yearMonth])
            ->with('success', '数据已删除。');
    }

    public function export(Request $request)
    {
        $filters = $this->projectPlantQuery->filters($request);
        $records = $this->projectPlantQuery->build($filters)
            ->with(['plant', 'project'])
            ->orderBy('year_month')
            ->orderBy('project_plant_id')
            ->get();

        $selectedPeriod = (string) ($filters['year_month'] ?: $filters['year']);
        if ($this->usesNewBasicData($selectedPeriod)) {
            return $this->newBasicDataExporter->download($records);
        }

        $fileName = 'project_plant_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($records) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'year_month',
                'plant_name',
                'project_name',
                'record_at',
                'record_day',
                'is_recorded',
                'pay_at',
                'pay_day',
                'is_pay',
                'loan_at',
                'loan_day',
                'origin_money',
                'actual_money',
                'cooperation_volume',
                'score',
                'rank',
            ]);

            foreach ($records as $item) {
                fputcsv($handle, [
                    $item->year_month,
                    $item->plant->name ?? '',
                    $item->project->name ?? '',
                    $this->formatDateTime($item->record_at),
                    $item->effective_record_overdue_days ?? 0,
                    $item->is_recorded ? '1' : '0',
                    $this->formatDateTime($item->pay_at),
                    $item->effective_pay_overdue_days ?? 0,
                    $item->is_pay ? '1' : '0',
                    $this->formatDateTime($item->loan_at),
                    $item->loan_day,
                    $item->origin_money,
                    $item->actual_money,
                    $item->cooperation_volume,
                    $item->score,
                    $item->rank,
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function exportNewBasicData($records)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('基础数据');

        $groups = [
            ['A1:C1', '基础信息'],
            ['D1:F1', '备案表'],
            ['G1:I1', '结算凭证'],
            ['J1:N1', '应收账款'],
            ['O1:U1', '合同结算'],
            ['V1:X1', '电费结算'],
            ['Y1:AD1', '履约保证金'],
            ['AE1:AF1', '分析结果'],
        ];
        foreach ($groups as [$range, $label]) {
            $sheet->mergeCells($range);
            $sheet->setCellValue(explode(':', $range)[0], $label);
        }

        $headers = [
            'A2' => '年月', 'B2' => '分厂', 'C2' => '客户',
            'D2' => '应到日期', 'E2' => '实际提交日期', 'F2' => '超期天数',
            'G2' => '应到日期', 'H2' => '实际提交日期', 'I2' => '超期天数',
            'J2' => '入账日期', 'K2' => '到期日期', 'L2' => '回收日期',
            'M2' => '回收周期天数', 'N2' => '超期天数',
            'O2' => '合同人数', 'P2' => '计价方式', 'Q2' => '保底计件（元/天/人）',
            'R2' => '停工补偿（元/小时/人）', 'S2' => '月开工天数',
            'T2' => '预估月产值', 'U2' => '实际产值',
            'V2' => '收取条款（人均产值阈值）', 'W2' => '实收电费', 'X2' => '实际人均产值（元）',
            'Y2' => '应收期限', 'Z2' => '应收金额', 'AA2' => '实收日期',
            'AB2' => '实收金额', 'AC2' => '超期天数', 'AD2' => '未收金额',
            'AE2' => '偏离值', 'AF2' => '评级',
        ];
        foreach ($headers as $cell => $label) {
            $sheet->setCellValue($cell, $label);
        }

        $row = 3;
        foreach ($records as $item) {
            $sheet->fromArray([
                $item->year_month,
                $item->plant->name ?? '',
                $item->project->name ?? '',
                $this->formatDate($item->record_due_at),
                $this->formatDate($item->record_at),
                $item->effective_record_overdue_days,
                $this->formatDate($item->pay_due_at),
                $this->formatDate($item->pay_at),
                $item->effective_pay_overdue_days,
                $this->formatDate($item->receivable_entry_at),
                $this->formatDate($item->receivable_due_at),
                $this->formatDate($item->receivable_recovered_at),
                $item->effective_receivable_cycle_days,
                $item->effective_receivable_overdue_days,
                $item->contract_headcount,
                ['piece_rate' => '保底计件', 'piece_and_shutdown' => '计件＋停工补偿'][$item->pricing_mode] ?? $item->pricing_mode,
                $item->piece_rate_per_day,
                $item->shutdown_compensation_per_hour,
                $item->monthly_work_days,
                $item->estimated_output,
                $item->actual_output,
                $item->electricity_collection_threshold,
                $item->actual_electricity_fee,
                $item->actual_output_per_capita,
                $this->formatDate($item->guarantee_due_at),
                $item->guarantee_receivable_amount,
                $this->formatDate($item->guarantee_received_at),
                $item->guarantee_received_amount,
                $item->effective_guarantee_overdue_days,
                $item->guarantee_unreceived_amount,
                $item->deviation_rate === null ? null : $item->deviation_rate / 100,
                $item->rank,
            ], null, "A{$row}");
            $row++;
        }

        $lastRow = max(2, $row - 1);
        $sheet->freezePane('D3');
        $sheet->setAutoFilter("A2:AF{$lastRow}");
        $sheet->getStyle('A1:AF2')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:AF1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('163A5F');
        $sheet->getStyle('A2:AF2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('2E74B5');
        $sheet->getStyle("A1:AF{$lastRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setRGB('D0D5DD');
        $sheet->getStyle("A1:AF{$lastRow}")->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A1:AF2')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setWrapText(true);
        $sheet->getStyle("Q3:AD{$lastRow}")->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle("AE3:AE{$lastRow}")->getNumberFormat()->setFormatCode('0.00%');
        $sheet->getDefaultRowDimension()->setRowHeight(22);
        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->getRowDimension(2)->setRowHeight(42);

        for ($index = 1; $index <= 32; $index++) {
            $column = Coordinate::stringFromColumnIndex($index);
            $sheet->getColumnDimension($column)->setWidth(
                in_array($column, ['B', 'C', 'P', 'Q', 'R', 'V'], true) ? 20 : 13
            );
        }

        $fileName = '基础数据_新版_' . now()->format('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function exportNewBasicDataV2($records)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('基础数据');

        $groups = [
            ['A1:C1', '基础信息'],
            ['D1:G1', '备案表'],
            ['H1:K1', '结算凭证'],
            ['L1:O1', '应收账款'],
            ['P1:V1', '合同结算'],
            ['W1:Y1', '电费结算'],
            ['Z1:AE1', '履约保证金'],
            ['AF1:AF1', '基础数据'],
            ['AG1:AI1', '分析结果'],
        ];

        foreach ($groups as [$range, $label]) {
            [$start, $end] = explode(':', $range);
            if ($start !== $end) {
                $sheet->mergeCells($range);
            }
            $sheet->setCellValue($start, $label);
        }

        $headers = [
            'A2' => '年月',
            'B2' => '分厂',
            'C2' => '客户',
            'D2' => '备案表应到日期',
            'E2' => '备案表实际提交日期',
            'F2' => '备案表超期天数',
            'G2' => '备案表正确性',
            'H2' => '结算凭证应到日期',
            'I2' => '结算凭证实际提交日期',
            'J2' => '结算凭证超期天数',
            'K2' => '结算凭证正确性',
            'L2' => '应收账款到期日期',
            'M2' => '应收账款回收日期',
            'N2' => '回收周期天数',
            'O2' => '应收账款超期天数',
            'P2' => '合同人数',
            'Q2' => '计价方式',
            'R2' => '保底计件（元/天/人）',
            'S2' => '停工补偿（元/小时/人）',
            'T2' => '月开工天数',
            'U2' => '预计月产值',
            'V2' => '实际产值',
            'W2' => '收取条款（人均产值阈值）',
            'X2' => '实收电费',
            'Y2' => '实际人均产值（元）',
            'Z2' => '履约保证金应收期限',
            'AA2' => '履约保证金应收金额',
            'AB2' => '履约保证金实收日期',
            'AC2' => '履约保证金实收金额',
            'AD2' => '履约保证金超期天数',
            'AE2' => '未收金额',
            'AF2' => '合作规模',
            'AG2' => '偏离值',
            'AH2' => '得分合计',
            'AI2' => '评级',
        ];

        foreach ($headers as $cell => $label) {
            $sheet->setCellValue($cell, $label);
        }

        $row = 3;
        foreach ($records as $item) {
            $sheet->fromArray([
                $item->year_month,
                $item->plant->name ?? '',
                $item->project->name ?? '',
                $this->formatDate($item->record_due_at),
                $this->formatDate($item->record_at),
                $item->effective_record_overdue_days,
                $item->is_recorded ? '正确' : '错误',
                $this->formatDate($item->pay_due_at),
                $this->formatDate($item->pay_at),
                $item->effective_pay_overdue_days,
                $item->is_pay ? '正确' : '错误',
                $this->formatDate($item->receivable_due_at),
                $this->formatDate($item->receivable_recovered_at),
                $item->effective_receivable_cycle_days,
                $item->effective_receivable_overdue_days,
                $item->contract_headcount,
                ['piece_rate' => '保底计件', 'piece_and_shutdown' => '计件+停工补偿'][$item->pricing_mode] ?? $item->pricing_mode,
                $item->piece_rate_per_day,
                $item->shutdown_compensation_per_hour,
                $item->monthly_work_days,
                $item->estimated_output,
                $item->actual_output,
                $item->electricity_collection_threshold,
                $item->actual_electricity_fee,
                $item->actual_output_per_capita,
                $this->formatDate($item->guarantee_due_at),
                $item->guarantee_receivable_amount,
                $this->formatDate($item->guarantee_received_at),
                $item->guarantee_received_amount,
                $item->effective_guarantee_overdue_days,
                $item->guarantee_unreceived_amount,
                $item->cooperation_volume,
                $item->deviation_rate === null ? null : $item->deviation_rate / 100,
                $item->score,
                $item->rank ? $item->rank . '级' : '',
            ], null, "A{$row}");
            $row++;
        }

        $lastRow = max(2, $row - 1);
        $sheet->freezePane('D3');
        $sheet->setAutoFilter("A2:AI{$lastRow}");
        $sheet->getStyle('A1:AI2')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:AI1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('163A5F');
        $sheet->getStyle('A2:AI2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('2E74B5');
        $sheet->getStyle("A1:AI{$lastRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setRGB('D0D5DD');
        $sheet->getStyle("A1:AI{$lastRow}")->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A1:AI2')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setWrapText(true);
        $sheet->getStyle("R3:AE{$lastRow}")->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle("AG3:AG{$lastRow}")->getNumberFormat()->setFormatCode('0.00%');
        $sheet->getDefaultRowDimension()->setRowHeight(22);
        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->getRowDimension(2)->setRowHeight(42);

        for ($index = 1; $index <= 35; $index++) {
            $column = Coordinate::stringFromColumnIndex($index);
            $sheet->getColumnDimension($column)->setWidth(
                in_array($column, ['B', 'C', 'Q', 'R', 'S', 'W'], true) ? 20 : 13
            );
        }

        $fileName = '基础数据_新版_' . now()->format('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function importSpreadsheet(string $path, ?string $fallbackYearMonth, bool $replace): array
    {
        $reader = $this->makeReader($path);
        $spreadsheet = $reader->load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);
        $headerRow = $this->detectHeaderRow($rows);
        $headerMap = $this->buildHeaderMap($rows[$headerRow] ?? []);
        $currentPlantId = null;
        $records = [];
        $warnings = [];
        $inserted = 0;
        $skipped = 0;
        $importedYearMonths = [];

        if ($replace && $fallbackYearMonth) {
            ProjectPlant::where('year_month', $fallbackYearMonth)->delete();
        }

        foreach ($rows as $index => $row) {
            if ($index <= $headerRow) {
                continue;
            }

            if ($this->isEmptyRow($row)) {
                continue;
            }

            $values = $this->normalizeRow($row, $headerMap);
            $sectionName = $this->detectSectionName($values);
            if ($sectionName) {
                $currentPlantId = $this->resolveOrCreatePlantId($sectionName);
                continue;
            }

            $plantId = $this->resolveOrCreatePlantId($values['plant_id'] ?? null)
                ?? $currentPlantId
                ?? $this->resolveOrCreatePlantId($values['plant_name'] ?? null);
            $projectId = $this->resolveOrCreateProjectId($values['project_id'] ?? null, $values['project_name'] ?? null);
            $yearMonth = $this->normalizeYearMonth($values['year_month'] ?? null) ?? $fallbackYearMonth;

            if (!$plantId || !$projectId || !$yearMonth) {
                $warnings[] = sprintf('第 %d 行缺少工厂、项目或年月，已跳过。', $index);
                $skipped++;
                continue;
            }

            $record = [
                'year_month' => $yearMonth,
                'plant_id' => $plantId,
                'project_id' => $projectId,
                'record_at' => $this->parseFlexibleDateTime($values['record_at'] ?? null, $yearMonth),
                'record_day' => $this->parseInteger($values['record_day'] ?? null),
                'is_recorded' => $this->parseBoolean($values['is_recorded'] ?? null),
                'pay_at' => $this->parseFlexibleDateTime($values['pay_at'] ?? null, $yearMonth),
                'pay_day' => $this->parseInteger($values['pay_day'] ?? null),
                'is_pay' => $this->parseBoolean($values['is_pay'] ?? null),
                'loan_at' => $this->parseFlexibleDateTime($values['loan_at'] ?? null, $yearMonth),
                'loan_day' => $this->parseInteger($values['loan_day'] ?? null),
                'origin_money' => $this->parseDecimal($values['origin_money'] ?? null),
                'actual_money' => $this->parseDecimal($values['actual_money'] ?? null),
                'cooperation_volume' => $this->parseInteger($values['cooperation_volume'] ?? null),
                'created_at' => now()->toDateTimeString(),
                'updated_at' => now()->toDateTimeString(),
            ];
            $importedYearMonths[$yearMonth] = true;

            if (!$record['record_at'] || !$record['pay_at'] || !$record['loan_at']) {
                $warnings[] = sprintf('第 %d 行日期字段不完整，已跳过。', $index);
                $skipped++;
                continue;
            }

            if ($replace) {
                $records[] = $record;
            } else {
                ProjectPlant::updateOrCreate(
                    [
                        'year_month' => $record['year_month'],
                        'plant_id' => $record['plant_id'],
                        'project_id' => $record['project_id'],
                    ],
                    $record
                );
                $inserted++;
            }
        }

        if ($replace && !empty($records)) {
            foreach (array_chunk($records, 500) as $chunk) {
                ProjectPlant::upsert(
                    $chunk,
                    ['year_month', 'plant_id', 'project_id'],
                    [
                        'record_at',
                        'record_day',
                        'is_recorded',
                        'pay_at',
                        'pay_day',
                        'is_pay',
                        'loan_at',
                        'loan_day',
                        'origin_money',
                        'actual_money',
                        'cooperation_volume',
                        'updated_at',
                    ]
                );
            }

            $inserted = count($records);
        }

        return [
            'inserted' => $inserted,
            'skipped' => $skipped,
            'warnings' => $warnings,
            'year_month' => count($importedYearMonths) === 1 ? array_key_first($importedYearMonths) : ($fallbackYearMonth ?: null),
        ];
    }

    public function a(Request $request)
    {
        $year = $request->input('year', date('Y'));
        $plants = Plant::pluck('name', 'id')->all();
        $projects = Project::pluck('name', 'id')->all();
        $results = $this->recordsQuery(['year' => $year])
            ->orderBy('plant_id')
            ->orderBy('project_id')
            ->orderBy('year_month')
            ->get();

        $data = [];
        $index = 1;

        foreach ($results->groupBy('plant_id') as $plantId => $result) {
            foreach ($result->groupBy('project_id') as $projectId => $row) {
                $ratings = array_fill(0, 12, '');
                $scores = array_fill(0, 12, null);

                foreach ($row as $item) {
                    if (!$item->hasAssessmentData()) {
                        continue;
                    }

                    $month = (int) substr($item->year_month, 5, 2);
                    $score = $item->calculateScore();
                    $ratings[$month - 1] = ProjectPlant::rankFromScore($score);
                    $scores[$month - 1] = $score;
                }

                $ratingStats = array_count_values($ratings)['A'] ?? 0;
                if ($ratingStats >= 4) {
                    $data[$index] = [
                        'id' => $index,
                        'plant_name' => $plants[$plantId] ?? '',
                        'project_name' => $projects[$projectId] ?? '',
                        'ratings' => $ratings,
                        'rating_stats' => $ratingStats,
                        'scores' => $scores,
                        'remark' => '',
                    ];
                    $index++;
                }
            }
        }

        return view('data.a', compact('data', 'year'));
    }

    public function d(Request $request)
    {
        $year = $request->input('year', date('Y'));
        $plants = Plant::pluck('name', 'id')->all();
        $projects = Project::pluck('name', 'id')->all();
        $results = $this->recordsQuery(['year' => $year])
            ->orderBy('plant_id')
            ->orderBy('project_id')
            ->orderBy('year_month')
            ->get();

        $data = [];
        $index = 1;

        foreach ($results->groupBy('plant_id') as $plantId => $result) {
            foreach ($result->groupBy('project_id') as $projectId => $row) {
                $ratings = array_fill(0, 12, '');
                $scores = array_fill(0, 12, null);

                foreach ($row as $item) {
                    if (!$item->hasAssessmentData()) {
                        continue;
                    }

                    $month = (int) substr($item->year_month, 5, 2);
                    $score = $item->calculateScore();
                    $ratings[$month - 1] = ProjectPlant::rankFromScore($score);
                    $scores[$month - 1] = $score;
                }

                $ratingStats = array_count_values($ratings)['D'] ?? 0;
                if ($ratingStats > 0) {
                    $data[$index] = [
                        'id' => $index,
                        'plant_name' => $plants[$plantId] ?? '',
                        'project_name' => $projects[$projectId] ?? '',
                        'ratings' => $ratings,
                        'rating_stats' => $ratingStats,
                        'scores' => $scores,
                        'remark' => '',
                    ];
                    $index++;
                }
            }
        }

        return view('data.d', compact('data', 'year'));
    }

    public function stat(Request $request)
    {
        $year = $request->input('year', date('Y'));
        $plants = Plant::pluck('name', 'id')->all();
        $projects = Project::pluck('name', 'id')->all();
        $results = $this->recordsQuery(['year' => $year])
            ->orderBy('plant_id')
            ->orderBy('project_id')
            ->orderBy('year_month')
            ->get();

        $data = [];
        $index = 1;
        $summary = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'total' => 0];
        $monthSummary = array_fill(0, 12, ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0]);
        $activeMonths = array_fill(0, 12, false);

        foreach ($results->groupBy('plant_id') as $plantId => $result) {
            $cur = [];
            foreach ($result->groupBy('project_id') as $projectId => $row) {
                $ratings = array_fill(0, 12, '');
                $ratingStat = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0];
                $scores = array_fill(0, 12, null);

                foreach ($row as $item) {
                    if (!$item->hasAssessmentData()) {
                        continue;
                    }

                    $month = (int) substr($item->year_month, 5, 2);
                    $score = $item->calculateScore();
                    $rank = ProjectPlant::rankFromScore($score);
                    $ratings[$month - 1] = $rank;
                    $activeMonths[$month - 1] = true;
                    if (array_key_exists($rank, $ratingStat)) {
                        $ratingStat[$rank]++;
                    }
                    if (isset($monthSummary[$month - 1][$rank])) {
                        $monthSummary[$month - 1][$rank]++;
                    }
                    $scores[$month - 1] = $score;
                }

                $validScores = array_values(array_filter($scores, fn ($score) => $score !== null));
                if (count($validScores) === 0) {
                    continue;
                }

                $avgScore = round(array_sum($validScores) / count($validScores), 2);
                $avgRank = ProjectPlant::rankFromScore((int) round($avgScore));
                $cur[$projectId] = [
                    'id' => $index,
                    'project_name' => $projects[$projectId] ?? '',
                    'ratings' => $ratings,
                    'rating_stat' => $ratingStat,
                    'scores' => $scores,
                    'avg_score' => $avgScore,
                    'avg_rank' => $avgRank,
                ];
                $summary['total']++;
                if (isset($summary[$avgRank])) {
                    $summary[$avgRank]++;
                }
                $index++;
            }
            $data[$plants[$plantId] ?? ''] = $cur;
        }

        $activeMonths = array_keys(array_filter($activeMonths));

        return view('data.stat', compact('data', 'year', 'summary', 'monthSummary', 'activeMonths'));
    }

    private function filters(Request $request): array
    {
        return [
            'year_month' => $request->input('year_month'),
            'plant_id' => $request->input('plant_id'),
            'project_id' => $request->input('project_id'),
            'year' => $request->input('year', date('Y')),
        ];
    }

    private function recordsQuery(array $filters)
    {
        $query = ProjectPlant::query();

        if (!empty($filters['year_month'])) {
            $query->where('year_month', $filters['year_month']);
        } elseif (!empty($filters['year'])) {
            $query->where('year_month', 'like', $filters['year'] . '%');
        }

        if (!empty($filters['plant_id'])) {
            $query->where('plant_id', $filters['plant_id']);
        }

        if (!empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }

        return $query;
    }

    private function makeReader(string $path): IReader
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (in_array($extension, ['csv', 'txt'], true)) {
            $reader = new Csv();
            $reader->setInputEncoding('UTF-8');
            $reader->setDelimiter(',');
            $reader->setEnclosure('"');
            $reader->setSheetIndex(0);

            return $reader;
        }

        return IOFactory::createReaderForFile($path);
    }

    private function detectHeaderRow(array $rows): int
    {
        foreach ($rows as $index => $row) {
            $normalized = array_map(fn ($value) => $this->normalizeCell($value), $row);
            $joined = implode('|', $normalized);
            if (str_contains($joined, '客户名称') || str_contains($joined, 'project_id') || str_contains($joined, 'year_month')) {
                return (int) $index;
            }
        }

        return 1;
    }

    private function buildHeaderMap(array $headerRow): array
    {
        $headerMap = [];
        $maps = array_merge_recursive(self::IMPORT_HEADER_MAP, self::CLEAN_IMPORT_HEADER_MAP);
        foreach ($headerRow as $column => $header) {
            $normalized = $this->normalizeCell($header);
            if ($normalized === '') {
                continue;
            }

            foreach ($maps as $field => $aliases) {
                foreach ($aliases as $alias) {
                    if ($normalized === $this->normalizeCell($alias)) {
                        $headerMap[$column] = $field;
                        break 2;
                    }
                }
            }
        }

        return $headerMap;
    }

    private function normalizeRow(array $row, array $headerMap): array
    {
        $values = [];
        foreach ($row as $column => $value) {
            $field = $headerMap[$column] ?? null;
            if ($field) {
                $values[$field] = is_string($value) ? trim($value) : $value;
            }
        }

        return $values;
    }

    private function detectSectionName(array $values): ?string
    {
        $nonEmpty = array_filter($values, fn ($value) => $this->normalizeCell($value) !== '');
        if (count($nonEmpty) !== 1) {
            return null;
        }

        $candidate = trim((string) array_values($nonEmpty)[0]);
        if ($candidate === '') {
            return null;
        }

        if (preg_match('/^[一二三四五六七八九十]+厂$/u', $candidate)) {
            return $candidate;
        }

        if (preg_match('/^\d+厂$/u', $candidate)) {
            return $candidate;
        }

        return null;
    }

    private function resolvePlantId(?string $value): ?int
    {
        $normalized = $this->normalizeCell($value);
        if ($normalized === '') {
            return null;
        }

        if (is_numeric($normalized)) {
            $plant = Plant::find((int) $normalized);
            if ($plant) {
                return $plant->id;
            }
        }

        $plant = Plant::query()
            ->where('name', $normalized)
            ->orWhere('desc', $normalized)
            ->first();

        return $plant?->id;
    }

    private function resolveOrCreatePlantId(?string $value): ?int
    {
        $normalized = $this->normalizeCell($value);
        if ($normalized === '') {
            return null;
        }

        $plantId = $this->resolvePlantId($normalized);
        if ($plantId) {
            return $plantId;
        }

        if (is_numeric($normalized)) {
            return null;
        }

        return Plant::create([
            'name' => $normalized,
            'desc' => $normalized,
            'amount' => 0,
        ])->id;
    }

    private function resolveOrCreateProjectId($projectId, ?string $projectName): ?int
    {
        if (is_numeric($projectId)) {
            $project = Project::find((int) $projectId);
            if ($project) {
                return $project->id;
            }
        }

        $normalized = $this->spreadsheetValueParser->cell($projectName);
        if ($normalized === '') {
            return null;
        }

        $project = Project::query()
            ->where('name', $normalized)
            ->orWhere('desc', $normalized)
            ->first();

        if ($project) {
            return $project->id;
        }

        return Project::create([
            'name' => $normalized,
            'desc' => $normalized,
            'budget' => 0,
            'actual_cost' => 0,
        ])->id;
    }

    private function parseFlexibleDateTime($value, ?string $yearMonth = null): ?string
    {
        $normalized = $this->normalizeCell($value);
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

    private function normalizeYearMonth($value): ?string
    {
        $normalized = $this->normalizeCell($value);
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

    private function parseInteger($value): int
    {
        $normalized = $this->normalizeCell($value);
        if ($normalized === '' || !is_numeric($normalized)) {
            return 0;
        }

        return (int) $normalized;
    }

    private function parseNullableInteger($value): ?int
    {
        $normalized = $this->normalizeCell($value);
        if ($normalized === '' || !is_numeric($normalized)) {
            return null;
        }

        return max(0, (int) $normalized);
    }

    private function parseDecimal($value): float
    {
        $normalized = str_replace([',', '￥', '元'], '', $this->normalizeCell($value));
        if ($normalized === '' || !is_numeric($normalized)) {
            return 0;
        }

        return (float) $normalized;
    }

    private function parseNullableDecimal($value): ?float
    {
        $normalized = preg_replace('/[,\s%￥]/u', '', $this->normalizeCell($value)) ?? '';
        if ($normalized === '' || !is_numeric($normalized)) {
            return null;
        }

        return max(0, (float) $normalized);
    }

    private function parseFlexibleDate($value): ?string
    {
        $dateTime = $this->parseFlexibleDateTime($value);

        return $dateTime ? Carbon::parse($dateTime)->format('Y-m-d') : null;
    }

    private function hasImportValue(array $values, string $field): bool
    {
        return array_key_exists($field, $values) && $this->normalizeCell($values[$field]) !== '';
    }

    private function parseBoolean($value): bool
    {
        $normalized = mb_strtolower($this->normalizeCell($value));
        return in_array($normalized, ['1', 'true', 'yes', 'y', '是', '正确', '对'], true);
    }

    private function normalizeCell($value): string
    {
        $text = trim((string) $value);

        return preg_replace('/^\xEF\xBB\xBF/u', '', $text) ?? $text;
    }

    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if ($this->normalizeCell($value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function decorateUsingModel(ProjectPlant $item): ProjectPlant
    {
        return $item;
    }

    private function recordPayload(array $data, int $projectId, Request $request): array
    {
        $payload = [
            'year_month' => $data['year_month'], 'plant_id' => $data['plant_id'], 'project_id' => $projectId,
            'record_at' => $this->parseDateTime($data['record_at']), 'record_day' => $data['record_day'] ?? 0,
            'is_recorded' => (bool) ($data['is_recorded'] ?? false),
            'pay_at' => $this->parseNullableDateTime($data['pay_at'] ?? null), 'pay_day' => $data['pay_day'] ?? 0,
            'is_pay' => (bool) ($data['is_pay'] ?? false),
            'loan_at' => $this->parseNullableDateTime($data['loan_at'] ?? null), 'loan_day' => $data['loan_day'] ?? 0,
            'origin_money' => $data['origin_money'] ?? 0, 'actual_money' => $data['actual_money'] ?? 0,
            'cooperation_volume' => $data['cooperation_volume'] ?? 0,
        ];
        if (!$this->usesNewBasicData($data['year_month'])) return $payload;
        return array_merge($payload, [
            'record_due_at' => $data['record_due_at'] ?? null, 'record_day_manual' => $request->filled('record_day'),
            'pay_due_at' => $data['pay_due_at'] ?? null, 'pay_day_manual' => $request->filled('pay_day'),
            'receivable_entry_at' => $data['receivable_entry_at'] ?? null,
            'receivable_due_at' => $data['receivable_due_at'] ?? null,
            'receivable_recovered_at' => $data['receivable_recovered_at'] ?? null,
            'receivable_cycle_days' => $data['receivable_cycle_days'] ?? null,
            'receivable_cycle_days_manual' => $request->filled('receivable_cycle_days'),
            'receivable_overdue_days' => $data['receivable_overdue_days'] ?? null,
            'receivable_overdue_days_manual' => $request->filled('receivable_overdue_days'),
            'contract_headcount' => $data['contract_headcount'] ?? null, 'pricing_mode' => $data['pricing_mode'] ?? null,
            'piece_rate_per_day' => $data['piece_rate_per_day'] ?? null,
            'shutdown_compensation_per_hour' => $data['shutdown_compensation_per_hour'] ?? null,
            'monthly_work_days' => $data['monthly_work_days'] ?? null, 'estimated_output' => $data['estimated_output'] ?? null,
            'actual_output' => $data['actual_output'] ?? null,
            'electricity_collection_threshold' => $data['electricity_collection_threshold'] ?? null,
            'actual_electricity_fee' => $data['actual_electricity_fee'] ?? null,
            'guarantee_due_at' => $data['guarantee_due_at'] ?? null,
            'guarantee_receivable_amount' => $data['guarantee_receivable_amount'] ?? null,
            'guarantee_received_at' => $data['guarantee_received_at'] ?? null,
            'guarantee_received_amount' => $data['guarantee_received_amount'] ?? null,
            'guarantee_overdue_days' => $data['guarantee_overdue_days'] ?? null,
            'guarantee_overdue_days_manual' => $request->filled('guarantee_overdue_days'),
        ]);
    }

    private function usesNewBasicData(?string $yearMonth): bool
    {
        return BasicDataSchema::isNewPeriod($yearMonth);
    }

    private function parseDateTime(string $value): string
    {
        return Carbon::parse($value)->format('Y-m-d H:i:s');
    }

    private function parseNullableDateTime(?string $value): ?string
    {
        if (!$value) {
            return null;
        }

        return Carbon::parse($value)->format('Y-m-d H:i:s');
    }

    private function formatDateTime($value): string
    {
        if (!$value) {
            return '';
        }

        return Carbon::parse($value)->format('Y-m-d H:i:s');
    }

    private function formatDate($value): string
    {
        if (!$value) {
            return '';
        }

        return Carbon::parse($value)->format('Y-m-d');
    }
}
