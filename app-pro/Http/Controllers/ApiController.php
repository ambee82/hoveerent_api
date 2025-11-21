<?php

namespace App\Http\Controllers;

use App\Models\WhoweUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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

    // public function changeRole(Request $request)
    // {
    //     // Retrieve the authenticated user
    //     $user = Auth::user();

    //     // Check if the user is authenticated
    //     if (!$user) {
    //         return response()->json([
    //             'status' => 'Failed',
    //             'statuscode' => 401,
    //             'message' => 'Unauthenticated',
    //             'data' => null
    //         ]);
    //     }


    //     // Validate the request
    //     $request->validate([
    //         'role' => 'required', // Add any additional validation rules as needed
    //     ]);

    //     // Update the user's role
    //     $user->role = $request->role;

    //     // Save the changes to the user's role
    //     $user->save();

    //     // Return success response
    //     return response()->json([
    //         'status' => 'success',
    //         'statuscode' => 200,
    //         'message' => 'Role changed successfully',
    //         'data' => [
    //             'userdetails' => [
    //                 'id' => $user->id,
    //                 'whowe_id' => $user->whowe_id,
    //                 'first_name' => $user->first_name,
    //                 'last_name' => $user->last_name,
    //                 'dob' => $user->dob,
    //                 'mobile_no' => $user->mobile_no,
    //                 'email' => $user->email,
    //                 'pincode' => $user->pincode,
    //                 'terms_accepted' => $user->terms_accepted,
    //                 'subscription_plan_id' => $user->subscription_plan_id,
    //                 'is_verified' => $user->is_verified,
    //                 'is_active' => $user->is_active,
    //                 'created_at' => $user->created_at,
    //                 'updated_at' => $user->updated_at,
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
    //                 'pincode_l' => $user->pincode_l,
    //             ]
    //         ]

    //     ]);
    // }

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
        'role' => 'required|in:1,2', // Ensure role is either 1 (owner) or 2 (tenant)
    ]);

    // Map role ID to role text format
    $roleText = $request->role == 1 ? 'owner' : 'tenant';

    // Fetch all successful payments for the user with the matching role
    $successfulPayments = DB::table('payment_method')
        ->where('user_id', $user->id)
        ->where('status', 'Paid')
        ->where('active', 1) // Ensure the payment is active
        ->where('role', $roleText) // Filter by role text (owner or tenant)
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

    // If no payment is found, assign a role-based free plan
    if (!$latestPlan) {
        // Define role-based free plans
        $roleBasedFreePlans = [
            'owner' => 1, // Role "owner" -> Free Plan ID 1
            'tenant' => 2, // Role "tenant" -> Free Plan ID 2
        ];

        // Fetch the role-based free plan
        $freePlanId = $roleBasedFreePlans[$roleText] ?? null;

        if ($freePlanId) {
            $freePlan = WhoweSubscriptionPlan::where('price', 0)
            ->where('is_active', 1) // Ensure the plan is active
            ->first();

        if ($freePlan) {
            $latestPlan = [
                'id' => $freePlan->id,
                'name' => $freePlan->name,
                'duration' => $freePlan->duration,
                'duration_type' => ucfirst($freePlan->duration_type),
                'price' => $freePlan->price,
                'purchase_date' => now(), // Use current time as purchase date
                'expiry_date' => now()->addYears(10), // Set a far future expiry date
            ];
        }
        }
    }

    // Update the user's role and subscription_plan_id
    $user->role = $request->role;
    $user->subscription_plan_id = $latestPlan['id'] ?? null; // Assign the latest plan ID or null if no plan is found

    // Save the changes to the user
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
                'subscription_plan_id' => $subscribedPlans['id'] ?? 1, // Updated subscription_plan_id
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
    
// public function viewProfile()
// {
//     $user = Auth::user();
//     if (!$user) {
//         return response()->json(['status' => 'Failed', 'message' => 'User not found'], 404);
//     }

//     // Initialize profile image and government proof image
//     $profileImage = $user->profile_images ?? "";
//     $governmentProofImage = $user->government_proof_image ?? "";

//     // Initialize overall rating and user count
//     $overall_rating = false;
//     $user_count = false;

//     // Calculate overall rating and user count based on user role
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

//     // Fetch government proof details
//     $WhoweGovernmentProof = WhoweGovernmentProof::where('id', $user->government_proof)->first();


//     $roleText = ($user->role == 1) ? 'owner' : 'tenant';

//     // Fetch all successful payments for the user based on their role
//     $successfulPayments = DB::table('payment_method')
//         ->where('user_id', $user->id)
//         ->where('active', 1) // Ensure the payment is active
//         ->where('status', 'Paid') // Ensure the payment status is 'Paid'
//         ->when($user->role == 1, function ($query) {
//             // If the user is an owner, filter by owner-specific logic
//             return $query->where('role', 'owner'); // Replace 'role' with the correct column name
//         }, function ($query) {
//             // If the user is a tenant, filter by tenant-specific logic
//             return $query->where('role', 'tenant'); // Replace 'role' with the correct column name
//         })
//         ->get();

//     // Fetch subscription plan details for successful payments
//     $subscribedPlans = [];
//     foreach ($successfulPayments as $payment) {
//         $plan = WhoweSubscriptionPlan::where('duration', $payment->duration)
//             ->where('duration_type', $payment->duration_type)
//             ->where('is_active', 1) // Ensure the plan is active
//             ->first();

//         if ($plan) {
//             $subscribedPlans = [
//                 'id' => $plan->id,
//                 'name' => $plan->name,
//                 'image' => $plan->image,
//                 'color_code' => $plan->color_code,
//                 'duration' => $plan->duration,
//                 'duration_type' => ucfirst($plan->duration_type),
//                 'price' => $plan->price,
//                 'purchase_date' => $payment->purchase_date,
//                 'expiry_date' => $payment->expiry_date,
//             ];
//         }
//     }

//     // Find the latest purchased subscription plan
//     $latestPlan = collect($subscribedPlans)->sortByDesc('purchase_date')->first();

//     // If no subscription plan is found, fetch the default plan (id = 1)
//     if (!$latestPlan) {
//         $defaultPlan = WhoweSubscriptionPlan::where('id', 1)->first();
//         if ($defaultPlan) {
//             $subscribedPlans = [
//                 'id' => $defaultPlan->id,
//                 'name' => $defaultPlan->name,
//                 'image' => $defaultPlan->image,
//                 'color_code' => $defaultPlan->color_code,
//                 'duration' => $defaultPlan->duration,
//                 'duration_type' => ucfirst($defaultPlan->duration_type),
//                 'price' => $defaultPlan->price,
//                 'purchase_date' => null, // No purchase date for default plan
//                 'expiry_date' => null, // No expiry date for default plan
//             ];
//             $latestPlan = $defaultPlan;
//         }
//     }

//     // Fetch subscription plan details based on the user's subscription_plan_id
//     $subscriptionPlanDetails = null;
//     if ($user->subscription_plan_id) {
//         $subscriptionPlanDetails = WhoweSubscriptionPlan::where('id', $user->subscription_plan_id)->first();
//     }






//     // Prepare the response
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
//                 'subscription_plan_id' =>$subscribedPlans['id'] ?? 1, // Updated subscription_plan_id
//                 // 'subscription_image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/b/b6/Image_created_with_a_mobile_phone.png/220px-Image_created_with_a_mobile_phone.png',
//                 // 'color' => '#FF0000',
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
//             ],
//             'subscribed_plans' => $subscribedPlans,
//             ]
//         ];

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

    $role = $user->role == 1 ? 'owner' : ($user->role == 2 ? 'tenant' : null);

    // Fetch all successful payments for the user based on their role
    $successfulPayments = DB::table('payment_method')
        ->where('user_id', $user->id)
        ->where('active', 1)
        ->where('status', 'Paid')
        ->where('role', $role)
        ->first();
    
    $activePlan = DB::table('whowe_subscription_plans')
        ->where('id', $successfulPayments->plan_id ?? 1)
        ->where('is_active', 1)
        ->first();
    
    $freePlan = DB::table('whowe_subscription_plans')
        ->where('id', 1)
        ->where('is_active', 1)
        ->first();
    
    $subscribedPlans = [
        'id' => $activePlan->id ?? $freePlan->id,
        'name' => $successfulPayments->name ?? $freePlan->name ?? 'Free Plan',
        'image' => $activePlan->image ?? $freePlan->image ?? '',
        'color_code' => $activePlan->color_code ?? $freePlan->color_code ?? '',
        'duration' => isset($successfulPayments->duration) ? (int)$successfulPayments->duration : (int)($freePlan->duration ?? 0),
        'duration_type' => ucfirst($successfulPayments->duration_type ?? $freePlan->duration_type ?? 'month'),
        'price' => $successfulPayments->price ?? $freePlan->price ?? 0,
        'purchase_date' => $successfulPayments->purchase_date ?? '',
        'expiry_date' => $successfulPayments->expiry_date ?? '',
    ];

    // Get add-on details by calling the userAddOn function
    $addOnDetails = $this->getUserAddOnDetails($user);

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
                'subscription_plan_id' =>$successfulPayments->plan_id ?? 1, // Updated subscription_plan_id
                // 'subscription_image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/b/b6/Image_created_with_a_mobile_phone.png/220px-Image_created_with_a_mobile_phone.png',
                // 'color' => '#FF0000',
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
            'subscribed_plans' => $subscribedPlans,
            // 'check' => $successfulPayments,
            'Limits' => $addOnDetails,
            ]
        ];

    return response()->json($response, 200);
}

// protected function getUserAddOnDetails($user)
// {
//     $roleId = $user->role; // 1 for owner, 2 for tenant
//     $isTenant = ($roleId == 2);
//     $roleName = $isTenant ? 'tenant' : 'owner';

//     // 1. Get free plan limits
//     $freePlan = DB::table('whowe_subscription_plans')
//         ->where('price', 0)
//         ->first();

//     // 2. Get active payment method with plan details
//     $activePlan = DB::table('payment_method as pm')
//         ->where('pm.user_id', $user->id)
//         ->where('pm.role', $roleName)
//         ->where('pm.active', 1)
//         ->where(function($query) {
//             $query->whereNull('pm.expiry_date')
//                   ->orWhere('pm.expiry_date', '>=', now());
//         })
//         ->join('whowe_subscription_plans as sp', 'pm.plan_id', '=', 'sp.id')
//         ->select('sp.*', 'pm.expiry_date')
//         ->first();

//     $isActivePlanExpired = !$activePlan;
//     $activePlanExpiryDate = $activePlan->expiry_date ?? null;

//     // 3. Get inactive payment methods
//     $inactivePlansTotal = DB::table('payment_method as pm')
//         ->join('whowe_subscription_plans as sp', 'sp.id', '=', 'pm.plan_id')
//         ->where('pm.user_id', $user->id)
//         ->where('pm.role', $roleName)
//         ->where('pm.active', 0)
//         ->sum($isTenant ? 'sp.property_verification_limit' : 'sp.property_owner_verification_limit');

//     // 4. Get ALL add-ons
//     $addOnHistory = DB::table('whowe_subscription_add_on')
//         ->where('user_id', $user->id)
//         ->where('role', $roleId)
//         ->orderBy('created_at', 'DESC')
//         ->get();

//     $addOnTotalVerifications = $addOnHistory->sum($isTenant ? 'property_verification_limit' : 'property_owner_verification_limit');
//     $addOnTotalPosts = $isTenant ? 0 : $addOnHistory->sum('property_post_limit');

//     // Calculate total allowed limits
//     $totalAllowedVerifications = ($freePlan->{$isTenant ? 'property_verification_limit' : 'property_owner_verification_limit'} ?? 0)
//                               + ($activePlan->{$isTenant ? 'property_verification_limit' : 'property_owner_verification_limit'} ?? 0)
//                               + $inactivePlansTotal
//                               + $addOnTotalVerifications;

//     $totalAllowedPosts = $isTenant ? 0 : (
//         ($freePlan->property_post_limit ?? 0)
//         + ($activePlan->property_post_limit ?? 0)
//         + $addOnTotalPosts
//     );

//     // Get used counts
//     $usedVerifications = $isTenant 
//         ? DB::table('whowe_verification_tenant_information')
//             ->where('user_id', $user->id)
//             ->count()
//         : DB::table('whowe_verification_tenant_information')
//             ->where('owner_id', $user->id)
//             ->where('status', 1)
//             ->count();

//     $usedPosts = $isTenant 
//         ? 0 
//         : DB::table('whowe_properties')
//             ->where('user_id', $user->id)
//             ->where('status', 5)
//             ->count();

//  // Calculate free plan expiry if no active plan exists
// $freePlanExpiry = null;
// $isFreePlanExpired = false;

// if (!$activePlan && isset($freePlan)) {
//     $freePlanExpiry = \Carbon\Carbon::parse($user->created_at)->addYears($freePlan->duration ?? 1);
//     $isFreePlanExpired = now()->greaterThan($freePlanExpiry);
// }

// // Prepare user payments data
// $userPayments = $activePlan ? (object)[
//     'id' => $activePlan->id,
//     'name' => $activePlan->name,
//     'price' => $activePlan->price,
//     'user_id' => $user->id,
//     'plan_id' => $activePlan->id,
//     'duration' => $activePlan->duration,
//     'duration_type' => $activePlan->duration_type,
//     'invoice' => null,
//     'role' => $roleName,
//     'active' => 1,
//     'is_free' => false,
//     'expiry_date' => $activePlan->expiry_date ?? null,
//     'is_expired' => $isActivePlanExpired ?? false
// ] : (object)[
//     'id' => 0,
//     'name' => $freePlan->name ?? 'Basic Free Plan',
//     'price' => 0,
//     'user_id' => $user->id,
//     'plan_id' => $freePlan->id ?? 0,
//     'duration' => $freePlan->duration ?? 1,
//     'duration_type' => $freePlan->duration_type ?? 'year',
//     'invoice' => null,
//     'role' => $roleName,
//     'active' => 0,
//     'is_free' => true,
//     'expiry_date' => $freePlanExpiry ? $freePlanExpiry->toDateString() : null,
//     'is_expired' => $isFreePlanExpired
// ];

// // Prepare the response structure
// $response = [
//     'activePlanExpiryDate' => $activePlanExpiryDate ?? null,
//     'addOnHistory' => $addOnHistory ?? [],
//     'limits' => $isTenant ? [
//         'expiry_date' => $userPayments->expiry_date,
//         'is_expired' => $userPayments->is_expired,
//         'used' => $usedVerifications ?? 0,
//         'total_allowed' => $totalAllowedVerifications ?? 0,
//         'remaining' => max(0, ($totalAllowedVerifications ?? 0) - ($usedVerifications ?? 0)),
//         'breakdown' => [
//             'free_plan' => $freePlan->property_verification_limit ?? 0,
//             'active_plan' => $activePlan->property_verification_limit ?? 0,
//             'inactive_plans' => $inactivePlansTotal ?? 0,
//             'add_ons' => $addOnTotalVerifications ?? 0
//         ]
//     ] : [
//         'expiry_date' => $userPayments->expiry_date,
//         'is_expired' => $userPayments->is_expired,
//         'verifications' => [
//             'used' => $usedVerifications ?? 0,
//             'total_allowed' => $totalAllowedVerifications ?? 0,
//             'remaining' => max(0, ($totalAllowedVerifications ?? 0) - ($usedVerifications ?? 0))
//         ],
//         'posts' => [
//             'used' => $usedPosts ?? 0,
//             'total_allowed' => $totalAllowedPosts ?? 0,
//             'remaining' => max(0, ($totalAllowedPosts ?? 0) - ($usedPosts ?? 0))
//         ]
//     ]
// ];

// return $response;
// }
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
    $usedVerifications = null;
    if ($user->role == 1) { // Owner
        $usedVerifications =  DB::table('whowe_verification_tenant_information')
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
            ->whereIn('status', [5,6])
            ->count();

    // Calculate remaining counts
    $remainingVerifications = max(0, $totalAllowedVerifications - $usedVerifications);
    $remainingPosts = $isTenant ? 0 : max(0, $totalAllowedPosts - $usedPosts);

    // Prepare post data (explicit null for tenants)
    $postData = $isTenant 
        ? [
            'used' => null,
            'total_allowed' => null,
            'remaining' => null
        ]
        : [
            'used' => $usedPosts,
            'total_allowed' => $totalAllowedPosts,
            'remaining' => $remainingPosts
        ];

    return [
        'post' => $postData,
        'verification' => [
            'used' => $usedVerifications ?? 0,
            'total_allowed' => $totalAllowedVerifications,
            'remaining' => $remainingVerifications
        ]
    ];
}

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
