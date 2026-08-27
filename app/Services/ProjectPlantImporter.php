<?php

namespace App\Services;

use App\Models\Plant;
use App\Models\Project;
use App\Models\ProjectPlant;
use App\Support\BasicDataSchema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Reader\IReader;

class ProjectPlantImporter
{
    private const IMPORT_HEADER_MAP = [
        'year_month' => ['year_month', '年月', '月份', '日期', '年/月'],
        'plant_id' => ['plant_id', '分厂id', '工厂编号'],
        'plant_name' => ['plant_name', '分厂名称', '分厂', '工厂', '厂区'],
        'project_id' => ['project_id', '客户id', '项目id'],
        'project_name' => ['project_name', '客户名称', '项目名称', '客户', '项目'],
        'record_at' => ['record_at', '备案表提交日期', '备案表实际提交日期', '备案日期', '备案表日期'],
        'record_due_at' => ['record_due_at', '备案表应到日期', '备案表到期日期'],
        'record_day' => ['record_day', '备案表超期天数', '备案天数', '超期天数'],
        'is_recorded' => ['is_recorded', '备案表是否正确', '备案结果'],
        'pay_at' => ['pay_at', '结算凭证提交日期', '结算凭证实际提交日期', '结算凭证日期', '结算日期'],
        'pay_due_at' => ['pay_due_at', '结算凭证应到日期', '结算凭证到期日期'],
        'pay_day' => ['pay_day', '结算凭证超期天数', '结算天数'],
        'is_pay' => ['is_pay', '结算凭证是否正确', '结算结果'],
        'loan_at' => ['loan_at', '贷款回收日期', '回收日期'],
        'loan_day' => ['loan_day', '贷款回收天数', '回收天数'],
        'receivable_entry_at' => ['receivable_entry_at', '应收账款入账日期', '入账日期'],
        'receivable_due_at' => ['receivable_due_at', '应收账款到期日期', '到期日期'],
        'receivable_recovered_at' => ['receivable_recovered_at', '应收账款回收日期', '回收日期'],
        'receivable_cycle_days' => ['receivable_cycle_days', '回收周期天数'],
        'receivable_overdue_days' => ['receivable_overdue_days', '应收账款超期天数'],
        'origin_money' => ['origin_money', '应收', '应收保证金'],
        'actual_money' => ['actual_money', '实收', '实收保证金'],
        'cooperation_volume' => ['cooperation_volume', '合作规模', '规模'],
        'contract_headcount' => ['contract_headcount', '合同人数'],
        'pricing_mode' => ['pricing_mode', '计价方式'],
        'piece_rate_per_day' => ['piece_rate_per_day', '保底计件（元/天/人）', '保底计件'],
        'shutdown_compensation_per_hour' => ['shutdown_compensation_per_hour', '停工补偿（元/小时/人）', '停工补偿'],
        'monthly_work_days' => ['monthly_work_days', '月开工天数'],
        'estimated_output' => ['estimated_output', '预估月产值'],
        'actual_output' => ['actual_output', '实际产值'],
        'electricity_collection_threshold' => ['electricity_collection_threshold', '电费收取条款', '收取条款（人均产值阈值）', '人均产值阈值'],
        'actual_electricity_fee' => ['actual_electricity_fee', '实收电费'],
        'guarantee_due_at' => ['guarantee_due_at', '履约保证金应收期限', '应收期限'],
        'guarantee_receivable_amount' => ['guarantee_receivable_amount', '履约保证金应收金额', '应收金额'],
        'guarantee_received_at' => ['guarantee_received_at', '履约保证金实收日期', '实收日期'],
        'guarantee_received_amount' => ['guarantee_received_amount', '履约保证金实收金额', '实收金额'],
        'guarantee_overdue_days' => ['guarantee_overdue_days', '履约保证金超期天数'],
        'remark' => ['remark', '备注'],
    ];

    private const CLEAN_IMPORT_HEADER_MAP = [
        'year_month' => ['年月', '月度', '日期'],
        'plant_name' => ['分厂名称', '分厂', '工厂', '厂区'],
        'project_name' => ['客户名称', '客户', '项目名称', '项目'],
        'record_due_at' => ['备案表应到日期', '备案表到期日期'],
        'record_at' => ['备案表提交日期', '备案表实际提交日期', '备案日期', '备案表日期'],
        'record_day' => ['备案表超期天数', '备案天数', '超期天数'],
        'is_recorded' => ['备案表是否正确', '备案表正确性', '备案结果'],
        'pay_due_at' => ['结算凭证应到日期', '结算凭证到期日期'],
        'pay_at' => ['结算凭证提交日期', '结算凭证实际提交日期', '结算凭证日期', '结算日期'],
        'pay_day' => ['结算凭证超期天数', '结算天数'],
        'is_pay' => ['结算凭证是否正确', '结算凭证正确性', '结算结果'],
        'receivable_entry_at' => ['应收账款入账日期', '入账日期'],
        'receivable_due_at' => ['应收账款到期日期', '到期日期'],
        'receivable_recovered_at' => ['应收账款回收日期', '回收日期'],
        'receivable_cycle_days' => ['回收周期天数'],
        'receivable_overdue_days' => ['应收账款超期天数'],
        'cooperation_volume' => ['合作规模', '规模'],
        'contract_headcount' => ['合同人数'],
        'pricing_mode' => ['计价方式'],
        'piece_rate_per_day' => ['保底计件（元/天/人）', '保底计件'],
        'shutdown_compensation_per_hour' => ['停工补偿（元/小时/人）', '停工补偿'],
        'monthly_work_days' => ['月开工天数'],
        'estimated_output' => ['预计月产值'],
        'actual_output' => ['实际产值'],
        'electricity_collection_threshold' => ['电费收取条款', '收取条款（人均产值阈值）', '人均产值阈值'],
        'actual_electricity_fee' => ['实收电费'],
        'guarantee_due_at' => ['履约保证金应收期限', '应收期限'],
        'guarantee_receivable_amount' => ['履约保证金应收金额', '应收金额'],
        'guarantee_received_at' => ['履约保证金实收日期', '实收日期'],
        'guarantee_received_amount' => ['履约保证金实收金额', '实收金额'],
        'guarantee_overdue_days' => ['履约保证金超期天数'],
    ];

    public function __construct(
        private readonly MonthlyBasicDataInheritance $inheritance,
        private readonly SpreadsheetValueParser $spreadsheetValueParser
    ) {
    }

    public function import(string $path, ?string $fallbackYearMonth, bool $replace): array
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
                $warnings[] = sprintf('Row %d is missing plant, project, or year-month and was skipped.', $index);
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

            if ($this->usesNewBasicData($yearMonth)) {
                $record = array_merge($record, [
                    'record_due_at' => $this->parseFlexibleDate($values['record_due_at'] ?? null),
                    'record_day_manual' => $this->hasImportValue($values, 'record_day'),
                    'pay_due_at' => $this->parseFlexibleDate($values['pay_due_at'] ?? null),
                    'pay_day_manual' => $this->hasImportValue($values, 'pay_day'),
                    'receivable_entry_at' => $this->parseFlexibleDate($values['receivable_entry_at'] ?? null),
                    'receivable_due_at' => $this->parseFlexibleDate($values['receivable_due_at'] ?? null),
                    'receivable_recovered_at' => $this->parseFlexibleDate($values['receivable_recovered_at'] ?? null),
                    'receivable_cycle_days' => $this->parseNullableInteger($values['receivable_cycle_days'] ?? null),
                    'receivable_cycle_days_manual' => $this->hasImportValue($values, 'receivable_cycle_days'),
                    'receivable_overdue_days' => $this->parseNullableInteger($values['receivable_overdue_days'] ?? null),
                    'receivable_overdue_days_manual' => $this->hasImportValue($values, 'receivable_overdue_days'),
                    'contract_headcount' => $this->parseNullableInteger($values['contract_headcount'] ?? null),
                    'pricing_mode' => $this->normalizePricingMode($values['pricing_mode'] ?? null),
                    'piece_rate_per_day' => $this->parseNullableDecimal($values['piece_rate_per_day'] ?? null),
                    'shutdown_compensation_per_hour' => $this->parseNullableDecimal($values['shutdown_compensation_per_hour'] ?? null),
                    'monthly_work_days' => $this->parseNullableDecimal($values['monthly_work_days'] ?? null),
                    'estimated_output' => $this->parseNullableDecimal($values['estimated_output'] ?? null),
                    'actual_output' => $this->parseNullableDecimal($values['actual_output'] ?? null),
                    'electricity_collection_threshold' => $this->parseNullableDecimal($values['electricity_collection_threshold'] ?? null),
                    'actual_electricity_fee' => $this->parseNullableDecimal($values['actual_electricity_fee'] ?? null),
                    'guarantee_due_at' => $this->parseFlexibleDate($values['guarantee_due_at'] ?? null),
                    'guarantee_receivable_amount' => $this->parseNullableDecimal($values['guarantee_receivable_amount'] ?? null),
                    'guarantee_received_at' => $this->parseFlexibleDate($values['guarantee_received_at'] ?? null),
                    'guarantee_received_amount' => $this->parseNullableDecimal($values['guarantee_received_amount'] ?? null),
                    'guarantee_overdue_days' => $this->parseNullableInteger($values['guarantee_overdue_days'] ?? null),
                    'guarantee_overdue_days_manual' => $this->hasImportValue($values, 'guarantee_overdue_days'),
                ]);
                $record = $this->inheritance->fillMissing($record, $yearMonth, $plantId, $projectId);
            }
            $importedYearMonths[$yearMonth] = true;

            $missingRequiredDates = $this->usesNewBasicData($yearMonth)
                ? !$record['record_at']
                : (!$record['record_at'] || !$record['pay_at'] || !$record['loan_at']);
            if ($missingRequiredDates) {
                $warnings[] = sprintf('Row %d has incomplete date fields and was skipped.', $index);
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
                        'record_due_at',
                        'record_day_manual',
                        'pay_due_at',
                        'pay_day_manual',
                        'receivable_entry_at',
                        'receivable_due_at',
                        'receivable_recovered_at',
                        'receivable_cycle_days',
                        'receivable_cycle_days_manual',
                        'receivable_overdue_days',
                        'receivable_overdue_days_manual',
                        'contract_headcount',
                        'pricing_mode',
                        'piece_rate_per_day',
                        'shutdown_compensation_per_hour',
                        'monthly_work_days',
                        'estimated_output',
                        'actual_output',
                        'electricity_collection_threshold',
                        'actual_electricity_fee',
                        'guarantee_due_at',
                        'guarantee_receivable_amount',
                        'guarantee_received_at',
                        'guarantee_received_amount',
                        'guarantee_overdue_days',
                        'guarantee_overdue_days_manual',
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
            if (str_contains($joined, '客户名称')
                || str_contains($joined, '项目名称')
                || (str_contains($joined, '年月') && (str_contains($joined, '客户') || str_contains($joined, '合同人数')))
                || str_contains($joined, 'project_id')
                || str_contains($joined, 'year_month')) {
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

        if (preg_match('/^[一二三四五六七八九十]+厂?/u', $candidate)) {
            return $candidate;
        }

        if (preg_match('/^\d+厂?/u', $candidate)) {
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

        $normalized = $this->normalizeCell($projectName);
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
        return $this->spreadsheetValueParser->dateTime($value, $yearMonth);
    }

    private function normalizeYearMonth($value): ?string
    {
        return $this->spreadsheetValueParser->yearMonth($value);
    }

    private function parseInteger($value): int
    {
        return $this->spreadsheetValueParser->integer($value);
    }

    private function parseNullableInteger($value): ?int
    {
        return $this->spreadsheetValueParser->nullableInteger($value);
    }

    private function parseDecimal($value): float
    {
        return $this->spreadsheetValueParser->decimal($value);
    }

    private function parseNullableDecimal($value): ?float
    {
        return $this->spreadsheetValueParser->nullableDecimal($value);
    }

    private function normalizePricingMode($value): ?string
    {
        return $this->spreadsheetValueParser->pricingMode($value);
    }

    private function parseFlexibleDate($value): ?string
    {
        return $this->spreadsheetValueParser->date($value);
    }

    private function hasImportValue(array $values, string $field): bool
    {
        return array_key_exists($field, $values) && $this->normalizeCell($values[$field]) !== '';
    }

    private function parseBoolean($value): bool
    {
        return $this->spreadsheetValueParser->boolean($value);
    }

    private function normalizeCell($value): string
    {
        return $this->spreadsheetValueParser->cell($value);
    }

    private function isEmptyRow(array $row): bool
    {
        return $this->spreadsheetValueParser->rowIsEmpty($row);
    }

    private function usesNewBasicData(?string $yearMonth): bool
    {
        return BasicDataSchema::isNewPeriod($yearMonth);
    }
}

