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
use Illuminate\Support\Facades\Validator;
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
    
            // Check for existing payment in the database
            $existingPayment = DB::table('payment_method')
            ->where('razorpay_payment_id', $request->razorpay_payment_id)
            ->first();

        if ($existingPayment) {
            return response()->json([
                'status' => 'error',
                'message' => 'Payment already exists.',
            ], JsonResponse::HTTP_CONFLICT);
        }
    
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
    
                // Calculate expiry date
                $purchaseDate = now();
                $durationType = $request->input('duration_type');
                $duration = (int) $request->input('duration'); // Cast duration to integer
                $expiryDate = $durationType === 'monthly'
                    ? $purchaseDate->copy()->addMonths($duration) // Add months for monthly plans
                    : $purchaseDate->copy()->addYears($duration); // Add years for yearly plans
    
                // Save the data to your table as successful
                $data = [
                    'user_id' => $user->id,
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
                    'mobile_no' => $userDetails->mobile_no,
                    'duration_type' => $durationType,
                    'duration' => $request->duration,
                    'expiry_date' => $expiryDate,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
    
                // Insert payment details into the database
                DB::table('payment_method')->insert($data);
    
                // Return success response
                return response()->json([
                    'status' => 'success',
                    'message' => 'Payment processed successfully.',
                    'data' => $data,
                ], JsonResponse::HTTP_OK); // 200
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Payment failed or not authorized. Payment status: ' . $payment->status,
                ], JsonResponse::HTTP_BAD_REQUEST); // 400
            }
        } catch (\Exception $e) {
            // Log the error for debugging
            \Log::error('Payment processing error: ' . $e->getMessage());
    
            // Return error response
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while processing the payment.',
                'error' => $e->getMessage(),
            ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR); // 500
        }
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

        // Fetch all payment_method table values for the logged-in user
        $payments = DB::table('payment_method')
            ->where('user_id', $user->id)
            ->get();

        // Process each payment to calculate expiry date and status
       $processedPayments = $payments->map(function ($payment) {
    // Parse the purchase date from created_at
    $purchaseDate = Carbon::parse($payment->created_at)->toDateTimeString();

    // If payment is not "Paid" (e.g., "Failed"), only return purchase_date
    if ($payment->status !== 'Paid') {
        return [
            'id' => $payment->id,
            'user_id' => $payment->user_id,
            'name' => $payment->name,
            'price' => $payment->price,
            'invoice' => $payment->invoice,
            'method' => ucfirst($payment->method),
            'description' => $payment->description,
            'status' => $payment->status,
            'role' => $payment->role,
            'mobile_no' => $payment->mobile_no,
            'email' => $payment->email,
            'duration_type' => ucfirst($payment->duration_type),
            'duration' => $payment->duration,
            'purchase_date' => $purchaseDate, // Show purchase_date for Failed or other statuses
            'expiry_date' => null,
            'expiry_status' => null
        ];
    }

    // If payment is "Paid", calculate expiry date and status
    $duration = (int) $payment->duration;
    $durationType = $payment->duration_type;

    // Calculate expiry date based on duration type
    if ($durationType === 'monthly') {
        $expiryDate = Carbon::parse($payment->created_at)->addMonths($duration);
    } elseif ($durationType === 'yearly') {
        $expiryDate = Carbon::parse($payment->created_at)->addYears($duration);
    } else {
        $expiryDate = Carbon::parse($payment->created_at);
    }

    // Determine expiry status
    $expiryStatus = $expiryDate->isPast() ? 'Expired' : 'Active';

    return [
        'id' => $payment->id,
        'user_id' => $payment->user_id,
        'name' => $payment->name,
        'price' => $payment->price,
        'invoice' => $payment->invoice,
        'invoice_url' => 'http://hovee.in/beta/public/assets/INV-20250210-969-7',
        'method' => ucfirst($payment->method),
        'description' => $payment->description,
        'status' => $payment->status,
        'role' => $payment->role,
        'mobile_no' => $payment->mobile_no,
        'email' => $payment->email,
        'duration_type' => ucfirst($durationType),
        'duration' => $duration,
        'purchase_date' => $purchaseDate, // Still included for reference
        'expiry_date' => $expiryDate->toDateString(),
        'expiry_status' => $expiryStatus
    ];
});


        // Return the data as a JSON response
        return response()->json([
            'success' => true,
            'message' => 'Payments fetched successfully for the logged-in user.',
            'data' => $processedPayments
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
     
     
}