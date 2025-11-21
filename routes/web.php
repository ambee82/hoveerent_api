<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\QrCodeController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/
// Route::get('/clear-cache', function() {
//     Artisan::call('optimize:clear');
//     return 'Cache cleared!';
// });

Route::get('/', function () {
    return view('welcome');
});

Route::get('/', [QrCodeController::class, 'show']);


require __DIR__.'/razorpay.php';