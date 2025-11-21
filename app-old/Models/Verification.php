<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class Verification extends Model
{
    use HasFactory;

    protected $table = 'whowe_verification_tenant_information';

    protected $fillable = [
        'user_id',
        'property_id',
        'job_status',
        'occupant_type',
        'no_of_occupants_adults',
        'no_of_occupants_kids',
        'has_disabled_person',
        'dietary_preference',
         'types_of_vehicle', 
        'additional_information',
        'status',
        'reject_reason',
        'companyName',
        'companyType',
        'officeRegistrationNumber',
        'saveForLaterUse',
        // Add other columns as needed
        'room_category',
        'gender',
         'resubmit_count'
    ];
 protected $casts = [
        'types_of_vehicle' => 'array', 
          'room_category' => 'array', 
    ];
    // Define relationships if any
    public function user()
    {
        return $this->belongsTo(WhoweUsers::class);
    }

    public function property()
    {
        return $this->belongsTo(WhoweProperty::class, 'property_id');
    }
     public function location()
    {
        return $this->hasOne(WhowePropertyLocation::class, 'property_id');
    }



    public function amenities()
    {
        return $this->hasMany(WhowePropertyAmenity::class, 'property_id');
    }



    public function media()
    {
        return $this->hasMany(WhowePropertyMedia::class, 'property_id');
    }
      public function enrollment()
    {
        return $this->hasMany(WhoweEnrollment::class,'verification_id')->select('id','verification_id','status')->whereNotIn('status',[4,5,6]);
    }
    
    // public function resubmitinfo()
    // {
    //     return $this->hasMany(whoweLog::class,'verfication_id')->select('verfication_id','sender_name','receiver_name','log_message','reject_reason','answer');
    // }
    // public function resubmitinfo()
    // {
    //     return $this->hasMany(whoweLog::class,'verification_id')->select('verification_id','sender_name','receiver_name','log_message','reject_reason','answer','title','created_at as sender_date','updated_at as receiver_date')->where('title','Verification Request Rejected')->orwhere('title','Verification Query');
    // }
    
     public function resubmitInfo()
    {
        $user = Auth::user();
        $userId = $user->id; // Set user ID once
    
        $query = $this->hasMany(whoweLog::class, 'verification_id')
        ->select('verification_id','sender_name','receiver_name','log_message','reject_reason','answer','title','created_at as sender_date','updated_at as receiver_date')
        ->where('title','Verification Request Rejected')->orwhere('title','Verification Query');
    
        // Check user role and apply the appropriate condition
        if ($user->role == 1) {
            $query->where('owner_id', $userId);
        } else {
            $query->where('tenant_id', $userId);
        }
    
        return $query;
    }
}
