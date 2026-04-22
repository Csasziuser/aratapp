<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserLicense extends Model
{
    protected $table = "user_licenses";
    protected $fillable = ['user_id','license_type_id','license_number','issued_at','expires_at'];

    public function user(){
        return $this->belongsTo(User::class);
    }

    public function licenseType(){
        return $this->belongsTo(License::class, 'license_type_id');
    }
}
