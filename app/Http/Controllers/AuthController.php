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
use App\Mail\VerifyMail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\UserLogController;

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
        $sms_trigger = DB::table('mail_controller')->where('id',2)->first(); // id 2 for otp
        if($sms_trigger->status == 'true'){
        $smsApiUrl = "https://sms.textspeed.in/vb/apikey.php";
        $queryParams = http_build_query([
            'apikey'      => 'hJ6MuTJfaodDGVlA',
            'senderid'    => 'SHSRNT',
            'templateid'  => '1707173382888977484',
            'number'      => $mobileNumber,
            'message'     => "Your OTP for logging into your hovee-Rent account via SHERSI Pvt Ltd is {$otp}. Please use this code to complete your login."
        ]);

        $response = Http::get("{$smsApiUrl}?{$queryParams}");
    }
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

       $checkMail = WhoweUsers::where('email', $request->email)->exists();

        if ($checkMail) {
            return response()->json([
                'message' => 'Email is already taken',
            ], 409); // 409 Conflict is more appropriate than 200
        }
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
            $sms_trigger = DB::table('mail_controller')->where('id',2)->first(); // id 2 for otp
            if($sms_trigger->status == 'true'){
                $smsApiUrl = "https://sms.textspeed.in/vb/apikey.php";
                $queryParams = http_build_query([
                    'apikey'      => 'hJ6MuTJfaodDGVlA',
                    'senderid'    => 'SHSRNT',
                    'templateid'  => '1707173382888977484',
                    'number'      => $user->mobile_no,
                    'message'     => "Your OTP for logging into your Hovee-Rent account via SHERSI Pvt Ltd is {$otpDetails}. Please use this code to complete your login."
                ]);

                $response = Http::get("{$smsApiUrl}?{$queryParams}");
            }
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
        // Validate input data
        try {
            if ($request->filled('email')) {
                $validatedData = $request->validate([
                    'email' => 'required|email',
                    'otp' => 'required|numeric|digits:6',
                    'user_id' => 'required|exists:whowe_users,id',
                    'fcm_token' => 'nullable|string',
                    'platform' => 'nullable|string',
                ]);
            } else {
                $validatedData = $request->validate([
                    'user_id' => 'required|exists:whowe_users,id',
                    'otp' => 'required',
                    'fcm_token' => 'nullable|string',
                    'platform' => 'nullable|string',
                ]);
            }
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'Failed',
                'statuscode' => 422,
                'message' => 'Validation error',
                'data' => $e->validator->errors()->all(),
            ], 422);
        }

        // Verify OTP
        if ($request->filled('email')) {
            $storedOtp = Cache::get('otp_' . $validatedData['email']);
            if (!$storedOtp || $storedOtp != $validatedData['otp']) {
                return response()->json([
                    'status' => 'Failed',
                    'statuscode' => 400,
                    'message' => 'Invalid or expired OTP',
                ], 400);
            }
            Cache::forget('otp_' . $validatedData['email']);
            // Mark email as verified
            WhoweUsers::where('email', $validatedData['email'])
                ->update(['email_verified_at' => now()]);
        } else {
            $otp = VerificationCode::where('user_id', $validatedData['user_id'])
                ->where('otp', $validatedData['otp'])
                ->first();

            if (!$otp || Carbon::now()->isAfter($otp->expire_at)) {
                return response()->json([
                    'status' => 'Failed',
                    'statuscode' => 400,
                    'message' => 'Invalid or expired OTP',
                ], 400);
            }
            $otp->update(['expire_at' => Carbon::now()]);
        }

        // Update FCM token and user verification status
        $user = WhoweUsers::find($validatedData['user_id']);
        if (!$user) {
            return response()->json([
                'status' => 'Failed',
                'statuscode' => 404,
                'message' => 'User not found',
                'data' => null,
            ], 404);
        }

        $user->update([
            'fcm_token' => $validatedData['fcm_token'] ?? null,
            'user_verified' => 1,
            'platform' => $validatedData['platform'] ?? null,
        ]);

        // Fetch government proof and role
        $governmentProof = WhoweGovernmentProof::where('id', $user->government_proof)->first();
        $roleText = ($user->role == 1) ? 'owner' : 'tenant';

        // Fetch successful payments
        $successfulPayments = DB::table('payment_method')
            ->where('user_id', $user->id)
            ->where('active', 1)
            ->where('status', 'Paid')
            ->where('role', $roleText)
            ->get();

        // Fetch subscription plan details for successful payments
        $subscribedPlans = [];
        foreach ($successfulPayments as $payment) {
            $plan = WhoweSubscriptionPlan::where('duration', $payment->duration)
                ->where('duration_type', $payment->duration_type)
                ->where('is_active', 1)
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
                break; // Keep only the first matching plan to match old behavior
            }
        }

        // If no subscription plan is found, fetch the default plan
        $latestPlan = collect($subscribedPlans)->sortByDesc('purchase_date')->first();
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
                    'purchase_date' => null,
                    'expiry_date' => null,
                ];
                $latestPlan = $subscribedPlans;
            }
        }

        // Fetch subscription plan details based on user's subscription_plan_id
        $subscriptionPlanDetails = $user->subscription_plan_id
            ? WhoweSubscriptionPlan::where('id', $user->subscription_plan_id)->first()
            : null;

        // Authenticate the user
        Auth::login($user);
        $token = $user->createToken('AuthToken')->plainTextToken;

        // Prepare response data
        $responseData = [
            'status' => 'Success',
            'statuscode' => 200,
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
                    'subscription_plan_id' => $subscribedPlans['id'] ?? 1,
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
                ],
            ],
            'subscribed_plans' => $subscribedPlans,
        ];
            $logger = new UserLogController();
            $logger->log(
                'User Login',
                'User Login',
                'Auth/Login',
               'Login'
            );
        return response()->json($responseData, 200);
    }

public function sendEmailOtp(Request $request)
{
    // Validate email input
    $request->validate([
        'email' => 'required|email',
    ]);

    $checkMail = WhoweUsers::where('email', $request->email)->exists();

    if ($checkMail) {
        return response()->json([
            'message' => 'Email is already taken',
        ], 409); // 409 Conflict is more appropriate than 200
    }

    $user = Auth::user();
    // Generate a random 6-digit OTP
    $otp = random_int(100000, 999999);

    // Store OTP in cache with a 10-minute expiration
    Cache::put('otp_' . $request->email, $otp, now()->addMinutes(10));

     $sms_trigger = DB::table('mail_controller')->where('id',2)->first(); // id 2 for otp
        if($sms_trigger->status == 'true'){
        $smsApiUrl = "https://sms.textspeed.in/vb/apikey.php";
        $queryParams = http_build_query([
            'apikey'      => 'hJ6MuTJfaodDGVlA',
            'senderid'    => 'SHSRNT',
            'templateid'  => '1707173382888977484',
            'number'      =>  $user->mobile_no,
            'message'     => "Your OTP for logging into your hovee-Rent account via SHERSI Pvt Ltd is {$otp}. Please use this code to complete your login."
        ]);

       $response = Http::get("{$smsApiUrl}?{$queryParams}");
    }

    // Determine email type (queue or send)
    $emailType = env('MAIL_TYPE', 'queue');
    $mail = Mail::to($request->email);

    try {
             $mail_trigger = DB::table('mail_controller')
        ->where('name','mail')
        ->where('platform','app')
        ->first();
        if($mail_trigger->status == 'true'){
        if ($emailType === 'queue') {
            $mail->send(new VerifyMail($otp));
        } else {
            $mail->send(new VerifyMail($otp));
        }
    }

        return response()->json([
            'status' => 'success',
            'otp' => $otp,
            'email_sent' => true,
            'message' => 'OTP sent to ' . $request->email,
        ], 200);

    } catch (\Exception $e) {
        Log::error('Failed to send OTP email: ' . $e->getMessage());

        // Still return success with OTP, but mark email_sent = false
        return response()->json([
            'status' => 'success',
            'otp' => $otp,
            'email_sent' => false,
            'message' => 'Email sending failed, but OTP generated successfully.',
        ], 200);
    }
}


    public function verifyMailOtp(Request $request)
    {
        // Validate the input
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|numeric|digits:6',
        ]);

        // Retrieve the stored OTP from cache
        $storedOtp = Cache::get('otp_' . $request->email);

        if (!$storedOtp) {
            return response()->json([
                'status' => 'error',
                'message' => 'OTP has expired or does not exist.',
            ], 400);
        }

        if ($storedOtp == $request->otp) {
            // OTP is valid, clear it from cache
            Cache::forget('otp_' . $request->email);

            // Optionally, mark email as verified in the database
            // Example: User::where('email', $request->email)->update(['email_verified_at' => now()]);

            return response()->json([
                'status' => 'success',
                'message' => 'Email verified successfully.',
            ], 200);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Invalid OTP. Please try again.',
        ], 400);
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
    $user = Auth::user();

    try {
        DB::beginTransaction();

        // Delete related records
        DB::table('whowe_properties')->where('user_id', $user->id)->delete();
        DB::table('whowe_enrollment')->where('tenant_id', $user->id)->delete();
        DB::table('whowe_enrollment')->where('owner_id', $user->id)->delete();
        DB::table('whowe_verification_tenant_information')->where('user_id', $user->id)->delete();
        DB::table('verified_address')->where('user_id', $user->id)->delete();
        DB::table('payment_method')->where('user_id', $user->id)->delete();
        DB::table('verification_codes')->where('user_id', $user->id)->delete();
        DB::table('whowe_rating')->where('tenant_id', $user->id)->delete();
        DB::table('whowe_rating')->where('owner_id', $user->id)->delete();
        DB::table('user_logs')->where('user_id', $user->id)->delete();
        DB::table('whowe_users')->where('id', $user->id)->delete();

        // Revoke all tokens (for API users)
        if (method_exists($user, 'tokens')) {
            $user->tokens()->delete();
        }
        $request->user()->tokens()->delete();
        // $request->session()->forget('user');
        // $request->session()->forget('token');
        // $request->session()->forget('userdata');
        // Auth::guard('web')->logout();
        // Delete the user
        $user->delete();

        DB::commit();

        Log::info('User account deleted', ['user_id' => $user->id]);

        return response()->json([
            'success' => true,
            'message' => 'Account successfully deleted.',
        ], 200);

    } catch (\Exception $e) {
        DB::rollBack();

        Log::error('Account deletion failed', [
            'user_id' => $user->id,
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Failed to delete account. Please try again later.',
        ], 500);
    }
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
            $sms_trigger = DB::table('mail_controller')->where('id',2)->first(); // id 2 for otp
                if($sms_trigger->status == 'true'){
                    $smsApiUrl = "https://sms.textspeed.in/vb/apikey.php";
                    $queryParams = http_build_query([
                        'apikey'      => 'hJ6MuTJfaodDGVlA',
                        'senderid'    => 'SHSRNT',
                        'templateid'  => '1707173382888977484',
                        'number'      => $user->mobile_no,
                        'message'     => "Your OTP for logging into your hovee-Rent account via SHERSI Pvt Ltd is {$newOtp->otp}. Please use this code to complete your login."
                    ]);

                    $response = Http::get("{$smsApiUrl}?{$queryParams}");
                }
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
