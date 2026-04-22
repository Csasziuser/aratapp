<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Implement extends Model
{
    use HasFactory;
    protected $fillable = ['implement_type_id','status_id','brand','model','serial_number', 'min_power_required_hp'];

    public function type(){
        return $this->belongsTo(ImplementType::class, 'implement_type_id');
    }

    public function status(){
        return $this->belongsTo(AssetStatus::class);
    }
    
    public function tasks(){
        return $this->hasMany(Task::class);
    }

    public function images(){
        return $this->morphMany(Media::class,'model');
    }
}
