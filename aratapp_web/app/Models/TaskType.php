<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaskType extends Model
{
    use HasFactory;
    protected $fillable = ['name', 'slug'];

    public function tasks(){
        return $this->hasMany(Task::class);
    }

    public function requiredLicenses(){
        return $this->belongsToMany(License::class,'task_type_license', 'task_type_id', 'license_type_id');
    }

    public function allowedImplementTypes(){
        return $this->belongsToMany(ImplementType::class,'task_type_implement_type');
    }
}
