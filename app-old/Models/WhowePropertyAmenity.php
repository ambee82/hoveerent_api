<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhowePropertyAmenity extends Model
{
    use HasFactory;
    protected $fillable = [
        'property_id',
        'amenity_id',
        'is_selected',
        'is_active'
        // Add other fillable fields as needed
    ];
    public function property()
    {
        return $this->belongsTo(WhoweProperty::class, 'property_id');
    }


    public function amenity()
    {
        return $this->belongsTo(WhoweAmenity::class, 'amenity_id', 'id'); // Assuming 'id' is the primary key of the 'whowe_amenities' table
    }
}
