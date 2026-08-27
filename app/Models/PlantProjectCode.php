<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlantProjectCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'plant_id',
        'project_id',
        'customer_code',
        'short_name',
    ];

    public function plant()
    {
        return $this->belongsTo(Plant::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
