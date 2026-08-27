<?php

namespace Database\Seeders;

use App\Models\Plant;
use App\Models\Project;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Project::truncate();

        $data = [
            [1, '一项目', '一项目'],
            [2, '二项目', '二项目'],
            [3, '三项目', '三项目'],
            [4, '四项目', '四项目'],
            [5, '五项目', '五项目'],
            [6, '六项目', '六项目'],
            [7, '七项目', '七项目'],
            [8, '八项目', '八项目'],
            [9, '九项目', '九项目'],
            [10, '十项目', '十项目'],
            [11, '十一项目', '十一项目'],
            [12, '十二项目', '十二项目'],
            [13, '十三项目', '十三项目'],
            [14, '十四项目', '十四项目'],
            [15, '十五项目', '十五项目']
        ];
        foreach ($data as $item) {
            Project::create([
                'id' => $item[0],
                'name' => $item[1],
                'desc' => $item[2],
                'budget' => random_int(10000, 999999),
                'actual_cost' => random_int(10000, 999999)
            ]);
        }
    }
}
