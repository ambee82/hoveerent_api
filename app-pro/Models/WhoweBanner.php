<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhoweBanner extends Model
{
    use HasFactory;
    protected $fillable = [
        'title',
        'image',
        'link',
        'description',
        'is_active'
        // Add any other fillable fields here...
    ];
}
