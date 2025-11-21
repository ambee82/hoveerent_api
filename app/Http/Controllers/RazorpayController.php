<?php
  
namespace App\Http\Controllers;
  
use Illuminate\Http\Request;
use Razorpay\Api\Api; 
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;
use Exception;
use GuzzleHttp\Client;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Http;

use Illuminate\Support\Facades\Mail;
use App\Mail\PaymentMail;
use App\Mail\PaymentCancellationMail;
use App\Http\Controllers\NotificationController;

class RazorpayController extends Controller
{
    /**
     * Write code on Method
     *
     * @return response()
     */
    public function index()
    {        
        return view('razorpay');
    }


public function storeMyPayments(Request $request)
    {
        // Validate the request data
        $request->validate([
            'razorpay_payment_id' => 'required|string',
            'duration_type' => 'required|in:monthly,yearly',
            'duration' => 'required|integer|min:1',
            'plan_name' => 'required|string',
            'device' => 'required|string',
        ]);
    
        try {
            // Fetch the authenticated user
            $user = Auth::user();
            if (!$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'User not authenticated.',
                ], JsonResponse::HTTP_UNAUTHORIZED); // 401
            }
    
            // Initialize Razorpay API
            $api = new Api(env('RAZORPAY_KEY'), env('RAZORPAY_SECRET'));
    
            
            // Fetch payment details from Razorpay
            $payment = $api->payment->fetch($request->razorpay_payment_id);
    
            // Log payment status for debugging
            \Log::info('Payment Status: ' . $payment->status);
    
            // Check if the payment is authorized or captured
            if (!empty($payment) && ($payment->status === 'authorized' || $payment->status === 'captured')) {
                // Generate the base invoice number
                $invoiceBase = 'INV-' . date('Ymd') . '-' . str_pad($user->id, 3, '0', STR_PAD_LEFT);
    
                // Ensure the invoice number is unique
                $counter = 0;
                do {
                    $invoiceNumber = $counter === 0 ? $invoiceBase : $invoiceBase . '-' . $counter;
                    $existingInvoice = DB::table('payment_method')->where('invoice', $invoiceNumber)->first();
                    $counter++;
                } while ($existingInvoice);
    
                // Capture the payment only if it's authorized
                if ($payment->status === 'authorized') {
                    $response = $payment->capture(['amount' => $payment->amount]);
                }
    
                // Fetch the logged-in user's details from `whowe_users` table
                $userDetails = DB::table('whowe_users')->where('id', $user->id)->first();
                if (!$userDetails) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'User not found in whowe_users.',
                    ], JsonResponse::HTTP_NOT_FOUND); // 404
                }
    
                // Determine the role to store in `payment_method` table
                $role = $userDetails->role == 1 ? 'owner' : ($userDetails->role == 2 ? 'tenant' : null);
                
                 // Check for existing payment in the database
            $existingPayment = DB::table('payment_method')
                ->where('user_id', $user->id) // Check for the same user
                ->where('duration', $request->duration) // Corrected typo here
                ->where('duration_type', $request->duration_type) // Corrected typo here
                ->where('role', $role) // Check for the same role
                ->where('active', 1) // Check if the plan is still active
                ->first();
                
              $subscriptionPlan = DB::table('whowe_subscription_plans')
                ->where('duration', $request->duration) // Corrected typo here
                ->where('duration_type', $request->duration_type)
                // ->where('role', $role) // Deactivate based on role
                ->where('is_active', 1)
                ->first();

            if ($existingPayment) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You have already purchased this plan.',
                ], 409); // Conflict
            }
    
                // Calculate expiry date
                $purchaseDate = now();
                $durationType = $request->input('duration_type');
                $duration = (int) $request->input('duration'); // Cast duration to integer

                $expiryDate = $this->calculateExpiryWithUnusedDays(
                    $user,
                    $role, // 'owner' or 'tenant'
                    $durationType,
                    $duration
                );
    
            // Deactivate active plans only for the specific role
                    DB::table('payment_method')
                        ->where('user_id', $user->id)
                        ->where('role', $role) // Deactivate based on role
                        ->where('active', 1)
                        ->update(['active' => 0]);
    
                    $price = $payment->amount / 100;

                    $plan = DB::table('whowe_subscription_plans')
                    ->where('duration_type', $durationType)
                    ->where('duration',$duration)
                    ->where('is_active',1)
                    ->first();

                // Save the data to your table as successful
                $data = [
                    'user_id' => $user->id,
                    'plan_id' => $plan->id,
                    // 'name' => $request->input('razorpay_name', $payment->description ?? 'Default Name'),
                    'name' => $request->plan_name,
                    'price' => $payment->amount / 100,
                    'bank' => $payment->bank ?? null,
                    'vpa' => $payment->vpa ?? null,
                    'method' => $payment->method ?? null,
                    'bank_transaction_id' => $payment->acquirer_data['bank_transaction_id'] ?? null,
                    'upi_transaction_id' => $payment->acquirer_data['upi_transaction_id'] ?? null,
                    'card_id' => $payment->card_id ?? null,
                    'description' => $payment->description,
                    'invoice' => $invoiceNumber,
                    'razorpay_payment_id' => $payment->id,
                    'status' => 'Paid',
                    'role' => $role,
                    'purchase_date' => $purchaseDate,
                    'email' => $userDetails->email,
                    'device' => $request->device,
                    'mobile_no' => $userDetails->mobile_no,
                    'duration_type' => $durationType,
                    'duration' => $request->duration,
                    'active' => 1,
                    'expiry_date' => $expiryDate,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
    
                // Insert payment details into the database
                DB::table('payment_method')->insert($data);
    
                 // Add the invoice number to the $payment object for PDF generation
             $payment->invoice = $invoiceNumber;
             $payment->purchase_date = now();
             $payment->expiry_date = $expiryDate;
             $payment->name = $request->plan_name;
             $payment->duration = $duration;
             $payment->duration_type  = $durationType;
             $payment->price  =   $price;

             $plan = $request->plan_name;
            //  dd($plan);
             // Generate the PDF
             $pdf = Pdf::loadView('invoice_template', compact('payment', 'user'));
             $invoicePath = 'invoices/' . $invoiceNumber . '.pdf';
             Storage::put($invoicePath, $pdf->output());
     
             // Save the invoice path to the database
             DB::table('payment_method')
                 ->where('invoice', $invoiceNumber)
                 ->update(['invoice_path' => $invoicePath]);
                 $mail_trigger = DB::table('mail_controller')->where('id',1)->first();
                if($mail_trigger->status == 'true'){
                        Mail::to($user->email)->send(new PaymentMail($user, $payment, $invoicePath, $plan));
                }
                $roleName = ($user->role == 1) ? 'Owner' : 'Tenant';
                $sms_trigger = DB::table('mail_controller')->where('id',2)->first(); // id 2 for otp
                if($sms_trigger->status == 'true'){
                $smsApiUrl = "https://sms.textspeed.in/vb/apikey.php";
                $queryParams = http_build_query([
                        'apikey'      => 'hJ6MuTJfaodDGVlA',
                        'senderid'    => 'SHSRNT',
                        'templateid'  => '1707174168745981818',
                        'number'      => $user->mobile_no, // Recipient's mobile number
                        'message'     => "Dear {$user->first_name} ($roleName), your payment of Rs.{$payment->price} for hovee Rent {$payment->name} has been received. Invoice No: {$invoiceNumber} from M/S SHERSI Pvt Ltd."
                    ]);
                    $response = Http::get("{$smsApiUrl}?{$queryParams}");
                }
                $notify = new NotificationController();
                $title = "Payment Successful!";
                $body = "Thank you! Your subscription payment has been successfully processed.";
                $image = null;
                $token = $user->fcm_token;
                $response = $notify->PushNotification($title, $body, $token, $image);

                return response()->json([
                    'status' => 'success',
                    'message' => 'Payment processed successfully.',
                    'data' => $data, 
                    'subscription_plan_id' => $subscriptionPlan->id,
                    // 'subscribed_plans'=> $subscriptionPlan,
                      'subscribed_plans' => $subscriptionPlan ? [
                    'id' => $subscriptionPlan->id,
                    'image' => $subscriptionPlan->image,
                    'color_code' => $subscriptionPlan->color_code,
                    'name' => $subscriptionPlan->name,
                    'duration' => $subscriptionPlan->duration,
                    'duration_type' => ucfirst($subscriptionPlan->duration_type),
                    'price' => $subscriptionPlan->price,
                    'is_active' => $subscriptionPlan->is_active,
                ] : null,
                ], JsonResponse::HTTP_OK); // 200
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Payment failed or not authorized. Payment status: ' . $payment->status,
                ], JsonResponse::HTTP_BAD_REQUEST); // 400
            }
        } catch (\Exception $e) {
            // Log the error for debugging
            // \Log::error('Payment processing error: ' . $e->getMessage());
    
            // Return error response
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while processing the payment.',
                'error' => $e->getMessage(),
            ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR); // 500
        }
    }


    private function calculateExpiryWithUnusedDays($user, $role, $durationType, $duration)
{
    // 1. Get unused days from current active plan (if exists)
    $unusedDays = 0;
    $currentPlan = DB::table('payment_method')
        ->where('user_id', $user->id)
        ->where('role', $role)
        ->where('active', 1)
        ->first();

    if ($currentPlan) {
        $unusedDays = max(0, now()->diffInDays($currentPlan->expiry_date, false));
    }
    // 2. If no active plan, check free plan unused days
    elseif (DB::table('whowe_subscription_plans')->where('price', 0)->exists()) {
        $freePlanExpiry = Carbon::parse($user->created_at)->addYears(1);
        $unusedDays = max(0, now()->diffInDays($freePlanExpiry, false));
    }

    // 3. Calculate base expiry (new plan duration)
    $baseExpiry = ($durationType === 'monthly')
        ? now()->addMonths($duration)
        : now()->addYears($duration);

    // 4. B = Unused Days + Base Expiry
    return $baseExpiry->addDays($unusedDays);
}

public function handleCancellation(Request $request)
{
    // Fetch the authenticated user
    $user = Auth::user();
    if (!$user) {
        return response()->json([
            'status' => 'error',
            'message' => 'User not authenticated.',
        ], JsonResponse::HTTP_UNAUTHORIZED); // 401
    }
    $username = $user->first_name;
    // Validate the incoming request
    $validator = Validator::make($request->all(), [
        'duration_type' => 'required|string',
        'duration' => 'required|integer',
        'plan_name' => 'required|string',
        'price' => 'required|numeric',
        // 'description' => 'nullable|string',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => 'error',
            'message' => 'Validation failed',
            'errors' => $validator->errors(),
        ], JsonResponse::HTTP_BAD_REQUEST);
    }

    // Extract request data
    $durationType = $request->duration_type;
    $duration = $request->duration;
    $name = $request->plan_name;
    $price = $request->price;
    // $description = $request->description;
    $mail_trigger = DB::table('mail_controller')->where('id',1)->first();
    if($mail_trigger->status == 'true'){
    Mail::to($user->email)->send(new PaymentCancellationMail($username, $price, $duration, $durationType , $name));
     }
    $notify = new NotificationController();
    $title = "Payment Cancelled!";
    $body = "Your subscription payment was cancelled!";
    $image = null;
    $token = $user->fcm_token;
    $response = $notify->PushNotification($title, $body, $token, $image);
    // Fetch user from `whowe_users` table
    $userData = DB::table('whowe_users')->where('id', $user->id)->first();

    if (!$userData) {
        return response()->json([
            'status' => 'error',
            'message' => 'User not found in whowe_users.',
        ], JsonResponse::HTTP_NOT_FOUND);
    }

    // Determine user role
    $role = ($userData->role == 1) ? 'owner' : (($userData->role == 2) ? 'tenant' : null);

    try {
        // Insert cancellation data into `payment_method` table
        DB::table('payment_method')->insert([
            'user_id' => $user->id,
            'name' => $name,
            'status' => 'Failed',
            'price' => $price,
            'razorpay_payment_id' => null,
            'bank' => null,
            'vpa' => null,
            'method' => null,
            'bank_transaction_id' => null,
            'upi_transaction_id' => null,
            'card_id' => null,
            'email' => $userData->email,
            'mobile_no' => $userData->mobile_no,
            'duration_type' => $durationType,
            'duration' => $duration,
            'description' => $name,
            'invoice' => null,
            'role' => $role,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Payment cancellation recorded successfully.',
        ], JsonResponse::HTTP_OK);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => 'Failed to store data',
            'error' => $e->getMessage(),
        ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
    }
}


//  ======================== Fetch all payments =================================
public function getPayments(Request $request)
{
    try {
     
        // Fetch all payment records with user names
        $payments = DB::table('payment_method')
            ->join('whowe_users', 'payment_method.user_id', '=', 'whowe_users.id')
            ->select(
                'payment_method.*', // Select all columns from payment_method
                'whowe_users.first_name as user_name' // Select the user's name from whowe_users
            )
            ->get();

        // Return all data as a JSON response
        return response()->json([
            'success' => true,
            'message' => 'All payments fetched successfully.',
            'data' => $payments
        ], 200);
    } catch (\Exception $e) {
        // Handle any errors
        return response()->json([
            'success' => false,
            'message' => 'An error occurred while fetching payments.',
            'error' => $e->getMessage()
        ], 500);
    }
}

public function getMyPayments(Request $request)
{
    try {
        // Check if the user is authenticated
        $user = Auth::user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access. Please log in.'
            ], 401);
        }

        // Get the request type (subscription or rating)
        $type = $request->input('type');
        
        if ($type === 'subscription') {
            return $this->getSubscriptionData($user);
        } elseif ($type === 'rating') {
            return $this->getRatingData($user);
        } elseif ($type === 'add-on') {
            return $this->getAddOnData($user);
        } elseif ($type === 'pg-payment') {
            return $this->getPgAddOnData($user);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Invalid type parameter. Please specify type=subscription, type=rating or type=add-on.'
            ], 400);
        }

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'An error occurred while fetching payments.',
            'error' => $e->getMessage()
        ], 500);
    }
}

private function getAddOnData($user)
{
    // Fetch add-on payments with plan details
    $addOnPayments = DB::table('whowe_subscription_add_on as addon')
        ->where('addon.user_id', $user->id)
        ->where('addon.role', $user->role)
        ->join('whowe_subscription_plans as plan', 'addon.plan_id', '=', 'plan.id')
        ->select(
            'addon.*',
            'plan.name as name',
            'plan.duration',
            'plan.duration_type',
            'plan.description',
            'plan.color_code'
        )
        ->orderBy('addon.created_at', 'desc')
        ->get();

    if ($addOnPayments->isEmpty()) {
        return response()->json([
            'success' => false,
            'message' => 'No add-on payments found for this user.',
            'data' => []
        ], 200);
    }

    // Process add-on payments
    $processedAddOns = $addOnPayments->map(function ($addOn) {
        $purchaseDate = Carbon::parse($addOn->created_at)->toDateTimeString();
        $expiryDate = null;
        
        if ($addOn->status === 'Paid' && $addOn->duration && $addOn->duration_type) {
            if ($addOn->duration_type === 'monthly') {
                $expiryDate = Carbon::parse($addOn->created_at)->addMonths($addOn->duration);
            } elseif ($addOn->duration_type === 'yearly') {
                $expiryDate = Carbon::parse($addOn->created_at)->addYears($addOn->duration);
            }
        }

        $invoice_url = null;
        if ($addOn->invoice_path) {
            $invoice_url = ($addOn->device == "web")
                ? 'https://hoveerent.com/dev/storage/app/' . $addOn->invoice_path
                : 'https://hoveerent.com/dev/api/storage/app/' . $addOn->invoice_path;
        }

     //check name
        $verification_name = null;
        $post_name = null;
        
        if($addOn->property_verification_limit == null) {
            $verification_name = null;
        } else {
            $verification_name = 'Verification Limit';
        }

        if($addOn->property_post_limit == null) {
            $post_name = null;
        } else {
            $post_name = 'Post Propert Limit';
        }

        return [
            'id' => $addOn->id,
            'verification_name' => $verification_name,
            'post_name' => $post_name,
            // 'user_id' => $addOn->user_id,
            // 'plan_id' => $addOn->plan_id,
            'name' => $addOn->name,
            // 'type' => $addOn->type,
            'price' => $addOn->add_on_price,
            'invoice' => $addOn->invoice,
            'invoice_url' => $invoice_url,
            // 'method' => ucfirst($addOn->method ?? 'N/A'),
            // 'description' => $addOn->description,
            'status' => ucfirst($addOn->status),
            // 'role' => $addOn->role,
            'duration_type' => ucfirst($addOn->duration_type),
            'duration' => $addOn->duration,
            'color_code' => $addOn->color_code,
            'purchase_date' => $purchaseDate,
            'expiry_date' => $addOn->expiry_date ?? '',
            // 'active' => $addOn->active,
        ];
    });

    return response()->json([
        'success' => true,
        'message' => 'Add-on payments fetched successfully.',
        'data' => $processedAddOns,
    ], 200);
}

private function getPgAddOnData($user)
{
    $payments = DB::table('pg_payment')
        ->where('user_id', $user->id)
        ->where('status', 'Paid')
        ->get();

    $processedPgAddOns = [];
    
    foreach ($payments as $payment) {
        // Calculate total room limit for this add-on
        $total_room_limit = ($payment->single_room_limit ?? 0) 
                          + ($payment->double_room_limit ?? 0) 
                          + ($payment->triple_room_limit ?? 0);
        
        // Determine verification name based on what was purchased
        $verification_name = 'Room Add-on';
        if ($total_room_limit > 0) {
            $verification_name = "Room Limit (+$total_room_limit)";
        } elseif ($payment->price > 0) {
            $verification_name = "Property Add-on";
        }

        // Format purchase date
        $purchaseDate = Carbon::parse($payment->created_at)->toDateTimeString();
        
        // Initialize property details
        $property_name = null;
        $property_image = null;
        
        // Only fetch property details if property_id exists
        if (!empty($payment->property_id)) {
            $property_details = DB::table('whowe_properties')
                ->where('id', $payment->property_id)
                ->first(); // Use first() instead of get() to get a single object
            
            if ($property_details) {
                $property_name = $property_details->property_name;
                
                // Get first media item for the property
                $property_media = DB::table('whowe_property_media')
                    ->where('property_id', $payment->property_id)
                    ->first();
                
                $property_image = $property_media ? $property_media->file_path : null;
            }
        }

        $invoice_url = null;
        if (!empty($payment->invoice_url)) {
            $invoice_url = ($payment->device == "web")
                ? 'https://hoveerent.com/dev/storage/app/' . $payment->invoice_url
                : 'https://hoveerent.com/dev/api/storage/app/' . $payment->invoice_url;
        }

        $processedPgAddOns[] = [
            'id' => $payment->id,
            'price' => $payment->price ?? 0,
            'invoice' => $payment->invoice,
            'invoice_url' => $invoice_url ?? '',
            'status' => ucfirst($payment->status),
            'single_room_limit' => $payment->single_room_limit ?? 0,
            'double_room_limit' => $payment->double_room_limit ?? 0,
            'triple_room_limit' => $payment->triple_room_limit ?? 0,
            'total_room_limit' => $total_room_limit,
            'purchase_date' => $purchaseDate,
            'property_name' => $property_name,
            'property_image' => $property_image,
            'color_code' => '#0000',
            'razorpay_id' => $payment->razorpay_id ?? '',
            'property_id' => $payment->property_id ?? null,
        ];
    }

    return [
        'success' => true,
        'message' => 'Add-on payments fetched successfully.',
        'data' => $processedPgAddOns,
    ];
}

private function getSubscriptionData($user)
{
    // Fetch the user's role ID (1 = owner, 2 = tenant)
    $roleId = $user->role;

    // Fetch mobile_num from whowe_users table
    $whoweUser = DB::table('whowe_users')
        ->where('id', $user->id)
        ->first();

    if (!$whoweUser) {
        return response()->json([
            'success' => false,
            'message' => 'User details not found in whowe_users table.',
            'data' => []
        ], 404);
    }

    $mobileNum = $whoweUser->mobile_no;

    // Fetch all payments for the logged-in user
    $payments = DB::table('payment_method')
        ->where('user_id', $user->id)
        ->orderBy('created_at', 'desc')
        ->get();

    if ($payments->isEmpty()) {
        return response()->json([
            'success' => false,
            'message' => 'No subscription payments found for this user.',
            'data' => []
        ], 200);
    }

    // Filter payments based on the user's role
    $filteredPayments = $payments->filter(function ($payment) use ($roleId) {
        return $payment->role === ($roleId == 1 ? 'owner' : 'tenant');
    });

    if ($filteredPayments->isEmpty()) {
        return response()->json([
            'success' => false,
            'message' => 'No subscription payments found for your role.',
            'data' => []
        ], 200);
    }

    // Identify the latest payment
    $latestPaymentId = $filteredPayments->first()->id;
    
    // Process payments
    $processedPayments = $filteredPayments->map(function ($payment) use ($latestPaymentId, $mobileNum) {
        $purchaseDate = Carbon::parse($payment->created_at)->toDateTimeString();
        $expiryDate = null;
        $expiryStatus = null;

        if ($payment->status === 'Paid') {
            $duration = (int) $payment->duration;
            $durationType = $payment->duration_type;

            if ($durationType === 'monthly') {
                $expiryDate = Carbon::parse($payment->created_at)->addMonths($duration);
            } elseif ($durationType === 'yearly') {
                $expiryDate = Carbon::parse($payment->created_at)->addYears($duration);
            } else {
                $expiryDate = Carbon::parse($payment->created_at);
            }

            $expiryStatus = ($payment->id === $latestPaymentId) ? 'Active' : 'Inactive';
        }

        // Fetch color code based on duration and duration_type
        $colorCode = DB::table('whowe_subscription_plans')
            ->where('duration', $payment->duration)
            ->where('duration_type', $payment->duration_type)
            ->first();
            $invoice_url = null;
            $invoice_url = ($payment->device == "web")
                ? 'http://hoveerent.com/storage/app/' . $payment->invoice_path
                : 'http://hoveerent.com/api/storage/app/' . $payment->invoice_path;

        return [
            'id' => $payment->id,
            'user_id' => $payment->user_id,
            'name' => $payment->name,
            'price' => $payment->price,
            'invoice' => $payment->invoice,
            'invoice_url' => $invoice_url,
            'method' => ucfirst($payment->method),
            'description' => $payment->description,
            'status' => $payment->status,
            'role' => $payment->role,
            'mobile_no' => $mobileNum,
            'email' => $payment->email,
            'duration_type' => ucfirst($payment->duration_type),
            'duration' => $payment->duration,
            'color_code' => $colorCode ? $colorCode->color_code : null,
            'purchase_date' => $purchaseDate,
            'expiry_date' => $expiryDate ? $expiryDate->toDateString() : null,
            'active' => $payment->active,
        ];
    })->values();

    return response()->json([
        'success' => true,
        'message' => 'Subscription payments fetched successfully.',
        'data' => $processedPayments,
    ], 200);
}

private function getRatingData($user)
{
    try {
        $ratingPayments = DB::table('rating_payment')
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        if ($ratingPayments->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No rating payments found for this user.',
                'data' => []
            ], 200);
        }

        // Process rating payments
        $processedRatings = $ratingPayments->map(function ($rating) {
            // Generate invoice URL if invoice path exists
            $invoice_url = null;
            if (!empty($rating->invoice_path)) {
                $baseUrl = ($rating->device == "web") 
                    ? 'https://hoveerent.com/storage/app/'
                    : 'https://hoveerent.com/dev/api/storage/app/';
                $invoice_url = $baseUrl . $rating->invoice_path;
            }

            return [
                'id' => $rating->id,
                'user_id' => $rating->user_id,
                'invoice' => $rating->invoice,
                'price' => $rating->price,
                'status' => $rating->status,
                'invoice_url' => $invoice_url,
                'purchase_date' => $rating->created_at,
                // Add other fields as needed
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Rating payments fetched successfully.',
            'data' => $processedRatings,
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch rating payments.',
            'error' => $e->getMessage()
        ], 500);
    }
}
     
         //  ======================== Get user payments =================================
       public function getUserPayments($id) // Retrieve the id from the route parameter
        {
            try {
                // Get the user ID from the route parameter
                $userId = $id; 
        
                // Validate that the userId exists and is valid
                if (!$userId) {
                    return response()->json([
                        'success' => false,
                        'message' => 'User not authenticated.',
                    ], 401);
                }

                    // Fetch payment records associated with the user
                    $payments = DB::table('payment_method')
                        ->where('user_id', $userId)  // Assuming there is a 'user_id' column in the 'payment_method' table
                        ->get();
            
                    if ($payments->isEmpty()) {
                        return response()->json([
                            'success' => true,
                            'message' => 'No payments found for the user.',
                            'data' => [],
                        ], 200);
                    }
            
                    // Return the matched data as a JSON response
                    return response()->json([
                        'success' => true,
                        'message' => 'User payments fetched successfully.',
                        'data' => $payments
                    ], 200);
                } catch (\Exception $e) {
                    // Handle any errors
                    return response()->json([
                        'success' => false,
                        'message' => 'An error occurred while fetching payments.',
                        'error' => $e->getMessage()
                    ], 500);
                }
            }

     
     //  ======================== Invoice =================================
     public function getInvoice($invoice)
     {
        try {
                // Get the user ID from the route parameter
                $invoiceId = $invoice; 
        
                // Validate that the userId exists and is valid
                if (!$invoiceId) {
                    return response()->json([
                        'success' => false,
                        'message' => 'User not authenticated.',
                    ], 401);
                }
  $payments = DB::table('payment_method')
                ->join('whowe_users', 'payment_method.user_id', '=', 'whowe_users.id')
                ->select(
                    'payment_method.*', // Select all columns from payment_method
                    'whowe_users.first_name as user_name' // Select the user's name from whowe_users
                )
                 ->where('invoice',  $invoiceId) 
                ->get();
                    // Fetch payment records associated with the user
                    // $payments = DB::table('payment_method')
                    //     ->where('invoice',  $invoiceId)  // Assuming there is a 'user_id' column in the 'payment_method' table
                    //     ->get();
            
                    if ($payments->isEmpty()) {
                        return response()->json([
                            'success' => true,
                            'message' => 'No payments found for the user.',
                            'data' => [],
                        ], 200);
                    }
            
                    // Return the matched data as a JSON response
                    return response()->json([
                        'success' => true,
                        'message' => 'User payments fetched successfully.',
                        'data' => $payments
                    ], 200);
                } catch (\Exception $e) {
                    // Handle any errors
                    return response()->json([
                        'success' => false,
                        'message' => 'An error occurred while fetching payments.',
                        'error' => $e->getMessage()
                    ], 500);
                }
     }

            public function getRatingPrice(){
                $data = DB::table('whowe_subscription_plans')->where('id', 1)->first();
                $currentPlan = Auth::user();
                // $plan =  ;

                $price = $data->rating_price;

                   return response()->json([
                        'price' => $price,
                        'success' => true,
                        'message' => 'Success!.',
                    ], 200);
            }
     
     
}