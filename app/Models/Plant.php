<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Plant extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'desc',
        'amount',
    ];

    public function projects()
    {
        return $this->belongsToMany(Project::class, 'project_plant', 'plant_id', 'project_id')
            ->withTimestamps();
    }
}
