<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DeviationChartTest extends TestCase
{
    use RefreshDatabase;

    public function test_by_plant_chart_returns_january_to_selected_month_with_dual_metrics(): void
    {
        $user = User::factory()->create();
        [$plantId, $projectOne, $projectTwo] = $this->createMasterData();
        $this->insertOutput($plantId, $projectOne, '2026-01', 100000, 110000);
        $this->insertOutput($plantId, $projectOne, '2026-03', 100000, 90000);
        $this->insertOutput($plantId, $projectTwo, '2026-02', 200000, 240000);

        $response = $this->actingAs($user)->getJson(route('charts.deviation.data', [
            'mode' => 'plant',
            'year' => 2026,
            'end_month' => 3,
            'plant_id' => $plantId,
        ]));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.months', ['2026-01', '2026-02', '2026-03'])
            ->assertJsonCount(2, 'data.entities');

        $entities = collect($response->json('data.entities'))->keyBy('name');
        $this->assertSame([10, null, -10], $entities['客户甲']['deviation']);
        $this->assertSame([110000, null, 90000], $entities['客户甲']['actual_output']);
        $this->assertSame([null, 20, null], $entities['客户乙']['deviation']);
    }

    public function test_deviation_analysis_rejects_pre_2026_years(): void
    {
        $user = User::factory()->create();
        [$plantId] = $this->createMasterData();

        $this->actingAs($user)->getJson(route('charts.deviation.data', [
            'mode' => 'plant',
            'year' => 2025,
            'end_month' => 12,
            'plant_id' => $plantId,
        ]))->assertUnprocessable();
    }

    public function test_by_project_chart_compares_the_same_customer_across_plants(): void
    {
        $user = User::factory()->create();
        [$plantOne, $projectOne] = $this->createMasterData();
        $plantTwo = $this->createPlant('二厂');
        $this->insertOutput($plantOne, $projectOne, '2026-01', 100000, 110000);
        $this->insertOutput($plantTwo, $projectOne, '2026-02', 100000, 95000);

        $response = $this->actingAs($user)->getJson(route('charts.deviation.data', [
            'mode' => 'project',
            'year' => 2026,
            'end_month' => 2,
            'project_id' => $projectOne,
        ]));

        $response->assertOk()
            ->assertJsonPath('data.months', ['2026-01', '2026-02'])
            ->assertJsonCount(2, 'data.entities');

        $entities = collect($response->json('data.entities'))->keyBy('name');
        $this->assertSame([10, null], $entities['一厂']['deviation']);
        $this->assertSame([null, -5], $entities['二厂']['deviation']);
    }

    public function test_by_project_chart_rejects_customer_with_only_one_plant(): void
    {
        $user = User::factory()->create();
        [$plantId, $projectId] = $this->createMasterData();
        $this->insertOutput($plantId, $projectId, '2026-01', 100000, 110000);

        $this->actingAs($user)->getJson(route('charts.deviation.data', [
            'mode' => 'project',
            'year' => 2026,
            'end_month' => 1,
            'project_id' => $projectId,
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('project_id');
    }

    public function test_both_chart_modes_export_xlsx_details(): void
    {
        $user = User::factory()->create();
        [$plantId, $projectId] = $this->createMasterData();
        $this->insertOutput($plantId, $projectId, '2026-01', 100000, 110000);
        $secondPlantId = $this->createPlant('二厂');
        $this->insertOutput($secondPlantId, $projectId, '2026-01', 100000, 90000);

        foreach ([
            ['mode' => 'plant', 'plant_id' => $plantId],
            ['mode' => 'project', 'project_id' => $projectId],
        ] as $scope) {
            $response = $this->actingAs($user)->get(route('charts.deviation.export', array_merge([
                'year' => 2026,
                'end_month' => 1,
            ], $scope)));

            $response->assertOk()
                ->assertHeader(
                    'content-type',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                );
            $this->assertStringStartsWith('PK', $response->streamedContent());
        }
    }

    private function createMasterData(): array
    {
        $now = now()->toDateTimeString();
        $plantId = $this->createPlant('一厂');
        $projectOne = (int) DB::table('projects')->insertGetId([
            'name' => '客户甲',
            'desc' => '客户甲',
            'budget' => 0,
            'actual_cost' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $projectTwo = (int) DB::table('projects')->insertGetId([
            'name' => '客户乙',
            'desc' => '客户乙',
            'budget' => 0,
            'actual_cost' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [$plantId, $projectOne, $projectTwo];
    }

    private function createPlant(string $name): int
    {
        $now = now()->toDateTimeString();

        return (int) DB::table('plants')->insertGetId([
            'name' => $name,
            'desc' => $name,
            'amount' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function insertOutput(
        int $plantId,
        int $projectId,
        string $yearMonth,
        float $estimated,
        float $actual
    ): void {
        $now = now()->toDateTimeString();
        DB::table('project_plant')->insert([
            'year_month' => $yearMonth,
            'plant_id' => $plantId,
            'project_id' => $projectId,
            'record_at' => "{$yearMonth}-01 00:00:00",
            'record_day' => 0,
            'is_recorded' => false,
            'pay_at' => null,
            'pay_day' => 0,
            'is_pay' => false,
            'loan_at' => null,
            'loan_day' => 0,
            'origin_money' => 0,
            'actual_money' => 0,
            'cooperation_volume' => 0,
            'estimated_output' => $estimated,
            'actual_output' => $actual,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
