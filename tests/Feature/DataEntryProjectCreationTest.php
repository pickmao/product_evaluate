<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DataEntryProjectCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_entry_creates_project_when_project_name_is_new(): void
    {
        $user = User::factory()->create();
        $plantId = $this->createPlant('测试工厂');

        $response = $this->actingAs($user)->post(route('data.store'), [
            'year_month' => '2026-01',
            'plant_id' => $plantId,
            'project_name' => '新客户A',
            'record_at' => '2026-01-26 00:00:00',
            'record_day' => 1,
            'is_recorded' => 1,
            'pay_at' => '2026-01-29 00:00:00',
            'pay_day' => 4,
            'is_pay' => 1,
            'loan_at' => '2026-02-14 00:00:00',
            'loan_day' => 25,
            'origin_money' => 160000,
            'actual_money' => 160000,
            'cooperation_volume' => 60,
        ]);

        $response->assertRedirect(route('data.index', ['year_month' => '2026-01']));

        $this->assertDatabaseHas('projects', [
            'name' => '新客户A',
            'desc' => '新客户A',
        ]);

        $this->assertDatabaseHas('project_plant', [
            'year_month' => '2026-01',
            'plant_id' => $plantId,
            'origin_money' => 160000,
            'actual_money' => 160000,
        ]);
    }

    public function test_import_creates_project_when_project_name_is_new(): void
    {
        $user = User::factory()->create();
        $plantId = $this->createPlant('测试工厂');

        $csv = <<<CSV
year_month,plant_name,project_name,record_at,record_day,is_recorded,pay_at,pay_day,is_pay,loan_at,loan_day,origin_money,actual_money,cooperation_volume
2026-01,测试工厂,新客户B,2026-01-26 00:00:00,1,1,2026-01-29 00:00:00,4,1,2026-02-14 00:00:00,25,160000,160000,60
CSV;

        $response = $this->actingAs($user)->post(route('data.import.store'), [
            'source_file' => UploadedFile::fake()->createWithContent('import.csv', $csv),
            'year_month' => '2026-01',
            'replace' => 0,
        ]);

        $response->assertRedirect(route('data.index', ['year_month' => '2026-01']));

        $this->assertDatabaseHas('projects', [
            'name' => '新客户B',
            'desc' => '新客户B',
        ]);

        $this->assertDatabaseHas('project_plant', [
            'year_month' => '2026-01',
            'plant_id' => $plantId,
            'origin_money' => 160000,
            'actual_money' => 160000,
        ]);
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
}
