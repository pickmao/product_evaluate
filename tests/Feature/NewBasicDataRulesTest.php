<?php

namespace Tests\Feature;

use App\Models\ProjectPlant;
use App\Models\User;
use App\Services\MonthlyBasicDataInheritance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NewBasicDataRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_2026_formulas_follow_confirmed_rules(): void
    {
        $record = new ProjectPlant([
            'year_month' => '2026-04',
            'contract_headcount' => 10,
            'estimated_output' => 800000,
            'actual_output' => 900000,
            'actual_electricity_fee' => 100000,
            'guarantee_receivable_amount' => 50000,
            'guarantee_received_amount' => null,
            'record_due_at' => '2026-04-10',
            'record_at' => '2026-04-13 00:00:00',
            'record_day' => 99,
            'record_day_manual' => false,
            'pay_due_at' => '2026-04-15',
            'pay_at' => '2026-04-17 00:00:00',
            'receivable_entry_at' => '2026-04-01',
            'receivable_due_at' => '2026-04-08',
            'receivable_recovered_at' => '2026-04-11',
            'guarantee_due_at' => '2026-04-10',
            'guarantee_received_at' => '2026-04-15',
        ]);

        $this->assertSame(12.5, $record->deviation_rate);
        $this->assertSame(80000.0, $record->actual_output_per_capita);
        $this->assertSame(50000.0, $record->guarantee_unreceived_amount);
        $this->assertSame(3, $record->effective_record_overdue_days);
        $this->assertSame(2, $record->effective_pay_overdue_days);
        $this->assertSame(10, $record->effective_receivable_cycle_days);
        $this->assertSame(3, $record->effective_receivable_overdue_days);
        $this->assertSame(5, $record->effective_guarantee_overdue_days);

        $record->record_day_manual = true;
        $this->assertSame(99, $record->effective_record_overdue_days);
    }

    public function test_zero_or_blank_denominators_produce_blank_calculated_values(): void
    {
        $record = new ProjectPlant([
            'year_month' => '2026-04',
            'contract_headcount' => 0,
            'estimated_output' => 0,
            'actual_output' => 900000,
            'actual_electricity_fee' => null,
        ]);

        $this->assertNull($record->deviation_rate);
        $this->assertNull($record->actual_output_per_capita);
        $this->assertNull($record->guarantee_unreceived_amount);
    }

    public function test_2025_records_keep_the_legacy_day_value(): void
    {
        $record = new ProjectPlant([
            'year_month' => '2025-12',
            'record_due_at' => '2025-12-01',
            'record_at' => '2025-12-20 00:00:00',
            'record_day' => 7,
            'record_day_manual' => false,
        ]);

        $this->assertFalse($record->usesNewBasicData());
        $this->assertSame(7, $record->effective_record_overdue_days);
    }

    public function test_new_month_inherits_confirmed_fields_but_not_monthly_actuals(): void
    {
        [$plantId, $projectId] = $this->createMasterData();
        $this->insertRecord($plantId, $projectId, '2026-01', [
            'contract_headcount' => 20,
            'estimated_output' => 600000,
            'actual_output' => 580000,
            'actual_electricity_fee' => 12000,
            'guarantee_received_at' => '2026-01-18',
            'guarantee_received_amount' => 40000,
            'guarantee_receivable_amount' => 50000,
        ]);

        $defaults = app(MonthlyBasicDataInheritance::class)
            ->defaults('2026-02', $plantId, $projectId);

        $this->assertSame(20, $defaults['contract_headcount']);
        $this->assertEquals(600000.0, (float) $defaults['estimated_output']);
        $this->assertEquals(50000.0, (float) $defaults['guarantee_receivable_amount']);
        $this->assertSame('2026-01-18', $defaults['guarantee_received_at']);
        $this->assertEquals(40000.0, (float) $defaults['guarantee_received_amount']);
        $this->assertArrayNotHasKey('actual_output', $defaults);
        $this->assertArrayNotHasKey('actual_electricity_fee', $defaults);
    }

    public function test_editing_inherited_value_updates_unchanged_future_months_only(): void
    {
        [$plantId, $projectId] = $this->createMasterData();
        $januaryId = $this->insertRecord($plantId, $projectId, '2026-01', ['contract_headcount' => 20]);
        $februaryId = $this->insertRecord($plantId, $projectId, '2026-02', ['contract_headcount' => 20]);
        $marchId = $this->insertRecord($plantId, $projectId, '2026-03', ['contract_headcount' => 25]);

        $january = ProjectPlant::findOrFail($januaryId);
        $before = $january->getRawOriginal();
        $january->update(['contract_headcount' => 22]);

        app(MonthlyBasicDataInheritance::class)->cascade($january->fresh(), $before);

        $this->assertSame(22, (int) ProjectPlant::findOrFail($februaryId)->contract_headcount);
        $this->assertSame(25, (int) ProjectPlant::findOrFail($marchId)->contract_headcount);
    }

    public function test_manual_2026_entry_accepts_blank_electricity_fee(): void
    {
        $user = User::factory()->create();
        [$plantId, $projectId] = $this->createMasterData();

        $response = $this->actingAs($user)->post(route('data.store'), [
            'year_month' => '2026-05',
            'plant_id' => $plantId,
            'project_id' => $projectId,
            'record_at' => '2026-05-10 00:00:00',
            'record_due_at' => '2026-05-08',
            'record_day' => '',
            'is_recorded' => 1,
            'pay_at' => null,
            'pay_day' => '',
            'is_pay' => 0,
            'loan_at' => null,
            'loan_day' => 0,
            'origin_money' => 0,
            'actual_money' => 0,
            'cooperation_volume' => 0,
            'contract_headcount' => 10,
            'estimated_output' => 500000,
            'actual_output' => 480000,
            'actual_electricity_fee' => '',
        ]);

        $response->assertRedirect(route('data.index', ['year_month' => '2026-05']));
        $record = ProjectPlant::where('year_month', '2026-05')->firstOrFail();

        $this->assertNull($record->actual_electricity_fee);
        $this->assertSame(48000.0, $record->actual_output_per_capita);
        $this->assertSame(2, $record->effective_record_overdue_days);

        $secondResponse = $this->actingAs($user)->post(route('data.store'), [
            'year_month' => '2026-06',
            'plant_id' => $plantId,
            'project_id' => $projectId,
            'record_at' => '2026-06-10 00:00:00',
            'record_day' => '',
            'actual_output' => '',
            'actual_electricity_fee' => '',
        ]);

        $secondResponse->assertRedirect(route('data.index', ['year_month' => '2026-06']));
        $secondRecord = ProjectPlant::where('year_month', '2026-06')->firstOrFail();
        $this->assertNull($secondRecord->actual_output);
        $this->assertNull($secondRecord->actual_electricity_fee);
        $this->assertNull($secondRecord->actual_output_per_capita);
    }

    public function test_exported_chinese_pricing_label_can_be_imported_back_to_internal_value(): void
    {
        $user = User::factory()->create();
        $csv = implode("\n", [
            '年月,分厂,客户,备案表应到日期,备案表实际提交日期,备案表超期天数,合同人数,计价方式,预估月产值,实际产值,实收电费',
            '2026-06,一厂,回灌客户,2026-06-08,2026-06-10,7,12,计件＋停工补偿,600000,660000,10000',
        ]);

        $response = $this->actingAs($user)->post(route('data.import.store'), [
            'source_file' => UploadedFile::fake()->createWithContent('new-basic-data.csv', $csv),
            'year_month' => '2026-06',
        ]);

        $response->assertRedirect(route('data.index', ['year_month' => '2026-06']));
        $record = ProjectPlant::where('year_month', '2026-06')->firstOrFail();

        $this->assertSame('piece_and_shutdown', $record->pricing_mode);
        $this->assertTrue($record->record_day_manual);
        $this->assertSame(7, $record->effective_record_overdue_days);
        $this->assertEquals(600000.0, (float) $record->estimated_output);
        $this->assertEquals(660000.0, (float) $record->actual_output);
    }

    public function test_new_xlsx_export_can_be_imported_back_without_losing_new_fields(): void
    {
        if (!class_exists(\ZipArchive::class)) {
            $this->markTestSkipped('The production Docker image provides ext-zip for XLSX imports.');
        }

        $user = User::factory()->create();
        [$plantId, $projectId] = $this->createMasterData();
        $this->insertRecord($plantId, $projectId, '2026-06', [
            'record_due_at' => '2026-06-08',
            'record_at' => '2026-06-10 00:00:00',
            'record_day' => 2,
            'record_day_manual' => false,
            'contract_headcount' => 12,
            'pricing_mode' => 'piece_and_shutdown',
            'piece_rate_per_day' => 180,
            'shutdown_compensation_per_hour' => 25,
            'estimated_output' => 600000,
            'actual_output' => 660000,
            'actual_electricity_fee' => null,
            'guarantee_receivable_amount' => 50000,
            'guarantee_received_amount' => null,
        ]);

        $export = $this->actingAs($user)->get(route('data.export', ['year_month' => '2026-06']));
        $export->assertOk();
        $contents = $export->streamedContent();
        $this->assertStringStartsWith('PK', $contents);

        $path = tempnam(sys_get_temp_dir(), 'basic-data-xlsx-');
        $this->assertNotFalse($path);
        file_put_contents($path, $contents);
        DB::table('project_plant')->where('year_month', '2026-06')->delete();

        try {
            $import = $this->actingAs($user)->post(route('data.import.store'), [
                'source_file' => new UploadedFile(
                    $path,
                    'new-basic-data.xlsx',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    null,
                    true
                ),
                'year_month' => '2026-06',
            ]);
        } finally {
            @unlink($path);
        }

        $import->assertRedirect(route('data.index', ['year_month' => '2026-06']));
        $record = ProjectPlant::where('year_month', '2026-06')->firstOrFail();
        $this->assertSame('piece_and_shutdown', $record->pricing_mode);
        $this->assertSame(12, (int) $record->contract_headcount);
        $this->assertEquals(600000.0, (float) $record->estimated_output);
        $this->assertEquals(660000.0, (float) $record->actual_output);
        $this->assertNull($record->actual_electricity_fee);
        $this->assertEquals(50000.0, $record->guarantee_unreceived_amount);
    }

    public function test_index_uses_legacy_layout_before_2026_and_new_layout_from_2026(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('data.index', ['year_month' => '2025-12']))
            ->assertOk()
            ->assertSee('2025 年及以前：保持原基础数据结构')
            ->assertDontSee('合同结算');

        $this->actingAs($user)
            ->get(route('data.index', ['year_month' => '2026-01']))
            ->assertOk()
            ->assertSee('2026 年及以后：新版基础数据结构')
            ->assertSee('合同结算')
            ->assertSee('履约保证金');
    }

    private function createMasterData(): array
    {
        $now = now()->toDateTimeString();
        $plantId = (int) DB::table('plants')->insertGetId([
            'name' => '测试分厂',
            'desc' => '测试分厂',
            'amount' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $projectId = (int) DB::table('projects')->insertGetId([
            'name' => '测试客户',
            'desc' => '测试客户',
            'budget' => 0,
            'actual_cost' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return [$plantId, $projectId];
    }

    private function insertRecord(int $plantId, int $projectId, string $yearMonth, array $extra = []): int
    {
        $now = now()->toDateTimeString();

        return (int) DB::table('project_plant')->insertGetId(array_merge([
            'year_month' => $yearMonth,
            'plant_id' => $plantId,
            'project_id' => $projectId,
            'record_at' => $yearMonth . '-01 00:00:00',
            'record_day' => 0,
            'record_day_manual' => false,
            'is_recorded' => true,
            'pay_at' => null,
            'pay_day' => 0,
            'pay_day_manual' => false,
            'is_pay' => false,
            'loan_at' => null,
            'loan_day' => 0,
            'origin_money' => 0,
            'actual_money' => 0,
            'cooperation_volume' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ], $extra));
    }
}
