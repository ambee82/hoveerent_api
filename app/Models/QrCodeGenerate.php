<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QrCodeGenerate extends Model
{
    use HasFactory;
    protected $table = 'qr_code';
    protected $fillable = [
        'property_id',
        'verification_id',
        'owner_id',
        'qr_image',
    ];
}
