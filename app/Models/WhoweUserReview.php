<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhoweUserReview extends Model
{
    use HasFactory;

    protected $table = 'whowe_user_reviews'; // table name

    protected $fillable = [
        'user_id',
        'comment',
        'rating',
    ];


}
