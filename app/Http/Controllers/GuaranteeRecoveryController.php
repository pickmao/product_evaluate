<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use App\Models\Project;
use App\Services\GuaranteeRecoveryQuery;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuaranteeRecoveryController extends Controller
{
    public function __construct(private readonly GuaranteeRecoveryQuery $guarantees)
    {
    }

    public function reminders(Request $request): View
    {
        $allRecords = $this->guarantees->reminders();
        $records = $allRecords;
        $status = $request->string('status')->toString();

        if (in_array($status, ['due_soon', 'overdue'], true)) {
            $records = $records->where('reminder_status', $status)->values();
        }

        return view('guarantees.reminders', [
            'records' => $this->paginate($records, $request),
            'status' => $status,
            'counts' => [
                'due_soon' => $allRecords->where('reminder_status', 'due_soon')->count(),
                'overdue' => $allRecords->where('reminder_status', 'overdue')->count(),
            ],
        ]);
    }

    public function summary(Request $request): View
    {
        [$records, $filters] = $this->summaryRecords($request);

        return view('guarantees.summary', [
            'records' => $this->paginate($records, $request),
            'filters' => $filters,
            'plants' => Plant::orderBy('name')->get(['id', 'name']),
            'projects' => Project::orderBy('name')->get(['id', 'name']),
            'summary' => [
                'count' => $records->count(),
                'receivable_amount' => $records->sum(fn ($record) => (float) ($record->guarantee_receivable_amount ?? 0)),
                'received_amount' => $records->sum(fn ($record) => (float) ($record->guarantee_received_amount ?? 0)),
                'average_days' => $records->isEmpty() ? 0 : round($records->avg('calculated_overdue_days'), 1),
                'maximum_days' => (int) ($records->max('calculated_overdue_days') ?? 0),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$records, $filters] = $this->summaryRecords($request);
        $filename = sprintf('履约保证金超期回收汇总-%s.csv', $filters['year']);

        return response()->streamDownload(function () use ($records) {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['项目名称', '厂别', '应收期限', '应收金额', '实收日期', '实收金额', '超期天数']);

            foreach ($records as $record) {
                fputcsv($output, [
                    $record->project?->name,
                    $record->plant?->name,
                    $record->guarantee_due_at?->format('Y-m-d'),
                    $record->guarantee_receivable_amount,
                    $record->guarantee_received_at?->format('Y-m-d'),
                    $record->guarantee_received_amount,
                    $record->calculated_overdue_days,
                ]);
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function summaryRecords(Request $request): array
    {
        $filters = $request->validate([
            'year' => ['nullable', 'digits:4'],
            'plant_id' => ['nullable', 'integer', 'exists:plants,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'min_days' => ['nullable', 'integer', 'min:1'],
            'max_days' => ['nullable', 'integer', 'min:1'],
        ]);
        $filters['year'] = $filters['year'] ?? now()->format('Y');

        $query = $this->guarantees->overdueRecovered()
            ->whereYear('pp.guarantee_due_at', $filters['year'])
            ->with(['plant:id,name', 'project:id,name'])
            ->orderBy('pp.guarantee_due_at');

        if (!empty($filters['plant_id'])) {
            $query->where('pp.plant_id', $filters['plant_id']);
        }
        if (!empty($filters['project_id'])) {
            $query->where('pp.project_id', $filters['project_id']);
        }

        $records = $query->get()->map(function ($record) {
            $record->setAttribute(
                'calculated_overdue_days',
                $record->guarantee_due_at->diffInDays($record->guarantee_received_at)
            );

            return $record;
        });

        if (!empty($filters['min_days'])) {
            $records = $records->where('calculated_overdue_days', '>=', (int) $filters['min_days']);
        }
        if (!empty($filters['max_days'])) {
            $records = $records->where('calculated_overdue_days', '<=', (int) $filters['max_days']);
        }

        return [$records->values(), $filters];
    }

    private function paginate(Collection $records, Request $request, int $perPage = 20): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $records->forPage($page, $perPage)->values(),
            $records->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }
}
