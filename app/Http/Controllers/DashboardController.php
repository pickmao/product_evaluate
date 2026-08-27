<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use App\Models\Project;
use App\Models\ProjectPlant;
use App\Services\GuaranteeRecoveryQuery;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly GuaranteeRecoveryQuery $guarantees)
    {
    }

    public function __invoke(): View
    {
        $periods = ProjectPlant::query()
            ->select('year_month')
            ->distinct()
            ->pluck('year_month');

        $guaranteeReminders = $this->guarantees->reminders();

        return view('home', [
            'dashboardStats' => [
                'plants' => Plant::count(),
                'projects' => Project::count(),
                'records' => ProjectPlant::count(),
                'latest_period' => $periods->max(),
                'active_years' => $periods
                    ->map(fn (string $yearMonth) => substr($yearMonth, 0, 4))
                    ->unique()
                    ->count(),
            ],
            'guaranteeReminderCounts' => [
                'due_soon' => $guaranteeReminders->where('reminder_status', 'due_soon')->count(),
                'overdue' => $guaranteeReminders->where('reminder_status', 'overdue')->count(),
            ],
        ]);
    }
}
