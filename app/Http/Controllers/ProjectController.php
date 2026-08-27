<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use App\Models\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    /**
     * 显示项目列表
     */
    public function index()
    {
        $projects = Project::withCount('plants')
            ->with('plants')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('projects.index', compact('projects'));
    }

    /**
     * 显示单个项目详情
     */
    public function show($id)
    {
        $project = Project::findOrFail($id);

        // 获取未参与该项目的工厂（用于添加）
        $availablePlants = Plant::whereDoesntHave('projects', function($query) use ($id) {
            $query->where('project_id', $id);
        })->get();

        return view('projects.show', compact('project', 'availablePlants'));
    }

    /**
     * 关联工厂到项目
     */
    public function attachplant(Request $request, $projectId)
    {
        $request->validate([
            'plant_id' => 'required|exists:plants,id',
            'plant_contribution' => 'required|numeric|min:0',
            'role' => 'required|string|max:50',
        ]);

        $project = Project::findOrFail($projectId);

        // 检查是否已关联
        if ($project->plants()->where('plant_id', $request->plant_id)->exists()) {
            return back()->with('error', '该工厂已参与此项目');
        }

        // 添加关联
        $project->plants()->attach($request->plant_id, [
            'plant_contribution' => $request->plant_contribution,
            'involvement_level' => $request->input('involvement_level', 5),
            'role' => $request->role,
            'involved_from' => $request->input('involved_from', now()),
            'notes' => $request->input('notes', ''),
        ]);

        return back()->with('success', '成功添加工厂到项目');
    }

    /**
     * 从项目移除工厂
     */
    public function detachplant($projectId, $plantId)
    {
        $project = Project::findOrFail($projectId);
        $project->plants()->detach($plantId);

        return back()->with('success', '成功从项目移除工厂');
    }
}
