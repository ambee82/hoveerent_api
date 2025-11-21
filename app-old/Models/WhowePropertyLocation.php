<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhowePropertyLocation extends Model
{
    use HasFactory;
    protected $fillable = [
        'property_id',
        'buildingname',
        'address',
        'street',
        'area',
        'pincode',
        'city',
        'state',
        'country',
        'landmark',
        'latitude',
        'longitude',
    ];
    public function property()
{
    return $this->belongsTo(WhoweProperty::class, 'property_id');
}
public function media()
{
    return $this->hasMany(WhowePropertyMedia::class, 'property_id');
}


}
