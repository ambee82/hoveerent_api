<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PgRent extends Model
{
    protected $table = 'pg_property';
    use HasFactory;
    protected $fillable = [
        'property_id',
        'pg_rent',
        'pg_deposit',
        'preferred_gender',
        'room_type',
        'availability_status',
        'food_provided',
        'amenity_id',
        'amenity_name',
        'pg_bedrooms',
        'food_category',
        'room_id'
    ];
}
