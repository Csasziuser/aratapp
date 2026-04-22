<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FieldCrop extends Model
{
    use HasFactory;
    protected $fillable = ['field_id','crop_type_id','season_year','planted_at', 'harvested_at'];
    
    protected $casts = [
        'planted_at'   => 'date',
        'harvested_at' => 'date',
    ];

    public function field(){
        return $this->belongsTo(Field::class);
    }
    public function crop(){
    return $this->belongsTo(CropType::class, 'crop_type_id');
    }
}
