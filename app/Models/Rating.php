<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rating extends Model
{
    use HasFactory;
    protected $table = 'whowe_rating';

    protected $fillable = [
        'enrollment_id',
        'property_id',
        'owner_id',
        'tenant_id',
        'quarter',
        'rating',
        'comments',
        'reviews',
        'status',
        'role',
        'category_id',
        'subcategory_id',
        'type',
        'reminder_sent'

    ];
    protected $casts = [
        'subcategory_id' => 'array',
    ];
    // Define relationships if any
    public function enrollment()
    {
        return $this->belongsTo(WhoweEnrollment::class);
    }

    public function property()
    {
        return $this->belongsTo(WhoweProperty::class);
    }
      public function verification()
    {
        return $this->belongsTo(Verification::class);
    }
    public function owner()
    {
        return $this->belongsTo(WhoweUsers::class, 'owner_id');
    }

    public function tenant()
    {
        return $this->belongsTo(WhoweUsers::class, 'tenant_id');
    }
    
     // Define relationship with rating category
     public function category()
    {
        return $this->belongsTo(RatingCategory::class, 'category_id');
    }

    public function subcategory()
    {
        return $this->belongsTo(RatingSubcategory::class, 'subcategory_id');
    }

}
