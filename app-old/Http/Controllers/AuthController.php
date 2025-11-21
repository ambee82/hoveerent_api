<?php

namespace App\Http\Controllers;

use App\Models\VerificationCode;
use App\Models\{
    WhoweUsers,
    VerifiedAddress,
    WhoweEnrollment,
    WhoweGovernmentProof,
    WhoweSubscriptionPlan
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
    /* Register a new user.*/
    // public function register(Request $request)
    // {
    //     // Validate input data
    //     $validator = Validator::make($request->all(), [
    //         'first_name' => 'required',
    //         'last_name' => 'required',
    //         'dob' => 'required',
    //         'mobile_no' => 'required|unique:whowe_users,mobile_no',
    //         'email' => 'required|email|unique:whowe_users,email',
    //         'pincode' => 'required',
    //         'governmentproof' => 'required',
    //         'terms_accepted' => 'required|accepted',
    //     ]);

    //     // Check if validation fails
    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status' => 'Failed',
    //             'statuscode' => 400,
    //             'message' => $validator->errors()
    //         ], 400);
    //     }

    //     // Generate Whowe ID
    //     $whoweID = $this->generateWhoweID(
    //         $request->input('first_name'),
    //         $request->input('last_name'),
    //         $request->input('mobile_no'),
    //         $request->input('dob'),
    //         $request->input('pincode')
    //     );
    //     // Create the user
    //     $user = WhoweUsers::create([
    //         'whowe_id' => $whoweID,
    //         'first_name' => $request->first_name,
    //         'last_name' => $request->last_name,
    //         'dob' => $request->dob,
    //         'mobile_no' => $request->mobile_no,
    //         'email' => $request->email,
    //         'pincode' => $request->pincode,
    //         'government_proof' => $request->governmentproof,
    //         'terms_accepted' => $request->terms_accepted,
    //         'is_verified' => false,
    //         'w_verfied' => $request->w_verify,
    //         'fcm_token' => $request->fcm_token,
    //     ]);

    //     // Generate OTP
    //     $otp = $this->generateOtp($request->mobile_no);

    //      // Custom response data
    //     $responseData = [
    //         'status' => 'Success',
    //         'statuscode' => 200,
    //         'message' => 'OTP sent for verification.',
    //         'data' => [
    //             'whowe_id' => $whoweID,
    //             'otp' => $otp->otp,
    //             'user_id' => $otp->user_id,
    //             'expire_at' => $otp->expire_at,
    //         ],
    //     ];
    //     // Return the response with JSON and status code
    //     return response()->json($responseData, 200);
    // }

    //  public function register(Request $request)
    // {
    //     // Validate input data

    //     $user = WhoweUsers::where('mobile_no',$request->mobile_no)->orwhere('email',$request->email)->first();

    //     if(!empty($user)){
    //         WhoweUsers::where('mobile_no',$request->mobile_no)->orwhere('email',$request->email)->delete();
    //         VerificationCode::where('user_id',$user->id)->delete();

    //         $validator = Validator::make($request->all(), [
    //             'first_name' => 'required',
    //             'last_name' => 'required',
    //             'dob' => 'required',
    //             'mobile_no' => 'required|unique:whowe_users,mobile_no',
    //             'email' => 'required|email|unique:whowe_users,email',
    //             'pincode' => 'required',
    //             'governmentproof' => 'required',
    //             'terms_accepted' => 'required|accepted',
    //         ]);
    //         // Check if validation fails
    //         if ($validator->fails()) {
    //             return response()->json([
    //                 'status' => 'Failed',
    //                 'statuscode' => 400,
    //                 'message' => $validator->errors()
    //             ], 400);
    //         }

    //         // Generate Whowe ID
    //         $whoweID = $this->generateWhoweID(
    //             $request->input('first_name'),
    //             $request->input('last_name'),
    //             $request->input('mobile_no'),
    //             $request->input('dob'),
    //             $request->input('pincode')
    //         );
    //         // Create the user

    //         $user = WhoweUsers::create([
    //             'whowe_id' => $whoweID,
    //             'first_name' => $request->first_name,
    //             'last_name' => $request->last_name,
    //             'dob' => $request->dob,
    //             'mobile_no' => $request->mobile_no,
    //             'email' => $request->email,
    //             'pincode' => $request->pincode,
    //             'government_proof' => $request->governmentproof,
    //             'terms_accepted' => $request->terms_accepted,
    //             'is_verified' => false,
    //             'w_verfied' => $request->w_verify,
    //             'fcm_token' => $request->fcm_token,
    //         ]);

    //         // Generate OTP
    //         $otp = $this->generateOtp($request->mobile_no);

    //          // Custom response data
    //         $responseData = [
    //             'status' => 'Success',
    //             'statuscode' => 200,
    //             'message' => 'OTP sent for verification.',
    //             'data' => [
    //                 'whowe_id' => $whoweID,
    //                 'otp' => $otp->otp,
    //                 'user_id' => $otp->user_id,
    //                 'expire_at' => $otp->expire_at,
    //             ],
    //         ];
    //         // Return the response with JSON and status code
    //         return response()->json($responseData, 200);
    //     }else{
    //         $validator = Validator::make($request->all(), [
    //             'first_name' => 'required',
    //             'last_name' => 'required',
    //             'dob' => 'required',
    //             'mobile_no' => 'required|unique:whowe_users,mobile_no',
    //             'email' => 'required|email|unique:whowe_users,email',
    //             'pincode' => 'required',
    //             'governmentproof' => 'required',
    //             'terms_accepted' => 'required|accepted',
    //         ]);
    //         // Check if validation fails
    //         if ($validator->fails()) {
    //             return response()->json([
    //                 'status' => 'Failed',
    //                 'statuscode' => 400,
    //                 'message' => $validator->errors()
    //             ], 400);
    //         }

    //         // Generate Whowe ID
    //         $whoweID = $this->generateWhoweID(
    //             $request->input('first_name'),
    //             $request->input('last_name'),
    //             $request->input('mobile_no'),
    //             $request->input('dob'),
    //             $request->input('pincode')
    //         );
    //         // Create the user

    //         $user = WhoweUsers::create([
    //             'whowe_id' => $whoweID,
    //             'first_name' => $request->first_name,
    //             'last_name' => $request->last_name,
    //             'dob' => $request->dob,
    //             'mobile_no' => $request->mobile_no,
    //             'email' => $request->email,
    //             'pincode' => $request->pincode,
    //             'government_proof' => $request->governmentproof,
    //             'terms_accepted' => $request->terms_accepted,
    //             'is_verified' => false,
    //             'w_verfied' => $request->w_verify,
    //             'fcm_token' => $request->fcm_token,
    //         ]);

    //         // Generate OTP
    //         $otp = $this->generateOtp($request->mobile_no);

    //          // Custom response data
    //         $responseData = [
    //             'status' => 'Success',
    //             'statuscode' => 200,
    //             'message' => 'OTP sent for verification.',
    //             'data' => [
    //                 'whowe_id' => $whoweID,
    //                 'otp' => $otp->otp,
    //                 'user_id' => $otp->user_id,
    //                 'expire_at' => $otp->expire_at,
    //             ],
    //         ];
    //         // Return the response with JSON and status code
    //         return response()->json($responseData, 200);
    //     } 
    // }

    public function register(Request $request)
    {
        // Check for existing user by mobile or email
        $user = WhoweUsers::where('mobile_no', $request->mobile_no)
            ->orWhere('email', $request->email)
            ->first();

        if ($user) {
            // If user is not verified, delete them
            if ($user->user_verified == 0) {
                WhoweUsers::where('mobile_no', $request->mobile_no)
                    ->orWhere('email', $request->email)
                    ->where('user_verified', 0)
                    ->delete();

                VerificationCode::where('user_id', $user->id)->delete();
            }

            // Check again for user verification status after deletion
            $check = WhoweUsers::where('mobile_no', $request->mobile_no)
                ->orWhere('email', $request->email)
                ->where('user_verified', 1)
                ->first();

            if ($check) {
                // User already exists and is verified
                return response()->json([
                    'status' => 'Success',
                    'statuscode' => 201,
                    'message' => 'User has been created',
                ], 201);
            }
        }

        // Perform validation
        $validator = Validator::make($request->all(), [
            'first_name' => 'required',
            'last_name' => 'required',
            'dob' => 'required',
            'mobile_no' => 'required|unique:whowe_users,mobile_no',
            'email' => 'required|email|unique:whowe_users,email',
            'pincode' => 'required',
            'governmentproof' => 'required',
            'terms_accepted' => 'required|accepted',
        ]);

        // Check if validation fails
        if ($validator->fails()) {
            return response()->json([
                'status' => 'Failed',
                'statuscode' => 400,
                'message' => $validator->errors(),
            ], 400);
        }

        // Generate Whowe ID
        $whoweID = $this->generateWhoweID(
            $request->input('first_name'),
            $request->input('last_name'),
            $request->input('mobile_no'),
            $request->input('dob'),
            $request->input('pincode')
        );

        // Create the user
        $user = WhoweUsers::create([
            'whowe_id' => $whoweID,
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'dob' => $request->dob,
            'mobile_no' => $request->mobile_no,
            'email' => $request->email,
            'pincode' => $request->pincode,
            'government_proof' => $request->governmentproof,
            'terms_accepted' => $request->terms_accepted,
            'is_verified' => false,
            'w_verfied' => $request->w_verify,
            'fcm_token' => $request->fcm_token,
        ]);

        // Mail::to('support@hovee.in')->send(new MyMail($user,null));
        // Generate OTP
        $otp = $this->generateOtp($request->mobile_no);
        $otpDetails  = $otp['otp'];

        $smsApiUrl = "https://sms.textspeed.in/vb/apikey.php";
        $queryParams = http_build_query([
            'apikey'      => 'hJ6MuTJfaodDGVlA',
            'senderid'    => 'SHSRNT',
            'templateid'  => '1707173382888977484',
            'number'      => $request->mobile_no,
            'message'     => "Your OTP for logging into your Hovee-Rent account via SHERSI Pvt Ltd is {$otpDetails}. Please use this code to complete your login."
        ]);

        

        $response = Http::get("{$smsApiUrl}?{$queryParams}");
        // Mail::to($request->email)->queue(new MyMail($user, $otpDetails));
        // Return success response with OTP details
        return response()->json([
            'status' => 'Success',
            'statuscode' => 200,
            'message' => 'OTP sent for verification.',
            'data' => [
                'whowe_id' => $whoweID,
                'otp' => $otp->otp,
                'user_id' => $otp->user_id,
                'expire_at' => $otp->expire_at,
            ],
        ], 200);
    }


    /**
     * Generate Whowe ID based on user information.

     */
    public function generateWhoweID($firstName, $lastName, $phoneNumber, $dob, $pincode)
    {

        // return "WOWID-" . strtoupper(substr($firstName, 0, 1)) . strtoupper(substr($lastName, 0, 1)) .
        //     "-(91)-" . substr($phoneNumber, -4) . "-" . substr(explode('-', $dob)[2], -4) . "-" . substr($pincode, -4);


        // return "hov-" . strtoupper(substr($firstName, 0, 1)) . strtoupper(substr($lastName, 0, 1)) .
        //     "-91-" . substr($phoneNumber, -4) . "-" . substr(explode('-', $dob)[0], -4) . "-" . substr($pincode, -4);

        $lastUser = WhoweUsers::orderby('id', 'DESC')->first();

        $newUserId = ($lastUser ? $lastUser->id : 0) + 1;


        // return "hov" . strtoupper(substr($firstName, 0, 1)) . strtoupper(substr($lastName, 0, 1)) .
        //     substr($phoneNumber, -2) . substr(explode('-', $dob)[0], -4)  . substr($pincode, -2) . str_pad($newUserId, 3, '0', STR_PAD_LEFT);

        //  return (ord(strtoupper(substr($firstName, 0, 1))) - ord('A') + 1) . (ord(strtoupper(substr($lastName, 0, 1))) - ord('A') + 1) . substr(explode('-', $dob)[0], -1) . substr($phoneNumber, -2)  . substr($pincode, -1). str_pad($newUserId, 3, '0', STR_PAD_LEFT);
        // return (ord(strtoupper(substr($firstName, 0, 1))) - ord('A') + 1) 
        // . (ord(strtoupper(substr($lastName, 0, 1))) - ord('A') + 1) 
        // . substr(explode('-', $dob)[0], -4) 
        // . substr($phoneNumber, -3) 
        // . substr($pincode, -3);

        return str_pad((ord(strtoupper(substr($firstName, 0, 1))) - ord('A') + 1), 2, '0', STR_PAD_LEFT)
            . str_pad((ord(strtoupper(substr($lastName, 0, 1))) - ord('A') + 1), 2, '0', STR_PAD_LEFT)
            . substr(explode('-', $dob)[0], -4)
            . substr($phoneNumber, -3)
            . substr($pincode, -3);
    }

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
        // Validate input data
        // $validator = Validator::make($request->all(), [
        //     'first_name' => 'required',
        //     'last_name' => 'required',
        //     'dob' => 'required',
        //      'mobile_no' => 'required|unique:whowe_users,mobile_no,' . $userId,
        //     'email' => 'required|email',
        //     'pincode' => 'required',
        //     'governmentproof' => 'required',
        //     'role' => 'required',
        //     'address1' => 'required',
        //     'address2' => 'required',
        //     'city' => 'required',
        //     'state' => 'required',
        //     'country' => 'required',
        //     'pincode_l' => 'nullable',
        // ]);

        // // Check if validation fails
        // if ($validator->fails()) {
        //     return response()->json([
        //         'status' => 'Failed',
        //         'statuscode' => 400,
        //         'message' => $validator->errors()
        //     ], 400);
        // }
        $validator = Validator::make($request->all(), [
            'first_name' => 'required',
            'last_name' => 'required',
            'dob' => 'required',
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
            // Convert errors to a single string per field
            // $errors = collect($validator->errors()->toArray())->map(function ($messages) {
            //     return $messages[0]; // Get the first message for each field
            // });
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
            return response()->json(['status' => 'Failed', 'message' => 'User not found.'], 404);
        }
        // Handle profile image upload and insertion into the database
        // Get the authenticated user's ID
        // Find the user
        $user = WhoweUsers::findOrFail($userId);



        // Update the user record with address information
        $user->update([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'dob' => $request->dob,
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
        if (is_null($user->whowe_id)) {
            $whoweID = $this->generateWhoweID(
                $user->first_name,
                $user->last_name,
                $user->mobile_no,
                $user->dob,
                $user->pincode,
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

        // Get the token from the current request
        $token = $request->bearerToken();
        // Return success response with updated user details
        return response()->json([
            'status' => 'Success',
            'statuscode' => 200,
            'message' => 'Address added successfully',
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
            $user = WhoweUsers::Where('user_verified', '!=', 0)
                ->where('mobile_no', $identifier)
                ->orWhere('email', $identifier)
                ->first();
            // dd($user);die;
            if (!$user) {
                // If user is not found, return validation error
                return response()->json([
                    'status' => 'Failed',
                    'statuscode' => 400,
                    'message' => 'User not found.',

                ], 400);
            }


            // Check if the user is active
            if ($user->is_active != 1) {
                return response()->json([
                    'status' => 'Failed',
                    'statuscode' => 400,
                    'message' => 'Your account is currently locked. Please contact customer support for assistance.',

                ], 400);
            }

            // Generate OTP based on the found user's mobile number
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
        $Fcm = WhoweUsers::where('id', $request->user_id)
            ->first();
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

        // Fetch all successful payments for the user
        $successfulPayments = DB::table('payment_method')
            ->where('user_id', $user->id)
            ->where('status', 'Paid')
            ->get();
    
        // Fetch subscription plan details for successful payments
        $subscribedPlans = [];
        foreach ($successfulPayments as $payment) {
            $plan = WhoweSubscriptionPlan::where('name', $payment->name)
                ->where('duration', $payment->duration)
                ->where('duration_type', $payment->duration_type)
                ->first();
    
            if ($plan) {
                $subscribedPlans[] = [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'duration' => $plan->duration,
                    'duration_type' => ucfirst($plan->duration_type),
                    'price' => $plan->price,
                    // 'features' => $plan->features,
                    'purchase_date' => $payment->purchase_date,
                    'expiry_date' => $payment->expiry_date,
                ];
            }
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
                    ],
                    'subscribed_plans' => $subscribedPlans,
            ];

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
    // public function logout(Request $request)
    // {
    //     try {
    //         $Auth = Auth::user();
    //         WhoweUsers::where('id', $Auth->id)->update(['fcm_token' => null]);
    //         // Revoke the user's access token
    //         $request->user()->tokens()->delete();

    //         return response()->json([
    //             'status' => 'Success',
    //             'statuscode' => JsonResponse::HTTP_OK,
    //             'message' => 'Logout successful.'
    //         ], JsonResponse::HTTP_OK); // HTTP status code for OK (200)
    //     } catch (\Exception $e) {
    //         // Handle any errors
    //         return response()->json([
    //             'status' => 'Failed',
    //             'statuscode' => JsonResponse::HTTP_INTERNAL_SERVER_ERROR,
    //             'message' => 'Failed to logout.'
    //         ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR); // HTTP status code for Internal Server Error (500)
    //     }
    // }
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

            $smsApiUrl = "https://sms.textspeed.in/vb/apikey.php";
            $queryParams = http_build_query([
                'apikey'      => 'hJ6MuTJfaodDGVlA',
                'senderid'    => 'SHSRNT',
                'templateid'  => '1707173382888977484',
                'number'      => $user->mobile_no,
                'message'     => "Your OTP for logging into your Hovee-Rent account via SHERSI Pvt Ltd is {$newOtp->otp}. Please use this code to complete your login."
            ]);

            $response = Http::get("{$smsApiUrl}?{$queryParams}");
            $otp = encrypt($newOtp->otp);
            $user_id = encrypt($newOtp->user_id);
            return response()->json([
                'status' => 'Success',
                'statuscode' => 200,
                'message' => 'OTP has been resent successfully.',
                'data' => $newOtp,
                // 'url' => env('MAIN_URL') . 'otp-page/' . $otp . '/' . $user_id
            ], 200);
            // if ($otp && $now->isBefore($otp->expire_at)) {
            //     return response()->json([
            //         'status' => 'Success',
            //         'statuscode' => 200,
            //         'message' => 'OTP is still valid.',
            //         'data' => $otp
            //     ], 200);
            // } else {
            //     // Generate a new OTP
            //     $newOtp = VerificationCode::create([
            //         'user_id' => $user->id,
            //         'otp' => strval(rand(123456, 999999)),
            //         'expire_at' => Carbon::now()->addMinutes(2) // Set expiration
            //     ]);

            //     $smsApiUrl = "https://sms.textspeed.in/vb/apikey.php";
            //     $queryParams = http_build_query([
            //         'apikey'      => 'hJ6MuTJfaodDGVlA',
            //         'senderid'    => 'SHSRNT',
            //         'templateid'  => '1707173382888977484',
            //         'number'      => $user->mobile_no,
            //         'message'     => "Your OTP for logging into your Hovee-Rent account via SHERSI Pvt Ltd is {$newOtp->otp}. Please use this code to complete your login."
            //     ]);

            //     $response = Http::get("{$smsApiUrl}?{$queryParams}");
            //     $otp = encrypt($newOtp->otp);
            //     $user_id = encrypt($newOtp->user_id);
            //     return response()->json([
            //         'status' => 'Success',
            //         'statuscode' => 200,
            //         'message' => 'OTP has been resent successfully.',
            //         'data' => $newOtp,
            //         // 'url' => env('MAIN_URL') . 'otp-page/' . $otp . '/' . $user_id
            //     ], 200);
            // }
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
