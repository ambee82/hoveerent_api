<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WelcomeSplash extends Model
{
    use HasFactory;

    protected $table = 'welcome_splash';

    protected $fillable = ['splash1', 'splash2', 'splash3', 'message1', 'message2', 'video'];
}
