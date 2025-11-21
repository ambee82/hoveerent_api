<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class RatingCategory extends Model
{
    use HasFactory;
    protected $table = 'whowe_rating_categories';

    protected $fillable = [
        'star_rating',
        'category',
        'type'
    ];

    public function subcategories()
    {
        if(Auth::user()->role == '1'){
            return $this->hasMany(RatingSubcategory::class, 'category_id')->where('type','Tenant'); 
        }else{
              return $this->hasMany(RatingSubcategory::class, 'category_id')->where('type','Owner'); 
        }
       
    }
}
