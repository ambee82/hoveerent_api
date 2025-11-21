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


    public function index(Request $request)
    {
        // Determine the role of the authenticated user
        $role = auth()->user()->role == 1 ? 1 : 2;
        // $role = auth()->user()->role == 1 ? 1 : 2;

        // Retrieve properties belonging to the authenticated user for 'Home' category
        $homeProperties = WhoweProperty::where('user_id', auth()->id())
            ->where('category', 'Home')
            ->where('is_active', '<>', WhoweProperty::ARCHIVED)
            ->with(['location', 'media', 'amenities', 'addpropertyimage', 'ratings', 'adminquery', 'propertyTypes']) // Include ratings in eager loading
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(function ($property) use ($role) {
                if ($property->propertyTypes && $property->propertyTypes->type === 'Others' && $property->other_property_commercial) {
                    $property->propertyTypes->type .= ' - ' . $property->other_property_commercial;
                }
                // Filter ratings based on the user's role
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
                unset($property->ratings); // Remove the ratings array to clean up the response

                return $property;
            });

        // Retrieve properties belonging to the authenticated user for 'Commercial' category
        $commercialProperties = WhoweProperty::where('user_id', auth()->id())
            ->where('category', 'Commercial')
            ->where('is_active', '<>', WhoweProperty::ARCHIVED)
            ->with(['location', 'media', 'amenities', 'addpropertyimage', 'ratings', 'adminquery', 'propertyTypes']) // Include ratings in eager loading
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(function ($property) use ($role) {
                if ($property->propertyTypes && $property->propertyTypes->type === 'Others' && $property->other_property_commercial) {
                    $property->propertyTypes->type .= ' - ' . $property->other_property_commercial;
                }
                // Filter ratings based on the user's role
                $ratings = $property->ratings->where('role', $role);

                $totalRatings = $ratings->count();
                $overallRating = $totalRatings > 0 ? round($ratings->avg('rating'), 1) : 0;
                $userCount = $ratings->pluck('tenant_id')->unique()->count();

                // Check if the property is enrolled
                $isEnrolled = WhoweEnrollment::where('property_id', $property->id)
                    ->where('status', 2)
                    ->exists();

                $property->isEnrolled = $isEnrolled;
                $property->overall_rating = (string) $overallRating;
                $property->user_count = $userCount;
                unset($property->ratings); // Remove the ratings array to clean up the response

                return $property;
            });

        $pgProperties = WhoweProperty::where('user_id', auth()->id())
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
                'updated_at',
                 'reason',
            'query',
            )
            ->where('category', 'PG')
            ->where('is_active', '<>', WhoweProperty::ARCHIVED)
            ->with(['location', 'media', 'addpropertyimage', 'ratings', 'adminquery', 'propertyTypes']) // Include ratings in eager loading
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(function ($property) use ($role) {
                if ($property->propertyTypes && $property->propertyTypes->type === 'Others' && $property->other_property_commercial) {
                    $property->propertyTypes->type .= ' - ' . $property->other_property_commercial;
                }
                // Filter ratings based on the user's role
                $ratings = $property->ratings->where('role', $role);

                $totalRatings = $ratings->count();
                $overallRating = $totalRatings > 0 ? round($ratings->avg('rating'), 1) : 0;
                $userCount = $ratings->pluck('tenant_id')->unique()->count();

                // Check if the property is enrolled
                $isEnrolled = WhoweEnrollment::where('property_id', $property->id)
                    ->where('status', 2)
                    ->exists();

                $property->room_category = !empty($property->room_category) ? explode(',', $property->room_category) : [];
                // $property->pg_rent = !empty($property->pg_rent) ? explode(',', $property->pg_rent) : [];
                $property->pg_rent = !empty($property->pg_rent) ? array_map(function ($rent) {
                    $parts = explode('-', $rent);
                    //return trim(str_replace('₹', '', $parts[0])) . '(' . $parts[1] . ')';
                    return trim(str_replace('₹', '', $parts[0]));
                }, explode(',', $property->pg_rent)) : [];
                $property->food_provided = !empty($property->food_provided) ? explode(',', $property->food_provided) : [];
                $property->pg_deposit = !empty($property->pg_deposit) ? explode(',', $property->pg_deposit) : [];

                $property->overall_rating = (string)$overallRating;
                $property->user_count = $userCount;
                $property->isEnrolled = $isEnrolled;
                unset($property->ratings); // Remove the ratings array to clean up the response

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
        $roleOneRatings = $property->ratings->where('role', 1);
        $totalRatings = $roleOneRatings->count();
        $overallRating = $totalRatings > 0 ? round($roleOneRatings->avg('rating'), 1) : 0;
        $userCount = $roleOneRatings->pluck('tenant_id')->unique()->count();
        $avgRating = $property->ratings->avg('rating'); // No role filtering
        $overallRating = $avgRating ? round($avgRating, 1) : 0;
        
        $property->overall_rating = (string) $overallRating;
        $property->share_link = env('SHARE_URL') . $property->id;


        // $property->overall_rating = (string) $overallRating;
        $property->user_count = $userCount;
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

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            if ($request->category == "PG") {
                $validatedData = $request->validate([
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
                ]);
            } else {
                $validatedData = $request->validate([
                    'property_type' => 'nullable|exists:whowe_property_types,id',
                    'user_id' => 'nullable|string|exists:whowe_users,id',
                    'subscription_plan_id' => 'nullable|exists:whowe_subscription_plans,id',
                    'category' => 'nullable|string',
                    'property_name' => 'nullable|string',
                    'short_name' => 'nullable|string',
                    'description' => 'nullable|string',
                    'bedrooms' => 'nullable|integer|min:1', // Assuming negative values are not allowed
                    'size' => 'nullable|string',
                    'facing' => 'nullable|string|in:north,south,east,west,northeast,northwest,southeast,southwest,other',
                    'age' => 'nullable|integer|min:1', // Assuming negative values are not allowed
                    'furnishing' => 'nullable|integer|min:1',
                    'tenants_type' => 'nullable|integer|min:1',
                    'id_proof' => 'nullable|mimes:jpeg,png,jpg,gif,svg,pdf|min:3|max:20480',
                    'other_property_commercial' => 'nullable'
                ]);
            }
        } catch (ValidationException $e) {
            $errors = $e->validator->errors()->all();

            throw new HttpResponseException(response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => $errors
            ], 400));
        }

        if ($request->file('id_proof')) {
            $image = $request->file('id_proof');
            $filename = time() . '.' . $image->getClientOriginalExtension();
            $destinationPath = public_path('Addproperty-Idproof/' . date("Y") . '/' . date("m"));
            $image->move($destinationPath, $filename);
            $file_path =   env('MAIN_URL') . 'Addproperty-Idproof/' . date("Y") . '/' . date("m") . '/' . $filename;
        } else {
            $file_path = null;
        }

        if ($request->property_id) {
            WhoweProperty::where('id', $request->property_id)->update($validatedData);
            $property = WhoweProperty::find($request->property_id); // Retrieve the updated property object
        } else {
            if ($request->category == "PG") {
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
                    'preferred_gender' => $prefferedgender->name,
                    'community' => $request->community,
                ]);
            } else {
                $property = WhoweProperty::create($validatedData);
            }
        }

        if ($property) {
            $currentDraftStep = $property->draftstep;
            $newDraftStep = $currentDraftStep + 1;
            if ($request->resubmit === "resubmitted") {
                $property->draftstep = 5;
            } else {
                $property->draftstep = 1;
            }
            $property->id_proof =  $file_path;
            $property->status = 3;   /// ========*********  change the media api satus to go live 1439
            $property->is_active = 2;
            $property->save();
        }

        // Return a JSON response with the newly created property
        return response()->json([
            'status' => 'success',
            'statuscode' => 200,
            'message' => 'Property added successfully',
            'data' => ['property_id' => $property->id]
        ], 200);
    }

    public function addPropertyLocation(Request $request)
    {
        try {
            // Validate the incoming request data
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
                'latitude' => 'nullable|numeric|between:-180,180',
                'longitude' => 'nullable|numeric|between:-180,180',
            ]);

            // Find the property by ID
            $property = WhoweProperty::findOrFail($request->property_id);

            // Ensure that the property belongs to the authenticated user
            if ($property->user_id !== auth()->id()) {
                return response()->json([
                    'status' => 'error',
                    'statuscode' => 403,
                    'message' => 'Unauthorized access to property location',
                ], 403);
            }

            // Find the property location by property_id
            $propertyLocation = WhowePropertyLocation::where('property_id', $request->property_id)->first();

            // If property location doesn't exist, create a new one
            if (!$propertyLocation) {
                $propertyLocation = new WhowePropertyLocation();
                $propertyLocation->property_id = $request->property_id;
            }

            // Populate the property location instance with request data
            $propertyLocation->fill($request->all());

            // Save the property location data
            $propertyLocation->save();
            // Update the draft step in the property table
            $property = WhoweProperty::find($request->property_id);

            if ($property) {
                // Retrieve the current draftstep value
                $currentDraftStep = $property->draftstep;

                // Increment the draftstep value by 1
                $newDraftStep = $currentDraftStep + 1;

                // Assign the new draftstep value
                // $property->draftstep = 2;
                if ($request->resubmit === "resubmitted") {
                    $property->draftstep = 5;
                } else {
                    $property->draftstep = 2;
                }

                // Save the changes to the property table
                $property->save();
            }

            // Return a JSON response indicating success
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => $propertyLocation->wasRecentlyCreated ? 'Property address added successfully' : 'Property address updated successfully',
                'data' => ['property_id' => $propertyLocation->property_id]
            ], 200);
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => $e->getMessage()

            ], 400);
        }
    }

    public function addPropertyRent(Request $request)
    {
        try {
            // Check if the user is authenticated
            if (!$request->user()) {
                throw new AuthenticationException();
            }

            // Validate the incoming request data for both rent details and amenities
            $validator = Validator::make($request->all(), [
                'property_id' => 'required|exists:whowe_properties,id',
                'expected_rent' => 'nullable|numeric|min:0',
                'expected_deposit' => 'nullable|numeric|min:0',
                'maintenance' => 'nullable|numeric|min:0',
                'community' => 'nullable|string|max:255',
                'availability' => 'nullable|numeric',
                'amenities' => 'nullable|array',
                'amenities.*' => 'nullable|boolean',
                'pg_beds' => 'nullable|string|max:255',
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

            // If validation fails, throw a ValidationException
            if ($validator->fails()) {
                throw new ValidationException($validator);
            }

            // Get validated data
            $validatedData = $validator->validated();
            // Get the property ID from the request
            $propertyId = $request->input('property_id');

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

            // Ensure that the property belongs to the authenticated user
            if ($property->user_id !== auth()->id()) {
                return response()->json([
                    'status' => 'error',
                    'statuscode' => 403,
                    'message' => 'Unauthorized access to property rent details',
                ], 403);
            }

            // Update the property with the additional fields
            if (!empty($request->pg_rent)) {
                $property->update([
                    'pg_rent' => implode(',', $request->pg_rent),
                    'room_category' => implode(',', $request->room_category),
                    'food_provided' => implode(',', $request->food_provided),
                    'bedrooms' => $request->beds,
                    'pg_deposit' => implode(',', $request->pg_expected_deposit),
                    'pg_bedrooms' => $request->pg_beds,
                    'food_category' => $request->food_category
                ]);

                $filteredAmenities = array_keys(array_filter($request->amenities, function ($value) {
                    return $value === true;
                }));

                $amenities = WhoweAmenity::whereIn('id', $filteredAmenities)->get();

                foreach ($request->pg_rent as $key => $rent) {
                    // Split the rent (e.g., "5000-single") into rent amount and room type
                    [$rentAmount, $roomType] = explode('-', $rent);

                    // Check if a record already exists for this property and room type
                    $existingPgRent = PgRent::where('property_id', $request->property_id)
                        ->where('room_type', $roomType)
                        ->first();

                    // If a record exists, update it. Otherwise, create a new one.
                    if ($existingPgRent) {
                        $existingPgRent->update([
                            'pg_rent' => (int) $rentAmount,
                            'pg_deposit' => $request->pg_expected_deposit[$key] ?? null,
                            'food_provided' => implode(',', $request->food_provided),
                            'amenity_id' => implode(',', $filteredAmenities),
                            'amenity_name' => implode(',', $amenities->pluck('name')->toArray()),
                            'pg_bedrooms' => $request->pg_beds,
                            'food_category' => $request->food_category
                        ]);
                    } else {
                        PgRent::create([
                            'property_id' => $request->property_id,
                            'pg_rent' => (int) $rentAmount,
                            'pg_deposit' => $request->pg_expected_deposit[$key] ?? null,
                            'preferred_gender' => $property->preferred_gender,
                            'room_type' => $roomType,
                            'availability_status' => 0,
                            'food_provided' => implode(',', $request->food_provided),
                            'amenity_id' => implode(',', $filteredAmenities),
                            'amenity_name' => implode(',', $amenities->pluck('name')->toArray()),
                            'pg_bedrooms' => $request->pg_beds,
                            'food_category' => $request->food_category
                        ]);
                    }
                }
            } else {
                $property->update($validatedData);
            }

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
                        ]);
                    }
                }
            }

            // Update the draftstep value of the property
            if ($property) {
                if ($request->resubmit === "resubmitted") {
                    $property->draftstep = 5;
                } else {
                    $property->draftstep = 3;
                }
                // Save the changes to the property table
                $property->save();
            }

            // Return a success response
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Property rent details and amenities added successfully',
                'data' => ['property_id' => $property->id]
            ], 200);
        } catch (ValidationException $e) {
            $errors = $e->validator->errors()->all();
            return response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => $errors
            ], 400);
        } catch (\Exception $e) {
            // Handle any other exceptions
            return response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function addPropertyMedia(Request $request)
    {
        try {
            // Check if the user is authenticated
            if (!$request->user()) {
                throw new AuthenticationException();
            }

            // Validate the request data
            $validatedData = $request->validate([
                'property_id' => 'required|exists:whowe_properties,id',
                'file_path.*' => 'nullable|file|mimes:jpeg,png,jpg,gif,mp4|min:3|max:20480', // Assuming max file size is 20MB
                '360_filepath.*' => 'nullable|file|mimes:jpeg,png,jpg,gif,mp4|min:3|max:40480',
            ]);

            // Find the property by property_id
            $property = WhoweProperty::findOrFail($validatedData['property_id']);

            // Ensure that the property belongs to the authenticated user
            if ($property->user_id !== auth()->id()) {
                return response()->json([
                    'status' => 'error',
                    'statuscode' => 403,
                    'message' => 'Unauthorized access to property media',
                ], 403);
            }

            // Handle the file upload and storage
            $mediaEntries = [];

            // Handle file_path uploads
            if ($request->hasFile('file_path')) {
                foreach ($request->file('file_path') as $key => $file) {
                    $fileName = time() . '_' . $key . '.' . $file->getClientOriginalExtension();
                    $file->move(public_path('property_media'), $fileName);
                    $mediaEntries[] = [
                        'property_id' => $property->id,
                        'file_path' => env('MAIN_URL') . 'property_media/' . $fileName,
                        '360_filepath' => null,
                    ];
                }
            }

            // Handle 360_filepath uploads
            if ($request->hasFile('360_filepath')) {
                foreach ($request->file('360_filepath') as $key => $file) {
                    $fileName = time() . '_360_' . $key . '.' . $file->getClientOriginalExtension();
                    $file->move(public_path('property_media'), $fileName);

                    // Try to find an existing entry with null 360_filepath
                    $found = false;
                    foreach ($mediaEntries as &$entry) {
                        if ($entry['360_filepath'] === null) {
                            $entry['360_filepath'] = env('MAIN_URL') . 'property_media/' . $fileName;
                            $found = true;
                            break;
                        }
                    }

                    // If not found, create a new entry
                    if (!$found) {
                        $mediaEntries[] = [
                            'property_id' => $property->id,
                            'file_path' => null,
                            '360_filepath' => env('MAIN_URL') . 'property_media/' . $fileName,
                        ];
                    }
                }
            }

            // Update or insert media entries
            if ($request->input('resubmit') === "resubmitted") {
                WhowePropertyMedia::where('property_id', $request->property_id)->delete();
                WhowePropertyMedia::insert($mediaEntries);
            } else {
                WhowePropertyMedia::insert($mediaEntries);
            }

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

            // Fetch additional property details for response
            $propertyLocation = WhowePropertyLocation::where('property_id', $property->id)->first();
            $propertyAmenities = WhowePropertyAmenity::where('property_id', $property->id)->get();
            $propertyMedia = WhowePropertyMedia::where('property_id', $property->id)->get();

            // Update whoweLog if exists
            $whowelog = whoweLog::where('title', 'Property Rejected')
                ->orWhere('title', 'Property Query')
                ->where('property_id', $property->id)
                ->latest()
                ->first();

            if ($whowelog) {
                $whowelog->update([
                    'answer' => $request->commands,
                ]);
            }

            // Return success response with property details
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Images uploaded successfully',
                'data' => [
                    'propertydetails' => [
                        'property' => $property,
                        'locationdetails' => $propertyLocation,
                        'amenitydetails' => $propertyAmenities,
                        'mediadetails' => $propertyMedia,
                    ],
                ],
            ], 200);
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json([
                'status' => 'error',
                'statuscode' => 500,
                'message' => $e->getMessage(),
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
                'media' => function ($query) {
                    $query->whereNotNull('file_path')->orWhereNotNull('360_filepath');
                },
                'ratings' => function ($query) {
                    $query->where('role', 1)
                        ->orderByDesc('reviews')
                        ->with('tenant');
                },
                'addpropertyimage',
                'Image360' => function ($query) {
                    $query->whereNotNull('360_filepath');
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
                'media' => function ($query) {
                    $query->whereNotNull('file_path')->orWhereNotNull('360_filepath');
                },
                'ratings' => function ($query) {
                    $query->where('role', 1)->orderByDesc('reviews')->with('tenant');
                },
                'addpropertyimage',
                'Image360' => function ($query) {
                    $query->whereNotNull('360_filepath');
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
            $query->whereNotNull('file_path')->orWhereNotNull('360_filepath');
        },
        'ratings' => function ($query) {
            $query->where('role', 1)
                ->orderByDesc('reviews')
                ->with('tenant');
        },
        'addpropertyimage',
        'Image360' => function ($query) {
            $query->whereNotNull('360_filepath');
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

    /**
     * Update the specified resource in storage.
     */

    public function checkRoomCount($property_id) {
    $property = DB::table('whowe_properties')
        ->where('id', $property_id)
        ->first();

    $pg_properties = DB::table('pg_property')
        ->where('property_id', $property_id)
        ->get();

    // Check each PG property's bedroom count
    foreach ($pg_properties as $pg_property) {
        if ($pg_property->pg_bedrooms >= 5) {
            return [
                'roomCountCheck' => false
            ];
        }
    }

    return [
        'roomCountCheck' => true
    ];
}
 
     public function update(Request $request, string $id)
{
    // Find the property by ID with its related data
    $property = WhoweProperty::with('location', 'amenities', 'media')->find($id);

    if (!$property) {
        return response()->json(['error' => 'Property not found.'], 404);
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
       $roomCountCheck = $this->checkRoomCount($property->id);
              // Add check for room count before making property live
    if (!$roomCountCheck['roomCountCheck']) {
        // return back()->with('error', 'Property cannot be made live as it has rooms with 5 or more bedrooms. Please Upgrade to add more listings');
     return response()->json([
            'message' => 'Property cannot be made live as it has rooms with 5 or more bedrooms. Please Upgrade to add more listings',
             'type' => 'razorpay',
               'status' => 200
    ]);
        }
    
    // Check if user has reached the limit
    if ($liveLimit >= $totalAllowedPost) {
        return response()->json([
            'message' => $isFreePlan 
                ? 'You’ve reached your property posting limit. Upgrade to add more listings.' 
                : 'You’ve reached your property posting limit. Upgrade to add more listings',
                  'type' => 'add-on',
                  'status' => 200
        ]);
    }
   

    // Update the property status to "Live" (status=5)
    $property->is_active = 2; // Assuming 2 means "Active"
    $property->status = 5;    // Assuming 5 means "Live"
    $property->updated_at = now(); 
    $property->save();

    return response()->json([
        'status' => 'success',
        'message' => 'Your property is live now!',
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
        $property = WhoweProperty::find($id);

        if (!$property) {
            return response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => "Property Not Found"
            ], 400);
        }
        // Check if the authenticated user is the owner of the property
        if ($property->user_id !== Auth::id()) {
            return response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => "Unauthorized"
            ], 400);
        }
        // Archive the property instead of deleting it
        $property->archive();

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


    public function AddPropertiesImage(Request $request)
    {
        try {
            $file_paths = [];

            if ($request->hasFile('property_images')) {
                $images = $request->file('property_images');

                foreach ($images as $image) {
                    $filename = time() . uniqid() . '.' . $image->getClientOriginalExtension();
                    $destinationPath = public_path('Addproperty-Idproof/' . date("Y") . '/' . date("m"));
                    $image->move($destinationPath, $filename);
                    $file_paths[] = env('MAIN_URL') . 'Addproperty-Idproof/' . date("Y") . '/' . date("m") . '/' . $filename;
                }
            }

            // Check if $file_paths is not empty before proceeding
            if (!empty($file_paths)) {
                if ($request->resubmit === "resubmitted") {
                    WhowePropertyimage::where('property_id', $request->property_id)->delete();
                    foreach ($file_paths as $path) {
                        $Addproperty = new WhowePropertyimage();
                        $Addproperty->property_id = $request->property_id;
                        $Addproperty->image = $path;
                        $Addproperty->save();
                    }
                } else {
                    foreach ($file_paths as $path) {
                        $Addproperty = new WhowePropertyimage();
                        $Addproperty->property_id = $request->property_id;
                        $Addproperty->image = $path;
                        $Addproperty->save();
                    }
                }

                // Update the property's disabled_person field
                $property = WhoweProperty::where('id', $request->property_id);

                if (!$property) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Property not found',
                    ], 404);
                }

                if ($request->resubmit === "resubmitted") {
                    $property->update([
                        'disabled_person' => "true",
                        'draftstep' => 5,
                    ]);
                } else {
                    $property->update([
                        'disabled_person' => "true",
                        'draftstep' => 4,
                    ]);
                }
                // $property->update([
                //     'disabled_person' => "true",
                //     'draftstep' => 4,
                // ]);

                return response()->json([
                    'status' => 'success',
                    'statuscode' => 200,
                    'message' => 'Property Image Upload Successfully',
                    'AddPropertyImages' => $file_paths,
                ]);
            } else {
                return response()->json([
                    'status' => 'error',
                    'statuscode' => 400,
                    'message' => 'No property images uploaded',
                ], 400);
            }
        } catch (ValidationException $e) {
            $errors = $e->validator->errors()->all();

            throw new HttpResponseException(response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => $errors
            ], 400));
        }
    }


    public function RememberDetails(Request $request)
    {
        try {
            $properties = WhoweProperty::select('id', 'user_id', 'property_name', 'created_at')
                ->where('user_id', Auth::user()->id)
                ->where('remember_property', 'archive')
                ->with(['location' => function ($query) {
                    $query->select('*');
                }])
                ->latest()
                ->take(3)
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
