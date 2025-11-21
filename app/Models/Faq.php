<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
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
        'category_id',
    ];
    public function WhoweFaqCategory()
{
    return $this->belongsTo(WhoweFaqCategory::class, 'category_id', 'id');
}


}
