<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhoweFaqCategory extends Model
{
    use HasFactory;

    protected $table = 'whowe_faq_categories';

    protected $fillable = [
        'name',
        'is_active',
    ];

    public function faqs()
    {
        return $this->hasMany(WhoweFaq::class, 'category_id');
    }
}
