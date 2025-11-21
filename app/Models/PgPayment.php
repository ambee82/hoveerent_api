<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PgPayment extends Model
{
    use HasFactory;
    protected $table = 'pg_payment';
    protected $fillable = [
        'user_id',
        'role',
        'razorpay_id',
        'status'
    ];
}
