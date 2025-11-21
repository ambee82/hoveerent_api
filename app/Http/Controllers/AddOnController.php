<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\NotificationController;
use App\Models\PgPayment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\PaymentMail;
use App\Mail\PgPaymentMail;
use App\Mail\AddOnMail;
use App\Mail\RatingPaymentMail;


class AddOnController extends Controller
{

public function planAddOn()
{
    $user = Auth::user();
    $role = ($user->role == 1) ? 'Owner' : 'Tenant';
    // Get add-on details by calling the userAddOn function
    $addOnDetails = $this->getUserAddOnDetails($user);
    // First check if user has any active payment method
    $userPayments = DB::table('payment_method')
        ->where('user_id', $user->id)
        ->where('role', $role)
        ->where('active', 1)
        ->first();

    // If no active plan found, get the free plan (where price = 0)
    if (!$userPayments) {
        $freePlan = DB::table('whowe_subscription_plans')
            ->where('price', 0)
            ->first();

        if (!$freePlan) {
            return response()->json([
                'success' => false,
                'message' => 'Free plan not found'
            ], 404);
        }

        // Calculate free plan expiry date (1 year from user creation date by default)
        $freePlanExpiry = \Carbon\Carbon::parse($user->created_at)->addYears($freePlan->duration ?? 1);
        $isFreePlanExpired = now()->greaterThan($freePlanExpiry);

        // Prepare free plan response with all fields
        $freePlanResponse = [
            'Plan_id' => $freePlan->id,
            'Plan_price' => $freePlan->price,
            'name' => $freePlan->name,
            'expiry_date' => $freePlanExpiry->format('Y-m-d'), // Only date portion
            'is_expired' => $isFreePlanExpired,
            'property_post_limit' => $freePlan->property_post_limit,
            'add_on_post_price' => $freePlan->add_on_post_limit_price,
            'property_verification_limit' => $freePlan->property_verification_limit,
            'add_on_verification_limit_price' => $freePlan->add_on_verification_limit_price,
            'property_owner_verification_limit' => $freePlan->property_owner_verification_limit ?? '',
            'add_on_owner_verification_limit_price' => $freePlan->add_on_owner_verification_limit_price ?? '',
            'pg_room_price' => $freePlan->single_room_limit_price ?? "80",
            'image' => $freePlan->image,
            'color_code' => $freePlan->color_code,
            'Limits' => $addOnDetails,
        ];

        // Prepare addOnBox with all fields
        $addOnBox = [
            'plan_name' => $freePlan->name,
            'plan_id' => $freePlan->id,
            'add_on_post_price' => $freePlan->add_on_post_limit_price ?? '',
            'add_on_verification_limit_price' => (int)$freePlan->add_on_verification_limit_price ?? '',
            'add_on_owner_verification_limit_price' => (int)$freePlan->add_on_owner_verification_limit_price ?? '',
            'pg_room_price' => (int)$freePlan->single_room_limit_price ?? ''
        ];

        // Fetch add-on history
        $addOnHistory = DB::table('whowe_subscription_add_on')
            ->where('user_id', $user->id)
            ->where('role', $user->role)
            ->get();

        $filteredAddOnHistory = $addOnHistory->map(function ($item) use ($freePlanExpiry, $freePlan) {
            $itemArray = (array)$item;
            
            $itemArray['expiry_date'] = $freePlanExpiry->format('Y-m-d'); // Only date portion
            $itemArray['name'] = $freePlan->name;
            
            if (isset($itemArray['status'])) {
                $itemArray['status'] = ucfirst(strtolower($itemArray['status']));
            }
            
            return (object)$itemArray;
        });

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'role' => $user->role,
            ],
            'userCurrentActivePlan' => $freePlanResponse,
            'addOnBox' => $addOnBox,
            'addOnHistory' => $filteredAddOnHistory,
            // 'is_free_plan' => true
        ], 200);
    }

    // Original logic for users with active plans
    $userSubscriptionPlans = DB::table('whowe_subscription_plans')
        ->where('id', $userPayments->plan_id)
        ->first();

        // dd($userSubscriptionPlans);

    // Fetch add-on history from the database
    $addOnHistory = DB::table('whowe_subscription_add_on')
        ->where('user_id', $user->id)
        ->where('role', $user->role)
        ->get();

    $filteredAddOnHistory = $addOnHistory->map(function ($item) use ($userPayments) {
        $itemArray = (array)$item;
        $itemArray['expiry_date'] = \Carbon\Carbon::parse($userPayments->expiry_date)->format('Y-m-d'); // Only date portion
        $itemArray['name'] = $userPayments->name;
        
        if (isset($itemArray['status'])) {
            $itemArray['status'] = ucfirst(strtolower($itemArray['status']));
        }
        
        return (object)$itemArray;
    });

    // Prepare the base plan data with all fields
    $userCurrentActivePlan = [
        'Plan_id' => $userSubscriptionPlans->id,
        'Plan_price' => $userPayments->price,
        'name' => $userSubscriptionPlans->name,
        'expiry_date' => \Carbon\Carbon::parse($userPayments->expiry_date)->format('Y-m-d'), // Only date portion
        'is_expired' => now()->greaterThan(\Carbon\Carbon::parse($userPayments->expiry_date)),
        'property_post_limit' => $userSubscriptionPlans->property_post_limit,
        'add_on_post_price' => $userSubscriptionPlans->add_on_post_limit_price,
        'property_verification_limit' => $userSubscriptionPlans->property_verification_limit,
        'add_on_verification_limit_price' => $userSubscriptionPlans->add_on_verification_limit_price,
        'property_owner_verification_limit' => $userSubscriptionPlans->property_owner_verification_limit,
        'add_on_owner_verification_limit_price' => $userSubscriptionPlans->add_on_owner_verification_limit_price,
        'image' => $userSubscriptionPlans->image,
        'color_code' => $userSubscriptionPlans->color_code,
        'pg_room_price' => $userSubscriptionPlans->single_room_limit_price,
        'Limits' => $addOnDetails,
    ];

    // Prepare addOnBox with all fields
    $addOnBox = [
        'plan_name' => $userCurrentActivePlan['name'],
        'plan_id' => $userCurrentActivePlan['Plan_id'],
        'add_on_post_price' => $userCurrentActivePlan['add_on_post_price'] ?? null,
        'add_on_verification_limit_price' => (int)$userCurrentActivePlan['add_on_verification_limit_price'] ?? null,
        'add_on_owner_verification_limit_price' => (int)$userCurrentActivePlan['add_on_owner_verification_limit_price'] ?? null,
        'pg_room_price' =>  (int)$userCurrentActivePlan['pg_room_price'] ?? null
    ];

    

    return response()->json([
        'success' => true,
        'user' => [
            'id' => $user->id,
            'role' => $user->role,
        ],
        'userCurrentActivePlan' => $userCurrentActivePlan,
        'addOnBox' => $addOnBox,
        'addOnHistory' => $filteredAddOnHistory,
        // 'is_free_plan' => false
    ], 200);
}

protected function getUserAddOnDetails($user)
{
    $roleId = $user->role; // 1 for owner, 2 for tenant
    $isTenant = ($roleId == 2);
    $roleName = $isTenant ? 'tenant' : 'owner';

    // 1. Get free plan limits
    $freePlan = DB::table('whowe_subscription_plans')
        ->where('price', 0)
        ->first();

    // 2. Get active payment method with plan details
    $activePlan = DB::table('payment_method as pm')
        ->where('pm.user_id', $user->id)
        ->where('pm.role', $roleName)
        ->where('pm.active', 1)
        ->where(function($query) {
            $query->whereNull('pm.expiry_date')
                  ->orWhere('pm.expiry_date', '>=', now());
        })
        ->join('whowe_subscription_plans as sp', 'pm.plan_id', '=', 'sp.id')
        ->select('sp.*', 'pm.expiry_date')
        ->first();

    // 3. Get inactive payment methods total verifications
    $inactivePlansTotal = DB::table('payment_method as pm')
        ->join('whowe_subscription_plans as sp', 'sp.id', '=', 'pm.plan_id')
        ->where('pm.user_id', $user->id)
        ->where('pm.role', $roleName)
        ->where('pm.active', 0)
        ->sum($isTenant ? 'sp.property_verification_limit' : 'sp.property_owner_verification_limit');

    // 4. Get ALL add-ons
    $addOnHistory = DB::table('whowe_subscription_add_on')
        ->where('user_id', $user->id)
        ->where('role', $roleId)
        ->orderBy('created_at', 'DESC')
        ->get();

    $addOnTotalVerifications = $addOnHistory->sum($isTenant ? 'property_verification_limit' : 'property_owner_verification_limit');
    $addOnTotalPosts = $isTenant ? 0 : $addOnHistory->sum('property_post_limit');

    // Calculate total allowed limits
    $totalAllowedVerifications = ($freePlan->{$isTenant ? 'property_verification_limit' : 'property_owner_verification_limit'} ?? 0)
                              + ($activePlan->{$isTenant ? 'property_verification_limit' : 'property_owner_verification_limit'} ?? 0)
                              + $inactivePlansTotal
                              + $addOnTotalVerifications;

    $totalAllowedPosts = $isTenant ? 0 : (
        ($freePlan->property_post_limit ?? 0)
        + ($activePlan->property_post_limit ?? 0)
        + $addOnTotalPosts
    );

    if ($user->role == 1) { // Owner
        $usedVerifications = DB::table('whowe_verification_tenant_information')
            ->where('owner_id', $user->id)
            ->where(function($query) {
                $query->whereIn('status', [1, 2, 3])  // Status 1, 2, or 3
                      ->orWhere(function($subQuery) {
                          $subQuery->where('status', 0)  // Status 0
                                   ->whereNotNull('reject_reason');  // With reject_reason
                      })
                      ->orWhere('view_status', 1);  // Or viewed
            })
            ->count();
            
    } elseif ($user->role == 2) { // Tenant
        $usedVerifications = DB::table('whowe_verification_tenant_information')
            ->where('user_id', $user->id)
            ->count();
    } 

    $usedPosts = $isTenant 
        ? 0 
        : DB::table('whowe_properties')
            ->where('user_id', $user->id)
            ->where('is_active', 2)
            ->whereIn('status', [5,6])
            ->count();

    // Calculate remaining counts
    $remainingVerifications = max(0, $totalAllowedVerifications - $usedVerifications);
    $remainingPosts = $isTenant ? 0 : max(0, $totalAllowedPosts - $usedPosts);

    // Prepare post data (explicit null for tenants)
    $postData = $isTenant 
        ? [
            'used' => 0,
            'total_allowed' => 0,
            'remaining' => 0
        ]
        : [
            'used' => $usedPosts,
            'total_allowed' => $totalAllowedPosts,
            'remaining' => $remainingPosts
        ];

    return [
        'post' => $postData,
        'verification' => [
            'used' => $usedVerifications,
            'total_allowed' => $totalAllowedVerifications,
            'remaining' => $remainingVerifications
        ]
    ];
}


    public function storeRazorpayPayment(Request $request)
    {
        try {
            // Validate the request data
            $request->validate([
                'razorpay_payment_id' => 'required|string',
                'plan_id' => 'required|integer',
                'add_on_price' => 'required|numeric',
                'property_post_limit' => 'nullable|integer',
                'property_verification_limit' => 'nullable|integer',
                'property_owner_verification_limit' => 'nullable|integer',
            ]);
    
            $user = Auth::user();

            // Generate a unique invoice number
            $invoiceBase = 'INV-AD-ON' . date('Ymd') . '-' . str_pad($user->id, 3, '0', STR_PAD_LEFT);
            $counter = 0;
            do {
                $invoiceNumber = $counter === 0 ? $invoiceBase : $invoiceBase . '-' . $counter;
                $existingInvoice = DB::table('whowe_subscription_add_on')->where('invoice', $invoiceNumber)->first();
                $counter++;
            } while ($existingInvoice);

            // Assuming the payment is successful if the Razorpay payment ID is present
            $paymentStatus = $request->input('razorpay_payment_id') ? 'paid' : 'not paid';

    
            // Insert data into the database
           $paymentId = DB::table('whowe_subscription_add_on')->insertGetId([
                'user_id' => $user->id,
                'invoice' => $invoiceNumber, // Add the generated unique invoice number
                'status'  => $paymentStatus, // Set the payment status
                'plan_id' => $request->input('plan_id'),
                'role' => $user->role,
                'add_on_price' => $request->input('add_on_price'),
                'razor_pay_id' => $request->input('razorpay_payment_id'),
                'property_post_limit' => $request->input('property_post_limit'),
                'property_verification_limit' => $request->input('property_verification_limit'),
                'property_owner_verification_limit' => $request->input('property_owner_verification_limit'),
                // 'expiry_date' => 
                'device' => 'app',
                'created_at' => now(),
            ]);

             // Get payment and user data
                $payment = DB::table('whowe_subscription_add_on')->where('id', $paymentId)->first();
                $user = DB::table('whowe_users')->where('id', $user->id)->first();

                // Generate PDF
                $pdf = Pdf::loadView('add_on_invoice_template', [
                    'Invoice' => $payment,
                    'user' => $user
                ]);
                
                $invoicePath = 'add_on_invoices/' . $invoiceNumber . '.pdf';
                Storage::put($invoicePath, $pdf->output());
                DB::table('whowe_subscription_add_on')
                    ->where('id', $paymentId)
                    ->update([
                        'invoice_path' => $invoicePath,
                    ]);
               $mail_trigger = DB::table('mail_controller')
        ->where('name','mail')
        ->where('platform','app')
        ->first();
        if($mail_trigger->status == 'true'){
            Mail::to($user->email)->send(new AddOnMail($user, $payment, $invoicePath));
        }
            $notify = new NotificationController();
            $title = "🎉 Payment Confirmed!";
            $body = "Your add-on has been successfully purchased! Check the My Payments page for more details.";
            $image = null;
            $token = $user->fcm_token;
            $response = $notify->PushNotification($title, $body, $token, $image);
            // Return a success response
            return response()->json([
                'success' => true,
                'message' => 'Payment successful!'
            ], 200);
    
        } catch (\Exception $e) {
            // Log the error and return a failure response
            \Log::error('Error storing Razorpay payment: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while processing your payment.'
            ], 500);
        }
    }


//    public function handleCancellationAddOn(Request $request)
// {
//     $user = Auth::user();
    
//     try {
//         // Validate the request data
//         $request->validate([
//             'add_on_price' => 'required|numeric|min:0',
//         ]);

//         if (!$user) {
//             return response()->json([
//                 'success' => false,
//                 'message' => 'User not authenticated.'
//             ], 401);
//         }

//         // Free plan details
//         $freePlan = DB::table('whowe_subscription_plans')
//             ->where('price', 0)
//             ->first();

//         // Active plan details
//         $activePlan = DB::table('payment_method as pm')
//             ->where('pm.user_id', $user->id)
//             ->where('pm.role', 'owner')
//             ->where('pm.active', 1)
//             ->where(function($query) {
//                 $query->whereNull('pm.expiry_date')
//                     ->orWhere('pm.expiry_date', '>=', now());
//             })
//             ->join('whowe_subscription_plans as sp', 'pm.plan_id', '=', 'sp.id')
//             ->select('sp.*', 'pm.expiry_date')
//             ->first();

//         // Free plan expiry calculation
//         $freePlanExpiry = null;
//         $isFreePlanExpired = false;
//         if (!$activePlan && $freePlan) {
//             $freePlanExpiry = \Carbon\Carbon::parse($user->created_at)->addYears($freePlan->duration ?? 1);
//             $isFreePlanExpired = now()->greaterThan($freePlanExpiry);
//         }

//         // User plan data
//         $userPlan = $activePlan ? (object)[
//             'id' => $activePlan->id,
//             'name' => $activePlan->name,
//             'price' => $activePlan->price,
//             'user_id' => $user->id,
//             'plan_id' => $activePlan->id,
//             'duration' => $activePlan->duration,
//             'duration_type' => $activePlan->duration_type,
//             'invoice' => null,
//             'role' => 'owner',
//             'active' => 1,
//             'is_free' => false,
//             'expiry_date' => $activePlan->expiry_date,
//             'is_expired' => ($activePlan->expiry_date && now()->greaterThan($activePlan->expiry_date))
//         ] : (object)[
//             'id' => $freePlan->id ?? 0,
//             'name' => $freePlan->name ?? 'Basic Free Plan',
//             'price' => 0,
//             'user_id' => $user->id,
//             'plan_id' => $freePlan->id ?? 0,
//             'duration' => $freePlan->duration ?? 1,
//             'duration_type' => $freePlan->duration_type ?? 'year',
//             'invoice' => null,
//             'role' => 'owner',
//             'active' => 0,
//             'is_free' => true,
//             'expiry_date' => $freePlanExpiry,
//             'is_expired' => $isFreePlanExpired
//         ];

//         // Check if user has any valid plan
//         if ($userPlan->is_expired) {
//             return response()->json([
//                 'success' => false,
//                 'message' => 'Your plan has expired. Please renew your subscription.'
//             ], 400);
//         }

//         // Insert cancellation record
//         $paymentData = [
//             'user_id' => $user->id,
//             'status' => 'Failed',
//             'role' => $user->role,
//             'plan_id' => $userPlan->plan_id,
//             'add_on_price' => $validated['price'] ?? 0,
//             'property_verification_limit' => $request->input('property_verification_limit') ?? 0,
//             'property_owner_verification_limit' => $request->input('property_owner_verification_limit') ?? 0,
//             'property_post_limit' => $request->input('property_post_limit') ?? 0,
//             'created_at' => now(),
//         ];

//         $paymentId = DB::table('whowe_subscription_add_on')->insertGetId($paymentData);

//         if (!$paymentId) {
//             throw new \Exception("Failed to insert cancellation record");
//         }

//         // Get user data for notification
//         $userData = DB::table('whowe_users')->where('id', $user->id)->first();

//         // Prepare payment data for email
//         $emailPaymentData = (object) [
//             'add_on_price' => $validated['price'] ?? 0,
//             'verification_limit' => $request->input('property_verification_limit') ?? 0,
//             'property_owner_verification_limit' => $request->input('property_owner_verification_limit') ?? 0,
//             'post_limit' => $request->input('property_post_limit') ?? 0,
//             'status' => 'Failed',
//             'created_at' => now()->toDateTimeString(),
//         ];

//         $mailTrigger = DB::table('mail_controller')->where('id', 1)->first();

//         if ($mailTrigger && $mailTrigger->status === 'true') {
//             try {
//                 Mail::send('emails.add_on_payment_cancellation', [
//                     'userData' => $userData,
//                     'paymentData' => $emailPaymentData,
//                     'verificationLimit' => $validated['verification_limit'] ?? 0,
//                     'postLimit' => $validated['post_limit'] ?? 0,
//                 ], function ($message) use ($userData) {
//                     $message->to($userData->email)
//                         ->subject('Payment Cancelled –  Tenancy Request Add-On');
//                 });
//             } catch (\Exception $e) {
//                 Log::error('Email sending failed', ['error' => $e->getMessage()]);
//             }
//         }



//         return response()->json([
//             'success' => true,
//             'message' => 'Add-on payment cancelled successfully',
//             'payment_id' => $paymentId,
//             'plan_details' => $userPlan
//         ], 400);

//     } catch (\Illuminate\Validation\ValidationException $e) {
//         return response()->json([
//             'success' => false,
//             'message' => 'Validation error',
//             'errors' => $e->errors()
//         ], 422);
        
//     } catch (\Exception $e) {
//         \Log::error('Payment cancellation error', [
//             'user_id' => $user ? $user->id : null,
//             'error' => $e->getMessage(),
//             'trace' => $e->getTraceAsString(),
//             'request' => $request->all()
//         ]);
        
//         return response()->json([
//             'success' => false,
//             'message' => 'Payment cancellation failed: ' . $e->getMessage()
//         ], 500);
//     }
// }
public function handleCancellationAddOn(Request $request)
{
    $user = Auth::user();
    
    Log::info('Cancellation request received', ['user_id' => $user ? $user->id : null, 'request' => $request->all()]);
    
    try {
        // Validate the request data
        $validated = $request->validate([
            'price' => 'nullable|numeric',
            'verification_limit' => 'nullable|integer',
            'post_limit' => 'nullable|integer',
        ]);

        if (!$user) {
            Log::warning('Unauthenticated user attempted cancellation');
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated.'
            ], 401);
        }

        // Free plan details
        $freePlan = DB::table('whowe_subscription_plans')
            ->where('price', 0)
            ->first();

        // Active plan details
        $activePlan = DB::table('payment_method as pm')
            ->where('pm.user_id', $user->id)
            ->where('pm.role', 'owner')
            ->where('pm.active', 1)
            ->where(function ($query) {
                $query->whereNull('pm.expiry_date')
                    ->orWhere('pm.expiry_date', '>=', now());
            })
            ->join('whowe_subscription_plans as sp', 'pm.plan_id', '=', 'sp.id')
            ->select('sp.*', 'pm.expiry_date')
            ->first();

        // Free plan expiry calculation
        $freePlanExpiry = null;
        $isFreePlanExpired = false;
        if (!$activePlan && $freePlan) {
            $freePlanExpiry = \Carbon\Carbon::parse($user->created_at)->addYears($freePlan->duration ?? 1);
            $isFreePlanExpired = now()->greaterThan($freePlanExpiry);
        }

        // User plan data
        $userPlan = $activePlan ? (object)[
            'id' => $activePlan->id,
            'name' => $activePlan->name,
            'price' => $activePlan->price,
            'user_id' => $user->id,
            'plan_id' => $activePlan->id,
            'duration' => $activePlan->duration,
            'duration_type' => $activePlan->duration_type,
            'invoice' => null,
            'role' => 'owner',
            'active' => 1,
            'is_free' => false,
            'expiry_date' => $activePlan->expiry_date,
            'is_expired' => ($activePlan->expiry_date && now()->greaterThan($activePlan->expiry_date))
        ] : (object)[
            'id' => $freePlan->id ?? 0,
            'name' => $freePlan->name ?? 'Basic Free Plan',
            'price' => 0,
            'user_id' => $user->id,
            'plan_id' => $freePlan->id ?? 0,
            'duration' => $freePlan->duration ?? 1,
            'duration_type' => $freePlan->duration_type ?? 'year',
            'invoice' => null,
            'role' => 'owner',
            'active' => 0,
            'is_free' => true,
            'expiry_date' => $freePlanExpiry,
            'is_expired' => $isFreePlanExpired
        ];

        Log::info('User plan details', ['userPlan' => (array)$userPlan]);

        if ($userPlan->is_expired) {
            Log::warning('Plan expired for user', ['user_id' => $user->id]);
            return response()->json([
                'success' => false,
                'message' => 'Your plan has expired. Please renew your subscription.'
            ], 400);
        }

        // Insert cancellation record
        $paymentData = [
            'user_id' => $user->id,
            'status' => 'Failed',
            'role' => $user->role,
            'plan_id' => $userPlan->plan_id,
            'add_on_price' => $validated['price'] ?? 0,
            'property_verification_limit' => $request->input('property_verification_limit') ?? 0,
            'property_owner_verification_limit' => $request->input('property_owner_verification_limit') ?? 0,
            'property_post_limit' => $request->input('property_post_limit') ?? 0,
            'created_at' => now(),
        ];

        $paymentId = DB::table('whowe_subscription_add_on')->insertGetId($paymentData);

        if (!$paymentId) {
            throw new \Exception("Failed to insert cancellation record");
        }

        // Get user data for notification
        $userData = DB::table('whowe_users')->where('id', $user->id)->first();

        // Prepare payment data for email
        $emailPaymentData = (object) [
            'add_on_price' => $validated['price'] ?? 0,
            'verification_limit' => $request->input('property_verification_limit') ?? 0,
            'property_owner_verification_limit' => $request->input('property_owner_verification_limit') ?? 0,
            'post_limit' => $request->input('property_post_limit') ?? 0,
            'status' => 'Failed',
            'created_at' => now()->toDateTimeString(),
        ];

        $mailTrigger = DB::table('mail_controller')->where('id', 1)->first();

        if ($mailTrigger && $mailTrigger->status === 'true') {
            try {
                Mail::send('emails.add_on_payment_cancellation', [
                    'userData' => $userData,
                    'paymentData' => $emailPaymentData,
                    'verificationLimit' => $validated['verification_limit'] ?? 0,
                    'postLimit' => $validated['post_limit'] ?? 0,
                ], function ($message) use ($userData) {
                    $message->to($userData->email)
                        ->subject('Payment Cancelled –  Tenancy Request Add-On');
                });
            } catch (\Exception $e) {
                Log::error('Email sending failed', ['error' => $e->getMessage()]);
            }
        }

        $url = auth()->user()->role == 1 ? 'owner/payments' : 'payments-list';

        return response()->json([
            'success' => true,
            'message' => 'Add-on payment cancelled successfully',
            'payment_id' => $paymentId,
            'plan_details' => $userPlan,
            'redirect_url' => $url
        ], 200);

    } catch (\Exception $e) {
        Log::error('Payment cancellation error', [
            'user_id' => $user ? $user->id : null,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
            'request' => $request->all()
        ]);
        
        return response()->json([
            'success' => false,
            'message' => 'Payment cancellation failed: ' . $e->getMessage()
        ], 500);
    }
}


    public function storeRatingPayment(Request $request)
{
    try {
        $validated = $request->validate([
            'razorpay_payment_id' => 'required',
            'device' => 'required',
            // 'user_id' => 'required',
            // 'role' => 'required',
            'price' => 'required',
        ]);
    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'success' => false,
            'errors' => $e->errors(),
            'message' => 'Validation failed'
        ], 422);
    }

    $invoiceBase = 'INV-RAT' . date('Ymd') . '-' . str_pad(auth()->user()->id, 3, '0', STR_PAD_LEFT);
    $counter = 0;

    do {
        $invoiceNumber = $counter === 0 ? $invoiceBase : $invoiceBase . '-' . $counter;
        $existingInvoice = DB::table('rating_payment')->where('invoice', $invoiceNumber)->first();
        $counter++;
    } while ($existingInvoice);

    // Insert payment
    $paymentId = DB::table('rating_payment')->insertGetId([
        'razorpay_id' => $validated['razorpay_payment_id'],
        'invoice' => $invoiceNumber,
        'price' => $validated['price'],
        'device' => $validated['device'],
        'user_id' => auth()->user()->id,
        'role' => auth()->user()->role,
        'status' => 'Paid',
        'count' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $user = Auth::user();

   // Get the payment and user data for the invoice
    $payment = DB::table('rating_payment')->where('id', $paymentId)->first();
    $user = DB::table('whowe_users')->where('id',$user->id)->first();

    // Generate PDF
    $pdf = Pdf::loadView('rating_invoice_template', [
        'Invoice' => $payment,
        'user' => $user
    ]);
    
    $invoicePath = 'rating_invoices/' . $invoiceNumber . '.pdf';
    Storage::put($invoicePath, $pdf->output());
      DB::table('rating_payment')
        ->where('id', $paymentId)
        ->update([
            'invoice_path' => $invoicePath,
        ]);


    $notify = new NotificationController();
    $title = "🎉 Payment Confirmed!";
    $body = "You can now check out reviews from the tenant.";
    $image = null;
    $token = $user->fcm_token;
    $response = $notify->PushNotification($title, $body, $token, $image);
       $mail_trigger = DB::table('mail_controller')
        ->where('name','mail')
        ->where('platform','app')
        ->first();
        if($mail_trigger->status == 'true'){
    Mail::to($user->email)->send(new RatingPaymentMail($user, $payment, $invoicePath));
    return response()->json([
        'success' => true,
        'message' => 'Payment recorded successfully',
        'invoice' => $invoiceNumber
    ]);
}
}


public function handleCancellationRating(Request $request)
{
    try {
        $validated = $request->validate([
            'price' => 'required|numeric',  // Added numeric validation
        ]);
    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'success' => false,
            'errors' => $e->errors(),
            'message' => 'Validation failed'
        ], 422);
    }

    // Check if user is authenticated
    if (!auth()->check()) {
        return response()->json([
            'success' => false,
            'message' => 'User not authenticated'
        ], 401);
    }

    try {
        // Insert payment
        $paymentId = DB::table('rating_payment')->insertGetId([
            'price' => $validated['price'],
            'user_id' => auth()->id(),  // More efficient than auth()->user()->id
            'role' => auth()->user()->role,
            'status' => 'Failed',
            'device' => 'app',
            'count' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = Auth::user();
        // Get the payment and user data for the invoice
        $payment = DB::table('rating_payment')->where('id', $paymentId)->first();
        $userData = DB::table('whowe_users')->where('id', $user->id)->first();

          // Prepare payment data object for email
            $paymentDataForEmail = (object) [
                'add_on_price' => $validated['price'], // Map 'price' to 'add_on_price' for template compatibility
                'status' => 'Failed',
                'created_at' => now()->toDateTimeString(),
            ];

            // Send cancellation email
               $mail_trigger = DB::table('mail_controller')
        ->where('name','mail')
        ->where('platform','app')
        ->first();
        if($mail_trigger->status == 'true'){
            Mail::send('emails.rating_payment_cancellation', [
                'userData' => $userData,
                'paymentId' => $paymentDataForEmail
            ], function ($message) use ($userData) {
                $message->to($userData->email)
                        ->subject('Payment Cancellation Confirmation');
            });
        }

        
        if ($user && !empty($user->fcm_token)) {
            $notify = new NotificationController();
            $title = "Payment cancelled";
            $body = "Your payment has been cancelled";
            $image = null;
            $token = $user->fcm_token;
            $response = $notify->PushNotification($title, $body, $token, $image);
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment cancellation recorded successfully'
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'An error occurred while processing your request',
            'error' => $e->getMessage()
        ], 500);
    }
}


public function ratingPayments()
{
    $user = Auth::user();
    $allPayments = DB::table('rating_payment')->where('user_id', $user->id)->get();
  
    if ($allPayments->isEmpty()) {
        return response()->json([
            'success' => false,
            'message' => 'Payments not found',
            'data' => [],
        ]);
    } else {
        return response()->json([
            'success' => true,
            'message' => 'Payments retrieved successfully',
            'data' => $allPayments,
        ]);
    }
}


public function storePgPayment(Request $request)
{
    $validatedData = $request->validate([
        'razorpay_id' => 'nullable|string',
        'property_id' => 'nullable|integer',
        'status' => 'required|string|in:Paid,Failed',
        'price' => 'nullable|numeric',
        'addon_single_room_limit' => 'nullable',
        'addon_double_room_limit' => 'nullable',
        'addon_triple_room_limit' => 'nullable',
    ]);

    $user = Auth::user();
    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'User not authenticated'
        ], 401);
    }

    // Generate invoice number
    $invoiceBase = 'INV-PG' . date('Ymd') . '-' . str_pad($user->id, 3, '0', STR_PAD_LEFT);
    $counter = 0;
    $invoiceNumber = $invoiceBase;

    do {
        if ($counter > 0) {
            $invoiceNumber = $invoiceBase . '-' . $counter;
        }
        $existingInvoice = DB::table('pg_payment')->where('invoice', $invoiceNumber)->first();
        $counter++;
        
        // Prevent infinite loop
        if ($counter > 100) {
            throw new \Exception('Unable to generate unique invoice number');
        }
    } while ($existingInvoice);

    // Get active plan
    $activePlan = DB::table('payment_method as pm')
        ->where('pm.user_id', $user->id)
        ->where('pm.role', 'owner')
        ->where('pm.active', 1)
        ->where(function($query) {
            $query->whereNull('pm.expiry_date')
                ->orWhere('pm.expiry_date', '>=', now());
        })
        ->join('whowe_subscription_plans as sp', 'pm.plan_id', '=', 'sp.id')
        ->select('sp.*', 'pm.expiry_date')
        ->first();

    try {
        // Save payment record
        $payment = new PgPayment();
        $payment->user_id = $user->id;
        $payment->invoice = $invoiceNumber;
        $payment->role = $user->role;
        $payment->razorpay_id = $validatedData['razorpay_id'] ?? null;
        $payment->property_id = $validatedData['property_id'] ?? null;
        $payment->plan_id = $activePlan->id ?? null;
        $payment->price = $validatedData['price'] ?? 0;
        $payment->device = 'app';
        $payment->status = $validatedData['status'];
        $payment->single_room_limit = $validatedData['addon_single_room_limit'] ?? 0;
        $payment->double_room_limit = $validatedData['addon_double_room_limit'] ?? 0;
        $payment->triple_room_limit = $validatedData['addon_triple_room_limit'] ?? 0;
        $payment->save();

        // Generate and save PDF invoice
        try {
            $pdf = Pdf::loadView('pg_invoice_template', [
                'Invoice' => $payment,
                'user' => $user
            ]);
            $invoicePath = 'pg_invoices/' . $invoiceNumber . '.pdf';
            Storage::put($invoicePath, $pdf->output());

            $payment->invoice_url = $invoicePath;
            $payment->save();
        } catch (\Exception $e) {
            \Log::error("Failed to generate/store PDF invoice", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'invoice_number' => $invoiceNumber
            ]);
            // Continue execution without failing
        }

        // Handle payment status
        if ($validatedData['status'] == "Paid") {
          

            // Check pg payment
            $roomPayment = DB::table('pg_payment')
                ->where('property_id', $validatedData['property_id'])
                ->where('user_id', $user->id)
                ->where('role', 1)
                ->where('status', "Paid")
                ->count();

            // Check if property is live
            $property = DB::table('whowe_properties')
                ->where('id', $validatedData['property_id'])
                ->where('status', 5)
                ->where('is_active', 2)
                ->first();

            $totalBedCount = null;

            // Update rooms if either condition is met
            if ($roomPayment > 1 || $property) {
                $totalBedCount = $this->updatePropertyRooms($validatedData, $user);
            }

            $this->sendSuccessNotification($user);

            // Update the payment record with the total bed count
            if ($totalBedCount !== null) {
                $payment->pg_bed_count = $totalBedCount;
                $payment->save();
                $payment->purchase_date = $payment->created_at ;
            }
               $mail_trigger = DB::table('mail_controller')
        ->where('name','mail')
        ->where('platform','app')
        ->first();
        if($mail_trigger->status == 'true'){
              Mail::to($user->email)->send(new PgPaymentMail($user, $payment));
        }
        } else {

               $userData = Auth::user();
                // Prepare payment data object for email
                $paymentDataForEmail = (object) [
                    'add_on_price' => $validatedData['price'], // Map 'price' to 'add_on_price' for template compatibility
                    'status' => 'Failed',
                    'created_at' => now()->toDateTimeString(),
                ];

                 if ($validatedData['status'] == "Failed") {
                $userData = Auth::user();
                // Prepare payment data object for email
                $paymentDataForEmail = (object) [
                    'add_on_price' => $validatedData['price'], // Map 'price' to 'add_on_price' for template compatibility
                    'singe_room_limit' => $validatedData['addon_single_room_limit'] ?? 0,
                    'double_room_limit' => $validatedData['addon_double_room_limit'] ?? 0,
                    'triple_room_limit' => $validatedData['addon_triple_room_limit'] ?? 0,
                    'property_id' => $validatedData['property_id'] ?? null,
                    'status' => 'Failed',
                    'created_at' => now()->toDateTimeString(),
                ];

                // Send cancellation email
                Mail::send('emails.pg_payment_cancellation', [
                    'userData' => $userData,
                    'paymentId' => $paymentDataForEmail
                ], function ($message) use ($userData) {
                    $message->to($userData->email)
                            ->subject('Payment Cancelled –  PG Room Add-On');
                });
            $this->sendFailureNotification($user);
                }
               
        }
        

        return response()->json([
            'success' => true,
            'message' => 'Payment data stored successfully',
            'invoice_url' => $payment->invoice_url ?? null,
            'invoice_number' => $invoiceNumber
        ]);
    } catch (\Exception $e) {
        \Log::error("Failed to store payment data", [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
            'user_id' => $user->id,
            'validated_data' => $validatedData
        ]);
        return response()->json([
            'success' => false,
            'message' => 'Failed to store payment data',
            'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
        ], 500);
    }
}
private function updatePropertyRooms($validatedData, $user)
{
    $propertyId = $validatedData['property_id'];
    $propertyRooms = DB::table('pg_property')
        ->where('property_id', $propertyId)
        ->get();

    // Get current whowe_properties data to preserve existing formats
    $whoweProperty = DB::table('whowe_properties')
        ->where('id', $propertyId)
        ->first();

    $roomCategories = [];
    $pgRents = [];
    $pgDeposits = [];
    $pgBedrooms = [];
    $depositFormats = [];

    foreach ($propertyRooms as $room) {
        try {
            $updateData = [];
            $roomType = $room->room_type ?? null;
            $currentCount = (int)($room->pg_bedrooms ?? 0);
            $increment = 0;

            switch ($roomType) {
                case 'Single':
                    $increment = (int)($validatedData['addon_single_room_limit'] ?? 0);
                    $pattern = 'Single';
                    break;
                case 'Double Sharing':
                    $increment = (int)($validatedData['addon_double_room_limit'] ?? 0);
                    $pattern = 'Double Sharing';
                    break;
                case 'Triple Sharing':
                    $increment = (int)($validatedData['addon_triple_room_limit'] ?? 0);
                    $pattern = 'Triple Sharing';
                    break;
                default:
                    continue 2;
            }

            if ($increment > 0) {
                $newCount = $currentCount + $increment;
                $updateData = [
                    'pg_bedrooms' => $newCount,
                    'updated_at' => now()
                ];

                // Update deposit format if needed
                if (!empty($room->pg_deposit) && str_contains($room->pg_deposit, $pattern)) {
                    $newPgDeposit = preg_replace(
                        '/(.*-'.$pattern.'-)(\d+)/', 
                        '${1}'.$newCount, 
                        $room->pg_deposit
                    );
                    $updateData['pg_deposit'] = $newPgDeposit;
                    $depositFormats[] = $newPgDeposit;
                } else {
                    $depositFormats[] = $room->pg_deposit;
                }

                // Update pg_property table
                DB::table('pg_property')
                    ->where('id', $room->id)
                    ->update($updateData);

                $roomCategories[] = $roomType;
                $pgRents[] = $room->pg_rent.'-'.$roomType;
                $pgBedrooms[] = $newCount;
            }
        } catch (\Exception $e) {
            \Log::error("pg_property update failed", [
                'error' => $e->getMessage(),
                'room' => $room->id ?? null
            ]);
            continue;
        }
    }

    // Update whowe_properties with properly formatted data
    if (!empty($roomCategories)) {
        try {
            // Preserve existing room types that weren't updated
            $existingCategories = explode(',', $whoweProperty->room_category ?? '');
            $existingRents = explode(',', $whoweProperty->pg_rent ?? '');
            $existingDeposits = explode(',', $whoweProperty->pg_deposit ?? '');
            $existingBedrooms = explode(',', $whoweProperty->pg_bedrooms ?? '');

            // Create maps for existing data
            $existingData = [];
            foreach ($existingCategories as $index => $category) {
                $existingData[trim($category)] = [
                    'rent' => $existingRents[$index] ?? '',
                    'deposit' => $existingDeposits[$index] ?? '',
                    'bedrooms' => $existingBedrooms[$index] ?? 0
                ];
            }

            // Update with new data
            foreach ($roomCategories as $index => $category) {
                $existingData[$category] = [
                    'rent' => $pgRents[$index] ?? '',
                    'deposit' => $depositFormats[$index] ?? '',
                    'bedrooms' => $pgBedrooms[$index] ?? 0
                ];
            }

            // Prepare final arrays for update
            $finalCategories = [];
            $finalRents = [];
            $finalDeposits = [];
            $finalBedrooms = [];

            foreach ($existingData as $category => $data) {
                $finalCategories[] = $category;
                $finalRents[] = $data['rent'];
                $finalDeposits[] = $data['deposit'];
                $finalBedrooms[] = $data['bedrooms'];
            }

            $whoweUpdate = [
                'room_category' => implode(',', $finalCategories),
                'pg_rent' => implode(',', $finalRents),
                'pg_deposit' => implode(',', $finalDeposits),
                'pg_bedrooms' => implode(',', $finalBedrooms),
                'updated_at' => now()
            ];

            DB::table('whowe_properties')
                ->where('id', $propertyId)
                ->update($whoweUpdate);

            \Log::info("whowe_properties updated successfully", [
                'property_id' => $propertyId,
                'update_data' => $whoweUpdate
            ]);

        } catch (\Exception $e) {
            \Log::error("whowe_properties update failed", [
                'error' => $e->getMessage(),
                'property_id' => $propertyId
            ]);
        }
    }

    // Calculate and return the new total bed count
    $newTotalRooms = DB::table('pg_property')
        ->where('property_id', $propertyId)
        ->sum('pg_bedrooms');

    return $newTotalRooms;
}

protected function sendSuccessNotification($user)
{
    $notify = new NotificationController();
    $notify->PushNotification(
        "🎉 Payment Successful!",
        "Your PG property rooms have been updated",
        $user->fcm_token,
        null
    );
}
protected function sendFailureNotification($user)
{
    $notify = new NotificationController();
    $notify->PushNotification(
        "Payment Failed",
        "Your payment was failed",
        $user->fcm_token,
        null
    );
}

public function updateRoomPrice(Request $request)
{
    try {
        // Get the existing room record
        $room = DB::table('pg_property')
            ->where('property_id', $request->property_id)
            ->where('room_type', $request->room_type)
            ->first();

        if (!$room) {
            return response()->json(['success' => false, 'message' => 'Room not found']);
        }

        // Extract the bed count from existing pg_deposit value
        $depositParts = explode('-', $room->pg_deposit);
        $bedCount = end($depositParts); // Get the last part which is bed count

        // Update pg_property table
        DB::table('pg_property')
            ->where('property_id', $request->property_id)
            ->where('room_type', $request->room_type)
            ->update([
                'pg_rent' => $request->pg_rent,
                'pg_deposit' => $request->pg_deposit . '-' . $request->room_type . '-' . $bedCount,
                'updated_at' => now()
            ]);

        // Get all room types for this property
        $propertyRooms = DB::table('pg_property')
            ->where('property_id', $request->property_id)
            ->get();

        // Rebuild the concatenated strings for whowe_properties
        $pgRentParts = [];
        $pgDepositParts = [];
        $roomTypes = [];

        foreach ($propertyRooms as $room) {
            $pgRentParts[] = $room->pg_rent . '-' . $room->room_type;
            
            // Extract just the amount and bed count from the deposit
            $depositParts = explode('-', $room->pg_deposit);
            $pgDepositParts[] = $depositParts[0] . '-' . $room->room_type . '-' . end($depositParts);
            
            $roomTypes[] = $room->room_type;
        }

        // Update whowe_properties
        DB::table('whowe_properties')
            ->where('id', $request->property_id)
            ->update([
                'pg_rent' => implode(',', $pgRentParts),
                'pg_deposit' => implode(',', $pgDepositParts),
                'room_category' => implode(',', $roomTypes),
                'updated_at' => now()
            ]);

        return response()->json(['success' => true, 'message' => 'Prices updated successfully!']);
    } catch (\Exception $e) {
        return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}
}
