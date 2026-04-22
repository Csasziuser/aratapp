<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ImplementType extends Model
{
    use HasFactory;
    protected $fillable = ['name'];

    public function implements(){
        return $this->hasMany(Implement::class);
    }

    public function taskTypes(){
        return $this->belongsToMany(TaskType::class,'task_type_implement_type');
    }
}
