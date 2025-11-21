<?php

namespace App\Http\Controllers;

use App\Models\WhoweUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\QueryException;
use Illuminate\Validation\Rule;
use App\Models\VerificationCode;
use App\Models\{
    Rating,
    WhoweGovernmentProof,
    WhoweEnrollment,
    WhoweSubscriptionPlan
};
use Carbon\Carbon;

class ApiController extends Controller
{

    public function changeRole(Request $request)
    {
        // Retrieve the authenticated user
        $user = Auth::user();

        // Check if the user is authenticated
        if (!$user) {
            return response()->json([
                'status' => 'Failed',
                'statuscode' => 401,
                'message' => 'Unauthenticated',
                'data' => null
            ]);
        }


        // Validate the request
        $request->validate([
            'role' => 'required', // Add any additional validation rules as needed
        ]);

        // Update the user's role
        $user->role = $request->role;

        // Save the changes to the user's role
        $user->save();

        // Return success response
        return response()->json([
            'status' => 'success',
            'statuscode' => 200,
            'message' => 'Role changed successfully',
            'data' => [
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
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                ],
                'roledetails' => [
                    'role' => $user->role,
                ],
                'locationdetails' => [
                    'address1' => $user->address1,
                    'address2' => $user->address2,
                    'city' => $user->city,
                    'state' => $user->state,
                    'country' => $user->country,
                    'pincode_l' => $user->pincode_l,
                ]
            ]

        ]);
    }

    // public function viewProfile()
    // {
    //     $user = Auth::user();
    //     if (!$user) {
    //         return response()->json(['status' => 'Failed', 'message' => 'User not found'], 404);
    //     }
    //     if ($user->profile_images === null) {
    //         $profileImage = "";
    //     } else {
    //         // Concatenate the base URL with the path to the profile image directory
    //         $profileImage = $user->profile_images;
    //     }
    //     if ($user->government_proof_image === null) {
    //         $governmentProofImage = "";
    //     } else {
    //         $governmentProofImage =  $user->government_proof_image;
    //     }

    //     $overall_rating = false;
    //     $user_count = false;

    //     switch ($user->role) {
    //         case 1: // Owner
    //             $userRatings = Rating::where('owner_id', $user->id)
    //                 ->where('role', 1)
    //                 ->get();

    //             $totalUserRatings = $userRatings->count();
    //             $sumUserRatings = $userRatings->sum('rating');
    //             $overallUserRating = $totalUserRatings > 0 ? round($sumUserRatings / $totalUserRatings, 1) : 0;
    //             $userCount = $userRatings->pluck('tenant_id')->unique()->count();

    //             $overall_rating = $overallUserRating;
    //             $user_count = $userCount;

    //             break;

    //         case 2: // Tenant



    //             $userRatings = Rating::where('tenant_id', $user->id)
    //                 ->where('role', 2)
    //                 ->get();

    //             $totalUserRatings = $userRatings->count();
    //             $sumUserRatings = $userRatings->sum('rating');
    //             $overallUserRating = $totalUserRatings > 0 ? round($sumUserRatings / $totalUserRatings, 1) : 0;
    //             $userCount = $userRatings->pluck('owner_id')->unique()->count();

    //             $overall_rating = $overallUserRating;
    //             $user_count = $userCount;

    //             break;

    //         default: // Guest or unknown role

    //             break;
    //     }

    //     $WhoweGovernmentProof = WhoweGovernmentProof::where('id', $user->government_proof)->first();
    //     $response = [
    //         'status' => 'Success',
    //         'statuscode' => 200,
    //         'message' => 'User profile retrieved successfully',
    //         'data' => [
    //             'userdetails' => [
    //                 'id' => $user->id,
    //                 'whowe_id' => strtolower($user->whowe_id),
    //                 'first_name' => $user->first_name,
    //                 'last_name' => $user->last_name,
    //                 'dob' => $user->dob,
    //                 'mobile_no' => $user->mobile_no,
    //                 'email' => $user->email,
    //                 'pincode' => $user->pincode,
    //                 'profile_images' => $profileImage,
    //                 'government_proof_image' => $governmentProofImage,
    //                 'terms_accepted' => $user->terms_accepted,
    //                 'subscription_plan_id' => $user->subscription_plan_id,
    //                 'is_verified' => $user->is_verified,
    //                 'is_active' => $user->is_active,
    //                 'created_at' => $user->created_at,
    //                 'updated_at' => $user->updated_at,
    //                 'overall_rating' => (string)$overall_rating,
    //                 'user_count' => (int) $user_count,


    //                 'government_proof' => $WhoweGovernmentProof,
    //             ],
    //             'roledetails' => [
    //                 'role' => $user->role,
    //             ],
    //             'locationdetails' => [
    //                 'address1' => $user->address1,
    //                 'address2' => $user->address2,
    //                 'city' => $user->city,
    //                 'state' => $user->state,
    //                 'country' => $user->country,
    //                 'pincode' => $user->pincode,
    //                 'pincode_l' => $user->pincode_l,
    //             ]
    //         ]

    //     ];

    //     return response()->json($response, 200);
    // }
    
public function viewProfile()
{
    $user = Auth::user();
    if (!$user) {
        return response()->json(['status' => 'Failed', 'message' => 'User not found'], 404);
    }

    // Initialize profile image and government proof image
    $profileImage = $user->profile_images ?? "";
    $governmentProofImage = $user->government_proof_image ?? "";

    // Initialize overall rating and user count
    $overall_rating = false;
    $user_count = false;

    // Calculate overall rating and user count based on user role
    switch ($user->role) {
        case 1: // Owner
            $userRatings = Rating::where('owner_id', $user->id)
                ->where('role', 1)
                ->get();
            $totalUserRatings = $userRatings->count();
            $sumUserRatings = $userRatings->sum('rating');
            $overallUserRating = $totalUserRatings > 0 ? round($sumUserRatings / $totalUserRatings, 1) : 0;
            $userCount = $userRatings->pluck('tenant_id')->unique()->count();
            $overall_rating = $overallUserRating;
            $user_count = $userCount;
            break;

        case 2: // Tenant
            $userRatings = Rating::where('tenant_id', $user->id)
                ->where('role', 2)
                ->get();
            $totalUserRatings = $userRatings->count();
            $sumUserRatings = $userRatings->sum('rating');
            $overallUserRating = $totalUserRatings > 0 ? round($sumUserRatings / $totalUserRatings, 1) : 0;
            $userCount = $userRatings->pluck('owner_id')->unique()->count();
            $overall_rating = $overallUserRating;
            $user_count = $userCount;
            break;

        default: // Guest or unknown role
            break;
    }

    // Fetch government proof details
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

    // Prepare the response
    $response = [
        'status' => 'Success',
        'statuscode' => 200,
        'message' => 'User profile retrieved successfully',
        'data' => [
            'userdetails' => [
                'id' => $user->id,
                'whowe_id' => strtolower($user->whowe_id),
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'dob' => $user->dob,
                'mobile_no' => $user->mobile_no,
                'email' => $user->email,
                'pincode' => $user->pincode,
                'profile_images' => $profileImage,
                'government_proof_image' => $governmentProofImage,
                'terms_accepted' => $user->terms_accepted,
                'is_verified' => $user->is_verified,
                'is_active' => $user->is_active,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
                'overall_rating' => (string)$overall_rating,
                'user_count' => (int) $user_count,
                'government_proof' => $WhoweGovernmentProof,
            ],
            'roledetails' => [
                'role' => $user->role,
            ],
            'locationdetails' => [
                'address1' => $user->address1,
                'address2' => $user->address2,
                'city' => $user->city,
                'state' => $user->state,
                'country' => $user->country,
                'pincode' => $user->pincode,
                'pincode_l' => $user->pincode_l,
            ],
            'subscribed_plans' => $subscribedPlans, // Include all subscribed plans here
        ]
    ];

    return response()->json($response, 200);
}

    public function editProfile(Request $request)
    {
        // Validate input data
        $validator = Validator::make($request->all(), [

            'dob' => 'nullable',
            'email' => 'nullable|email',
            'pincode' => 'nullable',
            'address1' => 'nullable',
            'address2' => 'nullable',
            'city' => 'nullable',
            'state' => 'nullable',
            'country' => 'nullable',
            'government_proof_image' => 'nullable|file|mimes:jpeg,png,jpg,pdf,doc,docx',
            'profile_images' => 'nullable|sometimes|image|mimes:jpeg,jpg,png,gif,svg'
        ]);


        // Check if validation fails
        if ($validator->fails()) {
            return response()->json(['status' => 'Failed', 'message' => $validator->errors()], 400);
        }

        // Get the authenticated user
        $user = Auth::user();

        // Check if the user instance exists
        if (!$user) {
            return response()->json(['status' => 'Failed', 'message' => 'User not found.'], 404);
        }
        // Handle profile image upload and insertion into the database
        $userID = Auth::id(); // Get the authenticated user's ID
        $date = date('Ymd'); // Get the current date in YYYYMMDD format
        $profileImagePath = "";
        $governmentProofImagePath = "";

        // Check if profile image is provided
        if ($request->hasFile('profile_images')) {
            $extension = $request->file('profile_images')->extension();
            $profileImageName = $userID . '_' . $date . '.' . $extension;

            $request->file('profile_images')->move(public_path('profile_images'), $profileImageName);

            $user->profile_images = '/profile_images/' . $profileImageName;

            // Construct profile image URL
            $profileImagePath = env('MAIN_URL') . $user->profile_images;
        }

        // Check if government proof image is provided
        if ($request->hasFile('government_proof_image')) {
            $extension = $request->file('government_proof_image')->extension();
            $governmentProofImageName = $userID . '_' . $date . '.' . $extension;

            $request->file('government_proof_image')->move(public_path('government_proof_images'), $governmentProofImageName);

            $user->government_proof_image = '/government_proof_images/' . $governmentProofImageName;

            // Construct government proof image URL
            $governmentProofImagePath = env('MAIN_URL') . $user->government_proof_image;
        }

        $user->update([

            'dob' => $request->dob,
            'email' => $request->email,
            'pincode' => $request->pincode,
            'address1' => $request->address1,
            'address2' => $request->address2,
            'city' => $request->city,
            'state' => $request->state,
            'country' => $request->country,
            'government_proof_image' => $governmentProofImagePath,
            'profile_images' => $profileImagePath,
            'is_new_address' => 1,
            'pincode_l' => $request->pincode_l
        ]);

        // Update profile image and government proof image URLs
        $profileImagePath = $profileImagePath ? $profileImagePath : "";
        $governmentProofImagePath = $governmentProofImagePath ? $governmentProofImagePath : "";

        // if ($request->enrollment_id) {
        //     WhoweEnrollment::where('id', $request->enrollment_id)->update(['veryfied_address' => 'true']);
        // }
        // Custom response data
        $responseData = [
            'status' => 'Success',
            'statuscode' => 200,
            'message' => 'Profile updated successfully.',
            'data' => [
                'userdetails' => [
                    'id' => $user->id,
                    'whowe_id' => $user->whowe_id,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'dob' => $user->dob,
                    'mobile_no' => $user->mobile_no,
                    'email' => $user->email,
                    'pincode' => $user->pincode,
                    'profile_images' => $profileImagePath,
                    'government_proof_image' => $governmentProofImagePath,
                    'terms_accepted' => $user->terms_accepted,
                    'subscription_plan_id' => $user->subscription_plan_id,
                    'is_verified' => $user->is_verified,
                    'is_active' => $user->is_active,
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                ],
                'roledetails' => [
                    'role' => $user->role,
                ],
                'locationdetails' => [
                    'address1' => $user->address1,
                    'address2' => $user->address2,
                    'city' => $user->city,
                    'state' => $user->state,
                    'country' => $user->country,
                    'pincode_l' => $user->pincode_l,
                ]
            ]
        ];

        // Return the response with JSON and status code
        return response()->json($responseData, 200);
    }
    public function sendOtp(Request $request)
    {
        try {
            // Validate the input field
            $request->validate([
                'identifier' => 'required|string',
            ]);
            // Retrieve the authenticated user
            $user = Auth::user();

            // Check if the user is authenticated
            if (!$user) {
                // If user is not authenticated, return unauthorized response
                return response()->json([
                    'status' => 'Failed',
                    'statuscode' => 401,
                    'message' => 'Unauthorized'

                ], 401);
            }

            // Check if the input is a mobile number or Whowe ID
            $identifier = $request->input('identifier');
            $user = WhoweUsers::where('mobile_no', $identifier)
                ->orWhere('whowe_id', $identifier)
                ->first();

            if (!$user) {
                // If user is not found, return validation error
                return response()->json([
                    'status' => 'Failed',
                    'statuscode' => 400,
                    'message' => 'Validation error',
                    'data' => 'User not found.'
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
                'message' => 'Validation error',
                'data' => $e->validator->errors()->all()
            ], 400);
        }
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
            'expire_at' => Carbon::now()->addMinutes(10)
        ]);
    }

    public function updatePhoneNumber(Request $request)
    {
        try {
            // Validate the input fields
            $request->validate([

                'new_phone_number' => 'required|string',

            ]);

            // OTP is verified, update the user's phone number with the new one
            $user = Auth::user();
            $user->mobile_no = $request->new_phone_number;
            $user->save();

            // Return success response
            return response()->json([
                'status' => 'Success',
                'statuscode' => 200,
                'message' => 'Phone number updated successfully.',
            ], 200);
        } catch (ValidationException $e) {
            // Handle validation errors
            return response()->json([
                'status' => 'Failed',
                'message' => 'Validation error',
                'errors' => $e->validator->errors()
            ], 422);
        } catch (\Exception $e) {
            // Handle other exceptions
            return response()->json([
                'status' => 'Failed',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    public function verifyOTPForPhoneNumber(Request $request)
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
                'statuscode' => 400,
                'message' => 'Invalid or expired OTP'
            ], 400);
        }

        // Update OTP expiry to mark it as used
        $otp->update(['expire_at' => Carbon::now()]);

        // Retrieve the user
        $user = WhoweUsers::find($request->user_id);

        // Authenticate the user
        if ($user) {




            // Prepare success response data
            $responseData = [
                'status' => 'Success',
                'statuscode' => 200,
                'message' => 'OTP verified successfully',

            ];

            // Return the response with JSON and status code
            return response()->json($responseData, 200);
        }

        // User not found
        return response()->json([
            'status' => 'Failed',
            'statuscode' => 400,
            'message' => 'User not found',
            'data' => null
        ], 400);
    }

    public function GovermentProof()
    {
        try {
            $proof = WhoweGovernmentProof::all();
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Get Data Successfully',
                'data' =>   $proof,
            ], 200);
        } catch (\Exception $e) {
            // Handle other exceptions
            return response()->json([
                'status' => 'Failed',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
