<?php

namespace App\Http\Controllers;

use App\Models\WhoweAmenity;
use App\Models\WhoweProperty;
use App\Models\WhoweEnrollment;
use App\Models\WhowePropertyLocation;
use App\Models\WhowePropertyType;
use App\Models\WhowePropertyAmenity;
use App\Models\WhowePropertyMedia;
use App\Models\{
    WhoweSubscriptionPlan,
    WhowePropertyimage,
    WhoweFavourites,
    whoweLog,
    PgRent
};
use App\Models\WhoweUsers;
use App\Models\Rating;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use App\Mail\PropertyLiveMail;
use App\Mail\PropertyStopLiveMail;


class PropertyController extends Controller
{
    function extractNumericValue($value)
    {
        return (float) preg_replace('/[^\d.]/', '', $value);
    }

    private function parseSize($sizeData)
    {
        // Default unit to sqft if not specified
        $unit = 'sqft';
        $value = null;

        // Extract the numeric value and unit from the size data
        if (preg_match('/^(\d+\.?\d*)\s*(cent|acre|sqft|ground)?$/i', $sizeData, $matches)) {
            $value = $matches[1];
            if (isset($matches[2])) {
                $unit = strtolower($matches[2]);
            }
        }

        return ['value' => $value, 'unit' => $unit];
    }

    private function convertToSqft($size, $unit)
    {
        if ($size === null || !is_numeric($size)) {
            return null;
        }

        $size = (float) $size;

        // Conversion logic based on the unit
        switch ($unit) {
            case 'cent':
                return $size * 435.6; // 1 cent = 435.6 sqft
            case 'acre':
                return $size * 43560; // 1 acre = 43560 sqft
            case 'ground':
                return $size * 2400; // 1 ground = 2400 sqft
            case 'sqft':
            default:
                return $size;
        }
    }
    private function formatIndianNumber($number)
    {
        $decimal = '';
        if (($pos = strpos($number, '.')) !== false) {
            $decimal = substr($number, $pos);
            $number = substr($number, 0, $pos);
        }
        $lastThree = substr($number, -3);
        $restUnits = substr($number, 0, -3);
        if ($restUnits != '') {
            $lastThree = ',' . $lastThree;
        }
        $formattedNumber = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $restUnits) . $lastThree . $decimal;
        return $formattedNumber;
    }

    public function guestMethod(Request $request){
    // Default role for unauthenticated users (you can set this to whatever makes sense for your app)
    $role = 2; // Assuming 2 is the default role for public/non-authenticated users

    // Retrieve all active properties for 'Home' category (not limited to a specific user)
    $homeProperties = WhoweProperty::where('category', 'Home')
        ->where('is_active', '<>', WhoweProperty::ARCHIVED)
        ->with(['location', 'media', 'amenities', 'addpropertyimage', 'ratings', 'adminquery', 'propertyTypes'])
        ->latest()
        ->get()
        ->map(function ($property) use ($role) {
            if ($property->propertyTypes && $property->propertyTypes->type === 'Others' && $property->other_property_commercial) {
                $property->propertyTypes->type .= ' - ' . $property->other_property_commercial;
            }
            
            // Filter ratings based on the role
            $ratings = $property->ratings->where('role', $role);

            $totalRatings = $ratings->count();
            $overallRating = $totalRatings > 0 ? round($ratings->avg('rating'), 1) : 0;
            $userCount = $ratings->pluck('tenant_id')->unique()->count();

            // Check if the property is enrolled
            $isEnrolled = WhoweEnrollment::where('property_id', $property->id)
                ->where('status', 2)
                ->exists();

            $property->overall_rating = (string)$overallRating;
            $property->user_count = $userCount;
            $property->isEnrolled = $isEnrolled;
            unset($property->ratings);

            return $property;
        });

    // Retrieve all active properties for 'Commercial' category
    $commercialProperties = WhoweProperty::where('category', 'Commercial')
        ->where('is_active', '<>', WhoweProperty::ARCHIVED)
        ->with(['location', 'media', 'amenities', 'addpropertyimage', 'ratings', 'adminquery', 'propertyTypes'])
        ->latest()
        ->get()
        ->map(function ($property) use ($role) {
            if ($property->propertyTypes && $property->propertyTypes->type === 'Others' && $property->other_property_commercial) {
                $property->propertyTypes->type .= ' - ' . $property->other_property_commercial;
            }
            
            $ratings = $property->ratings->where('role', $role);

            $totalRatings = $ratings->count();
            $overallRating = $totalRatings > 0 ? round($ratings->avg('rating'), 1) : 0;
            $userCount = $ratings->pluck('tenant_id')->unique()->count();

            $isEnrolled = WhoweEnrollment::where('property_id', $property->id)
                ->where('status', 2)
                ->exists();

            $property->isEnrolled = $isEnrolled;
            $property->overall_rating = (string) $overallRating;
            $property->user_count = $userCount;
            unset($property->ratings);

            return $property;
        });

    // Retrieve all active properties for 'PG' category
    $pgProperties = WhoweProperty::where('category', 'PG')
        ->select(
            'id',
            'category',
            'property_name',
            'short_name',
            'description',
            'age',
            'community',
            'status',
            'draftstep',
            'id_proof',
            'disabled_person',
            'preferred_gender',
            'room_category',
            'pg_rent',
            'food_provided',
            'food_category',
            'pg_deposit',
            'created_at',
            'updated_at'
        )
        ->where('is_active', '<>', WhoweProperty::ARCHIVED)
        ->with(['location', 'media', 'addpropertyimage', 'ratings', 'adminquery', 'propertyTypes'])
        ->latest()
        ->get()
        ->map(function ($property) use ($role) {
            if ($property->propertyTypes && $property->propertyTypes->type === 'Others' && $property->other_property_commercial) {
                $property->propertyTypes->type .= ' - ' . $property->other_property_commercial;
            }
            
            $ratings = $property->ratings->where('role', $role);

            $totalRatings = $ratings->count();
            $overallRating = $totalRatings > 0 ? round($ratings->avg('rating'), 1) : 0;
            $userCount = $ratings->pluck('tenant_id')->unique()->count();

            $isEnrolled = WhoweEnrollment::where('property_id', $property->id)
                ->where('status', 2)
                ->exists();

            $property->room_category = !empty($property->room_category) ? explode(',', $property->room_category) : [];
            $property->pg_rent = !empty($property->pg_rent) ? array_map(function ($rent) {
                $parts = explode('-', $rent);
                return trim(str_replace('₹', '', $parts[0]));
            }, explode(',', $property->pg_rent)) : [];
            $property->food_provided = !empty($property->food_provided) ? explode(',', $property->food_provided) : [];
            $property->pg_deposit = !empty($property->pg_deposit) ? explode(',', $property->pg_deposit) : [];

            $property->overall_rating = (string)$overallRating;
            $property->user_count = $userCount;
            $property->isEnrolled = $isEnrolled;
            unset($property->ratings);

            return $property;
        });

    foreach ($pgProperties as &$prop) {
        $prop->preferred_gender = $prop->preferred_gender == "Both" ? 'Male,Female' : $prop->preferred_gender;
        $prop->food_category = $prop->food_category == "Both" ? 'Veg,Non-Veg' : $prop->food_category;
    }

    return response()->json([
        'home' => $homeProperties,
        'commercial' => $commercialProperties,
        'PG' => $pgProperties,
    ]);
}


    // public function index(Request $request)
    // {
    //     // Determine the role of the authenticated user
    //     $role = auth()->user()->role == 1 ? 1 : 2;
    //     // $role = auth()->user()->role == 1 ? 1 : 2;

    //     // Retrieve properties belonging to the authenticated user for 'Home' category
    //     $homeProperties = WhoweProperty::where('user_id', auth()->id())
    //         ->where('category', 'Home')
    //         ->where('is_active', '<>', WhoweProperty::ARCHIVED)
    //         ->with(['location', 'media', 'amenities', 'addpropertyimage', 'ratings', 'adminquery', 'propertyTypes']) // Include ratings in eager loading
    //         ->orderBy('updated_at', 'desc')
    //         ->get()
    //         ->map(function ($property) use ($role) {
    //             if ($property->propertyTypes && $property->propertyTypes->type === 'Others' && $property->other_property_commercial) {
    //                 $property->propertyTypes->type .= ' - ' . $property->other_property_commercial;
    //             }
    //             // Filter ratings based on the user's role
    //             $ratings = $property->ratings->where('role', $role);

    //             $totalRatings = $ratings->count();
    //             $overallRating = $totalRatings > 0 ? round($ratings->avg('rating'), 1) : 0;
    //             $userCount = $ratings->pluck('tenant_id')->unique()->count();

    //             // Check if the property is enrolled
    //             $isEnrolled = WhoweEnrollment::where('property_id', $property->id)
    //                 ->where('status', 2)
    //                 ->exists();

    //             $property->overall_rating = (string)$overallRating;
    //             $property->user_count = $userCount;
    //             $property->isEnrolled = $isEnrolled;
    //             unset($property->ratings); // Remove the ratings array to clean up the response

    //             return $property;
    //         });

    //     // Retrieve properties belonging to the authenticated user for 'Commercial' category
    //     $commercialProperties = WhoweProperty::where('user_id', auth()->id())
    //         ->where('category', 'Commercial')
    //         ->where('is_active', '<>', WhoweProperty::ARCHIVED)
    //         ->with(['location', 'media', 'amenities', 'addpropertyimage', 'ratings', 'adminquery', 'propertyTypes']) // Include ratings in eager loading
    //         ->orderBy('updated_at', 'desc')
    //         ->get()
    //         ->map(function ($property) use ($role) {
    //             if ($property->propertyTypes && $property->propertyTypes->type === 'Others' && $property->other_property_commercial) {
    //                 $property->propertyTypes->type .= ' - ' . $property->other_property_commercial;
    //             }
    //             // Filter ratings based on the user's role
    //             $ratings = $property->ratings->where('role', $role);

    //             $totalRatings = $ratings->count();
    //             $overallRating = $totalRatings > 0 ? round($ratings->avg('rating'), 1) : 0;
    //             $userCount = $ratings->pluck('tenant_id')->unique()->count();

    //             // Check if the property is enrolled
    //             $isEnrolled = WhoweEnrollment::where('property_id', $property->id)
    //                 ->where('status', 2)
    //                 ->exists();

    //             $property->isEnrolled = $isEnrolled;
    //             $property->overall_rating = (string) $overallRating;
    //             $property->user_count = $userCount;
    //             unset($property->ratings); // Remove the ratings array to clean up the response

    //             return $property;
    //         });

    // $pgProperties = WhoweProperty::where('user_id', auth()->id())
    //     ->select(
    //         'id',
    //         'category',
    //         'property_name',
    //         'short_name',
    //         'description',
    //         'age',
    //         'community',
    //         'status',
    //         'draftstep',
    //         'id_proof',
    //         'disabled_person',
    //         'preferred_gender',
    //         'room_category',
    //         'pg_rent',
    //         'food_provided',
    //         'food_category',
    //         'pg_deposit',
    //         'created_at',
    //         'updated_at',
    //         'reason',
    //         'query',
    //     )
    //     ->where('category', 'PG')
    //     ->where('is_active', '<>', WhoweProperty::ARCHIVED)
    //     ->with(['location', 'media', 'addpropertyimage', 'ratings', 'adminquery', 'propertyTypes'])
    //     ->orderBy('updated_at', 'desc')
    //     ->get()
    //     ->map(function ($property) use ($role) {
    //         if ($property->propertyTypes && $property->propertyTypes->type === 'Others' && $property->other_property_commercial) {
    //             $property->propertyTypes->type .= ' - ' . $property->other_property_commercial;
    //         }
            
    //         $ratings = $property->ratings->where('role', $role);
    //         $totalRatings = $ratings->count();
    //         $overallRating = $totalRatings > 0 ? round($ratings->avg('rating'), 1) : 0;
    //         $userCount = $ratings->pluck('tenant_id')->unique()->count();

    //         $isEnrolled = WhoweEnrollment::where('property_id', $property->id)
    //             ->where('status', 2)
    //             ->exists();
                    
    //         $user = Auth::user();
    //            // Get free plan room limit for use in pg_bed_count
    //         $freePlan = DB::table('whowe_subscription_plans')
    //             ->where('id', 1) // Free plan has id=1
    //             ->where('is_active', 1)
    //             ->first();

    //         $freePlanRoomLimit = $freePlan ? $freePlan->single_room_limit : 0;    
    //             // Get pg_bed_count from pg_payment table
    //         $pgPayment = DB::table('pg_payment')
    //             ->where('property_id', $property->id)
    //             ->where('status', 'Paid') // Only consider paid payments
    //             ->first();

    //         $pgCount = DB::table('pg_property')
    //             ->where('property_id', $property->id)
    //             ->sum('pg_bedrooms');

    

    //         $property->pg_bed_count = $pgPayment ? (int)$pgPayment->pg_bed_count : (int)$freePlanRoomLimit; //send here remaing limit count

    //         // $property->pg_bed_count = $pgPayment ? $pgPayment->pg_bed_count : 0;
    //         $property->pg_bed_rooms = $pgCount ? (int)$pgCount : 0; 

    //         $property->room_category = !empty($property->room_category) ? explode(',', $property->room_category) : [];
    //         $property->pg_rent = !empty($property->pg_rent) ? array_map(function ($rent) {
    //             $parts = explode('-', $rent);
    //             return trim(str_replace('₹', '', $parts[0]));
    //         }, explode(',', $property->pg_rent)) : [];
    //         $property->food_provided = !empty($property->food_provided) ? explode(',', $property->food_provided) : [];
    //         $property->pg_deposit = !empty($property->pg_deposit) ? explode(',', $property->pg_deposit) : [];

    //         $property->overall_rating = (string)$overallRating;
    //         $property->user_count = $userCount;
    //         $property->isEnrolled = $isEnrolled;
    //         unset($property->ratings);

    //         return $property;
    //     });
            
    //     foreach ($pgProperties as &$prop) {
    //         $prop->preferred_gender = $prop->preferred_gender == "Both" ? 'Male,Female' : $prop->preferred_gender;
    //         $prop->food_category = $prop->food_category == "Both" ? 'Veg,Non-Veg' : $prop->food_category;
    //     }
    //     // Return the properties as a JSON response
    //     return response()->json([
    //         'home' => $homeProperties,
    //         'commercial' => $commercialProperties,
    //         'PG' => $pgProperties,
    //     ]);
    // }

    public function index(Request $request)
{
    // Determine the role of the authenticated user
    $role = auth()->user()->role == 1 ? 1 : 2;

    // Retrieve properties for 'Home' category (unchanged)
    $homeProperties = WhoweProperty::where('user_id', auth()->id())
        ->where('category', 'Home')
        ->where('is_active', '<>', WhoweProperty::ARCHIVED)
        ->with(['location', 'media', 'amenities', 'addpropertyimage', 'ratings', 'adminquery', 'propertyTypes'])
        ->orderBy('updated_at', 'desc')
        ->get()
        ->map(function ($property) use ($role) {
            if ($property->propertyTypes && $property->propertyTypes->type === 'Others' && $property->other_property_commercial) {
                $property->propertyTypes->type .= ' - ' . $property->other_property_commercial;
            }
            $ratings = $property->ratings->where('role', $role);
            $totalRatings = $ratings->count();
            $overallRating = $totalRatings > 0 ? round($ratings->avg('rating'), 1) : 0;
            $userCount = $ratings->pluck('tenant_id')->unique()->count();
            $isEnrolled = WhoweEnrollment::where('property_id', $property->id)
                ->where('status', 2)
                ->exists();
            $property->overall_rating = (string)$overallRating;
            $property->user_count = $userCount;
            $property->isEnrolled = $isEnrolled;
            unset($property->ratings);
            return $property;
        });

    // Retrieve properties for 'Commercial' category (unchanged)
    $commercialProperties = WhoweProperty::where('user_id', auth()->id())
        ->where('category', 'Commercial')
        ->where('is_active', '<>', WhoweProperty::ARCHIVED)
        ->with(['location', 'media', 'amenities', 'addpropertyimage', 'ratings', 'adminquery', 'propertyTypes'])
        ->orderBy('updated_at', 'desc')
        ->get()
        ->map(function ($property) use ($role) {
            if ($property->propertyTypes && $property->propertyTypes->type === 'Others' && $property->other_property_commercial) {
                $property->propertyTypes->type .= ' - ' . $property->other_property_commercial;
            }
            $ratings = $property->ratings->where('role', 1);
            $totalRatings = $ratings->count();
            $overallRating = $totalRatings > 0 ? round($ratings->avg('rating'), 1) : 0;
            $userCount = $ratings->pluck('tenant_id')->unique()->count();
            $isEnrolled = WhoweEnrollment::where('property_id', $property->id)
                ->where('status', 2)
                ->exists();
            $property->isEnrolled = $isEnrolled;
            $property->overall_rating = (string)$overallRating;
            $property->user_count = $userCount;
            unset($property->ratings);
            return $property;
        });

    $user = Auth::user();

    // Get free plan room limit
    $freePlan = DB::table('whowe_subscription_plans')
        ->where('id', 1)
        ->where('is_active', 1)
        ->first();
    $freePlanRoomLimit = $freePlan ? $freePlan->single_room_limit : 0;

    // Get user's active subscription plan
    $activePlan = DB::table('payment_method')
        ->where('user_id', $user->id)
        ->where('role', 'owner')
        ->where('status', 'Paid')
        ->where('active', 1)
        ->where(function ($query) {
            $query->whereNull('expiry_date')
                  ->orWhere('expiry_date', '>=', now());
        })
        ->first();

    // Determine current plan (paid or fallback to free)
    $currentPlan = $activePlan
        ? DB::table('whowe_subscription_plans')
            ->where('id', $activePlan->plan_id)
            ->where('is_active', 1)
            ->first() ?? $freePlan
        : $freePlan;

    $planRoomLimit = $currentPlan ? $currentPlan->single_room_limit : 0;

    // Get total rooms used by all live PG properties
    $usedRooms = DB::table('whowe_properties as wp')
        ->join('pg_property as pp', 'wp.id', '=', 'pp.property_id')
        ->where('wp.user_id', $user->id)
        ->where('wp.category', 'PG')
        ->where('wp.status', 5)
        ->where('wp.is_active', 2)
        ->sum('pp.pg_bedrooms');

    // Retrieve properties for 'PG' category
    $pgProperties = WhoweProperty::where('user_id', auth()->id())
        ->select(
            'id',
            'category',
            'property_name',
            'short_name',
            'description',
            'age',
            'is_blocked',
            'community',
            'status',
            'draftstep',
            'id_proof',
            'disabled_person',
            'remember_property',
            'preferred_gender',
            'room_category',
            'pg_rent',
            'food_provided',
            'food_category',
            'pg_deposit',
            'created_at',
            'updated_at',
            'reason',
            'query'
        )
        ->where('category', 'PG')
        ->where('is_active', '<>', WhoweProperty::ARCHIVED)
        ->with(['location', 'media', 'addpropertyimage', 'ratings', 'adminquery', 'propertyTypes'])
        ->orderBy('updated_at', 'desc')
        ->get()
        ->map(function ($property) use ($role, $user, $freePlanRoomLimit, $planRoomLimit, $usedRooms) {
            if ($property->propertyTypes && $property->propertyTypes->type === 'Others' && $property->other_property_commercial) {
                $property->propertyTypes->type .= ' - ' . $property->other_property_commercial;
            }

            $ratings = $property->ratings->where('role', $role);
            $totalRatings = $ratings->count();
            $overallRating = $totalRatings > 0 ? round($ratings->avg('rating'), 1) : 0;
            $userCount = $ratings->pluck('tenant_id')->unique()->count();

            $isEnrolled = WhoweEnrollment::where('property_id', $property->id)
                ->where('status', 2)
                ->exists();

            // Get pg_bed_count from pg_payment table
            $pgPayment = DB::table('pg_payment')
                ->where('property_id', $property->id)
                ->where('status', 'Paid')
                ->first();

            $pgCount = DB::table('pg_property')
                ->where('property_id', $property->id)
                ->sum('pg_bedrooms');

            // Get purchased rooms for this specific property
            $totalPurchased = DB::table('pg_payment')
                ->where('user_id', $user->id)
                ->where('status', 'Paid')
                ->where('property_id', $property->id)
                ->selectRaw('COALESCE(SUM(pg_bed_count), 0) as total_beds, COALESCE(SUM(single_room_limit + double_room_limit + triple_room_limit), 0) as total_limits')
                ->first();


            $checkPayment = DB::table('pg_payment')
                ->where('property_id', $property->id)
                ->where('status', 'Paid')
                ->exists();

            // Check if property is live
            $checkProperty = DB::table('whowe_properties')
                ->where('id', $property->id)
                ->where('status', 5) // live status
                ->where('is_active', 2) // live flag (fixed typo from 'is_ative' to 'is_active')
                ->exists();

            // dd($checkPayment, $checkProperty);

            // Assign payment status to property object
            $property->pg_payment = $checkPayment; // true or false

            // Update rooms if either payment exists or property is live
            // if ($checkPayment || $checkProperty) {
                $property->pg_payment_check = ($checkPayment || $checkProperty) ;
            // }

            $purchasedRoomsForProperty = $totalPurchased->total_beds > 0
                ? $totalPurchased->total_beds
                : $totalPurchased->total_limits;

            // Calculate total available and remaining rooms for this property
            $totalAvailableRooms = $planRoomLimit + $purchasedRoomsForProperty;
         // Calculate remaining rooms
            $remainingRooms = $totalAvailableRooms - ($usedRooms - ($property->status == 5 && $property->is_active == 2 ? $pgCount : 0));

            // Ensure remainingRooms is numeric and non-negative

            $property->pg_bed_count = (is_numeric($remainingRooms) && $remainingRooms >= 0) ? (int)$remainingRooms : 0;
            $property->pg_bed_rooms = $pgCount ? (int)$pgCount : 0;
            // $property->pg_payment_check = $checkPayment; 
         

            // $property->remaining_count = $pgCount ? (int)$pgCount : 0;

            $property->room_category = !empty($property->room_category) ? explode(',', $property->room_category) : [];
            $property->pg_rent = !empty($property->pg_rent) ? array_map(function ($rent) {
                $parts = explode('-', $rent);
                return trim(str_replace('₹', '', $parts[0]));
            }, explode(',', $property->pg_rent)) : [];
            $property->food_provided = !empty($property->food_provided) ? explode(',', $property->food_provided) : [];
            $property->pg_deposit = !empty($property->pg_deposit) ? explode(',', $property->pg_deposit) : [];

            $property->overall_rating = (string)$overallRating;
            $property->user_count = $userCount;
            $property->isEnrolled = $isEnrolled;
            unset($property->ratings);

            return $property;
        });

    foreach ($pgProperties as &$prop) {
        $prop->preferred_gender = $prop->preferred_gender == "Both" ? 'Male,Female' : $prop->preferred_gender;
        $prop->food_category = $prop->food_category == "Both" ? 'Veg,Non-Veg' : $prop->food_category;
    }

    // Return the properties as a JSON response
    return response()->json([
        'home' => $homeProperties,
        'commercial' => $commercialProperties,
        'PG' => $pgProperties,
    ]);
}

 public function guestsearch(Request $request)
  {  
    $authUserId = Auth::id();
    $user = Auth::user();
    
    // Retrieve search parameters from the request
    $localities = $request->input('locality', []);
    $propertyType = $request->input('property_type');
    $bedrooms = $request->input('bedrooms');
    $tenantsType = $request->input('tenants_type');
    $minRent = $request->input('min_rent');
    $maxRent = $request->input('max_rent');
    $availability = $request->input('availability');
    $furnishing = $request->input('furnishing');
    $categories = $request->input('category', []);
    $disabledperson = $request->input('displed_person');
    $rating = $request->input('rating');
    $Facing = $request->input('facing');
    $propertyage = $request->input('propertyage');
    $amenities = $request->input('amenities', []);
    $community = $request->input('community');
    $roomcategory = $request->input('room_category', []);
    $preferredgender = $request->input('preferred_gender');
    $foodprovided = $request->input('food_provided');
    $minpgRent = $request->input('min_pg_rent');
    $maxpgRent = $request->input('max_pg_rent');
    $foodcategory = $request->input('food_category');
    $propertyName = $request->input('property_name');

    // Parse and get the unit from the request
    $minSizeData = $request->input('min_squarefit');
    $maxSizeData = $request->input('max_squarefit');
    $minSize = $this->parseSize($minSizeData);
    $maxSize = $this->parseSize($maxSizeData);
    $requestedUnit = $minSize['unit'] ?? ($maxSize['unit'] ?? 'sqft');

    $selectedAmenities = array_keys(array_filter($amenities, function ($value) {
        return $value === true;
    }));

    $homesuccession = false;    
    $Commercialsuccession = false;  
    $PGsuccession = false;

// Main query construction
$query = WhoweProperty::query()
    ->where('status', 5)
    ->where('is_active', 2)
    // ->where('user_id', '!=', $user->id)
    ->where('is_blocked', 0)
    // ->whereIn('draftstep', [4, 5])
    ->orderBy('updated_at', 'DESC');

// Exclude properties owned by or rejected by the authenticated user
if ($authUserId) {
    $query->where('user_id', '!=', $authUserId)  // Primary exclusion of user's own properties
          ->whereDoesntHave('verifications', function ($q) use ($authUserId) {
              $q->where('user_id', $authUserId)
                ->where('status', 2);  // Exclude properties user has rejected
          });
}

    // Eager loading with conditional relationships
    $query->with([
        'location',
        'media',
        'amenities' => function ($query) use ($selectedAmenities) {
            if (!empty($selectedAmenities)) {
                $query->whereIn('amenity_id', $selectedAmenities);
            }
        },
        'propertyVerifications' => function ($query) use ($authUserId) {
            if ($authUserId) {
                $query->where('user_id', $authUserId)
                      ->select('status', 'property_id', 'user_id', 'id');
            }
        },
    ]);

    // Apply all filters
    $this->applySearchFilters($query, [
        'selectedAmenities' => $selectedAmenities,
        'localities' => $localities,
        'propertyType' => $propertyType,
        'propertyName' => $propertyName,
        'minSizeData' => $minSizeData,
        'maxSizeData' => $maxSizeData,
        'requestedUnit' => $requestedUnit,
        'Facing' => $Facing,
        'propertyage' => $propertyage,
        'community' => $community,
        'bedrooms' => $bedrooms,
        'tenantsType' => $tenantsType,
        'minRent' => $minRent,
        'maxRent' => $maxRent,
        'availability' => $availability,
        'furnishing' => $furnishing,
        'categories' => $categories,
        'disabledperson' => $disabledperson,
        'rating' => $rating,
        'roomcategory' => $roomcategory,
        'preferredgender' => $preferredgender,
        'foodprovided' => $foodprovided,
        'minpgRent' => $minpgRent,
        'maxpgRent' => $maxpgRent,
        'foodcategory' => $foodcategory,
    ]);

     // Execute the main query
    $results = $query->where('is_active', 2)
    ->where('is_blocked', 0)
    ->where('status', 5)
    // ->where('user_id', '!=', $user->id)
    ->where('status', 5)
    // ->whereIn('draftstep', [4, 5])
    ->orderBy('updated_at', 'Desc')
    ->get();

    // Fallback to user's city if no results found
    if ($results->isEmpty() && $authUserId) {
        $user = Auth::user();
        $userCity = $user->city ?? null;

        if ($userCity) {
            $fallbackQuery = clone $query;
            $fallbackQuery->whereHas('location', function ($q) use ($userCity) {
                $q->where('city', 'like', '%' . $userCity . '%');
            });

            $results = $fallbackQuery->get();

            // Set suggestion flags based on searched category
            if (!$results->isEmpty()) {
                $requestCategory = is_array($request->category) ? 
                    ($request->category[0] ?? null) : 
                    $request->category;
                
                // Check if PG was searched (either as single category or in array)
                $isPgSearch = $requestCategory === 'PG' ||      (is_array($request->category) && in_array('PG', $request->category));

                if ($isPgSearch) {
                    $PGsuccession = true;
                } elseif ($requestCategory == 'Home') {
                    $homesuccession = true;
                } elseif ($requestCategory == 'Commercial') {
                    $Commercialsuccession = true;
                }
            }
        }
    }


    // Process results
    $properties = $this->processProperties($results, $authUserId);

    return response()->json([
        'status' => 'success',
        'statuscode' => 200,
        'message' => $results->isEmpty() ? 'No properties found matching your criteria' : 'Property retrieved successfully',
        'homesuggestion' => $homesuccession,
        'commercialsuggestion' => $Commercialsuccession,
        'pgsuggestion' => $PGsuccession,
        'data' => $properties
    ], 200);
}

public function search(Request $request)
{
    // Retrieve authenticated user ID
    $authUserId = Auth::id();
    $user = Auth::user();
    
    // Retrieve search parameters from the request
    $localities = $request->input('locality', []);
    $propertyType = $request->input('property_type');
    $bedrooms = $request->input('bedrooms');
    $tenantsType = $request->input('tenants_type');
    $minRent = $request->input('min_rent');
    $maxRent = $request->input('max_rent');
    $availability = $request->input('availability');
    $furnishing = $request->input('furnishing');
    $categories = $request->input('category', []);
    $disabledperson = $request->input('displed_person');
    $rating = $request->input('rating');
    $Facing = $request->input('facing');
    $propertyage = $request->input('propertyage');
    $amenities = $request->input('amenities', []);
    $community = $request->input('community');
    $roomcategory = $request->input('room_category', []);
    $preferredgender = $request->input('preferred_gender');
    $foodprovided = $request->input('food_provided');
    $minpgRent = $request->input('min_pg_rent');
    $maxpgRent = $request->input('max_pg_rent');
    $foodcategory = $request->input('food_category');
    $propertyName = $request->input('property_name');

    // Parse and get the unit from the request
    $minSizeData = $request->input('min_squarefit');
    $maxSizeData = $request->input('max_squarefit');
    $minSize = $this->parseSize($minSizeData);
    $maxSize = $this->parseSize($maxSizeData);
    $requestedUnit = $minSize['unit'] ?? ($maxSize['unit'] ?? 'sqft');

    $selectedAmenities = array_keys(array_filter($amenities, function ($value) {
        return $value === true;
    }));

    $homesuccession = false;    
    $Commercialsuccession = false;  
    $PGsuccession = false;

// Main query construction
$query = WhoweProperty::query()
    ->where('status', 5)
    ->where('is_active', 2)
    ->where('user_id', '!=', $user->id)
    ->where('is_blocked', 0)
    // ->whereIn('draftstep', [4, 5])
    ->orderBy('updated_at', 'DESC');

// Exclude properties owned by or rejected by the authenticated user
if ($authUserId) {
    $query->where('user_id', '!=', $authUserId)  // Primary exclusion of user's own properties
          ->whereDoesntHave('verifications', function ($q) use ($authUserId) {
              $q->where('user_id', $authUserId)
                ->where('status', 2);  // Exclude properties user has rejected
          });
}

    // Eager loading with conditional relationships
    $query->with([
        'location',
        'media',
        'amenities' => function ($query) use ($selectedAmenities) {
            if (!empty($selectedAmenities)) {
                $query->whereIn('amenity_id', $selectedAmenities);
            }
        },
        'propertyVerifications' => function ($query) use ($authUserId) {
            if ($authUserId) {
                $query->where('user_id', $authUserId)
                      ->select('status', 'property_id', 'user_id', 'id');
            }
        },
    ]);

    // Apply all filters
    $this->applySearchFilters($query, [
        'selectedAmenities' => $selectedAmenities,
        'localities' => $localities,
        'propertyType' => $propertyType,
        'propertyName' => $propertyName,
        'minSizeData' => $minSizeData,
        'maxSizeData' => $maxSizeData,
        'requestedUnit' => $requestedUnit,
        'Facing' => $Facing,
        'propertyage' => $propertyage,
        'community' => $community,
        'bedrooms' => $bedrooms,
        'tenantsType' => $tenantsType,
        'minRent' => $minRent,
        'maxRent' => $maxRent,
        'availability' => $availability,
        'furnishing' => $furnishing,
        'categories' => $categories,
        'disabledperson' => $disabledperson,
        'rating' => $rating,
        'roomcategory' => $roomcategory,
        'preferredgender' => $preferredgender,
        'foodprovided' => $foodprovided,
        'minpgRent' => $minpgRent,
        'maxpgRent' => $maxpgRent,
        'foodcategory' => $foodcategory,
    ]);

    // Execute the main query
    $results = $query->where('is_active', 2)
    ->where('is_blocked', 0)
    ->where('status', 5)
    ->where('user_id', '!=', $user->id)
    ->where('status', 5)
    // ->whereIn('draftstep', [4, 5])
    ->orderBy('updated_at', 'Desc')
    ->get();

    // Fallback to user's city if no results found
    if ($results->isEmpty() && $authUserId) {
        $user = Auth::user();
        $userCity = $user->city ?? null;

        if ($userCity) {
            $fallbackQuery = clone $query;
            $fallbackQuery->whereHas('location', function ($q) use ($userCity) {
                $q->where('city', 'like', '%' . $userCity . '%');
            });

            $results = $fallbackQuery->get();

            // Set suggestion flags based on searched category
            if (!$results->isEmpty()) {
                $requestCategory = is_array($request->category) ? 
                    ($request->category[0] ?? null) : 
                    $request->category;
                
                // Check if PG was searched (either as single category or in array)
                $isPgSearch = $requestCategory === 'PG' ||      (is_array($request->category) && in_array('PG', $request->category));

                if ($isPgSearch) {
                    $PGsuccession = true;
                } elseif ($requestCategory == 'Home') {
                    $homesuccession = true;
                } elseif ($requestCategory == 'Commercial') {
                    $Commercialsuccession = true;
                }
            }
        }
    }


    // Process results
    $properties = $this->processProperties($results, $authUserId);

    return response()->json([
        'status' => 'success',
        'statuscode' => 200,
        'message' => $results->isEmpty() ? 'No properties found matching your criteria' : 'Property retrieved successfully',
        'homesuggestion' => $homesuccession,
        'commercialsuggestion' => $Commercialsuccession,
        'pgsuggestion' => $PGsuccession,
        'data' => $properties,
    ], 200);
}

/**
 * Apply all search filters to the query
 */
protected function applySearchFilters($query, $filters)
{
    // Amenities filter
    if (!empty($filters['selectedAmenities'])) {
        $query->whereHas('amenities', function ($q) use ($filters) {
            $q->whereIn('amenity_id', $filters['selectedAmenities']);
        });
    }

if (!empty($filters['localities'])) {
    $localities = $filters['localities'];
    
    if (is_array($localities)) {
        // For array input (either ["area"] or ["area", "city"])
        $area = $localities[0];
        
        $query->whereHas('location', function($q) use ($area) {
            $q->where('area', $area);
        });
        
        // If no results found for area, fall back to city search
        if ($query->count() === 0) {
            $query->orWhereHas('location', function($q) use ($area) {
                $q->where('city', $area);
            });
        }
    } 
    else {
        // For string input ("city") - search by city directly
        $query->whereHas('location', function($q) use ($localities) {
            $q->where('city', $localities);
        });
    }
}
    

    // Property type filter
    if (!empty($filters['propertyType'])) {
        $query->where('property_type', $filters['propertyType']);
    }

    // Property name filter
    if (!empty($filters['propertyName'])) {
        $query->where('property_name', 'like', '%' . $filters['propertyName'] . '%');
    }

   // Size filters
    if ($filters['minSizeData'] !== null) {
        $query->where(function($q) use ($filters) {
            $q->where(function($innerQ) use ($filters) {
                $innerQ->whereRaw("REGEXP_REPLACE(SUBSTRING_INDEX(size, ' ', -2), '[^a-z]', '') = ?", 
                    [str_replace(['.', ' '], '', $filters['requestedUnit'])])
                    ->whereRaw("CONVERT(REGEXP_REPLACE(SUBSTRING_INDEX(size, ' ', 1), '[^0-9]', ''), UNSIGNED) >= ?", 
                    [$filters['minSizeData']]);
            });
        });
    }

    if ($filters['maxSizeData'] !== null) {
        $query->where(function($q) use ($filters) {
            $q->where(function($innerQ) use ($filters) {
                $innerQ->whereRaw("REGEXP_REPLACE(SUBSTRING_INDEX(size, ' ', -2), '[^a-z]', '') = ?", 
                    [str_replace(['.', ' '], '', $filters['requestedUnit'])])
                    ->whereRaw("CONVERT(REGEXP_REPLACE(SUBSTRING_INDEX(size, ' ', 1), '[^0-9]', ''), UNSIGNED) <= ?", 
                    [$filters['maxSizeData']]);
            });
        });
    }

    // Other simple filters
    if (!empty($filters['Facing'])) {
        $query->where('facing', $filters['Facing']);
    }

    if (!empty($filters['propertyage'])) {
        $query->where('age', $filters['propertyage']);
    }

    if (!empty($filters['community'])) {
        $query->where('community', $filters['community']);
    }

    if (!empty($filters['bedrooms'])) {
        $query->where('bedrooms', $filters['bedrooms']);
    }

if (!empty($filters['tenantsType'])) {
    $searchValue = $filters['tenantsType'];

    if ($searchValue === "4") {
        // When searching for "4", match 1, 2, 3, or NULL (original behavior)
        $query->where(function ($q) {
            $q->whereIn('tenants_type', [1, 2, 3])
              ->orWhereNull('tenants_type');
        });
    } elseif (in_array($searchValue, ["1", "2", "3"])) {
        // When searching for 1, 2, or 3, ALSO include 4 (new requirement)
        $query->where(function ($q) use ($searchValue) {
            $q->where('tenants_type', $searchValue)
              ->orWhere('tenants_type', 4);
        });
    } else {
        // Exact match for other values (if any)
        $query->where('tenants_type', $searchValue);
    }
}

    // Rent range filter
    // PG rent range filter - updated to match web version
    if (!empty($filters['minpgRent']) || !empty($filters['maxpgRent'])) {
        $query->where(function($q) use ($filters) {
            $q->where('category', 'PG');
            
            if (!empty($filters['minpgRent'])) {
                $pricePgs = PgRent::where('pg_rent', '>=', (int)$filters['minpgRent'])
                                 ->groupBy('property_id')
                                 ->pluck('property_id');
                $q->whereIn('id', $pricePgs);
            }
            
            if (!empty($filters['maxpgRent'])) {
                $pricePgs = PgRent::where('pg_rent', '<=', (int)$filters['maxpgRent'])
                                 ->groupBy('property_id')
                                 ->pluck('property_id');
                $q->whereIn('id', $pricePgs);
            }
        });
    }

    // Availability filter
    if (!empty($filters['availability'])) {
        $query->whereHas('availabilities', function ($q) use ($filters) {
            $q->where('id', $filters['availability']);
        });
    }

    // Furnishing filter
    if (!empty($filters['furnishing'])) {
        $query->whereHas('furnish', function ($q) use ($filters) {
            $q->where('id', $filters['furnishing']);
        });
    }

    // Category filter
 if (!empty($filters['categories'])) {
    $query->whereIn('category', (array)$filters['categories']);
} else {
    $query->whereIn('category', ['Home', 'Commercial', 'PG']);
}

    // Disabled person filter
    if (!empty($filters['disabledperson'])) {
        $query->where('disabled_person', $filters['disabledperson']);
    }

// Rating filter
if (!empty($filters['rating'])) {
    $query->whereHas('ratings', function ($q) use ($filters) {
        $q->where('role', 1) // Match the role filter used in processProperties
          ->select('property_id')
          ->groupBy('property_id')
          ->havingRaw('ROUND(AVG(rating), 1) >= ?', [(float)$filters['rating']])
          ->havingRaw('ROUND(AVG(rating), 1) < ?', [(float)$filters['rating'] + 1]);
    });
}

    // PG specific filters
    if (!empty($filters['roomcategory'])) {
        $query->where(function ($q) use ($filters) {
            foreach ((array)$filters['roomcategory'] as $category) {
                $q->orWhere('room_category', 'LIKE', '%' . $category . '%');
            }
        });
    }

    if (!empty($filters['preferredgender'])) {
        $query->where('preferred_gender', $filters['preferredgender']);
    }

    if ($filters['foodprovided'] === "Yes") {
        $query->whereNotNull('food_provided');
    }

if (!empty($filters['foodcategory'])) {
    $query->where(function($q) use ($filters) {
        if ($filters['foodcategory'] === 'Veg') {
            $q->where('food_category', 'Veg'); // Only Veg
        } 
        elseif ($filters['foodcategory'] === 'Non-Veg') {
            $q->where('food_category', ['Non-Veg']) // Non-Veg + Both
              ->orWhere('food_category', 'Both');
        }
        // "Both" means no filter (return all)
        elseif ($filters['foodcategory'] === 'Both') {
            $q->whereIn('food_category', ['Both']);
            // $q->whereIn('food_category', ['Veg', 'Non-Veg', 'Both']);
            // OR simply skip filtering for "Both":
            // $q->whereNotNull('food_category'); // (if empty/null is possible)
        }
    });
}

// Rent range filter for non-PG properties (Home and Commercial only)
if (!empty($filters['minRent']) || !empty($filters['maxRent'])) {
    $query->where(function($q) use ($filters) {
        // Apply rent filter only to Home and Commercial properties
        $q->whereIn('category', ['Home', 'Commercial'])
          ->where(function($q2) use ($filters) {
              if (!empty($filters['minRent'])) {
                  $q2->whereRaw('CAST(expected_rent AS DECIMAL(10, 2)) >= ?', [$filters['minRent']]);
              }
              if (!empty($filters['maxRent'])) {
                  $q2->whereRaw('CAST(expected_rent AS DECIMAL(10, 2)) <= ?', [$filters['maxRent']]);
              }
          });
        
        // Don't apply rent filter to PG properties
        $q->orWhere('category', 'PG');
    });
}

}
protected function processProperties($properties, $authUserId)
{
    return $properties->map(function ($property) use ($authUserId) {
        // Calculate ratings

        $ratings = Rating::where('property_id', $property->id)->where('role', 1)->get();
        $totalRatings = $ratings->count();
        $uniqueUserCount = $ratings->pluck('tenant_id')->unique()->count();
        $sumRatings = $ratings->sum('rating');
        $overallRating = $totalRatings > 0 ? round($sumRatings / $totalRatings, 1) : null;

        $property->overall_rating = (string) $overallRating;
        $property->share_link = env('SHARE_URL') . $property->id;
        $property->user_count = $uniqueUserCount;
        unset($property->ratings);

        // Process array fields
        $property->room_category = !empty($property->room_category) ? explode(',', $property->room_category) : [];
        $property->pg_rent = !empty($property->pg_rent) ? array_map(function ($rent) {
            $parts = explode('-', $rent);
            return trim(str_replace('₹', '', $parts[0]));
        }, explode(',', $property->pg_rent)) : [];
        $property->food_provided = !empty($property->food_provided) ? explode(',', $property->food_provided) : [];
        $property->pg_deposit = !empty($property->pg_deposit) ? explode(',', $property->pg_deposit) : [];

        // Process gender and food preferences
        $property->preferred_gender = $property->preferred_gender === "Both" ? 'Male,Female' : $property->preferred_gender;
        if ($property->food_category === "Both") {
            $property->food_category = 'Veg,Non-Veg';
        } elseif (empty($property->food_category)) {
            $property->food_category = ''; // Set empty string instead of null
        }
        // Check favorite status
        $property->is_favorite = $authUserId ? DB::table('favourites')
            ->where('property_id', $property->id)
            ->where('user_id', $authUserId)
            ->exists() ? 1 : 0 : 0;

        return $property;
    });
}



    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }



public function store(Request $request)
{
    try {
        $isPG = $request->category === "PG";

        $rules = $isPG ? [
            'user_id' => 'nullable|string|exists:whowe_users,id',
            'subscription_plan_id' => 'nullable|exists:whowe_subscription_plans,id',
            'category' => 'nullable|string',
            'description' => 'nullable|string',
            'property_name' => 'nullable|string',
            'short_name' => 'nullable|string',
            'age' => 'nullable|integer|min:1',
            'preferred_gender' => 'nullable|string',
            'community' => 'nullable|string',
            'id_proof' => 'nullable|mimes:jpeg,png,jpg,gif,svg,pdf|min:3|max:20480',
        ] : [
            'property_type' => 'nullable|exists:whowe_property_types,id',
            'user_id' => 'nullable|string|exists:whowe_users,id',
            'subscription_plan_id' => 'nullable|exists:whowe_subscription_plans,id',
            'category' => 'nullable|string',
            'property_name' => 'nullable|string',
            'short_name' => 'nullable|string',
            'description' => 'nullable|string',
            'bedrooms' => 'nullable|integer|min:1',
            'size' => 'nullable|string',
            'facing' => 'nullable|string|in:north,south,east,west,northeast,northwest,southeast,southwest,other',
            'age' => 'nullable|integer|min:1',
            'furnishing' => 'nullable|integer|min:1',
            'tenants_type' => 'nullable|integer|min:1',
            'id_proof' => 'nullable|mimes:jpeg,png,jpg,gif,svg,pdf|min:3|max:20480',
            'other_property_commercial' => 'nullable'
        ];

        $validatedData = $request->validate($rules);
    } catch (ValidationException $e) {
        throw new HttpResponseException(response()->json([
            'status' => 'error',
            'statuscode' => 400,
            'message' => $e->validator->errors()->all()
        ], 400));
    }

    // Handle file upload
    $file_path = null;
    if ($request->hasFile('id_proof')) {
        $image = $request->file('id_proof');
        $filename = time() . '.' . $image->getClientOriginalExtension();
        $destinationPath = public_path('Addproperty-Idproof/' . date("Y") . '/' . date("m"));
        if (!file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }
        $image->move($destinationPath, $filename);
        $file_path = env('MAIN_URL') . 'Addproperty-Idproof/' . date("Y") . '/' . date("m") . '/' . $filename;
    }

    $property = null;

    if ($request->property_id) {
        // UPDATE EXISTING PROPERTY
        $property = WhoweProperty::findOrFail($request->property_id);

        if ($property->user_id !== auth()->id()) {
            return response()->json(['status' => 'error', 'statuscode' => 403, 'message' => 'Unauthorized'], 403);
        }

        if ($isPG) {
            $prefferedgender = DB::table('preffered_gender')->where('id', $request->preferred_gender)->first();
            $updateData = [
                'user_id' => $request->user_id,
                'subscription_plan_id' => $request->subscription_plan_id,
                'category' => $request->category,
                'description' => $request->description,
                'property_name' => $request->property_name,
                'short_name' => $request->short_name,
                'age' => $request->age,
                'preferred_gender' => $prefferedgender?->name,
                'community' => $request->community,
                'id_proof' => $file_path ?? $property->id_proof,
            ];
            $property->update($updateData);
        } else {
            $updateData = $validatedData;
            $updateData['id_proof'] = $file_path ?? $property->id_proof;
            $property->update($updateData);
        }
    } else {
        // CREATE NEW PROPERTY
        if ($isPG) {
            $prefferedgender = DB::table('preffered_gender')->where('id', $request->preferred_gender)->first();
            $property = WhoweProperty::create([
                'property_type' => 29,
                'user_id' => $request->user_id,
                'subscription_plan_id' => $request->subscription_plan_id,
                'category' => $request->category,
                'description' => $request->description,
                'property_name' => $request->property_name,
                'short_name' => $request->short_name,
                'age' => $request->age,
                'preferred_gender' => $prefferedgender?->name,
                'community' => $request->community,
                'id_proof' => $file_path,
                'status' => 3,
                'is_active' => 2,
            ]);
        } else {
            $createData = $validatedData;
            $createData['id_proof'] = $file_path;
            $createData['status'] = 3;
            $createData['is_active'] = 2;
            $property = WhoweProperty::create($createData);
        }

        // Generate short_code only on create
        $shortCode = Str::random(6);
        while (WhoweProperty::where('short_code', $shortCode)->exists()) {
            $shortCode = Str::random(6);
        }
        $property->short_code = $shortCode;
    }

    // Update draftstep & common fields
    $property->draftstep = $request->resubmit === "resubmitted" ? 5 : 1;
    $property->status = 3;
    $property->is_active = 2;
    $property->id_proof = $file_path ?? $property->id_proof;
    $property->save();

    return response()->json([
        'status' => 'success',
        'statuscode' => 200,
        'message' => 'Property ' . ($request->property_id ? 'updated' : 'added') . ' successfully',
        'data' => ['property_id' => $property->id]
    ], 200);
}

public function addPropertyLocation(Request $request)
{
    try {
        $request->validate([
            'property_id' => 'required|exists:whowe_properties,id',
            'buildingname' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'street' => 'nullable|string|max:255',
            'area' => 'nullable|string|max:255',
            'pincode' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'landmark' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $property = WhoweProperty::findOrFail($request->property_id);
        if ($property->user_id !== auth()->id()) {
            return response()->json(['status' => 'error', 'statuscode' => 403, 'message' => 'Unauthorized'], 403);
        }

        $location = WhowePropertyLocation::updateOrCreate(
            ['property_id' => $request->property_id],
            $request->only([
                'buildingname', 'address', 'street', 'area', 'pincode',
                'city', 'state', 'country', 'landmark', 'latitude', 'longitude'
            ])
        );

        $property->draftstep = $request->resubmit === "resubmitted" ? 5 : 2;
        $property->save();

        return response()->json([
            'status' => 'success',
            'statuscode' => 200,
            'message' => $location->wasRecentlyCreated ? 'Location added' : 'Location updated',
            'data' => ['property_id' => $location->property_id]
        ], 200);
    } catch (\Exception $e) {
        return response()->json(['status' => 'error', 'statuscode' => 400, 'message' => $e->getMessage()], 400);
    }
}

public function addPropertyRent(Request $request)
{
    try {
        if (!$request->user()) throw new \Exception('Unauthenticated');

        $validator = Validator::make($request->all(), [
            'property_id' => 'required|exists:whowe_properties,id',
            'expected_rent' => 'nullable|numeric|min:0',
            'expected_deposit' => 'nullable|numeric|min:0',
            'maintenance' => 'nullable|numeric|min:0',
            'community' => 'nullable|string|max:255',
            'availability' => 'nullable|numeric',
            'amenities' => 'nullable|array',
            'amenities.*' => 'nullable|boolean',
            'pg_beds' => 'nullable|array',
            'pg_beds.*' => 'nullable|numeric',
            'pg_rent' => 'nullable|array',
            'pg_rent.*' => 'nullable|string',
            'room_category' => 'nullable|array',
            'room_category.*' => 'nullable|string',
            'food_provided' => 'nullable|array',
            'food_provided.*' => 'nullable|string',
            'pg_expected_deposit' => 'nullable|array',
            'pg_expected_deposit.*' => 'nullable|string',
            'food_category' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $property = WhoweProperty::findOrFail($request->property_id);
        if ($property->user_id !== auth()->id()) {
            return response()->json(['status' => 'error', 'statuscode' => 403, 'message' => 'Unauthorized'], 403);
        }

        $isPG = $property->category === 'PG';

        if ($isPG && $request->filled('pg_rent')) {
            $filteredAmenities = array_keys(array_filter($request->amenities ?? [], fn($v) => $v === true));
            $amenityNames = WhoweAmenity::whereIn('id', $filteredAmenities)->pluck('name')->implode(',');

            foreach ($request->pg_rent as $key => $rentStr) {
                [$rentAmount, $roomType] = explode('-', $rentStr, 2);
                $pgBeds = $request->pg_beds[$key] ?? null;
                $roomId = null;

                if($roomType == "Single") {
                    $roomId = 1;
                } elseif($roomType == "Double Sharing") {
                    $roomId = 2;
                } elseif($roomType == "Triple Sharing") {
                    $roomId = 3;
                } else {
                    $roomId = null;
                }

                PgRent::updateOrCreate(
                    ['property_id' => $property->id, 'room_type' => $roomType],
                    [
                        'pg_rent' => (int)$rentAmount,
                        'pg_deposit' => $request->pg_expected_deposit[$key] ?? null,
                        'food_provided' => implode(',', $request->food_provided ?? []),
                        'amenity_id' => implode(',', $filteredAmenities),
                        'amenity_name' => $amenityNames,
                        'pg_bedrooms' => $pgBeds,
                        'food_category' => $request->food_category,
                        'preferred_gender' => $property->preferred_gender,
                        'availability_status' => 0,
                        'room_id' => $roomId,
                    ]
                );
            }

            $property->update([
                'pg_rent' => implode(',', $request->pg_rent),
                'room_category' => implode(',', $request->room_category ?? []),
                'food_provided' => implode(',', $request->food_provided ?? []),
                'pg_deposit' => implode(',', $request->pg_expected_deposit ?? []),
                'pg_bedrooms' => implode(',', $request->pg_beds ?? []),
                'food_category' => $request->food_category,
            ]);
        } 
        else {
            $property->update($validator->validated());
        }

        // Handle amenities
        if ($request->has('amenities')) {
            foreach ($request->amenities as $amenityId => $isSelected) {
                WhowePropertyAmenity::updateOrCreate(
                    ['property_id' => $property->id, 'amenity_id' => $amenityId],
                    ['is_selected' => $isSelected]
                );
            }
        }

        $property->draftstep = $request->resubmit === "resubmitted" ? 5 : 3;
        $property->save();

        return response()->json([
            'status' => 'success',
            'statuscode' => 200,
            'message' => 'Rent & amenities saved',
            'data' => ['property_id' => $property->id]
        ], 200);
    } catch (ValidationException $e) {
        return response()->json(['status' => 'error', 'statuscode' => 400, 'message' => $e->validator->errors()->all()], 400);
    } catch (\Exception $e) {
        return response()->json(['status' => 'error', 'statuscode' => 400, 'message' => $e->getMessage()], 400);
    }
}

public function addPropertyMedia(Request $request)
{
    try {
        if (!$request->user()) {
            throw new \Exception('Unauthenticated');
        }

        $request->validate([
            'property_id'    => 'required|exists:whowe_properties,id',
            'file_path.*'    => 'nullable|file|mimes:jpeg,png,jpg,gif,mp4|max:20480',
            '360_filepath.*' => 'nullable|file|mimes:jpeg,png,jpg,gif,mp4|max:40480',
        ]);

        $property = WhoweProperty::findOrFail($request->property_id);

        // ---- Ownership check -------------------------------------------------
        if ($property->user_id !== auth()->id()) {
            return response()->json([
                'status'     => 'error',
                'statuscode' => 403,
                'message'    => 'Unauthorized',
            ], 403);
        }

        // ---- 1. Delete old media (always, unless NO files are sent) ----------
        $hasNewFiles = $request->hasFile('file_path') || $request->hasFile('file_path_360');

        if ($hasNewFiles) {
            WhowePropertyMedia::where('property_id', $property->id)->delete(); //media
        }

        // ---- 2. Prepare new entries -----------------------------------------
        $mediaEntries = [];

        // Normal images
        if ($request->hasFile('file_path')) {
            foreach ($request->file('file_path') as $idx => $file) {
                $name = time() . "_img_{$idx}." . $file->getClientOriginalExtension();
                $file->move(public_path('property_media'), $name);

                $mediaEntries[] = [
                    'property_id'  => $property->id,
                    'file_path'    => env('MAIN_URL') . 'property_media/' . $name,
                    'file_path_360' => null,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ];
            }
        }

        // 360 images / videos
        if ($request->hasFile('360_filepath')) {
            foreach ($request->file('360_filepath') as $idx => $file) {
                $name = time() . "_360_{$idx}." . $file->getClientOriginalExtension();
                $file->move(public_path('property_media'), $name);

                $mediaEntries[] = [
                    'property_id'  => $property->id,
                    'file_path'    => null,
                    'file_path_360' => env('MAIN_URL') . 'property_media/' . $name,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ];
            }
        }

        // ---- 3. Insert new entries (only if we have something) -------------
        if (!empty($mediaEntries)) {
            WhowePropertyMedia::insert($mediaEntries);
        }

        

        // // ---- 4. Update property flags ----------------------------------------
        // $remember = $request->boolean('remember_property') ? 'archive' : 'Notarchive';

        // $property->update([
        //     'draftstep'        => 5,
        //     'status'           => 3,
        //     'remember_property'=> $remember,
        // ]);

        if ($request->input('remember_property') === true || $request->input('remember_property') === 'true') {
            $RememberProperty = 'archive';
        } else {
            $RememberProperty = 'Notarchive';
        }
        // Update the draft step in the property table
        // $currentDraftStep = $property->draftstep;
        // $newDraftStep = $currentDraftStep + 1;
        WhoweProperty::where('id', $property->id)->update([
            'draftstep' => 5,
            // 'status' => 2, ///Old 
            'status' => 3,
            'remember_property' => $RememberProperty,
        ]);

        // ---- 5. Log answer (if any) -----------------------------------------
        if ($request->filled('commands')) {
            whoweLog::whereIn('title', ['Property Rejected', 'Property Query'])
                    ->where('property_id', $property->id)
                    ->latest()
                    ->first()
                    ?->update(['answer' => $request->commands]);
        }

        // ---- 6. Return **fresh** full data ----------------------------------
        $location  = WhowePropertyLocation::where('property_id', $property->id)->first();
        $amenities = WhowePropertyAmenity::where('property_id', $property->id)->get();
        $media     = WhowePropertyMedia::where('property_id', $property->id)->get();
        $pgRents   = $property->category === 'PG'
                        ? PgRent::where('property_id', $property->id)->get()
                        : collect();

        return response()->json([
            'status'     => 'success',
            'statuscode' => 200,
            'message'    => $hasNewFiles
                ? 'Media replaced successfully'
                : 'No new media – existing kept',
            'data' => [
                'propertydetails' => [
                    'property'        => $property->makeHidden(['short_code']),
                    'locationdetails' => $location,
                    'amenitydetails'  => $amenities,
                    'mediadetails'    => $media,
                    'pg_rent_details' => $pgRents,
                ],
            ],
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'status'     => 'error',
            'statuscode' => 500,
            'message'    => $e->getMessage(),
        ], 500);
    }
}

public function AddPropertiesImage(Request $request)
{
    try {
        // -------------------------------------------------
        // 1. VALIDATION
        // -------------------------------------------------
        $request->validate([
            'property_id'       => 'required|exists:whowe_properties,id',
            'property_images.*' => 'nullable|file|mimes:jpeg,png,jpg,gif,mp4|max:20480',
            'resubmit'          => 'nullable|in:resubmitted',
            'is_remove'         => 'nullable|string|in:true,false', // Only "true" or "false"
        ]);

        $property = WhoweProperty::findOrFail($request->property_id);

        // -------------------------------------------------
        // 2. OWNERSHIP CHECK
        // -------------------------------------------------
        if ($property->user_id !== auth()->id()) {
            return response()->json([
                'status'     => 'error',
                'statuscode' => 403,
                'message'    => 'Unauthorized access to property',
            ], 403);
        }

        // -------------------------------------------------
        // 3. PREPARE DESTINATION FOLDER
        // -------------------------------------------------
        $yearMonth       = date('Y') . '/' . date('m');
        $destinationPath = public_path('property_media/' . $yearMonth);

        if (!file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }

        // -------------------------------------------------
        // 4. DETERMINE IF WE HAVE NEW FILES
        // -------------------------------------------------
        $hasNewFiles = $request->hasFile('property_images');
        $filePaths   = [];

        // -------------------------------------------------
        // 5. UPLOAD NEW FILES (if any)
        // -------------------------------------------------
        if ($hasNewFiles) {
            foreach ($request->file('property_images') as $index => $file) {
                $extension = $file->getClientOriginalExtension();
                $filename  = time() . "_{$index}_" . uniqid() . ".{$extension}";
                $file->move($destinationPath, $filename);

                $filePaths[] = env('MAIN_URL') . 'property_media/' . $yearMonth . '/' . $filename;
            }
        }

        // -------------------------------------------------
        // 6. DELETE ALL IMAGES IF: 
        //    • is_remove="true" OR
        //    • resubmit=resubmitted OR
        //    • new files uploaded (replace mode)
        // -------------------------------------------------
        $shouldDeleteAll = $request->input('is_remove') === 'true' 
                         || $request->resubmit === 'resubmitted' 
                         || $hasNewFiles;

        if ($shouldDeleteAll) {
            $oldImages = WhowePropertyImage::where('property_id', $property->id)->get();
            foreach ($oldImages as $img) {
                $diskPath = public_path(parse_url($img->image, PHP_URL_PATH));
                if (file_exists($diskPath)) {
                    unlink($diskPath);
                }
            }
            WhowePropertyImage::where('property_id', $property->id)->delete();
        }

        // -------------------------------------------------
        // 7. INSERT NEW IMAGES
        // -------------------------------------------------
        if ($hasNewFiles && $request->input('is_remove') !== 'true') {
            $imageRecords = array_map(fn($path) => [
                'property_id' => $property->id,
                'image'       => $path,
                'created_at'  => now(),
                'updated_at'  => now(),
            ], $filePaths);

            WhowePropertyImage::insert($imageRecords);
        }

        // -------------------------------------------------
        // 8. UPDATE DRAFTSTEP & disabled_person (as TEXT: "true" or "false")
        // -------------------------------------------------
        $draftstep = $request->resubmit === 'resubmitted' ? 5 : 4;

        // Save as text: "true" or "false"
        $disabledPersonText = $hasNewFiles ? 'true' : 'false';

        $property->update([
            'draftstep'       => $draftstep,
            'disabled_person' => $disabledPersonText,
        ]);

        // -------------------------------------------------
        // 9. FETCH CURRENT IMAGES & CLEANUP
        // -------------------------------------------------
        $uploadedImages = WhowePropertyImage::where('property_id', $property->id)
            ->orderByDesc('id')
            ->get();

        $uploadedImages = $uploadedImages->filter(function ($img) {
            if (empty($img->image)) {
                $img->delete();
                return false;
            }
            return true;
        });

        $imageUrls = $uploadedImages->pluck('image')->all();

        // -------------------------------------------------
        // 10. RESPONSE
        // -------------------------------------------------
        $message = $request->input('is_remove') === 'true'
            ? 'All property images removed successfully'
            : ($hasNewFiles ? 'Property images uploaded successfully' : 'No changes made');

        return response()->json([
            'status'      => 'success',
            'statuscode'  => 200,
            'message'     => $message,
            'data'        => [
                'property_id'     => $property->id,
                'draftstep'       => $property->draftstep,
                'disabled_person' => $property->disabled_person, // "true" or "false" as string
                'uploaded_images' => $uploadedImages->values(),
                'image_urls'      => $imageUrls,
            ],
        ], 200);

    } catch (ValidationException $e) {
        throw new HttpResponseException(response()->json([
            'status'     => 'error',
            'statuscode' => 400,
            'message'    => $e->validator->errors()->all(),
        ], 400));
    } catch (\Exception $e) {
        return response()->json([
            'status'     => 'error',
            'statuscode' => 500,
            'message'    => $e->getMessage(),
        ], 500);
    }
}

    /**
     * Display the specified resource.
     */


    // public function show($id)
    // {
    //     // Retrieve the property by ID
    //     $user = Auth::user();

    //     $property = WhoweProperty::with([
    //         'user' => function ($query) {
    //             $query->select('id', 'mobile_no', 'email', 'first_name', 'last_name');
    //         },
    //         'propertyType',
    //         'bedroom',
    //         'propertyAge',
    //         'furnish',
    //         'tenantType',
    //         'availabilities',
    //         'location',
    //         'amenities' => function ($query) {
    //             $query->where('is_selected', 1)->with('amenity');
    //         },
    //         'media' => function ($query) {
    //             $query->whereNotNull('file_path')->orWhereNotNull('360_filepath');
    //         },

    //         'ratings' => function ($query) {
    //             $query->where('role',1)->with('tenant'); // Assuming 'tenant' relationship exists on Rating
    //         },
    //         'propertyVerifications' => function ($query) use ($user) {
    //             $query->where('user_id', $user->id)->select('status', 'property_id', 'user_id', 'id');
    //         },
    //         'addpropertyimage',
    //         'Image360' => function ($query) {
    //             $query->whereNotNull('360_filepath');
    //         },
    //         'qrimage',
    //         'enrollment',
    //     ])->find($id);


    //     // Check if the property exists
    //     if (!$property) {
    //         // If the property is not found, return a 404 response
    //         return response()->json(['error' => 'Property not found.'], 404);
    //     }
    //     $ratings = $property->ratings;
    //     $totalRatings = $ratings->count();
    //     $sumRatings = $ratings->sum('rating');
    //     $overallRating = $totalRatings > 0 ? round($sumRatings / $totalRatings, 1) : 0;
    //     $uniqueTenantIds = $ratings->pluck('tenant_id')->unique();
    //     $userCount = $uniqueTenantIds->count();

    //     // Prepare review details
    //     $reviews = $ratings->map(function ($rating) {
    //         return [
    //             'review' => $rating->review,
    //             'rating' => $rating->rating,
    //             'tenant' => [
    //                 'id' => $rating->tenant->id,
    //                 'first_name' => $rating->tenant->first_name,
    //                 'last_name' => $rating->tenant->last_name,
    //                 // Add other tenant details as needed
    //             ],
    //             'created_at' => $rating->created_at->toDateTimeString(),
    //         ];
    //     });
    //     $property->overall_rating = (string)$overallRating;
    //     $property->user_count = $userCount;
    //     $property->reviews = $reviews;
    //     $overview = [

    //         $property->availabilities,
    //         $property->amenities->pluck('amenity'),
    //         $property->furnish,
    //         $property->propertyAge

    //     ];
    //     // Add the overview array to the property object
    //     $property->overview = $overview;

    //     $favorite = DB::table('favourites')
    //     ->where('property_id', $property->id)
    //     ->where('user_id', $user->id)
    //     ->exists();
    //     if(!$favorite){
    //         $property->is_favorite = 0 ;
    //     }
    //     return response()->json([
    //         'status' => 'success',
    //         'statuscode' => 200,
    //         'message' => 'Property retrieved successfully',
    //         'data' =>  $property,
    //     ], 200);
    // }
    
public function getEnrollmentRestrictions(Request $request)
{
    $user = Auth::user();
    $requestedCategory = $request->category; // Get the category being requested
    
    $enrolledProperties = DB::table('whowe_enrollment as we')
        ->join('whowe_properties as wp', 'we.property_id', '=', 'wp.id')
        ->where('we.tenant_id', $user->id)
        ->where('we.status', 2)
        ->where('wp.is_active', 1)
        ->where('wp.status', 6)
        ->select('we.type as category')
        ->get();
    
    $response = [
        'current_enrollments' => [],
        'allowed_categories' => ['Home', 'Commercial', 'PG'],
        'restricted_categories' => [],
        'message' => 'You can enroll in any property type',
        'specific_message' => ''
    ];

    if ($enrolledProperties->isEmpty()) {
        return $response;
    }
    
    $enrolledCategories = $enrolledProperties->pluck('category')->toArray();
    $response['current_enrollments'] = $enrolledCategories;
    
    // Check for Home enrollment
    $hasHome = in_array('Home', $enrolledCategories);
    // Check for PG enrollment
    $hasPG = in_array('PG', $enrolledCategories);
    // Check for Commercial enrollment
    $hasCommercial = in_array('Commercial', $enrolledCategories);

    if ($hasHome) {
        $response['allowed_categories'] = ['Commercial'];
        $response['restricted_categories'] = ['Home', 'PG'];
        $response['message'] = "You're already enrolled with Home. You can only enroll in Commercial properties now.";
        
        if ($requestedCategory === 'PG') {
            $response['specific_message'] = "You're enrolled with Home. You can't enroll in PG properties now.";
        }
    } elseif ($hasPG) {
        $response['allowed_categories'] = ['Commercial'];
        $response['restricted_categories'] = ['Home', 'PG'];
        $response['message'] = "You're already enrolled with PG. You can only enroll in Commercial properties now.";
        
        if ($requestedCategory === 'Home') {
            $response['specific_message'] = "You're enrolled with PG. You can't enroll in Home properties now.";
        }
    } elseif ($hasCommercial) {
        // With Commercial, can enroll in either PG or Home (but not both)
        if ($hasPG || $hasHome) {
            // If already has either PG or Home with Commercial, can only add more Commercial
            $response['allowed_categories'] = ['Commercial'];
            $response['restricted_categories'] = ['Home', 'PG'];
            $response['message'] = 'Only additional Commercial properties allowed with your current enrollment combination';
        } else {
            // If only Commercial, can add either PG or Home (but not both)
            $response['allowed_categories'] = ['Commercial', 'Home', 'PG'];
            $response['restricted_categories'] = [];
            $response['message'] = 'You can add Commercial, Home, or PG property with your current Commercial enrollment';
            
            // Add specific guidance about choosing only one
            if ($requestedCategory === 'Home') {
                $response['specific_message'] = 'You can enroll in Home, but this will prevent future PG enrollments';
            } elseif ($requestedCategory === 'PG') {
                $response['specific_message'] = 'You can enroll in PG, but this will prevent future Home enrollments';
            }
        }
    }
    
    return $response;
}

    public function show($id)
    {
        // Retrieve the authenticated user
        $user = Auth::user();
        $category = WhoweProperty::where('id', $id)->first();
        if ($category->category === "PG") {
            $with = [
                'user' => function ($query) {
                    $query->select('id', 'mobile_no', 'email', 'first_name', 'last_name', 'profile_images');
                },
                'propertyAge',
                'availabilities',
                'location',
                'selectedamenities',
                'media',
                'ratings' => function ($query) {
                    $query->where('role', 1)
                        ->orderByDesc('reviews')
                        ->with('tenant');
                },
                'addpropertyimage',
                'Image360' => function ($query) {
                    $query->whereNotNull('file_path_360');
                },
                'qrimage',
                'enrollment'
            ];
            
            // Add propertyVerifications conditionally
            $with['propertyVerifications'] = function ($query) use ($user) {
                if ($user->role == 1) {
                    $query->where('owner_id', $user->id);
                } else {
                    $query->where('user_id', $user->id);
                }
                $query->select('status', 'property_id', 'user_id', 'id');
            };
        
            $property = WhoweProperty::with($with)
                ->select('id', 'user_id', 'tenant_id', 'category', 'property_name', 'short_name', 'description', 'age', 'community', 'status', 'draftstep', 'id_proof', 'disabled_person', 'preferred_gender', 'room_category', 'pg_rent', 'food_provided', 'pg_deposit', 'food_category', 'pg_bedrooms')
                ->find($id);
        } else {
            $with = [
                'user' => function ($query) {
                    $query->select('id', 'mobile_no', 'email', 'first_name', 'last_name', 'profile_images');
                },
                'propertyType',
                'bedroom',
                'propertyAge',
                'furnish',
                'tenantType',
                'availabilities',
                'location',
                'selectedamenities',
                'amenities' => function ($query) {
                    $query->where('is_selected', 1)->with('amenity');
                },
                'media',
                'ratings' => function ($query) {
                    $query->where('role', 1)->orderByDesc('reviews')->with('tenant');
                },
                'addpropertyimage',
                'Image360' => function ($query): void {
                    $query->whereNotNull('file_path_360');
                },
                'qrimage',
                'enrollment'
            ];
            
            // Add propertyVerifications conditionally
            $with['propertyVerifications'] = function ($query) use ($user) {
                if ($user->role == 1) {
                    $query->where('owner_id', $user->id);
                } else {
                    $query->where('user_id', $user->id);
                }
                $query->select('status', 'property_id', 'user_id', 'id');
            };
        
            $property = WhoweProperty::with($with)->find($id);
        }

        // Check if the property exists
        if (!$property) {
            return response()->json(['error' => 'Property not found.'], 404);
        }
        if ($property->propertyType && $property->propertyType->type === 'Others' && $property->other_property_commercial) {
            $property->propertyType->type .= ' - ' . $property->other_property_commercial;
        }

        // Get all ratings related to the property
        $ratings = $property->ratings;

        // Group ratings by tenant_id to calculate unique entries
        $groupedRatings = $ratings->groupBy('tenant_id');

        // Calculate overall rating based on unique tenant ratings
        $reviews = $groupedRatings->map(function ($tenantRatings) {
            $firstRating = $tenantRatings->first(); // Get the first rating for the tenant
            $averageRating = round($tenantRatings->avg('rating'), 1); // Average rating for the tenant

            return [
                'review' => $firstRating->reviews, // Use review from the first rating
                'rating' => $averageRating,
                'tenant' => [
                    'id' => $firstRating->tenant->id,
                    'first_name' => $firstRating->tenant->first_name,
                    'last_name' => $firstRating->tenant->last_name,
                    'profile_images' => $firstRating->tenant->profile_images,
                ],
                'created_at' => $firstRating->created_at->toDateTimeString(),
            ];
        })->values(); // Reset collection keys to ensure proper JSON formatting

        // Calculate the overall rating
        $totalRatingsForOverall = $reviews->count();
        $sumRatingsForOverall = $reviews->sum('rating');
        $overallRating = $totalRatingsForOverall > 0 ? round($sumRatingsForOverall / $totalRatingsForOverall, 1) : 0;


        $overview = [];

        if ($property->category == 'PG') {
            $overview[] = $property->propertyAge;
            $overview[] = $property->amenities->pluck('amenity');
        } else {
            $overview[] = $property->propertyAge;
            $overview[] = $property->availabilities;
            $overview[] = $property->furnish;
            $overview[] = $property->amenities->pluck('amenity');
          
        }

        $propertyAge;
        if ($property->category == 'PG') {
            $propertyAge = $property->propertyAge;
        } else {
            $propertyAge = $property->propertyAge;
        }


        $availabilities;
        if ($property->category == 'PG') {
            $availabilities = $property->availabilities;
        } else {
            $availabilities = $property->availabilities;
        }

        $furnish;
        if ($property->category == 'PG') {
            $furnish = $property->furnish;
        } else {
            $furnish = $property->furnish;
        }
         


        $propertyamenity;
        if ($property->category == 'PG') {
            $propertyamenity = $property->amenities->pluck('amenity');
        } else {
            $propertyamenity = $property->amenities->pluck('amenity');
          
        }



        // Check if the property is a favorite for the user
        $favorite = DB::table('favourites')
            ->where('property_id', $property->id)
            ->where('user_id', $user->id)
            ->get();
        if ($favorite->count() > 0) {
            $property->is_favorite = 1;
        } else {
            $property->is_favorite = 0;
        }

        $property->overall_rating = (string)$overallRating;
        $property->user_count = $totalRatingsForOverall; // Count of unique tenants
        $property->reviews = $reviews;
        $property->overview = $overview;
        $property->propertyAge = $propertyAge;
        $property->availabilities = $availabilities;
        $property->furnish = $furnish;
        $property->propertyAmenity = $propertyamenity;

        $property->room_category = !empty($property->room_category) ? explode(',', $property->room_category) : [];
        $property->pg_rent = !empty($property->pg_rent) ? explode(',', $property->pg_rent) : [];
        $property->food_provided = !empty($property->food_provided) ? explode(',', $property->food_provided) : [];
        $property->pg_deposit = !empty($property->pg_deposit) ? explode(',', $property->pg_deposit) : [];

        $property->preferred_gender = $property->preferred_gender === "Both" ? 'Male,Female' : $property->preferred_gender;
        $property->food_category = $property->food_category == "Both" ? 'Veg,Non-Veg' : $property->food_category;
        
        $user = Auth::user();
        $role = ($user->role == 1) ? 'owner' : 'tenant';
        
        // Get the free plan as base limit
        $freePlan = DB::table('whowe_subscription_plans')
            ->where('price', 0)
            ->where('is_active', 1)
            ->first();
        
        if (!$freePlan) {
            return response()->json([
                'status' => 'failure',
                'status_code' => 200,
                'message' => "Free plan not available",
            ], 200);
        }
        
        $baseLimit = $freePlan->property_verification_limit;
        $isFreePlan = true;
        $subscriptionLimit = 0;
        $addOnLimit = 0;
        
        // Check for active subscription
        $activeSubscription = DB::table('payment_method')
            ->where('user_id', $user->id)
            ->where('role', $role)
            ->where('active', 1)
            ->first();
        
        // Get inactive subscription (if any)
        $inactiveSubscription = DB::table('payment_method')
            ->where('user_id', $user->id)
            ->where('role', $role)
            ->where('active', 0)
            ->first();
        
        $inactivePlanLimit = 0;
        if ($inactiveSubscription) {
            $inactivePlan = DB::table('whowe_subscription_plans')
                ->where('id', $inactiveSubscription->plan_id)
                ->where('is_active', 1)
                ->first();
            
            if ($inactivePlan) {
                $inactivePlanLimit = $inactivePlan->property_verification_limit;
            }
        }
        
        if ($activeSubscription) {
            $subscription = DB::table('whowe_subscription_plans')
                ->where('id', $activeSubscription->plan_id)
                ->where('is_active', 1)
                ->first();
                
            if ($subscription) {
                $subscriptionLimit = $subscription->property_verification_limit;
                $isFreePlan = false;
            }
        }
        
        // Get add-ons for both free and paid plans
        $addOnLimit = DB::table('whowe_subscription_add_on')
            ->where('user_id', $user->id)
            ->where('role', $user->role)
            ->sum('property_verification_limit');
        
        // Count used verifications
        $usedVerifications = DB::table('whowe_verification_tenant_information')
            ->where('user_id', $user->id)
            ->count();
        
        // Calculate totals (now includes inactive plan limit)
        $totalAllowed = $baseLimit + $subscriptionLimit + $addOnLimit + $inactivePlanLimit;
        $remaining = max(0, $totalAllowed - $usedVerifications);
        $limitReached = $usedVerifications >= $totalAllowed;
        // Get enrollment restrictions for the current user and property category
        $restrictions = $this->getEnrollmentRestrictions(new Request(['category' => $property->category]));

        // Determine if enrollment is allowed
        $property->allow_enrollment = !in_array($property->category, $restrictions['restricted_categories']);

        // Set the appropriate message
        if (!empty($restrictions['specific_message'])) {
            $property->allow_enrollment_message = $restrictions['specific_message'];
        } else {
            $property->allow_enrollment_message = $restrictions['message'];
        }
         $property->share_link = env('SHARE_URL') . $id;
        // Attach limit info to property
        $property->verification_limit = [
            'limit_reached' => $limitReached,
            // 'restrictions' => $restrictions,
            'reason' => $limitReached 
                ? ($isFreePlan 
                    ? "Verification limit reached. Upgrade your plan."
                    : "Verification limit reached. Upgrade your plan.")
                : '',
            'used' => $usedVerifications,
            'remaining' => $remaining,
            'is_free_plan' => $isFreePlan,
            'base_limit' => $baseLimit,
            'subscription_limit' => $subscriptionLimit,
            'addon_limit' => $addOnLimit,
            'total_allowed' => $totalAllowed, // Now includes inactive plan limit
            'inactive_subscription' => [
                'plan_id' => $inactiveSubscription ? $inactiveSubscription->plan_id : null,
                'limit' => $inactivePlanLimit,
            ]
        ];
        
        return response()->json([
            'status' => 'success',
            'status_code' => 200,
            'message' => 'Property details with verification limits',
            'data' => $property
        ], 200);
    }


    public function guest($id)
{
    // Retrieve the property
    $category = WhoweProperty::where('id', $id)->first();
    
    if (!$category) {
        return response()->json(['error' => 'Property not found.'], 404);
    }

    // Common relationships for both PG and non-PG properties
    $commonRelations = [
        'user' => function ($query) {
            $query->select('id', 'mobile_no', 'email', 'first_name', 'last_name', 'profile_images');
        },
        'availabilities',
        'location',
        'media' => function ($query) {
            $query->whereNotNull('file_path')->orWhereNotNull('file_path_360');
        },
        'ratings' => function ($query) {
            $query->where('role', 1)
                ->orderByDesc('reviews')
                ->with('tenant');
        },
        'addpropertyimage',
        'Image360' => function ($query) {
            $query->whereNotNull('file_path_360');
        },
        'qrimage',
        'enrollment'
    ];

    if ($category->category === "PG") {
        $with = array_merge($commonRelations, [
            'propertyAge',
            'selectedamenities',
        ]);
        
        $property = WhoweProperty::with($with)
            ->select('id', 'user_id', 'tenant_id', 'category', 'property_name', 'short_name', 'description', 'age', 'community', 'status', 'draftstep', 'id_proof', 'disabled_person', 'preferred_gender', 'room_category', 'pg_rent', 'food_provided', 'pg_deposit', 'food_category', 'pg_bedrooms')
            ->find($id);
    } else {
        $with = array_merge($commonRelations, [
            'propertyType',
            'bedroom',
            'propertyAge',
            'furnish',
            'tenantType',
            'selectedamenities',
            'amenities' => function ($query) {
                $query->where('is_selected', 1)->with('amenity');
            },
        ]);
        
        $property = WhoweProperty::with($with)->find($id);
    }

    // Add propertyVerifications only for authenticated users
    if (Auth::check()) {
        $user = Auth::user();
        $with['propertyVerifications'] = function ($query) use ($user) {
            if ($user->role == 1) {
                $query->where('owner_id', $user->id);
            } else {
                $query->where('user_id', $user->id);
            }
            $query->select('status', 'property_id', 'user_id', 'id');
        };
        
        // Reload with verifications if authenticated
        $property = $property->load('propertyVerifications');
    }

    if ($property->propertyType && $property->propertyType->type === 'Others' && $property->other_property_commercial) {
        $property->propertyType->type .= ' - ' . $property->other_property_commercial;
    }

    // Get all ratings related to the property
    $ratings = $property->ratings;

    // Group ratings by tenant_id to calculate unique entries
    $groupedRatings = $ratings->groupBy('tenant_id');

    // Calculate overall rating based on unique tenant ratings
    $reviews = $groupedRatings->map(function ($tenantRatings) {
        $firstRating = $tenantRatings->first(); // Get the first rating for the tenant
        $averageRating = round($tenantRatings->avg('rating'), 1); // Average rating for the tenant

        return [
            'review' => $firstRating->reviews, // Use review from the first rating
            'rating' => $averageRating,
            'tenant' => [
                'id' => $firstRating->tenant->id,
                'first_name' => $firstRating->tenant->first_name,
                'last_name' => $firstRating->tenant->last_name,
                'profile_images' => $firstRating->tenant->profile_images,
            ],
            'created_at' => $firstRating->created_at->toDateTimeString(),
        ];
    })->values(); // Reset collection keys to ensure proper JSON formatting

    // Calculate the overall rating
    $totalRatingsForOverall = $reviews->count();
    $sumRatingsForOverall = $reviews->sum('rating');
    $overallRating = $totalRatingsForOverall > 0 ? round($sumRatingsForOverall / $totalRatingsForOverall, 1) : 0;

    $overview = [];

    if ($property->category == 'PG') {
        $overview[] = $property->propertyAge;
        $overview[] = $property->amenities->pluck('amenity');
    } else {
        $overview[] = $property->propertyAge;
        $overview[] = $property->availabilities;
        $overview[] = $property->furnish;
        $overview[] = $property->amenities->pluck('amenity');
    }

    $propertyAge = $property->propertyAge;
    $availabilities = $property->availabilities;
    $furnish = $property->furnish;
    $propertyamenity = $property->amenities->pluck('amenity');

    // Check if the property is a favorite for the user (only if authenticated)
    if (Auth::check()) {
        $favorite = DB::table('favourites')
            ->where('property_id', $property->id)
            ->where('user_id', Auth::id())
            ->get();
        $property->is_favorite = $favorite->count() > 0 ? 1 : 0;
    } else {
        $property->is_favorite = 0;
    }

    $property->overall_rating = (string)$overallRating;
    $property->user_count = $totalRatingsForOverall; // Count of unique tenants
    $property->reviews = $reviews;
    $property->overview = $overview;
    $property->propertyAge = $propertyAge;
    $property->availabilities = $availabilities;
    $property->furnish = $furnish;
    $property->propertyAmenity = $propertyamenity;

    $property->room_category = !empty($property->room_category) ? explode(',', $property->room_category) : [];
    $property->pg_rent = !empty($property->pg_rent) ? explode(',', $property->pg_rent) : [];
    $property->food_provided = !empty($property->food_provided) ? explode(',', $property->food_provided) : [];
    $property->pg_deposit = !empty($property->pg_deposit) ? explode(',', $property->pg_deposit) : [];

    $property->preferred_gender = $property->preferred_gender === "Both" ? 'Male,Female' : $property->preferred_gender;
    $property->food_category = $property->food_category == "Both" ? 'Veg,Non-Veg' : $property->food_category;
    
  

    return response()->json([
        'status' => 'success',
        'status_code' => 200,
        'message' => 'Property details' . (Auth::check() ? ' with verification limits' : ''),
        'data' => $property
    ], 200);
}
    
    public function updateProperty(Request $request, $propertyId)
    {
        try {
            // Check if the user is authenticated
            if (!$request->user()) {
                // Return error response JSON
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized: You must be authenticated to perform this action.',
                ], 401); // Unauthorized status code
            }

            try {
                // Validate the incoming request data
                $validatedData = $request->validate([
                    'property_type' => 'nullable|integer',
                    'category' => 'nullable|string',
                    'property_name' => 'nullable|string',
                    'short_name' => 'nullable|string',
                    'description' => 'nullable|string',
                    'bedrooms' => 'nullable|integer',
                    'size' => 'nullable|string',
                    'facing' => 'nullable|string',
                    'age' => 'nullable|integer',
                    'furnishing' => 'nullable|integer',
                    'tenants_type' => 'nullable|integer',


                ]);
            } catch (ValidationException $e) {
                $errors = $e->validator->errors()->all();

                throw new HttpResponseException(response()->json([
                    'status' => 'error',
                    'statuscode' => 400,
                    'message' => $errors

                ], 400));
            }


            // Find the property
            $property = WhoweProperty::findOrFail($propertyId);
            if ($property->user_id !== auth()->id()) {
                return response()->json([
                    'status' => 'error',
                    'statuscode' => 403,
                    'message' => 'Unauthorized access.',
                ], 400);
            }

            // Update the property with validated data
            $property->update($validatedData);


            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Property updated successfully',
                'data' => $property,
            ]);
        } catch (\Exception $e) {
            // Handle any other exceptions
            return response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => $e->getMessage()

            ], 400);
        }
    }


    public function updatePropertyLocation(Request $request, $propertyId)
    {
        try {
            // Check if the user is authenticated
            if (!$request->user()) {
                // Return error response JSON
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized: You must be authenticated to perform this action.',
                ], 401); // Unauthorized status code
            }

            // Validate the incoming request data
            $validatedData = $request->validate([
                'address' => 'nullable|string',
                'street' => 'nullable|string',
                'area' => 'nullable|string',
                'latitude' => 'nullable|string',
                'longitude' => 'nullable|string',
                'pincode' => 'nullable|string',
                'city' => 'nullable|string',
                'state' => 'nullable|string',
                'country' => 'nullable|string',
                'landmark' => 'nullable|string',
            ]);

            // Find the property
            try {
                $property =  WhowePropertyLocation::where('property_id', $propertyId);
            } catch (ModelNotFoundException $e) {
                // Handle the case where the property is not found
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 404,
                    'message' => 'Property not found.',
                ], 404);
            }

            // Ensure that the property belongs to the authenticated user



            // Update the property
            $property->update($validatedData);

            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Property Location updated successfully',

            ]);
        } catch (\Exception $e) {
            // Handle any other exceptions
            return response()->json([
                'status' => 'failed',
                'statuscode' => 400,
                'message' => $e->getMessage(),
            ], 400);
        }
    }


    public function updatePropertyRent(Request $request, $propertyId)
    {
        try {
            // Check if the user is authenticated
            if (!$request->user()) {
                // Return error response JSON
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized: You must be authenticated to perform this action.',
                ], 401); // Unauthorized status code
            }
            // Validate the incoming request data for both rent details and amenities
            $validator = Validator::make($request->all(), [

                'expected_rent' => 'nullable|numeric|min:0',
                'expected_deposit' => 'nullable|numeric|min:0',
                'maintenance' => 'nullable|numeric|min:0',
                'community'  =>  'nullable|string|max:255',
                'availability' => 'nullable|numeric',
                'amenities' => 'nullable|array', // Amenities should be an array
                'amenities.*' => 'nullable|boolean', // Each amenity value should be a boolean
            ]);

            // If validation fails, throw a ValidationException
            if ($validator->fails()) {
                // Return error response
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => $validator->errors()->all(),

                ], 400);
            }


            // Find the property by property_id
            $property = WhoweProperty::find($propertyId);

            // If property not found, return error response
            if (!$property) {
                return response()->json([
                    'status' => 'error',
                    'statuscode' => 400,
                    'message' => 'Property not found',
                ], 404);
            }


            // Update the property with the additional fields
            $property->update($validator->validated());

            // Store or update amenities for the property
            if ($request->has('amenities')) {
                foreach ($request->amenities as $amenityId => $isSelected) {
                    $existingAmenity = WhowePropertyAmenity::where('property_id', $propertyId)
                        ->where('amenity_id', $amenityId)
                        ->first();

                    if ($existingAmenity) {
                        // Update the existing record
                        $existingAmenity->update(['is_selected' => $isSelected]);
                    } else {
                        // Create a new record
                        WhowePropertyAmenity::create([
                            'property_id' => $propertyId,
                            'amenity_id' => $amenityId,
                            'is_selected' => $isSelected,
                            // You can set other fields as needed
                        ]);
                    }
                }
            }

            // Return a success response
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Property rent details and amenities updated successfully',
                'data' => ['property_id' => $property->id]
            ], 200);
        } catch (ValidationException $e) {
            $errors = $e->validator->errors()->all();

            throw new HttpResponseException(response()->json([
                'status' => 'failed',
                'statuscode' => 400,
                'message' =>  $errors

            ], 400));
        } catch (\Exception $e) {
            // Handle any other exceptions
            return response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => $e->getMessage()

            ], 400);
        }
    }


    public function updatePropertyMedia(Request $request)
    {
        try {
            // Check if the user is authenticated
            if (!$request->user()) {
                // Return error response JSON
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized: You must be authenticated to perform this action.',
                ], 401); // Unauthorized status code
            }
            try {
                // Validate the incoming request data
                $validatedData = $request->validate([
                    'property_id' => 'nullable|exists:whowe_properties,id',
                    'file_path.*' => 'nullable|file|mimes:jpeg,png,jpg,gif,mp4|max:20480', // Assuming max file size is 20MB


                ]);
            } catch (ValidationException $e) {
                $errors = $e->validator->errors()->all();

                throw new HttpResponseException(response()->json([
                    'status' => 'error',
                    'statuscode' => 400,
                    'message' => $errors

                ], 400));
            }

            // Find the property by property_id
            $property = WhowePropertyMedia::findOrFail($validatedData['property_id']);



            // Handle the file upload and storage
            if ($request->has('file_path')) {
                foreach ($request->file_path as $key => $value) {
                    $name = time() . $key . '.' . $value->getClientOriginalExtension();
                    $path = public_path('property_media');

                    // Check if the file already exists
                    if (file_exists($path . '/' . $name)) {
                        // If the file exists, overwrite it with the new one
                        unlink($path . '/' . $name);
                    }

                    // Move the new file to the destination directory
                    $value->move($path, $name);

                    // Create property media
                    // Find the existing property media record
                    $propertyMedia = WhowePropertyMedia::where('property_id', $property->id)
                        ->where('file_path', 'old_file_path') // Adjust this condition as per your requirement
                        ->first();

                    if ($propertyMedia) {
                        // Update the file path
                        $propertyMedia->update([
                            'file_path' => 'new_file_path', // Adjust with the new file path
                        ]);
                    }
                }
            }

            // Fetch additional property details for response
            $propertyLocation = WhowePropertyLocation::where('property_id', $request->property_id)->first();
            $propertyAmenities = WhowePropertyAmenity::where('property_id', $request->property_id)->get();
            $propertyMedia = WhowePropertyMedia::where('property_id', $request->property_id)->get();

            // Return success response with property details
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Images updated successfully',
                'data' => [
                    'propertydetails' => [
                        'property' => $property,
                        'locationdetails' => $propertyLocation,
                        'amenitydetails' => $propertyAmenities,
                        'mediadetails' => $propertyMedia
                    ]


                ]
            ], 200);
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json([
                'status' => 'error',
                'statuscode' => 500,
                'message' => $e->getMessage()
            ], 500);
        }
    }
    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }


    // public function checkRoomCount($property_id)
    // {
    //     $user = Auth::user();

    //     // Check if property is already live (status = 5)
    //     $isAlreadyLive = DB::table('whowe_properties')
    //         ->where('id', $property_id)
    //         ->where('status', 5)
    //         ->exists();

    //     // Get property's total bedrooms
    //     $propertyBedrooms = DB::table('pg_property')
    //         ->where('property_id', $property_id)
    //         ->sum('pg_bedrooms');

    //     if ($propertyBedrooms < 0) {
    //         return [
    //             'can_go_live' => false,
    //             'is_already_live' => $isAlreadyLive,
    //             'needs_upgrade' => false,
    //             'message' => 'Invalid bedroom count for the property.',
    //         ];
    //     }

    //     // Get purchased room count for this property
    //     $purchasedRoomsForProperty = DB::table('pg_payment')
    //         ->where('property_id', $property_id)
    //         ->sum('pg_bed_count');

    //     if ($purchasedRoomsForProperty < 0) {
    //         return [
    //             'can_go_live' => false,
    //             'is_already_live' => $isAlreadyLive,
    //             'needs_upgrade' => false,
    //             'message' => 'Invalid purchased room count for the property.',
    //         ];
    //     }

    //     // Get user's active subscription plan
    //     $activePlan = DB::table('payment_method')
    //         ->where('user_id', $user->id)
    //         ->where('role', 'owner')
    //         ->where('status', 'Paid')
    //         ->where('active', 1)
    //         ->where(function ($query) {
    //             $query->whereNull('expiry_date')
    //                   ->orWhere('expiry_date', '>=', now());
    //         })
    //         ->first();

    //     // Get free plan (cached for reuse)
    //     $freePlan = DB::table('whowe_subscription_plans')
    //         ->where('price', 0)
    //         ->where('is_active', 1)
    //         ->first();

    //     if (!$freePlan) {
    //         return [
    //             'can_go_live' => false,
    //             'is_already_live' => $isAlreadyLive,
    //             'needs_upgrade' => false,
    //             'message' => 'No free subscription plan available.',
    //         ];
    //     }

    //     // Determine current plan (paid or fallback to free)
    //     $currentPlan = $activePlan
    //         ? DB::table('whowe_subscription_plans')
    //             ->where('id', $activePlan->plan_id)
    //             ->where('is_active', 1)
    //             ->first() ?? $freePlan
    //         : $freePlan;

    //     // Get total allowed rooms from the current plan
    //     $planRoomLimit = $currentPlan ? $currentPlan->single_room_limit : 0;

    //     // Get total rooms used by other live PG properties (excluding current property)
    //     $usedRooms = DB::table('whowe_properties as wp')
    //         ->join('pg_property as pp', 'wp.id', '=', 'pp.property_id')
    //         ->where('wp.user_id', $user->id)
    //         ->where('wp.category', 'PG')
    //         ->where('wp.status', 5)
    //         ->where('wp.is_active', 2)
    //         ->where('wp.id', '!=', $property_id)
    //         ->sum('pp.pg_bedrooms');

    //     // Get total purchased rooms across all properties
    //     $totalPurchasedRooms = DB::table('pg_payment')
    //         ->where('user_id', $user->id)
    //         ->sum('pg_bed_count');

    //     // Calculate total available and remaining rooms
    //     $totalAvailableRooms = $planRoomLimit + $totalPurchasedRooms;
    //     $remainingRooms = $totalAvailableRooms - $usedRooms;

    //     // Calculate rooms needed after accounting for purchased rooms
    //     $requiredRooms = $propertyBedrooms - $purchasedRoomsForProperty;

    //     // Determine if the property can go live
    //     $canGoLive = $requiredRooms <= $remainingRooms;

    //     // Construct user-friendly message
    //     $message = $canGoLive
    //         ? 'You can list this property within your plan limits.'
    //         : ($isAlreadyLive
    //             ? 'This property is already live.'
    //             : "You need " . max(0, $requiredRooms - $remainingRooms) . " additional rooms to list this property. Consider purchasing more rooms or upgrading your plan ({$currentPlan->name}).");

    //     return [
    //         'can_go_live' => $canGoLive,
    //         'is_already_live' => $isAlreadyLive,
    //         'needs_upgrade' => !$canGoLive && !$isAlreadyLive,
    //         'current_plan' => $currentPlan->name,
    //         'property_bedrooms' => $propertyBedrooms,
    //         'purchased_rooms_for_property' => $purchasedRoomsForProperty,
    //         'used_rooms' => $usedRooms,
    //         'remaining_rooms' => $remainingRooms,
    //         'plan_room_limit' => $planRoomLimit,
    //         'total_purchased_rooms' => $totalPurchasedRooms,
    //         'message' => $message,
    //     ];
    // }

    // /**
    //  * Update a property to make it live.
    //  *
    //  * @param Request $request
    //  * @param string $id
    //  * @return \Illuminate\Http\JsonResponse
    //  */
    // public function update(Request $request, string $id)
    // {
    //     $property = WhoweProperty::with('location', 'amenities', 'media')->find($id);
    //     if (!$property) {
    //         return response()->json(['error' => 'Property not found.'], 404);
    //     }

    //     $user = Auth::user();
    //     $role = ($user->role == 1) ? 'owner' : 'tenant';

    //     // Check PG room limits if applicable
    //     if ($property->category == 'PG') {
    //         $roomCountCheck = $this->checkRoomCount($property->id);
    //         if (!$roomCountCheck['is_already_live'] && !$roomCountCheck['can_go_live']) {
    //             return response()->json([
    //                 'message' => $roomCountCheck['message'],
    //                 'type' => 'razorpay',
    //                 'status' => 200,
    //                 'limits' => $roomCountCheck
    //             ]);
    //         }
    //     }

    //     // Get user's active subscription
    //     $activeSubscription = DB::table('payment_method')
    //         ->where('user_id', $user->id)
    //         ->where('role', 'owner')
    //         ->where('active', 1)
    //         ->first();

    //     // Get free plan
    //     $freePlan = DB::table('whowe_subscription_plans')
    //         ->where('price', 0)
    //         ->where('is_active', 1)
    //         ->first();

    //     if (!$freePlan) {
    //         return response()->json(['error' => 'No free subscription plan available.'], 400);
    //     }

    //     // Get current subscription (paid or free)
    //     $currentSubscription = $activeSubscription
    //         ? DB::table('whowe_subscription_plans')
    //             ->where('id', $activeSubscription->plan_id)
    //             ->where('is_active', 1)
    //             ->first() ?? $freePlan
    //         : $freePlan;

    //     if (!$currentSubscription) {
    //         return response()->json(['error' => 'No valid subscription plan found.'], 400);
    //     }

    //     // Calculate total allowed properties
    //     $addOnLimit = DB::table('whowe_subscription_add_on')
    //         ->where('user_id', $user->id)
    //         ->where('role', $role)
    //         ->sum('property_post_limit');

    //     $inactivePlanLimit = $this->getInactivePlanLimit($user->id, $role);

    //     $totalAllowedPosts = $currentSubscription->property_post_limit
    //         + $addOnLimit
    //         + $inactivePlanLimit
    //         + ($activeSubscription && $freePlan ? $freePlan->property_post_limit : 0);

    //     // Count live properties
    //     $liveCount = DB::table('whowe_properties')
    //         ->where('user_id', $user->id)
    //         ->whereIn('status', [5, 6])
    //         ->count();

    //     if ($liveCount >= $totalAllowedPosts) {
    //         return response()->json([
    //             'message' => $activeSubscription
    //                 ? 'You have reached your property posting limit. Upgrade your plan or purchase add-ons to list more properties.'
    //                 : 'You have reached your free property posting limit. Subscribe to a plan or purchase add-ons to list more properties.',
    //             'type rapt', 'add-on',
    //             'status' => 200,
    //             'limits' => [
    //                 'current_plan_limit' => $currentSubscription->property_post_limit,
    //                 'add_on_limit' => $addOnLimit,
    //                 'inactive_plan_limit' => $inactivePlanLimit,
    //                 'total_allowed' => $totalAllowedPosts,
    //                 'current_live_properties' => $liveCount,
    //             ],
    //         ], 400);
    //     }

    //     // Update property status
    //     $property->is_active = 2;
    //     $property->status = 5;
    //     $property->updated_at = now();
    //     $property->save();

    //     return response()->json([
    //         'status' => 'success',
    //         'message' => 'Your property is now live!',
    //         'property' => $property,
    //         'limits' => [
    //             'current_plan_limit' => $currentSubscription->property_post_limit,
    //             'add_on_limit' => $addOnLimit,
    //             'inactive_plan_limit' => $inactivePlanLimit,
    //             'total_allowed' => $totalAllowedPosts,
    //             'current_live_properties' => $liveCount + 1,
    //         ],
    //     ], 200);
    // }

    // /**
    //  * Get property post limit from inactive plans.
    //  *
    //  * @param int $userId
    //  * @param string $role
    //  * @return int
    //  */
    // protected function getInactivePlanLimit($userId, $role)
    // {
    //     $inactiveSubscription = DB::table('payment_method')
    //         ->where('user_id', $userId)
    //         ->where('role', $role)
    //         ->where('active', 0)
    //         ->first();

    //     if (!$inactiveSubscription) {
    //         return 0;
    //     }

    //     $inactivePlan = DB::table('whowe_subscription_plans')
    //         ->where('id', $inactiveSubscription->plan_id)
    //         ->where('is_active', 1)
    //         ->first();

    //     return $inactivePlan ? $inactivePlan->property_post_limit : 0;
    // }


// public function checkRoomCount($property_id)
// {
//     $user = Auth::user();

//     // Validate property_id and ownership
//     $property = DB::table('whowe_properties')
//         ->where('id', $property_id)
//         ->where('user_id', $user->id)
//         ->first();

//     if (!$property) {
//         return [
//             'can_go_live' => false,
//             'is_already_live' => false,
//             'needs_upgrade' => false,
//             'message' => 'Property not found or you do not have access to it.',
//         ];
//     }

//     // Check if property is already live (status = 5)
//     $isAlreadyLive = $property->status == 5;

//     // Get property's total bedrooms
//     $propertyBedrooms = DB::table('pg_property')
//         ->where('property_id', $property_id)
//         ->sum('pg_bedrooms');

//     if ($propertyBedrooms < 0) {
//         return [
//             'can_go_live' => false,
//             'is_already_live' => $isAlreadyLive,
//             'needs_upgrade' => false,
//             'message' => 'Invalid bedroom count for the property.',
//         ];
//     }

//     // Get purchased room count for this property
//     $purchasedRoomsForProperty = DB::table('pg_payment')
//         ->where('status', 'Paid')
//         ->where('property_id', $property_id)
//         ->selectRaw('COALESCE(SUM(pg_bed_count), 0) as total_beds, COALESCE(SUM(single_room_limit + double_room_limit + triple_room_limit), 0) as total_limits')
//         ->first();

//     $purchasedRoomsForProperty = $purchasedRoomsForProperty->total_beds > 0
//         ? $purchasedRoomsForProperty->total_beds
//         : $purchasedRoomsForProperty->total_limits;

//     if ($purchasedRoomsForProperty < 0) {
//         return [
//             'can_go_live' => false,
//             'is_already_live' => $isAlreadyLive,
//             'needs_upgrade' => false,
//             'message' => 'Invalid purchased room count for the property.',
//         ];
//     }

//     // Get user's active subscription plan
//     $activePlan = DB::table('payment_method')
//         ->where('user_id', $user->id)
//         ->where('role', 'owner')
//         ->where('status', 'Paid')
//         ->where('active', 1)
//         ->where(function ($query) {
//             $query->whereNull('expiry_date')
//                   ->orWhere('expiry_date', '>=', now());
//         })
//         ->first();

//     // Get free plan (id=1) as fallback
//     $freePlan = DB::table('whowe_subscription_plans')
//         ->where('id', 1)
//         ->where('is_active', 1)
//         ->first();

//     if (!$freePlan) {
//         return [
//             'can_go_live' => false,
//             'is_already_live' => $isAlreadyLive,
//             'needs_upgrade' => false,
//             'message' => 'No free subscription plan available.',
//         ];
//     }

//     // Determine current plan (paid or fallback to free)
//     $currentPlan = $activePlan
//         ? DB::table('whowe_subscription_plans')
//             ->where('id', $activePlan->plan_id)
//             ->where('is_active', 1)
//             ->first() ?? $freePlan
//         : $freePlan;

//     // Validate plan room limit
//     $planRoomLimit = $currentPlan->single_room_limit ?? 0;

//     if ($planRoomLimit < 0) {
//         return [
//             'can_go_live' => false,
//             'is_already_live' => $isAlreadyLive,
//             'needs_upgrade' => false,
//             'message' => 'Invalid room limit for the subscription plan.',
//         ];
//     }

//     // Get total rooms used by other live PG properties (excluding current property)
//     $usedRooms = DB::table('whowe_properties as wp')
//         ->join('pg_property as pp', 'wp.id', '=', 'pp.property_id')
//         ->where('wp.user_id', $user->id)
//         ->where('wp.category', 'PG')
//         ->where('wp.status', 5)
//         ->where('wp.is_active', 2)
//         ->where('wp.id', '!=', $property_id)
//         ->sum('pp.pg_bedrooms');

//     // Get total purchased rooms for this specific property
//     $totalPurchased = DB::table('pg_payment')
//         ->where('user_id', $user->id)
//         ->where('status', 'Paid')
//         ->where('property_id', $property_id)
//         ->selectRaw('COALESCE(SUM(pg_bed_count), 0) as total_beds, COALESCE(SUM(single_room_limit + double_room_limit + triple_room_limit), 0) as total_limits')
//         ->first();

//     $totalPurchasedRooms = $totalPurchased->total_beds > 0
//         ? $totalPurchased->total_beds
//         : $totalPurchased->total_limits;

//         // dd($totalPurchasedRooms);

//     // Calculate total available and remaining rooms
//     $totalAvailableRooms = $planRoomLimit + $totalPurchasedRooms;
//     $remainingRooms = $totalAvailableRooms - $usedRooms ;
// // dd( $usedRooms);
//     // Calculate rooms needed after accounting for purchased rooms
//     $requiredRooms = $propertyBedrooms - $purchasedRoomsForProperty;
//     // dd($requiredRooms);
//     // Determine if the property can go live
//     $canGoLive = $propertyBedrooms <= $remainingRooms;
//     if($canGoLive == false){
//         $canGoLive = $propertyBedrooms == $totalPurchasedRooms;
//     }

//     // Construct user-friendly message
//     $message = $canGoLive
//         ? 'You can list this property within your plan limits.'
//         : ($isAlreadyLive
//             ? 'This property is already live.'
//             : "You need " . max(0, $requiredRooms - $remainingRooms) . " additional rooms to list this property. " .
//               ($currentPlan->name === 'Premium'
//                   ? 'Consider purchasing more rooms.'
//                   : "Consider purchasing more rooms or upgrading your plan ({$currentPlan->name})."));

//     return [
//         'can_go_live' => $canGoLive,
//         'is_already_live' => $isAlreadyLive,
//         'needs_upgrade' => !$canGoLive && !$isAlreadyLive,
//         'current_plan' => $currentPlan->name,
//         'property_bedrooms' => $propertyBedrooms,
//         'purchased_rooms_for_property' => $purchasedRoomsForProperty,
//         'used_rooms' => $usedRooms,
//         'remaining_rooms' => $remainingRooms,
//         'plan_room_limit' => $planRoomLimit,
//         'total_purchased_rooms' => $totalPurchasedRooms,
//         'total_available_rooms' => $totalAvailableRooms,
//         'message' => $message,
//     ];
// }
    
      public function checkRoomCount($property_id)
{
    $user = Auth::user();

    // Validate property_id and ownership
    $property = DB::table('whowe_properties')
        ->where('id', $property_id)
        ->where('user_id', $user->id)
        ->first();

    if (!$property) {
        return [
            'can_go_live' => false,
            'is_already_live' => false,
            'needs_upgrade' => false,
            'message' => 'Property not found or you do not have access to it.',
        ];
    }

    // Check if property is already live (status = 5)
    $isAlreadyLive = $property->status == 5;

    // Get property's total bedrooms
    $propertyBedrooms = DB::table('pg_property')
        ->where('property_id', $property_id)
        ->sum('pg_bedrooms');

    if ($propertyBedrooms <= 0) {
        return [
            'can_go_live' => false,
            'is_already_live' => $isAlreadyLive,
            'needs_upgrade' => false,
            'message' => 'Invalid bedroom count for the property.',
        ];
    }

    // Get purchased rooms dedicated to THIS property
    $purchasedForThisProperty = DB::table('pg_payment')
        ->where('user_id', $user->id)
        ->where('status', 'Paid')
        ->where('property_id', $property_id)
        ->selectRaw('COALESCE(SUM(pg_bed_count), 0) as total_beds, COALESCE(SUM(single_room_limit + double_room_limit + triple_room_limit), 0) as total_limits')
        ->first();

    $purchasedForThisProperty = $purchasedForThisProperty->total_beds > 0
        ? $purchasedForThisProperty->total_beds
        : $purchasedForThisProperty->total_limits;

    // Check if property is fully covered by purchased rooms
    if ($purchasedForThisProperty >= $propertyBedrooms) {
        return [
            'can_go_live' => true,
            'is_already_live' => $isAlreadyLive,
            'needs_upgrade' => false,
            'message' => 'This property is fully covered by your purchased rooms.',
            'used_source' => 'purchased',
            'purchased_rooms_used' => $propertyBedrooms,
            'plan_rooms_used' => 0,
        ];
    }

    // Get user's active subscription plan
    $activePlan = DB::table('payment_method')
        ->where('user_id', $user->id)
        ->where('role', 'owner')
        ->where('status', 'Paid')
        ->where('active', 1)
        ->where(function ($query) {
            $query->whereNull('expiry_date')
                  ->orWhere('expiry_date', '>=', now());
        })
        ->first();

    // Get free plan (id=1) as fallback
    $freePlan = DB::table('whowe_subscription_plans')
        ->where('id', 1)
        ->where('is_active', 1)
        ->first();

    if (!$freePlan) {
        return [
            'can_go_live' => false,
            'is_already_live' => $isAlreadyLive,
            'needs_upgrade' => false,
            'message' => 'No free subscription plan available.',
        ];
    }

    // Determine current plan (paid or fallback to free)
    $currentPlan = $activePlan
        ? DB::table('whowe_subscription_plans')
            ->where('id', $activePlan->plan_id)
            ->where('is_active', 1)
            ->first() ?? $freePlan
        : $freePlan;

    $planRoomLimit = $currentPlan->single_room_limit ?? 0;

    // Get total rooms used by other live PG properties (excluding current property)
    $usedRooms = DB::table('whowe_properties as wp')
        ->join('pg_property as pp', 'wp.id', '=', 'pp.property_id')
        ->where('wp.user_id', $user->id)
        ->where('wp.category', 'PG')
        ->where('wp.status', 5)
        ->where('wp.is_active', 2)
        ->where('wp.id', '!=', $property_id)
        ->sum('pp.pg_bedrooms');

    // Calculate remaining plan rooms after accounting for other properties
    $remainingPlanRooms = max(0, $planRoomLimit - $usedRooms);

    // Calculate how many rooms we still need after using purchased rooms
    $roomsStillNeeded = $propertyBedrooms - $purchasedForThisProperty;

    // Check if remaining plan rooms can cover the needed rooms
    if ($remainingPlanRooms >= $roomsStillNeeded) {
        return [
            'can_go_live' => true,
            'is_already_live' => $isAlreadyLive,
            'needs_upgrade' => false,
            'message' => 'This property can be listed using a combination of purchased and plan rooms.',
            'used_source' => 'mixed',
            'purchased_rooms_used' => $purchasedForThisProperty,
            'plan_rooms_used' => $roomsStillNeeded,
        ];
    }

    // If we get here, we don't have enough capacity
    $roomsNeeded = $roomsStillNeeded - $remainingPlanRooms;

    $message = $isAlreadyLive
        ? 'This property is already live.'
        : "You need {$roomsNeeded} additional rooms to list this property. " .
          ($currentPlan->name === 'Premium'
              ? 'Consider purchasing more rooms.'
              : "Consider purchasing more rooms or upgrading your plan ({$currentPlan->name}).");

    return [
        'can_go_live' => false,
        'is_already_live' => $isAlreadyLive,
        'needs_upgrade' => !$isAlreadyLive,
        'current_plan' => $currentPlan->name,
        'property_bedrooms' => $propertyBedrooms,
        'purchased_rooms_for_property' => $purchasedForThisProperty,
        'used_rooms' => $usedRooms,
        'remaining_plan_rooms' => $remainingPlanRooms,
        'plan_room_limit' => $planRoomLimit,
        'rooms_needed' => $roomsNeeded,
        'message' => $message,
    ];
}
  
    /**
     * Update a property to make it live.
     *
     * @param Request $request
     * @param string $id
     * @return \Illuminate\Http\JsonResponse
     */
  public function update(Request $request, string $id)
{
    $property = WhoweProperty::with('location', 'amenities', 'media')->find($id);
    if (!$property) {
        return response()->json(['error' => 'Property not found.'], 404);
    }

       // For PG properties, check room count limits
    if ($property->category == 'PG') {
        $roomCountCheck = $this->checkRoomCount($property->id);
        if (!$roomCountCheck['is_already_live'] && !$roomCountCheck['can_go_live']) {
            return response()->json([
                'message' => $roomCountCheck['message'],
                'type' => 'razorpay',
                'status' => 200,
                'limits' => $roomCountCheck
            ]);
        }
    }

    $user = Auth::user();
    $role = ($user->role == 1) ? 'owner' : 'tenant';

    // Check for active payment first
    $userActive = DB::table('payment_method')
        ->where('user_id', $user->id)
        ->where('role', $role)
        ->where('active', 1)
        ->first();

    $currentSubscription = null;
    $isFreePlan = false;
    $freePlanLimit = 0;

    // Always check for free plan availability
    $freePlan = DB::table('whowe_subscription_plans')
        ->where('price', 0)
        ->where('is_active', 1)
        ->first();

    if ($freePlan) {
        $freePlanLimit = $freePlan->property_post_limit;
    }

    if (!$userActive) {
        // If no active payment, use free plan if available
        if (!$freePlan) {
            return back()->with('error', 'No active subscription found and no free plan available');
        }
        $currentSubscription = $freePlan;
        $isFreePlan = true;
    } else {
        // If active payment exists, get the subscription plan
        $currentSubscription = DB::table('whowe_subscription_plans')
            ->where('id', $userActive->plan_id)
            ->where('is_active', 1)
            ->first();
            
        if (!$currentSubscription) {
            return back()->with('error', 'Subscription plan not found');
        }
    }

  // Get add-on limits (for both free and paid users)
    $addOnPayment = DB::table('whowe_subscription_add_on')
    ->where('user_id', $user->id)
    ->where('role', $user->role)
    ->sum('property_post_limit');


     // Check inactive plans (if they should contribute to the limit)
            $inactiveSubscription = DB::table('payment_method')
            ->where('user_id', $user->id)
            ->where('role', $role)
            ->where('active', 0)
            ->first();

            $inactivePlanLimit = 0;
            if ($inactiveSubscription) {
                $inactivePlan = DB::table('whowe_subscription_plans')
                    ->where('id', $inactiveSubscription->plan_id)
                    ->where('is_active', 1)
                    ->first();
                
                if ($inactivePlan) {
                    $inactivePlanLimit = $inactivePlan->property_post_limit;
                }
            }

    // Calculate total allowed properties (free plan limit + add-ons)
    $totalAllowedPost = $currentSubscription->property_post_limit + $addOnPayment + $inactivePlanLimit;

    // Count live properties
    $liveLimit = DB::table('whowe_properties')
        ->where('user_id', $user->id)
        ->whereIn('status', [5,6])
        ->count();
    
    // Add free plan limit if user has active paid subscription
    if (!$isFreePlan && $freePlan) {
        $totalAllowedPost += $freePlanLimit;
    }
    
    // Check if user has reached the limit
    if ($liveLimit >= $totalAllowedPost) {
        return response()->json([
            'message' => $isFreePlan 
                ? 'You’ve reached your property posting limit. Upgrade to add more listings.' 
                : 'You’ve reached your property posting limit. Upgrade to add more listings',
                  'type' => 'add-on',
                  'status' => 202
        ],202);
    }
   

    // Update property status
    $property->is_active = 2;
    $property->status = 5;
    $property->updated_at = now();
    $property->save();

    return response()->json([
        'status' => 'success',
        'message' => 'Your property is now live!',
        'property' => $property,
          'limits' => [
            'current_plan_limit' => $currentSubscription->property_post_limit,
            'add_on_limit' => $addOnPayment,
            'inactive_plan_limit' => $inactivePlanLimit,
            'total_allowed' => $totalAllowedPost,
            'current_live_properties' => $liveLimit + 1, // +1 since we just added one
        ]
    ], 200);
}
    /**
     * Get property post limit from inactive plans.
     *
     * @param int $userId
     * @param string $role
     * @return int
     */
    protected function getInactivePlanLimit($userId, $role)
    {
        $inactiveSubscription = DB::table('payment_method')
            ->where('user_id', $userId)
            ->where('role', $role)
            ->where('active', 0)
            ->first();

        if (!$inactiveSubscription) {
            return 0;
        }

        $inactivePlan = DB::table('whowe_subscription_plans')
            ->where('id', $inactiveSubscription->plan_id)
            ->where('is_active', 1)
            ->first();

        return $inactivePlan ? $inactivePlan->property_post_limit : 0;
    }

       // public function update(Request $request, string $id)
    // {
    //     // Find the property by ID with its related data
    //     $property = WhoweProperty::with('location', 'amenities', 'media')->find($id);

    //     // Check if the property exists
    //     if (!$property) {
    //         return response()->json(['error' => 'Property not found.'], 404);
    //     }

    //     // Update the is_active status to 2
    //     $property->is_active = 2;
    //     $property->status = 5;
    //     // Save the changes
    //     $property->save();

    //     // Return a JSON response with the updated property and related data
    //     return response()->json(['message' => 'Property updated successfully.', 'property' => $property], 200);
    // }



    public function deactivateProperty($id)
    {
        $user = DB::table('whowe_users')->where('id', Auth::id())->first();
        $name = $user->first_name;
        // Find the property by ID with its related data
        $property = WhoweProperty::with('location', 'amenities', 'media')->find($id);
        $propertyName = $property->property_name;

        // Check if the property exists
        if (!$property) {
            return response()->json(['error' => 'Property not found.'], 404);
        }

        // Update the is_active status to 1
        $property->is_active = 1;
        $property->status = 3;
        $property->updated_at = now();
        // Save the changes
        $property->save();
        // Mail::to($user->email)->queue(new PropertyStopLiveMail($name,$propertyName));
        // Return a JSON response with the deactivated property and related data
        return response()->json(['message' => 'Property deactivated successfully.', 'property' => $property], 200);
    }
    /**
     * Remove the specified resource from storage.
     */
     public function destroy(string $id)
    {
        $propertyA = WhoweProperty::find($id);
        // $propertyB = DB::table('pg_property')->where('property_id', $id)->delete();
        DB::table('whowe_log')->where('property_id', $id)->delete();
        DB::table('whowe_rating')->where('property_id', $id)->delete();
        DB::table('whowe_verification_tenant_information')->where('property_id', $id)->delete();
        DB::table('favourites')->where('property_id', $id)->delete();
        // $propertyAmenities = DB::table('whowe_property_amenities')->where('property_id', $id)->delete();
        // $propertyImages = DB::table('whowe_properties_image')->where('property_id', $id)->delete();
        // $propertyLocations = DB::table('whowe_property_locations')->where('property_id', $id)->delete();

        if (!$propertyA) {
            return response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => "Property Not Found"
            ], 400);
        }
        // Check if the authenticated user is the owner of the property
        if ($propertyA->user_id !== Auth::id()) {
            return response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => "Unauthorized"
            ], 400);
        }
        // Archive the property instead of deleting it
        $propertyA->archive();

        return response()->json([
            'status' => 'success',
            'statuscode' => 200,
            'message' => 'Property deleted successfully',
        ], 200);
    }
    public function favorite(Request $request)
    {
        // Get the authenticated user
        $user = Auth::user();

        // Validate the request data
        $this->validate($request, [
            'property_id' => 'required|exists:whowe_properties,id',
        ]);

        // Find the property by ID
        $property = WhoweProperty::findOrFail($request->property_id);

        // Toggle the favorite status
        $property->tenant_id = $user->id;


        $property->is_favorite = !$property->is_favorite;
        
        $property->save();

        $check =  DB::table('favourites')->where('user_id', Auth::user()->id)->where('property_id', $request->property_id)->first();
        if ($check) {
            $check =  DB::table('favourites')->where('user_id', Auth::user()->id)->where('property_id', $request->property_id)->delete();
        } else {
            DB::table('favourites')->insert([
                'property_id' => $request->property_id,
                'user_id' => Auth::user()->id,
                // You can set other fields as needed
            ]);
        }
        // Return a JSON response indicating success

        return response()->json([
            'status' => 'success',
            'statuscode' => 200,
            'message' => 'Property favorite updated successfully'

        ], 200);
    }

 public function myFavourites()
{
    // Get the authenticated user
    $user = Auth::user();

    $favorites = WhoweFavourites::where('user_id', $user->id)
        ->with([
            'property',
            'property.bedroom',
            'property.ratings', // Add ratings relationship
            'location',
            'amenities' => function ($query) {
                $query->where('is_selected', 1);
            },
            'media',
            'propertyVerifications' => function ($query) use ($user) {
                $query->where('user_id', $user->id)->select('status', 'property_id', 'user_id', 'id');
            }
        ])
        ->get();
    
    $homeProperties = [];
    $commercialProperties = [];
    $pgProperties = [];
    
    foreach ($favorites as &$prop) {
        // Skip if property doesn't exist
        if (!$prop->property) {
            continue;
        }

        $prop->is_favorite = 1;
        $prop->share_link = env('SHARE_URL') . $prop->property_id;

        // Calculate ratings
        $roleOneRatings = $prop->property->ratings->where('role', 1);
        $totalRatings = $roleOneRatings->count();
        $overallRating = $totalRatings > 0 ? round($roleOneRatings->avg('rating'), 1) : 0;
        $userCount = $roleOneRatings->pluck('tenant_id')->unique()->count();
        
        // Add rating information to the property
        $prop->property->overall_rating = (string) $overallRating;
        $prop->property->user_count = $userCount;

        // Use null-safe operator and provide default value
        $category = $prop->property->category ?? '';
        
        if ($category == 'Home') {
            $homeProperties[] = $prop;
        } elseif ($category == 'Commercial') {
            $commercialProperties[] = $prop;
        } elseif ($category == 'PG') {
            $pgProperties[] = [
                'id' => $prop->id,
                'user_id' => $prop->user_id,
                'property_id' => $prop->property_id,
                'created_at' => $prop->created_at,
                'updated_at' => $prop->updated_at,
                'is_favorite' => $prop->is_favorite,
                'property' => [
                    'id' => $prop->property->id,
                    'user_id' => $prop->property->user_id,
                    'tenant_id' => $prop->property->tenant_id,
                    // 'average_rating' => $prop->property->average_rating,
                    'average_rating' => (string) $overallRating, // Add rating info
                    'overall_rating' => (string) $overallRating, // Add rating info
                    'user_count' => $userCount, // Add user count
                    'category' => $category,
                    'property_name' => $prop->property->property_name ?? '',
                    'short_name' => $prop->property->short_name ?? '',
                    'description' => $prop->property->description ?? '',
                    'age' => $prop->property->age ?? '',
                    'community' => $prop->property->community ?? '',
                    'status' => $prop->property->status ?? '',
                    'draftstep' => $prop->property->draftstep ?? '',
                    'id_proof' => $prop->property->id_proof ?? '',
                    'disabled_person' => $prop->property->disabled_person ?? '',
                    'preferred_gender' => $prop->property->preferred_gender ?? '',
                    'room_category' => $prop->property->room_category ?? '',
                    'pg_rent' => $prop->property->pg_rent ?? '',
                    'food_provided' => $prop->property->food_provided ?? '',
                    'pg_deposit' => $prop->property->pg_deposit ?? '',
                    'food_category' => $prop->property->food_category ?? '',
                    'pg_bedrooms' => $prop->property->pg_bedrooms ?? '',
                ],
                'location' => $prop->location,
                'amenities' => $prop->amenities,
                'media' => $prop->media,
                'property_verifications' => $prop->propertyVerifications,
            ];
        }
    }

    return response()->json([
        'status' => 'success',
        'statuscode' => 200,
        'home' => $homeProperties,
        'commercial' => $commercialProperties,
        'PG' => $pgProperties,
    ]);
}
    // public function myFavourites()
    // {
    //     // Get the authenticated user
    //     $user = Auth::user();
    //     // Retrieve the favorite properties for the authenticated user where is_favorite is equal to 1
    //     // $favorites = WhoweProperty::where('is_favorite', 1)
    //     //     ->where('tenant_id', $user->id)
    //     //     ->with([
    //     //         'location',
    //     //         'amenities' => function ($query) {
    //     //             $query->where('is_selected', 1);
    //     //         },
    //     //         'media',
    //     //         'propertyVerifications' => function ($query) use ($user) {
    //     //             $query->where('user_id', $user->id)->select('status', 'property_id', 'user_id', 'id');
    //     //         }
    //     //     ])
    //     //     ->get();

    //     $favorites = WhoweFavourites::where('user_id', $user->id)
    //         ->with([
    //             'property',
    //             'property.bedroom',
    //             'location',
    //             'amenities' => function ($query) {
    //                 $query->where('is_selected', 1);
    //             },
    //             'media',
    //             'propertyVerifications' => function ($query) use ($user) {
    //                 $query->where('user_id', $user->id)->select('status', 'property_id', 'user_id', 'id');
    //             }
    //         ])
    //         ->get();
    //     foreach ($favorites as &$prop) {
    //         $prop->is_favorite = 1;
    //   }

    //     // Return the favorite properties as a JSON response
    //     return response()->json([
    //         'status' => 'success',
    //         'statuscode' => 200,
    //         'myFavouriteProperties' => $favorites,
    //         // 'home' => $homeProperties,
    //         // 'commercial' => $commercialProperties,
    //         // 'PG' => $pgProperties,
    //     ]);
    // }


    // public function AddPropertiesImage(Request $request)
    // {
    //     try {
    //         $file_paths = [];

    //         if ($request->hasFile('property_images')) {
    //             $images = $request->file('property_images');

    //             foreach ($images as $image) {
    //                 $filename = time() . uniqid() . '.' . $image->getClientOriginalExtension();
    //                 $destinationPath = public_path('Addproperty-Idproof/' . date("Y") . '/' . date("m"));
    //                 $image->move($destinationPath, $filename);
    //                 $file_paths[] = env('MAIN_URL') . 'Addproperty-Idproof/' . date("Y") . '/' . date("m") . '/' . $filename;
    //             }
    //         }

    //         // Check if $file_paths is not empty before proceeding
    //         if (!empty($file_paths)) {
    //             foreach ($file_paths as $path) {
    //                 $Addproperty = new WhowePropertyimage();
    //                 $Addproperty->property_id = $request->property_id;
    //                 $Addproperty->image = $path;
    //                 $Addproperty->save();
    //             }
    //             // Update the property's disabled_person field
    //             $property = WhoweProperty::where('id', $request->property_id);

    //             if (!$property) {
    //                 return response()->json([
    //                     'status' => 'error',
    //                     'message' => 'Property not found',
    //                 ], 404);
    //             }

    //             $property->update([
    //                 'disabled_person' => "true",
    //                 'draftstep' => 4,
    //             ]);

    //             return response()->json([
    //                 'status' => 'success',
    //                 'statuscode' => 200,
    //                 'message' => 'Property Image Upload Successfully',
    //                 'AddPropertyImages' => $file_paths,
    //             ]);
    //         } else {
    //             return response()->json([
    //                 'status' => 'error',
    //                 'statuscode' => 400,
    //                 'message' => 'No property images uploaded',
    //             ], 400);
    //         }
    //     } catch (ValidationException $e) {
    //         $errors = $e->validator->errors()->all();

    //         throw new HttpResponseException(response()->json([
    //             'status' => 'error',
    //             'statuscode' => 400,
    //             'message' => $errors
    //         ], 400));
    //     }
    // }



    public function RememberDetails(Request $request)
    {
        try {
            $properties = WhoweProperty::select('id', 'user_id', 'property_name', 'created_at')
                ->where('user_id', Auth::user()->id)
                ->where('remember_property', 'archive')
                ->with(['location' => function ($query) {
                    $query->select('*');
                }])
                // ->latest()
                // ->take(3)
                ->get();

            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Get Remember Properties',
                'details' => $properties,
            ]);
        } catch (ValidationException $e) {
            $errors = $e->validator->errors()->all();

            throw new HttpResponseException(response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => $errors
            ], 400));
        }
    }

    public function RememberProperty(Request $request)
    {
        try {
            if ($request->draft == 1) {
                $properties = WhoweProperty::select('id', 'user_id', 'tenant_id', 'property_type', 'category', 'property_name', 'short_name', 'description', 'bedrooms', 'bathrooms', 'size', 'facing', 'age', 'total_floors', 'floor', 'remember_property', 'furnishing', 'tenants_type')
                    ->where('id', $request->property_id)
                    ->where('remember_property', 'archive')
                    ->first();
            }
            if ($request->draft == 2) {
                $properties = WhoweProperty::select('id', 'remember_property')->where('id', $request->property_id)
                    ->where('remember_property', 'archive')
                    ->with(['location'])
                    ->first();
            }
            if ($request->draft == 3) {
                $properties = WhoweProperty::select('id', 'remember_property', 'expected_rent', 'expected_deposit', 'maintenance', 'community', 'availability')
                    ->where('id', $request->property_id)
                    ->where('remember_property', 'archive')
                    ->with(['amenities'])
                    ->first();
            }
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Get Remember Properties',
                'details' => $properties,
            ]);
        } catch (ValidationException $e) {
            $errors = $e->validator->errors()->all();

            throw new HttpResponseException(response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => $errors
            ], 400));
        }
    }

    public function Delete($id)
    {
        try {
            // Retrieve the property by ID and user ID
            $property = WhoweProperty::where('id', $id)->where('user_id', Auth::id())->first();

            // Check if the property exists
            if ($property) {
                // Delete the property
                $property->delete();

                return response()->json([
                    'status' => 'success',
                    'statuscode' => 200,
                    'message' => 'Property deleted successfully',
                ], 200);
            } else {
                return response()->json([
                    'status' => 'error',
                    'statuscode' => 404,
                    'message' => 'Property not found',
                ], 404);
            }
        } catch (ValidationException $e) {
            $errors = $e->validator->errors()->all();

            return response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => $errors
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'statuscode' => 500,
                'message' => 'An error occurred while trying to delete the property'
            ], 500);
        }
    }
}
