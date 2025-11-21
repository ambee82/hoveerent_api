<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhoweFavourites extends Model
{
    use HasFactory;
    protected $table = 'favourites';
    protected $fillable = [
        'user_id',
        'property_id'
    ];

    public function media()
    {
        return $this->hasMany(WhowePropertyMedia::class, 'property_id','property_id')->select('id','property_id','file_name','file_path','created_at','updated_at');
    }
    public function location()
    {
        return $this->hasOne(WhowePropertyLocation::class, 'property_id','property_id');
    }

  
    public function amenities()
    {
        return $this->hasMany(WhowePropertyAmenity::class, 'property_id','property_id')->where('is_selected', 1);
    }

    public function propertyVerifications()
    {
        return $this->hasMany(Verification::class, 'property_id','property_id');
    }
      public function property(){
        return $this->hasOne(WhoweProperty::class, 'id','property_id');    
    }
    
     public function propertyType()
    {
        return $this->belongsTo(WhowePropertyType::class, 'property_type');
    }

    //   public function bedroom()
    // {
    //     return $this->belongsTo(WhoweBhk::class, 'bedrooms');
    // }

}
