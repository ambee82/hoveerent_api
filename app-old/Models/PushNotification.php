<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PushNotification extends Model
{
    protected $table = 'push_notification';
    use HasFactory;
    protected $fillable = [
        'user_id',
        'property_id',
        'title',
        'body',
        'message_id',
        'role',
    ];
}
