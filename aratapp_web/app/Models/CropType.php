<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CropType extends Model
{
    use HasFactory;
    protected $table = "crop_types";
    protected $fillable = ['name', 'variety', 'description'];

    public function fieldCrops(){
        return $this->hasMany(FieldCrop::class);
    }
}
