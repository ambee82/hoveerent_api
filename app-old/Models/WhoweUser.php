<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
//use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class WhoweUser extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
    protected $table = 'whowe_users';
    protected $primaryKey = 'id';
    protected $fillable = [
        'whowe_id',
        'first_name',
        'last_name',
        'email',
        'dob',
        'mobile_no',
        'pincode',
        'profile_images',
        'government_proof_image',
        'terms_accepted',
        'government_proof',
        'role',
        'address1',
        'address2',
        'city',
        'state',
        'country',
        'latitude',
        'longitude',
        'w_verfied',
         'fcm_token',
        'pincode_l',
        'is_new_address',
        'user_verified',
        'platform'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    protected static $logAttributes = ['*'];

    protected static $logName = 'whowe_users';

    public function testimonials()
    {
        return $this->hasMany(WhoweTestimonial::class);
    }
    public function verifications()
    {
        return $this->hasMany(Verification::class, 'user_id');
    }
}
