<?php

namespace App\Services;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NewBasicDataExporter
{
    public function download($records): StreamedResponse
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
        $sheet->getStyle("A1:AI{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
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

    private function formatDate($value): string
    {
        return $value ? Carbon::parse($value)->format('Y-m-d') : '';
    }
}
