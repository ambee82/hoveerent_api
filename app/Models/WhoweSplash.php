<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhoweSplash extends Model
{
    use HasFactory;
    protected $fillable = [
        'image',
        'text',
        'subtext',
        'video',
    ];
}
