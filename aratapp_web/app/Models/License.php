<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class License extends Model
{
    use HasFactory;
    protected $fillable = ["name","description"];

    public function userLicenses(){
        return $this->hasMany(UserLicense::class);
    }

    public function taskTypes(){
        return $this->belongsToMany(TaskType::class,'task_type_license');
    }
}
