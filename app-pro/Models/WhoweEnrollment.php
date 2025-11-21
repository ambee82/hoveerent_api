<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class WhoweEnrollment extends Model
{
    use HasFactory;
    protected $table = 'whowe_enrollment';
    protected $fillable = [
        'start_date',
        'end_date',
        'owner_id',
        'tenant_id',
        'property_id',
        'verification_id',
        'status',
        'initiate_role',
        'reject_reason',
       'veryfied_address',
       'type',
       'room_category',
       'resubmit_count'
        
    ];

    // Define relationships with other models
    public function owner()
    {
        return $this->belongsTo(WhoweUsers::class, 'owner_id');
    }

    public function tenant()
    {
        return $this->belongsTo(WhoweUsers::class, 'tenant_id');
    }

    public function property()
    {
        return $this->belongsTo(WhoweProperty::class, 'property_id');
    }

    public function verification()
    {
        return $this->belongsTo(Verification::class, 'verification_id');
    }
     public function ratings()
    {
        return $this->hasMany(Rating::class);
    }
    
    //   public function resubmitinfo()
    // {
    //     return $this->hasMany(whoweLog::class,'enrollment_id')->select('enrollment_id','verification_id','sender_name','receiver_name','log_message','reject_reason','answer','title','created_at as sender_date','updated_at as receiver_date')->where('title','Entrollment Reject');
    // }
    
    public function resubmitInfo()
{
    $user = Auth::user();
    $userId = $user->id; // Set user ID once

    $query = $this->hasMany(whoweLog::class, 'enrollment_id')
        ->select(
            'enrollment_id',
            'verification_id',
            'sender_name',
            'receiver_name',
            'log_message',
            'reject_reason',
            'answer',
            'title',
            'created_at as sender_date',
            'updated_at as receiver_date'
        )
        ->where('title', 'Entrollment Reject'); // Corrected typo "Entrollment"

    // Check user role and apply the appropriate condition
    if ($user->role == 1) {
        $query->where('owner_id', $userId);
    } else {
        $query->where('tenant_id', $userId);
    }

    return $query;
}
}
