<?php

namespace Tests\Feature;

use App\Models\Plant;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChartPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_chart_pages_keep_their_existing_views_and_data_contracts(): void
    {
        $customerComparison = $this->get(route('charts.index'));
        $customerComparison
            ->assertOk()
            ->assertViewIs('charts.index')
            ->assertViewHasAll(['projects', 'plants', 'projectPlantMap', 'availableYears'])
            ->assertSee('<h1 class="h3 mb-1">同一客户不同分厂评级对比</h1>', false)
            ->assertSee('data.element?.hidden ? null : data.text', false);
        $this->assertSame(1, substr_count($customerComparison->getContent(), 'const projectPlantMap ='));
        $this->assertSame(1, substr_count($customerComparison->getContent(), 'function syncPlantsByProject('));

        $plantComparison = $this->get(route('charts.index2'));
        $plantComparison
            ->assertOk()
            ->assertViewIs('charts.index2')
            ->assertViewHasAll(['projects', 'plants', 'plantProjectMap', 'availableYears'])
            ->assertSee('<h1 class="h3 mb-1">同一分厂不同客户评级对比</h1>', false)
            ->assertSee('data.element?.hidden ? null : data.text', false);
        $this->assertSame(1, substr_count($plantComparison->getContent(), 'const plantProjectMap ='));
        $this->assertSame(1, substr_count($plantComparison->getContent(), 'function syncProjectsByPlant('));
        $this->assertSame(1, substr_count($plantComparison->getContent(), "$('#plantSelect').on('change'"));

        $this->get(route('charts.pie'))
            ->assertOk()
            ->assertViewIs('charts.pie')
            ->assertViewHasAll(['projects', 'plants', 'plantProjectMap', 'availableYears']);
    }

    public function test_customer_comparison_only_lists_customers_with_multiple_plants(): void
    {
        [$firstPlant, $secondPlant] = $this->createPlants();
        $multiPlantProject = $this->createProject('跨分厂客户');
        $singlePlantProject = $this->createProject('单一分厂客户');

        $this->createProjectPlant($multiPlantProject, $firstPlant, '2026-01');
        $this->createProjectPlant($multiPlantProject, $secondPlant, '2026-02');
        $this->createProjectPlant($singlePlantProject, $firstPlant, '2026-01');

        $this->get(route('charts.index'))
            ->assertOk()
            ->assertViewHas('projects', function ($projects) use ($multiPlantProject, $singlePlantProject) {
                return $projects->pluck('id')->contains($multiPlantProject->id)
                    && ! $projects->pluck('id')->contains($singlePlantProject->id);
            });
    }

    public function test_plant_comparison_lists_all_customers_for_the_selected_plant(): void
    {
        [$firstPlant, $secondPlant] = $this->createPlants();
        $multiPlantProject = $this->createProject('跨分厂客户');
        $singlePlantProject = $this->createProject('单一分厂客户');

        $this->createProjectPlant($multiPlantProject, $firstPlant, '2026-01');
        $this->createProjectPlant($multiPlantProject, $secondPlant, '2026-02');
        $this->createProjectPlant($singlePlantProject, $firstPlant, '2026-01');

        $this->get(route('charts.index2'))
            ->assertOk()
            ->assertViewHas('projects', function ($projects) use ($multiPlantProject, $singlePlantProject) {
                $ids = $projects->pluck('id');

                return $ids->contains($multiPlantProject->id)
                    && $ids->contains($singlePlantProject->id);
            })
            ->assertViewHas('plantProjectMap', function (array $plantProjectMap) use ($firstPlant, $multiPlantProject, $singlePlantProject) {
                $projectIds = $plantProjectMap[(string) $firstPlant->id]['2026'] ?? [];

                return in_array((string) $multiPlantProject->id, $projectIds, true)
                    && in_array((string) $singlePlantProject->id, $projectIds, true);
            });
    }

    public function test_project_deviation_filters_customers_by_distinct_plants_in_each_year(): void
    {
        $this->actingAs(User::factory()->create());
        [$firstPlant, $secondPlant] = $this->createPlants();
        $multiPlantProject = $this->createProject('同年跨分厂客户');
        $singlePlantProject = $this->createProject('同年单一分厂客户');
        $crossYearOnlyProject = $this->createProject('跨年但非同年跨分厂客户');

        $this->createProjectPlant($multiPlantProject, $firstPlant, '2026-01');
        $this->createProjectPlant($multiPlantProject, $secondPlant, '2026-02');
        $this->createProjectPlant($singlePlantProject, $firstPlant, '2026-01');
        $this->createProjectPlant($crossYearOnlyProject, $firstPlant, '2026-01');
        $this->createProjectPlant($crossYearOnlyProject, $secondPlant, '2027-01');

        $this->get(route('charts.deviation.by-project'))
            ->assertOk()
            ->assertViewHas('yearEntityMap', function (array $yearEntityMap) use ($multiPlantProject, $singlePlantProject, $crossYearOnlyProject) {
                return in_array((string) $multiPlantProject->id, $yearEntityMap['2026'] ?? [], true)
                    && ! in_array((string) $singlePlantProject->id, $yearEntityMap['2026'] ?? [], true)
                    && ! in_array((string) $crossYearOnlyProject->id, $yearEntityMap['2026'] ?? [], true)
                    && ! in_array((string) $crossYearOnlyProject->id, $yearEntityMap['2027'] ?? [], true);
            })
            ->assertViewHas('projects', function ($projects) use ($multiPlantProject, $singlePlantProject, $crossYearOnlyProject) {
                $ids = $projects->pluck('id');

                return $ids->contains($multiPlantProject->id)
                    && ! $ids->contains($singlePlantProject->id)
                    && ! $ids->contains($crossYearOnlyProject->id);
            });
    }

    private function createPlants(): array
    {
        return [
            Plant::create(['name' => '测试一厂', 'desc' => '', 'amount' => 0]),
            Plant::create(['name' => '测试二厂', 'desc' => '', 'amount' => 0]),
        ];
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

    private function createProjectPlant(Project $project, Plant $plant, string $yearMonth): void
    {
        DB::table('project_plant')->insert([
            'year_month' => $yearMonth,
            'plant_id' => $plant->id,
            'project_id' => $project->id,
            'record_at' => $yearMonth . '-01 00:00:00',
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
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
