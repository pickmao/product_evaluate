<?php

namespace Tests\Feature;

use App\Models\Plant;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChartComparisonTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_comparison_requires_two_distinct_plants(): void
    {
        $plant = $this->createPlant('一厂');
        $project = $this->createProject('客户甲');
        $this->createProjectPlant($plant, $project, '2026-01');

        $this->getJson(route('charts.contrast', [
            'year' => 2026,
            'range_type' => 'year',
            'plant_id' => [$plant->id],
            'project_id' => $project->id,
            'chart_type' => 'line',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('plant_id');
    }

    public function test_customer_comparison_requires_a_customer_shared_by_every_selected_plant(): void
    {
        $firstPlant = $this->createPlant('一厂');
        $secondPlant = $this->createPlant('二厂');
        $project = $this->createProject('客户甲');
        $this->createProjectPlant($firstPlant, $project, '2026-01');

        $this->getJson(route('charts.contrast', [
            'year' => 2026,
            'range_type' => 'year',
            'plant_id' => [$firstPlant->id, $secondPlant->id],
            'project_id' => $project->id,
            'chart_type' => 'line',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('project_id');

        $this->createProjectPlant($secondPlant, $project, '2026-02');

        $this->getJson(route('charts.contrast', [
            'year' => 2026,
            'range_type' => 'year',
            'plant_id' => [$firstPlant->id, $secondPlant->id],
            'project_id' => $project->id,
            'chart_type' => 'line',
        ]))->assertOk();
    }

    private function createPlant(string $name): Plant
    {
        return Plant::create(['name' => $name, 'desc' => '', 'amount' => 0]);
    }

    private function createProject(string $name): Project
    {
        return Project::create([
            'name' => $name,
            'desc' => '',
            'budget' => 0,
            'actual_cost' => 0,
        ]);
    }

    private function createProjectPlant(Plant $plant, Project $project, string $yearMonth): void
    {
        DB::table('project_plant')->insert([
            'year_month' => $yearMonth,
            'plant_id' => $plant->id,
            'project_id' => $project->id,
            'record_at' => $yearMonth.'-01 00:00:00',
            'record_day' => 0,
            'is_recorded' => false,
            'pay_day' => 0,
            'is_pay' => false,
            'loan_day' => 0,
            'origin_money' => 0,
            'actual_money' => 0,
            'cooperation_volume' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
