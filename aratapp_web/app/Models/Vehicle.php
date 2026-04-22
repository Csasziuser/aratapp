<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    use HasFactory;
    protected $fillable = ['vehicle_type_id', 'status_id','brand','model','license_plate','vin_number','engine_power_hp','current_hours'];

    public function type(){
        return $this->belongsTo(VehicleType::class, 'vehicle_type_id');
    }

    public function status(){
        return $this->belongsTo(AssetStatus::class);
    }

    public function tasks(){
        return $this->hasMany(Task::class);
    }

    public function images(){
        return $this->morphMany(Media::class, 'model');
    }
}
