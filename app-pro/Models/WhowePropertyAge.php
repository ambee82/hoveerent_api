<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhowePropertyAge extends Model
{
    use HasFactory;
    protected $table = 'whowe_property_age';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        // Add other fillable attributes if needed
    ];
}
