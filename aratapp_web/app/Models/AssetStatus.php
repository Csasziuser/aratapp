<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssetStatus extends Model
{
    use HasFactory;
    protected $fillable = ['name','slug','color_code'];

    public function vehicles(){
        return $this->hasMany(Vehicle::class);
    }

    public function implements(){
        return $this->hasMany(Implement::class);
    }
}
