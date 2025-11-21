<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhoweFaqCategory extends Model
{
    protected $table = 'whowe_faq_categories';
    
    // Check what relationships are actually defined
    public function faqs()
    {
        // This relationship should exist but might be named differently
        return $this->hasMany(WhoweFaq::class, 'category_id');
    }
    
    // Or it might be named differently, like:
    public function whoWeFaqs()
    {
        return $this->hasMany(WhoweFaq::class, 'category_id');
    }
}