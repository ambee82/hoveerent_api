<?php

namespace App\Http\Controllers;
use App\Models\UserLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class UserLogController extends Controller
{
   public function log(
        string $logTitle,
        string $action,
        string $address = null,
        string $url = null,
        int $userId = null
    ): UserLog {
        return UserLog::create([
            'user_id' => $userId ?? Auth::id(),
            'role' => Auth::user()->role ?? '',
            'ip_address' => Request::ip(),
            'log_title' => $logTitle,
            'action' => $action,
            'address' => $address ?? Request::fullUrl(),
            'url' => env('MAIN_URL') . $url,
            'updated_at' => now()
        ]);
    }
}