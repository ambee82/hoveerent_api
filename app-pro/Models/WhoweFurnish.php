<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhoweFurnish extends Model
{
    use HasFactory;
    protected $table = 'whowe_furnish';

    protected $fillable = [
        'name',
        'is_active',
    ];
}
