<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhoweTestimonial extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'testimonial'];

    public function user()
    {
        return $this->belongsTo(WhoweUsers::class);
    }
}
