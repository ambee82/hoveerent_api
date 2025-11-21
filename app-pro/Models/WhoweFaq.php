<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhoweFaq extends Model
{
    use HasFactory;

    protected $table = 'whowe_faq';

    protected $fillable = [
        'category',
        'description',
        'heading',
        'question',
        'answer',
        'is_active',
    ];
}
