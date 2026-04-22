<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Field extends Model
{
    use HasFactory;

    protected $fillable = ['name','area_hectares','location_polygon','soil_type','description'];

    protected $casts = [
        'location_polygon' => 'array',
    ];

    public function tasks(){
        return $this->hasMany(Task::class);
    }

    public function crops(){
        return $this->hasMany(FieldCrop::class);
    }

    public function latestCrop()
    {
        return $this->hasOne(FieldCrop::class)->latestOfMany('planted_at');
    }
}
