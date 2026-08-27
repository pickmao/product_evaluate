<?php

namespace Tests\Feature;

use App\Models\Plant;
use App\Models\Project;
use App\Models\ProjectPlant;
use App\Models\User;
use App\Services\GuaranteeRecoveryQuery;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuaranteeRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_reminders_start_two_days_before_due_date_and_keep_partial_receipts_overdue(): void
    {
        Carbon::setTestNow('2026-08-08 09:00:00');
        [$plant, $project] = $this->context();

        $this->record($plant, $project, '2026-06', [
            'guarantee_due_at' => '2026-08-10',
            'guarantee_receivable_amount' => 1000,
            'guarantee_received_amount' => null,
        ]);
        $this->record($plant, $project, '2026-07', [
            'guarantee_due_at' => '2026-08-05',
            'guarantee_receivable_amount' => 1000,
            'guarantee_received_at' => '2026-08-05',
            'guarantee_received_amount' => 400,
        ]);
        $this->record($plant, $project, '2026-08', [
            'guarantee_due_at' => '2026-08-11',
            'guarantee_receivable_amount' => 1000,
            'guarantee_received_amount' => null,
        ]);

        $records = app(GuaranteeRecoveryQuery::class)->reminders();

        $this->assertCount(2, $records);
        $this->assertSame('due_soon', $records->firstWhere('year_month', '2026-06')->reminder_status);
        $this->assertSame(2, $records->firstWhere('year_month', '2026-06')->reminder_days);
        $this->assertSame('overdue', $records->firstWhere('year_month', '2026-07')->reminder_status);
        $this->assertSame(3, $records->firstWhere('year_month', '2026-07')->reminder_days);
    }

    public function test_monthly_inherited_guarantees_are_deduplicated_using_latest_month(): void
    {
        Carbon::setTestNow('2026-08-08 09:00:00');
        [$plant, $project] = $this->context();

        $this->record($plant, $project, '2026-06', [
            'guarantee_due_at' => '2026-08-05',
            'guarantee_receivable_amount' => 1000,
            'guarantee_received_amount' => null,
        ]);
        $latest = $this->record($plant, $project, '2026-07', [
            'guarantee_due_at' => '2026-08-05',
            'guarantee_receivable_amount' => 1000,
            'guarantee_received_amount' => null,
        ]);

        $records = app(GuaranteeRecoveryQuery::class)->reminders();

        $this->assertCount(1, $records);
        $this->assertSame($latest->project_plant_id, $records->first()->project_plant_id);
    }

    public function test_summary_uses_due_year_and_only_includes_late_recoveries(): void
    {
        [$plant, $project] = $this->context();

        $this->record($plant, $project, '2025-11', [
            'guarantee_due_at' => '2025-12-30',
            'guarantee_receivable_amount' => 1000,
            'guarantee_received_at' => '2026-01-05',
            'guarantee_received_amount' => 1000,
        ]);
        $latest = $this->record($plant, $project, '2025-12', [
            'guarantee_due_at' => '2025-12-30',
            'guarantee_receivable_amount' => 1000,
            'guarantee_received_at' => '2026-01-05',
            'guarantee_received_amount' => 1000,
        ]);
        $this->record($plant, $project, '2026-01', [
            'guarantee_due_at' => '2026-01-10',
            'guarantee_receivable_amount' => 500,
            'guarantee_received_at' => '2026-01-10',
            'guarantee_received_amount' => 500,
        ]);

        $records = app(GuaranteeRecoveryQuery::class)
            ->overdueRecovered()
            ->whereYear('pp.guarantee_due_at', '2025')
            ->get();

        $this->assertCount(1, $records);
        $this->assertSame($latest->project_plant_id, $records->first()->project_plant_id);

        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('guarantees.summary', ['year' => '2025']))
            ->assertOk()
            ->assertSee('超期回收汇总')
            ->assertSee('6 天');
    }

    public function test_dashboard_and_reminder_details_show_current_counts(): void
    {
        Carbon::setTestNow('2026-08-08 09:00:00');
        [$plant, $project] = $this->context();
        $this->record($plant, $project, '2026-08', [
            'guarantee_due_at' => '2026-08-10',
            'guarantee_receivable_amount' => 1000,
            'guarantee_received_amount' => null,
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('履约保证金回收提醒')
            ->assertSee('即将到期 <strong>1</strong> 条', false);

        $this->actingAs($user)
            ->get(route('guarantees.reminders'))
            ->assertOk()
            ->assertSee('还有 2 天')
            ->assertSee($project->name);
    }

    private function context(): array
    {
        return [
            Plant::create(['name' => '第一分厂', 'desc' => '', 'amount' => 0]),
            Project::create(['name' => '测试客户', 'desc' => '', 'budget' => 0, 'actual_cost' => 0]),
        ];
    }

    private function record(Plant $plant, Project $project, string $yearMonth, array $attributes): ProjectPlant
    {
        return ProjectPlant::create(array_merge([
            'year_month' => $yearMonth,
            'plant_id' => $plant->id,
            'project_id' => $project->id,
            'record_at' => $yearMonth . '-01 00:00:00',
            'record_day' => 0,
            'is_recorded' => true,
            'pay_at' => null,
            'pay_day' => 0,
            'is_pay' => true,
            'loan_at' => null,
            'loan_day' => 0,
            'origin_money' => 0,
            'actual_money' => 0,
            'cooperation_volume' => 0,
        ], $attributes));
    }
}
