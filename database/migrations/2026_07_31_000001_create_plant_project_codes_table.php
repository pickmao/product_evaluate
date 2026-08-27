<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plant_project_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plant_id')->constrained('plants')->cascadeOnDelete();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('customer_code', 5)->unique();
            $table->string('short_name', 64)->nullable();
            $table->timestamps();

            $table->unique(['plant_id', 'project_id']);
        });

        $mappings = [
            ['一厂', '01001', '广东联达铭磁', '联达铭磁'],
            ['一厂', '01002', '河源京泉华', '京泉华'],
            ['一厂', '01003', '四会臻有翠', '臻有翠'],
            ['一厂', '01004', '佛山市众派', '众派'],
            ['一厂', '01005', '珠海凯浩', '凯浩'],
            ['一厂', '01006', '佛山市乔晶', '乔晶'],
            ['二厂', '02001', '东莞市维斗', '维斗'],
            ['二厂', '02002', '佛山市欧腾', '欧腾'],
            ['二厂', '02003', '佛山市成耀', '成耀'],
            ['二厂', '02004', '佛山市国丰', '国丰'],
            ['三厂', '03001', '河源京泉华', '京泉华'],
            ['三厂', '03002', '河源华茂', '华茂'],
            ['四厂', '04001', '东莞市宝瑞', '宝瑞'],
            ['四厂', '04002', '佛山市夜管家', '夜管家'],
            ['四厂', '04003', '佳电宝', '佳电宝'],
            ['四厂', '04004', '东莞市红鑫', '红鑫'],
            ['四厂', '04005', '广东久量科技', '久量科技'],
            ['五厂', '05001', '河源京泉华', '京泉华'],
            ['五厂', '05002', '东莞市景益', '景益'],
            ['六厂', '06001', '四会市勇泰', '勇泰'],
            ['六厂', '06002', '东莞市铭冠', '铭冠'],
            ['六厂', '06003', '东莞市玖富', '玖富'],
            ['六厂', '06004', '东莞市景益', '景益'],
            ['六厂', '06005', '佛山市成耀', '成耀'],
            ['七厂', '07001', '东莞市维斗', '维斗'],
            ['七厂', '07002', '深圳市正隆', '正隆'],
            ['七厂', '07003', '深圳市百鸣瑜玥', '百鸣'],
            ['七厂', '07004', '四会市润玺福', '润玺福'],
            ['八厂', '08001', '河源华茂', '华茂'],
            ['八厂', '08002', '佛山市新圳', '新圳'],
            ['八厂', '08003', '深圳市康诚一品', '康诚'],
            ['九厂', '09001', '广州市浪升', '浪升'],
            ['十一厂', '11001', '小塘东南', '小塘'],
            ['十一厂', '11002', '广州广海', '广海'],
            ['十一厂', '11003', '江门市捷盛', '捷盛'],
            ['十一厂', '11004', '佛山市南海玮艺', '玮艺'],
            ['十三厂', '13001', '肇庆宏旺机电', '宏旺'],
            ['十三厂', '13002', '广东美信', '美信'],
            ['十三厂', '13003', '东莞市景益', '景益'],
            ['十四厂', '14001', '舜逸（深圳）', '舜逸'],
            ['十四厂', '14002', '中山狮盾电气', '狮盾'],
            ['十四厂', '14003', '广州市浪升', '浪升'],
        ];

        $now = now();
        foreach ($mappings as [$plantName, $code, $projectName, $shortName]) {
            $plantId = DB::table('plants')->where('name', $plantName)->value('id');
            $projectId = DB::table('projects')->where('name', $projectName)->value('id');

            if (!$plantId || !$projectId) {
                continue;
            }

            DB::table('plant_project_codes')->insert([
                'plant_id' => $plantId,
                'project_id' => $projectId,
                'customer_code' => $code,
                'short_name' => $shortName,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('plant_project_codes');
    }
};
