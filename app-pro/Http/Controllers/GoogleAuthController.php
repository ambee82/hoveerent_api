<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\{WhoweUsers,VerificationCode};
use Kreait\Firebase\Factory;
use Kreait\Firebase\Auth as FirebaseAuth;
use Kreait\Firebase\Exception\Auth\FailedToVerifyToken;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
class GoogleAuthController extends Controller
{
    protected $firebaseAuth;

    public function __construct()
    {
        // Initialize Firebase with the credentials JSON path
        $firebase = (new Factory)
            ->withServiceAccount(base_path('firebase_credentials.json'))  // Add the correct path to your credentials
            ->createAuth();
        
        $this->firebaseAuth = $firebase;
    }

    // Handle Google Sign-In token verification
    public function handleGoogleSignIn(Request $request)
    {
        $user = WhoweUsers::where('email', $request->email)->first();
    
        // Case 1: User exists but is not verified
        if ($user && $user->user_verified == 0) {
            WhoweUsers::where('mobile_no', $request->mobile_no)
                ->orWhere('email', $request->email)
                ->where('user_verified', 0)
                ->delete();
    
            VerificationCode::where('user_id', $user->id)->delete();
    
            // Create a new user after deletion
            $fullName = $request->displayName;
            $nameParts = explode(' ', $fullName, 2);
            $firstName = $nameParts[0];
            $lastName = $nameParts[1] ?? '';
    
            $newUser = WhoweUsers::create([
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $request->email,
                'profile_images' => $request->photoURL,
                'pincode' => "",
                'government_proof' => 0,
                'terms_accepted' => 0,
                'is_verified' => false,
                'w_verified' => 0,
                'user_verified' => 0,
            ]);
    
            Auth::login($newUser);
    
            // Generate Sanctum token
            $token = $newUser->createToken('AuthToken')->plainTextToken;
    
            return response()->json([
                'status' => 'Success',
                'statuscode' => 200,
                'message' => 'Google Sign-in Successful.',
                'data' => [
                    'token' => $token,
                    'userdetails' => [
                        'user_id' => $newUser->id,
                        'first_name' => $newUser->first_name,
                        'last_name' => $newUser->last_name,
                        'profile_images' => $newUser->profile_images,
                        'google' => "GoogleSignin",
                    ]
                ]
            ], 200);
        }
    
        // Case 2: User does not exist, create a new user
        if (!$user) {
            $fullName = $request->displayName;
            $nameParts = explode(' ', $fullName, 2);
            $firstName = $nameParts[0];
            $lastName = $nameParts[1] ?? '';
    
            $newUser = WhoweUsers::create([
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $request->email,
                'profile_images' => $request->photoURL,
                'pincode' => "",
                'government_proof' => 0,
                'terms_accepted' => 0,
                'is_verified' => false,
                'w_verified' => 0,
            ]);
    
            Auth::login($newUser);
    
            // Generate Sanctum token
            $token = $newUser->createToken('AuthToken')->plainTextToken;
    
            return response()->json([
                'status' => 'Success',
                'statuscode' => 200,
                'message' => 'Google Sign-in Successful.',
                'data' => [
                    'token' => $token,
                    'userdetails' => [
                        'user_id' => $newUser->id,
                        'first_name' => $newUser->first_name,
                        'last_name' => $newUser->last_name,
                        'email' => $newUser->email,
                        'profile_images' => $newUser->profile_images,
                        'google' => "GoogleSignin",
                    ]
                ]
            ], 200);
        }
    
        // Case 3: Existing active user
        if ($user->is_active != 1) {
            return response()->json([
                'status' => 'Failed',
                'statuscode' => 400,
                'message' => 'Your account is currently locked. Please contact customer support for assistance.',
            ], 400);
        }
    
        Auth::login($user);
    
        // Generate Sanctum token
        $token = $user->createToken('AuthToken')->plainTextToken;
    
        $status = ($user->address1 || $user->address2 || $user->city || $user->state || $user->country) ? 200 : 201;
    
        return response()->json([
            'status' => 'Success',
            'statuscode' => 201,
            'message' => 'User logged in successfully.',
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
                    'subscription_plan_id' => $user->subscription_plan_id,
                    'is_verified' => $user->is_verified,
                    'is_active' => $user->is_active,
                    'government_proof' => $user->government_proof,
                    'user_verified' => $user->user_verified,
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
        ], 201);
    }
    

    public function SendOtp(Request $request){
        $identifier = $request->input('mobile_no');
        $user_id = $request->input('user_id');
        $existingUser = WhoweUsers::where('user_verified', 1)
        ->where('mobile_no', $identifier)
        ->first();

    if ($existingUser) {
        return response()->json([
            'status' => 400,
            'message' => 'Mobile number already registered',
        ], 400);
    }
    $user = WhoweUsers::find($user_id);
    if (!$user) {
        return response()->json([
            'status' => 404,
            'message' => 'User not found',
        ], 404);
    }

        $user->update(['mobile_no' => $identifier,'user_verified' => 0,]);
        $otp = $this->generateOtp($user->mobile_no);
        $otpDetails  = $otp['otp'];
    
        $smsApiUrl = "https://sms.textspeed.in/vb/apikey.php";
        $queryParams = http_build_query([
            'apikey'      => 'hJ6MuTJfaodDGVlA',
            'senderid'    => 'SHSRNT',
            'templateid'  => '1707173382888977484',
            'number'      => $user->mobile_no,
            'message'     => "Your OTP for logging into your Hovee-Rent account via SHERSI Pvt Ltd is {$otpDetails}. Please use this code to complete your login."
        ]);
    
       $response = Http::get("{$smsApiUrl}?{$queryParams}");
    
       $responseData = [
        'status' => 'Success',
        'statuscode' => 200,
        'message' => 'OTP sent for verification.',
        'data' => [
            'otp' => $otp,
            'userId' => $user->id, // Include user ID in the response data
            'mobileno' => $user->mobile_no,
        ],
    ];
    
    // Return the response with JSON and status code
    return response()->json($responseData, 200);
    }
    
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
}
