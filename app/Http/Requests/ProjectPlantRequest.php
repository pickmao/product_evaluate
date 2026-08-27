<?php

namespace App\Http\Requests;

use App\Support\BasicDataSchema;
use Illuminate\Foundation\Http\FormRequest;

class ProjectPlantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $newBasicData = BasicDataSchema::isNewPeriod($this->input('year_month'));

        $rules = [
            'year_month' => ['required', 'date_format:Y-m'],
            'plant_id' => ['required', 'exists:plants,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'project_name' => ['nullable', 'string', 'max:255'],
            'record_at' => ['required', 'date'],
            'record_day' => [$newBasicData ? 'nullable' : 'required', 'integer', 'min:0'],
            'is_recorded' => ['nullable', 'boolean'],
            'pay_at' => ['nullable', 'date'],
            'pay_day' => ['nullable', 'integer', 'min:0'],
            'is_pay' => ['nullable', 'boolean'],
            'loan_at' => ['nullable', 'date'],
            'loan_day' => ['nullable', 'integer', 'min:0'],
            'origin_money' => [$newBasicData ? 'nullable' : 'required', 'numeric', 'min:0'],
            'actual_money' => [$newBasicData ? 'nullable' : 'required', 'numeric', 'min:0'],
            'cooperation_volume' => [$newBasicData ? 'nullable' : 'required', 'integer', 'min:0'],
        ];

        if (!$newBasicData) {
            return $rules;
        }

        return array_merge($rules, BasicDataSchema::NEW_FIELD_RULES);
    }
}
