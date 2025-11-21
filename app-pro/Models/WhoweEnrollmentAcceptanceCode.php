<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhoweEnrollmentAcceptanceCode extends Model
{
    use HasFactory;

    protected $table = 'whowe_enrollment_acceptancecode';

    protected $fillable = [
        'enrollment_id',
        'owner_id',
        'tenant_id',
        'acceptance_code',
        'expire_at',
    ];
}
