<?php

namespace App\Http\Controllers;

use App\Models\WhoweProperty;
use Illuminate\Support\Facades\Log;
use App\Models\WhoweUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Verification;
use App\Models\{
    WhoweNotification,
    PushNotification,
    WhowePropertyMedia,
    QrCodeGenerate,
    WhoweUser,
    whoweLog,
    WhoweEnrollment
};
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\File;
use App\Http\Controllers\NotificationController;

class VerificationController extends Controller
{
    protected $messaging;

    public function __construct()
    {
        $this->messaging = app('firebase.messaging');
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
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
    // public function store(Request $request)
    // {
    //     try {
    //         // Validate request data
    //         $validatedData = $request->validate([
    //             'user_id' => 'required',
    //             'property_id' => 'required',
    //             'job_status' => 'nullable',
    //             'occupant_type' => 'nullable',
    //             'no_of_occupants_adults' => 'nullable|integer',
    //             'no_of_occupants_kids' => 'nullable|integer',
    //             'has_disabled_person' => 'nullable|boolean',
    //             'dietary_preference' => 'nullable|string',
    //             'types_of_vehicle' => 'nullable',
    //             'companyName' => 'nullable|string',
    //             'companyType' => 'nullable|string',
    //             'officeRegistrationNumber' => 'nullable|string',
    //             'saveForLaterUse' => 'nullable|boolean',
    //             'additional_information' => 'nullable|string',
    //             // Add validation rules for other fields
    //              //=============== PG FILED ======================//
    //             'room_category' => 'nullable',
    //               'gender' => 'nullable',
    //         ]);



    //         // Retrieve the authenticated user
    //         $user = Auth::user();

    //         // Retrieve the subscription plan ID from the user table
    //         $subscriptionPlanId = $user->subscription_plan_id;

    //         // Determine the maximum allowed property verifications based on the subscription plan
    //         switch ($subscriptionPlanId) {
    //             case 1:
    //                 $maxPropertyVerifications = 2;
    //                 break;
    //             case 2:
    //                 $maxPropertyVerifications = 4;
    //                 break;
    //             case 3:
    //                 $maxPropertyVerifications = 8;
    //                 break;
    //             default:
    //                 $maxPropertyVerifications = null; // Handle the default case if needed
    //         }

    //         // Check if the user has reached the maximum allowed property verifications
    //         $currentPropertyVerificationsCount = $user->verifications()->where('status', 1)->count();
    //         // dd($currentPropertyVerificationsCount );die;
    //         if ($currentPropertyVerificationsCount >= $maxPropertyVerifications) {
    //             return response()->json([
    //                 'status' => 'error',
    //                 'status_code' => 400,
    //                 'message' => 'You have reached the maximum allowed property verifications for your subscription plan.'
    //             ], 400);
    //         }


    //         $validatedData['status'] = 0;
    //         $verification = Verification::updateOrCreate(
    //             [
    //                 'user_id' => $validatedData['user_id'],
    //                 'property_id' => $validatedData['property_id'],
    //                 //   'gender' => $request->gender,
    //             ],
    //             $validatedData
    //         );
    //         $PropertyType = WhoweProperty::where('id', $validatedData['property_id'])->first();
    //      if($request->resubmit == "resubmitted"){
    //         $title = 'Verification Form resubmitted' ;
    //         $message = "{$user->first_name} {$user->last_name} has resubmitted a verification form for {$PropertyType->property_name}.({$PropertyType->category})";
    //      }else{
    //         $title = 'Verification Form Submitted' ;
    //         $message = "{$user->first_name} {$user->last_name} has submitted a verification form for {$PropertyType->property_name}.({$PropertyType->category})" ;
    //      }
    //         $propertyOwnerId = $verification->property->user_id;
    //         $tenant = WhoweUsers::where('id',  $PropertyType->user_id)->first();
    //         $notification = WhoweNotification::create([
    //             'tenant_id' => $verification->user_id,
    //             'owner_id' => $propertyOwnerId,
    //             'message' =>  $message,
    //             'title' => $title,
    //             'module' => 'Verification',
    //             'send_role' => 2,
    //             'received_role' => 1,
    //             'read' => 0,
    //             'type' =>  $PropertyType->category,
    //             'property_id' => $validatedData['property_id']
    //         ]);
    //         $ReceiverName = WhoweUsers::where('id', $verification->user_id)->first();
    //         $datetime = new \DateTime('now', new \DateTimeZone('Asia/Kolkata'));

    //         $whowelog = whoweLog::where('verification_id', $verification->id)
    //             ->where('title', 'Verification Request Rejected')
    //             ->orwhere('title', 'Verification Query')
    //             ->where('property_id', $verification->property_id)
    //             ->latest()
    //             ->first();

    //         if ($whowelog) {
    //             $whowelog->update([
    //                 'answer' => $request->commands,
    //             ]);
    //         }
    //         $property = WhoweProperty::find($verification->property_id);
    //         $deviceToken = $request->input('fcm_token');
    //         $propertyImage = WhowePropertyMedia::where('property_id', $verification->property_id)->first();
          
    //         if (!empty($tenant->fcm_token)) {
    //             $token =  $tenant->fcm_token;
    //         } else {
    //             $token = "d0I6SVkZRE2T8yGx10hxIf:APA91bEkgwDJXsPQAEgN3R7Vdf_o9_H4bprCOqpaOO-naRVSpLymZrAkJ_HV2sGAHg87_7WxWCDLaja0SFBacre5xNsMJBRWrWVctWaW9PEVaEWLyTAUvyp4uOKBOTgapDXCzUaH9mNX";
    //         }
    
    //         // Check if property, property image, and tenant exist
    //         if (!$property || !$propertyImage || !$tenant) {
    //             return response()->json(['error' => 'Invalid data provided'], 404);
    //         }
    
    //         // Prepare the notification data
    //         $title =  $title;
    //         $body =  $message;
    //         $image = $propertyImage->file_path;
    
    //         //if ($tenant->platform == "ANDROID") {
    //             $notify = new NotificationController();
    //             $response = $notify->PushNotification($title, $body, $token, $image);
    
    //             $messageId = $response['name'] ?? null;
    
    //             // // Create the PushNotification record
    //             $acceptNotification = PushNotification::create([
    //                 'user_id' => Auth::id(), // Assign the owner's ID
    //                 'property_id' => $verification->property_id,
    //                 'title' => $title,
    //                 'body' => $body,
    //                 'message_id' => $messageId,
    //                 'role' => 'Verification Accepted',
    //             ]);
    //         //}
           
    //         // Return a JSON response with the newly created verification tenant information
    //         return response()->json([
    //             'status' => 'success',
    //             'status_code' => 200,
    //             'message' => 'Verification tenant information added successfully.',
    //             'data' => [
    //                 'verification_tenant_information_id' => $verification->id,
    //                 'notification_id' => $notification->id
    //             ]
    //         ], 200);
    //     } catch (\Exception $e) {
    //         // Handle exceptions and return an error response
    //         return response()->json([
    //             'status' => 'error',
    //             'status_code' => 500,
    //             'message' => 'Failed to add verification tenant information.',
    //             'error' => $e->getMessage()
    //         ], 500);
    //     }
    // }
    
    public function store(Request $request)
    {
        try {
            // Validate request data
            $validatedData = $request->validate([
                'user_id' => 'required',
                'property_id' => 'required',
                'job_status' => 'nullable',
                'occupant_type' => 'nullable',
                'no_of_occupants_adults' => 'nullable|integer',
                'no_of_occupants_kids' => 'nullable|integer',
                'has_disabled_person' => 'nullable|boolean',
                'dietary_preference' => 'nullable|string',
                'types_of_vehicle' => 'nullable',
                'companyName' => 'nullable|string',
                'companyType' => 'nullable|string',
                'officeRegistrationNumber' => 'nullable|string',
                'saveForLaterUse' => 'nullable|boolean',
                'additional_information' => 'nullable|string',
                // 'officeRegistrationNumber' => 'nullable|string',
                // Add validation rules for other fields
                 //=============== PG FILED ======================//
                'room_category' => 'nullable',
                  'gender' => 'nullable',
            ]);



            // Retrieve the authenticated user
            $user = Auth::user();

            // Retrieve the subscription plan ID from the user table
            $subscriptionPlanId = $user->subscription_plan_id;

            // Determine the maximum allowed property verifications based on the subscription plan
            switch ($subscriptionPlanId) {
                case 1:
                    $maxPropertyVerifications = 2;
                    break;
                case 2:
                    $maxPropertyVerifications = 4;
                    break;
                case 3:
                    $maxPropertyVerifications = 8;
                    break;
                default:
                    $maxPropertyVerifications = null; // Handle the default case if needed
            }

            // Check if the user has reached the maximum allowed property verifications
            $currentPropertyVerificationsCount = $user->verifications()->where('status', 1)->count();
            // dd($currentPropertyVerificationsCount );die;
            if ($currentPropertyVerificationsCount >= $maxPropertyVerifications) {
                return response()->json([
                    'status' => 'error',
                    'status_code' => 400,
                    'message' => 'You have reached the maximum allowed property verifications for your subscription plan.'
                ], 400);
            }
            $verificationCheck = Verification::where('user_id', $validatedData['user_id'])
            ->where('property_id', $validatedData['property_id'])
            ->first();
        
        if (!$verificationCheck) {
            // First submission: initialize resubmit_count to 1
            $validatedData['resubmit_count'] = 1;
            $validatedData['status'] = 0;
        } elseif ($verificationCheck->resubmit_count < 4) {
            // Increment resubmit_count for subsequent submissions
            $validatedData['resubmit_count'] = $verificationCheck->resubmit_count + 1;
            $validatedData['status'] = 0;
        } else {
            
            $verificationCheck->update(['status' => 3 , 'reject_reason' => "You've reached the 4-time resubmission limit"  ]);
            $propertyOwnerId = $verificationCheck->property->user_id ?? null;
            $property = WhoweProperty::find($validatedData['property_id']);
            $tenant = WhoweUsers::find($property->user_id ?? null);
            
            // $notification = WhoweNotification::create([
            //     'tenant_id' => $verificationCheck->user_id,
            //     'owner_id' => $propertyOwnerId,
            //     'message' => "Verification already resubmitted 4 times.",
            //     'title' => "Verification Count",
            //     'module' => 'Verification',
            //     'send_role' => 2,
            //     'received_role' => 1,
            //     'read' => 0,
            //     'type' => $property->category ?? 'Unknown',
            //     'property_id' => $validatedData['property_id']
            // ]);
            // Exceeded the maximum resubmission limit
            return response()->json([
                'status' => 'failure',
                'status_code' => 400,
                'message' => 'Verification already resubmitted 4 times.',
            ], 400);
        }
        
        // Create or update the verification record
         $verification = Verification::where('user_id', $validatedData['user_id'])
        ->where('property_id', $validatedData['property_id'])
        ->where('status', '!=', 4)
        ->first();
    
    if ($verification) {
        // Update the existing record
        $verification->update($validatedData);
    } else {
        // Create a new record
        $verification = Verification::create($validatedData);
    }
        // $verification = Verification::updateOrCreate(
        //     [
        //         'user_id' => $validatedData['user_id'],
        //         'property_id' => $validatedData['property_id'],
        //     ],
        //     $validatedData
        // );
        
        $PropertyType = WhoweProperty::where('id', $validatedData['property_id'])->first();
        if ($request->resubmit == "resubmitted") {
            $title = "Verification form resubmitted  for {$PropertyType->property_name}({$PropertyType->category})";
            $message = "{$user->first_name} resubmitted a verification form successfully.";
        } else {
            $title = "Verification form submitted  for {$PropertyType->property_name}({$PropertyType->category})";
            $message = "{$user->first_name} submitted a verification form successfully.";
        }
        // $title = $request->resubmit == "resubmitted"
        //     ? 'Verification Form resubmitted'
        //     : "Verification form submitted  for {$PropertyType->property_name}.({$PropertyType->category})";
        
        // $message = "{$user->first_name} {$user->last_name} has " . 
        //            ($request->resubmit == "resubmitted" ? "resubmitted" : "submitted") . 
        //            " {$PropertyType->property_name} submitted a verification form successfully.";
        
        $propertyOwnerId = $verification->property->user_id;
        $tenant = WhoweUsers::where('id', $PropertyType->user_id)->first();
        
        $notification = WhoweNotification::create([
            'tenant_id' => $verification->user_id,
            'owner_id' => $tenant->id,
            'message' => $message,
            'title' => $title,
            'module' => 'Verification',
            'send_role' => 2,
            'received_role' => 1,
            'read' => 0,
            'type' => $PropertyType->category,
            'property_id' => $validatedData['property_id']
        ]);
        
        $whowelog = whoweLog::where('verification_id', $verification->id)
            ->where('title', 'Verification Request Rejected')
            ->orWhere('title', 'Verification Query')
            ->where('property_id', $verification->property_id)
            ->latest()
            ->first();
        
        if ($whowelog) {
            $whowelog->update(['answer' => $request->commands]);
        }
        
        $property = WhoweProperty::find($verification->property_id);
        $propertyImage = WhowePropertyMedia::where('property_id', $verification->property_id)->first();
        
        if (!$property || !$propertyImage || !$tenant) {
            return response()->json(['error' => 'Invalid data provided'], 404);
        }
        
        $token = $tenant->fcm_token ?? "default_token";
        $title = $title;
        $body = $message;
        $image = $propertyImage->file_path;
        
        $notify = new NotificationController();
        $response = $notify->PushNotification($title, $body, $token, $image);
        
        $messageId = $response['name'] ?? null;
        
        PushNotification::create([
            'user_id' => Auth::id(),
            'property_id' => $verification->property_id,
            'title' => $title,
            'body' => $body,
            'message_id' => $messageId,
            'role' => 'Verification Accepted',
        ]);
        
        return response()->json([
            'status' => 'success',
            'status_code' => 200,
            'message' => 'Verification tenant information added successfully.',
            'data' => [
                'verification_tenant_information_id' => $verification->id,
                'notification_id' => $notification->id
            ]
        ], 200);
        

           
        } catch (\Exception $e) {
            // Handle exceptions and return an error response
            return response()->json([
                'status' => 'error',
                'status_code' => 500,
                'message' => 'Failed to add verification tenant information.',
                'error' => $e->getMessage()
            ], 500);
        }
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
    public function update(Request $request, $id)
    {
        // Check if the user is authenticated
        if (!Auth::check()) {
            return response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => 'Unauthorized: You must be authenticated to perform this action.'
            ], 400);
        }

        // Find the verification by ID
        $verification = Verification::findOrFail($id);

        // Check if the user is authorized to update the verification
        if ($verification->user_id != Auth::id()) {
            return response()->json([
                'status' => 'error',
                'statuscode' => 403,
                'message' => 'Forbidden: You are not authorized to update this verification.'
            ], 403);
        }

        // Resend the verification by setting its status back to 0 (pending)

        $verification->status = 0;
        $verification->save();
        $PropertyType = WhoweProperty::where('id', $verification->property_id)->first();
        $propertyOwnerId = $verification->property->user_id;
        $tenant = WhoweUsers::find($PropertyType->user_id);
        $notification = WhoweNotification::create([
            'tenant_id' => $verification->user_id,
            'owner_id' => $propertyOwnerId,
            'message' => "{$tenant->first_name} has re-requested the verification form.",
            'title' => "Verification form re-requested for {$PropertyType->property_name}({$PropertyType->category})",
            'module' => 'Verification',
            'send_role' => 2,
            'received_role' => 1,
            'read' => 0,
            'type' =>  $PropertyType->category,
            'property_id' =>  $verification->property_id
        ]);
        $property = WhoweProperty::find($verification->property_id);
        $deviceToken = $request->input('fcm_token');
        $propertyImage = WhowePropertyMedia::where('property_id', $verification->property_id)->first();
      
        if (!empty($tenant->fcm_token)) {
            $token =  $tenant->fcm_token;
        } else {
            $token = "d0I6SVkZRE2T8yGx10hxIf:APA91bEkgwDJXsPQAEgN3R7Vdf_o9_H4bprCOqpaOO-naRVSpLymZrAkJ_HV2sGAHg87_7WxWCDLaja0SFBacre5xNsMJBRWrWVctWaW9PEVaEWLyTAUvyp4uOKBOTgapDXCzUaH9mNX";
        }

        // Check if property, property image, and tenant exist
        if (!$property || !$propertyImage || !$tenant) {
            return response()->json(['error' => 'Invalid data provided'], 404);
        }

        // Prepare the notification data
        $title = "Verification form re-requested for {$PropertyType->property_name}({$PropertyType->category})";
        $body = "{$tenant->first_name} has re-requested the verification form.";
        $image = $propertyImage->file_path;

        //if ($tenant->platform == "ANDROID") {
            $notify = new NotificationController();
            $response = $notify->PushNotification($title, $body, $token, $image);

            $messageId = $response['name'] ?? null;

            // // Create the PushNotification record
            $acceptNotification = PushNotification::create([
                'user_id' => Auth::id(), // Assign the owner's ID
                'property_id' => $verification->property_id,
                'title' => $title,
                'body' => $body,
                'message_id' => $messageId,
                'role' => 'Verification Accepted',
            ]);
        //}

        return response()->json([
            'status' => 'success',
            'status_code' => 200,
            'message' => 'Verification tenant information resent successfully.',
            'data' => [
                'verification_tenant_information_id' => $verification->id,
                'notification_id' => $notification->id,
                // 'message_id' => $messageId
            ]
        ], 200);
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
    // public function getTenantVerificationProperties()
    // {
    //     try {
    //         // Retrieve the authenticated user
    //         $user = Auth::user();

    //         // Retrieve verifications with properties including their categories
    //         $verificationsWithProperties = $user->verifications()->with('user','property', 'property.location', 'property.media')->get();

    //         // Initialize arrays to separate verifications
    //         $verificationsByCategoryAndStatus = [
    //             'home' => [
    //                 'pending' => [],
    //                 'accepted' => [],
    //                 'rejected' => [],
    //                 'blocked' => []
    //             ],
    //             'commercial' => [
    //                 'pending' => [],
    //                 'accepted' => [],
    //                 'rejected' => [],
    //                 'blocked' => []
    //             ]
    //         ];

    //         // Iterate through verifications and organize them by category and status
    //         foreach ($verificationsWithProperties as $verification) {
    //             $propertyCategory = strtolower($verification->property->category); // Convert category to lowercase
    //             $status = $verification->status;

    //             // Add the verification to the corresponding category and status array
    //             $verificationData = [
    //                 'verification_id' => $verification->id,
    //                 'verification' => $verification
    //             ];

    //             if ($status === 0) {
    //                 $verificationsByCategoryAndStatus[$propertyCategory]['pending'][] = $verificationData;
    //             } elseif ($status === 1) {
    //                 $verificationsByCategoryAndStatus[$propertyCategory]['accepted'][] = $verificationData;

    //             } elseif ($status === 2) {
    //                 $verificationsByCategoryAndStatus[$propertyCategory]['rejected'][] = $verificationData;
    //             } elseif ($status === 3) {
    //                 $verificationsByCategoryAndStatus[$propertyCategory]['blocked'][] = $verificationData;
    //             }
    //         }

    //         // Return the organized verifications
    //         return response()->json([
    //             'status' => 'success',
    //             'statuscode' => 200,
    //             'message' => 'Verification list successfully retrieved',
    //             'verificationlist' => $verificationsByCategoryAndStatus
    //         ]);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => 'An error occurred while retrieving verifications: ' . $e->getMessage()
    //         ], 500);
    //     }
    // }

    public function getTenantVerificationProperties()
    {
        try {
            // Retrieve the authenticated user
            $user = Auth::user();

            // Retrieve verifications with properties including their categories
   $verificationsWithProperties = $user->verifications()->with('user', 'property', 'property.location', 'property.media', 'enrollment', 'resubmitinfo')->whereNotIn('whowe_verification_tenant_information.status',[4,5])->orderBy('id','Desc')->get();


            // Initialize arrays to separate verifications
            $verificationsByCategoryAndStatus = [
                'home' => [
                    'all' => [],
                    'pending' => [],
                    'accepted' => [],
                    'rejected' => [],
                    'blocked' => []
                ],
                'commercial' => [
                    'all' => [],
                    'pending' => [],
                    'accepted' => [],
                    'rejected' => [],
                    'blocked' => []
                ],
                'pg' => [
                    'all' => [],
                    'pending' => [],
                    'accepted' => [],
                    'rejected' => [],
                    'blocked' => []
                ]
            ];

            // Iterate through verifications and organize them by category and status
            foreach ($verificationsWithProperties as $verification) {
                $propertyCategory = strtolower($verification->property->category); // Convert category to lowercase
                $status = $verification->status;

                // Add the verification to the 'all' array for the specific category
                $verificationData = [
                    'verification_id' => $verification->id,
                    'verification' => $verification
                ];

                $verificationsByCategoryAndStatus[$propertyCategory]['all'][] = $verificationData;

                // Add the verification to the corresponding status array within the category
                if ($status === 0) {
                    $verificationsByCategoryAndStatus[$propertyCategory]['pending'][] = $verificationData;
                } elseif ($status === 1) {
                    $verificationsByCategoryAndStatus[$propertyCategory]['accepted'][] = $verificationData;
                } elseif ($status === 2) {
                    $verificationsByCategoryAndStatus[$propertyCategory]['rejected'][] = $verificationData;
                } elseif ($status === 3) {
                    $verificationsByCategoryAndStatus[$propertyCategory]['blocked'][] = $verificationData;
                }
                
                 $verification->property->pg_rent = !empty($verification->property->pg_rent) 
                ? (function($rentString) {
                    // Split by comma to get the first rent option
                    $rents = explode(',', $rentString);
                    // Extract the first rent (before "-")
                    $parts = explode('-', $rents[0]);
                    // Return the first value without ₹ and append "/month"
                    return trim(str_replace('₹', '', $parts[0]));
                })($verification->property->pg_rent) // Pass the rent string to the function
                : "0";  // Fallback if empty
            }

            // Return the organized verifications
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Verification list successfully retrieved',
                'verificationlist' => $verificationsByCategoryAndStatus
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while retrieving verifications: ' . $e->getMessage()
            ], 500);
        }
    }


    //  public function getOwnerVerificationProperties()
    // {
    //     try {
    //         // Retrieve the authenticated owner
    //         $owner = Auth::user();

    //         // Retrieve properties owned by the owner
    //         $properties = WhoweProperty::where('user_id', $owner->id)->get();

    //         // Initialize arrays to store verification requests categorized by status and property category
    //         $verificationRequests = [
    //             'home' => [
    //                 'pending' => [],
    //                 'accepted' => [],
    //                 'rejected' => [],
    //                 'blocked' => []
    //             ],
    //             'commercial' => [
    //                 'pending' => [],
    //                 'accepted' => [],
    //                 'rejected' => [],
    //                 'blocked' => []
    //             ]
    //         ];

    //         // Loop through each property owned by the owner
    //         foreach ($properties as $property) {
    //             // Retrieve verification requests associated with the property
    //             $requests = Verification::where('property_id', $property->id)->with('user','property', 'property.location', 'property.media', 'property.amenities')->get();

    //             // Append the property details to each verification request and categorize them by status and property category
    //             foreach ($requests as $request) {
    //                 $requestArray = $request->toArray();
    //                 $propertyCategory = strtolower($property->category); // Convert category to lowercase

    //                 // Include property details in the request array
    //                 $requestArray['property'] = $property->toArray();
    //                 $requestArray['property']['location'] = $property->location->toArray();
    //                 $requestArray['property']['media'] = $property->media->toArray();
    //                 $requestArray['property']['amenities'] = $property->amenities->toArray();

    //                 // Store the verification ID along with the verification request
    //                 $verificationId = $request->id;

    //                 switch ($request->status) {
    //                     case 0:
    //                         $verificationRequests[$propertyCategory]['pending'][] = [
    //                             'verification_id' => $verificationId,
    //                             'verification' => $requestArray
    //                         ];
    //                         break;
    //                     case 1:
    //                         $verificationRequests[$propertyCategory]['accepted'][] = [
    //                             'verification_id' => $verificationId,
    //                             'verification' => $requestArray
    //                         ];
    //                         break;
    //                     case 2:
    //                         $verificationRequests[$propertyCategory]['rejected'][] = [
    //                             'verification_id' => $verificationId,
    //                             'verification' => $requestArray
    //                         ];
    //                         break;
    //                     case 3:
    //                         $verificationRequests[$propertyCategory]['blocked'][] = [
    //                             'verification_id' => $verificationId,
    //                             'verification' => $requestArray
    //                         ];
    //                         break;
    //                     default:
    //                         break;
    //                 }
    //             }
    //         }

    //         // Return the verification requests categorized by status and property category
    //         return response()->json([
    //             'status' => 'success',
    //             'statuscode' => 200,
    //             'message' => 'Verification list retrieved successfully',
    //             'verificationlist' => $verificationRequests
    //         ]);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => 'error',
    //             'message' => 'An error occurred while fetching verification requests: ' . $e->getMessage()
    //         ], 500);
    //     }
    // }

    public function getOwnerVerificationProperties()
    {
        try {
            // Retrieve the authenticated owner
            $owner = Auth::user();

            // Retrieve properties owned by the owner
            $properties = WhoweProperty::where('user_id', $owner->id)->get();

            // Initialize arrays to store verification requests categorized by status and property category
            $verificationRequests = [
                'home' => [
                    'all' => [],
                    'pending' => [],
                    'accepted' => [],
                    'rejected' => [],
                    'blocked' => []
                ],
                'commercial' => [
                    'all' => [],
                    'pending' => [],
                    'accepted' => [],
                    'rejected' => [],
                    'blocked' => []
                ],
                'pg' => [
                    'all' => [],
                    'pending' => [],
                    'accepted' => [],
                    'rejected' => [],
                    'blocked' => []
                ],
               
            ];

            // Loop through each property owned by the owner
            foreach ($properties as $property) {
                // Retrieve verification requests associated with the property
                 $requests = Verification::where('property_id', $property->id)->with('user', 'property', 'property.location', 'property.media', 'property.amenities', 'enrollment', 'resubmitinfo')->whereNotIn('status',[4,5])->orderBy('id','Desc')->get();

                // Append the property details to each verification request and categorize them by status and property category
                foreach ($requests as $request) {
                    $requestArray = $request->toArray();
                    $propertyCategory = strtolower($property->category); // Convert category to lowercase

                    // Include property details in the request array
                    $requestArray['property'] = $property->toArray();
                     $requestArray['property']['pg_rent'] = !empty( $requestArray['property']['pg_rent']) 
                    ? (function($rentString) {
                        // Split by commas to get each rent option
                        $rents = explode(',', $rentString);
                        // Take the first rent option (e.g., "₹100-Single--1")
                        if (isset($rents[0])) {
                            // Split by dash to extract the rent amount (e.g., "₹100")
                            $parts = explode('-', $rents[0]);
                            // Return the rent value without the ₹ symbol, formatted as "100/month"
                            return trim(str_replace('₹', '', $parts[0]));
                        }
                        return "0";
                    })( $requestArray['property']['pg_rent'])
                    : "0";  // Fallback if empty
                    $requestArray['property']['location'] = $property->location->toArray();
                    $requestArray['property']['media'] = $property->media->toArray();
                    $requestArray['property']['amenities'] = $property->amenities->toArray();

                    // Store the verification ID along with the verification request
                    $verificationId = $request->id;

                    // Add the verification request to the 'all' array for the specific category
                    $verificationRequests[$propertyCategory]['all'][] = [
                        'verification_id' => $verificationId,
                        'verification' => $requestArray
                    ];

                    // Categorize the verification request by status
                    switch ($request->status) {
                        case 0:
                            $verificationRequests[$propertyCategory]['pending'][] = [
                                'verification_id' => $verificationId,
                                'verification' => $requestArray
                            ];
                            break;
                        case 1:
                            $verificationRequests[$propertyCategory]['accepted'][] = [
                                'verification_id' => $verificationId,
                                'verification' => $requestArray
                            ];
                            break;
                        case 2:
                            $verificationRequests[$propertyCategory]['rejected'][] = [
                                'verification_id' => $verificationId,
                                'verification' => $requestArray
                            ];
                            break;
                        case 3:
                            $verificationRequests[$propertyCategory]['blocked'][] = [
                                'verification_id' => $verificationId,
                                'verification' => $requestArray
                            ];
                            break;
                        default:
                            break;
                    }
                }
            }

            // Return the verification requests categorized by status and property category
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Verification list retrieved successfully',
                'verificationlist' => $verificationRequests
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while fetching verification requests: ' . $e->getMessage()
            ], 500);
        }
    }





    /**
     * Accept the verification request.
     *

     */
    // public function accept($id)
    // {
    //     try {
    //         $verification = Verification::findOrFail($id);

    //         // Check if the status is pending (status code: 0)
    //         if ($verification->status != 0) {
    //             if ($verification->status == 1) {
    //                 // Status is already accepted
    //                 return response()->json([
    //                     'status' => 'error',
    //                     'status_code' => 400,
    //                     'message' => 'Verification request has already been accepted.'
    //                 ], 400);
    //             } elseif ($verification->status == 2) {
    //                 // Status is already rejected
    //                 return response()->json([
    //                     'status' => 'error',
    //                     'status_code' => 400,
    //                     'message' => 'Verification request has already been rejected.'
    //                 ], 400);
    //             }
    //         }

    //         // Update the status to accepted (status code: 1)
    //         $verification->status = 1;

    //         $verification->save();


    //         $notificationTenant = WhoweNotification::create([
    //             'tenant_id' => $verification->user_id, // Assign the tenant's ID
    //             'owner_id' => Auth::id(), // Assign the owner's ID
    //             'message' => 'Your verification request has been accepted.',
    //             'title' => 'Verification Request Accepted',
    //             'module' => 'Verification',
    //             'send_role' => 1,
    //             'received_role' => 2,
    //             'read' => 0
    //         ]);
    //         return response()->json([
    //             'status' => 'success',
    //             'status_code' => 200,
    //             'message' => 'Verification request accepted.',
    //             'data' => [
    //                 'verification_id' => $verification->id,
    //                 'notification_id' => $notificationTenant->id
    //             ]
    //         ], 200);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => 'error',
    //             'status_code' => 500,
    //             'message' => 'An error occurred while accepting the verification request: ' . $e->getMessage()
    //         ], 500);
    //     }
    // }

    public function accept(Request $request, $id)
    {
        try {
            $Auth = Auth::user()->id;
            $verification = Verification::findOrFail($id);
            $acceptanceCode = substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 5);
            // Generate QR code for URL
            $qrCodeGenerate = QrCode::format('png')
                ->style('round')
                ->eye('circle')
                ->color(0, 0, 255)
                ->margin(1)
                ->size(200)
                ->generate("http://hovee.in/app/public/owner-enrollment-form/Verficationid-{$verification->id}/Acceptancecode-{$acceptanceCode}/Userid-{$Auth}");

            $filename = time() . '.png';
            $relativePath = 'img/qr-images/' . $filename;
            $publicPath = public_path($relativePath);

            // Ensure the directory exists
            if (!File::exists(public_path('img/qr-images'))) {
                File::makeDirectory(public_path('img/qr-images'), 0755, true);
            }

            // Save QR Code to public path
            File::put($publicPath, $qrCodeGenerate);

            // Save the filename to the database
            $latestProperty = Verification::where('id', $verification->id)->first();

            $qrcodeData = [
                'property_id' => $latestProperty->property_id,
                'verification_id' => $latestProperty->id,
                'owner_id' => $latestProperty->user_id,
                'qr_image' => env('MAIN_URL') . $relativePath, // Store the image path relative to the public directory
            ];
            $qrcheck = QrCodeGenerate::where('property_id', $verification->property_id)->first();
            if (!empty($qrcheck)) {
                QrCodeGenerate::where('property_id', $verification->property_id)->update($qrcodeData);
            } else {
                QrCodeGenerate::create($qrcodeData);
            }

            // Check if the status is pending (status code: 0)
            if ($verification->status != 0) {
                if ($verification->status == 1) {
                    // Status is already accepted
                    return response()->json([
                        'status' => 'error',
                        'status_code' => 400,
                        'message' => 'Verification request has already been accepted.'
                    ], 400);
                } elseif ($verification->status == 2) {
                    // Status is already rejected
                    return response()->json([
                        'status' => 'error',
                        'status_code' => 400,
                        'message' => 'Query has been submitted successfully.'
                    ], 400);
                }
            }

            // Check if the status is pending (status code: 0)
            if ($verification->status != 0) {
                if ($verification->status == 1) {
                    // Status is already accepted
                    return response()->json([
                        'status' => 'error',
                        'status_code' => 400,
                        'message' => 'Verification request has already been accepted.'
                    ], 400);
                } elseif ($verification->status == 2) {
                    // Status is already rejected
                    return response()->json([
                        'status' => 'error',
                        'status_code' => 400,
                        'message' => 'Verification request has already been rejected.'
                    ], 400);
                }
            }

            // Update the status to accepted (status code: 1)
            $verification->reject_reason = null;
            $verification->status = 1;
            $verification->save();
            $PropertyType = WhoweProperty::where('id', $verification->property_id)->first();
            $property = WhoweProperty::find($verification->property_id);
            $notificationTenant = WhoweNotification::create([
                'tenant_id' => $verification->user_id, // Assign the tenant's ID
                'owner_id' => Auth::id(), // Assign the owner's ID
                'message' => "Verification is approved. Now you can see owner's contact details.",
                'title' => "Verification accepted for {$property->property_name}({$property->category})",
                'module' => 'Verification',
                'send_role' => 1,
                'received_role' => 2,
                'read' => 0,
                'type' =>  $PropertyType->category,
                'property_id' =>  $verification->property_id
            ]);

            $deviceToken = $request->input('fcm_token');
            $propertyImage = WhowePropertyMedia::where('property_id', $verification->property_id)->first();
            $tenant = WhoweUsers::find($verification->user_id);
            if (!empty($tenant->fcm_token)) {
                $token =  $tenant->fcm_token;
            } else {
                $token = "d0I6SVkZRE2T8yGx10hxIf:APA91bEkgwDJXsPQAEgN3R7Vdf_o9_H4bprCOqpaOO-naRVSpLymZrAkJ_HV2sGAHg87_7WxWCDLaja0SFBacre5xNsMJBRWrWVctWaW9PEVaEWLyTAUvyp4uOKBOTgapDXCzUaH9mNX";
            }

            // Check if property, property image, and tenant exist
            if (!$property || !$propertyImage || !$tenant) {
                return response()->json(['error' => 'Invalid data provided'], 404);
            }

            // Prepare the notification data
            $title = "Verification accepted for {$property->property_name}({$property->category})";
            $body = "Verification is approved. Now you can see owner's contact details.";
            $image = $propertyImage->file_path;
            
            $messageId='';

            // if ($tenant->platform == "ANDROID") {
                $notify = new NotificationController();
                $response = $notify->PushNotification($title, $body, $token, $image);

                $messageId = $response['name'] ?? null;


                $acceptNotification = PushNotification::create([
                    'user_id' => Auth::id(), // Assign the owner's ID
                    'property_id' => $verification->property_id,
                    'title' => $title,
                    'body' => $body,
                    'message_id' => $messageId,
                    'role' => 'Verification Accepted',
                ]);
            //}


            //     $ReceiverName = WhoweUsers::where('id',$verification->user_id)->first();
            //   $datetime = new \DateTime('now', new \DateTimeZone('Asia/Kolkata'));
            //     $Log =  whoweLog::create([
            //         'owner_id' => Auth::user()->id, // Assign the owner's ID
            //         'sender_name' => Auth::user()->first_name .' '. Auth::user()->last_name,
            //         'tenant_id' => $verification->user_id, // Assign the tenant's ID
            //         'receiver_name' => $ReceiverName->first_name .' '. $ReceiverName->last_name,
            //         'title' => $notificationTenant->title,
            //         'property_id' =>  $latestProperty->property_id,
            //         'log_message' =>$notificationTenant->message,
            //         'date' => $datetime->format('d/m/Y h:i A'),
            //         'verification_id' => $verification->id,
            //     ]);
            return response()->json([
                'status' => 'success',
                'status_code' => 200,
                'message' => 'Verification request accepted.',
                'data' => [
                    'verification_id' => $verification->id,
                    'notification_id' => $notificationTenant->id,
                    'message_id' => $messageId,
                    'qr_image' => $qrcodeData['qr_image']
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'status_code' => 500,
                'message' => 'An error occurred while accepting the verification request: ' . $e->getMessage()
            ], 500);
        }
    }


    // public function reject(Request $request, $id)
    // {
    //     try {
    //         $verification = Verification::findOrFail($id);

    //         // Check if the status is pending (status code: 0)
    //         if ($verification->status != 0) {
    //             if ($verification->status == 1) {
    //                 // Status is already accepted
    //                 return response()->json([
    //                     'status' => 'error',
    //                     'status_code' => 400,
    //                     'message' => 'Verification request has already been accepted.'
    //                 ], 400);
    //             } elseif ($verification->status == 2) {
    //                 // Status is already rejected
    //                 return response()->json([
    //                     'status' => 'error',
    //                     'status_code' => 400,
    //                     'message' => 'Verification request has already been rejected.'
    //                 ], 400);
    //             }
    //         }

    //         // Update the status to rejected (status code: 2)
    //         $verification->status = 2;
    //         $verification->reject_reason = $request->input('reject_reason');
    //         $verification->save();

    //         $notificationTenant = WhoweNotification::create([
    //             'tenant_id' => $verification->user_id, // Assign the tenant's ID
    //             'owner_id' => Auth::id(), // Assign the owner's ID
    //             'message' => 'Your verification request has been rejected.',
    //             'title' => 'Verification Request Rejected',
    //             'module' => 'Verification',
    //             'send_role' => 1,
    //             'received_role' => 2,
    //             'read' => 0
    //         ]);
    //         return response()->json([
    //             'status' => 'success',
    //             'status_code' => 200,
    //             'message' => 'Verification request rejected.',
    //             'data' => [
    //                 'verification_id' => $verification->id,
    //                 'notification_id' => $notificationTenant->id
    //             ]
    //         ], 200);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => 'error',
    //             'status_code' => 500,
    //             'message' => 'An error occurred while rejecting the verification request: ' . $e->getMessage()
    //         ], 500);
    //     }
    // }
    public function reject(Request $request, $id)
    {
        try {
            $verification = Verification::findOrFail($id);

            // Check if the status is pending (status code: 0)
            if ($verification->status != 0) {
                if ($verification->status == 1) {
                    // Status is already accepted
                    return response()->json([
                        'status' => 'error',
                        'status_code' => 400,
                        'message' => 'Verification request has already been accepted.'
                    ], 400);
                } elseif ($verification->status == 2) {
                    // Status is already rejected
                    return response()->json([
                        'status' => 'error',
                        'status_code' => 400,
                        'message' => 'Verification request has already been rejected.'
                    ], 400);
                }
            }

            // Update the status to rejected (status code: 2)
            if($verification->resubmit_count == '4'){
                $verification->update(['status' => 3 , 'reject_reason' => "Resubmission limit reached"  ]);   
              }else{
                   // Update the status to rejected (status code: 2)
              $verification->status = 2;
              $verification->reject_reason = $request->input('rejectReason');
              $verification->save(); 
              }
            
            // $verification->status = 2;
            // $verification->reject_reason = $request->input('reject_reason');
            // $verification->save();
            $PropertyType = WhoweProperty::where('id', $verification->property_id)->first();
            $property = WhoweProperty::find($verification->property_id);
            $user = Auth::user();
            $notificationTenant = WhoweNotification::create([
                'tenant_id' => $verification->user_id, // Assign the tenant's ID
                'owner_id' => Auth::id(), // Assig the owner's ID
                'message' => "{$user->first_name} submitted a query.",
                'title' => "Verification Query for {$property->property_name} ({$property->category})",
                'module' => 'Verification',
                'send_role' => 1,
                'received_role' => 2,
                'read' => 0,
                'type' =>  $PropertyType->category,
                'property_id' =>  $verification->property_id
            ]);
            $ReceiverName = WhoweUsers::where('id', $verification->user_id)->first();
            $datetime = new \DateTime('now', new \DateTimeZone('Asia/Kolkata'));
            $Log =  whoweLog::create([
                'owner_id' => Auth::user()->id, // Assign the owner's ID
                'sender_name' => Auth::user()->first_name . ' ' . Auth::user()->last_name,
                'tenant_id' => $verification->user_id, // Assign the tenant's ID
                'receiver_name' => $ReceiverName->first_name . ' ' . $ReceiverName->last_name,
                'title' => 'Verification Query',
                'property_id' =>  $verification->property_id,
                'log_message' => $notificationTenant->message,
                'reject_reason' => $request->reject_reason,
                'date' => $datetime->format('d/m/Y h:i A'),
                'verification_id' => $id
            ]);

            $deviceToken = $request->input('fcm_token');
            $propertyImage = WhowePropertyMedia::where('property_id', $verification->property_id)->first();
            $tenant = WhoweUsers::find($verification->user_id);
            if (!empty($tenant->fcm_token)) {
                $token =  $tenant->fcm_token;
            } else {
                $token = "d0I6SVkZRE2T8yGx10hxIf:APA91bEkgwDJXsPQAEgN3R7Vdf_o9_H4bprCOqpaOO-naRVSpLymZrAkJ_HV2sGAHg87_7WxWCDLaja0SFBacre5xNsMJBRWrWVctWaW9PEVaEWLyTAUvyp4uOKBOTgapDXCzUaH9mNX";
            }

            // Check if property, property image, and tenant exist
            if (!$property || !$propertyImage || !$tenant) {
                return response()->json(['error' => 'Invalid data provided'], 404);
            }

            // Prepare the notification data
            $title = "Verification Query for {$property->property_name} ({$property->category})";
            $body = "{$user->first_name} submitted a query.";
            $image = $propertyImage->file_path;

            //if ($tenant->platform == "ANDROID") {
                $notify = new NotificationController();
                $response = $notify->PushNotification($title, $body, $token, $image);

                $messageId = $response['name'] ?? null;


                $acceptNotification = PushNotification::create([
                    'user_id' => Auth::id(), // Assign the owner's ID
                    'property_id' => $verification->property_id,
                    'title' => $title,
                    'body' => $body,
                    'message_id' => $messageId,
                    'role' => 'Verification Query',
                ]);
            //}


            return response()->json([
                'status' => 'success',
                'status_code' => 200,
                'message' => 'Verification request Query.',
                'data' => [
                    'verification_id' => $verification->id,
                    'notification_id' => $notificationTenant->id,
                    // 'message_id' => $messageId
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'status_code' => 500,
                'message' => 'An error occurred while rejecting the verification request: ' . $e->getMessage()
            ], 500);
        }
    }
    // public function rejectPermanently(Request $request, $id)
    // {
    //     try {
    //         $verification = Verification::findOrFail($id);

    //         // Check if the status is pending (status code: 0)
    //         if ($verification->status != 0) {
    //             if ($verification->status == 1) {
    //                 // Status is already accepted
    //                 return response()->json([
    //                     'status' => 'error',
    //                     'status_code' => 400,
    //                     'message' => 'Verification request has already been accepted.'
    //                 ], 400);
    //             } elseif ($verification->status == 2) {
    //                 // Status is already rejected
    //                 return response()->json([
    //                     'status' => 'error',
    //                     'status_code' => 400,
    //                     'message' => 'Verification request has already been rejected.'
    //                 ], 400);
    //             }
    //         }

    //         // Update the status to rejected (status code: 2)
    //         $verification->status = 3;
    //         $verification->reject_reason = $request->input('reject_reason');
    //         $verification->save();
    //         $property = WhoweProperty::find($verification->property_id);

    //         $notificationTenant = WhoweNotification::create([
    //             'tenant_id' => $verification->user_id, // Assign the tenant's ID
    //             'owner_id' => Auth::id(), // Assign the owner's ID
    //             'message' => 'Your verification request has been rejected permanently.',
    //             'title' => 'Verification Request Rejected permanently',
    //             'module' => 'Verification',
    //             'send_role' => 1,
    //             'received_role' => 2,
    //             'read' => 0
    //         ]);
    //         return response()->json([
    //             'status' => 'success',
    //             'status_code' => 200,
    //             'message' => 'Verification request rejected permanently.',
    //             'data' => [
    //                 'verification_id' => $verification->id,
    //                 'notification_id' => $notificationTenant->id
    //             ]
    //         ], 200);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => 'error',
    //             'status_code' => 500,
    //             'message' => 'An error occurred while rejecting the verification request: ' . $e->getMessage()
    //         ], 500);
    //     }
    // }
    public function rejectPermanently(Request $request, $id)
    {
        try {
            $verification = Verification::findOrFail($id);
      $user =  Auth::user();
            // Check if the status is pending (status code: 0)
            if ($verification->status != 0) {
                if ($verification->status == 1) {
                    // Status is already accepted
                    return response()->json([
                        'status' => 'error',
                        'status_code' => 400,
                        'message' => 'Verification request has already been accepted.'
                    ], 400);
                } elseif ($verification->status == 2) {
                    // Status is already rejected
                    return response()->json([
                        'status' => 'error',
                        'status_code' => 400,
                        'message' => 'Verification request has already been rejected.'
                    ], 400);
                }
            }

            // Update the status to rejected (status code: 2)
            $verification->status = 3;
            $verification->reject_reason = $request->input('reject_reason');
            $verification->save();
            $property = WhoweProperty::find($verification->property_id);
            $notificationTenant = WhoweNotification::create([
                'tenant_id' => $verification->user_id, // Assign the tenant's ID
                'owner_id' => Auth::id(), // Assign the owner's ID
                'message' => "{$user->first_name}, your verification request is rejected.",
                'title' => "Verification Rejected for {$property->property_name} ({$property->category})",
                'module' => 'Verification',
                'send_role' => 1,
                'received_role' => 2,
                'read' => 0,
                'type' =>  $property->category,
                'property_id' => $verification->property_id
            ]);
            // $ReceiverName = WhoweUsers::where('id',$verification->user_id)->first();
            // $datetime = new \DateTime('now', new \DateTimeZone('Asia/Kolkata'));
            // $Log =  whoweLog::create([
            //     'owner_id' => Auth::user()->id, // Assign the owner's ID
            //     'sender_name' => Auth::user()->first_name .' '. Auth::user()->last_name,
            //     'tenant_id' => $verification->user_id, // Assign the tenant's ID
            //     'receiver_name' => $ReceiverName->first_name .' '. $ReceiverName->last_name,
            //     'title' => $notificationTenant->title,
            //     'property_id' =>  $verification->property_id,
            //     'log_message' =>$notificationTenant->message,
            //     'date' => $datetime->format('d/m/Y h:i A'),
            // ]);


            $deviceToken = $request->input('fcm_token');
            $propertyImage = WhowePropertyMedia::where('property_id', $verification->property_id)->first();
            $tenant = WhoweUsers::find($verification->user_id);
            if (!empty($tenant->fcm_token)) {
                $token =  "$tenant->fcm_token";
            } else {
                $token = "d0I6SVkZRE2T8yGx10hxIf:APA91bEkgwDJXsPQAEgN3R7Vdf_o9_H4bprCOqpaOO-naRVSpLymZrAkJ_HV2sGAHg87_7WxWCDLaja0SFBacre5xNsMJBRWrWVctWaW9PEVaEWLyTAUvyp4uOKBOTgapDXCzUaH9mNX";
            }

            // Check if property, property image, and tenant exist
            if (!$property || !$propertyImage || !$tenant) {
                return response()->json(['error' => 'Invalid data provided'], 404);
            }

            // Prepare the notification data
            $title = "Verification Rejected for {$property->property_name} ({$property->category})";
            $body =  "{$user->first_name}, your verification request is rejected.";
            $image = $propertyImage->file_path;

            //if ($tenant->platform == "ANDROID") {
                $notify = new NotificationController();
                $response = $notify->PushNotification($title, $body, $token, $image);

                $messageId = $response['name'] ?? null;

                $acceptNotification = PushNotification::create([
                    'user_id' => Auth::id(), // Assign the owner's ID
                    'property_id' => $verification->property_id,
                    'title' => $title,
                    'body' => $body,
                    'message_id' => $messageId,
                    'role' => 'Verification Rejected',
                ]);
            //}


            return response()->json([
                'status' => 'success',
                'status_code' => 200,
                'message' => 'Verification request rejected permanently.',
                'data' => [
                    'verification_id' => $verification->id,
                    'notification_id' => $notificationTenant->id,
                    // 'message_id' => $messageId
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'status_code' => 500,
                'message' => 'An error occurred while rejecting the verification request: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getTenantSingleVerificationProperties(Request $request)
    {
        try {
            $user = Auth::user();

            $verificationsWithProperties = Verification::where('id', $request->verification_id)->first();

            // Return the organized verifications
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Verification list successfully retrieved',
                'verificationlist' => $verificationsWithProperties
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'status_code' => 500,
                'message' => 'An error occurred while rejecting the verification request: ' . $e->getMessage()
            ], 500);
        }
    }

    public function deleteVerification(Request $request) 
    {
        try {
            // Get the authenticated user (owner)
            $owner = Auth::user();
    
            // Retrieve the verification and enrollment records
            $verification = Verification::findOrFail($request->verification_id);
            $enrollment = WhoweEnrollment::where('verification_id', $request->verification_id)->first();
    
            // Check the enrollment status and roles
            if ($enrollment && $enrollment->status == 2 && $enrollment->isCodeGenerated == 1 && $enrollment->initiate_role == 1) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment already enrolled.',
                ], 400);
            }
    
            // Update verification and enrollment statuses
            $verification->update(['status' => 5]);
            $enrollment?->update(['status' => 6]);
    
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Verification deleted successfully',
            ]);
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json([
                'status' => 'failed',
                'statuscode' => 500,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
