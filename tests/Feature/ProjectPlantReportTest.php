<?php

namespace Tests\Feature;

use App\Models\Plant;
use App\Models\Project;
use App\Models\ProjectPlant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectPlantReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_rank_reports_and_summary_keep_their_existing_contract(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['name' => '测试工厂', 'desc' => '', 'amount' => 0]);
        $aProject = Project::create(['name' => 'A级客户', 'desc' => '']);
        $dProject = Project::create(['name' => 'D级客户', 'desc' => '']);

        foreach (range(1, 4) as $month) {
            ProjectPlant::create($this->aRecord(
                $plant->id,
                $aProject->id,
                sprintf('2026-%02d', $month)
            ));
        }

        ProjectPlant::create([
            'plant_id' => $plant->id,
            'project_id' => $dProject->id,
            'year_month' => '2026-01',
            'record_at' => '2026-01-31',
            'record_day' => 0,
            'is_recorded' => true,
            'pay_day' => 0,
            'is_pay' => false,
            'loan_day' => 0,
            'origin_money' => 0,
            'actual_money' => 0,
            'cooperation_volume' => 0,
        ]);

        $this->actingAs($user)
            ->get(route('data.a', ['year' => '2026']))
            ->assertOk()
            ->assertViewIs('data.a')
            ->assertViewHas('data', fn (array $data) => count($data) === 1
                && reset($data)['project_name'] === 'A级客户'
                && reset($data)['rating_stats'] === 4);

        $this->actingAs($user)
            ->get(route('data.d', ['year' => '2026']))
            ->assertOk()
            ->assertViewIs('data.d')
            ->assertViewHas('data', fn (array $data) => count($data) === 1
                && reset($data)['project_name'] === 'D级客户'
                && reset($data)['rating_stats'] === 1);

        $this->actingAs($user)
            ->get(route('data.stat', ['year' => '2026']))
            ->assertOk()
            ->assertViewIs('data.stat')
            ->assertViewHas('summary', fn (array $summary) => $summary === [
                'A' => 1,
                'B' => 0,
                'C' => 0,
                'D' => 1,
                'total' => 2,
            ]);
    }

    private function aRecord(int $plantId, int $projectId, string $yearMonth): array
    {
        return [
            'plant_id' => $plantId,
            'project_id' => $projectId,
            'year_month' => $yearMonth,
            'record_at' => $yearMonth . '-20',
            'record_day' => 0,
            'is_recorded' => true,
            'pay_at' => $yearMonth . '-25',
            'pay_day' => 0,
            'is_pay' => true,
            'loan_day' => 0,
            'origin_money' => 0,
            'actual_money' => 0,
            'receivable_recovered_at' => $yearMonth . '-25',
            'guarantee_receivable_amount' => 100,
            'guarantee_received_amount' => 100,
            'cooperation_volume' => 120,
        ];
    }
}
