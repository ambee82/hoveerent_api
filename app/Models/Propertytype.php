<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Propertytype extends Model
{
    use HasFactory;
    protected $table = 'whowe_property_types';
    protected $fillable = ['id','category','type', 'is_active'];
}
