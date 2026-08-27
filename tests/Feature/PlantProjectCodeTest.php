<?php

namespace Tests\Feature;

use App\Models\Plant;
use App\Models\PlantProjectCode;
use App\Models\Project;
use App\Models\ProjectPlant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlantProjectCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_manage_customer_codes(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['name' => '一厂', 'desc' => '', 'amount' => 0]);
        $existingProject = Project::create(['name' => '已有客户', 'desc' => '', 'budget' => 0, 'actual_cost' => 0]);
        $project = Project::create(['name' => '河源京泉华', 'desc' => '', 'budget' => 0, 'actual_cost' => 0]);

        PlantProjectCode::create([
            'plant_id' => $plant->id,
            'project_id' => $existingProject->id,
            'customer_code' => '01001',
        ]);

        $this->actingAs($user)
            ->post(route('customer-codes.store'), [
                'plant_id' => $plant->id,
                'project_id' => $project->id,
                'customer_code' => '99999',
                'short_name' => '京泉华',
            ])
            ->assertRedirect();

        $code = PlantProjectCode::where('project_id', $project->id)->firstOrFail();
        $this->assertSame('01002', $code->customer_code);

        $this->actingAs($user)
            ->get(route('customer-codes.index'))
            ->assertOk()
            ->assertSee('客户编号管理')
            ->assertSee('01002')
            ->assertSee('河源京泉华');

        $this->actingAs($user)
            ->put(route('customer-codes.update', $code), [
                'customer_code' => '01009',
                'short_name' => '京泉华客户',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('plant_project_codes', [
            'id' => $code->id,
            'customer_code' => '01009',
            'short_name' => '京泉华客户',
        ]);
    }

    public function test_new_customer_code_continues_the_selected_plants_maximum_code(): void
    {
        $user = User::factory()->create();
        $firstPlant = Plant::create(['name' => '一厂', 'desc' => '', 'amount' => 0]);
        $secondPlant = Plant::create(['name' => '二厂', 'desc' => '', 'amount' => 0]);
        $firstProject = Project::create(['name' => '客户甲', 'desc' => '', 'budget' => 0, 'actual_cost' => 0]);
        $secondProject = Project::create(['name' => '客户乙', 'desc' => '', 'budget' => 0, 'actual_cost' => 0]);
        $newProject = Project::create(['name' => '客户丙', 'desc' => '', 'budget' => 0, 'actual_cost' => 0]);

        PlantProjectCode::create([
            'plant_id' => $firstPlant->id,
            'project_id' => $firstProject->id,
            'customer_code' => '01001',
        ]);

        PlantProjectCode::create([
            'plant_id' => $secondPlant->id,
            'project_id' => $secondProject->id,
            'customer_code' => '02006',
        ]);

        $this->actingAs($user)
            ->post(route('customer-codes.store'), [
                'plant_id' => $secondPlant->id,
                'project_id' => $newProject->id,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('plant_project_codes', [
            'plant_id' => $secondPlant->id,
            'project_id' => $newProject->id,
            'customer_code' => '02007',
        ]);
    }

    public function test_customer_code_updates_must_be_a_unique_five_digit_value(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['name' => '一厂', 'desc' => '', 'amount' => 0]);
        $firstProject = Project::create(['name' => '客户甲', 'desc' => '', 'budget' => 0, 'actual_cost' => 0]);
        $secondProject = Project::create(['name' => '客户乙', 'desc' => '', 'budget' => 0, 'actual_cost' => 0]);

        $firstCode = PlantProjectCode::create([
            'plant_id' => $plant->id,
            'project_id' => $firstProject->id,
            'customer_code' => '01001',
        ]);
        $secondCode = PlantProjectCode::create([
            'plant_id' => $plant->id,
            'project_id' => $secondProject->id,
            'customer_code' => '01002',
        ]);

        $this->actingAs($user)
            ->from(route('customer-codes.index'))
            ->put(route('customer-codes.update', $secondCode), [
                'customer_code' => $firstCode->customer_code,
            ])
            ->assertRedirect(route('customer-codes.index'))
            ->assertSessionHasErrors('customer_code');

        $this->actingAs($user)
            ->from(route('customer-codes.index'))
            ->put(route('customer-codes.update', $secondCode), [
                'customer_code' => '1234',
            ])
            ->assertSessionHasErrors('customer_code');
    }

    public function test_basic_data_list_displays_and_filters_customer_code(): void
    {
        $user = User::factory()->create();
        $plant = Plant::create(['name' => '一厂', 'desc' => '', 'amount' => 0]);
        $project = Project::create(['name' => '河源京泉华', 'desc' => '', 'budget' => 0, 'actual_cost' => 0]);
        PlantProjectCode::create([
            'plant_id' => $plant->id,
            'project_id' => $project->id,
            'customer_code' => '01002',
            'short_name' => '京泉华',
        ]);
        ProjectPlant::create([
            'year_month' => '2026-01',
            'plant_id' => $plant->id,
            'project_id' => $project->id,
            'record_at' => '2026-01-01 00:00:00',
            'record_day' => 0,
            'is_recorded' => true,
            'pay_day' => 0,
            'is_pay' => true,
            'loan_day' => 0,
            'origin_money' => 0,
            'actual_money' => 0,
            'cooperation_volume' => 0,
        ]);

        $this->actingAs($user)
            ->get(route('data.index', ['year_month' => '2026-01', 'customer_code' => '01002']))
            ->assertOk()
            ->assertSee('客户编号')
            ->assertSee('01002')
            ->assertSee('河源京泉华');

        $this->actingAs($user)
            ->get(route('data.index', ['year_month' => '2026-01', 'customer_code' => '99999']))
            ->assertOk()
            ->assertSee('共 0 条');
    }
}
