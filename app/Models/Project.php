<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $fillable = [
        'name',
        'desc',
        'budget',
        'actual_cost',
    ];

    /**
     * 获取参与项目的所有工厂
     */
    public function plants()
    {
        return $this->belongsToMany(Plant::class, 'project_plant', 'project_id', 'plant_id')
            ->withPivot([
                'project_plant_id',
                'year_month',
                'record_at',
                'record_day',
                'is_recorded',
                'pay_at',
                'pay_day',
                'is_pay',
                'loan_at',
                'loan_day',
                'origin_money',
                'actual_money',
                'cooperation_volume',
            ])
            ->withTimestamps();
    }
}
