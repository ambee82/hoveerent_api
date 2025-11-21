<?php

namespace App\Http\Controllers;

use App\Models\WhoweUsers;
use App\Models\WhoweBanner;
use App\Models\WhoweHomepageImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\WhoweProperty;
use App\Models\WhowePropertyLocation;
use App\Models\WhoweStepOwner;
use App\Models\WhoweStepTenant;
use App\Models\WhoweStepGuest;
use App\Models\WhoweTestimonial;
use App\Models\WhowePropertyMedia;
use Illuminate\Support\Facades\DB;
use App\Models\{Rating,
    WhoweNotification,
    WhoweFavourites
};

class HomeController extends Controller
{
    /**
     * Display a listing of the resource.
     */

//     public function index(Request $request)
//     {
//         // Retrieve user data from the request JSON
//         $role = $request->input('role');
//         $latitude = $request->input('latitude');
//         $longitude = $request->input('longitude');




//         // Initialize variables for response data
//         $properties = [];
//         $nearbyProperties = [];

//         // Query homepage data based on user's role
//         switch ($role) {
//             case 1: // Owner
//                 $user = Auth::user();

//                 if (!$user) {
//                     return response()->json(['status' => 'Failed', 'message' => 'User not found'], 404);
//                 }

//                 if ($user->profile_images === null) {
//                     $profileImagePath = "";
//                 } else {
//                     $profileImagePath = env('MAIN_URL').'profile_images/' . $user->profile_images;
//                 }

//                 if ($user->government_proof_image === null) {
//                     $governmentProofImagePath = "";
//                 } else {
//                     $governmentProofImagePath = env('MAIN_URL').'/government_proof_images/' . $user->government_proof_image;
//                 }

//                 $homeProperties = WhoweProperty::where('user_id', auth()->id())
//                     ->where('category', 'Home')
//                     ->where('is_active', '<>', WhoweProperty::ARCHIVED)
//                     ->with(['location', 'media', 'amenities'])
//                     ->latest()
//                     ->get()
//                     ->map(function ($property) {
//                         $totalRatings = $property->ratings->count();
//                         $overallRating = $totalRatings > 0 ? round($property->ratings->avg('rating'), 1) : 0;
//                         $userCount = $property->ratings->pluck('tenant_id')->unique()->count();

//                         $property->overall_rating = (string)$overallRating;
//                         $property->user_count = $userCount;

//                         unset($property->ratings); // Remove the ratings array

//                         return $property;
//                     });

//                 $commercialProperties = WhoweProperty::where('user_id', auth()->id())
//                     ->where('category', 'Commercial')
//                     ->where('is_active', '<>', WhoweProperty::ARCHIVED)
//                     ->with(['location', 'media', 'amenities'])
//                     ->latest()
//                     ->get()
//                     ->map(function ($property) {
//                         $totalRatings = $property->ratings->count();
//                         $overallRating = $totalRatings > 0 ? round($property->ratings->avg('rating'), 1) : 0;
//                         $userCount = $property->ratings->pluck('tenant_id')->unique()->count();

//                         $property->overall_rating = (string)$overallRating;
//                         $property->user_count = $userCount;

//                         unset($property->ratings); // Remove the ratings array

//                         return $property;
//                     });


//              $PGProperties = WhoweProperty::where('user_id', auth()->id())
//               ->select(
//                 'id',
//                 'category',
//                 'property_name',
//                 'short_name',
//                 'description',
//                 'age',
//                 'community',
//                 'status',
//                 'draftstep',
//                 'id_proof',
//                 'disabled_person',
//                 'preferred_gender',
//                 'room_category',
//                 'pg_rent',
//                 'food_provided',
//                 'food_category',
//                 'pg_deposit',
//                 'created_at',
//                 'updated_at'
//             )
//                     ->where('category', 'PG')
//                     ->where('is_active', '<>', WhoweProperty::ARCHIVED)
//                     ->with(['location', 'media', 'amenities'])
//                     ->latest()
//                     ->get()
//                     ->map(function ($property) {
//                           $property->room_category = explode(',', $property->room_category);
//                         $property->pg_rent = explode(',', $property->pg_rent);
//                         $property->food_provided = explode(',', $property->food_provided);
//                         $property->pg_deposit = explode(',', $property->pg_deposit);
                
//                         // Keep food_category as a string if it's a single value
//                         $property->food_category = $property->food_category;
                        
//                         $totalRatings = $property->ratings->count();
//                         $overallRating = $totalRatings > 0 ? round($property->ratings->avg('rating'), 1) : 0;
//                         $userCount = $property->ratings->pluck('tenant_id')->unique()->count();

//                         $property->overall_rating = (string)$overallRating;
//                         $property->user_count = $userCount;

//                         unset($property->ratings); // Remove the ratings array

//                         return $property;
//                     });
    



//                 $steps = WhoweStepOwner::all();
//                 $testimonial = WhoweTestimonial::where('user_id', $user->id)->get();




//                 $userRatings = Rating::where('owner_id', $user->id)
//                     ->where('role', 1)
//                     ->get();

//                 $totalUserRatings = $userRatings->count();
//                 $sumUserRatings = $userRatings->sum('rating');
//                 $overallUserRating = $totalUserRatings > 0 ? round($sumUserRatings / $totalUserRatings, 1) : 0;
//                 $userCount = $userRatings->pluck('tenant_id')->unique()->count();
//                 $userDetails = $user;
//                 $userDetails['overall_rating'] = (string)$overallUserRating;
//                 $userDetails['user_count'] = $userCount;
//                 break;

//             case 2: // Tenant
//                 $user = Auth::user();

//                 if (!$user) {
//                     return response()->json(['status' => 'Failed', 'message' => 'User not found'], 404);
//                 }
//                 $steps = WhoweStepTenant::all();
//                 $testimonial = [];

//                 $userRatings = Rating::where('tenant_id', $user->id)
//                     ->where('role', 2)
//                     ->get();

//                 $totalUserRatings = $userRatings->count();
//                 $sumUserRatings = $userRatings->sum('rating');
//                 $overallUserRating = $totalUserRatings > 0 ? round($sumUserRatings / $totalUserRatings, 1) : 0;
//                 $userCount = $userRatings->pluck('owner_id')->unique()->count();
//                 $userDetails = $user;
//                 $userDetails['overall_rating'] = (string)$overallUserRating;
//                 $userDetails['user_count'] = $userCount;
//                 break;

//             default: // Guest or unknown role
//                 $steps = WhoweStepGuest::all();
//                 $testimonial = [];
//                 $userDetails = [];
//                 break;
//         }

//         // Query nearby properties if latitude and longitude are provided
//         if ($latitude !== null && $longitude !== null) {
//             // Define the maximum distance for nearby properties (in kilometers)
//             $maxDistance = 10;
//             $authUserId = Auth::id();
          
//     $nearbyProperties = WhowePropertyLocation::select('whowe_property_locations.*')
//     ->selectRaw('(6371 * acos(
//     cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) +
//     sin(radians(?)) * sin(radians(latitude))
//     )) AS distance', [$latitude, $longitude, $latitude])
//     ->join('whowe_properties', 'whowe_property_locations.property_id', '=', 'whowe_properties.id')
//     ->where('whowe_properties.is_active', 2)
//     ->where('whowe_properties.status', 5)
//     ->where('whowe_properties.user_id', '!=', $authUserId) 
//     ->having('distance', '<=', $maxDistance)
//     ->with(['property' => function ($query) use ($authUserId) {
//         $query->with(['media', 'location', 'propertyVerifications' => function ($query) use ($authUserId) {
//             $query->where('user_id', $authUserId)->select('status', 'property_id', 'user_id', 'id');
//         }, 'ratings']);
//     }])
//     ->orderBy('created_at', 'desc')
//     ->take(5)
//     ->get()
//     ->map(function ($location) {
//         $property = $location->property;

//         if ($property) {
//             $totalRatings = $property->ratings->count();
//             $overallRating = $totalRatings > 0 ? round($property->ratings->avg('rating'), 1) : 0;
//             $userCount = $property->ratings->pluck('tenant_id')->unique()->count();

//             $location->overall_rating = $overallRating;
//             $location->user_count = $userCount;
//         }

//         return $location;
//     });
// }


// if(Auth::user()->role == 1){
//             $NotificaionCount = WhoweNotification::where('owner_id',Auth::user()->id)->where('received_role',1)->where('read',0)->count();
//         }elseif(Auth::user()->role == 2){
//             $NotificaionCount = WhoweNotification::where('tenant_id',Auth::user()->id)->where('received_role',2)->where('read',0)->count();
//         }
//         if(Auth::user()->role == 2){
//             $FavouritesCount = WhoweFavourites::where('user_id',Auth::user()->id)->count();
//         }else{
//             $FavouritesCount =0;
//         }
        
// foreach ($nearbyProperties as &$prop) {
//             $favorite = DB::table('favourites')
//                 ->where('property_id', $prop->property_id)
//                 ->where('user_id', Auth::user()->id)
//                 ->get();
//             if ($favorite->count() > 0) {
//                 $prop->property->is_favorite = 1;
//             } else {
//                 $prop->property->is_favorite = 0;
//             }
//         }
//         // Construct the response
//         $response = [
//             'status' => 'Success',
//             'statuscode' => 200,
//             'message' => 'Homepage details retrieved successfully',
//             'data' => [
//                 'roledetails' => [
//                     'role' => $role,
//                 ],
//                 'steps' => $steps,
//                 'testimonial' => $testimonial,
//                 'userDetails' => $userDetails,

//                 'banners' => WhoweBanner::all(),
//                 'homepageImage' => WhoweHomepageImage::first(),
//                   'notification' =>  $NotificaionCount,
//                   'favouritescount' =>  $FavouritesCount

//             ],
//         ];

//         // Include properties and nearby properties based on the user's role
//         if ($role == 1) {
//             $response['data']['properties'] = array(
//                 'home' => $homeProperties,
//                 'commercial' => $commercialProperties,
//                 'PG' => $PGProperties
//             );
//         }

//         if ($role == 2) {
//             $response['data']['nearbyProperties'] = $nearbyProperties;
//         }
//         if ($role != 1 && $role != 2) {
//             $response['data']['nearbyProperties'] = $nearbyProperties;
//         }
//         return response()->json($response, 200);
//     }

public function index(Request $request)
    {
        // Retrieve user data from the request JSON
        $role = $request->input('role');
        $latitude = $request->input('latitude');
        $longitude = $request->input('longitude');




        // Initialize variables for response data
        $properties = [];
        $nearbyProperties = [];

        // Query homepage data based on user's role
        switch ($role) {
            case 1: // Owner
                $user = Auth::user();

                if (!$user) {
                    return response()->json(['status' => 'Failed', 'message' => 'User not found'], 404);
                }

                if ($user->profile_images === null) {
                    $profileImagePath = "";
                } else {
                    $profileImagePath = env('MAIN_URL') . 'profile_images/' . $user->profile_images;
                }

                if ($user->government_proof_image === null) {
                    $governmentProofImagePath = "";
                } else {
                    $governmentProofImagePath = env('MAIN_URL') . '/government_proof_images/' . $user->government_proof_image;
                }

                $homeProperties = WhoweProperty::where('user_id', auth()->id())
                    ->where('category', 'Home')
                    ->where('is_active', '<>', WhoweProperty::ARCHIVED)
                    ->with(['location', 'media', 'amenities'])
                    ->latest()
                    ->get()
                    ->map(function ($property) {
                        $totalRatings = $property->ratings->count();
                        $overallRating = $totalRatings > 0 ? round($property->ratings->avg('rating'), 1) : 0;
                        $userCount = $property->ratings->pluck('tenant_id')->unique()->count();

                        $property->overall_rating = (string)$overallRating;
                        $property->user_count = $userCount;

                        unset($property->ratings); // Remove the ratings array

                        return $property;
                    });

                $HomestatusLiveCount = $homeProperties->filter(function ($property) {
                    return $property->status == 5;
                })->count();

                $HomestatuEnrolledCount = $homeProperties->filter(function ($property) {
                    return $property->status == 6;
                })->count();

                $HomestatusAcceptedCount = $homeProperties->filter(function ($property) {
                    return $property->status == 3;
                })->count();

                $commercialProperties = WhoweProperty::where('user_id', auth()->id())
                    ->where('category', 'Commercial')
                    ->where('is_active', '<>', WhoweProperty::ARCHIVED)
                    ->with(['location', 'media', 'amenities'])
                    ->latest()
                    ->get()
                    ->map(function ($property) {
                        $totalRatings = $property->ratings->count();
                        $overallRating = $totalRatings > 0 ? round($property->ratings->avg('rating'), 1) : 0;
                        $userCount = $property->ratings->pluck('tenant_id')->unique()->count();

                        $property->overall_rating = (string)$overallRating;
                        $property->user_count = $userCount;

                        unset($property->ratings); // Remove the ratings array

                        return $property;
                    });

                $CommercialstatusLiveCount = $commercialProperties->filter(function ($property) {
                    return $property->status == 5;
                })->count();

                $CommercialstatuEnrolledCount = $commercialProperties->filter(function ($property) {
                    return $property->status == 6;
                })->count();

                $CommercialstatusAcceptedCount = $commercialProperties->filter(function ($property) {
                    return $property->status == 3;
                })->count();



                $PGProperties = WhoweProperty::where('user_id', auth()->id())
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
                    ->with(['location', 'media', 'amenities'])
                    ->latest()
                    ->get()
                    ->map(function ($property) {
                        $property->room_category = explode(',', $property->room_category);
                        $property->pg_rent = explode(',', $property->pg_rent);
                        $property->food_provided = explode(',', $property->food_provided);
                        $property->pg_deposit = explode(',', $property->pg_deposit);

                        // Keep food_category as a string if it's a single value
                        $property->food_category = $property->food_category;

                        $totalRatings = $property->ratings->count();
                        $overallRating = $totalRatings > 0 ? round($property->ratings->avg('rating'), 1) : 0;
                        $userCount = $property->ratings->pluck('tenant_id')->unique()->count();

                        $property->overall_rating = (string)$overallRating;
                        $property->user_count = $userCount;

                        unset($property->ratings); // Remove the ratings array

                        return $property;
                    });

                $PGstatusLiveCount = $PGProperties->filter(function ($property) {
                    return $property->status == 5;
                })->count();

                $PGstatuEnrolledCount = $PGProperties->filter(function ($property) {
                    return $property->status == 6;
                })->count();

                $PGstatusAcceptedCount = $PGProperties->filter(function ($property) {
                    return $property->status == 3;
                })->count();


                $steps = WhoweStepOwner::all();
                $testimonial = WhoweTestimonial::where('user_id', $user->id)->get();




                $userRatings = Rating::where('owner_id', $user->id)
                    ->where('role', 1)
                    ->get();

                $totalUserRatings = $userRatings->count();
                $sumUserRatings = $userRatings->sum('rating');
                $overallUserRating = $totalUserRatings > 0 ? round($sumUserRatings / $totalUserRatings, 1) : 0;
                $userCount = $userRatings->pluck('tenant_id')->unique()->count();
                $userDetails = $user;
                $userDetails['overall_rating'] = (string)$overallUserRating;
                $userDetails['user_count'] = $userCount;
                break;

            case 2: // Tenant
                $user = Auth::user();

                if (!$user) {
                    return response()->json(['status' => 'Failed', 'message' => 'User not found'], 404);
                }
                $steps = WhoweStepTenant::all();
                $testimonial = [];

                $userRatings = Rating::where('tenant_id', $user->id)
                    ->where('role', 2)
                    ->get();

                $totalUserRatings = $userRatings->count();
                $sumUserRatings = $userRatings->sum('rating');
                $overallUserRating = $totalUserRatings > 0 ? round($sumUserRatings / $totalUserRatings, 1) : 0;
                $userCount = $userRatings->pluck('owner_id')->unique()->count();
                $userDetails = $user;
                $userDetails['overall_rating'] = (string)$overallUserRating;
                $userDetails['user_count'] = $userCount;
                break;

            default: // Guest or unknown role
                $steps = WhoweStepGuest::all();
                $testimonial = [];
                $userDetails = [];
                break;
        }

        // Query nearby properties if latitude and longitude are provided
        if ($latitude !== null && $longitude !== null) {
            // Define the maximum distance for nearby properties (in kilometers)
            $maxDistance = 10;
            $authUserId = Auth::id();
            // Query nearby properties using the Haversine formula
            //       

            $nearbyProperties = WhowePropertyLocation::select('whowe_property_locations.*')
                ->selectRaw('(6371 * acos(
                cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) +
                sin(radians(?)) * sin(radians(latitude))
                )) AS distance', [$latitude, $longitude, $latitude])
                ->join('whowe_properties', 'whowe_property_locations.property_id', '=', 'whowe_properties.id')
                ->where('whowe_properties.is_active', 2)
                ->where('whowe_properties.status', 5)
                ->where('whowe_properties.user_id', '!=', $authUserId)
                ->having('distance', '<=', $maxDistance)
                ->with(['property' => function ($query) use ($authUserId) {
                    $query->with(['media', 'location', 'propertyVerifications' => function ($query) use ($authUserId) {
                        $query->where('user_id', $authUserId)->select('status', 'property_id', 'user_id', 'id');
                    }, 'ratings']);
                }])
                ->orderBy('created_at', 'desc')
                ->take(5)
                ->get()
                ->map(function ($location) {
                    $property = $location->property;

                    if ($property) {
                        $totalRatings = $property->ratings->count();
                        $overallRating = $totalRatings > 0 ? round($property->ratings->avg('rating'), 1) : 0;
                        $userCount = $property->ratings->pluck('tenant_id')->unique()->count();

                        $location->overall_rating = $overallRating;
                        $location->user_count = $userCount;
                    }

                    return $location;
                });
        }


        if (Auth::user()->role == 1) {
            $NotificaionCount = WhoweNotification::where('owner_id', Auth::user()->id)->where('received_role', 1)->where('read', 0)->count();
        } elseif (Auth::user()->role == 2) {
            $NotificaionCount = WhoweNotification::where('tenant_id', Auth::user()->id)->where('received_role', 2)->where('read', 0)->count();
        }
        if (Auth::user()->role == 2) {
            $FavouritesCount = WhoweFavourites::where('user_id', Auth::user()->id)->count();
        } else {
            $FavouritesCount = 0;
        }

        foreach ($nearbyProperties as &$prop) {
            $favorite = DB::table('favourites')
                ->where('property_id', $prop->property_id)
                ->where('user_id', Auth::user()->id)
                ->get();
            if ($favorite->count() > 0) {
                $prop->property->is_favorite = 1;
            } else {
                $prop->property->is_favorite = 0;
            }
        }
        // Construct the response
        $response = [
            'status' => 'Success',
            'statuscode' => 200,
            'message' => 'Homepage details retrieved successfully',
            'data' => [
                'roledetails' => [
                    'role' => $role,
                ],
                'steps' => $steps,
                'testimonial' => $testimonial,
                'userDetails' => $userDetails,

                'banners' => WhoweBanner::all(),
                'homepageImage' => WhoweHomepageImage::first(),
                'notification' =>  $NotificaionCount ?? 0,
                'favouritescount' =>  $FavouritesCount,
                'livecount' => [
                    'home' => [
                        'live' => $HomestatusLiveCount ?? 0,
                        'enrolled' => $HomestatuEnrolledCount ?? 0,
                        'accepted' => $HomestatusAcceptedCount ?? 0,
                    ],
                    'commercial' => [
                        'live' => $CommercialstatusLiveCount ?? 0,
                        'enrolled' => $CommercialstatuEnrolledCount ?? 0,
                        'accepted' => $CommercialstatusAcceptedCount ?? 0,
                    ],
                    'PG' => [
                        'live' => $PGstatusLiveCount ?? 0,
                        'enrolled' => $PGstatuEnrolledCount ?? 0,
                        'accepted' => $PGstatusAcceptedCount ?? 0,
                    ],
                ]
            ],
        ];

        // Include properties and nearby properties based on the user's role
        if ($role == 1) {
            $response['data']['properties'] = array(
                'home' => $homeProperties,
                'commercial' => $commercialProperties,
                'PG' => $PGProperties
            );
        }

        if ($role == 2) {
            $response['data']['nearbyProperties'] = $nearbyProperties;
        }
        if ($role != 1 && $role != 2) {
            $response['data']['nearbyProperties'] = $nearbyProperties;
        }
        return response()->json($response, 200);
    }

  public function guesthome(Request $request)
{
    // Retrieve user data from the request JSON
    $latitude = $request->input('latitude');
    $longitude = $request->input('longitude');
    $nearbyProperties = [];
    $steps = WhoweStepGuest::all();
    $testimonial = [];
    
    // Query nearby properties if latitude and longitude are provided
    if ($latitude !== null && $longitude !== null) {
        // Define the maximum distance for nearby properties (in kilometers)
        $maxDistance = 10;
        
        $nearbyProperties = WhowePropertyLocation::select('whowe_property_locations.*')
            ->selectRaw('(6371 * acos(
                cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) +
                sin(radians(?)) * sin(radians(latitude))
            )) AS distance', [$latitude, $longitude, $latitude])
            ->join('whowe_properties', 'whowe_property_locations.property_id', '=', 'whowe_properties.id')
            ->where('whowe_properties.is_active', 2)
            ->where('whowe_properties.status', 5)
            ->having('distance', '<=', $maxDistance)
            ->with(['property' => function ($query) {
                $query->with('media') // Eager load properties with their media
                      ->with(['ratings' => function($q) {
                          $q->selectRaw('property_id, AVG(rating) as rating')
                            ->groupBy('property_id');
                      }]);
            }])
            ->orderBy('whowe_property_locations.created_at', 'desc')
            ->take(5)
            ->get()
            ->map(function ($property) {
                if ($property->property && $property->property->ratings->isNotEmpty()) {
                    $property->property->rating = round($property->property->ratings[0]->rating, 1); // Round to 1 decimal place
                } else {
                    $property->property->rating = 0; // Default value if no ratings
                }
                unset($property->property->ratings); // Remove the temporary ratings relation
                return $property;
            });
    }
    
    $response = [
        'status' => 'Success',
        'statuscode' => 200,
        'message' => 'Homepage details retrieved successfully',
        'data' => [
            'steps' => $steps,
            'testimonial' => $testimonial,
            'banners' => WhoweBanner::all(),
            'homepageImage' => WhoweHomepageImage::first()
        ],
    ];
    
    $response['data']['nearbyProperties'] = $nearbyProperties;
    return response()->json($response, 200);
}


    // public function guesthome(Request $request)
    // {
    //     // Retrieve user data from the request JSON

    //     $latitude = $request->input('latitude');
    //     $longitude = $request->input('longitude');
    //     $nearbyProperties = [];
    //     $steps = WhoweStepGuest::all();
    //     $testimonial = [];


    //     // Query nearby properties if latitude and longitude are provided
    //     if ($latitude !== null && $longitude !== null) {
    //         // Define the maximum distance for nearby properties (in kilometers)
    //         $maxDistance = 10;


    // $nearbyProperties = WhowePropertyLocation::select('whowe_property_locations.*')
    //         ->selectRaw('(6371 * acos(
    //             cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) +
    //             sin(radians(?)) * sin(radians(latitude))
    //         )) AS distance', [$latitude, $longitude, $latitude])
    //         ->join('whowe_properties', 'whowe_property_locations.property_id', '=', 'whowe_properties.id')
    //           ->where('whowe_properties.is_active', 2)
    //         ->where('whowe_properties.status', 5)
    //         ->having('distance', '<=', $maxDistance)
    //         ->with(['property' => function ($query) {
    //             $query->with('media'); // Eager load properties with their media
    //         }])
    //         ->orderBy('whowe_property_locations.created_at', 'desc')
    //          ->take(5)
    //         ->get();
    //     }

    //     $response = [
    //         'status' => 'Success',
    //         'statuscode' => 200,
    //         'message' => 'Homepage details retrieved successfully',
    //         'data' => [

    //             'steps' => $steps,
    //             'testimonial' => $testimonial,


    //             'banners' => WhoweBanner::all(),
    //             'homepageImage' => WhoweHomepageImage::first()

    //         ],
    //     ];


    //     $response['data']['nearbyProperties'] = $nearbyProperties;

    //     return response()->json($response, 200);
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
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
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
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
