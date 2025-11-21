<?php

namespace App\Http\Controllers;

use App\Models\VerificationCode;
use App\Models\{
    WhoweUsers,
    VerifiedAddress,
    WhoweEnrollment,
    WhoweSubscriptionPlan,
    WhoweGovernmentProof
};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use App\Mail\MyMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;

class AuthController extends Controller
{
public function register(Request $request)
{
    // First check specifically for the mobile number
    $userByMobile = WhoweUsers::where('mobile_no', $request->mobile_no)->first();

    if ($userByMobile) {
        // If user with this mobile exists but isn't verified, delete them
        if ($userByMobile->user_verified == 0) {
            $userByMobile->delete();
            VerificationCode::where('user_id', $userByMobile->id)->delete();
        } else {
            // User with this mobile exists and is verified
            return response()->json([
                'status' => 'Success',
                'statuscode' => 204,
                'message' => 'This mobile number is already registered.',
            ], 200);
        }
    }

    // Then check for email uniqueness separately if email is provided
    if ($request->has('email') && $request->email) {
        $userByEmail = WhoweUsers::where('email', $request->email)->first();
        
        if ($userByEmail) {
            if ($userByEmail->user_verified == 0) {
                $userByEmail->delete();
                VerificationCode::where('user_id', $userByEmail->id)->delete();
            } else {
                return response()->json([
                    'status' => 'Success',
                    'statuscode' => 200,
                    'message' => 'This email address is already registered.',
                ], 200);
            }
        }
    }

    // Perform validation
    $validator = Validator::make($request->all(), [
        'first_name' => 'required',
        'last_name' => 'required',
        'mobile_no' => 'required|unique:whowe_users,mobile_no',
        // Add email validation if needed
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => 'Failed',
            'statuscode' => 400,
            'message' => $validator->errors(),
        ], 400);
    }

    // Create the user
    $user = WhoweUsers::create([
        'first_name' => $request->first_name,
        'last_name' => $request->last_name,
        'mobile_no' => $request->mobile_no,
        'email' => $request->email ?? null, // only if email is optional
        'is_verified' => true,
        'w_verfied' => $request->w_verify,
        'fcm_token' => $request->fcm_token,
    ]);

    // Generate OTP
    $otp = $this->generateOtp($user->mobile_no);
    
    // Send OTP via SMS
    // $this->sendOtpSms($user->mobile_no, $otp->otp);

    return response()->json([
        'status' => 'Success',
        'statuscode' => 200,
        'message' => 'OTP sent for verification.',
        'data' => [
            'otp' => $otp->otp,
            'user_id' => $otp->user_id,
            'expire_at' => $otp->expire_at,
        ],
    ], 200);
}

protected function sendOtpSms($mobileNumber, $otp)
{
    try {
        $smsApiUrl = "https://sms.textspeed.in/vb/apikey.php";
        $queryParams = http_build_query([
            'apikey'      => 'hJ6MuTJfaodDGVlA',
            'senderid'    => 'SHSRNT',
            'templateid'  => '1707173382888977484',
            'number'      => $mobileNumber,
            'message'     => "Your OTP for logging into your Hovee-Rent account via SHERSI Pvt Ltd is {$otp}. Please use this code to complete your login."
        ]);

        $response = Http::get("{$smsApiUrl}?{$queryParams}");
        
        // You might want to log the response or handle failures
        if (!$response->successful()) {
            \Log::error('Failed to send OTP SMS', ['response' => $response->body()]);
        }
        
        return $response->successful();
    } catch (\Exception $e) {
        \Log::error('OTP SMS sending failed', ['error' => $e->getMessage()]);
        return false;
    }
}

    /**
     * Generate Whowe ID based on user information.

     */
     public function generateWhoweID($firstName, $lastName, $phoneNumber)
{
    $lastUser = WhoweUsers::orderBy('id', 'DESC')->first();
    $newUserId = ($lastUser ? $lastUser->id : 0) + 1;

    // Extract initials (A=1, B=2, ..., Z=26)
    $firstInitial = ord(strtoupper(substr($firstName, 0, 1))) - ord('A') + 1;
    $lastInitial = ord(strtoupper(substr($lastName, 0, 1))) - ord('A') + 1;

    // Ensure phone number has at least 6 digits (to compensate for missing pincode)
    $phonePart = substr(str_pad($phoneNumber, 6, '0', STR_PAD_LEFT), -6);

    // Generate the ID with fixed lengths
    $id = 
        str_pad($firstInitial, 2, '0', STR_PAD_LEFT) .  // 2 digits (01-26)
        str_pad($lastInitial, 2, '0', STR_PAD_LEFT) .   // 2 digits (01-26)
        $phonePart .                                   // 6 digits (last 6 of phone)
        str_pad($newUserId, 4, '0', STR_PAD_LEFT);     // 4 digits (user ID)

    // Ensure exactly 14 digits
    return substr(str_pad($id, 14, '0', STR_PAD_RIGHT), 0, 14);
}
//     public function generateWhoweID($firstName, $lastName,$pincode, $phoneNumber)
//     {
//   $lastUser = WhoweUsers::orderby('id', 'DESC')->first();
//     $newUserId = ($lastUser ? $lastUser->id : 0) + 1;

//     return (ord(strtoupper(substr($firstName, 0, 1))) - ord('A') + 2) 
//         . (ord(strtoupper(substr($lastName, 0, 1))) - ord('A') + 2) 
//         . substr($pincode, -4)  // Changed from 3 to 4 digits
//         . substr($phoneNumber, -4) // Changed from 3 to 4 digits
//         . str_pad($newUserId, 2, '0', STR_PAD_LEFT); // Added 2-digit user ID
//     }

    /**
     * Generate OTP for user verification.

     */
    public function generateOtp($mobile_no)
    {
        // Retrieve the user by mobile number
        $user = WhoweUsers::where('mobile_no', $mobile_no)->first();

        // Check if OTP exists and is valid
        $otp = VerificationCode::where('user_id', $user->id)->latest()->first();
        $now = Carbon::now();
        if ($otp && $now->isBefore($otp->expire_at)) {
            return $otp;
        }

        // Create new OTP
        return VerificationCode::create([
            'user_id' => $user->id,
            'otp' => strval(rand(123456, 999999)),
            'expire_at' => Carbon::now()->addMinutes(2),
        ]);
    }



    public function addAddress(Request $request)
    {
        $userId = Auth::id();
  
        $validator = Validator::make($request->all(), [
            'first_name' => 'required',
            'last_name' => 'required',
            // 'dob' => 'nullable',
            'mobile_no' => 'required|unique:whowe_users,mobile_no,' . $userId,
            'email' => 'required|email',
            'pincode' => 'required',
            'governmentproof' => 'required',
            'role' => 'required',
            'address1' => 'required',
            'address2' => 'required',
            'city' => 'required',
            'state' => 'required',
            'country' => 'required',
            'pincode_l' => 'nullable',
        ]);

        // Check if validation fails
        if ($validator->fails()) {
            $errorMessages = implode(', ', $validator->errors()->all());
            return response()->json([
                'status' => 'Failed',
                'statuscode' => 400,
                'message' => $errorMessages
            ], 400);
        }
        // Get the authenticated user
        $user = Auth::user();

        // Check if the user instance exists
        if (!$user) {
            return response()->json(['status' => 'Failed', 'message' => 'Account not found. Check your mobile number.'], 404);
        }
        $user = WhoweUsers::findOrFail($userId);

// Update the user record with address information
$user->update([
    'first_name' => $request->first_name,
    'last_name' => $request->last_name,
    'mobile_no' => $request->mobile_no,
    'email' => $request->email,
    'pincode' => $request->pincode,
    'government_proof' => $request->governmentproof,
    'role' => $request->role,
    'address1' => $request->address1,
    'address2' => $request->address2,
    'city' => $request->city,
    'state' => $request->state,
    'country' => $request->country,
    'pincode_l' => $request->pincode_l,
    'user_verified' => 1,
]);
if(empty($user->whowe_id)){ 
$whoweID = $this->generateWhoweID(
                $user->first_name,
                $user->last_name,
                //  $user->pincode_1,
                $user->mobile_no
                // $request->input('dob'),
               
            );
                 $user->update([
                'whowe_id' => $whoweID,
            ]);
}
       
        VerifiedAddress::insert([
            'user_id' => $userId,
            'address1' => $request->address1,
            'address2' => $request->address2,
            'city' => $request->city,
            'state' => $request->state,
            'country' => $request->country,
            'pincode' => $request->pincode,
            'pincode_l' => $request->pincode_l,
        ]);

        if ($request->enrollment_id) {
            WhoweEnrollment::where('id', $request->enrollment_id)->update(['veryfied_address' => 'true']);
        }

        $token = $request->bearerToken();
        // Return success response with updated user details
        return response()->json([
            'status' => 'Success',
            'statuscode' => 200,
            'message' => 'Your Profile updated successfully!',
            'data' => [
                'token' => $token,
                'userdetails' => [
                    'id' => $user->id,
                    'whowe_id' => $user->whowe_id,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    // 'dob' => $user->dob,
                    'mobile_no' => $user->mobile_no,
                    'email' => $user->email,
                    'pincode' => $user->pincode,
                    'terms_accepted' => $user->terms_accepted,
                    'subscription_plan_id' => $user->subscription_plan_id,
                    'is_verified' => $user->is_verified,
                    'is_active' => $user->is_active,
                    'government_proof' => $user->government_proof,
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                ],
                'roledetails' => [
                    'role' => $user->role,
                ],
                'address' => [
                    'address1' => $user->address1,
                    'address2' => $user->address2,
                    'city' => $user->city,
                    'state' => $user->state,
                    'country' => $user->country,
                ]
            ]
        ], 200);
    }

    public function login(Request $request)
    {
        try {
            // Validate the input field
            $request->validate([
                'identifier' => 'required|string',
            ]);

            // Check if the input is a mobile number or Whowe ID
            $identifier = $request->input('identifier');
            $user = WhoweUsers::where('mobile_no', $identifier)
                ->where('mobile_no', $identifier)
                ->orWhere('email', $identifier)
                ->first();
            // dd($user);die;
            if (!$user) {
                // If user is not found, return validation error
                return response()->json([
                    'status' => 'Failed',
                    'statuscode' => 400,
                    'message' => 'Account not found. Check your mobile number.',

                ], 400);
            }


            // Check if the user is active
            if ($user->is_active != 1) {
                return response()->json([
                    'status' => 'Failed',
                    'statuscode' => 400,
                    'reason' => $user->reason,
                    'message' => 'Account locked. Please check your email for details.',

                ], 400);
            }

            // Generate OTP based on the found user's mobile number
            $otp = $this->generateOtp($user->mobile_no);
            $otpDetails  = $otp['otp'];

            // $smsApiUrl = "https://sms.textspeed.in/vb/apikey.php";
            // $queryParams = http_build_query([
            //     'apikey'      => 'hJ6MuTJfaodDGVlA',
            //     'senderid'    => 'SHSRNT',
            //     'templateid'  => '1707173382888977484',
            //     'number'      => $user->mobile_no,
            //     'message'     => "Your OTP for logging into your Hovee-Rent account via SHERSI Pvt Ltd is {$otpDetails}. Please use this code to complete your login."
            // ]);

            // $response = Http::get("{$smsApiUrl}?{$queryParams}");
            //  $mailcheck = Mail::to($user->email)->send(new MyMail($user, $otpDetails));
            // Prepare response data
            $responseData = [
                'status' => 'Success',
                'statuscode' => 200,
                'message' => 'OTP sent for verification.',
                'data' => $otp,
            ];

            // Return the response with JSON and status code
            return response()->json($responseData, 200);
        } catch (ValidationException $e) {
            // Handle validation errors
            return response()->json([
                'status' => 'Failed',
                'statuscode' => 400,
                'message' => $e->validator->errors()->first()
            ], 400);
        }
    }

public function verifyOTP(Request $request)
{
    try {
        // Validate input data
        $validatedData = $request->validate([
            'user_id' => 'required|exists:whowe_users,id',
            'otp' => 'required'
        ]);
    } catch (ValidationException $e) {
        // Handle validation errors
        return response()->json([
            'status' => 'Failed',
            'statuscode' => 400,
            'message' => 'Validation error',
            'data' => $e->validator->errors()->all()
        ], 422);
    }

    $Fcm = WhoweUsers::where('id', $request->user_id)->first();
    $Fcm->update(['fcm_token' => $request->fcm_token, 'user_verified' => 1, 'platform' => $request->platform]);

    // Retrieve the OTP
    $otp = VerificationCode::where('user_id', $validatedData['user_id'])
        ->where('otp', $validatedData['otp'])
        ->first();

    // Check if OTP exists and is not expired
    $now = Carbon::now();
    if (!$otp || $now->isAfter($otp->expire_at)) {
        // Handle invalid or expired OTP
        return response()->json([
            'status' => 'Failed',
            'statuscode' => JsonResponse::HTTP_BAD_REQUEST,
            'message' => 'Invalid or expired OTP'
        ], JsonResponse::HTTP_BAD_REQUEST);
    }

    // Update OTP expiry to mark it as used
    $otp->update(['expire_at' => Carbon::now()]);

    // Retrieve the user
    $user = WhoweUsers::find($request->user_id);
    $WhoweGovernmentProof = WhoweGovernmentProof::where('id', $user->government_proof)->first();

    $roleText = ($user->role == 1) ? 'owner' : 'tenant';

    // Fetch all successful payments for the user based on their role
    $successfulPayments = DB::table('payment_method')
        ->where('user_id', $user->id)
        ->where('active', 1) // Ensure the payment is active
        ->where('status', 'Paid') // Ensure the payment status is 'Paid'
        ->when($user->role == 1, function ($query) {
            // If the user is an owner, filter by owner-specific logic
            return $query->where('role', 'owner'); // Replace 'role' with the correct column name
        }, function ($query) {
            // If the user is a tenant, filter by tenant-specific logic
            return $query->where('role', 'tenant'); // Replace 'role' with the correct column name
        })
        ->get();

    // Fetch subscription plan details for successful payments
    $subscribedPlans = [];
    foreach ($successfulPayments as $payment) {
        $plan = WhoweSubscriptionPlan::where('duration', $payment->duration)
            ->where('duration_type', $payment->duration_type)
            ->where('is_active', 1) // Ensure the plan is active
            ->first();

        if ($plan) {
            $subscribedPlans = [
                'id' => $plan->id,
                'name' => $plan->name,
                'image' => $plan->image,
                'color_code' => $plan->color_code,
                'duration' => $plan->duration,
                'duration_type' => ucfirst($plan->duration_type),
                'price' => $plan->price,
                'purchase_date' => $payment->purchase_date,
                'expiry_date' => $payment->expiry_date,
            ];
        }
    }

    // Find the latest purchased subscription plan
    $latestPlan = collect($subscribedPlans)->sortByDesc('purchase_date')->first();

    // If no subscription plan is found, fetch the default plan (id = 1)
    if (!$latestPlan) {
        $defaultPlan = WhoweSubscriptionPlan::where('id', 1)->first();
        if ($defaultPlan) {
            $subscribedPlans = [
                'id' => $defaultPlan->id,
                'name' => $defaultPlan->name,
                'image' => $defaultPlan->image,
                'color_code' => $defaultPlan->color_code,
                'duration' => $defaultPlan->duration,
                'duration_type' => ucfirst($defaultPlan->duration_type),
                'price' => $defaultPlan->price,
                'purchase_date' => null, // No purchase date for default plan
                'expiry_date' => null, // No expiry date for default plan
            ];
            $latestPlan = $defaultPlan;
        }
    }

    // Fetch subscription plan details based on the user's subscription_plan_id
    $subscriptionPlanDetails = null;
    if ($user->subscription_plan_id) {
        $subscriptionPlanDetails = WhoweSubscriptionPlan::where('id', $user->subscription_plan_id)->first();
    }

    // Authenticate the user
    if ($user) {
        Auth::login($user);

        // Generate Sanctum token
        $token = $user->createToken('AuthToken')->plainTextToken;

        if (
            is_null($user->address1) &&
            is_null($user->address2) &&
            is_null($user->city) &&
            is_null($user->state) &&
            is_null($user->country)
        ) {
            $status = 201; // If all address fields are null, set status to 201
        } else {
            $status = 200; // Otherwise, status is 200
        }

        // Prepare success response data
        $responseData = [
            'status' => 'Success',
            'statuscode' => $status,
            'message' => 'User logged in successfully',
            'data' => [
                'token' => $token,
                'userdetails' => [
                    'id' => $user->id,
                    'whowe_id' => $user->whowe_id,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'dob' => $user->dob,
                    'mobile_no' => $user->mobile_no,
                    'email' => $user->email,
                    'pincode' => $user->pincode,
                    'terms_accepted' => $user->terms_accepted,
                    'subscription_plan_id' =>$subscribedPlans['id'] ?? 1,
                    // 'subscription_image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/b/b6/Image_created_with_a_mobile_phone.png/220px-Image_created_with_a_mobile_phone.png',
                    // 'color' => '#FF0000',
                    'is_verified' => $user->is_verified,
                    'is_active' => $user->is_active,
                    'government_proof' => $user->government_proof,
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                ],
                'roledetails' => [
                    'role' => $user->role,
                ],
                'address' => [
                    'address1' => $user->address1,
                    'address2' => $user->address2,
                    'city' => $user->city,
                    'state' => $user->state,
                    'country' => $user->country,
                ]
            ],
            'subscribed_plans' => $subscribedPlans, // Include subscribed plans in the response
        ]
        ;

        // Return the response with JSON and status code
        return response()->json($responseData, 200);
    }

    // User not found
    return response()->json([
        'status' => 'Failed',
        'statuscode' => JsonResponse::HTTP_UNAUTHORIZED,
        'message' => 'User not found',
        'data' => null
    ], JsonResponse::HTTP_UNAUTHORIZED);
}


    
    public function logout(Request $request)
    {
        try {
            $Auth = Auth::user();
            WhoweUsers::where('id', $Auth->id)->update(['fcm_token' => null]);
            // Revoke the user's access token
            $request->user()->tokens()->delete();

            return response()->json([
                'status' => 'Success',
                'statuscode' => JsonResponse::HTTP_OK,
                'message' => 'Logout successful.'
            ], JsonResponse::HTTP_OK); // HTTP status code for OK (200)
        } catch (\Exception $e) {
            // Handle any errors
            return response()->json([
                'status' => 'Failed',
                'statuscode' => JsonResponse::HTTP_INTERNAL_SERVER_ERROR,
                'message' => 'Failed to logout.'
            ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR); // HTTP status code for Internal Server Error (500)
        }
    }

     public function deleteAccount(Request $request)
    {
        $user = $request->user();

        // Revoke all tokens (logout)
        $user->tokens()->delete();

        // Delete the user
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Account successfully deleted.',
        ], 200);
    }

    public function AuthValidate()
    {
        try {
            $user = Auth::user();
            $TokenValidate = DB::table('personal_access_tokens')->where('tokenable_id', $user->id)->latest();
            if ($TokenValidate) {
                return response()->json([
                    'status' => 'success',
                    'statuscode' => 200,
                    'message' => 'Already User Login',
                    'data' => true,
                    'role' =>  $user->role,
                ], 200);
            } else {
                return response()->json([
                    'status' => 'success',
                    'statuscode' => 401,
                    'data' => false,
                ], 401);
            }
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'Failed',
                'statuscode' => JsonResponse::HTTP_INTERNAL_SERVER_ERROR,
                'message' => 'Failed to logout.'
            ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR); // HTTP status code for Internal Server Error (500)
        }
    }

    public function ResendOtp(Request $request)
    {
        try {
            // Validate the incoming request
            $request->validate([
                'user_id' => 'required|string|exists:whowe_users,id', // Ensure the mobile number exists
            ]);

            $user_id = $request->input('user_id');


            // Retrieve the user by mobile number
            $user = WhoweUsers::where('id', $user_id)->firstOrFail();

            // Check if OTP exists and is still valid
            $otp = VerificationCode::where('user_id', $user->id)->latest()->first();
            $now = Carbon::now();
            // Generate a new OTP
            $newOtp = VerificationCode::create([
                'user_id' => $user->id,
                'otp' => strval(rand(123456, 999999)),
                'expire_at' => Carbon::now()->addMinutes(2) // Set expiration
            ]);

            // $smsApiUrl = "https://sms.textspeed.in/vb/apikey.php";
            // $queryParams = http_build_query([
            //     'apikey'      => 'hJ6MuTJfaodDGVlA',
            //     'senderid'    => 'SHSRNT',
            //     'templateid'  => '1707173382888977484',
            //     'number'      => $user->mobile_no,
            //     'message'     => "Your OTP for logging into your Hovee-Rent account via SHERSI Pvt Ltd is {$newOtp->otp}. Please use this code to complete your login."
            // ]);

            // $response = Http::get("{$smsApiUrl}?{$queryParams}");
            $otp = encrypt($newOtp->otp);
            $user_id = encrypt($newOtp->user_id);
            return response()->json([
                'status' => 'Success',
                'statuscode' => 200,
                'message' => 'OTP has been resent successfully.',
                'data' => $newOtp,
                // 'url' => env('MAIN_URL') . 'otp-page/' . $otp . '/' . $user_id
            ], 200);
         
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'Failed',
                'statuscode' => 422,
                'message' => 'Validation error.',
                'data' => $e->validator->errors()->all()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'Failed',
                'statuscode' => 500,
                'message' => 'An unexpected error occurred. Please try again.',
                'data' => $e->getMessage()
            ], 500);
        }
    }
}
