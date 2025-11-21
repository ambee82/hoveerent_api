<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RazorpayController;
use App\Http\Controllers\SubscriptionController;


// ======================= Razor Pay ========================================
// Route::get('api/razorpay-payments', [RazorpayController::class, 'getPayments']);
Route::get('api/razorpay-invoice/{invoice}', [RazorpayController::class, 'getInvoice']);
// Route::get('api/razorpay-user-payments/{id}', [RazorpayController::class, 'getUserPayments']);
// ======================= Subscription Plans ========================================
Route::get('api/subscription-plans', [SubscriptionController::class, 'subscriptions']);