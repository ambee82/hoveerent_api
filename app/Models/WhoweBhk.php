<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhoweBhk extends Model
{
    use HasFactory;
    protected $table = 'whowe_bhks';


    protected $fillable = [
        'name',
        'is_active', // Add 'is_active' to the fillable attributes
    ];
}
