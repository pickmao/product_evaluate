<?php

namespace Database\Seeders;

use App\Models\Plant;
use Illuminate\Database\Seeder;

class PlantSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Plant::truncate();

        $data = [
            [1, '一厂', '一厂'],
            [2, '二厂', '二厂'],
            [3, '三厂', '三厂'],
            [4, '四厂', '四厂'],
            [5, '五厂', '五厂'],
            [6, '六厂', '六厂'],
            [7, '七厂', '七厂'],
            [8, '八厂', '八厂'],
            [9, '九厂', '九厂'],
            [10, '十厂', '十厂'],
            [11, '十一厂', '十一厂'],
            [12, '十二厂', '十二厂'],
            [13, '十三厂', '十三厂'],
            [14, '十四厂', '十四厂'],
            [15, '十五厂', '十五厂']
        ];
        foreach ($data as $item) {
            Plant::create([
                'id' => $item[0],
                'name' => $item[1],
                'desc' => $item[2],
                'amount' => 0,
            ]);
        }
    }
}
