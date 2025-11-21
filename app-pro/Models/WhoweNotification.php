<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhoweNotification extends Model
{
    use HasFactory;
    protected $fillable = ['tenant_id', 'owner_id', 'message', 'title', 'module','send_role','received_role', 'read', 'acceptance_code','type','property_id','title1'];
    
        public function propertymedia()
{
    return $this->belongsTo(WhowePropertyMedia::class,'property_id','property_id');
}
    
  // Accessor method for created_at field
public function getCreatedAtAttribute($value)
{
    // Convert the timestamp to a DateTime object
    $dateTime = new \DateTime($value);

    // Set the time zone to Indian Standard Time (IST)
    $dateTime->setTimezone(new \DateTimeZone('Asia/Kolkata'));

    // Return the formatted timestamp
    return $dateTime->format('Y-m-d h:i A');
}

// Accessor method for updated_at field
public function getUpdatedAtAttribute($value)
{
    // Convert the timestamp to a DateTime object
    $dateTime = new \DateTime($value);

    // Set the time zone to Indian Standard Time (IST)
    $dateTime->setTimezone(new \DateTimeZone('Asia/Kolkata'));

    // Return the formatted timestamp
    return $dateTime->format('Y-m-d h:i A');
}


}
