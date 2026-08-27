<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use App\Models\Project;
use Illuminate\Http\Request;

class PlantController extends Controller
{
    /**
     * 显示工厂列表
     */
    public function index()
    {
        // 获取所有工厂数据
        $plants = Plant::all();

        // 如果是空的，生成一些示例数据
        if ($plants->isEmpty()) {
            $plants = $this->generateSampleData();
        }

        return view('plants.index', compact('plants'));
    }

    /**
     * 显示首页
     */
    public function home()
    {
        // 获取统计数据
        $data = [
            'plantCount' => Plant::count(),
            'saleCount' => Project::count() ?? 0,
            'regionCount' => Plant::distinct('region')->count('region') ?: 7,
        ];

        return view('home', $data);
    }

    /**
     * 生成示例数据（如果数据库为空）
     */
    private function generateSampleData()
    {
        $plants = collect();

        $factoryNames = [
            '一厂', '二厂', '三厂', '四厂', '五厂',
            '六厂', '七厂', '八厂', '九厂', '十厂',
            '十一厂', '十二厂', '十三厂', '十四厂', '十五厂'
        ];

        $regions = ['华东', '华北', '华南', '华中', '西北', '西南', '东北'];
        $descriptions = [
            '主要生产基地', '研发中心', '物流中心', '装配工厂',
            '原料加工厂', '成品制造厂', '测试中心', '包装工厂'
        ];

        foreach ($factoryNames as $index => $name) {
            $plants->push((object)[
                'id' => $index + 1,
                'name' => $name,
                'description' => $descriptions[array_rand($descriptions)] . ' - ' . $name,
                'region' => $regions[array_rand($regions)],
                'employee_count' => rand(50, 500),
            ]);
        }

        return $plants;
    }

    /**
     * 显示单个工厂详情
     */
    public function show($id)
    {
        $plant = Plant::find($id);

        if (!$plant) {
            return response()->json([
                'success' => false,
                'message' => '工厂不存在'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $plant
        ]);
    }

    /**
     * 导出工厂数据
     */
    public function export()
    {
        $plants = Plant::all();

        $csvData = "ID,工厂名称,描述,区域,员工数量,创建时间\n";

        foreach ($plants as $plant) {
            $csvData .= "{$plant->id},{$plant->name},{$plant->description},{$plant->region},{$plant->employee_count},{$plant->created_at}\n";
        }

        return response($csvData)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="plants_export_' . date('Ymd') . '.csv"');
    }
}
