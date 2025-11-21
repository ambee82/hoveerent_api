<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhoweUserProfileImage extends Model
{
    use HasFactory;
    protected $table = 'whowe_user_profile_images';

    protected $fillable = [
        'user_id', 'profile_images',
    ];

    // Define the relationship with the user
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
