<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhoweAmenity extends Model
{
    use HasFactory;
    protected $table = 'whowe_amenities';

    protected $fillable = ['name', 'description', 'is_active'];
}
