<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class whoweLog extends Model
{
    use HasFactory;
    protected $table = 'whowe_log';
    protected $fillable = [
        'owner_id',
        'tenant_id',
        'verification_id',
         'enrollment_id',
        'property_id',
        'title',
        'log_message',
        'date',
        'reject_reason',
        'answer',
        'sender_name',
        'receiver_name'
    ];
}
