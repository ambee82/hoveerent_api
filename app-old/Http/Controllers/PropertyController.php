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
use Illuminate\Support\Facades\Http;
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
    /**
     * Display a listing of the resource.
     */

    // public function index(Request $request)
    // {
    //     // Retrieve properties belonging to the authenticated user
    //     $homeProperties = WhoweProperty::where('user_id', auth()->id())
    //         ->where('category', 'Home')
    //         ->where('is_active', '<>', WhoweProperty::ARCHIVED)
    //         ->with(['location', 'media', 'amenities', 'addpropertyimage'])
    //         ->latest()
    //         ->get()
    //         ->map(function ($property) {
    //             $totalRatings = $property->ratings->count();
    //             $overallRating = $totalRatings > 0 ? round($property->ratings->avg('rating'), 1) : 0;
    //             $userCount = $property->ratings->pluck('tenant_id')->unique()->count();

    //             // Check if the property is enrolled
    //             $isEnrolled = WhoweEnrollment::where('property_id', $property->id)
    //                 ->where('status', 2)
    //                 ->exists();

    //             $property->overall_rating = (string)$overallRating;
    //             $property->user_count = $userCount;
    //             $property->isEnrolled = $isEnrolled;
    //             unset($property->ratings); // Remove the ratings array

    //             return $property;
    //         });

    //     $commercialProperties = WhoweProperty::where('user_id', auth()->id())
    //         ->where('category', 'Commercial')
    //         ->where('is_active', '<>', WhoweProperty::ARCHIVED)
    //         ->with(['location', 'media', 'amenities', 'addpropertyimage'])
    //         ->latest()
    //         ->get()
    //         ->map(function ($property) {
    //             $totalRatings = $property->ratings->count();
    //             $overallRating = $totalRatings > 0 ? round($property->ratings->avg('rating'), 1) : 0;
    //             $userCount = $property->ratings->pluck('tenant_id')->unique()->count();
    //             // Check if the property is enrolled
    //             $isEnrolled = WhoweEnrollment::where('property_id', $property->id)
    //                 ->where('status', 2)
    //                 ->exists();


    //             $property->isEnrolled = $isEnrolled;
    //             $property->overall_rating = (string) $overallRating;
    //             $property->user_count = $userCount;

    //             unset($property->ratings); // Remove the ratings array

    //             return $property;
    //         });


    //     // Return the properties as JSON response
    //     return response()->json([
    //         'home' => $homeProperties,
    //         'commercial' => $commercialProperties,
    //     ]);
    // }


    public function index(Request $request)
    {
        // Determine the role of the authenticated user
        $role = auth()->user()->role == 1 ? 1 : 2;

        // Retrieve properties belonging to the authenticated user for 'Home' category
        $homeProperties = WhoweProperty::where('user_id', auth()->id())
            ->where('category', 'Home')
            ->where('is_active', '<>', WhoweProperty::ARCHIVED)
            ->with(['location', 'media', 'amenities', 'addpropertyimage', 'ratings', 'adminquery', 'propertyTypes']) // Include ratings in eager loading
            ->latest()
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
            ->latest()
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
                'updated_at'
            )
            ->where('category', 'PG')
            ->where('is_active', '<>', WhoweProperty::ARCHIVED)
            ->with(['location', 'media', 'addpropertyimage', 'ratings', 'adminquery', 'propertyTypes']) // Include ratings in eager loading
            ->latest()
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
            $prop->preferred_gender = $prop->preferred_gender == "Both" ? 'Boys,Girls' : $prop->preferred_gender;
            $prop->food_category = $prop->food_category == "Both" ? 'Veg,Non-Veg' : $prop->food_category;
        }
        // Return the properties as a JSON response
        return response()->json([
            'home' => $homeProperties,
            'commercial' => $commercialProperties,
            'PG' => $pgProperties,
        ]);
    }




    // public function guestsearch(Request $request)
    // {
    //     // Retrieve search parameters from the request
    //     $localities = $request->input('locality', []);
    //     $propertyType = $request->input('property_type');
    //     $bedrooms = $request->input('bedrooms');
    //     $tenantsType = $request->input('tenants_type');
    //     $minRent = $request->input('min_rent');
    //     $maxRent = $request->input('max_rent');
    //     $availability = $request->input('availability');
    //     $furnishing = $request->input('furnishing');
    //     $categories = $request->input('category');
    //     $disabledperson = $request->input('displed_person');
    //     $rating = $request->input('rating');
        
    //     $propertyName = $request->input('property_name');
    //     //=================== PAYING GUEST SEARCH FILED =======================//
    //     $roomcategory = $request->input('room_category', []);
    //     $preferredgender = $request->input('preferred_gender');
    //     $foodprovided = $request->input('food_provided');
    //     $minpgRent = $request->input('min_pg_rent');
    //     $maxpgRent = $request->input('max_pg_rent');
    //     $foodcategory = $request->input('food_category');
    //     //======================================================================//
    //     // dd($rating);die;
    //     // Start with base query
    //     $query = WhoweProperty::query();

    //     $query = $query->with(['location', 'media', 'amenities' => function ($query) {
    //         $query->where('is_selected', '=', 1);
    //     }]);
    //     $query->where('is_active', 2);

    //     // if (!empty($localities)) {
    //     //     // Use whereHas to filter properties based on related location's city
    //     //     $query->whereHas('location', function ($query) use ($localities) {
    //     //         $query->whereIn('area', $localities);
    //     //     });
    //     // }
    //     // if (!empty($localities)) {
    //     //     // Filter the query based on location attributes
    //     //     $query->whereHas('location', function ($query) use ($localities) {
    //     //         $query->where(function ($q) use ($localities) {
    //     //             $q->whereIn('area', $localities)
    //     //                 ->orWhere('city', $localities)
    //     //                 ->orWhere('pincode', $localities);
    //     //         });
    //     //     });
    //     // }
        
    //      if (!empty($localities)) {
    //         // Ensure $localities is always treated as an array
    //         $localitiesArray = is_array($localities) ? $localities : [$localities];
        
    //         // Separate city and property name from the array (you can adjust based on your logic)
    //         $cities = [];
    //         $propertyNames = [];
        
    //         // Loop through the localities and separate them
    //         foreach ($localitiesArray as $locality) {
    //             // Here, you can implement more complex logic to differentiate between city and property name
    //             // Example: if the locality matches a known city name or pattern, classify it as a city
    //             if (in_array($locality, ['Chennai', 'Bangalore', 'Mumbai'])) { // Example cities
    //                 $cities[] = $locality;
    //             } else {
    //                 $propertyNames[] = $locality;
    //             }
    //         }
        
    //         // Filter the query based on location attributes and property name
    //         $query->whereHas('location', function ($query) use ($cities, $propertyNames) {
    //             // If there are cities, apply the city filters (city, area, pincode)
    //             if (!empty($cities)) {
    //                 $query->where(function ($q) use ($cities) {
    //                     foreach ($cities as $city) {
    //                         $q->orWhere('city', 'like', '%' . $city . '%')
    //                           ->orWhere('area', 'like', '%' . $city . '%')
    //                           ->orWhere('pincode', 'like', '%' . $city . '%');
    //                     }
    //                 });
    //             }
        
    //             // If there are property names, apply the property name filter
    //             if (!empty($propertyNames)) {
    //                 $query->where(function ($q) use ($propertyNames) {
    //                     foreach ($propertyNames as $propertyName) {
    //                         $q->orWhere('property_name', 'like', '%' . $propertyName . '%');
    //                     }
    //                 });
    //             }
    //         });
    //     }
    //     if (!empty($propertyType)) {
    //         $query->where('whowe_properties.property_type', $propertyType);
    //     }
    //     if (!empty($bedrooms)) {
    //         $query->where('whowe_properties.bedrooms', '=', $bedrooms);
    //     }
    //     if (!empty($tenantsType)) {
    //         $query->where('whowe_properties.tenants_type', $tenantsType);
    //     }
    //     // if (!empty($minRent) && !empty($maxRent)) {
    //     //     //      $query->whereRaw('CAST(whowe_properties.expected_rent AS DECIMAL(10, 2)) BETWEEN ? AND ?', [$minRent, $maxRent]);
    //     // } elseif (!empty($minRent)) {
    //     //     //    $query->whereRaw('CAST(whowe_properties.expected_rent AS DECIMAL(10, 2)) >= ?', [$minRent]);
    //     // } elseif (!empty($maxRent)) {
    //     //     //   $query->whereRaw('CAST(whowe_properties.expected_rent AS DECIMAL(10, 2)) <= ?', [$maxRent]);
    //     // }

    //     if (!empty($minRent) && !empty($maxRent)) {
    //         $query->whereRaw('CAST(expected_rent AS DECIMAL(10, 2)) BETWEEN ? AND ?', [$minRent, $maxRent]);
    //     } elseif (!empty($minRent)) {
    //         $query->whereRaw('CAST(expected_rent AS DECIMAL(10, 2)) >= ?', [$minRent]);
    //     } elseif (!empty($maxRent)) {
    //         $query->whereRaw('CAST(expected_rent AS DECIMAL(10, 2)) <= ?', [$maxRent]);
    //     }
    //     if (!empty($availability)) {
    //         $query->whereHas('availabilities', function ($query) use ($availability) {
    //             $query->where('id', '=', $availability);
    //         });
    //     }
    //     if (!empty($furnishing)) {
    //         $query->whereHas('furnish', function ($query) use ($furnishing) {
    //             $query->where('id', '=', $furnishing);
    //         });
    //     }
    //     if (!empty($categories)) {
    //         $query->whereHas('propertyType', function ($query) use ($categories) {
    //             $query->where('category', $categories);
    //         });
    //     }
    //     if (!empty($disabledperson)) {
    //         $query->where('disabled_person', $disabledperson);
    //     }
    //     if (!empty($rating)) {
    //         $query->whereHas('ratings', function ($query) use ($rating) {
    //             $query->havingRaw('AVG(whowe_rating.rating) >= ?', [$rating]);
    //         });
    //     }
        
    //      if ($propertyName) {
    //                 $query->where('property_name', 'like', '%' . $propertyName . '%');
    //             }



    //     //=================== PAYING GUEST SEARCH FILED ========================= //
    //     if (!empty($roomcategory)) {
    //         $query->where(function ($query) use ($roomcategory) {
    //             foreach ($roomcategory as $category) {
    //                 $query->orWhere('room_category', 'LIKE', '%' . $category . '%');
    //             }
    //         });
    //     }
    //     if (!empty($preferredgender)) {
    //         $query->where('preferred_gender', $preferredgender);
    //     }
    //     if (!empty($foodcategory)) {
    //         $query->where('food_category', $foodcategory);
    //     }
    //     if ($foodprovided === "Yes") {
    //         $query->where('food_provided', '!=', null);
    //     }

    //     if (!empty($minpgRent) && !empty($maxpgRent)) {
    //         $price_pgs =  PgRent::whereBetween('pg_rent', [(int) $minpgRent, (int) $maxpgRent])->groupBy('property_id')->pluck('property_id');
    //         $query->whereIn('id', $price_pgs);
    //     } elseif (!empty($minpgRent)) {
    //         $price_pgs =  PgRent::where('pg_rent', '>=', (int)$minpgRent)->groupBy('property_id')->pluck('property_id');
    //         $query->whereIn('id', $price_pgs);
    //     } elseif (!empty($maxpgRent)) {
    //         $price_pgs =  PgRent::where('pg_rent', '<=', (int)$maxpgRent)->groupBy('property_id')->pluck('property_id');
    //         $query->whereIn('id', $price_pgs);
    //     }
    //     //===========================================================================//

    //     // Execute the query and retrieve results
    //     $properties = $query->get();



    //     foreach ($properties as &$prop) {
    //         $prop->is_favorite = 0;

    //         $prop->room_category = !empty($prop->room_category) ? explode(',', $prop->room_category) : [];
    //         // $prop->pg_rent = !empty($prop->pg_rent) ? explode(',', $prop->pg_rent) : [];

    //         $prop->pg_rent = !empty($prop->pg_rent) ? array_map(function ($rent) {
    //             $parts = explode('-', $rent);
    //             //return trim(str_replace('₹', '', $parts[0])) . '(' . $parts[1] . ')';
    //             return trim(str_replace('₹', '', $parts[0]));
    //         }, explode(',', $prop->pg_rent)) : [];

    //         $prop->food_provided = !empty($prop->food_provided) ? explode(',', $prop->food_provided) : [];

    //         $prop->pg_deposit = !empty($prop->pg_deposit) ? explode(',', $prop->pg_deposit) : [];

    //         $prop->preferred_gender = $prop->preferred_gender === "Both" ? 'Boys,Girls' : $prop->preferred_gender;
    //         $prop->food_category = $prop->food_category == "Both" ? 'Veg,Non-Veg' : $prop->food_category;
    //     }
    //     // Return the filtered properties as JSON response
    //     return response()->json([
    //         'status' => 'success',
    //         'statuscode' => 200,
    //         'message' => 'Property retrieved successfully',
    //         'data' =>  $properties,
    //     ], 200);
    // }

 public function guestsearch(Request $request)
    {
        // Retrieve search parameters from the request
        $localities = $request->input('locality', []);
        $propertyType = $request->input('property_type');
        $bedrooms = $request->input('bedrooms');
        $tenantsType = $request->input('tenants_type');
        $minRent = $request->input('min_rent');
        $maxRent = $request->input('max_rent');
        $availability = $request->input('availability');
        $furnishing = $request->input('furnishing');
        $categories = $request->input('category');
        $disabledperson = $request->input('displed_person');
        $rating = $request->input('rating');
        
        $propertyName = $request->input('property_name');
        //=================== PAYING GUEST SEARCH FILED =======================//
        $roomcategory = $request->input('room_category', []);
        $preferredgender = $request->input('preferred_gender');
        $foodprovided = $request->input('food_provided');
        $minpgRent = $request->input('min_pg_rent');
        $maxpgRent = $request->input('max_pg_rent');
        $foodcategory = $request->input('food_category');
        //======================================================================//
        // dd($rating);die;
        // Start with base query
          $homesuccession = false;    
        $Commercialsuccession = false;  
        $PGsuccession = false;
        $query = WhoweProperty::query();

        $query = $query->with(['location', 'media', 'amenities' => function ($query) {
            $query->where('is_selected', '=', 1);
        }]);
        $query->where('is_active', 2);

        // if (!empty($localities)) {
        //     // Use whereHas to filter properties based on related location's city
        //     $query->whereHas('location', function ($query) use ($localities) {
        //         $query->whereIn('area', $localities);
        //     });
        // }
        if (!empty($localities)) {
            // Filter the query based on location attributes
            $query->whereHas('location', function ($query) use ($localities) {
                $query->where(function ($q) use ($localities) {
                    $q->whereIn('area', $localities)
                        ->orWhere('city', $localities)
                        ->orWhere('pincode', $localities);
                });
            });
        }
        
        //  if (!empty($localities)) {
        //     // Ensure $localities is always treated as an array
        //     $localitiesArray = is_array($localities) ? $localities : [$localities];
        
        //     // Separate city and property name from the array (you can adjust based on your logic)
        //     $cities = [];
        //     $propertyNames = [];
        
        //     // Loop through the localities and separate them
        //     foreach ($localitiesArray as $locality) {
        //         // Here, you can implement more complex logic to differentiate between city and property name
        //         // Example: if the locality matches a known city name or pattern, classify it as a city
        //         if (in_array($locality, ['Chennai', 'Bangalore', 'Mumbai'])) { // Example cities
        //             $cities[] = $locality;
        //         } else {
        //             $propertyNames[] = $locality;
        //         }
        //     }
        
        //     // Filter the query based on location attributes and property name
        //     $query->whereHas('location', function ($query) use ($cities, $propertyNames) {
        //         // If there are cities, apply the city filters (city, area, pincode)
        //         if (!empty($cities)) {
        //             $query->where(function ($q) use ($cities) {
        //                 foreach ($cities as $city) {
        //                     $q->orWhere('city', 'like', '%' . $city . '%')
        //                       ->orWhere('area', 'like', '%' . $city . '%')
        //                       ->orWhere('pincode', 'like', '%' . $city . '%');
        //                 }
        //             });
        //         }
        
        //         // If there are property names, apply the property name filter
        //         if (!empty($propertyNames)) {
        //             $query->where(function ($q) use ($propertyNames) {
        //                 foreach ($propertyNames as $propertyName) {
        //                     $q->orWhere('property_name', 'like', '%' . $propertyName . '%');
        //                 }
        //             });
        //         }
        //     });
        // }
        if (!empty($propertyType)) {
            $query->where('whowe_properties.property_type', $propertyType);
        }
        if (!empty($bedrooms)) {
            $query->where('whowe_properties.bedrooms', '=', $bedrooms);
        }
        if (!empty($tenantsType)) {
            $query->where('whowe_properties.tenants_type', $tenantsType);
        }
        // if (!empty($minRent) && !empty($maxRent)) {
        //     //      $query->whereRaw('CAST(whowe_properties.expected_rent AS DECIMAL(10, 2)) BETWEEN ? AND ?', [$minRent, $maxRent]);
        // } elseif (!empty($minRent)) {
        //     //    $query->whereRaw('CAST(whowe_properties.expected_rent AS DECIMAL(10, 2)) >= ?', [$minRent]);
        // } elseif (!empty($maxRent)) {
        //     //   $query->whereRaw('CAST(whowe_properties.expected_rent AS DECIMAL(10, 2)) <= ?', [$maxRent]);
        // }

        if (!empty($minRent) && !empty($maxRent)) {
            $query->whereRaw('CAST(expected_rent AS DECIMAL(10, 2)) BETWEEN ? AND ?', [$minRent, $maxRent]);
        } elseif (!empty($minRent)) {
            $query->whereRaw('CAST(expected_rent AS DECIMAL(10, 2)) >= ?', [$minRent]);
        } elseif (!empty($maxRent)) {
            $query->whereRaw('CAST(expected_rent AS DECIMAL(10, 2)) <= ?', [$maxRent]);
        }
        if (!empty($availability)) {
            $query->whereHas('availabilities', function ($query) use ($availability) {
                $query->where('id', '=', $availability);
            });
        }
        if (!empty($furnishing)) {
            $query->whereHas('furnish', function ($query) use ($furnishing) {
                $query->where('id', '=', $furnishing);
            });
        }
        if (!empty($categories)) {
            $query->whereHas('propertyType', function ($query) use ($categories) {
                // $query->where('category', $categories);
                $query->whereIn('category', ['Home', 'Commercial', 'PG']);
            });
        }
        if (!empty($disabledperson)) {
            $query->where('disabled_person', $disabledperson);
        }
        if (!empty($rating)) {
            $query->whereHas('ratings', function ($query) use ($rating) {
                $query->havingRaw('AVG(whowe_rating.rating) >= ?', [$rating]);
            });
        }
        
         if ($propertyName) {
                    $query->where('property_name', 'like', '%' . $propertyName . '%');
                }



        //=================== PAYING GUEST SEARCH FILED ========================= //
        if (!empty($roomcategory)) {
            $query->where(function ($query) use ($roomcategory) {
                foreach ($roomcategory as $category) {
                    $query->orWhere('room_category', 'LIKE', '%' . $category . '%');
                }
            });
        }
        if (!empty($preferredgender)) {
            $query->where('preferred_gender', $preferredgender);
        }
        if (!empty($foodcategory)) {
            $query->where('food_category', $foodcategory);
        }
        if ($foodprovided === "Yes") {
            $query->where('food_provided', '!=', null);
        }

        if (!empty($minpgRent) && !empty($maxpgRent)) {
            $price_pgs =  PgRent::whereBetween('pg_rent', [(int) $minpgRent, (int) $maxpgRent])->groupBy('property_id')->pluck('property_id');
            $query->whereIn('id', $price_pgs);
        } elseif (!empty($minpgRent)) {
            $price_pgs =  PgRent::where('pg_rent', '>=', (int)$minpgRent)->groupBy('property_id')->pluck('property_id');
            $query->whereIn('id', $price_pgs);
        } elseif (!empty($maxpgRent)) {
            $price_pgs =  PgRent::where('pg_rent', '<=', (int)$maxpgRent)->groupBy('property_id')->pluck('property_id');
            $query->whereIn('id', $price_pgs);
        }
        //===========================================================================//
        $results = $query->get();

        if ($results->isEmpty()) {
          
            $userCity = $request->city;
        
            $latitude = $request->input('latitude');
            $longitude = $request->input('longitude');
            $response = Http::get('https://maps.googleapis.com/maps/api/geocode/json', [
                'latlng' => $latitude . ',' . $longitude,
                'key' => env('GOOGLE_MAPS_API_KEY')  // Make sure your API key is in the .env file
            ]);
            if ($response->successful()) {
                $data = $response->json();
                $userCity = null;
                foreach ($data['results'] as $result) {
                    foreach ($result['address_components'] as $component) {
                        if (in_array('locality', $component['types'])) {
                            $userCity = $component['long_name'];
                            break 2;  // Exit both loops once the city is found
                        }
                    }
                }

                if ($userCity) {
                    $query->orWhere(function ($query) use ($userCity, $request) {
                        // First, check if the category is provided and apply the category filter
                        // if (!empty($request->category)) {
                        //     $query->where('category', '=', $request->category);
                        // }
            
                        // Apply location filter
                        $query->whereHas('location', function ($query) use ($userCity) {
                            $query->where('city', 'like', '%' . $userCity . '%');
                        });
                    });
            
                    $results = $query->get();
                    if(!empty($results)){
                        $query->whereIn('category', ['Home', 'Commercial', 'PG']);
                           if($request->category == 'Home'){
                                $homesuccession = true;
                           }elseif($request->category == 'Commercial'){
                                $Commercialsuccession = true;
                           }else{
                                $PGsuccession = true; 
                           }
                      }
                }
            }
            // Apply location filter if city is provided
           
        }
        // Execute the query and retrieve results
        $properties = $results;



        foreach ($properties as &$prop) {
            $prop->is_favorite = 0;

            $prop->room_category = !empty($prop->room_category) ? explode(',', $prop->room_category) : [];
            // $prop->pg_rent = !empty($prop->pg_rent) ? explode(',', $prop->pg_rent) : [];

            $prop->pg_rent = !empty($prop->pg_rent) ? array_map(function ($rent) {
                $parts = explode('-', $rent);
                //return trim(str_replace('₹', '', $parts[0])) . '(' . $parts[1] . ')';
                return trim(str_replace('₹', '', $parts[0]));
            }, explode(',', $prop->pg_rent)) : [];

            $prop->food_provided = !empty($prop->food_provided) ? explode(',', $prop->food_provided) : [];

            $prop->pg_deposit = !empty($prop->pg_deposit) ? explode(',', $prop->pg_deposit) : [];

            $prop->preferred_gender = $prop->preferred_gender === "Both" ? 'Boys,Girls' : $prop->preferred_gender;
            $prop->food_category = $prop->food_category == "Both" ? 'Veg,Non-Veg' : $prop->food_category;
        }
        // Return the filtered properties as JSON response
        return response()->json([
            'status' => 'success',
            'statuscode' => 200,
            'message' => 'Property retrieved successfully',
            'homesuggestion' => $homesuccession,
            'commercialsuggestion' => $Commercialsuccession,
            'pgsuggestion' => $PGsuccession,
            'data' =>  $properties,
        ], 200);
    }
    public function search(Request $request)
    {
        // Retrieve authenticated user ID
        $user = Auth::user();
        if ($user) {
            $authUserId = $user->id;
        }

        // Retrieve search parameters from the request
        $localities = $request->input('locality', []);
        $propertyType = $request->input('property_type');
        $bedrooms = $request->input('bedrooms');
        $tenantsType = $request->input('tenants_type');
        $minRent = $request->input('min_rent');
        $maxRent = $request->input('max_rent');
        $availability = $request->input('availability');
        $furnishing = $request->input('furnishing');
        $categories = $request->input('category');
        $disabledperson = $request->input('displed_person');
        $rating = $request->input('rating');


        $Facing = $request->input('facing');
        $propertyage = $request->input('propertyage');
        $amenities = $request->input('amenities', []);
        $community = $request->input('community');
        //=================== PAYING GUEST SEARCH FILED =======================//
        $roomcategory = $request->input('room_category', []);
        $preferredgender = $request->input('preferred_gender');
        $foodprovided = $request->input('food_provided');
        $minpgRent = $request->input('min_pg_rent');
        $maxpgRent = $request->input('max_pg_rent');
        $foodcategory = $request->input('food_category');
          $propertyName = $request->input('property_name');
        //======================================================================//
        // Parse and get the unit from the request
        $minSizeData = $request->input('min_squarefit');
        $maxSizeData = $request->input('max_squarefit');
        $minSize = $this->parseSize($minSizeData);
        $maxSize = $this->parseSize($maxSizeData);
        $requestedUnit = $minSize['unit'] ?? 'sqft'; // Default to 'sqft' if not specified

        // Convert min and max sizes to square feet for filtering
        $minSizeInSqft = $this->convertToSqft($minSize['value'], $requestedUnit);
        $maxSizeInSqft = $this->convertToSqft($maxSize['value'], $requestedUnit);
        $selectedAmenities = array_keys(array_filter($amenities, function ($value) {
            return $value === true;
        }));
        $homesuccession = false;    
        $Commercialsuccession = false;  
        $PGsuccession = false;

        if ($categories === "PG") {

            // Start with base query
            $query = WhoweProperty::query();
            $query->where('is_active', 2);
            $query->with([
                'location',
                'media',
                'amenities' => function ($query) use ($selectedAmenities) {
                    if (!empty($selectedAmenities)) {
                        $query->whereIn('amenity_id', $selectedAmenities);
                    }
                },
                'propertyVerifications' => function ($query) use ($authUserId) {
                    $query->where('user_id', $authUserId)->select('status', 'property_id', 'user_id', 'id');
                },
            ]);

            // Exclude properties owned by the authenticated user
            if (isset($authUserId)) {
                $query->where('user_id', '!=', $authUserId);

                // Exclude rejected properties for the authenticated user
                $query->whereDoesntHave('verifications', function ($query) use ($authUserId) {
                    $query->where('user_id', $authUserId)->where('status', 2); // Status 2 means rejected
                });
            }

            if (!empty($selectedAmenities)) {
                $query->whereHas('amenities', function ($query) use ($selectedAmenities) {
                    $query->whereIn('amenity_id', $selectedAmenities);
                });
            }

            if (!empty($localities)) {
                // Filter the query based on location attributes
                $query->whereHas('location', function ($query) use ($localities) {
                    $query->where(function ($q) use ($localities) {
                        $q->whereIn('area', $localities)
                            ->orWhere('city', $localities)
                            ->orWhere('pincode', $localities);
                    });
                });
            }

            // if (!empty($localities)) {
            //     // Ensure $localities is always treated as an array
            //     $localitiesArray = is_array($localities) ? $localities : [$localities];
            
            //     // Filter the query based on location attributes
            //     $query->whereHas('location', function ($query) use ($localitiesArray) {
            //         // Search for matches in property_name using each value in $localitiesArray
            //         $query->where(function ($q) use ($localitiesArray) {
            //             foreach ($localitiesArray as $locality) {
            //                 $q->orWhere('property_name', 'like', '%' . $locality . '%');
            //             }
            //         });
            
            //         // Search for matches in area, city, and pincode
            //         $query->where(function ($q) use ($localitiesArray) {
            //             $q->whereIn('area', $localitiesArray)
            //               ->orWhereIn('city', $localitiesArray)
            //               ->orWhereIn('pincode', $localitiesArray);
            //         });
            //     });
            // }


            if (!empty($propertyType)) {
                $query->where('property_type', $propertyType);
            }
            
            
            if ($propertyName) {
                $query->where('property_name', 'like', '%' . $propertyName . '%');
            }

            // Filter data based on the unit and range

            // Apply the filtering logic for min and max sizes
            if ($minSizeData !== null) {
                $query->whereRaw("SUBSTRING_INDEX(size, ' ', -1) = ?", [$requestedUnit]);
                $query->whereRaw("CONVERT(SUBSTRING_INDEX(size, ' ', 1), UNSIGNED) >= ?", [$minSizeData]);
            }

            if ($maxSizeData !== null) {
                $query->whereRaw("SUBSTRING_INDEX(size, ' ', -1) = ?", [$requestedUnit]);
                $query->whereRaw("CONVERT(SUBSTRING_INDEX(size, ' ', 1), UNSIGNED) <= ?", [$maxSizeData]);
            }


            if (!empty($Facing)) {
                $query->where('facing', $Facing);
            }

    
         if (!empty($categories)) {
                $categories = ['Home', 'Commercial', 'PG'];
                  $query->where('category', $categories);
                // $query->whereHas('propertyType', function ($query) use ($categories) {
                //     // $query->where('category', $categories);
                //     $query->whereIn('category', ['Home', 'Commercial', 'PG']);
                // });
            }
            
         if (empty($categories)) {
                $categories = ['Home', 'Commercial', 'PG'];
                  $query->where('category', $categories);
                // $query->whereHas('propertyType', function ($query) use ($categories) {
                //     // $query->where('category', $categories);
                //     $query->whereIn('category', ['Home', 'Commercial', 'PG']);
                // });
            }
            
            if (!empty($propertyage)) {
                $query->where('age', $propertyage);
            }

            if (!empty($community)) {
                $query->where('community', $community);
            }

            if (!empty($bedrooms)) {
                $query->where('bedrooms', '=', $bedrooms);
            }

            if (!empty($tenantsType)) {
                if ($tenantsType === "4") {
                    $query->where(function ($q) {
                        $q->whereIn('tenants_type', [1, 2, 3])
                            ->orWhereNull('tenants_type'); // Explicitly check for null
                    });
                } else {
                    $query->where('tenants_type', $tenantsType);
                }
            }

        
            if (!empty($availability)) {
                $query->whereHas('availabilities', function ($query) use ($availability) {
                    $query->where('id', '=', $availability);
                });
            }

            if (!empty($furnishing)) {
                $query->whereHas('furnish', function ($query) use ($furnishing) {
                    $query->where('id', '=', $furnishing);
                });
            }

        

            if (!empty($disabledperson)) {
                $query->where('disabled_person', $disabledperson);
            }
            if (!empty($rating)) {
                $query->whereHas('ratings', function ($query) use ($rating) {
                    $query->havingRaw('AVG(whowe_rating.rating) >= ?', [$rating]);
                });
            }

            //=================== PAYING GUEST SEARCH FILED ========================= //
            if (!empty($roomcategory)) {
                $query->where(function ($query) use ($roomcategory) {
                    foreach ($roomcategory as $category) {
                        $query->orWhere('room_category', 'LIKE', '%' . $category . '%');
                    }
                });
            }
            if (!empty($preferredgender)) {
                $query->where('preferred_gender', $preferredgender);
            }
            if (!empty($foodcategory)) {
                $query->where('food_category', $foodcategory);
            }
            if ($foodprovided === "Yes") {
                $query->where('food_provided', '!=', null);
            }



            if (!empty($minpgRent) && !empty($maxpgRent)) {
                $price_pgs =  PgRent::whereBetween('pg_rent', [(int) $minpgRent, (int) $maxpgRent])->groupBy('property_id')->pluck('property_id');
                $query->whereIn('id', $price_pgs);
            } elseif (!empty($minpgRent)) {
                $price_pgs =  PgRent::where('pg_rent', '>=', (int)$minpgRent)->groupBy('property_id')->pluck('property_id');
                $query->whereIn('id', $price_pgs);
            } elseif (!empty($maxpgRent)) {
                $price_pgs =  PgRent::where('pg_rent', '<=', (int)$maxpgRent)->groupBy('property_id')->pluck('property_id');
                $query->whereIn('id', $price_pgs);
            }


            // dfdsfds
            $results = $query->get();

            if ($results->isEmpty()) {
              
                $userCity = $user->city ?? null;
    
                // Apply location filter if city is provided
                if ($userCity) {
                    $query->orWhere(function ($query) use ($userCity, $request) {
                        // First, check if the category is provided and apply the category filter
                        // if (!empty($request->category)) {
                        //     $query->where('category', '=', $request->category);
                        // }
            
                        // Apply location filter
                        $query->whereHas('location', function ($query) use ($userCity) {
                            $query->where('city', 'like', '%' . $userCity . '%');
                        });
                    });
            
                    $results = $query->get();
                    if(!empty($results)){
                        $query->whereIn('category', ['Home', 'Commercial', 'PG']);
                           if($request->category == 'Home'){
                                $homesuccession = true;
                           }elseif($request->category == 'Commercial'){
                                $Commercialsuccession = true;
                           }else{
                                $PGsuccession = true; 
                           }
                      }
                }
            }
            //===========================================================================//
            $query->select('id', 'user_id', 'tenant_id', 'category', 'property_name', 'short_name', 'description', 'age', 'community', 'status', 'draftstep', 'id_proof', 'disabled_person', 'preferred_gender', 'room_category', 'pg_rent', 'food_provided', 'pg_deposit', 'food_category');
            $query->whereIn('draftstep', [4, 5]);
            $query->where('user_id', '!=', Auth::user()->id);
           
        } else {
            // Start with base query
            $query = WhoweProperty::query();
            $query->where('is_active', 2);
            // Load related models
            // $query = $query->with(['location', 'media', 'amenities', 'propertyVerifications' => function ($query) use ($authUserId) {
            //     $query->where('user_id', $authUserId)->select('status', 'property_id', 'user_id', 'id');
            // }]);

            $query->with([
                'location',
                'media',
                'amenities' => function ($query) use ($selectedAmenities) {
                    if (!empty($selectedAmenities)) {
                        $query->whereIn('amenity_id', $selectedAmenities);
                    }
                },
                'propertyVerifications' => function ($query) use ($authUserId) {
                    $query->where('user_id', $authUserId)->select('status', 'property_id', 'user_id', 'id');
                }
            ]);

            // Exclude properties owned by the authenticated user
            if (isset($authUserId)) {
                $query->where('user_id', '!=', $authUserId);

                // Exclude rejected properties for the authenticated user
                $query->whereDoesntHave('verifications', function ($query) use ($authUserId) {
                    $query->where('user_id', $authUserId)->where('status', 2); // Status 2 means rejected
                });
            }

            if (!empty($selectedAmenities)) {
                $query->whereHas('amenities', function ($query) use ($selectedAmenities) {
                    $query->whereIn('amenity_id', $selectedAmenities);
                });
            }

            if (!empty($localities)) {
                // Filter the query based on location attributes
                $query->whereHas('location', function ($query) use ($localities) {
                    $query->where(function ($q) use ($localities) {
                        $q->whereIn('area', $localities)
                            ->orWhere('city', $localities)
                            ->orWhere('pincode', $localities);
                    });
                });
            }
           

            if (!empty($propertyType)) {
                $query->where('property_type', $propertyType);
            }
            
            if ($propertyName) {
                $query->where('property_name', 'like', '%' . $propertyName . '%');
            }
            // Filter data based on the unit and range

            // Apply the filtering logic for min and max sizes
            if ($minSizeData !== null) {
                $query->whereRaw("SUBSTRING_INDEX(size, ' ', -1) = ?", [$requestedUnit]);
                $query->whereRaw("CONVERT(SUBSTRING_INDEX(size, ' ', 1), UNSIGNED) >= ?", [$minSizeData]);
            }

            if ($maxSizeData !== null) {
                $query->whereRaw("SUBSTRING_INDEX(size, ' ', -1) = ?", [$requestedUnit]);
                $query->whereRaw("CONVERT(SUBSTRING_INDEX(size, ' ', 1), UNSIGNED) <= ?", [$maxSizeData]);
            }


            if (!empty($Facing)) {
                $query->where('facing', $Facing);
            }

            if (!empty($propertyage)) {
                $query->where('age', $propertyage);
            }

            if (!empty($community)) {
                $query->where('community', $community);
            }

            if (!empty($bedrooms)) {
                $query->where('bedrooms', '=', $bedrooms);
            }

            if (!empty($tenantsType)) {
                if ($tenantsType === "4") {
                    $query->where(function ($q) {
                        $q->whereIn('tenants_type', [1, 2, 3])
                            ->orWhereNull('tenants_type'); // Explicitly check for null
                    });
                } else {
                    $query->where('tenants_type', $tenantsType);
                }
            }

            if (!empty($minRent) && !empty($maxRent)) {
                $query->whereRaw('CAST(expected_rent AS DECIMAL(10, 2)) BETWEEN ? AND ?', [$minRent, $maxRent]);
            } elseif (!empty($minRent)) {
                $query->whereRaw('CAST(expected_rent AS DECIMAL(10, 2)) >= ?', [$minRent]);
            } elseif (!empty($maxRent)) {
                $query->whereRaw('CAST(expected_rent AS DECIMAL(10, 2)) <= ?', [$maxRent]);
            }

            if (!empty($availability)) {
                $query->whereHas('availabilities', function ($query) use ($availability) {
                    $query->where('id', '=', $availability);
                });
            }

            if (!empty($furnishing)) {
                $query->whereHas('furnish', function ($query) use ($furnishing) {
                    $query->where('id', '=', $furnishing);
                });
            }

            if (!empty($categories)) {
                $query->whereIn('category', $categories);
            } else {
                $results = $query->whereIn('category', ['Home', 'Commercial', 'PG'])->get();
                $userCity = $user->city ?? null;
                // Check if the category is 'PG'
                $PG = $results->where('category', 'PG')->isNotEmpty();
                $HOME = $results->where('category', 'Home')->isNotEmpty();
                $COMMERCIAL = $results->where('category', 'Commercial')->isNotEmpty();
                // dd($PG , $HOME , $COMMERCIAL);
                if(!$PG){
                    $query->where('category', 'PG');
                }if(!$HOME){
                    $query->where('category', 'Home');
                }if(!$COMMERCIAL){
                    $query->where('category', 'Commercial');
                }
                
            }


            if (!empty($disabledperson)) {
                $query->where('disabled_person', $disabledperson);
            }
            if (!empty($rating)) {
                $query->whereHas('ratings', function ($query) use ($rating) {
                    $query->havingRaw('AVG(whowe_rating.rating) >= ?', [$rating]);
                });
            }

            //=================== PAYING GUEST SEARCH FILED ========================= //
            if (!empty($roomcategory)) {
                $query->where(function ($query) use ($roomcategory) {
                    foreach ($roomcategory as $category) {
                        $query->orWhere('room_category', 'LIKE', '%' . $category . '%');
                    }
                });
            }
            if (!empty($preferredgender)) {
                $query->where('preferred_gender', $preferredgender);
            }
            if ($foodprovided === "Yes") {
                $query->where('food_provided', '!=', null);
            }

            if (!empty($minpgRent) && !empty($maxpgRent)) {
                $query->whereRaw('CAST(SUBSTRING_INDEX(pg_rent, "-", 1) AS DECIMAL(10, 2)) BETWEEN ? AND ?', [$minpgRent, $maxpgRent]);
            } elseif (!empty($minpgRent)) {
                $query->whereRaw('CAST(SUBSTRING_INDEX(pg_rent, "-", 1) AS DECIMAL(10, 2)) >= ?', [$minpgRent]);
            } elseif (!empty($maxpgRent)) {
                $query->whereRaw('CAST(SUBSTRING_INDEX(pg_rent, "-", 1) AS DECIMAL(10, 2)) <= ?', [$maxpgRent]);
            }
            //===========================================================================//
              //===================== All Request NUll to =========================== //
              $results = $query->get();
              if ($results->isEmpty()) {
                
                  $userCity = $user->city ?? null;
                  // Apply location filter if city is provided
                  if ($userCity) {
                      $query->orWhere(function ($query) use ($userCity, $request) {
                          // First, check if the category is provided and apply the category filter
                        //   if (!empty($request->category)) {
                        //       $query->where('category', '=', $request->category);
                        //   }
              
                          // Apply location filter
                          $query->whereHas('location', function ($query) use ($userCity) {
                              $query->where('city', 'like', '%' . $userCity . '%');
                          });
                      });
              
                      $results = $query->get();
                      if(!empty($results)){
                        //   print_r($results);
                           $query->whereIn('category', ['Home', 'Commercial', 'PG']);
                           if($request->category == 'Home'){
                                $homesuccession = true;
                           }elseif($request->category == 'Commercial'){
                                $Commercialsuccession = true;
                           }else{
                                $PGsuccession = true; 
                           }
                      
                      }
                  }
              }
             
            $query->whereIn('draftstep', [4, 5]);
            $query->where('user_id', '!=', Auth::user()->id);

        }
        // Execute the query and retrieve results
        $properties = $results->map(function ($property) {
            $roleOneRatings = $property->ratings->where('role', 1);

            $totalRatings = $roleOneRatings->count();

            $overallRating = $totalRatings > 0
                ? round($roleOneRatings->avg('rating'), 1)
                : 0;

            $userCount = $roleOneRatings->pluck('tenant_id')->unique()->count();

            // Add calculated fields to the property object
            $property->overall_rating = (string) $overallRating; // Cast to string if required
            $property->user_count = $userCount;

            unset($property->ratings); // Remove the ratings array
            $property->room_category = !empty($property->room_category) ? explode(',', $property->room_category) : [];
            // $property->pg_rent = !empty($property->pg_rent) ? explode(',', $property->pg_rent) : [];
            $property->pg_rent = !empty($property->pg_rent) ? array_map(function ($rent) {
                $parts = explode('-', $rent);
                //return trim(str_replace('₹', '', $parts[0])) . '(' . $parts[1] . ')';
                return trim(str_replace('₹', '', $parts[0]));
            }, explode(',', $property->pg_rent)) : [];
            $property->food_provided = !empty($property->food_provided) ? explode(',', $property->food_provided) : [];
            $property->pg_deposit = !empty($property->pg_deposit) ? explode(',', $property->pg_deposit) : [];

            $property->preferred_gender = $property->preferred_gender === "Both" ? 'Boys,Girls' : $property->preferred_gender;
            $property->food_category = $property->food_category == "Both" ? 'Veg,Non-Veg' : $property->food_category;

            return $property;
        });

        foreach ($properties as $prop) {
            $favoriteRecords = DB::table('favourites')
                ->where('property_id', $prop->id) // Use the correct property identifier
                ->where('user_id', Auth::user()->id)
                ->get(); // Fetch records

            if ($favoriteRecords->count() > 0) {
                $prop->is_favorite = 1;
            } else {
                $prop->is_favorite = 0;
            }
        }
        // foreach ($properties as $prop) {
        //     if ($prop->tenant_id != Auth::user()->id) {
        //         $prop->is_favorite = 0;
        //     }
        // }
        //dd(Auth::user()->id);die;
        // Return the filtered properties as JSON response
        return response()->json([
            'status' => 'success',
            'statuscode' => 200,
            'message' => 'Property retrieved successfully',
            'homesuggestion' => $homesuccession,
            'commercialsuggestion' => $Commercialsuccession,
            'pgsuggestion' => $PGsuccession,
            'data' => $properties,
        ], 200);
    }


    // public function search(Request $request)
    // {

    //     // Retrieve authenticated user ID
    //     $user = Auth::user();
    //     if ($user) {

    //         $authUserId = $user->id;
    //     }
    //     // Retrieve search parameters from the request
    //     $localities = $request->input('locality[]') ?? [];
    //     $propertyType = $request->input('property_type');
    //     $bedrooms = $request->input('bedrooms');
    //     $tenantsType = $request->input('tenants_type');
    //     $minRent = $request->input('min_rent');
    //     $maxRent = $request->input('max_rent');
    //     $availability = $request->input('availability');
    //     $furnishing = $request->input('furnishing');
    //     $categories = $request->input('category');
    //     $disabledperson = $request->input('displed_person');

    //     // Start with base query
    //     $query = WhoweProperty::query();

    //     $query = $query->with(['location', 'media', 'amenities', 'propertyVerifications' => function ($query) use ($authUserId) {
    //         $query->where('user_id', $authUserId)->select('status', 'property_id', 'user_id', 'id');
    //     }]);


    //     // Exclude properties owned by the authenticated user
    //     $query->where('user_id', '!=', $authUserId);
    //     // Exclude rejected properties for the authenticated user
    //     $query->whereDoesntHave('verifications', function ($query) use ($authUserId) {
    //         $query->where('user_id', $authUserId)
    //             ->where('status', 2); // Status 2 means rejected
    //     });
    //     //$query->where('is_active', 2);
    //     if (!empty($localities)) {
    //         // Use whereHas to filter properties based on related location's city
    //         $query->whereHas('location', function ($query) use ($localities) {
    //             $query->whereIn('city', $localities);
    //         });
    //     }
    //     if (!empty($propertyType)) {
    //         $query->where('whowe_properties.property_type', $propertyType);
    //     }
    //     if (!empty($bedrooms)) {
    //         $query->where('whowe_properties.bedrooms', '=', $bedrooms);
    //     }
    //     if (!empty($tenantsType)) {
    //         $query->where('whowe_properties.tenants_type', $tenantsType);
    //     }
    //     if (!empty($minRent) && !empty($maxRent)) {
    //         $query->whereRaw('CAST(whowe_properties.expected_rent AS DECIMAL(10, 2)) BETWEEN ? AND ?', [$minRent, $maxRent]);
    //     } elseif (!empty($minRent)) {
    //         $query->whereRaw('CAST(whowe_properties.expected_rent AS DECIMAL(10, 2)) >= ?', [$minRent]);
    //     } elseif (!empty($maxRent)) {
    //         $query->whereRaw('CAST(whowe_properties.expected_rent AS DECIMAL(10, 2)) <= ?', [$maxRent]);
    //     }
    //     if (!empty($availability)) {
    //         $query->whereHas('availabilities', function ($query) use ($availability) {
    //             $query->where('id', '=', $availability);
    //         });
    //     }
    //     if (!empty($furnishing)) {
    //         $query->whereHas('furnish', function ($query) use ($furnishing) {
    //             $query->where('id', '=', $furnishing);
    //         });
    //         if (!empty($categories)) {
    //             $query->whereHas('propertyType', function ($query) use ($categories) {
    //                 $query->where('category', $categories);
    //             });
    //         }

    //         if (!empty($disabledperson)) {
    //             $query->where('disabled_person', $disabledperson);
    //         }
    //     }

    //     $query->where('draftstep', 4);
    //     // Execute the query and retrieve results
    //     $properties = $query->get();

    //     // Return the filtered properties as JSON response
    //     return response()->json([
    //         'status' => 'success',
    //         'statuscode' => 200,
    //         'message' => 'Property retrieved successfully',
    //         'data' =>  $properties,
    //     ], 200);
    // }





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
                    'user_id' => 'nullable|exists:whowe_users,id',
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
                    'user_id' => 'nullable|exists:whowe_users,id',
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

        // Get the subscription plan ID from the validated data
        $subscriptionPlanId = $validatedData['subscription_plan_id'];
        $subscriptionPlan = WhoweSubscriptionPlan::find($subscriptionPlanId);

        // Use the property limit from the subscription plan
        $propertyLimit = $subscriptionPlan->property_limit;

        // Query WhoweProperties to find the user's properties
        $propertiesCount = WhoweProperty::where('user_id', $validatedData['user_id'])->count();
        if ($propertiesCount >= $propertyLimit) {
            return response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => 'You have reached the property limit for your subscription plan',
            ], 400);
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

            // Format the numeric fields
            // if (isset($validatedData['expected_rent'])) {
            //     $validatedData['expected_rent'] = $this->formatIndianNumber($validatedData['expected_rent']);
            // }
            // if (isset($validatedData['expected_deposit'])) {
            //     $validatedData['expected_deposit'] = $this->formatIndianNumber($validatedData['expected_deposit']);
            // }
            // if (isset($validatedData['maintenance'])) {
            //     $validatedData['maintenance'] = $this->formatIndianNumber($validatedData['maintenance']);
            // }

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

    //     public function addPropertyRent(Request $request)
    // {
    //     try {
    //         // Check if the user is authenticated
    //         if (!$request->user()) {
    //             throw new AuthenticationException();
    //         }

    //         // Validate the incoming request data for both rent details and amenities
    //         $validator = Validator::make($request->all(), [
    //             'property_id' => 'required|exists:whowe_properties,id',
    //             'expected_rent' => 'nullable|numeric|min:0',
    //             'expected_deposit' => 'nullable|numeric|min:0',
    //             'maintenance' => 'nullable|numeric|min:0',
    //             'community'  =>  'nullable|string|max:255',
    //             'availability' => 'nullable|numeric',
    //             'amenities' => 'nullable|array', // Amenities should be an array
    //             'amenities.*' => 'nullable|boolean', // Each amenity value should be a boolean
    //         ]);

    //         // If validation fails, throw a ValidationException
    //         if ($validator->fails()) {
    //             throw new ValidationException($validator);
    //         }

    //         // Get the validated data
    //         $validatedData = $validator->validated();

    //         // Format the numeric fields
    //         if (isset($validatedData['expected_rent'])) {
    //             $validatedData['expected_rent'] = $this->formatIndianNumber($validatedData['expected_rent']);
    //         }
    //         if (isset($validatedData['expected_deposit'])) {
    //             $validatedData['expected_deposit'] = $this->formatIndianNumber($validatedData['expected_deposit']);
    //         }
    //         if (isset($validatedData['maintenance'])) {
    //             $validatedData['maintenance'] = $this->formatIndianNumber($validatedData['maintenance']);
    //         }

    //         // Get the property ID from the validated data
    //         $propertyId = $validatedData['property_id'];

    //         // Find the property by property_id
    //         $property = WhoweProperty::find($propertyId);

    //         // If property not found, return error response
    //         if (!$property) {
    //             return response()->json([
    //                 'status' => 'error',
    //                 'statuscode' => 400,
    //                 'message' => 'Property not found',
    //             ], 404);
    //         }

    //         // Ensure that the property belongs to the authenticated user
    //         if ($property->user_id !== auth()->id()) {
    //             return response()->json([
    //                 'status' => 'error',
    //                 'statuscode' => 403,
    //                 'message' => 'Unauthorized access to property rent details',
    //             ], 403);
    //         }

    //         // Update the property with the additional fields
    //         $property->update($validatedData);

    //         // Store or update amenities for the property
    //         if (isset($validatedData['amenities'])) {
    //             foreach ($validatedData['amenities'] as $amenityId => $isSelected) {
    //                 $existingAmenity = WhowePropertyAmenity::where('property_id', $propertyId)
    //                     ->where('amenity_id', $amenityId)
    //                     ->first();

    //                 if ($existingAmenity) {
    //                     // Update the existing record
    //                     $existingAmenity->update(['is_selected' => $isSelected]);
    //                 } else {
    //                     // Create a new record
    //                     WhowePropertyAmenity::create([
    //                         'property_id' => $propertyId,
    //                         'amenity_id' => $amenityId,
    //                         'is_selected' => $isSelected,
    //                     ]);
    //                 }
    //             }
    //         }

    //         // Update the draftstep value
    //         $property->draftstep = 3;
    //         $property->save();

    //         // Return a success response
    //         return response()->json([
    //             'status' => 'success',
    //             'statuscode' => 200,
    //             'message' => 'Property rent details and amenities added successfully',
    //             'data' => ['property_id' => $property->id]
    //         ], 200);
    //     } catch (ValidationException $e) {
    //         $errors = $e->validator->errors()->all();

    //         throw new HttpResponseException(response()->json([
    //             'status' => 'error',
    //             'statuscode' => 400,
    //             'message' =>  $errors
    //         ], 400));
    //     } catch (\Exception $e) {
    //         // Handle any other exceptions
    //         return response()->json([
    //             'status' => 'error',
    //             'statuscode' => 400,
    //             'message' => $e->getMessage()
    //         ], 400);
    //     }
    // }

    //    public function addPropertyMedia(Request $request)
    //     {
    //         try {
    //             // Check if the user is authenticated
    //             if (!$request->user()) {
    //                 throw new AuthenticationException();
    //             }

    //             // Validate the request data
    //             $validatedData = $request->validate([
    //                 'property_id' => 'required|exists:whowe_properties,id',
    //                 'file_path.*' => 'nullable|file|mimes:jpeg,png,jpg,gif,mp4|max:20480', // Assuming max file size is 20MB
    //                 // '360_filepath.*' => 'nullable|file|mimes:jpeg,png,jpg,gif,mp4|max:40480',
    //             ]);

    //             // Find the property by property_id
    //             $property = WhoweProperty::findOrFail($validatedData['property_id']);
    //             // Ensure that the property belongs to the authenticated user
    //             if ($property->user_id !== auth()->id()) {
    //                 return response()->json([
    //                     'status' => 'error',
    //                     'statuscode' => 403,
    //                     'message' => 'Unauthorized access to property media',
    //                 ], 403);
    //             }

    //             // Handle the file upload and storage
    //             $mediaEntries = [];

    //             // Handle file_path uploads
    //             if ($request->hasFile('file_path')) {
    //                 foreach ($request->file('file_path') as $key => $file) {
    //                     $fileName = time() . '_' . $key . '.' . $file->getClientOriginalExtension();
    //                     $file->move(public_path('property_media'), $fileName);
    //                     $mediaEntries[] = [
    //                         'property_id' => $property->id,
    //                         'file_path' => env('MAIN_URL') . 'property_media/' . $fileName,
    //                         '360_filepath' => null,
    //                     ];
    //                 }
    //             }

    //             // Handle 360_filepath uploads
    //             if ($request->hasFile('360_filepath')) {
    //                 foreach ($request->file('360_filepath') as $key => $file) {
    //                     $fileName = time() . '_360_' . $key . '.' . $file->getClientOriginalExtension();
    //                     $file->move(public_path('property_media'), $fileName);
    //                     // Try to find an existing entry with null 360_filepath
    //                     $found = false;
    //                     foreach ($mediaEntries as &$entry) {
    //                         if ($entry['360_filepath'] === null) {
    //                             $entry['360_filepath'] =  env('MAIN_URL') .'property_media/' . $fileName;
    //                             $found = true;
    //                             break;
    //                         }
    //                     }
    //                     if (!$found) {
    //                         // If not found, create a new entry
    //                         $mediaEntries[] = [
    //                             'property_id' => $property->id,
    //                             'file_path' => null,
    //                             '360_filepath' =>  env('MAIN_URL') .'property_media/' . $fileName,
    //                         ];
    //                     }
    //                 }
    //             }

    //                 WhowePropertyMedia::insert($mediaEntries);
    //             // Insert all media entries


    //             if ($request->input('remember_property') === true || $request->input('remember_property') === 'true') {
    //                 $RememberProperty = 'archive';
    //             } else {
    //                 $RememberProperty = 'Notarchive';
    //             }
    //             // Update the draft step in the property table
    //             // $currentDraftStep = $property->draftstep;
    //             // $newDraftStep = $currentDraftStep + 1;
    //             WhoweProperty::where('id', $property->id)->update([
    //                 'draftstep' => 5,
    //                 'status' => 2,
    //                 'remember_property' => $RememberProperty,
    //             ]);

    //             // Fetch additional property details for response
    //             $propertyLocation = WhowePropertyLocation::where('property_id', $property->id)->first();
    //             $propertyAmenities = WhowePropertyAmenity::where('property_id', $property->id)->get();
    //             $propertyMedia = WhowePropertyMedia::where('property_id', $property->id)->get();

    //             $whowelog = whoweLog::where('title', 'Property Rejected')
    //             ->orwhere('title', 'Property Query')
    //             ->where('property_id', $property->id)
    //             ->latest()
    //             ->first();

    //         if ($whowelog) {
    //             $whowelog->update([
    //                 'answer' => $request->commands,
    //             ]);
    //         }

    //             // Return success response with property details
    //             return response()->json([
    //                 'status' => 'success',
    //                 'statuscode' => 200,
    //                 'message' => 'Images uploaded successfully',
    //                 'data' => [
    //                     'propertydetails' => [
    //                         'property' => $property,
    //                         'locationdetails' => $propertyLocation,
    //                         'amenitydetails' => $propertyAmenities,
    //                         'mediadetails' => $propertyMedia,
    //                     ],
    //                 ],
    //             ], 200);
    //         } catch (\Exception $e) {
    //             // Handle any exceptions
    //             return response()->json([
    //                 'status' => 'error',
    //                 'statuscode' => 500,
    //                 'message' => $e->getMessage(),
    //             ], 500);
    //         }
    //     }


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
                'status' => 2,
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

    public function show($id)
    {
        // Retrieve the authenticated user
        $user = Auth::user();
        $category = WhoweProperty::where('id', $id)->first();
        if ($category->category === "PG") {
            $property = WhoweProperty::with([
                'user' => function ($query) {
                    $query->select('id', 'mobile_no', 'email', 'first_name', 'last_name', 'profile_images');
                },
                // 'propertyType',
                // 'bedroom',
                'propertyAge',
                // 'furnish',
                // 'tenantType',
                'availabilities',
                'location',
                'selectedamenities',
                'media' => function ($query) {
                    $query->whereNotNull('file_path')->orWhereNotNull('360_filepath');
                },
                'ratings' => function ($query) {
                    $query->where('role', 1)
                        ->orderByDesc('reviews') // Prefer orderByDesc for clarity
                        ->with('tenant');
                },
                'propertyVerifications' => function ($query) use ($user) {
                    $query->where('user_id', $user->id)
                        ->select('status', 'property_id', 'user_id', 'id', 'room_category');
                },
                'addpropertyimage',
                'Image360' => function ($query) {
                    $query->whereNotNull('360_filepath');
                },
                'qrimage',
                'enrollment',
            ])
                ->select('id', 'user_id', 'tenant_id', 'category', 'property_name', 'short_name', 'description', 'age', 'community', 'status', 'draftstep', 'id_proof', 'disabled_person', 'preferred_gender', 'room_category', 'pg_rent', 'food_provided', 'pg_deposit', 'food_category', 'pg_bedrooms')
                ->find($id);
        } else {
            $property = WhoweProperty::with([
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
                    $query->where('role', 1)->orderByRaw('reviews DESC')->with('tenant');
                },
                'propertyVerifications' => function ($query) use ($user) {
                    $query->where('user_id', $user->id)->select('status', 'property_id', 'user_id', 'id');
                },
                'addpropertyimage',
                'Image360' => function ($query) {
                    $query->whereNotNull('360_filepath');
                },
                'qrimage',
                'enrollment',
            ])->find($id);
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

        // Prepare overview details
        // $overview = [

        //     $property->availabilities,
        //     $property->amenities->pluck('amenity'),
        //     $property->furnish,
        //     $property->propertyAge

        // ];

        $overview = [];

        if ($property->category == 'PG') {
            $overview[] = $property->amenities->pluck('amenity');
            $overview[] = $property->propertyAge;
        } else {
            $overview[] = $property->availabilities;
            $overview[] = $property->amenities->pluck('amenity');
            $overview[] = $property->furnish;
            $overview[] = $property->propertyAge;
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

        // Set favorite status and additional properties
        // $property->is_favorite = $favorite ? 1 : 0;


        $property->overall_rating = (string)$overallRating;
        $property->user_count = $totalRatingsForOverall; // Count of unique tenants
        $property->reviews = $reviews;
        $property->overview = $overview;

        $property->room_category = !empty($property->room_category) ? explode(',', $property->room_category) : [];
        $property->pg_rent = !empty($property->pg_rent) ? explode(',', $property->pg_rent) : [];
        //  $property->pg_rent = !empty($property->pg_rent) ? array_map(function($rent) {
        //     $parts = explode('-', $rent);
        //     return trim(str_replace('₹', '', $parts[0])) . '(' . $parts[1] . ')';

        // }, explode(',', $property->pg_rent)) : [];
        $property->food_provided = !empty($property->food_provided) ? explode(',', $property->food_provided) : [];
        $property->pg_deposit = !empty($property->pg_deposit) ? explode(',', $property->pg_deposit) : [];

        $property->preferred_gender = $property->preferred_gender === "Both" ? 'Boys,Girls' : $property->preferred_gender;
        $property->food_category = $property->food_category == "Both" ? 'Veg,Non-Veg' : $property->food_category;
        // Return the response with the property details


        return response()->json([
            'status' => 'success',
            'statuscode' => 200,
            'message' => 'Property retrieved successfully',
            'data' => $property,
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
    public function update(Request $request, string $id)
    {
        // Find the property by ID with its related data
        $property = WhoweProperty::with('location', 'amenities', 'media')->find($id);

        // Check if the property exists
        if (!$property) {
            return response()->json(['error' => 'Property not found.'], 404);
        }

        // Update the is_active status to 2
        $property->is_active = 2;
        $property->status = 5;
        // Save the changes
        $property->save();

        // Return a JSON response with the updated property and related data
        return response()->json(['message' => 'Property updated successfully.', 'property' => $property], 200);
    }


    public function deactivateProperty($id)
    {
        // Find the property by ID with its related data
        $property = WhoweProperty::with('location', 'amenities', 'media')->find($id);

        // Check if the property exists
        if (!$property) {
            return response()->json(['error' => 'Property not found.'], 404);
        }

        // Update the is_active status to 1
        $property->is_active = 1;
        $property->status = 3;
        // Save the changes
        $property->save();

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
        // Retrieve the favorite properties for the authenticated user where is_favorite is equal to 1
        // $favorites = WhoweProperty::where('is_favorite', 1)
        //     ->where('tenant_id', $user->id)
        //     ->with([
        //         'location',
        //         'amenities' => function ($query) {
        //             $query->where('is_selected', 1);
        //         },
        //         'media',
        //         'propertyVerifications' => function ($query) use ($user) {
        //             $query->where('user_id', $user->id)->select('status', 'property_id', 'user_id', 'id');
        //         }
        //     ])
        //     ->get();

        $favorites = WhoweFavourites::where('user_id', $user->id)
            ->with([
                'property',
                'property.bedroom',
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
            $prop->is_favorite = 1;

            if ($prop->property->category == 'Home') {
                $homeProperties[] = $prop;
            } elseif ($prop->property->category == 'Commercial') {
                $commercialProperties[] = $prop;
            } elseif ($prop->property->category == 'PG') {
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
                        'category' => $prop->property->category,
                        'property_name' => $prop->property->property_name,
                        'short_name' => $prop->property->short_name,
                        'description' => $prop->property->description,
                        'age' => $prop->property->age,
                        'community' => $prop->property->community,
                        'status' => $prop->property->status,
                        'draftstep' => $prop->property->draftstep,
                        'id_proof' => $prop->property->id_proof,
                        'disabled_person' => $prop->property->disabled_person,
                        'preferred_gender' => $prop->property->preferred_gender,
                        'room_category' => $prop->property->room_category,
                        'pg_rent' => $prop->property->pg_rent,
                        'food_provided' => $prop->property->food_provided,
                        'pg_deposit' => $prop->property->pg_deposit,
                        // 'room_category' => explode(',', $prop->property->room_category),
                        // 'pg_rent' => explode(',', $prop->property->pg_rent),
                        // 'food_provided' => explode(',', $prop->property->food_provided),
                        // 'pg_deposit' => explode(',', $prop->property->pg_deposit),
                        'food_category' => $prop->property->food_category,
                        'pg_bedrooms' => $prop->property->pg_bedrooms,



                    ],
                    'location' => $prop->location,
                    'amenities' => $prop->amenities,
                    'media' => $prop->media, // Include media relationship
                    'property_verifications' => $prop->propertyVerifications, // Include verifications
                ];
            }
        }

        // Return the favorite properties as a JSON response
        return response()->json([
            'status' => 'success',
            'statuscode' => 200,
            // 'myFavouriteProperties' => $favorites,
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
