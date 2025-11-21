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
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\MyMail;
use App\Mail\SendEnrollmentMail;
use App\Mail\OwnerEnrollmentAcceptMail;
use App\Mail\TenantEnrollmentAcceptMail;
use App\Mail\OwnerEnrollmentQueryMail;
use App\Mail\TenantEnrollmentQueryMail;
use App\Mail\TenantEnrollmentRejectMail;
use App\Mail\OwnerEnrollmentRejectMail;
use App\Mail\EnrollmentClosedMail;
use App\Http\Controllers\UserLogController;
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
             $logger = new UserLogController();
                    $logger->log(
                        'Tenancy Enrollment Form Re-submitted',
                        'Tenancy Enrollment Form Re-submitted',
                        'enrollment.re-submitted',
                        'enrollment.re-submitted'
                    );
            // Increment resubmit_count for subsequent submissions
            $validatedData['resubmit_count'] = $enrollmentCheck->resubmit_count + 1;
            $validatedData['status'] = 0;
        } else {
             $logger = new UserLogController();
                    $logger->log(
                        'Tenancy Enrollment Form Rejected',
                        'Tenancy Enrollment Form Rejected',
                        'enrollment.rejected',
                        'enrollment.rejected'
                    );
            $enrollmentCheck->update(['status' => 4,'reject_reason' => "You've reached the 4-time resubmission limit"]);
            $verification->update(['status' => 3,'reject_reason' => "You've reached the 4-time resubmission limit"]);
            // $propertyOwnerId = $enrollmentCheck->property->user_id ?? null;
            $property = WhoweProperty::find($propertyId);
            $tenant = WhoweUsers::find($user->id ?? null);
            
          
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

            $tenant = WhoweUsers::find($verification->user_id);
            $owner = WhoweUsers::find($property->user_id);
            $reciverMail = null;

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
            $tenant = WhoweUsers::find($enrollment->tenant_id);
            $owner = WhoweUsers::find($enrollment->owner_id);
            $logger = new UserLogController();
                $logger->log(
                    'Tenancy Enrollment Form Accepted',
                    'Tenancy Enrollment Form Accepted',
                    'enrollment.accept',
                    'enrollment.accept'
                );
            // if ($request->resubmit == "resubmitted") {

            //     $title = "Enrollment form  Resubmitted for {$property->property_name} ({$property->category})";
            //     $message = "{$user->first_name} resubmitted the enrollment form.";
            // } else {
            //     $title = "Enrollment form submitted  for {$property->property_name} ({$property->category}) ";
            //     $message = "{$user->first_name} submitted a Enrollment form successfully.";
            // }
            if ($request->resubmit == "resubmitted") {
                  $logger = new UserLogController();
                $logger->log(
                    'Tenancy Enrollment Form Re-submitted',
                    'Tenancy Enrollment Form Re-submitted',
                    'enrollment.re-submitted',
                    'enrollment.re-submitted'
                );
                $title = "Enrollment Process Reinitiated";
                $message = "{$user->first_name} has resubmitted the enrollment form for {$property->property_name} ({$property->category}).";
            } else {

            if (Auth::user()->role == 1) {
                $reciverMail = $tenant->email;
            } else {
                $reciverMail = $owner->email;
            }

            $emailType = env('MAIL_TYPE', 'queue'); 
     $mail_trigger = DB::table('mail_controller')
        ->where('name','mail')
        ->where('platform','app')
        ->first();
        if($mail_trigger->status == 'true'){
            $mail = Mail::to($reciverMail);

            if ($emailType === 'queue') {
                $mail->send(new SendEnrollmentMail(
                    $property, 
                    $owner->first_name,  
                    $tenant->first_name, 
                    $reciverMail
                ));
            } else {
                $mail->send(new SendEnrollmentMail(
                    $property, 
                    $owner->first_name, 
                    $tenant->first_name, 
                    $reciverMail
                ));
            }
        }

                $title = "Enrollment initiated by Tenant";
                // $message = "{$user->first_name} has submitted an enrollment form for {$property->property_name} ({$property->category}) successfully.";
                $message = "{$user->first_name} has started the enrollment process for {$property->property_name} ({$property->category}).";
            }
            
            if (!empty($tenant->fcm_token)) {
                $token =  $owner->fcm_token;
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
                    'role' => 'Enrollment Submitted',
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

            $enrollmentCheck = WhoweEnrollment::where('owner_id', $user->id)
            ->where('property_id', $property->id)
            ->where('verification_id',$validatedData['verification_id'])
            ->first();
        
        if (!$enrollmentCheck) {
             $logger = new UserLogController();
                $logger->log(
                    'Tenancy Enrollment Form Submitted',
                    'Tenancy Enrollment Form Submitted',
                    'enrollment.store',
                    'enrollment.store'
                );
            // First submission: initialize resubmit_count to 1
            $validatedData['resubmit_count'] = 1;
            $validatedData['status'] = 0;
        } elseif ($enrollmentCheck->resubmit_count < 4) {
             $logger = new UserLogController();
                $logger->log(
                    'Tenancy Enrollment Form Re-submitted',
                    'Tenancy Enrollment Form Re-submitted',
                    'enrollment.store',
                    'enrollment.store'
                );
            // Increment resubmit_count for subsequent submissions
            $validatedData['resubmit_count'] = $enrollmentCheck->resubmit_count + 1;
            $validatedData['status'] = 0;
        } else {
             $logger = new UserLogController();
                $logger->log(
                    'Tenancy Enrollment Rejected',
                    'Tenancy Enrollment Form Rejected',
                    'enrollment.store',
                    'enrollment.store'
                );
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

  
        public function tenantAddOnCount()
    {
        $user = Auth::user();
        
        // Initialize totals
        $totalAllowedVerifications = 0;
        $activePlanExpiryDate = null;
        $isActivePlanExpired = true;
        $currentSubscription = null;
    
        // 1. Get free plan limits (always included)
        $freePlan = DB::table('whowe_subscription_plans')
            ->where('price', 0)
            ->first();
    
        $freePlanLimit = $freePlan->property_verification_limit ?? 0;
        $totalAllowedVerifications += $freePlanLimit;
    
        // 2. Get active payment method
        $activePlan = DB::table('payment_method')
            ->where('user_id', $user->id)
            ->where('role', 'tenant')
            ->where('active', 1)
            ->first();
    
        $activePlanLimit = 0;
        if ($activePlan) {
            $isActivePlanExpired = $activePlan->expiry_date 
                ? now()->greaterThan(Carbon::parse($activePlan->expiry_date))
                : true;  // Consider expired if no expiry date
            
            if (!$isActivePlanExpired) {
                $activePlanExpiryDate = $activePlan->expiry_date;
                
                $currentSubscription = DB::table('whowe_subscription_plans')
                    ->where('id', $activePlan->plan_id)
                    ->first();
                    
                $activePlanLimit = $currentSubscription->property_verification_limit ?? 0;
                $totalAllowedVerifications += $activePlanLimit;
            }
        }
    
        // 3. Get inactive payment methods
        $inactivePlansTotal = DB::table('payment_method as pm')
            ->join('whowe_subscription_plans as sp', 'sp.id', '=', 'pm.plan_id')
            ->where('pm.user_id', $user->id)
            ->where('pm.role', 'tenant')
            ->where('pm.active', 0)
            ->sum('sp.property_verification_limit');
    
        $totalAllowedVerifications += $inactivePlansTotal;
    
        // 4. Get ALL add-ons
        $addOnHistory = DB::table('whowe_subscription_add_on')
            ->where('user_id', $user->id)
            ->where('role', 2)  // 2 represents tenant role
            ->orderBy('created_at', 'DESC')
            ->get();
    
        $addOnTotal = $addOnHistory->sum('property_verification_limit');
        $totalAllowedVerifications += $addOnTotal;
    
        // Get used verifications
        $usedVerificationLimit = DB::table('whowe_verification_tenant_information')
            ->where('user_id', $user->id)
            ->count();
    
        // Prepare plan details
        if ($activePlan && !$isActivePlanExpired) {
            $userPayments = (object)[
                'id' => $activePlan->id,
                'name' => $currentSubscription->name ?? 'Active Plan',
                'price' => $activePlan->price,
                'user_id' => $user->id,
                'plan_id' => $activePlan->plan_id,
                'duration' => $currentSubscription->duration ?? 1,
                'duration_type' => $currentSubscription->duration_type ?? 'year',
                'invoice' => null,
                'role' => 'tenant',
                'active' => 1,
                'is_free' => false,
                'expiry_date' => $activePlan->expiry_date,
                'is_expired' => $isActivePlanExpired
            ];
            $userSubscriptionPlans = $currentSubscription;
        } else {
            $freePlanExpiry = null;
            $isFreePlanExpired = false;
    
            if (isset($freePlan)) {
                $freePlanExpiry = \Carbon\Carbon::parse($user->created_at)->addYears($freePlan->duration ?? 1);
                $isFreePlanExpired = now()->greaterThan($freePlanExpiry);
            }
    
            $userPayments = (object)[
                'id' => 0,
                'name' => $freePlan->name ?? 'Basic Free Plan',
                'price' => 0,
                'user_id' => $user->id,
                'plan_id' => $freePlan->id ?? 0,
                'duration' => $freePlan->duration ?? 1,
                'duration_type' => $freePlan->duration_type ?? 'year',
                'invoice' => null,
                'role' => 'tenant',
                'active' => 0,
                'is_free' => true,
                'expiry_date' => $freePlanExpiry,
                'is_expired' => $isFreePlanExpired
            ];
            $userSubscriptionPlans = $freePlan;
        }
    
        return  [
        
            'limits' => [
                'verifications' => [
                    'used' => $usedVerificationLimit,
                    'total_allowed' => $totalAllowedVerifications,
                    'remaining' => max(0, $totalAllowedVerifications - $usedVerificationLimit),
                    'breakdown' => [
                        'free_plan' => $freePlanLimit,
                        'active_plan' => $activePlanLimit,
                        'inactive_plans' => $inactivePlansTotal,
                        'add_ons' => $addOnTotal
                    ]
                ]
            ],
           
        ];
    }

//     public function generateAcceptanceCode(Request $request)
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
//             'enrollment_id' => 'required|exists:whowe_enrollment,id',
//             'submit_type' => 'nullable',
//         ]);

//         // Get the enrollment ID from the request
//         $enrollmentId = $validatedData['enrollment_id'];

//         // Retrieve the enrollment record
//         $enrollment = WhoweEnrollment::findOrFail($enrollmentId);
//         $property = WhoweProperty::find($enrollment->property_id);

//     //    if( $user->role == 2){
//                 if ($validatedData['submit_type'] == 'accept') {
//             // Update enrollment and property status
//             $enrollment->update([
//                 'status' => 2, 
//                 'isCodeGenerated' => true
//             ]);

//             if ($property) {
//                 $property->update([
//                     'is_active' => 1, 
//                     'status' => 6
//                 ]);
//             }

//             // Return success response for direct acceptance
//             return response()->json([
//                 'status' => 'success',
//                 'statuscode' => 200,
//                 'message' => 'Enrollment accepted successfully.',
//             ]);
//         }
//     //    }


//         // Check if the enrollment status is already enrolled
//         if ($enrollment->status == 1) {
//             // Create acceptance code record (without actual code)
//             $acceptanceCodeRecord = WhoweEnrollmentAcceptanceCode::create([
//                 'enrollment_id' => $enrollmentId,
//                 'owner_id' => $enrollment->owner_id,
//                 'tenant_id' => $enrollment->tenant_id,
//                 'expire_at' => now()->addDays(7),
//             ]);

//             // Update WhoweEnrollment table
//             $enrollment->isCodeGenerated = true;
//             $enrollment->save();

//             // Retrieve tenant and owner details from whowe_users table
//             $acceptanceCodeDetails = WhoweEnrollmentAcceptanceCode::where('enrollment_id', $enrollmentId)->first();

//             if (!$acceptanceCodeDetails) {
//                 return response()->json([
//                     'status' => 'failed',
//                     'statuscode' => 400,
//                     'message' => 'Acceptance code details not found.',
//                 ], 400);
//             }

//             $tenant = DB::table('whowe_users')->where('id', $acceptanceCodeDetails->tenant_id)->first();
//             $owner = DB::table('whowe_users')->where('id', $acceptanceCodeDetails->owner_id)->first();

//             // Check if tenant and owner exist and have mobile numbers
//             if (!$tenant || !$tenant->mobile_no) {
//                 return response()->json([
//                     'status' => 'failed',
//                     'statuscode' => 400,
//                     'message' => 'Tenant mobile number not found.',
//                 ], 400);
//             }

//             if (!$owner || !$owner->mobile_no) {
//                 return response()->json([
//                     'status' => 'failed',
//                     'statuscode' => 400,
//                     'message' => 'Owner mobile number not found.',
//                 ], 400);
//             }

//             // Retrieve property details
//             $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();

//             // Handle notifications and other logic
//             if ($request->resubmit == "resubmitted") {
//                 $title1 = 'Enrollment re-requested';
//                 $title = "Enrollment re-requested";
//                 $message = "{$user->first_name} has re-requested the enrollment.";
//             } else {
               
//                 // $title1 = 'Enrollment Request from Owner';
//                 $message =null;
//                 if(Auth::user()->role == 1)// Owner Accept
//                  {
//                      $title = "Enrollment Request from Owner";
//                       $title1 = 'Enrollment Request from Owner';
//                 //    $message = "Your enrollment for {$PropertyType->property_name} ({$PropertyType->category}) has been approved.";
//                 //    $message = "Your enrollment for {$PropertyType->property_name} ({$PropertyType->category}) has been accepted.";
//                    $message = "The owner of {$PropertyType->property_name} ({$PropertyType->category}) has initiated the enrollment. Please respond to proceed.";
//                 }else // Tenant Accept
//                 {
//                     $title = "Enrollment Request from Tenant";
//                       $title1 = 'Enrollment Request from Tenant';
//                 //    $message = "Your enrollment for {$PropertyType->property_name} ({$PropertyType->category}) has been approved.";
//                 //    $message = "{$tenant->first_name} has accepted your enrollment request for {$PropertyType->property_name} ({$PropertyType->category}).";
//                    $message = "{$tenant->first_name} has started the enrollment process for {PropertyName} ({PropertyType}).";
//                 }
               
//             }

//             $check = WhoweNotification::latest()->first();

//             if (!($check && $check->title1 == "Enrollment Process Initiated" || $check && $check->title1 == "Enrollment Process reinitiated")) {
//                 // Create notification
//                 $notification = WhoweNotification::create([
//                     'tenant_id' => $enrollment->tenant_id,
//                     'owner_id' => $enrollment->owner_id,
//                     'message' => $message,
//                     'title' =>  $title,
//                     'module' => 'Enrollment',
//                     'send_role' => 1,
//                     'received_role' => 2,
//                     'read' => 0,
//                     'type' =>  $PropertyType->category,
//                     'property_id' => $enrollment->property_id
//                 ]);

//                 // Send push notification
//                 $tenantname = WhoweUser::where('id', $enrollment->tenant_id)->first();
//                 $token = $tenantname->fcm_token ?? "fb4BRQz9Qpi7eDkVEAPZse:APA91bF_5F_YNsQZxcNwLiXi0RVuZrzEdZfyz-8ksNwXLMTDipAwmIgZaLzzgHCYkZdOsHrmRqFwf03r7_Jht_YmQRvOQIrk9M7xsLv6Qj5yB1-TQPFXRtzY_IYfLAYukQjPeB3XBIbd";
//                 $body = $message;
//                 $image = null;

//                 $notify = new NotificationController();
//                 $response = $notify->PushNotification($title, $body, $token, $image);

//                 $messageId = $response['name'] ?? null;

//                 $acceptNotification = PushNotification::create([
//                     'user_id' => Auth::id(),
//                     'property_id' => $enrollment->property_id,
//                     'title' => $title,
//                     'body' => $body,
//                     'message_id' => $messageId,
//                     'role' => 'Enrollment process initiated',
//                 ]);
//             }

//             return response()->json([
//                 'status' => 'success',
//                 'statuscode' => 200,
//                 'message' => 'Enrollment process completed successfully.',
//             ]);
//         } elseif ($enrollment->status == 2) {
//             return response()->json([
//                 'status' => 'failed',
//                 'statuscode' => 400,
//                 'message' => 'You are already enrolled for this property.',
//             ], 400);
//         } elseif ($enrollment->status == 3) {
//             return response()->json([
//                 'status' => 'failed',
//                 'statuscode' => 400,
//                 'message' => 'You are already rejected for this property.',
//             ], 400);
//         }
//     } catch (\Exception $e) {
//         // Handle any exceptions
//         Log::error('Exception in generateAcceptanceCode: ', ['error' => $e->getMessage()]);
//         return response()->json([
//             'status' => 'failed',
//             'statuscode' => 400,
//             'message' => $e->getMessage(),
//         ], 500);
//     }
// }

public function generateAcceptanceCode(Request $request)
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
            'enrollment_id' => 'required|exists:whowe_enrollment,id',
            'submit_type' => 'nullable',
        ]);

        // Get the enrollment ID from the request
        $enrollmentId = $validatedData['enrollment_id'];

        // Retrieve the enrollment record
        $enrollment = WhoweEnrollment::findOrFail($enrollmentId);
        $property = WhoweProperty::find($enrollment->property_id);

        if ($validatedData['submit_type'] == 'accept') {
            // Update enrollment and property status
            $enrollment->update([
                'status' => 2, 
                'isCodeGenerated' => true
            ]);

            if ($property) {
                $property->update([
                    'is_active' => 1, 
                    'status' => 6
                ]);
            }

            // Return success response for direct acceptance
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Enrollment accepted successfully.',
            ]);
        }

        // Check if the enrollment status is already enrolled
        if ($enrollment->status == 1) {
            // Check if an acceptance code already exists for this enrollment
            $existingCode = WhoweEnrollmentAcceptanceCode::where('enrollment_id', $enrollmentId)->first();
            
            if (!$existingCode) {
                // Create acceptance code record (without actual code) only if it doesn't exist
                $acceptanceCodeRecord = WhoweEnrollmentAcceptanceCode::create([
                    'enrollment_id' => $enrollmentId,
                    'owner_id' => $enrollment->owner_id,
                    'tenant_id' => $enrollment->tenant_id,
                    'expire_at' => now()->addDays(7),
                ]);

                // Update WhoweEnrollment table
                $enrollment->isCodeGenerated = true;
                $enrollment->save();
            }

            // Retrieve acceptance code details
            $acceptanceCodeDetails = WhoweEnrollmentAcceptanceCode::where('enrollment_id', $enrollmentId)->first();

            if (!$acceptanceCodeDetails) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Acceptance code details not found.',
                ], 400);
            }

            $tenant = DB::table('whowe_users')->where('id', $acceptanceCodeDetails->tenant_id)->first();
            $owner = DB::table('whowe_users')->where('id', $acceptanceCodeDetails->owner_id)->first();

            // Check if tenant and owner exist and have mobile numbers
            if (!$tenant || !$tenant->mobile_no) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Tenant mobile number not found.',
                ], 400);
            }

            if (!$owner || !$owner->mobile_no) {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 400,
                    'message' => 'Owner mobile number not found.',
                ], 400);
            }

            // Retrieve property details
            $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();

            // Handle notifications and other logic
            if ($request->resubmit == "resubmitted") {
                $logger = new UserLogController();
                $logger->log(
                    'Tenancy Enrollment Reinitiated',
                    'Tenancy Enrollment Reinitiated',
                    'enrollment.re-rquest',
                    'enrollment.re-rquest'
                );
                $title1 = 'Enrollment Process Reinitiated';
                $title = "Enrollment Process Reinitiated";
                // $message = "{$user->first_name} has re-requested the enrollment.";
            $message = "{$user->first_name} has resubmitted the enrollment form for {$property->property_name} ({$property->category}).";
         
            } else {
                $message = null;
                if(Auth::user()->role == 1) { // Owner Accept
                       $logger = new UserLogController();
                $logger->log(
                    'Tenancy Enrollment Initiated',
                    'Tenancy Enrollment Initiated',
                    'enrollment.re-rquest',
                    'enrollment.re-rquest'
                );
                    $title = "Enrollment Initiated from Owner";
                    $title1 = 'Enrollment Initiated from Owner';
                    $message = "The owner of {$PropertyType->property_name} ({$PropertyType->category}) has initiated the enrollment. Please respond to proceed.";
                } else { // Tenant Accept
                           $logger = new UserLogController();
                $logger->log(
                    'Tenancy Enrollment Initiated',
                    'Tenancy Enrollment Initiated',
                    'enrollment.re-rquest',
                    'enrollment.re-rquest'
                );
                    $title = "Enrollment Initiated from Tenant";
                    $title1 = 'Enrollment Initiated from Tenant';
                    $message = "{$tenant->first_name} has started the enrollment process for {$PropertyType->property_name} ({$PropertyType->category}).";
                }
            }

            // Check if a similar notification was already sent recently (within last 5 minutes)
            $recentNotification = WhoweNotification::where('property_id', $enrollment->property_id)
                ->where('tenant_id', $enrollment->tenant_id)
                ->where('owner_id', $enrollment->owner_id)
                ->where('title', $title)
                ->where('created_at', '>', now()->subMinutes(5))
                ->first();

            if (!$recentNotification) {
                // Create notification
                $notification = WhoweNotification::create([
                    'tenant_id' => $enrollment->tenant_id,
                    'owner_id' => $enrollment->owner_id,
                    'message' => $message,
                    'title' => $title,
                    'module' => 'Enrollment',
                    'send_role' => 1,
                    'received_role' => 2,
                    'read' => 0,
                    'type' => $PropertyType->category,
                    'property_id' => $enrollment->property_id
                ]);

                // Send push notification
                $tenantname = WhoweUser::where('id', $enrollment->tenant_id)->first();
                $token = $tenantname->fcm_token ?? "fb4BRQz9Qpi7eDkVEAPZse:APA91bF_5F_YNsQZxcNwLiXi0RVuZrzEdZfyz-8ksNwXLMTDipAwmIgZaLzzgHCYkZdOsHrmRqFwf03r7_Jht_YmQRvOQIrk9M7xsLv6Qj5yB1-TQPFXRtzY_IYfLAYukQjPeB3XBIbd";
                $body = $message;
                $image = null;

                $notify = new NotificationController();
                $response = $notify->PushNotification($title, $body, $token, $image);

                $messageId = $response['name'] ?? null;

                $acceptNotification = PushNotification::create([
                    'user_id' => Auth::id(),
                    'property_id' => $enrollment->property_id,
                    'title' => $title,
                    'body' => $body,
                    'message_id' => $messageId,
                    'role' => 'Enrollment process initiated',
                ]);
            }

            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Enrollment process completed successfully.',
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
        Log::error('Exception in generateAcceptanceCode: ', ['error' => $e->getMessage()]);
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
                    $query->select('id', 'property_name', 'short_name', 'category', 'size', 'property_type', 'other_property_commercial');
                },
                'property.location' => function ($query) {
                    $query->select('property_id', 'street', 'city', 'state', 'country', 'pincode', 'area');
                },
                'property.media' => function ($query) {
                    $query->select('property_id', 'file_path');
                },
                'property.propertyType' => function ($query) {
                    $query->select('id', 'type');
                },
                'verification' => function ($query) {
                    $query->select('id', 'job_status', 'occupant_type', 'no_of_occupants_adults', 'no_of_occupants_kids', 'has_disabled_person', 'dietary_preference', 'types_of_vehicle', 'companyName', 'companyType', 'OfficeRegistrationNumber', 'additional_information', 'room_category', 'gender');
                },
                'tenant' => function ($query) {
                    $query->select('id', 'first_name', 'last_name', 'email', 'mobile_no', 'address1', 'address2', 'city', 'state', 'country', 'pincode', 'profile_images');
                },
                'resubmitinfo'
            ])
                ->where('owner_id', $user->id)
                ->orderBy('updated_at', 'desc')
                ->get();

            // Initialize the enrollments data array
            $enrollmentsData = [
                'Home' => [
                    'enrolling' => [],
                    'enrolled' => [],
                    'rejected' => [],
                    'rejected_permanently' => [],
                    'cancel' => [],
                    'all' => [],
                ],
                'Commercial' => [
                    'enrolling' => [],
                    'enrolled' => [],
                    'rejected' => [],
                    'rejected_permanently' => [],
                    'cancel' => [],
                    'all' => [],
                ],
                'Pg' => [
                    'enrolling' => [],
                    'enrolled' => [],
                    'rejected' => [],
                    'rejected_permanently' => [],
                    'cancel' => [],
                    'all' => [],
                ],
            ];

            // Loop through each owner enrollment and categorize by status and property category
            foreach ($ownerEnrollments as $enrollment) {
                // Skip if property is null
                if (!$enrollment->property) {
                    continue;
                }

                // Modify property type if 'Others' and other_property_commercial is set
                if ($enrollment->property->propertyType && $enrollment->property->propertyType->type === 'Others' && !empty($enrollment->property->other_property_commercial)) {
                    $enrollment->property->propertyType->type .= ' - ' . $enrollment->property->other_property_commercial;
                }

                // Flatten tenant info directly below enrollment
                if ($enrollment->tenant) {
                    $enrollment->first_name = $enrollment->tenant->first_name ?? null;
                    $enrollment->last_name = $enrollment->tenant->last_name ?? null;
                    $enrollment->mobile_no = $enrollment->tenant->mobile_no ?? null;
                    unset($enrollment->owner);
                }

                // Get the property category
                $propertyCategory = ucfirst(strtolower($enrollment->property->category));

                // Initialize category if not set
                if (!isset($enrollmentsData[$propertyCategory])) {
                    $enrollmentsData[$propertyCategory] = [
                        'enrolling' => [],
                        'enrolled' => [],
                        'rejected' => [],
                        'rejected_permanently' => [],
                        'cancel' => [],
                        'all' => [],
                    ];
                }

                // Categorize by status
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
                        $enrollmentsData[$propertyCategory]['cancel'][] = $enrollment;
                        $enrollmentsData[$propertyCategory]['all'][] = $enrollment;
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
                'statuscode' => 500,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

public function getEnrollmentRestrictions(string $requestedCategory)
{
    $user = Auth::user();
    
    // Normalize the requested category
    if ($requestedCategory === "pg") {
        $requestedCategory = "PG";
    } elseif ($requestedCategory === "home") {
        $requestedCategory = "Home";
    } else {
        $requestedCategory = "Commercial";
    }
    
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
        'specific_message' => 'You can enroll in this property type', // Default specific message
        'allow_enrollment' => true // Default to true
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
        $response['specific_message'] = "You're enrolled with Home. You can't enroll in PG or another Home property now.";
        $response['allow_enrollment'] = $requestedCategory === 'Commercial';
        
        if ($requestedCategory === 'PG') {
            $response['specific_message'] = "You're enrolled with Home. You can't enroll in PG properties now.";
        } elseif ($requestedCategory === 'Home') {
            $response['specific_message'] = "You're already enrolled with a Home property. You can't enroll in another Home property.";
        }
    } elseif ($hasPG) {
        $response['allowed_categories'] = ['Commercial'];
        $response['restricted_categories'] = ['Home', 'PG'];
        $response['message'] = "You're already enrolled with PG. You can only enroll in Commercial properties now.";
        $response['specific_message'] = "You're enrolled with PG. You can't enroll in Home or another PG property now.";
        $response['allow_enrollment'] = $requestedCategory === 'Commercial';
        
        if ($requestedCategory === 'Home') {
            $response['specific_message'] = "You're enrolled with PG. You can't enroll in Home properties now.";
        } elseif ($requestedCategory === 'PG') {
            $response['specific_message'] = "You're already enrolled with a PG property. You can't enroll in another PG property.";
        }
    } elseif ($hasCommercial) {
        // Check if user has both Commercial and either Home or PG
        $hasResidential = $hasHome || $hasPG;
        
        if ($hasResidential) {
            // If already has either PG or Home with Commercial, can only add more Commercial
            $response['allowed_categories'] = ['Commercial'];
            $response['restricted_categories'] = ['Home', 'PG'];
            $response['message'] = 'Only additional Commercial properties allowed with your current enrollment combination';
            $response['specific_message'] = 'You can only enroll in additional Commercial properties with your current enrollment combination';
            $response['allow_enrollment'] = $requestedCategory === 'Commercial';
        } else {
            // If only Commercial is enrolled (no Home or PG), can add either PG or Home (but not both)
            $response['allowed_categories'] = ['Commercial', 'Home', 'PG'];
            $response['restricted_categories'] = [];
            $response['message'] = 'You can add Commercial, Home, or PG property with your current Commercial enrollment';
            
            // Default specific message for Commercial
            $response['specific_message'] = 'You can enroll in this Commercial property';
            $response['allow_enrollment'] = in_array($requestedCategory, ['Commercial', 'Home', 'PG']);
            
            // Add specific guidance about choosing only one residential type
            if ($requestedCategory === 'Home') {
                $response['specific_message'] = 'You can enroll in Home property';
            } elseif ($requestedCategory === 'PG') {
                $response['specific_message'] = 'You can enroll in PG property';
            }
        }
    }
    
    return $response;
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
                $query->select('property_id', 'street', 'city', 'state', 'country', 'pincode','area');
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
            'owner' => function ($query) {
                $query->select('id', 'first_name', 'last_name', 'mobile_no'); 
            },
            'resubmitinfo'
        ])
            ->where('tenant_id', $user->id)
            ->orderBy('updated_at','desc')
            ->get();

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

        // First pass: collect all enrolled categories to determine restrictions
        $enrolledCategories = [];
        foreach ($tenantEnrollments as $enrollment) {
            if ($enrollment->status === 2 && $enrollment->property) { // Only consider active enrollments
                $enrolledCategories[] = ucfirst(strtolower($enrollment->property->category));
            }
        }

        foreach ($tenantEnrollments as $enrollment) {
            if ($enrollment->property && $enrollment->property->propertyType) {
                if ($enrollment->property->propertyType->type === 'Others' && !empty($enrollment->property->other_property_commercial)) {
                    $enrollment->property->propertyType->type .= ' - ' . $enrollment->property->other_property_commercial;
                }
            }

            // Flatten owner info directly below owner_id
            if ($enrollment->owner) {
                $enrollment->first_name = $enrollment->owner->first_name ?? null;
                $enrollment->last_name = $enrollment->owner->last_name ?? null;
                $enrollment->mobile_no = $enrollment->owner->mobile_no ?? null;
                unset($enrollment->owner);
            }

            $propertyCategoryData = strtolower($enrollment->property->category);
             $propertyCategory = ucfirst(strtolower($enrollment->property->category));
            $enrollmentRestrictions = $this->getEnrollmentRestrictions($propertyCategoryData);

            $allowEnrollment = in_array($propertyCategory, $enrollmentRestrictions['allowed_categories']);
        
            $enrollment->allow_enrollment = $enrollmentRestrictions['allow_enrollment'];
            $enrollment->allow_enrollment_message = $enrollmentRestrictions['specific_message'];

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
                    $enrollmentsData[$propertyCategory]['cancel'][] = $enrollment;
                    $enrollmentsData[$propertyCategory]['all'][] = $enrollment;
                    break;
            }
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
                // 'submit_type' => 'nullable',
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
            $ownerDetails = DB::table('whowe_properties')->where('id',$ownerId)->first();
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
            $tenant = WhoweUsers::find($enrollment->tenant_id);
            $owner = WhoweUsers::find($enrollment->owner_id);
            $propertyname = WhoweProperty::find($enrollment->property_id);
            $propertyimage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();
            $tenantname = WhoweUser::where('id', $tenantId)->first();
            if ($request->resubmit == "resubmitted") {
                $title = "Enrollment Process Reinitiated";
                $title1 = "Enrollment Process Reinitiated";
                $message = "{$user->first_name} reinitiated for {$propertyname->property_name} ({$propertyname->category}).";
                // $title = "Enrollment Process reinitiated for {$propertyname->property_name} ({$propertyname->category})";
                // $title1 = "Enrollment Process reinitiated";
                // $message = "{$user->first_name} reinitiated enrollment. Submit the code send to your phone and email.";
            } else {

             if (Auth::user()->role == 1) {
                $reciverMail = $tenant->email;
            } else {
                $reciverMail = $owner->email;
            }

            $emailType = env('MAIL_TYPE', 'queue'); 
                 $mail_trigger = DB::table('mail_controller')
        ->where('name','mail')
        ->where('platform','app')
        ->first();
        if($mail_trigger->status == 'true'){
            $mail = Mail::to($reciverMail);

            if ($emailType === 'queue') {
                $mail->send(new SendEnrollmentMail(
                    $propertyname, 
                    $owner->first_name,  
                    $tenant->first_name, 
                    $reciverMail
                ));
            } else {
                $mail->send(new SendEnrollmentMail(
                    $propertyname, 
                    $owner->first_name, 
                    $tenant->first_name, 
                    $reciverMail
                ));
            }
        }

                $title = "Enrollment initiated by Owner";
                $title1 = "Enrollment initiated by Owner";
                // $message = "{$user->first_name} has started the enrollment for {$propertyname->property_name} ({$propertyname->category}).";
                $message = "The owner of {$propertyname->property_name} ({$propertyname->category}) has initiated the enrollment. Please respond to proceed.";
                // $title = "Enrollment Process Initiated for {$propertyname->property_name} ({$propertyname->category})";
                // $title1 = "Enrollment Process Initiated";
                // $message = "{$user->first_name} started the enrollment. Enter the code sent to your phone and email.";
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

              $property = WhoweProperty::find($enrollment->property_id);// new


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
                // $response = $notify->PushNotification($title, $body, $token, $image);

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

    // public function submitAcceptanceCode(Request $request)
    // {
    //     try {
    //         // Get the authenticated user (tenant)
    //         $tenant = Auth::user();

    //         // Check if the user is authenticated
    //         if (!$tenant) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Unauthorized',
    //             ], 401);
    //         }

    //         // Validate the incoming request data
    //         $validatedData = $request->validate([
    //             'enrollment_id' => 'required|exists:whowe_enrollment,id',
    //             'acceptance_code' => 'required|string',
    //         ]);

    //         // Get the enrollment ID and acceptance code from the request
    //         $enrollmentId = $validatedData['enrollment_id'];
    //         $submittedAcceptanceCode = $validatedData['acceptance_code'];
    //         // Retrieve the enrollment record
    //         $enrollment = WhoweEnrollment::findOrFail($enrollmentId);
    //         // Check if the authenticated user ID matches the tenant ID
    //         if ($tenant->id !== $enrollment->tenant_id) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Unauthorized: You are not authorized to submit an acceptance code for this enrollment',
    //             ], 400);
    //         }

    //         if (!$tenant->is_new_address && $enrollment->type == 'Home') {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 201,
    //                 'message' => 'Please update you address.',
    //             ], 201);
    //         }
    //         // Check if the enrollment status is already enrolled (status = 2)
    //         if ($enrollment->status === 2) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'You are already enrolled for this property.',
    //             ], 400);
    //         }
    //         // Retrieve the acceptance code for the specified enrollment and tenant
    //         $acceptanceCode = WhoweEnrollmentAcceptanceCode::where('enrollment_id', $enrollmentId)
    //             ->where('tenant_id', $tenant->id)
    //             ->latest()
    //             ->first();

    //         // Check if acceptance code exists
    //         if (!$acceptanceCode) {
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Acceptance code not found for the specified enrollment and tenant',
    //             ], 404);
    //         }
    //         if ($submittedAcceptanceCode === $acceptanceCode->acceptance_code) {
    //             $property = WhoweProperty::find($enrollment->property_id);
    //             $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();
    //             $propertyImage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();

    //             $propertyname = WhoweProperty::find($enrollment->property_id);
    //             $propertyimage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();
    //             $tenantname = WhoweUser::where('id', $enrollment->owner_id)->first();
    //             WhoweNotification::create([
    //                 'tenant_id' => $enrollment->tenant_id,
    //                 'owner_id' => $enrollment->owner_id,
    //                 'message' => "Tenant {$tenant->first_name} has successfully enrolled for {$propertyname->property_name} ({$propertyname->category}).",
    //                 'title' => "Enrollment Confirmation",
    //                 // 'message' => "Tenant {$tenant->first_name} has successfully enrolled.",
    //                 // 'title' => "Enrollment confirmation for {$propertyname->property_name} ({$propertyname->category})",
    //                 'module' => 'Enrollment',
    //                 'send_role' => 2,
    //                 'received_role' => 1,
    //                 'read' => 0,
    //                 'acceptance_code' => $request->acceptanceCode,
    //                 'type' =>  $PropertyType->category,
    //                 'property_id' => $enrollment->property_id
    //             ]);
    //             if (!empty($tenantname->fcm_token)) {
    //                 $token =  $tenantname->fcm_token;
    //             } else {
    //                 $token = "fb4BRQz9Qpi7eDkVEAPZse:APA91bF_5F_YNsQZxcNwLiXi0RVuZrzEdZfyz-8ksNwXLMTDipAwmIgZaLzzgHCYkZdOsHrmRqFwf03r7_Jht_YmQRvOQIrk9M7xsLv6Qj5yB1-TQPFXRtzY_IYfLAYukQjPeB3XBIbd";
    //             }
    //             $title = "Enrollment Confirmation";
    //             $body = "Tenant {$tenant->first_name} has successfully enrolled for {$propertyname->property_name} ({$propertyname->category}).";
    //             // $image = $propertyImage->file_path;
    //             $image = null;
    //             //if ($tenantname->platform == "ANDROID") {
    //                 $notify = new NotificationController();
    //                 $response = $notify->PushNotification($title, $body, $token, $image);

    //                 $messageId = $response['name'] ?? null;

    //                 // // Create the PushNotification record
    //                 $acceptNotification = PushNotification::create([
    //                     'user_id' => Auth::id(), // Assign the owner's ID
    //                     'property_id' => $enrollment->property_id,
    //                     'title' => $title,
    //                     'body' => $body,
    //                     'message_id' => $messageId,
    //                     'role' => 'Enrollment confirmation',
    //                 ]);
    //             //}
    //         }
    //         // Check if the submitted acceptance code matches the stored acceptance code
    //         if ($submittedAcceptanceCode === $acceptanceCode->acceptance_code) {


    //             $enrollment->update(['status' => 2]);

    //             // Find the associated property
    //             $property = WhoweProperty::find($enrollment->property_id);

    //             // Update the is_active property
    //             if ($property) {
    //                 $property->update([
    //                     'is_active' => 1,
    //                     'status' => 6
    //                 ]);
    //             }


    //             $VerficationUpdated = Verification::where('property_id', $enrollment->property_id)->where('user_id', '!=', $tenant->id)->update([
    //                 'reject_reason' => 'The property has been rented to another tenant.',
    //                 'status' => 3
    //             ]);

    //             if ($enrollment->type == 'Home') {
    //                 $tenant = WhoweUsers::find($tenant->id);
    //                 $tenant->is_new_address = 0;
    //                 $tenant->save();
    //             }
    //             // Acceptance code matches
    //             return response()->json([
    //                 'status' => 'success',
    //                 'statuscode' => 200,
    //                 'message' => 'Congratulations! Your enrollment is completed',
    //             ]);
    //         } else {
    //             // Acceptance code does not match
    //             return response()->json([
    //                 'status' => 'failed',
    //                 'statuscode' => 400,
    //                 'message' => 'Invalid acceptance code',
    //             ], 400);
    //         }
    //     } catch (\Exception $e) {
    //         // Handle any exceptions
    //         return response()->json([
    //             'status' => 'failed',
    //             'statuscode' => 500,
    //             'message' => $e->getMessage(),
    //         ], 500);
    //     }
    // }

   public function submitAcceptanceCode(Request $request)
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
            'enrollment_id' => 'required|exists:whowe_enrollment,id',
        ]);

        // Get the enrollment ID from the request
        $enrollmentId = $validatedData['enrollment_id'];
        
        // Retrieve the enrollment record
        $enrollment = WhoweEnrollment::findOrFail($enrollmentId);
        
        // Check if the authenticated user ID matches either the tenant ID or owner ID
        if ($user->id !== $enrollment->tenant_id && $user->id !== $enrollment->owner_id) {
            return response()->json([
                'status' => 'failed',
                'statuscode' => 400,
                'message' => 'Unauthorized: You are not authorized to submit an acceptance code for this enrollment',
            ], 400);
        }

        // For tenant-specific checks
        if ($user->id === $enrollment->tenant_id) {
            if (!$user->is_new_address && $enrollment->type == 'Home') {
                return response()->json([
                    'status' => 'failed',
                    'statuscode' => 201,
                    'message' => 'Please update your address.',
                ], 201);
            }
        }
        
        // Check if the enrollment status is already enrolled (status = 2)
        if ($enrollment->status === 2) {
            return response()->json([
                'status' => 'failed',
                'statuscode' => 400,
                'message' => $user->id === $enrollment->tenant_id 
                    ? 'You are already enrolled for this property.' 
                    : 'The tenant is already enrolled for this property.',
            ], 400);
        }

        // Update enrollment status to enrolled (2)
        $enrollment->update(['status' => 2]);

        // Find the associated property
        $property = WhoweProperty::find($enrollment->property_id);
        $this->deleteAllverificationAndEnrollment($enrollment->id);
        // Update the property status
        if ($property) {
            $property->update([
                'is_active' => 1,
                'status' => 6
            ]);
        }

        $VerficationUpdated = Verification::where('property_id', $enrollment->property_id)
            ->where('user_id', '!=', $enrollment->tenant_id)
            ->update([
                'reject_reason' => 'The property has been rented to another tenant.',
                'status' => 3
            ]);

        if ($enrollment->type == 'Home' && $user->id === $enrollment->tenant_id) {
            $tenant = WhoweUsers::find($user->id);
            $tenant->is_new_address = 0;
            $tenant->save();
        }

        // Send notification
        $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();
        $propertyname = WhoweProperty::find($enrollment->property_id);
        $propertyimage = WhowePropertyMedia::where('property_id', $enrollment->property_id)->first();
        
        $isTenant = $user->id === $enrollment->tenant_id;
        $otherPartyId = $isTenant ? $enrollment->owner_id : $enrollment->tenant_id;
        $otherParty = WhoweUser::find($otherPartyId);

        // $message = $isTenant 
        //     ? "Tenant {$user->first_name} has successfully enrolled for {$propertyname->property_name} ({$propertyname->category})."
        //     : "Owner has accepted your enrollment for {$propertyname->property_name} ({$propertyname->category}).";
        $message = $isTenant 
            ? "{$user->first_name} has accepted your enrollment request for {$propertyname->property_name} ({$propertyname->category})."
            : "Your enrollment for {$propertyname->property_name}({$propertyname->category}) has been accepted.";

        WhoweNotification::create([
            'tenant_id' => $enrollment->tenant_id,
            'owner_id' => $enrollment->owner_id,
            'message' => $message,
            'title' => "Enrollment Accepted",
            'module' => 'Enrollment',
            'send_role' => $isTenant ? 2 : 1, // 2 for tenant, 1 for owner
            'received_role' => $isTenant ? 1 : 2,
            'read' => 0,
            'type' => $PropertyType->category,
            'property_id' => $enrollment->property_id
        ]);

        if (!empty($otherParty->fcm_token)) {
            $token = $otherParty->fcm_token;
        } else {
            $token = "fb4BRQz9Qpi7eDkVEAPZse:APA91bF_5F_YNsQZxcNwLiXi0RVuZrzEdZfyz-8ksNwXLMTDipAwmIgZaLzzgHCYkZdOsHrmRqFwf03r7_Jht_YmQRvOQIrk9M7xsLv6Qj5yB1-TQPFXRtzY_IYfLAYukQjPeB3XBIbd";
        }

        $title = "Enrollment Accepted";
        $body = $message;
        $image = null;
        
        $notify = new NotificationController();
        $response = $notify->PushNotification($title, $body, $token, $image);

        $messageId = $response['name'] ?? null;

        $acceptNotification = PushNotification::create([
            'user_id' => Auth::id(),
            'property_id' => $enrollment->property_id,
            'title' => $title,
            'body' => $body,
            'message_id' => $messageId,
            'role' => 'Enrollment confirmation',
        ]);

        $tenant = DB::table('whowe_users')->where('id',$enrollment->tenant_id)->first();
        $owner = DB::table('whowe_users')->where('id',$enrollment->owner_id)->first();

            $reciverMail =  null;
            if(Auth::user()->role == 1){
                $reciverMail = $tenant->email;
                // return $reciverMail;
            }else{
                $reciverMail = $owner->email;
                // return $reciverMail;
            }
            $emailType = env('MAIL_TYPE', 'queue');
                 $mail_trigger = DB::table('mail_controller')
        ->where('name','mail')
        ->where('platform','app')
        ->first();
        if($mail_trigger->status == 'true'){ 
            $mail = Mail::to($reciverMail);
            if(Auth::user()->role == 1){
            if ($emailType === 'queue') {
                $mail->send(new OwnerEnrollmentAcceptMail(
                    $property->property_name, 
                    $owner->first_name,   
                    $tenant->first_name, 
                ));
            } else {
                $mail->send(new OwnerEnrollmentAcceptMail(
                    $property->property_name, 
                    $owner->first_name,   
                    $tenant->first_name, 
                ));
            }
          }else{
            if ($emailType === 'queue') {
                $mail->send(new TenantEnrollmentAcceptMail(
                    $property->property_name, 
                    $owner->first_name,   
                    $tenant->first_name, 
                ));
            } else {
                $mail->send(new TenantEnrollmentAcceptMail(
                    $property->property_name, 
                    $owner->first_name,   
                    $tenant->first_name, 
                ));
            }
          }
        }

        return response()->json([
            'status' => 'success',
            'statuscode' => 200,
            'message' => $isTenant 
                ? 'Congratulations! Your enrollment is completed' 
                : 'You have successfully accepted the tenant enrollment',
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
public function deleteAllverificationAndEnrollment($enrollmentId)
{
    try {
        $enrollment = WhoweEnrollment::find($enrollmentId);
        if (!$enrollment) {
            return false; // Enrollment not found
        }

        $propertyId = $enrollment->property_id;
        $currentTenantId = $enrollment->tenant_id;

        $property = WhoweProperty::find($propertyId);
        if (!$property) return false;

        $ownerId = $property->user_id;
        $authenticatedUserId = Auth::id();

        // Only allow owner or current tenant to perform cleanup
        if ($authenticatedUserId !== $ownerId && $authenticatedUserId !== $currentTenantId) {
            return false;
        }

        $rejectReason = "This property has been enrolled with another tenant.";

        /**
         * 1️⃣ Reject all other verifications (exclude current tenant)
         */
        $tenantsToNotify = Verification::where('property_id', $propertyId)
            ->where('user_id', '!=', $currentTenantId)
            ->pluck('user_id');

        Verification::where('property_id', $propertyId)
            ->where('user_id', '!=', $currentTenantId)
            ->update([
                'status' => 3, // rejected
                'reject_reason' => $rejectReason
            ]);

        /**
         * 2️⃣ Reject all other enrollments (exclude current tenant)
         */
        WhoweEnrollment::where('property_id', $propertyId)
            ->where('id', '!=', $enrollmentId) // exclude the accepted enrollment
            ->update([
                'status' => 4, // rejected
                'reject_reason' => $rejectReason
            ]);

        /**
         * 3️⃣ Notify all rejected tenants
         */
        foreach ($tenantsToNotify as $tenantToNotifyId) {
            WhoweNotification::create([
                'tenant_id' => $tenantToNotifyId,
                'owner_id' => $ownerId,
                'message' => "{$property->property_name} has been enrolled with another tenant.",
                'title' => 'Verification Rejected',
                'module' => 'Enrollment',
                'send_role' => 1,
                'received_role' => 2,
                'read' => 0,
                'type' => $property->category,
                'property_id' => $property->id
            ]);
        }

        return true;

    } catch (\Exception $e) {
        Log::error("deleteAllverificationAndEnrollment error: " . $e->getMessage());
        return false;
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

            $tenant = DB::table('whowe_users')->where('id',$enrollment->tenant_id)->first();
            $owner = DB::table('whowe_users')->where('id',$enrollment->owner_id)->first();
            $queryReason = $validatedData['reject_reason'] ?? '';
            $property = DB::table('whowe_properties')->where('id', $enrollment->property_id)->first();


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
                // 'message' => "{$owner->first_name} has submitted a query for {$propertyname->property_name} ({$propertyname->category}).",
                'message' => "The owner of {$propertyname->property_name} ({$propertyname->category}) has sent a query during enrollment. Please respond.",
                'title' => "Query from Owner",
                // 'message' => "{$owner->first_name} submitted a query.",
                // 'title' => "Enrollment Query for {$propertyname->property_name} ({$propertyname->category})",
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

            $emailType = env('MAIL_TYPE', 'queue'); 
                 $mail_trigger = DB::table('mail_controller')
        ->where('name','mail')
        ->where('platform','app')
        ->first();
        if($mail_trigger->status == 'true'){
            $mail = Mail::to($tenant->email);
              
            if ($emailType === 'queue') {
                $mail->send(new OwnerEnrollmentQueryMail(
                    $property->property_name, 
                    $owner->first_name, 
                    $tenant->first_name,
                    $queryReason
                ));
            } else {
                $mail->send(new OwnerEnrollmentQueryMail(
                    $property->property_name, 
                    $owner->first_name, 
                    $tenant->first_name,
                    $queryReason
                ));
            }
        }

            $title ="Query from Owner";
            $body = "The owner of {$propertyname->property_name} ({$propertyname->category}) has sent a query during enrollment. Please respond.";
            // $title ="Enrollment Query for {$propertyname->property_name} ({$propertyname->category})";
            // $body = "{$owner->first_name} submitted a query.";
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
                    'role' => 'Query from Owner',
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

            $tenant = DB::table('whowe_users')->where('id',$enrollment->tenant_id)->first();
            $owner = DB::table('whowe_users')->where('id',$enrollment->owner_id)->first();
            $queryReason = $validatedData['reject_reason'] ?? '';
            $property = DB::table('whowe_properties')->where('id', $enrollment->property_id)->first();

            $reciverMail = null;

           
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
                // 'message' => "{$owner->first_name},your enrollment is rejected.",
                // 'title' => "Enrollment Rejected for {$propertyname->property_name} ({$propertyname->category})",
                'title' => "Enrollment Rejected",
                // 'message' =>"{$owner->first_name}, your enrollment for {$propertyname->property_name} ({$propertyname->category}) has been rejected.",
                'message' =>"Your enrollment for {$propertyname->property_name} ({$propertyname->category}) has been rejected.",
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

             if (Auth::user()->role == 1) {
                $reciverMail = $tenant->email;
            } else {
                $reciverMail = $owner->email;
            }
            
            $emailType = env('MAIL_TYPE', 'queue'); 
     $mail_trigger = DB::table('mail_controller')
        ->where('name','mail')
        ->where('platform','app')
        ->first();
        if($mail_trigger->status == 'true'){
            if(Auth::user()->role == 1){
            $mail = Mail::to($reciverMail);
                if ($emailType === 'queue') {
                    $mail->send(new OwnerEnrollmentRejectMail(
                        $property->property_name, 
                        $owner->first_name, 
                        $tenant->first_name,
                        $queryReason
                    ));
                } else {
                    $mail->send(new OwnerEnrollmentRejectMail(
                    $property->property_name, 
                        $owner->first_name, 
                        $tenant->first_name,
                        $queryReason
                    ));
                }
            }
        }
            $title = "Enrollment Rejected";
            $body = "Your enrollment for {$propertyname->property_name} ({$propertyname->category}) has been rejected.";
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

            $tenant = DB::table('whowe_users')->where('id',$enrollment->tenant_id)->first();
            $owner = DB::table('whowe_users')->where('id',$enrollment->owner_id)->first();
            $queryReason = $validatedData['reject_reason'] ?? '';
            $property = DB::table('whowe_properties')->where('id', $enrollment->property_id)->first();

           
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

            $emailType = env('MAIL_TYPE', 'queue'); 

               $mail_trigger = DB::table('mail_controller')
        ->where('name','mail')
        ->where('platform','app')
        ->first();
            if($mail_trigger->status == 'true'){
                $mail = Mail::to($owner->email);
                
                if ($emailType === 'queue') {
                    $mail->send(new TenantEnrollmentQueryMail(
                        $property->property_name, 
                        $owner->first_name, 
                        $tenant->first_name,
                        $queryReason
                    ));
                } else {
                    $mail->send(new TenantEnrollmentQueryMail(
                        $property->property_name, 
                        $owner->first_name, 
                        $tenant->first_name,
                        $queryReason
                    ));
                }
            }

            $notification = WhoweNotification::create([
                'tenant_id' => $enrollment->tenant_id, // Assign the tenant's ID
                'owner_id' => $enrollment->owner_id, // Assign the owner's ID
                // 'message' => "{$tenant->first_name} submitted a query for {$propertyname->property_name} ({$propertyname->category}).",
                'message' => "{$tenant->first_name} has sent a query for {$propertyname->property_name} ({$propertyname->category}) during enrollment. Please respond.",
                'title' => "Query from Tenant",
                // 'message' => "{$tenant->first_name} submitted a query.",
                // 'title' => "Enrollment Query for {$propertyname->property_name} ({$propertyname->category})",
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
            $title = "Query from Tenant";
            $body = "{$tenant->first_name} has sent a query during enrollment. Please respond.";
            // $title = "Enrollment Query for {$propertyname->property_name} ({$propertyname->category})";
            // $body = "{$tenant->first_name} submitted a query.";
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

            $tenant = DB::table('whowe_users')->where('id',$enrollment->tenant_id)->first();
            $owner = DB::table('whowe_users')->where('id',$enrollment->owner_id)->first();
            $queryReason = $validatedData['reject_reason'] ?? '';
            $property = DB::table('whowe_properties')->where('id', $enrollment->property_id)->first();

           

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
                // 'message' => "{$tenant->first_name}, your enrollment for {$propertyname->property_name} ({$propertyname->category}) has been rejected.",
                'message' => "{$tenant->first_name} has rejected your enrollment request for {$propertyname->property_name} ({$propertyname->category}).",
                'title' => "Enrollment Rejected",
                // 'message' => "{$tenant->first_name}, your enrollment is rejected.",
                // 'title' => "Enrollment rejected for {$propertyname->property_name} ({$propertyname->category})",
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
 $emailType = env('MAIL_TYPE', 'queue'); 
                 $mail_trigger = DB::table('mail_controller')
        ->where('name','mail')
        ->where('platform','app')
        ->first();
        if($mail_trigger->status == 'true'){
            $mail = Mail::to($owner->email);
              
            if ($emailType === 'queue') {
                $mail->send(new TenantEnrollmentRejectMail(
                    $property->property_name, 
                    $owner->first_name, 
                    $tenant->first_name,
                    $queryReason
                ));
            } else {
                $mail->send(new TenantEnrollmentRejectMail(
                    $property->property_name, 
                    $owner->first_name, 
                    $tenant->first_name,
                    $queryReason
                ));
            }
        }

            $title = "Enrollment Rejected";
            $body = "{$tenant->first_name} has rejected your enrollment request for {$propertyname->property_name} ({$propertyname->category}).";
            // $title = "Enrollment rejected for {$propertyname->property_name} ({$propertyname->category})";
            // $body = "{$tenant->first_name}, your enrollment is rejected.";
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
                    // 'message' => "{$tenant->first_name} has re-submitted the enrollment request for {$propertyname->property_name} ({$propertyname->category}).",
                    'message' => "{$tenant->first_name} has re-requested enrollment for {$propertyname->property_name} ({$propertyname->category}).",
                    'title' => "Enrollment Re-Requested",
                    // 'message' => "{$tenant->first_name} has re-requested the enrollment.",
                    // 'title' => "Enrollment re-requested for {$propertyname->property_name} ({$propertyname->category})",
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
                $title = "Enrollment Re-Requested";
                $body = "{$tenant->first_name} has re-requested enrollment for {$propertyname->property_name} ({$propertyname->category}).";
                // $title = "Enrollment re-requested for {$propertyname->property_name} ({$propertyname->category})";
                // $body = "{$tenant->first_name} has re-requested the enrollment.";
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

    public function cancelEnrollment(Request $request) // by owner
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

            // Delete the related log entries
            $deletedRows = DB::table('whowe_log')
                ->where('owner_id', $enrollment->owner_id)
                ->where('tenant_id', $enrollment->tenant_id)
                ->delete();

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
             $enrollment->cancel_reason = $validatedData['reject_reason']; // Store the cancellation reason
             $enrollment->status = 5; // Assuming 5 is the status code for "Canceled"
             $enrollment->updated_at = now();
             $enrollment->save();


            // $enrollment->update([
            //     'status' => 5,
            //     'reject_reason' => $rejectReason,
            //     'cancel_reason' => $rejectReason,
            // ]);

            $verification->update([
                'status' => 4,
                'reject_reason' => $rejectReason,
            ]);
            $propertyId->update([
                'status' => 3,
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
                // 'title' => "Enrollment closed for {$propertyname->property_name} ({$propertyname->category})",
                // 'message' => "{$owner->first_name} has closed enrollment for {$propertyname->property_name} ({$propertyname->category}).",
                'message' => "Your stay at {$propertyname->property_name} ({$propertyname->category}) has been officially closed.",
                'title' => "Enrollment Closed",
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
            $title = "Enrollment Closed";
            $body = "Your stay at {$propertyname->property_name} ({$propertyname->category}) has been officially closed.";
            // $title = "Enrollment closed for {$propertyname->property_name} ({$propertyname->category})";
            // $body = "{$owner->first_name} has closed the enrollment.";
            // $image = $propertyImage->file_path;
            $image = null;
            // Get tenant and owner details
            $tenant = WhoweUsers::find($enrollment->tenant_id);
            $owner = WhoweUsers::find($enrollment->owner_id);

            // Send emails based on role
            $emailType = env('MAIL_TYPE', 'queue');
            
            // Email to owner
                 $mail_trigger = DB::table('mail_controller')
        ->where('name','mail')
        ->where('platform','app')
        ->first();
        if($mail_trigger->status == 'true'){
            if (Auth::user()->role == 1) { // If not owner (admin or tenant)
                $mail = Mail::to($tenant->email);
                if ($emailType === 'queue') {
                    $mail->send(new EnrollmentClosedMail(
                        $propertyname->property_name,
                        $owner->first_name,
                        $tenant->first_name,
                        $request->reject_reason,
                    ));
                } else {
                    $mail->send(new EnrollmentClosedMail(
                        $propertyname->property_name,
                        $owner->first_name,
                        $tenant->first_name,
                        $request->reject_reason,
                    ));
                }
            }else{
            // Email to tenant
            $mail = Mail::to($owner->email);
            if ($emailType === 'queue') {
                $mail->send(new EnrollmentClosedMail(
                    $propertyname->property_name,
                    $owner->first_name,
                    $tenant->first_name,
                    $request->reject_reason,
                ));
            } else {
                $mail->send(new EnrollmentClosedMail(
                    $propertyname->property_name,
                    $owner->first_name,
                    $tenant->first_name,
                    $request->reject_reason,
                ));
            }
            }
        }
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

            // Delete the related log entries
            $deletedRows = DB::table('whowe_log')
                ->where('owner_id', $enrollment->owner_id)
                ->where('tenant_id', $enrollment->tenant_id)
                ->delete();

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
             $enrollment->cancel_reason = $validatedData['reject_reason']; // Store the cancellation reason
             $enrollment->status = 5; // Assuming 5 is the status code for "Canceled"
             $enrollment->updated_at = now();
             $enrollment->save();
            // $enrollment->update([
            //     'status' => 5,
            //     'reject_reason' => $rejectReason,
            // ]);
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
                // 'message' => "{$owner->first_name} has closed the enrollment for {$propertyname->property_name} ({$propertyname->category}).",
                'message' => "The enrollment for {$propertyname->property_name} ({$propertyname->category}) has been closed.",
                'title' => "Enrollment Closed",
                // 'message' => "{$owner->first_name} has closed the enrollment.",
                // 'title' => "Enrollment closed for {$propertyname->property_name} ({$propertyname->category})",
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
            $title = "Enrollment Closed";
            $body =  "The enrollment for {$propertyname->property_name} ({$propertyname->category}) has been closed.";
            // $title = "Enrollment closed for {$propertyname->property_name} ({$propertyname->category})";
            // $body =  "{$owner->first_name} has closed the enrollment.";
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
