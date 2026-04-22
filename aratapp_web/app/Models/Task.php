<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use HasFactory;
    protected $fillable = ['task_type_id','status_id','user_id','field_id','vehicle_id','implement_id','planned_start','planned_end','actual_start','actual_end','notes'];

    public function type(){
        return $this->belongsTo(TaskType::class, 'task_type_id');
    }
    public function status(){
        return $this->belongsTo(TaskStatus::class, 'status_id');
    }
    public function user(){
        return $this->belongsTo(User::class);
    }
    public function field(){
        return $this->belongsTo(Field::class);
    }

    public function vehicle(){
        return $this->belongsTo(Vehicle::class);
    }

    public function implement(){
        return $this->belongsTo(Implement::class);
    }

    public function images(){
        return $this->morphMany(Media::class,'model');
    }
}
