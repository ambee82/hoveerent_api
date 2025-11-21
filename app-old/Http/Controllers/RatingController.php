<?php

namespace App\Http\Controllers;

use App\Models\Rating;
use App\Models\RatingCategory;
use App\Models\RatingSubcategory;
use App\Models\WhoweEnrollment;
use App\Models\WhoweProperty;
use App\Models\{WhoweUsers,
    Verification,
    WhoweNotification
};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

use Carbon\Carbon;
use Exception;
use App\Http\Controllers\NotificationController;
class RatingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {


    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }
    // public function getRatingCategory(){

    //     try {
    //         // Get the authenticated user
    //         $user = Auth::user();

    //         // Check if the user is authenticated
    //         if (!$user) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Unauthorized',
    //             ], 401);
    //         }

    //         $categories = RatingCategory::with('subcategories')->get();

    //         // Transform the data as per the required format
    //         $result = $categories->map(function ($category) {
    //             return [
    //                 'id' => $category->id,
    //                 'star_rating' => $category->star_rating,
    //                 'category' => $category->category,
    //                 'subcategories' => $category->subcategories->map(function ($subcategory) {
    //                     return [
    //                         'id' => $subcategory->id,
    //                         'category_id' => $subcategory->category_id,
    //                         'subcategory' => $subcategory->subcategory,
    //                         'points' => $subcategory->points,
    //                         'status' => $subcategory->status,
    //                     ];
    //                 })
    //             ];
    //         });

    //         return response()->json([
    //             'status' => 'success',
    //             'statuscode' => 200,
    //             'message' => 'Rating categories retrieved successfully',
    //             'data' => $result,
    //         ]);


    //     } catch (\Exception $e) {
    //         // Handle any exceptions
    //         return response()->json([
    //             'status' => 'failed',
    //             'statuscode' => 400,
    //             'message' => $e->getMessage(),
    //         ], 500);
    //     }

    // }
    
     public function getRatingCategory($enrollment)
{
    try {
        // Get the authenticated user
        $user = Auth::user();

        // Check if the user is authenticated
        if (!$user) {
            return response()->json([
                'status' => 'failed',
                'statuscode' => 400,
                'message' => 'Unauthorized',
            ], 401);
        }

        $categories = RatingCategory::with('subcategories')->get();

        $ownerEnrollments = WhoweEnrollment::with([
            'property' => function ($query) {
                $query->select('id', 'property_name', 'short_name', 'category', 'size', 'property_type');
            },
            'property.location' => function ($query) {
                $query->select('property_id', 'street', 'city', 'state', 'country', 'pincode');
            },
            'property.media' => function ($query) {
                $query->select('property_id', 'file_path');
            },
            'property.propertyType' => function ($query) {
                $query->select('id', 'type');
            },
            'verification' => function ($query) {
                $query->select('id', 'job_status', 'occupant_type', 'no_of_occupants_adults', 'no_of_occupants_kids', 'has_disabled_person', 'dietary_preference', 'types_of_vehicle', 'companyName', 'companyType', 'OfficeRegistrationNumber', 'additional_information');
            }
        ]);

        // Adding the relationship based on the user's role
        if ($user->role == 1) {
            $ownerEnrollments->with([
                'tenant' => function ($query) {
                    $query->select('id', 'first_name', 'last_name', 'email', 'mobile_no', 'address1', 'address2', 'city', 'state', 'country', 'pincode', 'profile_images');
                }
            ]);
        } elseif ($user->role == 2) {
            $ownerEnrollments->with([
                'owner' => function ($query) {
                    $query->select('id', 'first_name', 'last_name', 'email', 'mobile_no', 'address1', 'address2', 'city', 'state', 'country', 'pincode', 'profile_images');
                }
            ]);
        }

        $ownerEnrollments = $ownerEnrollments->where('id', $enrollment)->get();

        // Correcting the owner/tenant assignment
        $ownerEnrollments->each(function ($enrollment) {
            // If tenant exists, change the key to owner
            if (isset($enrollment->tenant)) {
                $enrollment->owner = $enrollment->tenant;
                unset($enrollment->tenant);
            }
        });

        // Transform the data as per the required format
        $result = $categories->map(function ($category) {
            return [
                'id' => $category->id,
                'star_rating' => $category->star_rating,
                'category' => $category->category,
                'subcategories' => $category->subcategories->map(function ($subcategory) {
                    return [
                        'id' => $subcategory->id,
                        'category_id' => $subcategory->category_id,
                        'subcategory' => $subcategory->subcategory,
                        'points' => $subcategory->points,
                        'status' => $subcategory->status,
                        'type' => $subcategory->type,
                    ];
                })
            ];
        });

        return response()->json([
            'status' => 'success',
            'statuscode' => 200,
            'message' => 'Rating categories retrieved successfully',
            'data' => [
                'category' => $result,
                'enrollment' => $ownerEnrollments,
            ],
        ]);
    } catch (\Exception $e) {
        // Handle any exceptions
        return response()->json([
            'status' => 'failed',
            'statuscode' => 400,
            'message' => $e->getMessage(),
        ], 500);
    }
}

    
    // public function tenantRating(Request $request)
    // {
    //     try {
    //         // Get the authenticated user
    //         $user = Auth::user();

    //         // Check if the user is authenticated
    //         if (!$user) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Unauthorized',
    //             ], 401);
    //         }

    //         // Validate the request data
    //         $validatedData = $request->validate([
    //             'enrollment_id' => 'required|exists:whowe_enrollment,id',
    //             'quarter' => 'required|in:1,2,3,4',
    //             'rating' => 'required|numeric|between:0,5',
    //             'category_id' => 'required|exists:whowe_rating_categories,id',
    //             'subcategory_id' => 'required|exists:whowe_rating_subcategories,id',
    //             'reviews' => 'nullable'
    //         ]);

    //         // Find the enrollment
    //         $enrollment = WhoweEnrollment::find($validatedData['enrollment_id']);
    //         if (!$enrollment) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Enrollment id is invalid',
    //             ], 400);
    //         }

    //         $propertyId = $enrollment->property_id;
    //         $tenantId = $enrollment->tenant_id;
    //         $ownerId = $enrollment->owner_id;

    //         $authenticatedUserId = $user->id;
    //         if ($authenticatedUserId !== $tenantId) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Unauthorized: You are not authorized to rate this property',
    //             ], 400);
    //         }

    //         // Check if the property exists
    //         $property = WhoweProperty::find($propertyId);
    //         if (!$property) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Property not found',
    //             ], 400);
    //         }

    //         // Check if a rating already exists for the given enrollment, quarter, and role
    //         $existingRating = Rating::where('enrollment_id', $validatedData['enrollment_id'])
    //             ->where('quarter', $validatedData['quarter'])
    //             ->where('role', 1)
    //             ->first();

    //         if ($existingRating) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Rating already exists for this quarter',
    //             ], 400);
    //         }

    //         // Create a new rating
    //         $rating = Rating::create([
    //             'enrollment_id' => $validatedData['enrollment_id'],
    //             'quarter' => $validatedData['quarter'],
    //             'rating' => $validatedData['rating'],
    //             'reviews' => $validatedData['reviews'],
    //             'owner_id' => $ownerId,
    //             'tenant_id' => $tenantId,
    //             'property_id' => $propertyId,
    //             'category_id' => $validatedData['category_id'],
    //             'subcategory_id' => $validatedData['subcategory_id'],
    //             'role' => 1
    //         ]);

    //         $responseData = [
    //             'status' => 'success',
    //             'statuscode' => 200,
    //             'message' => 'Thank you for submitting your Rating!',
    //             'data' => $rating
    //         ];

    //         return response()->json($responseData, 200);

    //     } catch (\Exception $e) {
    //         // Handle any exceptions
    //         return response()->json([
    //             'status' => 'failed',
    //             'statuscode' => 500,
    //             'message' => $e->getMessage(),
    //         ], 500);
    //     }

    // }
    // public function ownerRating(Request $request)
    // {
    //     try {
    //         // Get the authenticated user
    //         $user = Auth::user();

    //         // Check if the user is authenticated
    //         if (!$user) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Unauthorized',
    //             ], 401);
    //         }
    //         $validatedData = $request->validate([
    //             'enrollment_id' => 'required|exists:whowe_enrollment,id',
    //             'quarter' => 'required|in:1,2,3,4',
    //             'rating' => 'required|numeric|between:0,5',
    //             'category_id' => 'required|exists:whowe_rating_categories,id',
    //             'subcategory_id' => 'required|exists:whowe_rating_subcategories,id',
    //             'reviews' => 'nullable'
    //         ]);

    //          $enrollment = WhoweEnrollment::find($validatedData['enrollment_id']);

    //          if (!$enrollment) {

    //              return response()->json([
    //                  'status' => 'failed',
    //                  'statuscode' => 400,
    //                  'message' => 'Enrollment id is invalid',
    //              ], 400);
    //          }
    //          $propertyId = $enrollment->property_id;
    //          $tenantId = $enrollment->tenant_id;
    //          $ownerId = $enrollment->owner_id;

    //          $authenticatedUserId = $user->id;

    //          if ($authenticatedUserId !== $ownerId) {
    //              return response()->json([
    //                  'status' => 'failed',
    //                  'statuscode' => 400,
    //                  'message' => 'Unauthorized: You are not a authorized user to rating this property',
    //              ], 400);
    //          }

    //          $property = WhoweProperty::find($propertyId);

    //          // Check if the property exists
    //          if (!$property) {
    //              return response()->json([
    //                  'status' => 'failed',
    //                  'statuscode' => 400,
    //                  'message' => 'Property not found',
    //              ], 400);
    //          }


    //         $rating = Rating::create([
    //           'enrollment_id' => $validatedData['enrollment_id'],
    //             'quarter' => $validatedData['quarter'],
    //             'rating' => $validatedData['rating'],
    //             'reviews' => $validatedData['reviews'],
    //             'owner_id' => $ownerId,
    //             'tenant_id' => $tenantId,
    //             'property_id' => $propertyId,
    //             'category_id' => $validatedData['category_id'],
    //             'subcategory_id' => $validatedData['subcategory_id'],
    //             'role'=>2
    //         ]);
    //         $responseData = [
    //             'status' => 'success',
    //             'statuscode' => 200,
    //             'message' => 'Thank you for submitting your Rating!',
    //             'data' => $rating
    //         ];

    //         return response()->json($responseData, 200);

    //     } catch (\Exception $e) {
    //         // Handle any exceptions
    //         return response()->json([
    //             'status' => 'failed',
    //             'statuscode' => 400,
    //             'message' => $e->getMessage(),
    //         ], 500);
    //     }
    // }
    
    //   public function tenantRating(Request $request)
    // {
    //     try {
    //         // Get the authenticated user
    //         $user = Auth::user();

    //         // Check if the user is authenticated
    //         if (!$user) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Unauthorized',
    //             ], 401);
    //         }

    //         // Validate the request data
    //         $validatedData = $request->validate([
    //             'enrollment_id' => 'required|exists:whowe_enrollment,id',
    //             'quarter' => 'required|in:1,2,3,4',
    //             'rating' => 'required|numeric|between:0,5',
    //             'category_id' => 'required|exists:whowe_rating_categories,id',
    //             'subcategory_id' => 'required|exists:whowe_rating_subcategories,id',
    //             'reviews' => 'nullable'
    //         ]);

    //         // Find the enrollment
    //         $enrollment = WhoweEnrollment::find($validatedData['enrollment_id']);
    //         if (!$enrollment) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Enrollment id is invalid',
    //             ], 400);
    //         }

    //         $propertyId = $enrollment->property_id;
    //         $tenantId = $enrollment->tenant_id;
    //         $ownerId = $enrollment->owner_id;

    //         $authenticatedUserId = $user->id;
    //         if ($authenticatedUserId !== $tenantId) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Unauthorized: You are not authorized to rate this property',
    //             ], 400);
    //         }

    //         // Check if the property exists
    //         $property = WhoweProperty::find($propertyId);
    //         if (!$property) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Property not found',
    //             ], 400);
    //         }

    //         // Check if a rating already exists for the given enrollment, quarter, and role
    //         $existingRating = Rating::where('enrollment_id', $validatedData['enrollment_id'])
    //             ->where('quarter', $validatedData['quarter'])
    //             ->where('role', 1)
    //             ->first();

    //         if ($existingRating) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Rating already exists for this quarter',
    //             ], 400);
    //         }


    //         $checkRating = Rating::where('enrollment_id',$request->enrollment_id)
    //         ->where('tenant_id',$user->id)
    //         ->where('role',1)
    //         ->first();
    //           if(empty($checkRating)){
    //             $rating = Rating::create([
    //                 'enrollment_id' => $validatedData['enrollment_id'],
    //                 'quarter' => $validatedData['quarter'],
    //                 'rating' => $validatedData['rating'],
    //                 'reviews' => $validatedData['reviews'],
    //                 'owner_id' => $ownerId,
    //                 'tenant_id' => $tenantId,
    //                 'property_id' => $propertyId,
    //                 'category_id' => $validatedData['category_id'],
    //                 'subcategory_id' => $validatedData['subcategory_id'],
    //                 'role' => 1
    //             ]);
    
    //             $responseData = [
    //                 'status' => 'success',
    //                 'statuscode' => 200,
    //                 'message' => 'Thank you for submitting your Rating!',
    //                 'data' => $rating
    //             ];
    
    //           }else{
    //             $responseData = [
    //                 'status' => 'Faild',
    //                 'statuscode' => 400,
    //                 'message' => 'This user has already rated this property.',
    //             ];
    //          }
    //         // Create a new rating
            
    //         return response()->json($responseData, 200);

    //     } catch (\Exception $e) {
    //         // Handle any exceptions
    //         return response()->json([
    //             'status' => 'failed',
    //             'statuscode' => 500,
    //             'message' => $e->getMessage(),
    //         ], 500);
    //     }

    // }
    
     public function tenantRating(Request $request)
    {
        try {
            // Get the authenticated user
            $user = Auth::user();

            // Check if the user is authenticated
            if (!$user) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized',
                ], 401);
            }

            // Validate the request data
            $validatedData = $request->validate([
                'enrollment_id' => 'required|exists:whowe_enrollment,id',
                // 'quarter' => 'required|in:1,2,3,4',
                'rating' => 'required|numeric|between:0,5',
                'category_id' => 'required|exists:whowe_rating_categories,id',
                'subcategory_id' => 'required|exists:whowe_rating_subcategories,id',
                'reviews' => 'nullable'
            ]);



            // Find the enrollment
            $enrollment = WhoweEnrollment::find($validatedData['enrollment_id']);
            if (!$enrollment) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment id is invalid',
                ], 400);
            }

            $propertyId = $enrollment->property_id;
            $tenantId = $enrollment->tenant_id;
            $ownerId = $enrollment->owner_id;

            $authenticatedUserId = $user->id;
            if ($authenticatedUserId !== $tenantId) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized: You are not authorized to rate this property',
                ], 400);
            }

            // Check if the property exists
            $property = WhoweProperty::find($propertyId);
            if (!$property) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Property not found',
                ], 400);
            }
            $count = Rating::where('enrollment_id', $validatedData['enrollment_id'])->where('role', 1)->count() ?? 0;
            $quarter = $count + 1;
            //  $eth = $quarter == 1 ? 'st' : 'nd';
             $eth = "";
            switch ($quarter) {
                case 1:
                    $eth = 'st';
                    break;
                case 2:
                    $eth = 'nd';
                    break;
                case 3:
                    $eth = 'rd';
                    break;
                case 4:
                    $eth = 'th';
                    break;
                default:
                    break;
            }
            // Check if a rating already exists for the given enrollment, quarter, and role
            if ($quarter <= 4) {
                


                $date = Carbon::parse($enrollment->start_date); // Parse the date
                $newDate = $date->addMonths($quarter * 3); // Add x months

                //  if (Carbon::now()->lessthan($newDate)) {

                   
                //     $message = "$quarter$eth quarter rating allowed on " . $newDate->toFormattedDateString();

                //     throw new Exception($message);
                // }
                
                //  dd($quarter,$date->toFormattedDateString(),$newDate->toFormattedDateString());

                $existingRating = Rating::where('enrollment_id', $validatedData['enrollment_id'])
                    ->where('quarter', $quarter)
                    ->where('role', 1)
                    ->first();

                if ($existingRating) {
                    return response()->json([
                        'status' => 'failed',
                        'statuscode' => 400,
                        'message' => 'Rating already exists for this quarter',
                    ], 400);
                } else {
                    // Create a new rating
                    $rating = Rating::create([
                        'enrollment_id' => $validatedData['enrollment_id'],
                        'quarter' => $quarter,
                        'rating' => $validatedData['rating'],
                        'reviews' => $validatedData['reviews'],
                        'owner_id' => $ownerId,
                        'tenant_id' => $tenantId,
                        'property_id' => $propertyId,
                        'category_id' => $validatedData['category_id'],
                        'subcategory_id' => $validatedData['subcategory_id'],
                        'role' => 1,
                        // 'type' => 'Tenant'
                    ]);
                    
                    
                    $sender = WhoweUsers::find($enrollment->owner_id);
                    $notification = WhoweNotification::create([
                        'tenant_id' => Auth::user()->id, // Assign the tenant's ID
                        'owner_id' =>  $ownerId, // Assign the owner's ID
                        'message' => "{$user->first_name} successfully rated for $quarter$eth quarter.",
                        'title' => "Tenant rated for {$property->property_name} ({$property->category})",
                        'module' => 'Rating',
                        'send_role' => 2,
                        'received_role' => 1,
                        'read' => 0,
                        'type' =>  $property->category,
                        'property_id' => $propertyId,
                    ]);

                    if ($sender) {
                        $notify = new NotificationController();
                        $notify->PushNotification("Tenant rated for {$property->property_name} ({$property->category})", "{$user->first_name} successfully rated for $quarter$eth quarter.", $sender->fcm_token);
                    }

                    $responseData = [
                        'status' => 'success',
                        'statuscode' => 200,
                        'message' => 'Thank you for submitting your Rating!',
                        'data' => $rating
                    ];

                    return response()->json($responseData, 200);
                }
            } else {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'You\'ve already completed ratings for all quarters.',
                ], 400);
            }
        } catch (\Exception $e) {
            // Handle any exceptions
            // dd($e);
            return response()->json([
                'status' => 'failed',
                'statuscode' => 500,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    // public function ownerRating(Request $request)
    // {
    //     try {
    //         // Get the authenticated user
    //         $user = Auth::user();

    //         // Check if the user is authenticated
    //         if (!$user) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Unauthorized',
    //             ], 401);
    //         }
    //         $validatedData = $request->validate([
    //             'enrollment_id' => 'required|exists:whowe_enrollment,id',
    //             'quarter' => 'required|in:1,2,3,4',
    //             'rating' => 'required|numeric|between:0,5',
    //             'category_id' => 'required|exists:whowe_rating_categories,id',
    //             'subcategory_id' => 'required|exists:whowe_rating_subcategories,id',
    //             'reviews' => 'nullable'
    //         ]);

    //          $enrollment = WhoweEnrollment::find($validatedData['enrollment_id']);

    //          if (!$enrollment) {

    //              return response()->json([
    //                  'status' => 'failed',
    //                  'statuscode' => 400,
    //                  'message' => 'Enrollment id is invalid',
    //              ], 400);
    //          }
    //          $propertyId = $enrollment->property_id;
    //          $tenantId = $enrollment->tenant_id;
    //          $ownerId = $enrollment->owner_id;

    //          $authenticatedUserId = $user->id;

    //          if ($authenticatedUserId !== $ownerId) {
    //              return response()->json([
    //                  'status' => 'failed',
    //                  'statuscode' => 400,
    //                  'message' => 'Unauthorized: You are not a authorized user to rating this property',
    //              ], 400);
    //          }

    //          $property = WhoweProperty::find($propertyId);

    //          // Check if the property exists
    //          if (!$property) {
    //              return response()->json([
    //                  'status' => 'failed',
    //                  'statuscode' => 400,
    //                  'message' => 'Property not found',
    //              ], 400);
    //          }

    //       $checkRating = Rating::where('enrollment_id',$request->enrollment_id)
    //       ->where('owner_id',$user->id)
    //       ->where('role',2)
    //       ->first();
    //          if(empty($checkRating)){
    //             $rating = Rating::create([
    //                 'enrollment_id' => $validatedData['enrollment_id'],
    //                  'quarter' => $validatedData['quarter'],
    //                  'rating' => $validatedData['rating'],
    //                  'reviews' => $validatedData['reviews'],
    //                  'owner_id' => $ownerId,
    //                  'tenant_id' => $tenantId,
    //                  'property_id' => $propertyId,
    //                  'category_id' => $validatedData['category_id'],
    //                  'subcategory_id' => $validatedData['subcategory_id'],
    //                  'role'=>2
    //              ]);
    //              $responseData = [
    //                 'status' => 'success',
    //                 'statuscode' => 200,
    //                 'message' => 'Thank you for submitting your Rating!',
    //                 'data' => $rating
    //             ];
    //          }else{
    //             $responseData = [
    //                 'status' => 'Faild',
    //                 'statuscode' => 400,
    //                 'message' => 'This user has already rated this property.',
    //             ];
    //          }

    //         return response()->json($responseData, 200);

    //     } catch (\Exception $e) {
    //         // Handle any exceptions
    //         return response()->json([
    //             'status' => 'failed',
    //             'statuscode' => 400,
    //             'message' => $e->getMessage(),
    //         ], 500);
    //     }
    // }
    
      public function ownerRating(Request $request)
    {
        try {
            // Get the authenticated user
            $user = Auth::user();

            // Check if the user is authenticated
            if (!$user) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized',
                ], 401);
            }
            $validatedData = $request->validate([
                'enrollment_id' => 'required|exists:whowe_enrollment,id',
                // 'quarter' => 'required|in:1,2,3,4',
                'rating' => 'required|numeric|between:0,5',
                'category_id' => 'required|exists:whowe_rating_categories,id',
                'subcategory_id' => 'required|exists:whowe_rating_subcategories,id',
                'reviews' => 'nullable'
            ]);

            $enrollment = WhoweEnrollment::find($validatedData['enrollment_id']);

            if (!$enrollment) {

                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment id is invalid',
                ], 400);
            }
            $propertyId = $enrollment->property_id;
            $tenantId = $enrollment->tenant_id;
            $ownerId = $enrollment->owner_id;

            $authenticatedUserId = $user->id;

            if ($authenticatedUserId !== $ownerId) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized: You are not a authorized user to rating this property',
                ], 400);
            }

            $property = WhoweProperty::find($propertyId);

            // Check if the property exists
            if (!$property) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Property not found',
                ], 400);
            }
            
             $count = Rating::where('enrollment_id', $validatedData['enrollment_id'])->where('role', 2)->count() ?? 0;
            $quarter = $count + 1;
            //   $eth = $quarter == 1 ? 'st' : 'nd';
 $eth = "";
            switch ($quarter) {
                case 1:
                    $eth = 'st';
                    break;
                case 2:
                    $eth = 'nd';
                    break;
                case 3:
                    $eth = 'rd';
                    break;
                case 4:
                    $eth = 'th';
                    break;
                default:
                    break;
            }
           if ($quarter <= 4) {


                $date = Carbon::parse($enrollment->start_date); // Parse the date
                $newDate = $date->addMonths($quarter * 3); // Add x months

                    // if (Carbon::now()->lessthan($newDate)) {
    
                      
                    //     $message = "$quarter$eth quarter rating allowed on " . $newDate->toFormattedDateString();
    
                    //     throw new Exception($message);
                    // }
                    
                    $existingRating = Rating::where('enrollment_id', $validatedData['enrollment_id'])
                    ->where('quarter', $quarter)
                    ->where('role', 2)
                    ->first();

                if ($existingRating) {
                    return response()->json([
                        'status' => 'failed',
                        'statuscode' => 400,
                        'message' => 'Rating already exists for this quarter',
                    ], 400);
                } else {
                    // Create a new rating
                    $rating = Rating::create([
                        'enrollment_id' => $validatedData['enrollment_id'],
                        'quarter' => $quarter,
                        'rating' => $validatedData['rating'],
                        'reviews' => $validatedData['reviews'],
                        'owner_id' => $ownerId,
                        'tenant_id' => $tenantId,
                        'property_id' => $propertyId,
                        'category_id' => $validatedData['category_id'],
                        'subcategory_id' => $validatedData['subcategory_id'],
                        'role' => 2,
                        // 'type' => 'Owner'
                    ]);
                    
                    $responseData = [
                        'status' => 'success',
                        'statuscode' => 200,
                        'message' => 'Thank you for submitting your Rating!',
                        'data' => $rating
                    ];
                    
                     $sender = WhoweUsers::find($enrollment->tenant_id);
                     $notification = WhoweNotification::create([
                        'tenant_id' => $tenantId, // Assign the tenant's ID
                        'owner_id' =>  $ownerId, // Assign the owner's ID
                        'message' => "{$user->first_name} successfully rated for  $quarter$eth quarter.",
                        'title' => "Owner rated for {$property->property_name} ({$property->category})",
                        'module' => 'Rating',
                        'send_role' => 1,
                        'received_role' => 2,
                        'read' => 0,
                        'type' =>  $property->category,
                        'property_id' => $propertyId,
                    ]);
                    if ($sender) {
                        $notify = new NotificationController();
                        $notify->PushNotification("Owner rated for {$property->property_name} ({$property->category})", "{$user->first_name} {$user->last_name} has rated the $quarter$eth quarter for $property->property_name.", $sender->fcm_token);
                    }


                    return response()->json($responseData, 200);
                }
            } else {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'You\'ve already completed ratings for all quarters.',
                ], 400);
            }

            // $checkRating = Rating::where('enrollment_id', $request->enrollment_id)
            //     ->where('owner_id', $user->id)
            //     ->where('role', 2)
            //     ->first();
            // if (empty($checkRating)) {
                // $rating = Rating::create([
                //     'enrollment_id' => $validatedData['enrollment_id'],
                //     'quarter' => $validatedData['quarter'],
                //     'rating' => $validatedData['rating'],
                //     'reviews' => $validatedData['reviews'],
                //     'owner_id' => $ownerId,
                //     'tenant_id' => $tenantId,
                //     'property_id' => $propertyId,
                //     'category_id' => $validatedData['category_id'],
                //     'subcategory_id' => $validatedData['subcategory_id'],
                //     'role' => 2
                // ]);
            //     $responseData = [
            //         'status' => 'success',
            //         'statuscode' => 200,
            //         'message' => 'Thank you for submitting your Rating!',
            //         'data' => $rating
            //     ];
            // } else {
            //     $responseData = [
            //         'status' => 'Faild',
            //         'statuscode' => 400,
            //         'message' => 'This user has already rated this property.',
            //     ];
            // }

            // return response()->json($responseData, 200);
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json([
                'status' => 'failed',
                'statuscode' => 400,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

//     public function getOwnerRating()
//     {
//         try {
//             $user = Auth::user();

//             if (!$user) {
//                 return response()->json([
//                     'status' => 'failed',
//                     'statuscode' => 400,
//                     'message' => 'Unauthorized',
//                 ], 401);
//             }

//           $latestProperty = WhoweProperty::where('user_id', $user->id)
//     ->whereHas('ratings') // Ensure that the property has at least one rating
//     ->orderBy('created_at', 'desc')
//     ->withCount(['ratings as overall_rating' => function ($query) {
//         $query->select(DB::raw('COALESCE(ROUND(AVG(rating), 1), 0)'));
//     }])
//     ->withCount(['ratings as user_count' => function ($query) {
//         $query->select(DB::raw('COUNT(DISTINCT tenant_id)'));
//     }])
//     ->first();

// // Now $latestProperty contains the latest property with ratings


//             if (!$latestProperty) {
//                 return response()->json([
//                     'status' => 'success',
//                     'statuscode' => 200,
//                     'message' => 'No properties found for the owner',
//                     'data' => []
//                 ], 200);
//             }

//             // Fetch all reviews for all properties of the owner
//             $allRatings = Rating::with([
//                 'property' => function ($query) {
//                     $query->select('id', 'property_name', 'short_name', 'category','size','expected_rent');
//                 },
//                 'property.location' => function ($query) {
//                     $query->select('property_id', 'street', 'city', 'state', 'country', 'pincode');
//                 },
//                 'property.media' => function ($query) {
//                     $query->select('property_id', 'file_path');
//                 },
//                 'property.propertyType' => function ($query) {
//                     $query->select('property_id', 'type');
//                 },
//                 'owner' => function ($query) {
//                     $query->select('id', 'first_name', 'last_name', 'whowe_id', 'role', 'profile_images'); // Add other required fields
//                 },
//             ])
//             ->where('owner_id', $user->id)
//             ->where('role', 1)
//             ->orderBy('created_at', 'desc') // Order by created_at to get the latest reviews
//             ->get();

//             if ($allRatings->isEmpty()) {
//                 return response()->json([
//                     'status' => 'success',
//                     'statuscode' => 200,
//                     'message' => 'No ratings found for the owner',
//                     'data' => []
//                 ], 200);
//             }

//             // Calculate overall average rating for all properties
//             $totalRatings = $allRatings->count();
//             $sumRatings = $allRatings->sum('rating');
//             $overallAverage = round($sumRatings / $totalRatings, 1);

//             // Group the ratings by tenant_id and get the latest 5 reviews
//             $latestReviews = $allRatings->take(5)->map(function ($review) {
//                 $subcategoryNames = RatingSubcategory::whereIn('id', $review->subcategory_id)->pluck('subcategory')->toArray();

//                 return [
//                     'review' => $review->reviews,
//                     'rating' => $review->rating,
//                     'status' => $review->status,
//                     'category' => $review->category ? $review->category->category : null,
//                     'subcategory' => $subcategoryNames,
//                     'quarter' => $review->quarter,

//                 ];
//             });
            
//   $bestRating = $allRatings->where('property_id', $latestProperty->id)->sortByDesc('rating')->first();
//             // Prepare the response data
//             $data = [
//                 'property_details' => [
//                     'id' => $latestProperty->id,
//                     'property_name' => $latestProperty->property_name,
//                     'short_name' => $latestProperty->short_name,
//                     'size' => $latestProperty->size,
//                     'expected_rent' => $latestProperty->expected_rent,
//                     'category' => $latestProperty->category,
//                     'location' => $latestProperty->location,
//                     'media' => $latestProperty->media,
//                     'propertyType' => $latestProperty->propertyType,
//                      'overall_rating' => (string)$latestProperty->overall_rating,
//     'user_count' => $latestProperty->user_count,
//                 ],
//                 'user_details' => [
//                     'id' => $user->id,
//                     'first_name' => $user->first_name,
//                     'last_name' => $user->last_name,
//                     'whowe_id' => $user->whowe_id,
//                     'role' => $user->role,
//                     'profile_images' => $user->profile_images,
//                 ],
//                 'rating_details' => [
//                     'rating' => $overallAverage,
//                     'user_count' => $allRatings->pluck('tenant_id')->unique()->count(),
//                     'latest_reviews' => $latestReviews,
//                      'best_rating' => $bestRating ? [
//                         [
//                             'rating' => $bestRating->rating,
//                             'review' => $bestRating->reviews,
//                             'category' => $bestRating->category ? $bestRating->category->category : null,
//                             'subcategory' => RatingSubcategory::whereIn('id', $bestRating->subcategory_id)->pluck('subcategory')->toArray(),
//                             'quarter' => $bestRating->quarter,
//                         ]
//                     ] : []
//                     //  'best_rating' => $bestRating ? [
//                     //     'rating' => $bestRating->rating,
//                     //     'reviews' => $bestRating->reviews,
//                     //     'category' => $bestRating->category ? $bestRating->category->category : null,
//                     //     'subcategory' => RatingSubcategory::whereIn('id', $bestRating->subcategory_id)->pluck('subcategory')->toArray(),
//                     //     'quarter' => $bestRating->quarter,
//                     // ] : null
//                 ],
//             ];

//             return response()->json([
//                 'status' => 'success',
//                 'statuscode' => 200,
//                 'message' => 'Ratings retrieved successfully',
//                 'data' => $data
//             ], 200);

//         } catch (\Exception $e) {
//             return response()->json([
//                 'status' => 'failed',
//                 'statuscode' => 500,
//                 'message' => $e->getMessage(),
//             ], 500);
//         }
//     }
// public function getOwnerRating()
// {
//     try {
//         $user = Auth::user();

//         if (!$user) {
//             return response()->json([
//                 'status' => 'failed',
//                 'statuscode' => 400,
//                 'message' => 'Unauthorized',
//             ], 401);
//         }

//         // Fetch the latest rating for the owner
//         $latestRating = Rating::where('owner_id', $user->id)->where('role',1)
//             ->orderBy('id', 'desc')
//             ->first();

//         if (!$latestRating) {
//             return response()->json([
//                 'status' => 'success',
//                 'statuscode' => 200,
//                 'message' => 'No ratings found for the owner',
//                 'data' => []
//             ], 200);
//         }

//         // Fetch the latest property for the owner
//         $latestProperty = WhoweProperty::where('id', $latestRating->property_id)
//          ->whereHas('ratings')
//                 ->orderBy('created_at', 'desc')
//                 ->withCount(['ratings as overall_rating' => function ($query) {
//                     $query->where('role',1)->select(DB::raw('COALESCE(ROUND(AVG(rating), 1), 0)'));
//                 }])
//                 // ->withCount(['ratings as user_count' => function ($query) {
//                 //     $query->where('role',1)->select(DB::raw('COUNT(DISTINCT tenant_id)'));
//                 // }])
//             ->first();
            
            
//         $SQL = DB::select("select COUNT(*) as user_count from (SELECT * FROM `whowe_rating` WHERE property_id = '$latestProperty->id' and role = 1 GROUP BY enrollment_id) as t1")[0]->user_count ?? 0;

 
//         if (!$latestProperty) {
//             return response()->json([
//                 'status' => 'success',
//                 'statuscode' => 200,
//                 'message' => 'No properties found for the tenant',
//                 'data' => []
//             ], 200);
//         }

//         // Fetch all ratings for the owner
//         $allRatings = Rating::with([
//             'property' => function ($query) {
//                 $query->select('id', 'property_name', 'short_name', 'category', 'size', 'expected_rent');
//             },
//             'property.location' => function ($query) {
//                 $query->select('property_id', 'street', 'city', 'state', 'country', 'pincode');
//             },
//             'property.media' => function ($query) {
//                 $query->select('property_id', 'file_path');
//             },
//             'property.propertyType' => function ($query) {
//                 $query->select('property_id', 'type');
//             },
//             'tenant' => function ($query) {
//                 $query->select('id', 'first_name', 'last_name', 'whowe_id', 'role', 'profile_images');
//             },
//         ])
//             ->where('owner_id', $user->id)
//             ->where('role', 1)
//             ->orderBy('created_at', 'desc')
//             ->get();
            
//       foreach($allRatings as $propertyId){
//           $PropertyId = $propertyId->property_id;
//       }
//         if ($allRatings->isEmpty()) {
//             return response()->json([
//                 'status' => 'success',
//                 'statuscode' => 200,
//                 'message' => 'No ratings found for the tenant',
//                 'data' => []
//             ], 200);
//         }

//         // Calculate overall average rating for all properties
//         $totalRatings = $allRatings->count();
//         $sumRatings = $allRatings->sum('rating');
//         $overallAverage = round($sumRatings / $totalRatings, 1);

//         // Group the ratings by tenant_id and get the latest 5 reviews
//         $latestReviews = $allRatings->take(5)->map(function ($review) {
//             $subcategoryNames = RatingSubcategory::whereIn('id', $review->subcategory_id)->pluck('subcategory')->toArray();

//             return [
//                 'review' => $review->reviews,
//                 'rating' => $review->rating,
//                 'status' => $review->status,
//                 'category' => $review->category ? $review->category->category : null,
//                 'subcategory' => $subcategoryNames,
//                 'quarter' => $review->quarter,
//             ];
//         });
        

//         // Find the best rating for the latest property
//         $bestRating = $allRatings->where('property_id', $PropertyId)->sortByDesc('rating')->first();

//         // Prepare the response data
//         $data = [
//             'property_details' => [
//                 'id' => $latestProperty->id,
//                 'property_name' => $latestProperty->property_name,
//                 'short_name' => $latestProperty->short_name,
//                 'size' => $latestProperty->size,
//                 'expected_rent' => $latestProperty->expected_rent,
//                 'category' => $latestProperty->category,
//                 'location' => $latestProperty->location,
//                 'media' => $latestProperty->media,
//                 'overall_rating' => (string)$latestProperty->overall_rating,
//                 'user_count' => $SQL,
//             ],
//             'user_details' => [
//                 'id' => $user->id,
//                 'first_name' => $user->first_name,
//                 'last_name' => $user->last_name,
//                 'whowe_id' => $user->whowe_id,
//                 'role' => $user->role,
//                 'profile_images' => $user->profile_images,
//             ],
//             'rating_details' => [
//                 'rating' => $overallAverage,
//                 'user_count' => $allRatings->pluck('enrollment_id')->unique()->count(),
//                 'latest_reviews' => $latestReviews,
//                  'best_rating' => $bestRating ? [
//                         [
//                             'rating' => $bestRating->rating,
//                             'review' => $bestRating->reviews,
//                             'category' => $bestRating->category ? $bestRating->category->category : null,
//                             'subcategory' => RatingSubcategory::whereIn('id', $bestRating->subcategory_id)->pluck('subcategory')->toArray(),
//                             'quarter' => $bestRating->quarter,
//                         ]
//                     ] : []
//             ],
//         ];

//         return response()->json([
//             'status' => 'success',
//             'statuscode' => 200,
//             'message' => 'Ratings retrieved successfully',
//             'data' => $data
//         ], 200);
//     } catch (\Exception $e) {
//         return response()->json([
//             'status' => 'failed',
//             'statuscode' => 500,
//             'message' => $e->getMessage(),
//         ], 500);
//     }
// }

public function getOwnerRating()
{
    try {
        $user = Auth::user();

        $user = Auth::user();
        if($user->role == 1){
          $role = 1;
        }else{
            $role = 2;  
        }

        if (!$user) {
            return response()->json([
                'status' => 'failed',
                'statuscode' => 400,
                'message' => 'Unauthorized',
            ], 401);
        }

        // Fetch the latest rating for the owner
        $latestRating = Rating::where('owner_id', $user->id)->where('role',$role)
            ->orderBy('id', 'desc')
            ->first();

        if (!$latestRating) {
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'No ratings found for the owner',
                'data' => []
            ], 200);
        }

        // Fetch the latest property for the owner
        $latestProperty = WhoweProperty::where('id', $latestRating->property_id)
         ->whereHas('ratings')
                ->orderBy('created_at', 'desc')
                ->withCount(['ratings as overall_rating' => function ($query) {
                    $query->where('role',1)->select(DB::raw('COALESCE(ROUND(AVG(rating), 1), 0)'));
                }])
                // ->withCount(['ratings as user_count' => function ($query) {
                //     $query->where('role',1)->select(DB::raw('COUNT(DISTINCT tenant_id)'));
                // }])
            ->first();
            
            
        $SQL = DB::select("select COUNT(*) as user_count from (SELECT * FROM `whowe_rating` WHERE property_id = '$latestProperty->id' and role = '$role' GROUP BY enrollment_id) as t1")[0]->user_count ?? 0;

 
        if (!$latestProperty) {
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'No properties found for the tenant',
                'data' => []
            ], 200);
        }

        // Fetch all ratings for the owner
        $allRatings = Rating::with([
            'property' => function ($query) {
                $query->select('id', 'property_name', 'short_name', 'category', 'size', 'expected_rent');
            },
            'property.location' => function ($query) {
                $query->select('property_id', 'street', 'city', 'state', 'country', 'pincode');
            },
            'property.media' => function ($query) {
                $query->select('property_id', 'file_path');
            },
            'property.propertyType' => function ($query) {
                $query->select('property_id', 'type');
            },
            'tenant' => function ($query) {
                $query->select('id', 'first_name', 'last_name', 'whowe_id', 'role', 'profile_images');
            },
        ])
            ->where('owner_id', $user->id)
            ->where('role', $role)
            ->orderBy('created_at', 'desc')
            ->get();
            
       foreach($allRatings as $propertyId){
           $PropertyId = $propertyId->property_id;
       }
        if ($allRatings->isEmpty()) {
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'No ratings found for the tenant',
                'data' => []
            ], 200);
        }

        // Calculate overall average rating for all properties
        $totalRatings = $allRatings->count();
        $sumRatings = $allRatings->sum('rating');
        $overallAverage = round($sumRatings / $totalRatings, 1);

        // Group the ratings by tenant_id and get the latest 5 reviews
        $latestReviews = $allRatings->take(5)->map(function ($review) {
            $subcategoryNames = RatingSubcategory::whereIn('id', $review->subcategory_id)->pluck('subcategory')->toArray();

            return [
                'review' => $review->reviews,
                'rating' => $review->rating,
                'status' => $review->status,
                'category' => $review->category ? $review->category->category : null,
                'subcategory' => $subcategoryNames,
                'quarter' => $review->quarter,
            ];
        });
        

        // Find the best rating for the latest property
        $bestRating = $allRatings->where('property_id', $PropertyId)->sortByDesc('rating')->first();

        // Prepare the response data

        if($latestProperty->category == 'PG' ){
            $expected_rent = !empty($latestProperty->pg_rent) ? explode(',', $latestProperty->pg_rent)[0] : null;
            // $property->pg_rent = !empty($property->pg_rent) ? explode(',', $property->pg_rent) : [];
         }else{
            $expected_rent =  $latestProperty->expected_rent;
         }

        $data = [
            'property_details' => [
                'id' => $latestProperty->id,
                'property_name' => $latestProperty->property_name,
                'short_name' => $latestProperty->short_name,
                'size' => $latestProperty->size,
                'expected_rent' => $expected_rent,
                'category' => $latestProperty->category,
                'location' => $latestProperty->location,
                'media' => $latestProperty->media,
                'overall_rating' => (string)$latestProperty->overall_rating,
                'user_count' => $SQL,
            ],
            'user_details' => [
                'id' => $user->id,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'whowe_id' => $user->whowe_id,
                'role' => $user->role,
                'profile_images' => $user->profile_images,
            ],
            'rating_details' => [
                'rating' => $overallAverage,
                'user_count' => $allRatings->pluck('enrollment_id')->unique()->count(),
                'latest_reviews' => $latestReviews,
                 'best_rating' => $bestRating ? [
                        [
                            'rating' => $bestRating->rating,
                            'review' => $bestRating->reviews,
                            'category' => $bestRating->category ? $bestRating->category->category : null,
                            'subcategory' => RatingSubcategory::whereIn('id', $bestRating->subcategory_id)->pluck('subcategory')->toArray(),
                            'quarter' => $bestRating->quarter,
                        ]
                    ] : []
            ],
        ];

        return response()->json([
            'status' => 'success',
            'statuscode' => 200,
            'message' => 'Ratings retrieved successfully',
            'data' => $data
        ], 200);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'failed',
            'statuscode' => 500,
            'message' => $e->getMessage(),
        ], 500);
    }
}




//   public function getTenantRating()
//     {
//         try {
//             $user = Auth::user();

//             if (!$user) {
//                 return response()->json([
//                     'status' => 'failed',
//                     'statuscode' => 400,
//                     'message' => 'Unauthorized',
//                 ], 401);
//             }

//             // Fetch the latest rating for the tenant
//             $latestRating = Rating::where('tenant_id', $user->id)
//                 ->orderBy('created_at', 'desc')
//                 ->first();

//             if (!$latestRating) {
//                 return response()->json([
//                     'status' => 'success',
//                     'statuscode' => 200,
//                     'message' => 'No ratings found for the tenant',
//                     'data' => []
//                 ], 200);
//             }

//             // Fetch the property based on the latest rating's property_id
//             // $latestProperty = WhoweProperty::where('id', $latestRating->property_id)
//             //     ->with(['location', 'media'])
//             //     ->first();

//             $latestProperty = WhoweProperty::where('id', $latestRating->property_id)
//                 ->whereHas('ratings') // Ensure that the property has at least one rating
//                 ->orderBy('created_at', 'desc')
//                 ->withCount(['ratings as overall_rating' => function ($query) {
//                     $query->where('role', 2)->select(DB::raw('COALESCE(ROUND(AVG(rating), 1), 0)'));
//                 }])
//                 // ->withCount(['ratings as user_count' => function ($query) {
//                 //     $query->select(DB::raw('COUNT(DISTINCT tenant_id)'));
//                 // }])
//                 ->first();
//             $SQL = DB::select("select COUNT(*) as user_count from (SELECT * FROM `whowe_rating` WHERE property_id = '$latestProperty->id'  GROUP BY enrollment_id) as t1")[0]->user_count ?? 0;
//             if (!$latestProperty) {
//                 return response()->json([
//                     'status' => 'success',
//                     'statuscode' => 200,
//                     'message' => 'No properties found for the tenant',
//                     'data' => []
//                 ], 200);
//             }

//             $allRatings = Rating::with([
//                 'property' => function ($query) {
//                     $query->select('id', 'property_name', 'short_name', 'category', 'size', 'expected_rent');
//                 },
//                 'property.location' => function ($query) {
//                     $query->select('property_id', 'street', 'city', 'state', 'country', 'pincode');
//                 },
//                 'property.media' => function ($query) {
//                     $query->select('property_id', 'file_path');
//                 },
//                 'property.propertyType' => function ($query) {
//                     $query->select('property_id', 'type');
//                 },
//                 'tenant' => function ($query) {
//                     $query->select('id', 'first_name', 'last_name', 'whowe_id', 'role', 'profile_images'); // Add other required fields
//                 },
//             ])
//                 ->where('tenant_id', $user->id)
//                 ->where('role', 2)
//                 ->orderBy('created_at', 'desc') // Order by created_at to get the latest reviews
//                 ->get();

//             if ($allRatings->isEmpty()) {
//                 return response()->json([
//                     'status' => 'success',
//                     'statuscode' => 200,
//                     'message' => 'No ratings found for the tenant',
//                     'data' => []
//                 ], 200);
//             }

//             // Calculate overall average rating for all properties
//             $totalRatings = $allRatings->count();
//             $sumRatings = $allRatings->sum('rating');
//             $overallAverage = round($sumRatings / $totalRatings, 1);

//             // Group the ratings by tenant_id and get the latest 5 reviews
//             $latestReviews = $allRatings->take(5)->map(function ($review) {
//                 $subcategoryNames = RatingSubcategory::whereIn('id', $review->subcategory_id)->pluck('subcategory')->toArray();

//                 return [
//                     'review' => $review->reviews,
//                     'rating' => $review->rating,
//                     'status' => $review->status,
//                     'category' => $review->category ? $review->category->category : null,
//                     'subcategory' => $subcategoryNames,
//                     'quarter' => $review->quarter,

//                 ];
//             });
//             $bestRating = $allRatings->where('property_id', $latestProperty->id)->sortByDesc('rating')->first();
//             // Prepare the response data
//             $data = [
//                 'property_details' => [
//                     'id' => $latestProperty->id,
//                     'property_name' => $latestProperty->property_name,
//                     'short_name' => $latestProperty->short_name,
//                     'size' => $latestProperty->size,
//                     'expected_rent' => $latestProperty->expected_rent,
//                     'category' => $latestProperty->category,
//                     'location' => $latestProperty->location,
//                     'media' => $latestProperty->media,
//                     'overall_rating' => (string)$latestProperty->overall_rating,
//                     'user_count' => $SQL,
//                 ],
//                 'user_details' => [
//                     'id' => $user->id,
//                     'first_name' => $user->first_name,
//                     'last_name' => $user->last_name,
//                     'whowe_id' => $user->whowe_id,
//                     'role' => $user->role,
//                     'profile_images' => $user->profile_images,
//                 ],
//                 'rating_details' => [
//                     'rating' => $overallAverage,
//                     'user_count' => $allRatings->pluck('enrollment_id')->unique()->count(),
//                     'latest_reviews' => $latestReviews,
//                     'best_rating' => $bestRating ? [
//                         [
//                             'rating' => $bestRating->rating,
//                             'review' => $bestRating->reviews,
//                             'category' => $bestRating->category ? $bestRating->category->category : null,
//                             'subcategory' => RatingSubcategory::whereIn('id', $bestRating->subcategory_id)->pluck('subcategory')->toArray(),
//                             'quarter' => $bestRating->quarter,
//                         ]
//                     ] : []
//                     // 'best_rating' => $bestRating ? [
//                     //         'rating' => $bestRating->rating,
//                     //         'review' => $bestRating->reviews,
//                     //         'category' => $bestRating->category ? $bestRating->category->category : null,
//                     //         'subcategory' => RatingSubcategory::whereIn('id', $bestRating->subcategory_id)->pluck('subcategory')->toArray(),
//                     //         'quarter' => $bestRating->quarter,
//                     //     ] : null
//                 ],
//             ];

//             return response()->json([
//                 'status' => 'success',
//                 'statuscode' => 200,
//                 'message' => 'Ratings retrieved successfully',
//                 'data' => $data
//             ], 200);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status' => 'failed',
//                 'statuscode' => 500,
//                 'message' => $e->getMessage(),
//             ], 500);
//         }
//     }

//   public function getTenantRating()
//     {
//         try {
//             $user = Auth::user();

//             if (!$user) {
//                 return response()->json([
//                     'status' => 'failed',
//                     'statuscode' => 400,
//                     'message' => 'Unauthorized',
//                 ], 401);
//             }

//             // Fetch the latest rating for the tenant
//             $latestRating = Rating::where('tenant_id', $user->id)->where('role',1)
//                 ->orderBy('id', 'desc')
//                 ->first();

//             if (!$latestRating) {
//                 return response()->json([
//                     'status' => 'success',
//                     'statuscode' => 200,
//                     'message' => 'No ratings found for the tenant',
//                     'data' => []
//                 ], 200);
//             }

//             // Fetch the property based on the latest rating's property_id
//             // $latestProperty = WhoweProperty::where('id', $latestRating->property_id)
//             //     ->with(['location', 'media'])
//             //     ->first();

//             $latestProperty = WhoweProperty::where('id', $latestRating->property_id)
//                 ->whereHas('ratings') // Ensure that the property has at least one rating
//                 ->orderBy('created_at', 'desc')
//                 ->withCount(['ratings as overall_rating' => function ($query) {
//                     $query->where('role', 1)->select(DB::raw('COALESCE(ROUND(AVG(rating), 1), 0)'));
//                 }])
//                 // ->withCount(['ratings as user_count' => function ($query) {
//                 //     $query->select(DB::raw('COUNT(DISTINCT tenant_id)'));
//                 // }])
//                 ->first();
//             $SQL = DB::select("select COUNT(*) as user_count from (SELECT * FROM `whowe_rating` WHERE property_id = '$latestProperty->id'  GROUP BY enrollment_id) as t1")[0]->user_count ?? 0;
//             if (!$latestProperty) {
//                 return response()->json([
//                     'status' => 'success',
//                     'statuscode' => 200,
//                     'message' => 'No properties found for the tenant',
//                     'data' => []
//                 ], 200);
//             }

//             $allRatings = Rating::with([
//                 'property' => function ($query) {
//                     $query->select('id', 'property_name', 'short_name', 'category', 'size', 'expected_rent');
//                 },
//                 'property.location' => function ($query) {
//                     $query->select('property_id', 'street', 'city', 'state', 'country', 'pincode');
//                 },
//                 'property.media' => function ($query) {
//                     $query->select('property_id', 'file_path');
//                 },
//                 'property.propertyType' => function ($query) {
//                     $query->select('property_id', 'type');
//                 },
//                 'tenant' => function ($query) {
//                     $query->select('id', 'first_name', 'last_name', 'whowe_id', 'role', 'profile_images'); // Add other required fields
//                 },
//             ])
//                 ->where('tenant_id', $user->id)
//                 ->where('role', 1)
//                 ->orderBy('created_at', 'desc') // Order by created_at to get the latest reviews
//                 ->get();

//             if ($allRatings->isEmpty()) {
//                 return response()->json([
//                     'status' => 'success',
//                     'statuscode' => 200,
//                     'message' => 'No ratings found for the tenant',
//                     'data' => []
//                 ], 200);
//             }

//             // Calculate overall average rating for all properties
//             $totalRatings = $allRatings->count();
//             $sumRatings = $allRatings->sum('rating');
//             $overallAverage = round($sumRatings / $totalRatings, 1);

//             // Group the ratings by tenant_id and get the latest 5 reviews
//             $latestReviews = $allRatings->take(5)->map(function ($review) {
//                 $subcategoryNames = RatingSubcategory::whereIn('id', $review->subcategory_id)->pluck('subcategory')->toArray();

//                 return [
//                     'review' => $review->reviews,
//                     'rating' => $review->rating,
//                     'status' => $review->status,
//                     'category' => $review->category ? $review->category->category : null,
//                     'subcategory' => $subcategoryNames,
//                     'quarter' => $review->quarter,

//                 ];
//             });
//             $bestRating = $allRatings->where('property_id', $latestProperty->id)->sortByDesc('rating')->first();
//             // Prepare the response data
//             $data = [
//                 'property_details' => [
//                     'id' => $latestProperty->id,
//                     'property_name' => $latestProperty->property_name,
//                     'short_name' => $latestProperty->short_name,
//                     'size' => $latestProperty->size,
//                     'expected_rent' => $latestProperty->expected_rent,
//                     'category' => $latestProperty->category,
//                     'location' => $latestProperty->location,
//                     'media' => $latestProperty->media,
//                     'overall_rating' => (string)$latestProperty->overall_rating,
//                     'user_count' => $SQL,
//                 ],
//                 'user_details' => [
//                     'id' => $user->id,
//                     'first_name' => $user->first_name,
//                     'last_name' => $user->last_name,
//                     'whowe_id' => $user->whowe_id,
//                     'role' => $user->role,
//                     'profile_images' => $user->profile_images,
//                 ],
//                 'rating_details' => [
//                     'rating' => $overallAverage,
//                     'user_count' => $allRatings->pluck('enrollment_id')->unique()->count(),
//                     'latest_reviews' => $latestReviews,
//                     'best_rating' => $bestRating ? [
//                         [
//                             'rating' => $bestRating->rating,
//                             'review' => $bestRating->reviews,
//                             'category' => $bestRating->category ? $bestRating->category->category : null,
//                             'subcategory' => RatingSubcategory::whereIn('id', $bestRating->subcategory_id)->pluck('subcategory')->toArray(),
//                             'quarter' => $bestRating->quarter,
//                         ]
//                     ] : []
//                     // 'best_rating' => $bestRating ? [
//                     //         'rating' => $bestRating->rating,
//                     //         'review' => $bestRating->reviews,
//                     //         'category' => $bestRating->category ? $bestRating->category->category : null,
//                     //         'subcategory' => RatingSubcategory::whereIn('id', $bestRating->subcategory_id)->pluck('subcategory')->toArray(),
//                     //         'quarter' => $bestRating->quarter,
//                     //     ] : null
//                 ],
//             ];

//             return response()->json([
//                 'status' => 'success',
//                 'statuscode' => 200,
//                 'message' => 'Ratings retrieved successfully',
//                 'data' => $data
//             ], 200);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status' => 'failed',
//                 'statuscode' => 500,
//                 'message' => $e->getMessage(),
//             ], 500);
//         }
//     }

public function getTenantRating()
    {
        try {
            $user = Auth::user();
             if($user->role == 1){
              $role = 1;
            }else{
                $role = 2;  
            }
            if (!$user) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized',
                ], 401);
            }

            // Fetch the latest rating for the tenant
            $latestRating = Rating::where('tenant_id', $user->id)->where('role', $role)
                ->orderBy('id', 'desc')
                ->first();

            if (!$latestRating) {
                return response()->json([
                    'status' => 'success',
                    'statuscode' => 200,
                    'message' => 'No ratings found for the tenant',
                    'data' => []
                ], 200);
            }

            // Fetch the property based on the latest rating's property_id
            // $latestProperty = WhoweProperty::where('id', $latestRating->property_id)
            //     ->with(['location', 'media'])
            //     ->first();

            $latestProperty = WhoweProperty::where('id', $latestRating->property_id)
                ->whereHas('ratings') // Ensure that the property has at least one rating
                ->orderBy('created_at', 'desc')
                ->withCount(['ratings as overall_rating' => function ($query) {
                    $query->where('role',2)->select(DB::raw('COALESCE(ROUND(AVG(rating), 1), 0)'));
                }])
                // ->withCount(['ratings as user_count' => function ($query) {
                //     $query->select(DB::raw('COUNT(DISTINCT tenant_id)'));
                // }])
                ->first();
            $SQL = DB::select("select COUNT(*) as user_count from (SELECT * FROM `whowe_rating` WHERE property_id = '$latestProperty->id'  GROUP BY enrollment_id) as t1")[0]->user_count ?? 0;
            if (!$latestProperty) {
                return response()->json([
                    'status' => 'success',
                    'statuscode' => 200,
                    'message' => 'No properties found for the tenant',
                    'data' => []
                ], 200);
            }

            $allRatings = Rating::with([
                'property' => function ($query) {
                    $query->select('id', 'property_name', 'short_name', 'category', 'size', 'expected_rent');
                },
                'property.location' => function ($query) {
                    $query->select('property_id', 'street', 'city', 'state', 'country', 'pincode');
                },
                'property.media' => function ($query) {
                    $query->select('property_id', 'file_path');
                },
                'property.propertyType' => function ($query) {
                    $query->select('property_id', 'type');
                },
                'tenant' => function ($query) {
                    $query->select('id', 'first_name', 'last_name', 'whowe_id', 'role', 'profile_images'); // Add other required fields
                },
            ])
                ->where('tenant_id', $user->id)
                ->where('role',$role)
                ->orderBy('created_at', 'desc') // Order by created_at to get the latest reviews
                ->get();

            if ($allRatings->isEmpty()) {
                return response()->json([
                    'status' => 'success',
                    'statuscode' => 200,
                    'message' => 'No ratings found for the tenant',
                    'data' => []
                ], 200);
            }

            // Calculate overall average rating for all properties
            $totalRatings = $allRatings->count();
            $sumRatings = $allRatings->sum('rating');
            $overallAverage = round($sumRatings / $totalRatings, 1);

            // Group the ratings by tenant_id and get the latest 5 reviews
            $latestReviews = $allRatings->take(5)->map(function ($review) {
                $subcategoryNames = RatingSubcategory::whereIn('id', $review->subcategory_id)->pluck('subcategory')->toArray();

                return [
                    'review' => $review->reviews,
                    'rating' => $review->rating,
                    'status' => $review->status,
                    'category' => $review->category ? $review->category->category : null,
                    'subcategory' => $subcategoryNames,
                    'quarter' => $review->quarter,

                ];
            });
            $bestRating = $allRatings->where('property_id', $latestProperty->id)->sortByDesc('rating')->first();
            // Prepare the response data
            if($latestProperty->category == 'PG' ){
                $expected_rent = !empty($latestProperty->pg_rent) ? explode(',', $latestProperty->pg_rent)[0] : null;
                // $property->pg_rent = !empty($property->pg_rent) ? explode(',', $property->pg_rent) : [];
             }else{
                $expected_rent =  $latestProperty->expected_rent;
             }
            $data = [
                'property_details' => [
                    'id' => $latestProperty->id,
                    'property_name' => $latestProperty->property_name,
                    'short_name' => $latestProperty->short_name,
                    'size' => $latestProperty->size,
                    'expected_rent' =>  $expected_rent,
                    'category' => $latestProperty->category,
                    'location' => $latestProperty->location,
                    'media' => $latestProperty->media,
                    'overall_rating' => (string)$latestProperty->overall_rating,
                    'user_count' => $SQL,
                ],
                'user_details' => [
                    'id' => $user->id,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'whowe_id' => $user->whowe_id,
                    'role' => $user->role,
                    'profile_images' => $user->profile_images,
                ],
                'rating_details' => [
                    'rating' => $overallAverage,
                    'user_count' => $allRatings->pluck('enrollment_id')->unique()->count(),
                    'latest_reviews' => $latestReviews,
                    'best_rating' => $bestRating ? [
                        [
                            'rating' => $bestRating->rating,
                            'review' => $bestRating->reviews,
                            'category' => $bestRating->category ? $bestRating->category->category : null,
                            'subcategory' => RatingSubcategory::whereIn('id', $bestRating->subcategory_id)->pluck('subcategory')->toArray(),
                            'quarter' => $bestRating->quarter,
                        ]
                    ] : []
                    // 'best_rating' => $bestRating ? [
                    //         'rating' => $bestRating->rating,
                    //         'review' => $bestRating->reviews,
                    //         'category' => $bestRating->category ? $bestRating->category->category : null,
                    //         'subcategory' => RatingSubcategory::whereIn('id', $bestRating->subcategory_id)->pluck('subcategory')->toArray(),
                    //         'quarter' => $bestRating->quarter,
                    //     ] : null
                ],
            ];

            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Ratings retrieved successfully',
                'data' => $data
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'failed',
                'statuscode' => 500,
                'message' => $e->getMessage(),
            ], 500);
        }
    }


public function getAllRatingsAndReviews()
{
    try {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => 'failed',
                'statuscode' => 400,
                'message' => 'Unauthorized',
            ], 401);
        }

        // Fetch star rating counts from the user's properties based on category_id
             if ($user->role == 1) {
    $starRatingCounts = Rating::join('whowe_rating_categories', 'whowe_rating.category_id', '=', 'whowe_rating_categories.id')
        ->where('whowe_rating.owner_id', $user->id)
        ->where('whowe_rating.role', 1)
        ->select('whowe_rating_categories.star_rating', DB::raw('COUNT(*) as count'))
        ->groupBy('whowe_rating_categories.star_rating')
        ->get();
} elseif ($user->role == 2) {
    $starRatingCounts = Rating::join('whowe_rating_categories', 'whowe_rating.category_id', '=', 'whowe_rating_categories.id')
        ->where('whowe_rating.tenant_id', $user->id)
        ->where('whowe_rating.role', 2) // Assuming role 2 is for tenants
        ->select('whowe_rating_categories.star_rating', DB::raw('COUNT(*) as count'))
        ->groupBy('whowe_rating_categories.star_rating')
        ->get();
}

        // Initialize the rating count array
        $ratingCountsByCategory = [
            '5_star' => 0,
            '4_star' => 0,
            '3_star' => 0,
            '2_star' => 0,
            '1_star' => 0,
        ];

        // Map star rating counts to the corresponding keys in the response array
        foreach ($starRatingCounts as $ratingCount) {
            $starRating = $ratingCount->star_rating;
            $count = $ratingCount->count;

            // Adjust the star rating mapping
            switch ($starRating) {
                case 1:
                    $ratingCountsByCategory['1_star'] += $count;
                    break;
                case 2:
                    $ratingCountsByCategory['2_star'] += $count;
                    break;
                case 3:
                    $ratingCountsByCategory['3_star'] += $count;
                    break;
                case 4:
                    $ratingCountsByCategory['4_star'] += $count;
                    break;
                case 5:
                    $ratingCountsByCategory['5_star'] += $count;
                    break;
            }
        }

        // Fetch ratings and reviews based on user's role
        if ($user->role == 1) {
            $ratings = Rating::with(['tenant', 'property'])
                ->where('owner_id', $user->id)
                ->where('role', 1)
                ->get();
        } elseif ($user->role == 2) {
            $ratings = Rating::with(['owner', 'property'])
                ->where('tenant_id', $user->id)
                ->where('role', 2)
                ->get();
        }

        if ($ratings->isEmpty()) {
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'No ratings found for the user',
                'data' => []
            ], 200);
        }

        // Calculate overall average rating for all properties
        $totalRatings = $ratings->count();
        $sumRatings = $ratings->sum('rating');
        $overallAverage = round($sumRatings / $totalRatings, 1);

        // Group reviews by user and quarter
        $reviewsByUser = $ratings->groupBy($user->role == 1 ? 'tenant_id' : 'owner_id')->map(function ($userRatings) {
            return $userRatings->groupBy('quarter');
        });

        // Extract review details with user information for each quarter for each user
        $reviews = [];

        foreach ($reviewsByUser as $userId => $reviewsByQuarter) {
            $userDetails = WhoweUsers::find($userId); // Fetch user details (tenant or owner based on role)
            $userReviews = [
                'quarter_1' => null,
                'quarter_2' => null,
                'quarter_3' => null,
                'quarter_4' => null,
            ];
            $latestUpdatedAt = null; // Initialize the updated_at field

            foreach ($reviewsByQuarter as $quarter => $reviewsData) {
                $review = $reviewsData->first();
                $subcategoryNames = RatingSubcategory::whereIn('id', $review->subcategory_id)->pluck('subcategory')->toArray();

                $quarterlyReviews = [
                    'review' => $review->reviews,
                    'rating' => $review->rating,
                    'status' => $review->status,
                    'category' => $review->category ? $review->category->category : null,
                    'subcategory' => $subcategoryNames,
                    'property_name' => $review->property ? $review->property->property_name : null, // Include property name
                    'created_at' => $review->created_at->toDateTimeString(),
                ];
                $userReviews['quarter_' . $quarter] = $quarterlyReviews;

                // Update the latest updated_at timestamp if the current one is more recent
                if (!$latestUpdatedAt || $review->updated_at > $latestUpdatedAt) {
                    $latestUpdatedAt = $review->updated_at;
                }
            }

            $userDetails = [
                'id' => $userDetails->id,
                'first_name' => $userDetails->first_name,
                'profile_image' => $userDetails->profile_images,
                'last_updated_review_date' => $latestUpdatedAt ? $latestUpdatedAt->toDateTimeString() : null,
            ];

            $reviews[] = [
                'user_details' => $userDetails,
                'reviews' => $userReviews,
            ];
        }

        // Return the response with rating counts, overall rating, and reviews
        return response()->json([
            'status' => 'success',
            'statuscode' => 200,
            'message' => 'Ratings and reviews retrieved successfully',
            'data' => [
                'rating' => $overallAverage,
                'user_count' => $user->role == 1 ? $ratings->pluck('tenant_id')->unique()->count() : ($user->role == 2 ? $ratings->pluck('owner_id')->unique()->count() : 0),
                'rating_counts_by_category' => $ratingCountsByCategory,
                'reviewList' => $reviews,
            ],
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'status' => 'failed',
            'statuscode' => 500,
            'message' => $e->getMessage(),
        ], 500);
    }
}




// public function getPropertyRatingsAndReviews(Request $request)
// {
//     try {
//         $user = Auth::user();

//         if (!$user) {
//             return response()->json([
//                 'status' => 'failed',
//                 'statuscode' => 400,
//                 'message' => 'Unauthorized',
//             ], 401);
//         }

//         $propertyId = $request->input('property_id');

//         // Fetch property details
//         $property = WhoweProperty::with([
//             'location' => function ($query) {
//                 $query->select('property_id', 'street', 'city', 'state', 'country', 'pincode');
//             },
//             'media' => function ($query) {
//                 $query->select('property_id', 'file_path');
//             }
//         ])->find($propertyId);

//         if (!$property) {
//             return response()->json([
//                 'status' => 'failed',
//                 'statuscode' => 404,
//                 'message' => 'Property not found',
//             ], 404);
//         }

//         // Fetch ratings and reviews for the property
//         $ratings = Rating::with([
//             $user->role == 1 ? 'tenant' : 'owner', // Fetch tenant if owner, and owner if tenant
//             'category' => function ($query) {
//                 $query->select('id', 'category');
//             }
//         ])
//         ->where('property_id', $propertyId)
//         ->get();

//         // Check if ratings array is empty
//         if ($ratings === null || $ratings->isEmpty()) {
//             return response()->json([
//                 'status' => 'success',
//                 'statuscode' => 200,
//                 'message' => 'No ratings found for the property',
//                 'data' => [
//                     'property_details' => $property,
//                     'reviews' => [],
//                     'overall_rating' => null,
//                     'user_count' => 0,
//                     'users' => null
//                 ]
//             ]);
//         }

//         // Calculate overall rating and count of users who gave ratings
//         $totalRatings = $ratings->count();
//         if ($totalRatings === 0) {
//             Log::info('Total ratings count is zero.');
//         }

//         $sumRatings = $ratings->sum('rating');
//         $overallRating = round($sumRatings / $totalRatings, 1);
//         $uniqueUserCount = $user->role == 1 ? $ratings->pluck('tenant_id')->unique()->count() : $ratings->pluck('owner_id')->unique()->count();

//         // Assuming you have a way to determine the current user, e.g., based on the most recent rating date
//         $currentUser = $ratings->sortByDesc('created_at')->first()->{($user->role == 1) ? 'tenant' : 'owner'};

//         $reviewsByUser = [
//             'current' => [
//                 'user_details' => [],
//                 'reviews' => [
//                     'quarter_1' => null,
//                     'quarter_2' => null,
//                     'quarter_3' => null,
//                     'quarter_4' => null,
//                 ]
//             ],
//             'history' => []
//         ];

//         $processedUserIds = [];

//         foreach ($ratings as $rating) {
//             if ($rating->{$user->role == 1 ? 'tenant' : 'owner'} === null) {
//                 Log::warning('Rating with null user found. Skipping.');
//                 continue; // Skip if user is null
//             }

//             $userId = $user->role == 1 ? $rating->tenant_id : $rating->owner_id;
//             $userDetails = [
//                 'id' => $rating->{$user->role == 1 ? 'tenant' : 'owner'}->id,
//                 'first_name' => $rating->{$user->role == 1 ? 'tenant' : 'owner'}->first_name,
//                 'last_name' => $rating->{$user->role == 1 ? 'tenant' : 'owner'}->last_name,
//                 'email' => $rating->{$user->role == 1 ? 'tenant' : 'owner'}->email,
//                 'profile_image' => $rating->{$user->role == 1 ? 'tenant' : 'owner'}->profile_images,
//                 'updated_at' => $rating->updated_at->toDateTimeString()
//             ];

//             $subcategoryNames = RatingSubcategory::whereIn('id', $rating->subcategory_id ?: [])->pluck('subcategory')->toArray();

//             $reviewDetails = [
//                 'review' => $rating->reviews,
//                 'rating' => $rating->rating,
//                 'status' => $rating->status,
//                 'category' => $rating->category ? $rating->category->category : null,
//                 'subcategory' => $subcategoryNames,
//                 'created_at' => $rating->created_at->toDateTimeString(),
//             ];

//             $quarter = 'quarter_' . $rating->quarter;

//             if ($userId == $currentUser->id) {
//                 if (empty($reviewsByUser['current']['user_details'])) {
//                     $reviewsByUser['current']['user_details'] = $userDetails;
//                 }
//                 $reviewsByUser['current']['reviews'][$quarter] = $reviewDetails;
//             } else {
//                 if (!in_array($userId, $processedUserIds)) {
//                     $userReviews = [
//                         'user_details' => $userDetails,
//                         'reviews' => [
//                             'quarter_1' => null,
//                             'quarter_2' => null,
//                             'quarter_3' => null,
//                             'quarter_4' => null,
//                         ]
//                     ];
//                     $reviewsByUser['history'][] = $userReviews;
//                     $processedUserIds[] = $userId;
//                 }
//                 foreach ($reviewsByUser['history'] as &$historyUser) {
//                     if ($historyUser['user_details']['id'] == $userId) {
//                         $historyUser['reviews'][$quarter] = $reviewDetails;
//                         break;
//                     }
//                 }
//             }
//         }

//         $data = [
//             'property_details' => [
//                 'id' => $property->id,
//                 'property_name' => $property->property_name,
//                 'short_name' => $property->short_name,
//                 'category' => $property->category,
//                 'size' => $property->size,
//                 'expected_rent' => $property->expected_rent,
//                 'location' => $property->location,
//                 'media' => $property->media
//             ],
//             'overall_rating' => (string)$overallRating,
//             'user_count' => $uniqueUserCount,
//             'users' => $reviewsByUser
//         ];

//         return response()->json([
//             'status' => 'success',
//             'statuscode' => 200,
//             'message' => 'Ratings and reviews retrieved successfully',
//             'data' => $data
//         ], 200);

//     } catch (\Exception $e) {
//         Log::error('Exception in getPropertyRatingsAndReviews: ' . $e->getMessage());
//         return response()->json([
//             'status' => 'failed',
//             'statuscode' => 500,
//             'message' => $e->getMessage(),
//         ], 500);
//     }
// }

 public function getPropertyRatingsAndReviews(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized',
                ], 401);
            }

            $propertyId = $request->input('property_id');

            // Fetch property details
            $property = WhoweProperty::with([
                'location' => function ($query) {
                    $query->select('property_id', 'street', 'city', 'state', 'country', 'pincode');
                },
                'media' => function ($query) {
                    $query->select('property_id', 'file_path');
                }
            ])->find($propertyId);

            if (!$property) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 404,
                    'message' => 'Property not found',
                ], 404);
            }
   $role = ($user->role == 1) ? 1 : 2;
            // Fetch ratings and reviews for the property
            $ratings = Rating::with([
                $user->role == 1 ? 'tenant' : 'owner', // Fetch tenant if owner, and owner if tenant
                'category' => function ($query) {
                    $query->select('id', 'category');
                }
            ])
                ->where('property_id', $propertyId)
                 ->where('role', $role)
                ->get();

            // Check if ratings array is empty
            if ($ratings === null || $ratings->isEmpty()) {
                return response()->json([
                    'status' => 'success',
                    'statuscode' => 200,
                    'message' => 'No ratings found for the property',
                    'data' => [
                        'property_details' => $property,
                        'reviews' => [],
                        'overall_rating' => null,
                        'user_count' => 0,
                        'users' => null
                    ]
                ]);
            }

            // Calculate overall rating and count of users who gave ratings
            $totalRatings = $ratings->count();
            if ($totalRatings === 0) {
                //Log::info('Total ratings count is zero.');
            }

            $sumRatings = $ratings->sum('rating');
            $overallRating = round($sumRatings / $totalRatings, 1);
            $uniqueUserCount = $user->role == 1 ? $ratings->pluck('enrollment_id')->unique()->count() : $ratings->pluck('enrollment_id')->unique()->count();

            // Assuming you have a way to determine the current user, e.g., based on the most recent rating date
            $currentUser = $ratings->sortByDesc('created_at')->first()->{($user->role == 1) ? 'tenant' : 'owner'};

            $reviewsByUser = [
                'current' => [
                    'user_details' => [],
                    'reviews' => [
                        'quarter_1' => null,
                        'quarter_2' => null,
                        'quarter_3' => null,
                        'quarter_4' => null,
                    ]
                ],
                'history' => []
            ];

            $processedUserIds = [];

            foreach ($ratings as $rating) {
                if ($rating->{$user->role == 1 ? 'tenant' : 'owner'} === null) {
                    // Log::warning('Rating with null user found. Skipping.');
                    continue; // Skip if user is null
                }

                $userId = $user->role == 1 ? $rating->tenant_id : $rating->owner_id;
                $userDetails = [
                    'id' => $rating->{$user->role == 1 ? 'tenant' : 'owner'}->id,
                    'first_name' => $rating->{$user->role == 1 ? 'tenant' : 'owner'}->first_name,
                    'last_name' => $rating->{$user->role == 1 ? 'tenant' : 'owner'}->last_name,
                    'email' => $rating->{$user->role == 1 ? 'tenant' : 'owner'}->email,
                    'profile_image' => $rating->{$user->role == 1 ? 'tenant' : 'owner'}->profile_images,
                    'updated_at' => $rating->updated_at->toDateTimeString()
                ];

                $subcategoryNames = RatingSubCategory::whereIn('id', $rating->subcategory_id ?: [])->pluck('subcategory')->toArray();

                $reviewDetails = [
                    'review' => $rating->reviews,
                    'rating' => $rating->rating,
                    'status' => $rating->status,
                    'category' => $rating->category ? $rating->category->category : null,
                    'subcategory' => $subcategoryNames,
                    'created_at' => $rating->created_at->toDateTimeString(),
                ];

                $quarter = 'quarter_' . $rating->quarter;

                if ($userId == $currentUser->id) {
                    if (empty($reviewsByUser['current']['user_details'])) {
                        $reviewsByUser['current']['user_details'] = $userDetails;
                    }
                    $reviewsByUser['current']['reviews'][$quarter] = $reviewDetails;
                } else {
                    if (!in_array($userId, $processedUserIds)) {
                        $userReviews = [
                            'user_details' => $userDetails,
                            'reviews' => [
                                'quarter_1' => null,
                                'quarter_2' => null,
                                'quarter_3' => null,
                                'quarter_4' => null,
                            ]
                        ];
                        $reviewsByUser['history'][] = $userReviews;
                        $processedUserIds[] = $userId;
                    }
                    foreach ($reviewsByUser['history'] as &$historyUser) {
                        if ($historyUser['user_details']['id'] == $userId) {
                            $historyUser['reviews'][$quarter] = $reviewDetails;
                            break;
                        }
                    }
                }
            }
            if($property->category == 'PG' ){
                $expected_rent = !empty($property->pg_rent) ? explode(',', $property->pg_rent)[0] : null;
                // $property->pg_rent = !empty($property->pg_rent) ? explode(',', $property->pg_rent) : [];
             }else{
                $expected_rent =  $property->expected_rent;
             }
            $data = [
                'property_details' => [
                    'id' => $property->id,
                    'property_name' => $property->property_name,
                    'short_name' => $property->short_name,
                    'category' => $property->category,
                    'size' => $property->size,
                    'expected_rent' => $property->expected_rent,
                    'location' => $property->location,
                    'media' => $property->media
                ],
                'overall_rating' => (string)$overallRating,
                'user_count' => $uniqueUserCount,
                'users' => $reviewsByUser
            ];

            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Ratings and reviews retrieved successfully',
                'data' => $data
            ], 200);
        } catch (\Exception $e) {
            // Log::error('Exception in getPropertyRatingsAndReviews: ' . $e->getMessage());
            return response()->json([
                'status' => 'failed',
                'statuscode' => 500,
                'message' => $e->getMessage(),
            ], 500);
        }
    }








    public function updateReview(Request $request)
    {
        // Validate the request data
        $request->validate([
            'property_id' => 'required|integer',
            'tenant_id' => 'required|integer',
            'quarter' => 'required|integer',
            'reviews' => 'required|string|max:255',
        ]);

        try {
            // Find the rating by property ID, tenant ID, and quarter
            $rating = Rating::where('property_id', $request->input('property_id'))
                ->where('tenant_id', $request->input('tenant_id'))
                ->where('quarter', $request->input('quarter'))
                ->first();

            if (!$rating) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 404,
                    'message' => 'Rating not found for the specified property, tenant, and quarter',
                ], 404);
            }

            // Update the reviews column
            $rating->reviews = $request->input('reviews');
            $rating->save();

            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Review updated successfully',

            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'failed',
                'statuscode' => 500,
                'message' => $e->getMessage(),
            ], 500);
        }
    }





    public function store(Request $request)
    {

    }
    public function show($id)
    {
        return Rating::findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $rating = Rating::findOrFail($id);

        $validatedData = $request->validate([
            'enrollment_id' => 'required|exists:whowe_enrollment,id',
            'property_id' => 'required|exists:whowe_properties,id',
            'owner_id' => 'required|exists:whowe_users,id',
            'tenant_id' => 'required|exists:whowe_users,id',
            'quarter' => 'required|in:Q1,Q2,Q3,Q4',
            'rating' => 'required|numeric|between:1,5',
          
            'reviews' => 'required|string',
            'status' => 'required|integer',
        ]);

        $rating->update($validatedData);

        return response()->json($rating);
    }


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }


    public function destroy($id)
    {
        $rating = Rating::findOrFail($id);
        $rating->delete();

        return response()->json(null, 204);
    }
    
     public function getTenantEnrolledproperties(Request $request)
    {
      
       try {
            // Get the authenticated tenant user
            $tenantId = auth()->user()->id;

          $enrolledProperties = WhoweEnrollment::where('tenant_id', $tenantId)
    ->with([
        'property' => function ($query) {
            $query->select('id', 'property_name', 'short_name', 'category', 'size', 'expected_rent');
        },
        'property.location' => function ($query) {
            $query->select('property_id', 'street', 'city', 'state', 'country', 'pincode');
        },
        'property.media' => function ($query) {
            $query->select('property_id', 'file_path');
        },
        'property.propertyType' => function ($query) {
            $query->select('property_id', 'type');
        }
    ])
    ->get();

// Initialize arrays for current and historical properties
$current = [];
$history = [];

foreach ($enrolledProperties as $enrollment) {
    $property = $enrollment->property;
    $propertyDetails = [
        'id' => $property->id,
        'property_name' => $property->property_name,
        'short_name' => $property->short_name,
        'category' => $property->category,
        'size' => $property->size,
        'expected_rent' => $property->expected_rent,
        'location' => $property->location,
        'media' => $property->media,
    ];

    // Fetch ratings for the property
  
     if (auth()->user()->role == 1) {
                    $role = 1;
                } else {
                    $role = 2;
                }
    $ratings = Rating::where('property_id', $property->id)->where('role',$role)->get();

    // Calculate overall rating and user count
    $totalRatings = $ratings->count();
    $sumRatings = $ratings->sum('rating');
    $overallRating = $totalRatings > 0 ? round($sumRatings / $totalRatings, 1) : null;
    $userCount = $ratings->pluck('tenant_id')->unique()->count();

    // Add overall rating and user count to the property details
    $propertyDetails['overall_rating'] = $overallRating;
    $propertyDetails['user_count'] = $userCount;

    // Check enrollment status to categorize properties
    if ($enrollment->status == 2) {
        $current[] = $propertyDetails;
    } elseif ($enrollment->status == 5) {
        $history[] = $propertyDetails;
    }
}

// At this point, $current contains all current properties and $history contains all historical properties


            // Return the response
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Enrolled properties retrieved successfully',
                'data' => [
                    'current' => $current,
                    'history' => $history,
                ],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'failed',
                'statuscode' => 500,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    
     public function getDetails(Request $request)
    {
        try {
            $user = Auth::user();
            $property_id = $request->property_id;

            // Retrieve property details with tenant_id
            $propertyDetails = WhoweEnrollment::select('id as enrollment_id', 'start_date', 'end_date', 'property_id', 'tenant_id')
                ->where('property_id', $property_id)
                ->get(); // Get the entire collection of records

           $data = [
                'Details' => []
                ];
            if ($propertyDetails->isEmpty()) {
                return response()->json([
                    'status' => 'Success',
                    'statuscode' => 200,
                    'message' => 'No tenant found',
                    'data' => $data,
                ], 200);
            }

            // Prepare an array to store combined results with unique tenant_id
            $combinedDetails = [];

            foreach ($propertyDetails as $property) {
                // Retrieve user details for each property
                $userDetails = WhoweUsers::select('first_name', 'last_name','profile_images')
                    ->where('id', $property->tenant_id)
                    ->first(); // Assuming tenant_id is unique, so we use first()

                if ($userDetails) {
                    // Check if tenant_id already exists in combinedDetails
                    if (!isset($combinedDetails[$property->tenant_id])) {
                        // Store property details and user details
                        $combinedDetails[$property->tenant_id] = array_merge($property->toArray(), $userDetails->toArray());
                    }
                } else {
                    // If no user details found, include property details only
                    if (!isset($combinedDetails[$property->tenant_id])) {
                        $combinedDetails[$property->tenant_id] = $property->toArray();
                    }
                }
            }

            // Convert associative array to indexed array
            $combinedDetails = array_values($combinedDetails);

            // Prepare the data as an array of objects
            $data = [
                'Details' => $combinedDetails,
            ];

            // Return a successful response
            return response()->json([
                'status' => 'Success',
                'statuscode' => 200,
                'message' => 'Get Property and User Details',
                'data' => $data,
            ], 200);
        } catch (\Exception $e) {
            // Handle any exceptions and return a failed response
            return response()->json([
                'status' => 'failed',
                'statuscode' => 500,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
//  public function GetOverallRating(Request $request){
//     try {
//         $user = Auth::user();
//         $tenant_id = $request->tenant_id;
//         $property_id = $request->property_id;

//         // Retrieve ratings with related enrollment and tenant information
//         $allRatings = Rating::with([
//             'enrollment' => function ($query) {
//                 $query->select('*');
//             },
//             'tenant' => function ($query) {
//                 $query->select('*'); // Add other required fields
//             },
//         ])
//         ->where('tenant_id', $tenant_id)
//         ->where('property_id', $property_id)
//         ->where('role', 1)
//         ->orderBy('created_at', 'desc')
//         ->get();

//         if ($allRatings->isEmpty()) {
//             return response()->json([
//                 'status' => 'success',
//                 'statuscode' => 200,
//                 'message' => 'No ratings found for the tenant',
//                 'data' => []
//             ], 200);
//         }

//         // Calculate overall average rating for all properties
//         $totalRatings = $allRatings->count();
//         $sumRatings = $allRatings->sum('rating');
//         $overallAverage = round($sumRatings / $totalRatings, 1);

//         // Get the latest 5 reviews
//         $latestReviews = $allRatings->take(5)->map(function ($review) {
//             $subcategoryIds = is_array($review->subcategory_id) ? $review->subcategory_id : explode(',', $review->subcategory_id);
//             $subcategoryNames = RatingSubcategory::whereIn('id', $subcategoryIds)->pluck('subcategory')->toArray();

//             return [
//                 'quarter_'.$review->quarter => [
//                 'review' => $review->reviews,
//                 'rating' => $review->rating,
//                 'created_at' => $review->created_at,
//                 'updated_at' => $review->updated_at,
//                 'status' => $review->status,
//                 'category' => $review->category ? $review->category->category : null,
//                 'subcategory' => $subcategoryNames,
//                 'quarter' => $review->quarter,
//                     ]
               
//             ];
//         });

//         // Retrieve enrollment details and associated verification
//         $enrollmentIds = $allRatings->pluck('enrollment_id')->unique();
//         $enrollments = WhoweEnrollment::whereIn('id', $enrollmentIds)->get()->keyBy('id');
        
//         // Retrieve verification details for the enrollments
//         $verificationIds = $enrollments->pluck('verification_id')->unique();
//         $verifications = Verification::whereIn('id', $verificationIds)->get();

//         // Prepare the verification details
//         // $verificationDetails = $verifications->map(function ($verification) {
//         //     return [
//         //         'verification_id' => $verification->id,
//         //         'details' => $verification, // or specific fields you need from $verification
//         //     ];
//         // });

//         $data = [
//             'user_details' => $allRatings,
//             'verification_details' => [
//                   'data' =>  $verifications
//                 ],
//             'rating_details' => [
//                 'rating' => $overallAverage,
//                 'user_count' => $allRatings->pluck('tenant_id')->unique()->count(),
//                 'reviews' => $latestReviews
//             ],
//         ];

//         return response()->json([
//             'status' => 'success',
//             'statuscode' => 200,
//             'message' => 'Ratings retrieved successfully',
//             'data' => $data
//         ], 200);
//     } catch (\Exception $e) {
//         // Handle any exceptions and return a failed response
//         return response()->json([
//             'status' => 'failed',
//             'statuscode' => 500,
//             'message' => $e->getMessage(),
//         ], 500);
//     }
// }


public function GetOverallRating(Request $request)
    {
        try {
            $user = Auth::user();
            $tenant_id = $request->tenant_id;
            $property_id = $request->property_id;
    
            // Retrieve ratings with related enrollment and tenant information
            $allRatings = Rating::with([
                'enrollment' => function ($query) {
                    $query->select('*');
                },
                'tenant' => function ($query) {
                    $query->select('*'); // Add other required fields
                },
            ])
            ->where('tenant_id', $tenant_id)
            ->where('property_id', $property_id)
            ->where('role', 2)
            ->orderBy('created_at', 'asc')
            ->get();
    
            // Check if ratings exist
            if ($allRatings->isEmpty()) {
                // If no ratings exist, fetch property details and verifications
    
                // Retrieve the enrollment data with associated tenant details
                $properties = WhoweEnrollment::with([
                    'tenant' => function ($query) {
                        $query->select('*'); // Add other required fields
                    },
                ])
                ->where('tenant_id', $tenant_id)
                ->where('property_id', $property_id)
                ->first();
    
                // Retrieve verification details for the enrollment
                $verifications = Verification::where('id', $properties->verification_id)->get();
    
                // Prepare the response data
                $UserDetails = [
                    [
                        'enrollment' => [
                            'id' => $properties->id,
                            'start_date' => $properties->start_date,
                            'end_date' => $properties->end_date,
                            'owner_id' => $properties->owner_id,
                            'tenant_id' => $properties->tenant_id,
                            'property_id' => $properties->property_id,
                            'verification_id' => $properties->verification_id,
                            'status' => $properties->status,
                            'reject_reason' => $properties->reject_reason,
                            'isCodeGenerated' => $properties->isCodeGenerated,
                            'initiate_role' => $properties->initiate_role,
                            'created_at' => $properties->created_at,
                            'updated_at' => $properties->updated_at,
                        ],
                        'tenant' => [
                            'id' => $properties->tenant->id,
                            'whowe_id' => $properties->tenant->whowe_id,
                            'first_name' => $properties->tenant->first_name,
                            'last_name' => $properties->tenant->last_name,
                            'dob' => $properties->tenant->dob,
                            'mobile_no' => $properties->tenant->mobile_no,
                            'email' => $properties->tenant->email,
                            'pincode' => $properties->tenant->pincode,
                            'profile_images' => $properties->tenant->profile_images,
                            'government_proof' => $properties->tenant->government_proof,
                            'government_proof_image' => $properties->tenant->government_proof_image,
                            'terms_accepted' => $properties->tenant->terms_accepted,
                            'service' => $properties->tenant->service,
                            'role' => $properties->tenant->role,
                            'subscription_plan_id' => $properties->tenant->subscription_plan_id,
                            'email_verified_at' => $properties->tenant->email_verified_at,
                            'otp' => $properties->tenant->otp,
                            'is_verified' => $properties->tenant->is_verified,
                            'is_active' => $properties->tenant->is_active,
                            'gender' => $properties->tenant->gender,
                            'address1' => $properties->tenant->address1,
                            'address2' => $properties->tenant->address2,
                            'city' => $properties->tenant->city,
                            'state' => $properties->tenant->state,
                            'country' => $properties->tenant->country,
                            'created_at' => $properties->tenant->created_at,
                            'updated_at' => $properties->tenant->updated_at,
                            'latitude' => $properties->tenant->latitude,
                            'longitude' => $properties->tenant->longitude,
                            'w_verfied' => $properties->tenant->w_verfied,
                            'fcm_token' => $properties->tenant->fcm_token,
                        ]
                    ],
                ];
                
                $responseData = [
                    'user_details' => $UserDetails,
                    'verification_details' => [
                        'data' => $verifications
                    ],
                    'rating_details' => null, // Add rating details if needed
                ];
                
                return response()->json([
                    'status' => 'success',
                    'statuscode' => 200,
                    'message' => 'No ratings found for the tenant',
                    'data' => $responseData
                ], 200);
                
                return response()->json([
                    'status' => 'success',
                    'statuscode' => 200,
                    'message' => 'No ratings found for the tenant',
                    'data' => [
                        'user_details' => $UserDetails,
                        'verification_details' => [
                            'data' => $verifications
                        ],
                        'rating_details' => []
                    ]
                ], 200);
            }
    
            // Calculate overall average rating for all properties
            $totalRatings = $allRatings->count(); 
            $overallAverage = $totalRatings > 0 ? round($allRatings->sum('rating') / $totalRatings, 1) : 0;
    
            // Get the latest 5 reviews
            $latestReviews = $allRatings->take(5)->map(function ($review) {
                $subcategoryIds = is_array($review->subcategory_id) ? $review->subcategory_id : explode(',', $review->subcategory_id);
                $subcategoryNames = RatingSubcategory::whereIn('id', $subcategoryIds)->pluck('subcategory')->toArray();
    
                return [
                    'quarter_' . $review->quarter => [
                        'review' => $review->reviews,
                        'rating' => $review->rating,
                        'created_at' => $review->created_at,
                        'updated_at' => $review->updated_at,
                        'status' => $review->status,
                        'category' => $review->category ? $review->category->category : null,
                        'subcategory' => $subcategoryNames,
                        'quarter' => $review->quarter,
                    ]
                ];
            });
    
            // Retrieve enrollment details and associated verification
            $enrollmentIds = $allRatings->pluck('enrollment_id')->unique();
            $enrollments = WhoweEnrollment::whereIn('id', $enrollmentIds)->get()->keyBy('id');
    
            // Retrieve verification details for the enrollments
            $verificationIds = $enrollments->pluck('verification_id')->unique();
            $verifications = Verification::whereIn('id', $verificationIds)->get();
    
            $data = [
                'user_details' => $allRatings,
                'verification_details' => [
                    'data' =>  $verifications
                ],
                'rating_details' => [
                    'rating' => $overallAverage,
                    'user_count' => $allRatings->pluck('tenant_id')->unique()->count(),
                    'reviews' => $latestReviews
                ],
            ];
    
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Ratings retrieved successfully',
                'data' => $data
            ], 200);
        } catch (\Exception $e) {
            // Handle any exceptions and return a failed response
            return response()->json([
                'status' => 'failed',
                'statuscode' => 500,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
