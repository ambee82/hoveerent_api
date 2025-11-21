<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhowePropertyMedia extends Model
{
    use HasFactory;
    protected $fillable = [
        'property_id',
        'file_path',
        'file_path_360'

    ];

    public function property()
    {
        return $this->belongsTo(WhoweProperty::class, 'property_id');
    }

}
