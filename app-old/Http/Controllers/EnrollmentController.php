<?php

namespace App\Http\Controllers;

use App\Models\Verification;
use App\Models\WhoweEnrollment;
use App\Models\WhoweEnrollmentAcceptanceCode;
use App\Models\WhoweNotification;
use App\Models\WhoweProperty;
use App\Models\{
    WhoweUsers,
    PushNotification,
    WhoweUser,
    WhowePropertyMedia,
    whoweLog
};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Session; // Correct facade import
class EnrollmentController extends Controller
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

    // public function store(Request $request)
    // {
    //     try {
    //         // Get the authenticated user
    //         $user = Auth::user();

    //         // Check if the user is authenticated
    //         if (!$user) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 401,
    //                 'message' => 'Unauthorized',
    //             ], 401);
    //         }

    //         // Validate the incoming request data
    //         $validatedData = $request->validate([
    //             'start_date' => 'nullable|date',
    //             'end_date' => 'nullable|date',
    //             'verification_id' => 'nullable|exists:whowe_verification_tenant_information,id',
    //             'enrollment_accepted' => 'required|accepted',
    //             'type' => 'nullable'
    //         ]);

    //         // Get the verification information
    //         $verification = Verification::find($validatedData['verification_id']);

    //         if (!$verification) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Verification information not found',
    //             ], 400);
    //         }

    //         // Extract property_id and user_id from the verification
    //         $propertyId = $verification->property_id;
    //         $tenantId = $verification->user_id;

    //         // Check if the authenticated user ID matches the tenant ID
    //         if ($user->id !== $tenantId) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Unauthorized: You are not authorized to enroll in this property',
    //             ], 400);
    //         }

    //         // Retrieve the property information using the property_id obtained from the verification
    //         $property = WhoweProperty::find($propertyId);

    //         if (!$property) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Property not found',
    //             ], 400);
    //         }

    //         // Retrieve the owner_id from the property
    //         $ownerId = $property->user_id;
    //         $tenantRecord = WhoweUsers::find($user->id);
    //         if (!$tenantRecord->is_new_address && $request->type == 'Home') {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 202,
    //                 'message' => 'This user has already added a home property with an overlapping end date.',
    //                 'data' => [
    //                     'enrollment_id' =>  1
    //                 ],
    //             ], 202);
    //         }

    //         // Check if the user has an existing enrollment with an overlapping end date
    //         // $enrollmentChecks = WhoweEnrollment::where('tenant_id', $user->id)
    //         //     ->where('type', 'Home')
    //         //     ->where('status', 2)
    //         //     ->get();

    //         // if ($enrollmentChecks->isNotEmpty()) {
    //         //     foreach ($enrollmentChecks as $enrollmentCheck) {
    //         //         return response()->json([
    //         //             'status' => 'failed',
    //         //             'statuscode' => 202,
    //         //             'message' => 'This user has already added a home property with an overlapping end date.',
    //         //             'data' => [
    //         //                 'enrollment_id' => $enrollmentCheck->id
    //         //             ],
    //         //         ], 202);
    //         //     }
    //         // }

    //         // Create or update the enrollment
    //         $enrollment = WhoweEnrollment::updateOrCreate([
    //             'owner_id' => $ownerId,
    //             'tenant_id' => $tenantId,
    //             'property_id' => $propertyId,
    //             'verification_id' => $validatedData['verification_id'],
    //             'type' => $request->type,
    //             // 'room_category' => $request->room_category,
    //         ], [
    //             'start_date' => $validatedData['start_date'],
    //             'end_date' => $validatedData['end_date'],
    //             'initiate_role' => 2,
    //             'type' => $request->type,
    //             'status' => 0,
    //             'room_category' => $request->room_category,
    //         ]);

    //         // Prepare enrollment data for response
    //         $enrollmentData = [
    //             'id' => $enrollment->id,
    //             'start_date' => $enrollment->start_date,
    //             'end_date' => $enrollment->end_date,
    //             'status' => $enrollment->status,
    //             'reject_reason' => $enrollment->reject_reason,
    //         ];
    //         $property = WhoweProperty::find($enrollment->property_id);

    //         $PropertyType = WhoweProperty::where('id', $verification->property_id)->first();
 

    //         if ($request->qr == "true") {
    //             // Generate the acceptance code
    //             $acceptanceCodeRecord = WhoweEnrollmentAcceptanceCode::create([
    //                 'enrollment_id' => $enrollment->id,
    //                 'owner_id' => $enrollment->owner_id,
    //                 'tenant_id' => $enrollment->tenant_id,
    //                 'acceptance_code' => $request->acceptanceCode,
    //                 'expire_at' => now()->addDays(7),
    //             ]);


    //             // Update enrollment and property status
    //             $enrollment->update([
    //                 'isCodeGenerated' => true,
    //                 'status' => 2,
    //             ]);

    //             $property->update([
    //                 'is_active' => 1,
    //                 'status' => 6,
    //             ]);
    //         }

    //         // Fetch additional details for response
    //         $propertyDetails = WhoweProperty::select('id', 'property_name', 'short_name')
    //             ->with(['media' => function ($query) {
    //                 $query->select('property_id', 'file_path');
    //             }])
    //             ->find($propertyId);

    //         $verificationDetails = Verification::select('id', 'job_status', 'occupant_type', 'no_of_occupants_adults', 'no_of_occupants_kids', 'has_disabled_person', 'dietary_preference', 'types_of_vehicle', 'companyName', 'companyType', 'OfficeRegistrationNumber', 'additional_information','room_category','gender')
    //             ->find($validatedData['verification_id']);

    //         $tenantDetails = WhoweUsers::find($tenantId, [
    //             'id',
    //             'first_name',
    //             'last_name',
    //             'email',
    //             'mobile_no',
    //             'address1',
    //             'address2',
    //             'city',
    //             'state',
    //             'country',
    //             'pincode',
    //             'profile_images'
    //         ]);

    //         $whowelog = whoweLog::where('verification_id', $verification->id)
    //             ->where('title', 'Entrollment Reject')
    //             ->where('property_id', $verification->property_id)
    //             ->latest()
    //             ->first();

    //         if ($whowelog) {
    //             $whowelog->update([
    //                 'answer' => $request->commands,
    //             ]);
    //         }
    //         // Combine all details into the response data
    //         $responseData = [
    //             'status' => 'success',
    //             'statuscode' => 200,
    //             'message' => 'Enrollment created successfully',
    //             'data' => [
    //                 'enrollmentdetails' => $enrollmentData,
    //                 'propertydetails' => $propertyDetails,
    //                 'verificationdetails' => $verificationDetails,
    //                 'tenantdetails' => $tenantDetails,
    //             ],
    //         ];

    //         return response()->json($responseData, 201);
    //     } catch (\Exception $e) {
    //         // Handle any exceptions
    //         return response()->json([
    //             'status' => 'failed',
    //             'statuscode' => 500,
    //             'message' => $e->getMessage(),
    //         ], 500);
    //     }
    // }
    
      public function store(Request $request)
    {
        try {
            // Get the authenticated user
            $user = Auth::user();

            // Check if the user is authenticated
            if (!$user) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 401,
                    'message' => 'Unauthorized',
                ], 401);
            }

            // Validate the incoming request data
            $validatedData = $request->validate([
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date',
                'verification_id' => 'nullable|exists:whowe_verification_tenant_information,id',
                'enrollment_accepted' => 'required|accepted',
                'type' => 'nullable'
            ]);

            // Get the verification information
            $verification = Verification::find($validatedData['verification_id']);

            if (!$verification) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Verification information not found',
                ], 400);
            }

            // Extract property_id and user_id from the verification
            $propertyId = $verification->property_id;
            $tenantId = $verification->user_id;

            // Check if the authenticated user ID matches the tenant ID
            if ($user->id !== $tenantId) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized: You are not authorized to enroll in this property',
                ], 400);
            }

            // Retrieve the property information using the property_id obtained from the verification
            $property = WhoweProperty::find($propertyId);

            if (!$property) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Property not found',
                ], 400);
            }

            // Retrieve the owner_id from the property
            $ownerId = $property->user_id;
            $tenantRecord = WhoweUsers::find($user->id);
            if (!$tenantRecord->is_new_address && $request->type == 'Home') {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 202,
                    'message' => 'This user has already added a home property with an overlapping end date.',
                    'data' => [
                        'enrollment_id' =>  1
                    ],
                ], 202);
            }

            $enrollmentCheck = WhoweEnrollment::where('tenant_id', $user->id)
            ->where('property_id', $property->id)
            ->where('verification_id',$validatedData['verification_id'])
            ->first();
        
        if (!$enrollmentCheck) {
            // First submission: initialize resubmit_count to 1
            $validatedData['resubmit_count'] = 1;
            $validatedData['status'] = 0;
        } elseif ($enrollmentCheck->resubmit_count < 4) {
            // Increment resubmit_count for subsequent submissions
            $validatedData['resubmit_count'] = $enrollmentCheck->resubmit_count + 1;
            $validatedData['status'] = 0;
        } else {
            
            $enrollmentCheck->update(['status' => 4,'reject_reason' => "You've reached the 4-time resubmission limit"]);
            $verification->update(['status' => 3,'reject_reason' => "You've reached the 4-time resubmission limit"]);
            // $propertyOwnerId = $enrollmentCheck->property->user_id ?? null;
            $property = WhoweProperty::find($propertyId);
            $tenant = WhoweUsers::find($user->id ?? null);
            
            // $notification = WhoweNotification::create([
            //     'tenant_id' => $enrollmentCheck->tenant_id,
            //     'owner_id' => $enrollmentCheck->owner_id,
            //     'message' => "Enrollment already resubmitted 4 times.",
            //     'title' => "Enrollment Count",
            //     'module' => 'Enrollment',
            //     'send_role' => 2,
            //     'received_role' => 1,
            //     'read' => 0,
            //     'type' => $property->category ?? 'Unknown',
            //     'property_id' => $property->id
            // ]);
            // Exceeded the maximum resubmission limit
            return response()->json([
                'status' => 'failure',
                'status_code' => 400,
                'message' => 'Enrollment already resubmitted 4 times.',
            ], 400);
        }
            // Create or update the enrollment
            $enrollment = WhoweEnrollment::updateOrCreate([
                'owner_id' => $ownerId,
                'tenant_id' => $tenantId,
                'property_id' => $propertyId,
                'verification_id' => $validatedData['verification_id'],
                'type' => $request->type,
                // 'room_category' => $request->room_category,
            ], [
                'start_date' => $validatedData['start_date'],
                'end_date' => $validatedData['end_date'],
                'initiate_role' => 2,
                'type' => $request->type,
                'status' => 0,
                'room_category' => $request->room_category,
                'resubmit_count' =>  $validatedData['resubmit_count'],
            ]);

            // Prepare enrollment data for response
            $enrollmentData = [
                'id' => $enrollment->id,
                'start_date' => $enrollment->start_date,
                'end_date' => $enrollment->end_date,
                'status' => $enrollment->status,
                'reject_reason' => $enrollment->reject_reason,
            ];
            $property = WhoweProperty::find($enrollment->property_id);

            $PropertyType = WhoweProperty::where('id', $verification->property_id)->first();

            if ($request->qr == "true") {
                // Generate the acceptance code
                $acceptanceCodeRecord = WhoweEnrollmentAcceptanceCode::create([
                    'enrollment_id' => $enrollment->id,
                    'owner_id' => $enrollment->owner_id,
                    'tenant_id' => $enrollment->tenant_id,
                    'acceptance_code' => $request->acceptanceCode,
                    'expire_at' => now()->addDays(7),
                ]);


                // Update enrollment and property status
                $enrollment->update([
                    'isCodeGenerated' => true,
                    'status' => 2,
                ]);

                $property->update([
                    'is_active' => 1,
                    'status' => 6,
                ]);
            }

            // Fetch additional details for response
            $propertyDetails = WhoweProperty::select('id', 'property_name', 'short_name')
                ->with(['media' => function ($query) {
                    $query->select('property_id', 'file_path');
                }])
                ->find($propertyId);

            $verificationDetails = Verification::select('id', 'job_status', 'occupant_type', 'no_of_occupants_adults', 'no_of_occupants_kids', 'has_disabled_person', 'dietary_preference', 'types_of_vehicle', 'companyName', 'companyType', 'OfficeRegistrationNumber', 'additional_information','room_category','gender')
                ->find($validatedData['verification_id']);

            $tenantDetails = WhoweUsers::find($tenantId, [
                'id',
                'first_name',
                'last_name',
                'email',
                'mobile_no',
                'address1',
                'address2',
                'city',
                'state',
                'country',
                'pincode',
                'profile_images'
            ]);

            $whowelog = whoweLog::where('verification_id', $verification->id)
                ->where('title', 'Entrollment Reject')
                ->where('property_id', $verification->property_id)
                ->latest()
                ->first();

            if ($whowelog) {
                $whowelog->update([
                    'answer' => $request->commands,
                ]);
            }
            // Combine all details into the response data
            $responseData = [
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Enrollment created successfully',
                'data' => [
                    'enrollmentdetails' => $enrollmentData,
                    'propertydetails' => $propertyDetails,
                    'verificationdetails' => $verificationDetails,
                    'tenantdetails' => $tenantDetails,
                ],
            ];

            return response()->json($responseData, 201);
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json([
                'status' => 'failed',
                'statuscode' => 500,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    // public function sendTenantEnrollment(Request $request)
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

    //         // Validate the incoming request data
    //         $validatedData = $request->validate([

    //             'enrollment_id' => 'nullable|exists:whowe_enrollment,id',
    //         ]);


    //         // Get the verification information
    //         $enrollment = WhoweEnrollment::find($validatedData['enrollment_id']);

    //         if (!$enrollment) {
    //             // Handle case where verification information is not found
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Enrollment information not found',
    //             ], 400);
    //         }

    //         // Extract property_id and user_id from the verification
    //         $ownerId = $enrollment->owner_id;
    //         $tenantId = $enrollment->tenant_id;
    //         // Get the user ID from the authenticated user
    //         $authenticatedUserId = $user->id;
    //         // Check if the authenticated user ID matches the tenant ID
    //         if ($authenticatedUserId !== $tenantId) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Unauthorized: You are not a authorized user to enroll this property',
    //             ], 400);
    //         }
    //         $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();
    //         $property = WhoweProperty::find($enrollment->property_id);
    //         $propertyImage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();

    //         $notification = WhoweNotification::create([
    //             'tenant_id' => $tenantId, // Assign the tenant's ID
    //             'owner_id' => $ownerId, // Assign the owner's ID
    //             'message' => "{$user->first_name} has submitted an enrollment form for {$property->property_name}.",
    //             'title' => 'Enrollment Form Submitted',
    //             'module' => 'Enrollment',
    //             'send_role' => 2,
    //             'received_role' => 1,
    //             'read' => 0,
    //             'type' =>  $PropertyType->category,
    //             'property_id' => $enrollment->property_id
    //         ]);

    //         $deviceToken = $request->input('fcm_token');
    //         $tenant = WhoweUsers::find($enrollment->owner_id);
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
    //         $title = 'Enrollment Form Submitted';
    //         $body = "{$user->first_name} has submitted an enrollment form for {$property->property_name}.";
    //         $image = $propertyImage->file_path;

    //         // Create the CloudMessage instance
    //         if ($tenant->platform == "ANDROID") {
    //             $notify = new NotificationController();
    //             $response = $notify->PushNotification($title, $body, $token, $image);

    //             $messageId = $response['name'] ?? null;

    //             // // Create the PushNotification record
    //             $acceptNotification = PushNotification::create([
    //                 'user_id' => Auth::id(), // Assign the owner's ID
    //                 'property_id' => $enrollment->property_id,
    //                 'title' => $title,
    //                 'body' => $body,
    //                 'message_id' => $messageId,
    //                 'role' => 'Enrollment Form Submitted',
    //             ]);
    //         }

    //         $enrollment->update(['status' => 1]);
    //         return response()->json([
    //             'status' => 'success',
    //             'status_code' => 200,
    //             'message' => 'Enrollment details sent successfully',
    //             'data' => [
    //                 'enrollment_id' => $enrollment->id,
    //                 'notification_id' => $notification->id
    //             ]
    //         ], 200);
    //     } catch (\Exception $e) {
    //         // Handle any exceptions
    //         return response()->json([
    //             'status' => 'failed',
    //             'statuscode' => 400,
    //             'message' => $e->getMessage(),
    //         ], 500);
    //     }
    // }
    public function sendTenantEnrollment(Request $request)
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

            // Validate the incoming request data
            $validatedData = $request->validate([

                'enrollment_id' => 'nullable|exists:whowe_enrollment,id',
            ]);


            // Get the verification information
            $enrollment = WhoweEnrollment::find($validatedData['enrollment_id']);

            if (!$enrollment) {
                // Handle case where verification information is not found
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment information not found',
                ], 400);
            }

            // Extract property_id and user_id from the verification
            $ownerId = $enrollment->owner_id;
            $tenantId = $enrollment->tenant_id;
            // Get the user ID from the authenticated user
            $authenticatedUserId = $user->id;
            // Check if the authenticated user ID matches the tenant ID
            if ($authenticatedUserId !== $tenantId) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized: You are not a authorized user to enroll this property',
                ], 400);
            }
            $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();
            $property = WhoweProperty::find($enrollment->property_id);
            $propertyImage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();

            $deviceToken = $request->input('fcm_token');
            $tenant = WhoweUsers::find($enrollment->owner_id);

            if ($request->resubmit == "resubmitted") {

                $title = "Enrollment form  resubmitted for {$property->property_name} ({$property->category})";
                $message = "{$user->first_name} resubmitted the enrollment form.";
            } else {
                $title = "Enrollment form submitted  for {$property->property_name} ({$property->category}) ";
                $message = "{$user->first_name} submitted a Enrollment form successfully.";
            }
            if (!empty($tenant->fcm_token)) {
                $token =  $tenant->fcm_token;
            } else {
                $token = "d0I6SVkZRE2T8yGx10hxIf:APA91bEkgwDJXsPQAEgN3R7Vdf_o9_H4bprCOqpaOO-naRVSpLymZrAkJ_HV2sGAHg87_7WxWCDLaja0SFBacre5xNsMJBRWrWVctWaW9PEVaEWLyTAUvyp4uOKBOTgapDXCzUaH9mNX";
            }
            $notification = WhoweNotification::create([
                'tenant_id' => $tenantId, // Assign the tenant's ID
                'owner_id' => $ownerId, // Assign the owner's ID
                'message' => $message,
                'title' =>  $title,
                'module' => 'Enrollment',
                'send_role' => 2,
                'received_role' => 1,
                'read' => 0,
                'type' =>  $PropertyType->category,
                'property_id' => $enrollment->property_id
            ]);



            // Check if property, property image, and tenant exist
            if (!$property || !$propertyImage || !$tenant) {
                return response()->json(['error' => 'Invalid data provided'], 404);
            }

            // Prepare the notification data
            // $title = 'Enrollment Form Submitted';
            $body = $message;
            // $image = $propertyImage->file_path;
            $image = null;
            // Create the CloudMessage instance
            //if ($tenant->platform == "ANDROID") {
                $notify = new NotificationController();
                $response = $notify->PushNotification($title,  $body, $token, $image);

                $messageId = $response['name'] ?? null;

                // // Create the PushNotification record
                $acceptNotification = PushNotification::create([
                    'user_id' => Auth::id(), // Assign the owner's ID
                    'property_id' => $enrollment->property_id,
                    'title' => $title,
                    'body' =>  $body,
                    'message_id' => $messageId,
                    'role' => 'Enrollment Form Submitted',
                ]);
            //}

            $enrollment->update(['status' => 1]);
            return response()->json([
                'status' => 'success',
                'status_code' => 200,
                'message' => 'Enrollment details sent successfully',
                'data' => [
                    'enrollment_id' => $enrollment->id,
                    'notification_id' => $notification->id
                ]
            ], 200);
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json([
                'status' => 'failed',
                'statuscode' => 400,
                'message' => $e->getMessage(),
            ], 500);
        }
    }






    /** OWNER */

    // public function addOwnerEnrollment(Request $request)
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

    //         // Validate the incoming request data
    //         $validatedData = $request->validate([
    //             'start_date' => 'nullable|date',
    //             'end_date' => 'nullable|date',
    //             'verification_id' => 'nullable|exists:whowe_verification_tenant_information,id',
    //             'enrollment_accepted' => 'required|accepted',
    //             'type' => 'nullable',
    //         ]);

    //         // Get the verification information
    //         $verification = Verification::find($validatedData['verification_id']);

    //         if (!$verification) {
    //             // Handle case where verification information is not found
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Verification information not found',
    //             ], 400);
    //         }

    //         // Extract property_id and user_id from the verification
    //         $propertyId = $verification->property_id;
    //         $tenantId = $verification->user_id;


    //         $property = WhoweProperty::find($propertyId);

    //         if (!$property) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Property not found',
    //             ], 400);
    //         }


    //         $ownerId = $property->user_id;
    //         $authenticatedUserId = $user->id;
    //         // Check if the authenticated user ID matches the tenant ID
    //         if ($authenticatedUserId !== $ownerId) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Unauthorized: You are not a authorized user to enroll this property',
    //             ], 400);
    //         }
    //         // $enrollmentChecks = WhoweEnrollment::where(function ($query) {
    //         //     $query->where('tenant_id', Auth::user()->id)
    //         //           ->orWhere('owner_id', Auth::user()->id);
    //         // })
    //         // ->where('type', 'Home')
    //         // ->where('status', 2)
    //         // ->where('veryfied_address', 'false')
    //         // ->get(); // Get all matching records

    //         // if ($enrollmentChecks->isNotEmpty()) { // Check if there are any records
    //         //     foreach ($enrollmentChecks as $enrollmentCheck) {
    //         //         return response()->json([
    //         //             'status' => 'failed',
    //         //             'statuscode' => 201,
    //         //             'message' => 'This user has already added a home property with an overlapping end date.',
    //         //             'data' => [
    //         //                 'enrollment_id' => $enrollmentCheck->id
    //         //             ],
    //         //         ], 201);
    //         //     }
    //         // }     
    //         // Create a new enrollment record
    //         $enrollment = WhoweEnrollment::updateOrCreate([
    //             'owner_id' => $ownerId,
    //             'tenant_id' => $tenantId,
    //             'property_id' => $propertyId,
    //             'verification_id' => $validatedData['verification_id'],
    //             // 'room_category' => $request->room_category,
    //         ], [
    //             'start_date' => $validatedData['start_date'],
    //             'end_date' => $validatedData['end_date'],
    //             'type' => $property->category,
    //             'initiate_role' => 1,
    //             'room_category' => $request->room_category,

    //             'status' => 0,
    //         ]);
    //         // Extracting only the necessary fields
    //         $enrollmentData = [
    //             'id' => $enrollment->id,
    //             'start_date' => $enrollment->start_date,
    //             'end_date' => $enrollment->end_date,
    //             'status' => 0,
    //             'reject_reason' => $enrollment->reject_reason,
    //         ];
    //         // Check if the enrollment was created successfully
    //         if ($enrollment) {
    //             // Fetch property details with selected fields
    //             $propertyDetails = WhoweProperty::select('id', 'property_name', 'short_name')
    //                 ->with(['media' => function ($query) {
    //                     $query->select('property_id', 'file_path'); // Select image_url field from WhowePropertyMedia
    //                 }])
    //                 ->find($propertyId);


    //             // Fetch verification details with selected fields
    //             $verificationDetails = Verification::select('id', 'job_status', 'occupant_type', 'no_of_occupants_adults', 'no_of_occupants_kids', 'has_disabled_person', 'dietary_preference', 'types_of_vehicle', 'companyName', 'companyType', 'OfficeRegistrationNumber', 'additional_information','room_category','gender')
    //                 ->find($validatedData['verification_id']);

    //             // Fetch tenant details
    //             $tenantDetails =  WhoweUsers::find($tenantId, ['id', 'first_name', 'last_name', 'email', 'mobile_no', 'address1', 'address2', 'city', 'state', 'country', 'pincode', 'profile_images']);


    //             $whowelog = whoweLog::where('verification_id', $verification->id)
    //                 ->where('title', 'Entrollment Reject')
    //                 ->where('property_id', $verification->property_id)
    //                 ->latest()
    //                 ->first();

    //             if ($whowelog) {
    //                 $whowelog->update([
    //                     'answer' => $request->commands,
    //                 ]);
    //             }
    //             // Combine all details into the response data
    //             $responseData = [
    //                 'status' => 'success',
    //                 'statuscode' => 200,
    //                 'message' => 'Enrollment created successfully',
    //                 'data' => [
    //                     'enrollmentdetails' => $enrollmentData,
    //                     'propertydetails' => $propertyDetails,
    //                     'verificationdetails' => $verificationDetails,
    //                     'tenantdetails' => $tenantDetails,
    //                 ],
    //             ];


    //             // $property = WhoweProperty::find($enrollment->property_id);
    //             // $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();
    //             // $propertyImage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();

    //             // $propertyname = WhoweProperty::find($enrollment->property_id);
    //             // $propertyimage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();
    //             // $tenantname = WhoweUser::where('id', $propertyname->tenant_id)->first();
    //             // WhoweNotification::create([
    //             //     'tenant_id' => $enrollment->tenant_id,
    //             //     'owner_id' => $enrollment->owner_id,
    //             //     'message' => "The owner has initiated the enrollment process for {$propertyname->property_name}",
    //             //     'title' => "Enrollment Process Initiated",
    //             //     'module' => 'Enrollment',
    //             //     'send_role' => 1,
    //             //     'received_role' => 2,
    //             //     'read' => 0,
    //             //     'acceptance_code' => $request->acceptanceCode,
    //             //     'type' =>  $PropertyType->category,
    //             //     'property_id' => $enrollment->property_id
    //             // ]);
    //             // if (!empty($tenantname->fcm_token)) {
    //             //     $token =  $tenantname->fcm_token;
    //             // } else {
    //             //     $token = "fb4BRQz9Qpi7eDkVEAPZse:APA91bF_5F_YNsQZxcNwLiXi0RVuZrzEdZfyz-8ksNwXLMTDipAwmIgZaLzzgHCYkZdOsHrmRqFwf03r7_Jht_YmQRvOQIrk9M7xsLv6Qj5yB1-TQPFXRtzY_IYfLAYukQjPeB3XBIbd";
    //             // }
    //             // $title = 'Enrollment Process Initiated';
    //             // $body = "The owner has initiated the enrollment process for {$propertyname->property_name}";
    //             // $image = $propertyImage->file_path;

    //             // // Create the CloudMessage instance
    //             // if ($tenantname->platform == "ANDROID") {
    //             //     $notify = new NotificationController();
    //             //     $response = $notify->PushNotification($title, $body, $token, $image);

    //             //     $messageId = $response['name'] ?? null;

    //             //     $acceptNotification = PushNotification::create([
    //             //         'user_id' => Auth::id(), // Assign the owner's ID
    //             //         'property_id' => $enrollment->property_id,
    //             //         'title' => $title,
    //             //         'body' => $body,
    //             //         'message_id' => $messageId,
    //             //         'role' => 'Enrollment Form Submitted',
    //             //     ]);
    //             // }

    //             return response()->json($responseData, 201);
    //         } else {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 500,
    //                 'message' => 'Failed to create enrollment',
    //             ], 500);
    //         }
    //     } catch (\Exception $e) {
    //         // Handle any exceptions
    //         return response()->json([
    //             'status' => 'failed',
    //             'statuscode' => 400,
    //             'message' => $e->getMessage(),
    //         ], 500);
    //     }
    // }

 public function addOwnerEnrollment(Request $request)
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

            // Validate the incoming request data
            $validatedData = $request->validate([
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date',
                'verification_id' => 'nullable|exists:whowe_verification_tenant_information,id',
                'enrollment_accepted' => 'required|accepted',
                'type' => 'nullable',
            ]);

            // Get the verification information
            $verification = Verification::find($validatedData['verification_id']);

            if (!$verification) {
                // Handle case where verification information is not found
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Verification information not found',
                ], 400);
            }

            // Extract property_id and user_id from the verification
            $propertyId = $verification->property_id;
            $tenantId = $verification->user_id;


            $property = WhoweProperty::find($propertyId);

            if (!$property) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Property not found',
                ], 400);
            }


            $ownerId = $property->user_id;
            $authenticatedUserId = $user->id;
            // Check if the authenticated user ID matches the tenant ID
            if ($authenticatedUserId !== $ownerId) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized: You are not a authorized user to enroll this property',
                ], 400);
            }
            // $enrollmentChecks = WhoweEnrollment::where(function ($query) {
            //     $query->where('tenant_id', Auth::user()->id)
            //           ->orWhere('owner_id', Auth::user()->id);
            // })
            // ->where('type', 'Home')
            // ->where('status', 2)
            // ->where('veryfied_address', 'false')
            // ->get(); // Get all matching records

            // if ($enrollmentChecks->isNotEmpty()) { // Check if there are any records
            //     foreach ($enrollmentChecks as $enrollmentCheck) {
            //         return response()->json([
            //             'status' => 'failed',
            //             'statuscode' => 201,
            //             'message' => 'This user has already added a home property with an overlapping end date.',
            //             'data' => [
            //                 'enrollment_id' => $enrollmentCheck->id
            //             ],
            //         ], 201);
            //     }
            // }     
            // Create a new enrollment record

            $enrollmentCheck = WhoweEnrollment::where('owner_id', $user->id)
            ->where('property_id', $property->id)
            ->where('verification_id',$validatedData['verification_id'])
            ->first();
        
        if (!$enrollmentCheck) {
            // First submission: initialize resubmit_count to 1
            $validatedData['resubmit_count'] = 1;
            $validatedData['status'] = 0;
        } elseif ($enrollmentCheck->resubmit_count < 4) {
            // Increment resubmit_count for subsequent submissions
            $validatedData['resubmit_count'] = $enrollmentCheck->resubmit_count + 1;
            $validatedData['status'] = 0;
        } else {
            
            $enrollmentCheck->update(['status' => 4,'reject_reason' => "You've reached the 4-time resubmission limit"]);
            $verification->update(['status' => 3,'reject_reason' => "You've reached the 4-time resubmission limit"]);
            // $propertyOwnerId = $enrollmentCheck->property->user_id ?? null;
            $property = WhoweProperty::find($propertyId);
            $tenant = WhoweUsers::find($user->id ?? null);
            
            // $notification = WhoweNotification::create([
            //     'tenant_id' => $enrollmentCheck->tenant_id,
            //     'owner_id' => $enrollmentCheck->owner_id,
            //     'message' => "Enrollment already resubmitted 4 times.",
            //     'title' => "Enrollment Count",
            //     'module' => 'Enrollment',
            //     'send_role' => 1,
            //     'received_role' => 2,
            //     'read' => 0,
            //     'type' => $property->category ?? 'Unknown',
            //     'property_id' => $property->id
            // ]);
            // Exceeded the maximum resubmission limit
            return response()->json([
                'status' => 'failure',
                'status_code' => 400,
                'message' => 'Enrollment already resubmitted 4 times.',
            ], 400);
        }
            $enrollment = WhoweEnrollment::updateOrCreate([
                'owner_id' => $ownerId,
                'tenant_id' => $tenantId,
                'property_id' => $propertyId,
                'verification_id' => $validatedData['verification_id'],
                // 'room_category' => $request->room_category,
            ], [
                'start_date' => $validatedData['start_date'],
                'end_date' => $validatedData['end_date'],
                'type' => $property->category,
                'initiate_role' => 1,
                'room_category' => $request->room_category,
                'resubmit_count' => $validatedData['resubmit_count'],
                'status' => 0,
            ]);
            // Extracting only the necessary fields
            $enrollmentData = [
                'id' => $enrollment->id,
                'start_date' => $enrollment->start_date,
                'end_date' => $enrollment->end_date,
                'status' => 0,
                'reject_reason' => $enrollment->reject_reason,
            ];
            // Check if the enrollment was created successfully
            if ($enrollment) {
                // Fetch property details with selected fields
                $propertyDetails = WhoweProperty::select('id', 'property_name', 'short_name')
                    ->with(['media' => function ($query) {
                        $query->select('property_id', 'file_path'); // Select image_url field from WhowePropertyMedia
                    }])
                    ->find($propertyId);


                // Fetch verification details with selected fields
                $verificationDetails = Verification::select('id', 'job_status', 'occupant_type', 'no_of_occupants_adults', 'no_of_occupants_kids', 'has_disabled_person', 'dietary_preference', 'types_of_vehicle', 'companyName', 'companyType', 'OfficeRegistrationNumber', 'additional_information','room_category','gender')
                    ->find($validatedData['verification_id']);

                // Fetch tenant details
                $tenantDetails =  WhoweUsers::find($tenantId, ['id', 'first_name', 'last_name', 'email', 'mobile_no', 'address1', 'address2', 'city', 'state', 'country', 'pincode', 'profile_images']);


                $whowelog = whoweLog::where('verification_id', $verification->id)
                    ->where('title', 'Entrollment Reject')
                    ->where('property_id', $verification->property_id)
                    ->latest()
                    ->first();

                if ($whowelog) {
                    $whowelog->update([
                        'answer' => $request->commands,
                    ]);
                }
                // Combine all details into the response data
                $responseData = [
                    'status' => 'success',
                    'statuscode' => 200,
                    'message' => 'Enrollment created successfully',
                    'data' => [
                        'enrollmentdetails' => $enrollmentData,
                        'propertydetails' => $propertyDetails,
                        'verificationdetails' => $verificationDetails,
                        'tenantdetails' => $tenantDetails,
                    ],
                ];


                // $property = WhoweProperty::find($enrollment->property_id);
                // $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();
                // $propertyImage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();

                // $propertyname = WhoweProperty::find($enrollment->property_id);
                // $propertyimage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();
                // $tenantname = WhoweUser::where('id', $propertyname->tenant_id)->first();
                // WhoweNotification::create([
                //     'tenant_id' => $enrollment->tenant_id,
                //     'owner_id' => $enrollment->owner_id,
                //     'message' => "The owner has initiated the enrollment process for {$propertyname->property_name}",
                //     'title' => "Enrollment Process Initiated",
                //     'module' => 'Enrollment',
                //     'send_role' => 1,
                //     'received_role' => 2,
                //     'read' => 0,
                //     'acceptance_code' => $request->acceptanceCode,
                //     'type' =>  $PropertyType->category,
                //     'property_id' => $enrollment->property_id
                // ]);
                // if (!empty($tenantname->fcm_token)) {
                //     $token =  $tenantname->fcm_token;
                // } else {
                //     $token = "fb4BRQz9Qpi7eDkVEAPZse:APA91bF_5F_YNsQZxcNwLiXi0RVuZrzEdZfyz-8ksNwXLMTDipAwmIgZaLzzgHCYkZdOsHrmRqFwf03r7_Jht_YmQRvOQIrk9M7xsLv6Qj5yB1-TQPFXRtzY_IYfLAYukQjPeB3XBIbd";
                // }
                // $title = 'Enrollment Process Initiated';
                // $body = "The owner has initiated the enrollment process for {$propertyname->property_name}";
                // $image = $propertyImage->file_path;

                // // Create the CloudMessage instance
                // if ($tenantname->platform == "ANDROID") {
                //     $notify = new NotificationController();
                //     $response = $notify->PushNotification($title, $body, $token, $image);

                //     $messageId = $response['name'] ?? null;

                //     $acceptNotification = PushNotification::create([
                //         'user_id' => Auth::id(), // Assign the owner's ID
                //         'property_id' => $enrollment->property_id,
                //         'title' => $title,
                //         'body' => $body,
                //         'message_id' => $messageId,
                //         'role' => 'Enrollment Form Submitted',
                //     ]);
                // }

                return response()->json($responseData, 201);
            } else {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 500,
                    'message' => 'Failed to create enrollment',
                ], 500);
            }
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json([
                'status' => 'failed',
                'statuscode' => 400,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
    public function generateAcceptanceCode(Request $request)
    {
        try {
            // Get the authenticated user
            $user = Auth::user();

            // Check if the user is authent   icated
            if (!$user) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized',
                ], 401);
            }

            // Validate the incoming request data
            $validatedData = $request->validate([
                'enrollment_id' => 'required|exists:whowe_enrollment,id',
            ]);

            // Get the enrollment ID from the request
            $enrollmentId = $validatedData['enrollment_id'];

            // Retrieve the enrollment record
            $enrollment = WhoweEnrollment::findOrFail($enrollmentId);

            // Check if the enrollment status is already enrolled
            if ($enrollment->status == 1) {

                // Generate acceptance code (Example: random string)
                $acceptanceCode = substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 5);

                // Save acceptance code in the database
                $acceptanceCodeRecord = WhoweEnrollmentAcceptanceCode::create([
                    'enrollment_id' => $enrollmentId,
                    'owner_id' => $enrollment->owner_id,
                    'tenant_id' => $enrollment->tenant_id,
                    'acceptance_code' => $acceptanceCode,
                    'expire_at' => now()->addDays(7),

                ]);
                // $this->sendOwnerEnrollment($acceptanceCode); 
                // Update WhoweEnrollment table
                $enrollment = WhoweEnrollment::find($enrollmentId);
                if ($enrollment) {
                    $enrollment->isCodeGenerated = true;
                    $enrollment->save();
                }
                $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();
                if ($request->resubmit == "resubmitted") {
                    $title1 = 'Enrollment re-requested';
                    $title = "Enrollment re-requested for {$PropertyType->property_name} ({$PropertyType->category})";
                    $message = "{$user->first_name} has re-requested the enrollment.";
                } else {
                    $title = "Enrollment Accepted for {$PropertyType->property_name} ({$PropertyType->category})";
                    $title1 = 'Enrollment Accepted';
                    $message = "Enrollment is approved.";
                }
                $check = WhoweNotification::latest()->first();
                $check->update(['acceptance_code' => $acceptanceCode]);
                if (!($check && $check->title1 == "Enrollment Process Initiated" || $check && $check->title1 == "Enrollment Process reinitiated")) {
                    // Create notification
                    $notification = WhoweNotification::create([
                        'tenant_id' => $enrollment->tenant_id, // Assign the tenant's ID
                        'owner_id' => $enrollment->owner_id, // Assign the owner's ID
                        'message' => $message,
                        'title' =>  $title,
                        'module' => 'Enrollment',
                        'send_role' => 1,
                        'received_role' => 2,
                        'read' => 0,
                        'acceptance_code' => $acceptanceCode,
                        'type' =>  $PropertyType->category,
                        'property_id' => $enrollment->property_id
                    ]);
                    $propertyImage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();

                    $propertyname = WhoweProperty::find($enrollment->property_id);
                    $propertyimage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();
                    $tenantname = WhoweUser::where('id', $enrollment->tenant_id)->first();

                    if (!empty($tenantname->fcm_token)) {
                        $token =  $tenantname->fcm_token;
                    } else {
                        $token = "fb4BRQz9Qpi7eDkVEAPZse:APA91bF_5F_YNsQZxcNwLiXi0RVuZrzEdZfyz-8ksNwXLMTDipAwmIgZaLzzgHCYkZdOsHrmRqFwf03r7_Jht_YmQRvOQIrk9M7xsLv6Qj5yB1-TQPFXRtzY_IYfLAYukQjPeB3XBIbd";
                    }
                    // $title = 'Enrollment Accepted';
                    $body =  $message;
                    // $image = $propertyImage->file_path;
                    $image = null;
                    //if ($tenantname->platform == "ANDROID") {
                        $notify = new NotificationController();
                        $response = $notify->PushNotification($title, $body, $token, $image);

                        $messageId = $response['name'] ?? null;

                        $acceptNotification = PushNotification::create([
                            'user_id' => Auth::id(), // Assign the owner's ID
                            'property_id' => $enrollment->property_id,
                            'title' => $title,
                            'body' => $body,
                            'message_id' => $messageId,
                            'role' => 'Enrollment process initiated',
                        ]);
                    //}
                } elseif ($title1 == 'Enrollment re-requested') {
                    // Create notification
                    $notification = WhoweNotification::create([
                        'tenant_id' => $enrollment->tenant_id, // Assign the tenant's ID
                        'owner_id' => $enrollment->owner_id, // Assign the owner's ID
                        'message' => $message,
                        'title' =>  $title,
                        'module' => 'Enrollment',
                        'send_role' => 1,
                        'received_role' => 2,
                        'read' => 0,
                        'acceptance_code' => $acceptanceCode,
                        'type' =>  $PropertyType->category,
                        'property_id' => $enrollment->property_id
                    ]);
                    $propertyImage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();

                    $propertyname = WhoweProperty::find($enrollment->property_id);
                    $propertyimage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();
                    $tenantname = WhoweUser::where('id', $enrollment->tenant_id)->first();

                    if (!empty($tenantname->fcm_token)) {
                        $token =  $tenantname->fcm_token;
                    } else {
                        $token = "fb4BRQz9Qpi7eDkVEAPZse:APA91bF_5F_YNsQZxcNwLiXi0RVuZrzEdZfyz-8ksNwXLMTDipAwmIgZaLzzgHCYkZdOsHrmRqFwf03r7_Jht_YmQRvOQIrk9M7xsLv6Qj5yB1-TQPFXRtzY_IYfLAYukQjPeB3XBIbd";
                    }
                    // $title = 'Enrollment Accepted';
                    $body =  $message;
                    // $image = $propertyImage->file_path;
                    $image = null;
                    //if ($tenantname->platform == "ANDROID") {
                        $notify = new NotificationController();
                        $response = $notify->PushNotification($title, $body, $token, $image);

                        $messageId = $response['name'] ?? null;

                        $acceptNotification = PushNotification::create([
                            'user_id' => Auth::id(), // Assign the owner's ID
                            'property_id' => $enrollment->property_id,
                            'title' => $title,
                            'body' => $body,
                            'message_id' => $messageId,
                            'role' => 'Enrollment process initiated',
                        ]);
                    //}
                }
                return response()->json([
                    'status' => 'success',
                    'statuscode' => 200,
                    'message' => 'Acceptance code generated successfully.',
                    'acceptance_code' => $acceptanceCode,
                ]);
            } elseif ($enrollment->status == 2) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'You are already enrolled for this property.',
                ], 400);
            } elseif ($enrollment->status == 3) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'You are already rejected for this property.',
                ], 400);
            }
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json([
                'status' => 'failed',
                'statuscode' => 400,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function deleteAllverification(Request $request)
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

            // Validate the incoming request data
            $validatedData = $request->validate([
                'enrollment_id' => 'nullable|exists:whowe_enrollment,id',
            ]);

            // Get the verification information
            $enrollment = WhoweEnrollment::find($validatedData['enrollment_id']);

            if (!$enrollment) {
                // Handle case where verification information is not found
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment information not found',
                ], 400);
            }

            // Extract property_id and user_id from the verification
            $propertyId = $enrollment->property_id;
            $tenantId = $enrollment->tenant_id;

            $property = WhoweProperty::find($propertyId);

            if (!$property) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Property not found',
                ], 400);
            }

            $ownerId = $property->user_id;
            $authenticatedUserId = $user->id;

            // Check if the authenticated user ID matches the tenant ID
            if ($authenticatedUserId !== $ownerId) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized: You are not an authorized user to delete verifications for this property',
                ], 400);
            }

            // Mark all verifications of the property as archived, except for the verification associated with the tenant
            Verification::where('property_id', $propertyId)
                ->where('user_id', '!=', $tenantId)
                ->update(['status' => 3]);



            // Combine all details into the response data
            $responseData = [
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'All pending Verifications rejected successfully',
            ];

            // Return the response data
            return response()->json($responseData, 200);
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json([
                'status' => 'failed',
                'statuscode' => 400,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function getOwnerEnrollmentList()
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

            // Retrieve owner enrollments with related property, location, media, property type, verification, and tenant details
            $ownerEnrollments = WhoweEnrollment::with([
                'property' => function ($query) {
                    $query->select('id', 'property_name', 'short_name', 'category', 'size', 'property_type','other_property_commercial');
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
                    $query->select('id', 'job_status', 'occupant_type', 'no_of_occupants_adults', 'no_of_occupants_kids', 'has_disabled_person', 'dietary_preference', 'types_of_vehicle', 'companyName', 'companyType', 'OfficeRegistrationNumber', 'additional_information','room_category','gender');
                },
                'tenant' => function ($query) {
                    $query->select('id', 'first_name', 'last_name', 'email', 'mobile_no', 'address1', 'address2', 'city', 'state', 'country', 'pincode', 'profile_images');
                },
                'resubmitinfo'
            ])
                ->where('owner_id', $user->id)
                //->where('status', '!=', 5)
                 ->orderBy('id','desc')
                ->get();
                foreach ($ownerEnrollments as $enrollment) {
                    // dd($enrollment->property->other_property_commercial);die;
                    if ($enrollment->property && $enrollment->property->propertyType) {
                        if ($enrollment->property->propertyType->type === 'Others' && !empty($enrollment->property->other_property_commercial)) {
                            $enrollment->property->propertyType->type .= ' - ' . $enrollment->property->other_property_commercial;
                        }
                    }
                }
            // Initialize the enrollments data array
            $enrollmentsData = [
                'Home' => [
                    'enrolling' => [],
                    'enrolled' => [],
                    'rejected' => [],
                    'rejected_permanently' => [],
                    'all' => [],
                ],
                'Commercial' => [
                    'enrolling' => [],
                    'enrolled' => [],
                    'rejected' => [],
                    'rejected_permanently' => [],
                    'all' => [],
                ],
                'Pg' => [
                    'enrolling' => [],
                    'enrolled' => [],
                    'rejected' => [],
                    'rejected_permanently' => [],
                    'all' => [],
                ],
            ];

            // Loop through each owner enrollment and categorize by status and property category
            foreach ($ownerEnrollments as $enrollment) {
                // Get the property category
                $propertyCategory = ucfirst(strtolower($enrollment->property->category));

                // Add the enrollment to the appropriate status array within its property category
                switch ($enrollment->status) {
                    case 1:
                        // Enrolling
                        $enrollmentsData[$propertyCategory]['enrolling'][] = $enrollment;
                        $enrollmentsData[$propertyCategory]['all'][] = $enrollment;
                        break;
                    case 2:
                        // Enrolled (Accepted)
                        $enrollmentsData[$propertyCategory]['enrolled'][] = $enrollment;
                        $enrollmentsData[$propertyCategory]['all'][] = $enrollment;
                        break;
                    case 3:
                        // Enrolled (Rejected)
                        $enrollmentsData[$propertyCategory]['rejected'][] = $enrollment;
                        $enrollmentsData[$propertyCategory]['all'][] = $enrollment;
                        break;
                    case 4:
                        // Enrolled (Rejected Permanently)
                        $enrollmentsData[$propertyCategory]['rejected_permanently'][] = $enrollment;
                        $enrollmentsData[$propertyCategory]['all'][] = $enrollment;
                        break;
                   case 5:
                        // Enrolled (Rejected Permanently)
                        $enrollmentsData[$propertyCategory]['cancel'][] = $enrollment;
                        $enrollmentsData[$propertyCategory]['all'][] = $enrollment;
                        break;
                    default:
                        // Handle any other status if needed
                        break;
                }
            }

            // Return the JSON response with the categorized enrollment data
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Owner enrollment list retrieved successfully',
                'data' => $enrollmentsData,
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


    public function getTenantEnrollmentList()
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

            // Retrieve tenant enrollments with related property, location, media, property type, verification, and tenant details
            $tenantEnrollments = WhoweEnrollment::with([
                'property' => function ($query) {
                    $query->select('id', 'property_name', 'short_name', 'category', 'size', 'property_type','other_property_commercial');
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
                    $query->select('id', 'job_status', 'occupant_type', 'no_of_occupants_adults', 'no_of_occupants_kids', 'has_disabled_person', 'dietary_preference', 'types_of_vehicle', 'companyName', 'companyType', 'OfficeRegistrationNumber', 'additional_information','room_category','gender');
                },
                'tenant' => function ($query) {
                    $query->select('id', 'first_name', 'last_name', 'email', 'mobile_no', 'address1', 'address2', 'city', 'state', 'country', 'pincode', 'profile_images');
                },
                'resubmitinfo'
            ])
                ->where('tenant_id', $user->id)
                // ->where('status', '!=', 5)
                 ->orderBy('id','desc')
                ->get();

                foreach ($tenantEnrollments as $enrollment) {
                    // dd($enrollment->property->other_property_commercial);die;
                    if ($enrollment->property && $enrollment->property->propertyType) {
                        if ($enrollment->property->propertyType->type === 'Others' && !empty($enrollment->property->other_property_commercial)) {
                            $enrollment->property->propertyType->type .= ' - ' . $enrollment->property->other_property_commercial;
                        }
                    }
                }
            // Initialize the enrollments data array
            $enrollmentsData = [
                'Home' => [
                    'enrolling' => [],
                    'enrolled' => [],
                    'rejected' => [],
                    'rejected_permanently' => [],
                    'all' => [],
                ],
                'Commercial' => [
                    'enrolling' => [],
                    'enrolled' => [],
                    'rejected' => [],
                    'rejected_permanently' => [],
                    'all' => [],
                ],
                'Pg' => [
                    'enrolling' => [],
                    'enrolled' => [],
                    'rejected' => [],
                    'rejected_permanently' => [],
                    'all' => [],
                ],
            ];

            // Loop through each tenant enrollment and categorize by status and property category
            foreach ($tenantEnrollments as $enrollment) {
                // Get the property category
                $propertyCategory = ucfirst(strtolower($enrollment->property->category));

                // Add the enrollment to the appropriate status array within its property category
                switch ($enrollment->status) {
                    case 1:
                        $enrollmentsData[$propertyCategory]['enrolling'][] = $enrollment;
                        $enrollmentsData[$propertyCategory]['all'][] = $enrollment;
                        break;
                    case 2:
                        $enrollmentsData[$propertyCategory]['enrolled'][] = $enrollment;
                        $enrollmentsData[$propertyCategory]['all'][] = $enrollment;
                        break;
                    case 3:
                        $enrollmentsData[$propertyCategory]['rejected'][] = $enrollment;
                        $enrollmentsData[$propertyCategory]['all'][] = $enrollment;
                        break;
                    case 4:
                        $enrollmentsData[$propertyCategory]['rejected_permanently'][] = $enrollment;
                        $enrollmentsData[$propertyCategory]['all'][] = $enrollment;
                        break;
                    case 5:
                        // Enrolled (Rejected Permanently)
                        $enrollmentsData[$propertyCategory]['cancel'][] = $enrollment;
                        $enrollmentsData[$propertyCategory]['all'][] = $enrollment;
                        break;
                    default:
                        // Handle any other status if needed
                        break;
                }
                //     $enrollment->tenant = $enrollment->owner;
                // unset($enrollment->owner);
            }
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Tenant enrollment list retrieved successfully',
                'data' => $enrollmentsData,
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

    public function sendOwnerEnrollment(Request $request)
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

            // Validate the incoming request data
            $validatedData = $request->validate([

                'enrollment_id' => 'nullable|exists:whowe_enrollment,id',
            ]);


            // Get the verification information
            $enrollment = WhoweEnrollment::find($validatedData['enrollment_id']);

            if (!$enrollment) {
                // Handle case where verification information is not found
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment information not found',
                ], 400);
            }

            // Extract property_id and user_id from the verification
            $ownerId = $enrollment->owner_id;
            $tenantId = $enrollment->tenant_id;
            // Get the user ID from the authenticated user
            $authenticatedUserId = $user->id;
            // Check if the authenticated user ID matches the tenant ID
            if ($authenticatedUserId !== $ownerId) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized: You are not a authorized user to enroll this property',
                ], 400);
            }

            $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();
            $propertyImage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();

            $propertyname = WhoweProperty::find($enrollment->property_id);
            $propertyimage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();
            $tenantname = WhoweUser::where('id', $tenantId)->first();
            if ($request->resubmit == "resubmitted") {
                $title = "Enrollment Process reinitiated for {$propertyname->property_name} ({$propertyname->category})";
                $title1 = "Enrollment Process reinitiated";
                // $title = 'Enrollment Process reinitiated';
                $message = "{$user->first_name} reinitiated enrollment. Submit the code send to your phone and email.";
            } else {
                $title = "Enrollment Process Initiated for {$propertyname->property_name} ({$propertyname->category})";
                $title1 = "Enrollment Process Initiated";
                $message = "{$user->first_name} initiated enrollment. Submit the code send to your phone and email.";
                // $this->generateAcceptanceCode($request->input('initiated', 1));
            }
            $notification = WhoweNotification::create([
                'tenant_id' => $tenantId, // Assign the tenant's ID
                'owner_id' => $ownerId, // Assign the owner's ID
                'message' =>  $message,
                'title' => $title,
                'module' => 'Enrollment',
                'send_role' => 1,
                'received_role' => 2,
                // 'acceptance_code' => $acceptanceCode,
                'read' => 0,
                'type' =>  $PropertyType->category,
                'property_id' => $enrollment->property_id,
                'title1' => $title1
            ]);

            if (!empty($tenantname->fcm_token)) {
                $token =  $tenantname->fcm_token;
            } else {
                $token = "cYcrPyzGQp-qhwNXn9MNrt:APA91bFsZTL9l7LEhUZtgaXgTSmN7wDKYe8TTEp6Y7VUSYrEZwZu9Zo29S6QsWl8ZxQwcn1We3LprLYO8ftJopKTj9xWi_QWJUvydOm0dGfrhTNXLr8BFBxyj4WmlJEKd_HNE31zUgGW";
            }
            // $title = 'Enrollment Process Initiated';
            $body = $message;
            // $image = $propertyImage->file_path;
            $image = null;


            // Create the CloudMessage instance
            //if ($tenantname->platform == "ANDROID") {
                $notify = new NotificationController();
                $response = $notify->PushNotification($title, $body, $token, $image);

                $messageId = $response['name'] ?? null;

                $acceptNotification = PushNotification::create([
                    'user_id' => Auth::id(), // Assign the owner's ID
                    'property_id' => $enrollment->property_id,
                    'title' => $title,
                    'body' => $body,
                    'message_id' => $messageId,
                    'role' => 'Enrollment Process Initiated',
                ]);
            //}

            $enrollment->update(['status' => 1]);
            return response()->json([
                'status' => 'success',
                'status_code' => 200,
                'message' => 'Enrollment details sent successfully',
                'data' => [
                    'enrollment_id' => $enrollment->id,
                    'notification_id' => $notification->id
                ]
            ], 200);
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json([
                'status' => 'failed',
                'statuscode' => 400,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function getAcceptanceCode(Request $request)
    {
        try {
            // Get the authenticated user (tenant)
            $tenant = Auth::user();

            // Check if the user is authenticated
            if (!$tenant) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized',
                ], 401);
            }

            // Validate the incoming request data
            $validatedData = $request->validate([
                'enrollment_id' => 'required|exists:whowe_enrollment,id',
            ]);

            $enrollment = WhoweEnrollment::find($validatedData['enrollment_id']);

            if (!$enrollment) {
                // Handle case where verification information is not found
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment information not found',
                ], 400);
            }


            $tenantId = $enrollment->tenant_id;
            $authenticatedUserId = $tenant->id;
            // Check if the authenticated user ID matches the tenant ID
            if ($authenticatedUserId !== $tenantId) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized: You are not a authorized user to enroll this property',
                ], 400);
            }
            // Get the enrollment ID from the request
            $enrollmentId = $validatedData['enrollment_id'];

            // Retrieve the acceptance code for the specified enrollment and tenant
            $acceptanceCode = WhoweEnrollmentAcceptanceCode::where('enrollment_id', $enrollmentId)
                ->where('tenant_id', $tenant->id)
                ->first();

            // Check if acceptance code exists
            if (!$acceptanceCode) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Acceptance code not found for the specified enrollment and tenant',
                ], 404);
            }

            // Return the acceptance code in the response
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Acceptance code retrieved successfully',
                'acceptance_code' => $acceptanceCode->acceptance_code,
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

    public function submitAcceptanceCode(Request $request)
    {
        try {
            // Get the authenticated user (tenant)
            $tenant = Auth::user();

            // Check if the user is authenticated
            if (!$tenant) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized',
                ], 401);
            }

            // Validate the incoming request data
            $validatedData = $request->validate([
                'enrollment_id' => 'required|exists:whowe_enrollment,id',
                'acceptance_code' => 'required|string',
            ]);

            // Get the enrollment ID and acceptance code from the request
            $enrollmentId = $validatedData['enrollment_id'];
            $submittedAcceptanceCode = $validatedData['acceptance_code'];

            // $enrollmentCheck = WhoweEnrollment::where('tenant_id',Auth::user()->id)
            // ->where('type','Home')
            // ->where('status',2)
            // ->exists();
            // if($enrollmentCheck){
            //     return response()->json([
            //         'status' => 'failed',
            //         'statuscode' => 400,
            //         'message' => 'Already This User Add Home Property',
            //     ], 400);
            // }
            // Retrieve the enrollment record
            $enrollment = WhoweEnrollment::findOrFail($enrollmentId);
            // Check if the authenticated user ID matches the tenant ID
            if ($tenant->id !== $enrollment->tenant_id) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized: You are not authorized to submit an acceptance code for this enrollment',
                ], 400);
            }

            if (!$tenant->is_new_address && $enrollment->type == 'Home') {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 201,
                    'message' => 'Please update you address.',
                ], 201);
            }
            // Check if the enrollment status is already enrolled (status = 2)
            if ($enrollment->status === 2) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'You are already enrolled for this property.',
                ], 400);
            }
            // Retrieve the acceptance code for the specified enrollment and tenant
            $acceptanceCode = WhoweEnrollmentAcceptanceCode::where('enrollment_id', $enrollmentId)
                ->where('tenant_id', $tenant->id)
                ->latest()
                ->first();

            // Check if acceptance code exists
            if (!$acceptanceCode) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Acceptance code not found for the specified enrollment and tenant',
                ], 404);
            }
            if ($submittedAcceptanceCode === $acceptanceCode->acceptance_code) {
                $property = WhoweProperty::find($enrollment->property_id);
                $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();
                $propertyImage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();

                $propertyname = WhoweProperty::find($enrollment->property_id);
                $propertyimage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();
                $tenantname = WhoweUser::where('id', $enrollment->owner_id)->first();
                WhoweNotification::create([
                    'tenant_id' => $enrollment->tenant_id,
                    'owner_id' => $enrollment->owner_id,
                    'message' => "{$tenant->first_name} successfully enrolled.",
                    'title' => "Enrollment confirmation for {$propertyname->property_name} ({$propertyname->category})",
                    'module' => 'Enrollment',
                    'send_role' => 2,
                    'received_role' => 1,
                    'read' => 0,
                    'acceptance_code' => $request->acceptanceCode,
                    'type' =>  $PropertyType->category,
                    'property_id' => $enrollment->property_id
                ]);
                if (!empty($tenantname->fcm_token)) {
                    $token =  $tenantname->fcm_token;
                } else {
                    $token = "fb4BRQz9Qpi7eDkVEAPZse:APA91bF_5F_YNsQZxcNwLiXi0RVuZrzEdZfyz-8ksNwXLMTDipAwmIgZaLzzgHCYkZdOsHrmRqFwf03r7_Jht_YmQRvOQIrk9M7xsLv6Qj5yB1-TQPFXRtzY_IYfLAYukQjPeB3XBIbd";
                }
                $title = "Enrollment confirmation for {$propertyname->property_name} ({$propertyname->category})";
                $body = "{$tenant->first_name} successfully enrolled.";
                // $image = $propertyImage->file_path;
                $image = null;
                //if ($tenantname->platform == "ANDROID") {
                    $notify = new NotificationController();
                    $response = $notify->PushNotification($title, $body, $token, $image);

                    $messageId = $response['name'] ?? null;

                    // // Create the PushNotification record
                    $acceptNotification = PushNotification::create([
                        'user_id' => Auth::id(), // Assign the owner's ID
                        'property_id' => $enrollment->property_id,
                        'title' => $title,
                        'body' => $body,
                        'message_id' => $messageId,
                        'role' => 'Enrollment confirmation',
                    ]);
                //}
            }
            // Check if the submitted acceptance code matches the stored acceptance code
            if ($submittedAcceptanceCode === $acceptanceCode->acceptance_code) {


                $enrollment->update(['status' => 2]);

                // Find the associated property
                $property = WhoweProperty::find($enrollment->property_id);

                // Update the is_active property
                if ($property) {
                    $property->update([
                        'is_active' => 1,
                        'status' => 6
                    ]);
                }


                $VerficationUpdated = Verification::where('property_id', $enrollment->property_id)->where('user_id', '!=', $tenant->id)->update([
                    'reject_reason' => 'The property has been rented to another tenant.',
                    'status' => 3
                ]);

                if ($enrollment->type == 'Home') {
                    $tenant = WhoweUsers::find($tenant->id);
                    $tenant->is_new_address = 0;
                    $tenant->save();
                }
                // Acceptance code matches
                return response()->json([
                    'status' => 'success',
                    'statuscode' => 200,
                    'message' => 'Congratulations! Your enrollment is completed',
                ]);
            } else {
                // Acceptance code does not match
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Invalid acceptance code',
                ], 400);
            }
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json([
                'status' => 'failed',
                'statuscode' => 500,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function rejectEnrollment(Request $request)
    {
        try {
            // Get the authenticated user (owner)
            $owner = Auth::user();

            // Check if the user is authenticated
            if (!$owner) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized',
                ], 401);
            }

            // Validate the incoming request data
            $validatedData = $request->validate([
                'enrollment_id' => 'required|exists:whowe_enrollment,id',
                'reject_reason' => 'nullable|string|max:255',
            ]);

            // Get the enrollment ID from the request
            $enrollmentId = $validatedData['enrollment_id'];

            // Retrieve the enrollment record
            $enrollment = WhoweEnrollment::findOrFail($enrollmentId);

            $VerificationName = Verification::where('id', $enrollment->verification_id)->first();
            $ReceiverName = WhoweUsers::where('id', $enrollment->tenant_id)->first();
            $datetime = new \DateTime('now', new \DateTimeZone('Asia/Kolkata'));
            $Log =  whoweLog::create([
                'owner_id' => $enrollment->owner_id, // Assign the owner's ID
                'sender_name' => Auth::user()->first_name . ' ' . Auth::user()->last_name,
                'tenant_id' => $enrollment->tenant_id, // Assign the tenant's ID
                'receiver_name' => $ReceiverName->first_name . ' ' . $ReceiverName->last_name,
                'title' => 'Entrollment Reject',
                'property_id' =>  $enrollment->property_id,
                'log_message' => 'Entrollment Reject Owner',
                'reject_reason' => $request->reject_reason,
                'date' => $datetime->format('d/m/Y h:i A'),
                'verification_id' => $enrollment->verification_id,
                'enrollment_id' =>  $enrollment->id,
            ]);

            // Check if the authenticated user ID matches the owner ID of the enrollment
            if ($owner->id !== $enrollment->owner_id) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized: You are not authorized to reject this enrollment',
                ], 400);
            }

            // Check if the enrollment is already enrolled or rejected
            if ($enrollment->status == 2 || $enrollment->status == 3) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment cannot be rejected. It is already enrolled or rejected.',
                ], 400);
            }

            // Check if the enrollment is currently enrolling
            if ($enrollment->status != 1) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment cannot be rejected. It is not currently enrolling.',
                ], 400);
            }

            // Update the enrollment status to rejected (status = 3) and store the reject reason
            $rejectReason = $validatedData['reject_reason'] ?? null;
            if($enrollment->resubmit_count == '4'){
                $enrollment->update(['status' => 4 , 'reject_reason' => "Resubmission limit reached"  ]);   
               }else{
                 $enrollment->update(['status' => 3, 'reject_reason' => $rejectReason]);  
               }

            // $enrollment->update(['status' => 3, 'reject_reason' => $rejectReason]);
            $VerificationName->update(['status' => 1,'reject_reason' => $rejectReason]);

            $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();
            $propertyImage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();

            $propertyname = WhoweProperty::find($enrollment->property_id);
            $propertyimage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();
            $tenantname = WhoweUser::where('id', $enrollment->tenant_id)->first();
            $notification = WhoweNotification::create([
                'tenant_id' => $enrollment->tenant_id, // Assign the tenant's ID
                'owner_id' => $enrollment->owner_id, // Assign the owner's ID
                'message' => "{$owner->first_name} submitted a query.",
                'title' => "Enrollment Query for {$propertyname->property_name} ({$propertyname->category})",
                'module' => 'Enrollment',
                'send_role' => 1,
                'received_role' => 2,
                'read' => 0,
                'type' =>  $PropertyType->category,
                'property_id' => $enrollment->property_id
            ]);

            if (!empty($tenantname->fcm_token)) {
                $token =  $tenantname->fcm_token;
            } else {
                $token = "cYcrPyzGQp-qhwNXn9MNrt:APA91bFsZTL9l7LEhUZtgaXgTSmN7wDKYe8TTEp6Y7VUSYrEZwZu9Zo29S6QsWl8ZxQwcn1We3LprLYO8ftJopKTj9xWi_QWJUvydOm0dGfrhTNXLr8BFBxyj4WmlJEKd_HNE31zUgGW";
            }
            $title ="Enrollment Query for {$propertyname->property_name} ({$propertyname->category})";
            $body = "{$owner->first_name} submitted a query.";
            // $image = $propertyImage->file_path;
            $image = null;

            //if ($tenantname->platform == "ANDROID") {
                $notify = new NotificationController();
                $response = $notify->PushNotification($title, $body, $token, $image);

                $messageId = $response['name'] ?? null;

                $acceptNotification = PushNotification::create([
                    'user_id' => Auth::id(), // Assign the owner's ID
                    'property_id' => $enrollment->property_id,
                    'title' => $title,
                    'body' => $body,
                    'message_id' => $messageId,
                    'role' => 'Enrollment Query',
                ]);
            //}



            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Enrollment rejected successfully',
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


    public function rejectEnrollmentPermanently(Request $request)
    {
        try {
            // Get the authenticated user (owner)
            $owner = Auth::user();

            // Check if the user is authenticated
            if (!$owner) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized',
                ], 401);
            }

            // Validate the incoming request data
            $validatedData = $request->validate([
                'enrollment_id' => 'required|exists:whowe_enrollment,id',
                'reject_reason' => 'nullable|string|max:255',
            ]);

            // Get the enrollment ID from the request
            $enrollmentId = $validatedData['enrollment_id'];

            // Retrieve the enrollment record
            $enrollment = WhoweEnrollment::findOrFail($enrollmentId);

            // Check if the authenticated user ID matches the owner ID of the enrollment
            if ($owner->id !== $enrollment->owner_id) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized: You are not authorized to reject this enrollment',
                ], 400);
            }

            // Check if the enrollment is already enrolled
            if ($enrollment->status == 2) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment cannot be rejected. It is already enrolled.',
                ], 400);
            }

            // Check if the enrollment is already permanently rejected
            if ($enrollment->status == 4) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment is already permanently rejected.',
                ], 400);
            }
            // Check if the enrollment is already rejected
            if ($enrollment->status == 3) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment cannot be rejected. It is already rejected.',
                ], 400);
            }

            // Check if the enrollment is currently enrolling
            if ($enrollment->status != 1) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment cannot be rejected. It is not currently enrolling.',
                ], 400);
            }

            // Update the enrollment status to rejected (status = 3) and store the reject reason
            $rejectReason = $validatedData['reject_reason'] ?? null;
            $enrollment->update(['status' => 4, 'reject_reason' => $rejectReason]);

            $verification = Verification::findOrFail($enrollment->verification_id);
            $verification->update(['status' => 3, 'reject_reason' => $rejectReason]);

            $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();
            $propertyImage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();

            $propertyname = WhoweProperty::find($enrollment->property_id);
            $propertyimage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();
            $tenantname = WhoweUser::where('id', $enrollment->tenant_id)->first();
            $notification = WhoweNotification::create([
                'tenant_id' => $enrollment->tenant_id, // Assign the tenant's ID
                'owner_id' => $enrollment->owner_id, // Assign the owner's ID
                'sender_name' => Auth::user()->first_name . ' ' . Auth::user()->last_name,
                'receiver_name' => $tenantname->first_name . ' ' . $tenantname->last_name,
                'message' => "{$owner->first_name},your enrollment is rejected.",
                'title' => "Enrollment Rejected for {$propertyname->property_name} ({$propertyname->category})",
                'module' => 'Enrollment',
                'send_role' => 1,
                'received_role' => 2,
                'read' => 0,
                'type' =>  $PropertyType->category,
                'property_id' => $enrollment->property_id
            ]);

            if (!empty($tenantname->fcm_token)) {
                $token =  $tenantname->fcm_token;
            } else {
                $token = "cYcrPyzGQp-qhwNXn9MNrt:APA91bFsZTL9l7LEhUZtgaXgTSmN7wDKYe8TTEp6Y7VUSYrEZwZu9Zo29S6QsWl8ZxQwcn1We3LprLYO8ftJopKTj9xWi_QWJUvydOm0dGfrhTNXLr8BFBxyj4WmlJEKd_HNE31zUgGW";
            }
            $title = "Enrollment Rejected for {$propertyname->property_name} ({$propertyname->category})";
            $body = "{$owner->first_name},your enrollment is rejected.";
            // $image = $propertyImage->file_path;
            $image = null;
            //if ($tenantname->platform == "ANDROID") {
                $notify = new NotificationController();
                $response = $notify->PushNotification($title, $body, $token, $image);

                $messageId = $response['name'] ?? null;

                $acceptNotification = PushNotification::create([
                    'user_id' => Auth::id(), // Assign the owner's ID
                    'property_id' => $enrollment->property_id,
                    'title' => $title,
                    'body' => $body,
                    'message_id' => $messageId,
                    'role' => 'Enrollment Rejected',
                ]);
            //}


            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Enrollment permanently rejected successfully',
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

    public function rejectEnrollmentByTenant(Request $request)
    {
        try {
            // Get the authenticated user (tenant)
            $tenant = Auth::user();

            // Check if the user is authenticated
            if (!$tenant) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized',
                ], 401);
            }

            // Validate the incoming request data
            $validatedData = $request->validate([
                'enrollment_id' => 'required|exists:whowe_enrollment,id',
                'reject_reason' => 'nullable|string|max:255',
            ]);

            // Get the enrollment ID from the request
            $enrollmentId = $validatedData['enrollment_id'];

            // Retrieve the enrollment record
            $enrollment = WhoweEnrollment::findOrFail($enrollmentId);
            $VerificationName = Verification::where('id', $enrollment->verification_id)->first();
            $ReceiverName = WhoweUsers::where('id', $enrollment->owner_id)->first();
            $datetime = new \DateTime('now', new \DateTimeZone('Asia/Kolkata'));
            $Log =  whoweLog::create([
                'owner_id' => $enrollment->owner_id, // Assign the owner's ID
                'sender_name' => Auth::user()->first_name . ' ' . Auth::user()->last_name,
                'tenant_id' => $enrollment->tenant_id, // Assign the tenant's ID
                'receiver_name' => $ReceiverName->first_name . ' ' . $ReceiverName->last_name,
                'title' => 'Entrollment Reject',
                'property_id' =>  $enrollment->property_id,
                'log_message' => 'Entrollment Reject Owner',
                'reject_reason' => $request->reject_reason,
                'date' => $datetime->format('d/m/Y h:i A'),
                'verification_id' => $enrollment->verification_id,
                'enrollment_id' =>  $enrollment->id,
            ]);
            // Check if the authenticated user ID matches the owner ID of the enrollment
            if ($tenant->id !== $enrollment->tenant_id) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized: You are not authorized to reject this enrollment',
                ], 400);
            }

            // Check if the enrollment is already enrolled
            if ($enrollment->status == 2) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment cannot be rejected. It is already enrolled.',
                ], 400);
            }

            // Check if the enrollment is already rejected
            if ($enrollment->status == 3) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment cannot be rejected. It is already rejected.',
                ], 400);
            }

            // Check if the enrollment is currently enrolling
            if ($enrollment->status != 1) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment cannot be rejected. It is not currently enrolling.',
                ], 400);
            }

            // Update the enrollment status to rejected (status = 3) and store the reject reason
            $rejectReason = $validatedData['reject_reason'] ?? null;
            if($enrollment->resubmit_count == '4'){
                $enrollment->update(['status' => 4 , 'reject_reason' => "Resubmission limit reached"  ]);   
               }else{
                 $enrollment->update(['status' => 3, 'reject_reason' => $rejectReason]);  
               }

            // $enrollment->update(['status' => 3, 'reject_reason' => $rejectReason]);
            $VerificationName->update(['status' => 1,'reject_reason' => $rejectReason]);

            $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();
            $propertyImage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();

            $propertyname = WhoweProperty::find($enrollment->property_id);
            $propertyimage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();
            $tenantname = WhoweUser::where('id', $enrollment->owner_id)->first();
            $notification = WhoweNotification::create([
                'tenant_id' => $enrollment->tenant_id, // Assign the tenant's ID
                'owner_id' => $enrollment->owner_id, // Assign the owner's ID
                'message' => "{$tenant->first_name} submitted a query.",
                'title' => "Enrollment Query for {$propertyname->property_name} ({$propertyname->category})",
                'module' => 'Enrollment',
                'send_role' => 2,
                'received_role' => 1,
                'read' => 0,
                'type' =>  $PropertyType->category,
                'property_id' => $enrollment->property_id
            ]);

            if (!empty($tenantname->fcm_token)) {
                $token =  $tenantname->fcm_token;
            } else {
                $token = "cYcrPyzGQp-qhwNXn9MNrt:APA91bFsZTL9l7LEhUZtgaXgTSmN7wDKYe8TTEp6Y7VUSYrEZwZu9Zo29S6QsWl8ZxQwcn1We3LprLYO8ftJopKTj9xWi_QWJUvydOm0dGfrhTNXLr8BFBxyj4WmlJEKd_HNE31zUgGW";
            }
            $title = "Enrollment Query for {$propertyname->property_name} ({$propertyname->category})";
            $body = "{$tenant->first_name} submitted a query.";
            // $image = $propertyImage->file_path;
            $image = null;
            //if ($tenantname->platform == "ANDROID") {
                $notify = new NotificationController();
                $response = $notify->PushNotification($title, $body, $token, $image);

                $messageId = $response['name'] ?? null;

                $acceptNotification = PushNotification::create([
                    'user_id' => Auth::id(), // Assign the owner's ID
                    'property_id' => $enrollment->property_id,
                    'title' => $title,
                    'body' => $body,
                    'message_id' => $messageId,
                    'role' => 'Enrollment Query',
                ]);
            //}

            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Enrollment rejected successfully',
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

    public function rejectEnrollmentPermanentlyByTenant(Request $request)
    {
        try {
            // Get the authenticated user (tenant)
            $tenant = Auth::user();

            // Check if the user is authenticated
            if (!$tenant) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized',
                ], 401);
            }

            // Validate the incoming request data
            $validatedData = $request->validate([
                'enrollment_id' => 'required|exists:whowe_enrollment,id',
                'reject_reason' => 'nullable|string|max:255',
            ]);

            // Get the enrollment ID from the request
            $enrollmentId = $validatedData['enrollment_id'];
            // dd($enrollmentId);die;


            // Retrieve the enrollment record
            $enrollment = WhoweEnrollment::findOrFail($enrollmentId);

            // Check if the authenticated user ID matches the owner ID of the enrollment
            if ($tenant->id !== $enrollment->tenant_id) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized: You are not authorized to reject this enrollment',
                ], 400);
            }


            // Check if the enrollment is already enrolled
            if ($enrollment->status == 2) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment cannot be rejected. It is already enrolled.',
                ], 400);
            }

            // Check if the enrollment is already permanently rejected
            if ($enrollment->status == 4) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment is already permanently rejected.',
                ], 400);
            }
            // Check if the enrollment is already rejected
            if ($enrollment->status == 3) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment cannot be rejected. It is already rejected.',
                ], 400);
            }

            // Check if the enrollment is currently enrolling
            if ($enrollment->status != 1) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment cannot be rejected. It is not currently enrolling.',
                ], 400);
            }

            // Update the enrollment status to rejected (status = 3) and store the reject reason
            $rejectReason = $validatedData['reject_reason'] ?? null;
            $enrollment->update(['status' => 4, 'reject_reason' => $rejectReason]);

            $verification = Verification::findOrFail($enrollment->verification_id);
            $verification->update(['status' => 3, 'reject_reason' => $rejectReason]);
            
            $ReceiverName = WhoweUser::where('id', $enrollment->owner_id)->first();
            $datetime = new \DateTime('now', new \DateTimeZone('Asia/Kolkata'));
            $Log =  whoweLog::create([
                'owner_id' => $enrollment->owner_id, // Assign the owner's ID
                'tenant_id' => $enrollment->tenant_id, // Assign the tenant's ID
                'title' => 'Entrollment Reject',
                'sender_name' => Auth::user()->first_name . ' ' . Auth::user()->last_name,
                'receiver_name' => $ReceiverName->first_name . ' ' . $ReceiverName->last_name,
                'property_id' =>  $enrollment->property_id,
                'log_message' => $request->reject_reason,
                'date' => $datetime->format('d/m/Y h:i A'),
                'verification_id' => $enrollment->verification_id,
            ]);

            $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();
            $propertyImage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();

            $propertyname = WhoweProperty::find($enrollment->property_id);
            $propertyimage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();
            $tenantname = WhoweUser::where('id', $enrollment->owner_id)->first();
            $notification = WhoweNotification::create([
                'tenant_id' => $enrollment->tenant_id, // Assign the tenant's ID
                'owner_id' => $enrollment->owner_id, // Assign the owner's ID
                'message' => "{$tenant->first_name}, your enrollment is rejected.",
                'title' => "Enrollment rejected for {$propertyname->property_name} ({$propertyname->category})",
                'module' => 'Enrollment',
                'send_role' => 2,
                'received_role' => 1,
                'read' => 0,
                'type' =>  $PropertyType->category,
                'property_id' => $enrollment->property_id
            ]);

            if (!empty($tenantname->fcm_token)) {
                $token =  $tenantname->fcm_token;
            } else {
                $token = "cYcrPyzGQp-qhwNXn9MNrt:APA91bFsZTL9l7LEhUZtgaXgTSmN7wDKYe8TTEp6Y7VUSYrEZwZu9Zo29S6QsWl8ZxQwcn1We3LprLYO8ftJopKTj9xWi_QWJUvydOm0dGfrhTNXLr8BFBxyj4WmlJEKd_HNE31zUgGW";
            }
            $title = "Enrollment rejected for {$propertyname->property_name} ({$propertyname->category})";
            $body = "{$tenant->first_name}, your enrollment is rejected.";
            // $image = $propertyImage->file_path;
            $image = null;
            //if ($tenantname->platform == "ANDROID") {
                $notify = new NotificationController();
                $response = $notify->PushNotification($title, $body, $token, $image);

                $messageId = $response['name'] ?? null;

                $acceptNotification = PushNotification::create([
                    'user_id' => Auth::id(), // Assign the owner's ID
                    'property_id' => $enrollment->property_id,
                    'title' => $title,
                    'body' => $body,
                    'message_id' => $messageId,
                    'role' => 'Enrollment Reject',
                ]);
            //}

            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Enrollment permanently rejected successfully',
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

    public function resendEnrollment(Request $request)
    {
        try {
            // Get the authenticated user (owner)
            $tenant = Auth::user();

            // Check if the user is authenticated
            if (!$tenant) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized',
                ], 401);
            }

            // Validate the incoming request data
            $validatedData = $request->validate([
                'enrollment_id' => 'required|exists:whowe_enrollment,id',
            ]);

            // Get the enrollment ID from the request
            $enrollmentId = $validatedData['enrollment_id'];

            // Retrieve the enrollment record
            $enrollment = WhoweEnrollment::findOrFail($enrollmentId);

            // Check if the enrollment belongs to the authenticated owner
            if ($tenant->id !== $enrollment->tenant_id) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized: You are not authorized to resend enrollment for this enrollment',
                ], 400);
            }

            // Check if the enrollment status is rejected (status = 3)
            if ($enrollment->status == 2) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'This property is already enrolled.',
                ], 400);
            } elseif ($enrollment->status == 4) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'This property is permanantly rejected for enrollment.',
                ], 400);
            } else {
                $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();
                // Update the enrollment status to enrolling (status = 1)
                $enrollment->update(['status' => 1]);

                $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();
                $propertyImage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();

                $propertyname = WhoweProperty::find($enrollment->property_id);
                $propertyimage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();
                $tenantname = WhoweUser::where('id', $enrollment->owner_id)->first();
                $notification = WhoweNotification::create([
                    'tenant_id' => $tenant->id, // Assign the tenant's ID
                    'owner_id' => $enrollment->owner_id, // Assign the owner's ID
                    'message' => "{$tenant->first_name} has re-requested the enrollment.",
                    'title' => "Enrollment re-requested for {$propertyname->property_name} ({$propertyname->category})",
                    'module' => 'Enrollment',
                    'send_role' => 2,
                    'received_role' => 1,
                    'read' => 0,
                    'type' =>  $PropertyType->category,
                    'property_id' => $enrollment->property_id
                ]);

                if (!empty($tenantname->fcm_token)) {
                    $token =  $tenantname->fcm_token;
                } else {
                    $token = "cYcrPyzGQp-qhwNXn9MNrt:APA91bFsZTL9l7LEhUZtgaXgTSmN7wDKYe8TTEp6Y7VUSYrEZwZu9Zo29S6QsWl8ZxQwcn1We3LprLYO8ftJopKTj9xWi_QWJUvydOm0dGfrhTNXLr8BFBxyj4WmlJEKd_HNE31zUgGW";
                }
                $title = "Enrollment re-requested for {$propertyname->property_name} ({$propertyname->category})";
                $body = "{$tenant->first_name} has re-requested the enrollment.";
                // $image = $propertyImage->file_path;
                $image = null;
                //if ($tenantname->platform == "ANDROID") {
                    $notify = new NotificationController();
                    $response = $notify->PushNotification($title, $body, $token, $image);

                    $messageId = $response['name'] ?? null;

                    $acceptNotification = PushNotification::create([
                        'user_id' => Auth::id(), // Assign the owner's ID
                        'property_id' => $enrollment->property_id,
                        'title' => $title,
                        'body' => $body,
                        'message_id' => $messageId,
                        'role' => 'Enrollment  re-requested',
                    ]);
                //}

                return response()->json([
                    'status' => 'success',
                    'statuscode' => 200,
                    'message' => 'Enrollment resent successfully',
                ]);
            }
        } catch (\Exception $e) {
            // Handle any exceptions
            return response()->json([
                'status' => 'failed',
                'statuscode' => 500,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function getEnrollmentHistory()
    {
        try {
            // Get the authenticated user (owner)
            $owner = Auth::user();

            // Check if the user is authenticated
            if (!$owner) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Unauthorized',
                ], 401);
            }

            // Retrieve properties owned by the owner
            $properties = WhoweProperty::where('user_id', $owner->id)->get();

            // Array to store enrollment history
            $enrollmentHistory = [];

            // Loop through each property
            foreach ($properties as $property) {
                // Retrieve enrollments for the property and eager load tenant details
                $enrollments = $property->enrollments()->with('tenant', 'property')->get();

                // Loop through each enrollment
                foreach ($enrollments as $enrollment) {
                    // Add enrollment details to the history array
                    $enrollmentHistory[] = [
                        'id' => $enrollment->id,
                        'start_date' => $enrollment->start_date,
                        'end_date' => $enrollment->end_date,
                        'status' => $enrollment->status,
                        'tenant' => [
                            'id' => $enrollment->tenant->id,
                            'first_name' => $enrollment->tenant->first_name,
                            'last_name' => $enrollment->tenant->last_name,
                            'email' => $enrollment->tenant->email,
                            'mobile_no' => $enrollment->tenant->mobile_no,
                        ],
                        'property' => [
                            'id' => $enrollment->property->id,
                            'property_name' => $enrollment->property->property_name,
                            'short_name' => $enrollment->property->short_name

                        ],
                    ];
                }
            }

            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Enrollment history retrieved successfully',
                'data' => $enrollmentHistory,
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

    public function cancelEnrollment(Request $request)
    {
        try {
            // Get the authenticated user (owner)
            $owner = Auth::user();

            // Validate the incoming request data
            $validatedData = $request->validate([
                'enrollment_id' => 'required|exists:whowe_enrollment,id',
                'reject_reason' => 'required|string|max:255',
            ]);

            // Retrieve the enrollment record
            $enrollment = WhoweEnrollment::findOrFail($validatedData['enrollment_id']);

            // Check if the authenticated user ID matches the owner ID of the enrollment
            // if ($owner->id !== $enrollment->owner_id) {
            //     return response()->json([
            //         'status' => 'failed',
            //         'statuscode' => 400,
            //         'message' => 'Unauthorized: You are not authorized to reject this enrollment',
            //     ], 400);
            // }

            // Check if the enrollment is already enrolled or rejected
            // if (in_array($enrollment->status, [2, 3])) {
            //     return response()->json([
            //         'status' => 'failed',
            //         'statuscode' => 400,
            //         'message' => 'Enrollment cannot be rejected. It is already enrolled or rejected.',
            //     ], 400);
            // }

            // Check if the enrollment is currently enrolling
            // if ($enrollment->status == 1) {
            //     return response()->json([
            //         'status' => 'failed',
            //         'statuscode' => 400,
            //         'message' => 'Enrollment cannot be rejected. It is not currently enrolling.',
            //     ], 400);
            // }

            if ($enrollment->status == 5) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment All Ready cancelled.',
                ], 400);
            }
            $verification = Verification::findOrFail($enrollment->verification_id);
            if ($verification->status == 4) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Verification All Ready cancelled.',
                ], 400);
            }
            $propertyId = WhoweProperty::findOrFail($enrollment->property_id);
            // Update the enrollment status to rejected (status = 4) and store the reject reason
            // $rejectReason = $validatedData['reject_reason'] . '-' . $owner->id . '-' . $owner->first_name . ' ' . $owner->last_name;
             $rejectReason = $validatedData['reject_reason'];
            $enrollment->update([
                'status' => 5,
                'reject_reason' => $rejectReason,
            ]);

            $verification->update([
                'status' => 4,
                'reject_reason' => $rejectReason,
            ]);
            $propertyId->update([
                'status' => 5,
                'is_active' => 2,
                // 'reject_reason' => $rejectReason,
            ]);

            if ($enrollment->type == 'Home') {
                $tenant = WhoweUsers::find($enrollment->tenant_id);
                $tenant->is_new_address = 1;
                $tenant->save();
            }

            $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();
            $propertyImage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();

            $propertyname = WhoweProperty::find($enrollment->property_id);
            $propertyimage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();
            $tenantname = WhoweUser::where('id', $enrollment->tenant_id)->first();
            $notification = WhoweNotification::create([
                'tenant_id' => $enrollment->tenant_id, // Assign the tenant's ID
                'owner_id' => $enrollment->owner_id, // Assign the owner's ID
                'message' => "{$owner->first_name} has closed the enrollment.",
                'title' => "Enrollment closed for {$propertyname->property_name} ({$propertyname->category})",
                'module' => 'Enrollment',
                'send_role' => 1,
                'received_role' => 2,
                'read' => 0,
                'type' =>  $PropertyType->category,
                'property_id' => $enrollment->property_id
            ]);

            if (!empty($tenantname->fcm_token)) {
                $token =  $tenantname->fcm_token;
            } else {
                $token = "cYcrPyzGQp-qhwNXn9MNrt:APA91bFsZTL9l7LEhUZtgaXgTSmN7wDKYe8TTEp6Y7VUSYrEZwZu9Zo29S6QsWl8ZxQwcn1We3LprLYO8ftJopKTj9xWi_QWJUvydOm0dGfrhTNXLr8BFBxyj4WmlJEKd_HNE31zUgGW";
            }
            $title = "Enrollment closed for {$propertyname->property_name} ({$propertyname->category})";
            $body = "{$owner->first_name} has closed the enrollment.";
            // $image = $propertyImage->file_path;
            $image = null;
            //if ($tenantname->platform == "ANDROID") {
                $notify = new NotificationController();
                $response = $notify->PushNotification($title, $body, $token, $image);

                $messageId = $response['name'] ?? null;

                $acceptNotification = PushNotification::create([
                    'user_id' => Auth::id(), // Assign the owner's ID
                    'property_id' => $enrollment->property_id,
                    'title' => $title,
                    'body' => $body,
                    'message_id' => $messageId,
                    'role' => 'Enrollment  Canceled',
                ]);
            //}

            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Enrollment canceled successfully',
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

    public function cancelEnrollmentByTenant(Request $request)
    {
        try {
            // Get the authenticated user (owner)
            $owner = Auth::user();

            // Validate the incoming request data
            $validatedData = $request->validate([
                'enrollment_id' => 'required|exists:whowe_enrollment,id',
                'reject_reason' => 'required|string|max:255',
            ]);

            // Retrieve the enrollment record
            $enrollment = WhoweEnrollment::findOrFail($validatedData['enrollment_id']);

            // Check if the authenticated user ID matches the owner ID of the enrollment
            // if ($owner->id !== $enrollment->tenant_id) {
            //     return response()->json([
            //         'status' => 'failed',
            //         'statuscode' => 400,
            //         'message' => 'Unauthorized: You are not authorized to reject this enrollment',
            //     ], 400);
            // }

            // Check if the enrollment is already enrolled or rejected
            // if (in_array($enrollment->status, [2, 3])) {
            //     return response()->json([
            //         'status' => 'failed',
            //         'statuscode' => 400,
            //         'message' => 'Enrollment cannot be rejected. It is already enrolled or rejected.',
            //     ], 400);
            // }

            // Check if the enrollment is currently enrolling
            // if ($enrollment->status == 1) {
            //     return response()->json([
            //         'status' => 'failed',
            //         'statuscode' => 400,
            //         'message' => 'Enrollment cannot be rejected. It is not currently enrolling.',
            //     ], 400);
            // }

            if ($enrollment->status == 5) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment All Ready cancelled.',
                ], 400);
            }

            $verification = Verification::findOrFail($enrollment->verification_id);
            if ($verification->status == 4) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Verification All Ready cancelled.',
                ], 400);
            }
            $propertyId = WhoweProperty::findOrFail($enrollment->property_id);
            // Update the enrollment status to rejected (status = 4) and store the reject reason
            // $rejectReason = $validatedData['reject_reason'] . '-' . $owner->id . '-' . $owner->first_name . ' ' . $owner->last_name;
             $rejectReason = $validatedData['reject_reason'];
            $enrollment->update([
                'status' => 5,
                'reject_reason' => $rejectReason,
            ]);
            $verification->update([
                'status' => 4,
                'reject_reason' => $rejectReason,
            ]);
            $propertyId->update([
                'status' => 5,
                'is_active' => 2,
                // 'reject_reason' => $rejectReason,
            ]);
            if ($enrollment->type == 'Home') {
                $tenant = WhoweUsers::find($enrollment->tenant_id);
                $tenant->is_new_address = 1;
                $tenant->save();
            }

            $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();
            $propertyImage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();

            $propertyname = WhoweProperty::find($enrollment->property_id);
            $propertyimage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();
            $tenantname = WhoweUser::where('id', $enrollment->owner_id)->first();
            $notification = WhoweNotification::create([
                'tenant_id' =>$enrollment->tenant_id, // Assign the tenant's ID
                'owner_id' => $enrollment->owner_id, // Assign the owner's ID
                'message' => "{$owner->first_name} has closed the enrollment.",
                'title' => "Enrollment closed for {$propertyname->property_name} ({$propertyname->category})",
                'module' => 'Enrollment',
                'send_role' => 2,
                'received_role' => 1,
                'read' => 0,
                'type' =>  $PropertyType->category,
                'property_id' => $enrollment->property_id
            ]);

            if (!empty($tenantname->fcm_token)) {
                $token =  $tenantname->fcm_token;
            } else {
                $token = "cYcrPyzGQp-qhwNXn9MNrt:APA91bFsZTL9l7LEhUZtgaXgTSmN7wDKYe8TTEp6Y7VUSYrEZwZu9Zo29S6QsWl8ZxQwcn1We3LprLYO8ftJopKTj9xWi_QWJUvydOm0dGfrhTNXLr8BFBxyj4WmlJEKd_HNE31zUgGW";
            }
            $title = "Enrollment closed for {$propertyname->property_name} ({$propertyname->category})";
            $body =  "{$owner->first_name} has closed the enrollment.";
            // $image = $propertyImage->file_path;
            $image = null;
            //if ($tenantname->platform == "ANDROID") {
                $notify = new NotificationController();
                $response = $notify->PushNotification($title, $body, $token, $image);

                $messageId = $response['name'] ?? null;

                $acceptNotification = PushNotification::create([
                    'user_id' => Auth::id(), // Assign the owner's ID
                    'property_id' => $enrollment->property_id,
                    'title' => $title,
                    'body' => $body,
                    'message_id' => $messageId,
                    'role' => 'Enrollment  Canceled',
                ]);
            //}


            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Enrollment canceled successfully',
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

    public function deleteEnrollment(Request $request)
    {
        try {
            // Get the authenticated user (owner)
            $owner = Auth::user();

            // Validate the incoming request data
            $validatedData = $request->validate([
                'enrollment_id' => 'required|exists:whowe_enrollment,id',
            ]);

            // Retrieve the enrollment record
            $enrollment = WhoweEnrollment::findOrFail($validatedData['enrollment_id']);


            if ($enrollment->status == 2 && $enrollment->isCodeGenerated == 1 && $enrollment->initiate_role == 1 ) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment All Ready enrolled.',
                ], 400);
            }
        
            $enrollment->update([
                'status' => 6,
            ]);

            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Enrollment deleted successfully',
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

    public function deleteEnrollmentByTenant(Request $request)
    {
        try {
            // Get the authenticated user (owner)
            $owner = Auth::user();

            // Validate the incoming request data
            $validatedData = $request->validate([
                'enrollment_id' => 'required|exists:whowe_enrollment,id',
            ]);

            // Retrieve the enrollment record
            $enrollment = WhoweEnrollment::findOrFail($validatedData['enrollment_id']);


            if ($enrollment->status == 2 && $enrollment->isCodeGenerated == 1 && $enrollment->initiate_role == 2 ) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Enrollment All Ready enrolled.',
                ], 400);
            }
        
            $enrollment->update([
                'status' => 6,
            ]);

            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Enrollment deleted successfully',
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
