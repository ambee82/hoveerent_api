<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhoweStepGuest extends Model
{
    use HasFactory;
     protected $table = 'whowe_steps_guests';
    protected $fillable = [
        'title',
        'color',
        'icon',
        'image',
        'description',
        // Add any other fillable fields here...
    ];
}
