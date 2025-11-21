<?php

namespace App\Http\Controllers;

use App\Models\VerificationCode;
use App\Models\{
    WhoweUsers,
    VerifiedAddress,
    WhoweEnrollment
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
        Mail::to($request->email)->queue(new MyMail($user, $otpDetails));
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
        // Construct the Whowe ID
        // You can customize the construction logic according to your requirements

        // return "WOWID-" . strtoupper(substr($firstName, 0, 1)) . strtoupper(substr($lastName, 0, 1)) .
        //     "-(91)-" . substr($phoneNumber, -4) . "-" . substr(explode('-', $dob)[2], -4) . "-" . substr($pincode, -4);


        // return "hov-" . strtoupper(substr($firstName, 0, 1)) . strtoupper(substr($lastName, 0, 1)) .
        //     "-91-" . substr($phoneNumber, -4) . "-" . substr(explode('-', $dob)[0], -4) . "-" . substr($pincode, -4);

        $lastUser = WhoweUsers::orderby('id', 'DESC')->first();

        $newUserId = ($lastUser ? $lastUser->id : 0) + 1;


        return "hov" . strtoupper(substr($firstName, 0, 1)) . strtoupper(substr($lastName, 0, 1)) .
            substr($phoneNumber, -2) . substr(explode('-', $dob)[0], -4)  . substr($pincode, -2) . str_pad($newUserId, 3, '0', STR_PAD_LEFT);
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
            'expire_at' => Carbon::now()->addMinutes(10),
        ]);
    }



    public function addAddress(Request $request)
    {
        // Validate input data
        $validator = Validator::make($request->all(), [
            'first_name' => 'required',
            'last_name' => 'required',
            'dob' => 'required',
            'mobile_no' => 'required',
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
            return response()->json([
                'status' => 'Failed',
                'statuscode' => 400,
                'message' => $validator->errors()
            ], 400);
        }
        // Get the authenticated user
        $user = Auth::user();

        // Check if the user instance exists
        if (!$user) {
            return response()->json(['status' => 'Failed', 'message' => 'User not found.'], 404);
        }
        // Handle profile image upload and insertion into the database
        $userId = Auth::id(); // Get the authenticated user's ID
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
            'pincode_l' => $request->pincode_l
        ]);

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
             $mailcheck = Mail::to($user->email)->send(new MyMail($user, $otpDetails));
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
                ]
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
}
