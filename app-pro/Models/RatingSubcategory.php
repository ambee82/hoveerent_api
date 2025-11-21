<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RatingSubcategory extends Model
{
    use HasFactory;
    protected $table = 'whowe_rating_subcategories';

    protected $fillable = [
        'category_id',
        'subcategory',
        'points',
        'status',
    ];

    public function category()
    {
        return $this->belongsTo(RatingCategory::class, 'category_id');
    }
}
