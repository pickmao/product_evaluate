<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use App\Models\PlantProjectCode;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PlantProjectCodeController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'plant_id' => ['nullable', 'integer', 'exists:plants,id'],
            'keyword' => ['nullable', 'string', 'max:100'],
        ]);

        $codes = PlantProjectCode::query()
            ->with(['plant:id,name', 'project:id,name'])
            ->when(!empty($filters['plant_id']), fn ($query) => $query->where('plant_id', $filters['plant_id']))
            ->when(!empty($filters['keyword']), function ($query) use ($filters) {
                $keyword = trim($filters['keyword']);
                $query->where(function ($query) use ($keyword) {
                    $query->where('customer_code', 'like', "%{$keyword}%")
                        ->orWhere('short_name', 'like', "%{$keyword}%")
                        ->orWhereHas('project', fn ($query) => $query->where('name', 'like', "%{$keyword}%"));
                });
            })
            ->join('plants', 'plants.id', '=', 'plant_project_codes.plant_id')
            ->select('plant_project_codes.*')
            ->orderBy('plants.id')
            ->orderBy('customer_code')
            ->paginate(50)
            ->withQueryString();

        $plants = Plant::orderBy('id')->get(['id', 'name']);

        return view('customer-codes.index', [
            'codes' => $codes,
            'plants' => $plants,
            'projects' => Project::orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
            'nextCodes' => $plants->mapWithKeys(fn (Plant $plant) => [
                (string) $plant->id => $this->nextCodeForPlant($plant->id),
            ])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateCode($request);

        $customerCode = DB::transaction(function () use ($data): PlantProjectCode {
            Plant::query()->whereKey($data['plant_id'])->lockForUpdate()->firstOrFail();

            $nextCode = $this->nextCodeForPlant($data['plant_id']);
            if ($nextCode === null) {
                throw ValidationException::withMessages([
                    'customer_code' => '该分厂没有可延续的基础编号，或现有编号前缀不一致，请先检查编号数据。',
                ]);
            }

            return PlantProjectCode::create([
                'plant_id' => $data['plant_id'],
                'project_id' => $data['project_id'],
                'customer_code' => $nextCode,
                'short_name' => $data['short_name'] ?? null,
            ]);
        });

        return back()->with('success', "客户编号 {$customerCode->customer_code} 已自动生成。");
    }

    public function update(Request $request, PlantProjectCode $customerCode): RedirectResponse
    {
        $data = $request->validate([
            'customer_code' => [
                'required',
                'regex:/^\d{5}$/',
                Rule::unique('plant_project_codes', 'customer_code')->ignore($customerCode),
            ],
            'short_name' => ['nullable', 'string', 'max:64'],
        ]);

        $customerCode->update($data);

        return back()->with('success', '客户编号已更新。');
    }

    private function validateCode(Request $request): array
    {
        return $request->validate([
            'plant_id' => ['required', 'integer', 'exists:plants,id'],
            'project_id' => [
                'required',
                'integer',
                'exists:projects,id',
                Rule::unique('plant_project_codes', 'project_id')->where(
                    fn ($query) => $query->where('plant_id', $request->integer('plant_id'))
                ),
            ],
            'short_name' => ['nullable', 'string', 'max:64'],
        ]);
    }

    private function nextCodeForPlant(int $plantId): ?string
    {
        $codes = PlantProjectCode::query()
            ->where('plant_id', $plantId)
            ->pluck('customer_code');

        if ($codes->isEmpty() || $codes->contains(fn (string $code) => preg_match('/^\d{5}$/', $code) !== 1)) {
            return null;
        }

        $prefixes = $codes->map(fn (string $code) => substr($code, 0, 2))->unique();
        if ($prefixes->count() !== 1) {
            return null;
        }

        $nextSequence = $codes
            ->map(fn (string $code) => (int) substr($code, 2, 3))
            ->max() + 1;

        if ($nextSequence > 999) {
            return null;
        }

        return $prefixes->first().str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
    }
}
