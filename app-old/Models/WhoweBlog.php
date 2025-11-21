<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhoweBlog extends Model
{
    use HasFactory;

    protected $table = 'whowe_blog';

    protected $fillable = [
        'title',
        'subtext',
        'slug',
        'content',
        'meta_title',
        'meta_description',
        'meta_keyword',
        'canonical_url',
        'image',
        'video',
        'is_active',
    ];
}
