<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Relations\HasMany;


class WhoweProperty extends Model
{
    use HasFactory;

    protected $fillable = [
        'property_type', // Add 'property_type' to the $fillable array
        'user_id',
        'owner_id',
        'category',
        'property_name',
        'short_name',
         'description',
        'bedrooms',
        'bathrooms',
        'size',
        'facing',
        'age',
        'total_floors',
        'floor',
        'expected_rent',
        'expected_deposit',
        'maintenance',
        'community',
        'availability',
        'furnishing',
        'tenants_type',
        'is_active',
        'verificationStatus',
        'disabled_person',
         'status',
         'other_property_commercial',
         
          // pg column
         'preferred_gender',
         'room_category',
         'pg_rent',
         'food_provided',
         'pg_deposit',
         'pg_bedrooms',
         'food_category'
    ];
     const ARCHIVED = 3;

    // ...

    public function archive()
    {
        $this->update(['is_active' => self::ARCHIVED]);
    }
     public function user()
    {
        return $this->belongsTo(WhoweUsers::class);
    }
    public function location()
    {
        return $this->hasOne(WhowePropertyLocation::class, 'property_id');
    }

    public function locality()
    {
        return $this->hasOne(WhowePropertyLocation::class, 'property_id')->select('city');
    }

    public function amenities()
    {
        return $this->hasMany(WhowePropertyAmenity::class,'property_id')->where('is_selected', 1);
    }
    public function propertyType()
    {
        return $this->belongsTo(WhowePropertyType::class, 'property_type');
    }
    public function propertyTypes()
    {
        return $this->belongsTo(WhowePropertyType::class, 'property_type');
    }
      public function bedroom()
    {
        return $this->belongsTo(WhoweBhk::class, 'bedrooms');
    }

    public function propertyAge()
    {
        return $this->belongsTo(WhowePropertyAge::class, 'age');
    }

  public function furnish()
    {
        return $this->belongsTo(WhoweFurnish::class, 'furnishing');
    }

    public function tenantType()
    {
        return $this->belongsTo(WhoweTenantType::class, 'tenants_type');
    }

    public function availabilities()
    {
        return $this->belongsTo(WhoweAvailability::class, 'availability');
    }


   public function verifications()
    {
        return $this->hasMany(Verification::class, 'property_id');
    }
public function propertyVerifications()
{
     return $this->hasMany(Verification::class, 'property_id')->whereNotIn('status',[4,5]);
}
    public function ratings()
    {
        return $this->hasMany(Rating::class, 'property_id');
    }
    
public function categorytype()
{
    return $this->belongsTo(WhowePropertyType::class, 'category');
}

public function addpropertyimage(): HasMany
{
    // 1. Check if any physical media exists (fast count query)
    $hasPhysical = $this->media()
        ->whereNotNull('Physical_filepath')
        ->exists();               // ← only a COUNT query

    if ($hasPhysical) {
        // Return a real HasMany relation that will be eager-loaded
        return $this->hasMany(WhowePropertyMedia::class, 'property_id')
            ->whereNotNull('Physical_filepath')
            ->select('id', 'property_id', 'Physical_filepath as image');
    }


    return new class($this) extends HasMany {
        public function getResults()
        {
            return DB::table('whowe_properties_image')
                ->where('property_id', $this->parent->id)
                ->whereNotNull('image')
                ->select('id', 'property_id', 'image')
                ->get();
        }

        // Laravel will call addEagerConstraints on a real relation only.
        // This dummy implementation avoids the BadMethodCallException.
        public function addEagerConstraints(array $models) { return $this; }
        public function match(array $models, \Illuminate\Database\Eloquent\Collection $results, $relation) { return $models; }
    };
}
    public function Image360()
    {
        return $this->hasMany(WhowePropertyMedia::class, 'property_id')->select('id','property_id','file_path_360');
    }

// REMOVE select() from base media()
// public function media()
// {
//     return $this->hasMany(WhowePropertyMedia::class, 'property_id');
// }

// Add filtered version
public function media()
{
    return $this->hasMany(WhowePropertyMedia::class, 'property_id')
        ->where(function ($q) {
            $q->whereNotNull('file_path');
        })
        ->select('id', 'property_id', 'file_path', 'file_path_360', 'created_at', 'updated_at');
}

// Keep accessors
public function getImagesAttribute()
{
    return $this->mediaFiltered
        ->whereNotNull('file_path')
        ->pluck('file_path')
        ->filter() // remove nulls just in case
        ->map(fn($path) => $this->makeUrl($path))
        ->values();
}

public function getImages360Attribute()
{
    return $this->mediaFiltered
        ->whereNotNull('file_path_360')
        ->pluck('file_path_360')
        ->filter()
        ->map(fn($path) => $this->makeUrl($path))
        ->values();
}

// Helper to handle full URL or storage path
protected function makeUrl($path)
{
    if (!$path) return null;
    if (filter_var($path, FILTER_VALIDATE_URL)) {
        return $path; // already full URL
    }
    return asset('storage/' . $path);
}
   
    
    public function qrimage()
    {
        return $this->hasMany(QrCodeGenerate::class, 'property_id');
    }
    
      public function enrollment()
    {
        return $this->hasMany(WhoweEnrollment::class,'property_id')->select('id','verification_id','status','property_id')->whereNotIn('status',[4,5,6]);
    }

    public function adminquery()
    {
        return $this->hasMany(whoweLog::class, 'property_id')->where('title','Property Query')->where('sender_name','Admin');
    }
    
     public function selectedamenities()
    {
        return $this->hasMany(WhowePropertyAmenity::class, 'property_id')->where('is_selected', 1);
    }


    // public function adminreject()
    // {
    //     return $this->hasMany(whoweLog::class, 'property_id')->where('title','Property Rejected')->where('sender_name','Admin');
    // }

}
