<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhoweCmsPage extends Model
{
    use HasFactory;

    protected $table = 'whowe_cmspages';

    protected $fillable = [
        'title',
        'slug',
        'content',
        'meta_title',
        'meta_description',
        'image',
        'subtext',
        'video',
        'author',
        'published_date',
        'last_modified_date',
        'status',
        'template',
        'custom_fields'
    ];

    protected $casts = [
        'custom_fields' => 'array',
        'published_date' => 'datetime',
        'last_modified_date' => 'datetime',
    ];
}
