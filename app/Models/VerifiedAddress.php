<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VerifiedAddress extends Model
{
    use HasFactory;
    protected $table = 'verified_address';
    protected $fillable = [
        'user_id',
        'address1',
        'address2',
        'city',
        'state',
        'country',
        'pincode',
         'pincode_l'
    ];
}
