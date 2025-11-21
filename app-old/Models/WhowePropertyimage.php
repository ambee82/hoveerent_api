<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhowePropertyimage extends Model
{
    protected $table = 'whowe_properties_image';
    use HasFactory;
    protected $fillable = [
        'property_id',
        'image',

    ];

    public function property()
    {
        return $this->belongsTo(WhoweProperty::class);
    }
   
}
