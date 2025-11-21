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
use Illuminate\Support\Facades\Mail;
// use App\Mail\MyMail;
use App\Mail\OwnerAcceptMail;
use App\Mail\OwnerRejectMail;
use App\Mail\OwnerQueryMail;
use App\Mail\PropertyVerificationMail;
use App\Mail\OwnerVerificationMail;

use App\Http\Controllers\UserLogController;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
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

    public function store(Request $request)
    {
        try {
            $user = Auth::user(); // Get the authenticated user object
            $tenantname = $user->first_name;
            $tenantemail = $user->email;
    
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
                'room_category' => 'nullable',
                'gender' => 'nullable',
            ]);
    
            $properties = WhoweProperty::where('id',$validatedData['property_id'])->first();
            // Check if this is a resubmission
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
                // Reject if resubmission limit is reached
                $verificationCheck->update(['status' => 3, 'reject_reason' => "You've reached the 4-time resubmission limit"]);
                return response()->json([
                    'status' => 'failure',
                    'status_code' => 400,
                    'message' => 'Verification already resubmitted 4 times.',
                ], 400);
            }
            $validatedData['owner_id'] = $properties->user_id;
            // Create or update the verification record
            $verification = Verification::updateOrCreate(
                [
                    'user_id' => $validatedData['user_id'],
                    'property_id' => $validatedData['property_id'],
                ],
                $validatedData
            );
            // Explicitly set owner_id if it's not saving
            if (empty($verification->owner_id)) {
                $verification->owner_id = $properties->user_id;
                $verification->updated_at = now();
                $verification->category = $properties->category;
                $verification->save();
            }
    
            // Fetch property details
            $PropertyType = WhoweProperty::where('id', $validatedData['property_id'])->first();
            if (!$PropertyType) {
                return response()->json(['error' => 'Property not found'], 404);
            }
    
           if ($request->resubmit == "resubmitted") {
                if ($request->commands) {
                    $logger = new UserLogController();
                    $logger->log(
                        'Tenancy Form Re-submitted',
                        'Query Response send successfully',
                        'verification.store',
                        'verification.store'
                    );
                    $title = "Tenancy Responded to Your Query";
                    $message = "{$user->first_name} has responded to your query for {$PropertyType->property_name} ({$PropertyType->category}).";
                } else {
                    $logger = new UserLogController();
                     $logger->log(
                        'Tenancy Form Re-requested',
                        'Verification Re-requested successfully',
                        'verification.store',
                       'verification.store'
                    );
                    $title = "Tenancy Re-Requested";
                    // $message = "{$user->first_name} has resubmitted the verification form for {$PropertyType->property_name} ({$PropertyType->category}).";
                    $message = "{$user->first_name} has re-requested verification for {$PropertyType->property_name} ({$PropertyType->category}).";
                }
            } else {
                $title = "Tenancy Request Received";
                $message = "{$user->first_name} has tenancy requested for {$PropertyType->property_name} ({$PropertyType->category}).";
            }
            
    
    
            // Create notification
            $notification = WhoweNotification::create([
                'tenant_id' => $verification->user_id,
                'owner_id' => $PropertyType->user_id,
                'message' => $message,
                'title' => $title,
                'module' => 'Verification',
                'send_role' => 2,
                'received_role' => 1,
                'read' => 0,
                'type' => $PropertyType->category,
                'property_id' => $validatedData['property_id']
            ]);
    
            // Update logs if applicable
            $whowelog = whoweLog::where('verification_id', $verification->id)
                ->where(function ($query) {
                    $query->where('title', 'Verification Request Rejected')
                          ->orWhere('title', 'Verification Query');
                })
                ->where('property_id', $verification->property_id)
                ->latest()
                ->first();
    
            if ($whowelog) {
                $whowelog->update(['answer' => $request->commands]);
            }
    
            // Send push notification to owner
            $propertyImage = WhowePropertyMedia::where('property_id', $verification->property_id)->first();
            $tenant = WhoweUsers::find($PropertyType->user_id);
    
            if (!$propertyImage || !$tenant) {
                return response()->json(['error' => 'Invalid data provided'], 404);
            }
    
            $token = $tenant->fcm_token ?? "default_token";
            $image = $propertyImage->file_path;
    
            $notify = new NotificationController();
            $response = $notify->PushNotification($title, $message, $token, $image);
    
            $messageId = $response['name'] ?? null;
    
            PushNotification::create([
                'user_id' => Auth::id(),
                'property_id' => $verification->property_id,
                'title' => $title,
                'body' => $message,
                'message_id' => $messageId,
                'role' => 'Verification Approved',
            ]);
    
            // Send verification email to owner
            $owner = WhoweUsers::find($PropertyType->user_id);
            if (!$owner) {
                return response()->json(['error' => 'Owner not found'], 404);
            }
        DB::commit();
        $property = WhoweProperty::where('id',$validatedData['property_id'])->first();
        $owner = DB::table('whowe_users')
                ->where('id',$property->user_id)
                ->first();
        $tenant = Auth::user();

       if ($verification->resubmit_count == 1) {
            $emailType = env('MAIL_TYPE', 'queue'); 
            
               $mail_trigger = DB::table('mail_controller')
        ->where('name','mail')
        ->where('platform','app')
        ->first();
        if($mail_trigger->status == 'true'){
            $mail = Mail::to($owner->email);
            
            if ($emailType === 'queue') {
                $mail->queue(new OwnerVerificationMail(
                    $property, 
                    $owner->first_name, 
                    $tenant->first_name, 
                    $tenant->email
                ));
            } else {
                $mail->send(new OwnerVerificationMail(
                    $property, 
                    $owner->first_name, 
                    $tenant->first_name, 
                    $tenant->email
                ));
            }
        }
    }
         // Instead of ->queue(), use ->later() with 10-second delay
                // Mail::to($owner->email)
                // ->later(now()->addSeconds(10), new OwnerVerificationMail($PropertyType, $owner->first_name, $tenantname, $tenantemail));
    
            return response()->json([
                'status' => 'success',
                'status_code' => 200,
                'message' => 'Verification tenant information added successfully.',
                'data' => [
                    // 'mailto' => $owner->email,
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


public function autoFillList()
{
    try {
        $user = Auth::user();
        
        if (!$user) {
            return response()->json([
                'status' => 'error',
                'status_code' => 401,
                'message' => 'Unauthorized access.',
                'data' => []
            ], 401);
        }

        // Fetch only required columns for Home
        $Home = DB::table('whowe_verification_tenant_information')
            ->where('user_id', $user->id)
            ->where('category', 'Home')
            //  ->where('resubmit_count', 1) 
            ->orderBy('created_at', 'desc')
            ->first();

        // Fetch only required columns for Commercial
        $Commercial = DB::table('whowe_verification_tenant_information')
            ->where('user_id', $user->id)
            ->where('category', 'Commercial')
            // ->where('resubmit_count', 1) 
            ->orderBy('created_at', 'desc')
            ->first();

        // Fetch only required columns for PG
        $PG = DB::table('whowe_verification_tenant_information')
            ->where('user_id', $user->id)
            ->where('category', 'PG')
        //    ->where('resubmit_count', 1) 
            ->orderBy('created_at', 'desc')
            ->first();

        if ($Home) {
            $Home = (object) array_diff_key((array) $Home, array_flip([
                'created_at',
                'updated_at',
                'status',
                'view_status',
                'reject_reason'
            ]));

            // if (isset($Home->types_of_vehicle)) {
            //     $roomCategories = json_decode($Home->types_of_vehicle, true);
            //     if (is_array($roomCategories) && !empty($roomCategories)) {
            //         $Home->types_of_vehicle = $roomCategories[0];
            //     }
            // }
                 if (isset($Home->types_of_vehicle)) {
                $vehicle = json_decode($Home->types_of_vehicle, true);
                if (is_array($vehicle)) {
                    $Home->types_of_vehicle = implode(", ", $vehicle); // "Triple Sharing, Double Sharing"
                }
            }
        }

        if ($PG) {
            $PG = (object) array_diff_key((array) $PG, array_flip([
                'created_at',
                'updated_at',
                'status',
                'view_status',
                'reject_reason'
            ]));

       // Join multiple values with comma if needed
            if (isset($PG->room_category)) {
                $roomCategories = json_decode($PG->room_category, true);
                if (is_array($roomCategories)) {
                    $PG->room_category = implode(", ", $roomCategories); // "Triple Sharing, Double Sharing"
                }
            }
        }

        $responseData = [
            'Home' => $Home,
            'Commercial' => $Commercial,
            'PG' => $PG
        ];

        return response()->json([
            'status' => 'success',
            'status_code' => 200,
            'message' => 'Data retrieved successfully.',
            'data' => $responseData
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'status_code' => 500,
            'message' => 'An error occurred while retrieving tenant information.',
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
        // $verification->timestamps = true;
        $verification->updated_at = now();
        $verification->save();
        $PropertyType = WhoweProperty::where('id', $verification->property_id)->first();
        $propertyOwnerId = $verification->property->user_id;
        $tenant = WhoweUsers::find($PropertyType->user_id);
        $tenantId = WhoweUsers::where('id',$verification->user_id)->first();
        $notification = WhoweNotification::create([
            'tenant_id' => $tenantId->id,
            'owner_id' => $propertyOwnerId,
            'message' => "{$tenantId->first_name} has re-requested the tenancy requested form.",
            'title' => "Tenancy re-requested for {$PropertyType->property_name}({$PropertyType->category})",
            // 'message' => "{$tenant->first_name} has re-requested the verification form.",
            // 'title' => "Verification form re-requested for {$PropertyType->property_name}({$PropertyType->category})",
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
         $logger = new UserLogController();
            $logger->log(
                'Tenancy Verification Re-requsted',
                'Tenancy form re-requested',
                'verification.resend',
                'verification.resend'
            );
        // Prepare the notification data
        $title = "Tenancy re-requested for {$PropertyType->property_name}({$PropertyType->category})";
        $body = "{$tenantId->first_name} has re-requested the tenancy request form.";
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
                'role' => 'Verification Approved',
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
        $response['message'] = "You're already enrolled or applying for a Home.
                                Please finish or cancel your current Home enrollment before starting a PG enrollment.";
        $response['allow_enrollment'] = $requestedCategory === 'Commercial';
        
        if ($requestedCategory === 'PG') {
            $response['specific_message'] = "You're already enrolled applying for a Home. Please finish or cancel your current Home enrollment before starting a PG enrollment.";
        } elseif ($requestedCategory === 'Home') {
            $response['specific_message'] = "You're already enrolled applying for a Home. Please finish or cancel your current Home enrollment before starting another.";
        } else {
            $response['specific_message'] = "You're enrolled with Home. You can't enroll in PG or another Home property now.";
        }
    } elseif ($hasPG) {
        $response['allowed_categories'] = ['Commercial'];
        $response['restricted_categories'] = ['Home', 'PG'];
        $response['message'] = "You're already enrolled or applying for a PG.
                                 Please finish or cancel your current PG enrollment before starting another.";
        $response['allow_enrollment'] = $requestedCategory === 'Commercial';
        
        if ($requestedCategory === 'Home') {
            $response['specific_message'] = "You're already enrolled or applying for a PG. Please finish or cancel your current PG enrollment before starting a Home enrollment.";
        } elseif ($requestedCategory === 'PG') {
            $response['specific_message'] = "You're already enrolled applying for a PG. Please finish or cancel your current PG enrollment before starting another.";
        } else {
            $response['specific_message'] = "You're enrolled with PG. You can't enroll in Home or another PG property now.";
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
 public function getTenantVerificationProperties()
{
    try {
        // Retrieve the authenticated user
        $user = Auth::user();

        // Retrieve verifications with properties including their categories
        $verificationsWithProperties = $user->verifications()
            ->with('user', 'property', 'property.location', 'property.media', 'enrollment')
            ->whereNotIn('whowe_verification_tenant_information.status', [4, 5])
            ->orderBy('id', 'Desc')
            ->get();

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

        // Get all verification IDs for batch querying
        $verificationIds = $verificationsWithProperties->pluck('id')->toArray();

        // Fetch resubmit info for all verifications in one query
        $resubmitInfo = whoweLog::whereIn('verification_id', $verificationIds)
            ->where(function($query) use ($user) {
                $query->where('title', 'Verification Request Rejected')
                      ->orWhere('title', 'Verification Query');
                
                if ($user->role == 1) { // Owner
                    $query->where('owner_id', $user->id);
                } else { // Tenant
                    $query->where('tenant_id', $user->id);
                }
            })
            ->select('verification_id', 'sender_name', 'receiver_name', 'log_message', 
                    'reject_reason', 'answer', 'title', 
                    'created_at as sender_date', 'updated_at as receiver_date')
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy('verification_id');

foreach ($verificationsWithProperties as $verification) {
    // Check if property exists
    if (!$verification->property) {
        // Log the issue or skip this verification
        \Log::warning("Verification ID {$verification->id} has no associated property.");
        continue; // Skip to the next verification
    }

    $propertyCategory = strtolower($verification->property->category);

    // Get enrollment restrictions for this property category
    $enrollmentRestrictions = $this->getEnrollmentRestrictions($propertyCategory);
    
    // Set allow_enrollment based on the response from getEnrollmentRestrictions
    $verification->allow_enrollment = $enrollmentRestrictions['allow_enrollment'];
    $verification->allow_enrollment_message = $enrollmentRestrictions['specific_message'];

    // Set owner names
    $ownerFirstName = $verification->property->user->first_name ?? null;
    $lastFirstName = $verification->property->user->last_name ?? null;
    $verification->first_name = $ownerFirstName;
    $verification->last_name = $lastFirstName;

    // Attach resubmit info from our pre-loaded collection
    $verification->resubmitinfo = $resubmitInfo->get($verification->id, collect());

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
            $rents = explode(',', $rentString);
            $parts = explode('-', $rents[0]);
            return trim(str_replace('₹', '', $parts[0]));
        })($verification->property->pg_rent)
        : "0";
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
    private function calculateOwnerVerificationLimit($ownerId)
    {
        // 1. Get free plan limits (always included)
        $freePlan = DB::table('whowe_subscription_plans')
            ->where('price', 0)
            ->first();
    
        // Start with free plan limit
        $totalAllowedVerifications = $freePlan->property_owner_verification_limit ?? 0;
    
        // 2. Get active payment method with plan details (only non-expired)
        $activePlan = DB::table('payment_method as pm')
            ->where('pm.user_id', $ownerId)
            ->where('pm.role', 'owner')
            ->where('pm.active', 1)
            ->where(function($query) {
                $query->whereNull('pm.expiry_date')
                      ->orWhere('pm.expiry_date', '>=', now());
            })
            ->join('whowe_subscription_plans as sp', 'pm.plan_id', '=', 'sp.id')
            ->select('sp.property_owner_verification_limit')
            ->first();
    
        // Add active plan limit if exists
        $totalAllowedVerifications += $activePlan->property_owner_verification_limit ?? 0;
    
        // 3. Get sum of all inactive payment methods
        $inactivePlansTotal = DB::table('payment_method as pm')
            ->where('pm.user_id', $ownerId)
            ->where('pm.role', 'owner')
            ->where('pm.active', 0)
            ->join('whowe_subscription_plans as sp', 'pm.plan_id', '=', 'sp.id')
            ->sum('sp.property_owner_verification_limit');
    
        $totalAllowedVerifications += $inactivePlansTotal;
    
        // 4. Get sum of all add-ons
        $addOnTotal = DB::table('whowe_subscription_add_on')
            ->where('user_id', $ownerId)
            ->where('role', 1) // 1 for property_owner
            ->sum('property_owner_verification_limit');
    
        $totalAllowedVerifications += $addOnTotal;
    
        return $totalAllowedVerifications;
    }

//  public function getOwnerVerificationProperties()
// {
//     try {
//         $owner = Auth::user();
//         $properties = WhoweProperty::where('user_id', $owner->id)->get();

//         $ownerLimit = $this->calculateOwnerVerificationLimit($owner->id);
        
//         $viewedCount = DB::table('whowe_verification_tenant_information')
//             ->where('owner_id', $owner->id)
//             ->where('view_status', 1)
//             ->count();
            
//         $remainingViews = max(0, $ownerLimit - $viewedCount);

//         $verificationRequests = [
//             'home' => ['all' => [], 'pending' => [], 'accepted' => [], 'rejected' => [], 'blocked' => []],
//             'commercial' => ['all' => [], 'pending' => [], 'accepted' => [], 'rejected' => [], 'blocked' => []],
//             'pg' => ['all' => [], 'pending' => [], 'accepted' => [], 'rejected' => [], 'blocked' => []],
//         ];

//         foreach ($properties as $property) {
//             $requests = Verification::where('property_id', $property->id)
//                 ->with('user', 'property', 'property.location', 'property.media', 'property.amenities', 'enrollment', 'resubmitinfo')
//                 ->whereNotIn('status',[4,5])
//                 ->orderBy('updated_at','Desc')
//                 ->get();

//             foreach ($requests as $request) {
//                 $requestArray = $request->toArray();
//                 $category = strtolower($property->category);
                
//                 // Get QR code for this verification
//                 // $qrCode = DB::table('qr_code')
//                 //     ->where('owner_id', $owner->id)
//                 //     ->where('verification_id', $request->id)
//                 //     ->where('property_id', $property->id)
//                 //     ->first();

//                     // dd( $qrCode);
                
//                 // Prepare property data
//                 $propertyArray = $property->toArray();
//                 $propertyArray['pg_rent'] = !empty($propertyArray['pg_rent']) 
//                     ? (function($rentString) {
//                         $rents = explode(',', $rentString);
//                         return isset($rents[0]) ? trim(str_replace('₹', '', explode('-', $rents[0])[0])) : "0";
//                     })($propertyArray['pg_rent'])
//                     : "0";
//                 $propertyArray['location'] = $property->location->toArray();
//                 $propertyArray['media'] = $property->media->toArray();
//                 $propertyArray['amenities'] = $property->amenities->toArray();

//                 // Add view limit information
//                 $verificationRequests['view_limit_info'] = [
//                     'total_limit' => $ownerLimit,
//                     'used_count' => $viewedCount,
//                     'remaining_views' => $remainingViews
//                 ];

//                 // Set view status
//                 $propertyArray['view_status'] = ($remainingViews <= 0 && $request->view_status == 0);
                
//                 // Set button restrictions
//                 if ($request->status > 0 || !is_null($request->reject_reason)) {
//                     $propertyArray['button_hide_status'] = false;
//                     $propertyArray['message'] = '';
//                 } else {
//                     $propertyArray['button_hide_status'] = $propertyArray['view_status'];
//                     $propertyArray['message'] = $propertyArray['view_status']
//                         ? 'View limit reached. Please upgrade your plan'
//                         : 'View limit reached. Please upgrade your plan';
//                 }
                
//                 $requestArray['property'] = $propertyArray;
//                 $requestArray['first_name'] = $request->user->first_name ?? null;
//                 $requestArray['last_name'] = $request->user->last_name ?? null;
                
//                 // Add QR code data to the request array
//                 // $requestArray['qr_code'] = $qrCode ? $qrCode->qr_code_data : null; // Adjust based on your QR code column name

//                 $verificationItem = [
//                     'verification_id' => $request->id,
//                     // 'verification' => $requestArray
//                 ];

//                 // Add to categories
//                 $verificationRequests[$category]['all'][] = $verificationItem;
//                 switch ($request->status) {
//                     case 0: $verificationRequests[$category]['pending'][] = $verificationItem; break;
//                     case 1: $verificationRequests[$category]['accepted'][] = $verificationItem; break;
//                     case 2: $verificationRequests[$category]['rejected'][] = $verificationItem; break;
//                     case 3: $verificationRequests[$category]['blocked'][] = $verificationItem; break;
//                 }
//             }
//         }

//         return response()->json([
//             'status' => 'success',
//             'statuscode' => 200,
//             'message' => 'Verification list retrieved successfully',
//             'verificationlist' => $verificationRequests,
//             'view_limit' => $ownerLimit,
//             'viewed_count' => $viewedCount,
//             'remaining_views' => $remainingViews
//         ]);

//     } catch (\Exception $e) {
//         return response()->json([
//             'status' => 'error',
//             'message' => 'An error occurred: ' . $e->getMessage()
//         ], 500);
//     }
// }
public function getOwnerVerificationProperties()
{
    try {
        $owner = Auth::user();
        $properties = WhoweProperty::where('user_id', $owner->id)->get();

        $ownerLimit = $this->calculateOwnerVerificationLimit($owner->id);
        
        $viewedCount = DB::table('whowe_verification_tenant_information')
            ->where('owner_id', $owner->id)
            ->where('view_status', 1)
            ->count();
        
            
        $remainingViews = max(0, $ownerLimit - $viewedCount);
        $getRatingPayment = DB::table('rating_payment')
                ->where('user_id', auth()->user()->id)
                ->orderBy('created_at', 'desc') 
                ->first();

        $ratingPaymentStatus = ($getRatingPayment && $getRatingPayment->status == 'Paid') ? true : false;
        $role = ($owner->role == 1) ? 'Owner' : 'Tenant'; 
         $userPayments = DB::table('payment_method')
        ->where('user_id', $owner->id)
        ->where('role', $role)
        ->where('active', 1)
        ->first();

        $rating_price = 0;
        // If no active plan found, get the free plan (where price = 0)
        if (!$userPayments) {
            $freePlan = DB::table('whowe_subscription_plans')
                ->where('price', 0)
                ->first();

            $rating_price = $freePlan->rating_price;
        }else{
             $userSubscriptionPlans = DB::table('whowe_subscription_plans')
                ->where('id', $userPayments->plan_id)
                ->first();

             $rating_price = $userSubscriptionPlans->rating_price;
        }
        
        $verificationRequests = [
            'home' => ['all' => [], 'pending' => [], 'accepted' => [], 'rejected' => [], 'blocked' => []],
            'commercial' => ['all' => [], 'pending' => [], 'accepted' => [], 'rejected' => [], 'blocked' => []],
            'pg' => ['all' => [], 'pending' => [], 'accepted' => [], 'rejected' => [], 'blocked' => []],
            'view_limit_info' => [
                'total_limit' => $ownerLimit,
                'used_count' => $viewedCount,
                'remaining_views' => $remainingViews
            ],
            'rating_payment_status' => $ratingPaymentStatus,
            'rating_payment_price' => $rating_price,
        ];

        foreach ($properties as $property) {
            $requests = Verification::where('property_id', $property->id)
                ->with('user', 'property', 'property.location', 'property.media', 'property.amenities', 'enrollment', 'resubmitinfo')
                ->whereNotIn('status', [4, 5])
                ->orderBy('updated_at', 'Desc')
                ->get();

            foreach ($requests as $request) {
                $requestArray = $request->toArray();
                $category = strtolower($property->category);
                
                // Prepare property data
                $propertyArray = $property->toArray();
                $propertyArray['pg_rent'] = !empty($propertyArray['pg_rent']) 
                    ? (function($rentString) {
                        $rents = explode(',', $rentString);
                        return isset($rents[0]) ? trim(str_replace('₹', '', explode('-', $rents[0])[0])) : "0";
                    })($propertyArray['pg_rent'])
                    : "0";
                $propertyArray['location'] = $property->location->toArray();
                $propertyArray['media'] = $property->media->toArray();
                $propertyArray['amenities'] = $property->amenities->toArray();

                // Set view status
                $propertyArray['view_status'] = ($remainingViews <= 0 && $request->view_status == 0);
                
                // Set button restrictions
                if ($request->status > 0 || !is_null($request->reject_reason)) {
                    $propertyArray['button_hide_status'] = false;
                    $propertyArray['message'] = '';
                } else {
                    $propertyArray['button_hide_status'] = $propertyArray['view_status'];
                    $propertyArray['message'] = $propertyArray['view_status']
                        ? 'View limit reached. Please upgrade your plan'
                        : '';
                }
                
                $requestArray['property'] = $propertyArray;
                $requestArray['first_name'] = $request->user->first_name ?? null;
                $requestArray['last_name'] = $request->user->last_name ?? null;

    // Get tenant rating information
                $tenantId = $request->user_id;
                $allRatings = DB::table('whowe_rating')
                    ->where('tenant_id', $tenantId)
                    ->where('role', 2)
                    ->orderBy('created_at', 'desc')
                    ->get();

                // Calculate average rating if ratings exist
                $averageRating = null;
                if ($allRatings->isNotEmpty()) {
                    $averageRating = round($allRatings->avg('rating'));
                }

                // Add rating data
                $requestArray['tenant_rating'] = $averageRating;
                $requestArray['tenant_rating_details'] = $allRatings->isNotEmpty() ? 
                    $allRatings->map(function($rating) {
                        $roundedRating = round($rating->rating);
                        
                        // Get subcategories for this specific rating
                        $subcategories = DB::table('whowe_rating_subcategories')
                            ->where('category_id', $roundedRating)
                            ->where('type', 'tenant')
                            ->select('id', 'category_id', 'subcategory', 'points', 'type')
                            ->get();
                        
                        // Get heading for this specific rating
                        $ratingHeading = DB::table('whowe_rating_categories')
                            ->where('star_rating', $roundedRating)
                            ->first();
                        
                        return [
                            'rating' => (float) $rating->rating,
                            'reviews' => $rating->reviews,
                            'created_at' => $rating->created_at,
                            'subcategories' => $subcategories->toArray(),
                            'heading' => $ratingHeading ? $ratingHeading->title : null
                        ];
                    })->toArray() : null;

                // For backward compatibility, keep the average rating's subcategories and heading
                if ($averageRating !== null) {
                    $subcategories = DB::table('whowe_rating_subcategories')
                        ->where('category_id', $averageRating)
                        ->where('type', 'tenant')
                        ->select('id', 'category_id', 'subcategory', 'points', 'type')
                        ->get();
                    
                    // $requestArray['tenant_rating_subcategories'] = $subcategories->toArray();
                    
                    // $ratingHeading = DB::table('whowe_rating_categories')
                    //     ->where('star_rating', $averageRating)
                    //     ->first();
                    
                    // $requestArray['tenant_rating_heading'] = $ratingHeading ? $ratingHeading->title : null;
                } else {
                    $requestArray['tenant_rating_subcategories'] = null;
                    $requestArray['tenant_rating_heading'] = null;
                }

                $verificationItem = [
                    'verification_id' => $request->id,
                    'verification' => $requestArray
                ];


                // Add to categories
                $verificationRequests[$category]['all'][] = $verificationItem;
                switch ($request->status) {
                    case 0: $verificationRequests[$category]['pending'][] = $verificationItem; break;
                    case 1: $verificationRequests[$category]['accepted'][] = $verificationItem; break;
                    case 2: $verificationRequests[$category]['rejected'][] = $verificationItem; break;
                    case 3: $verificationRequests[$category]['blocked'][] = $verificationItem; break;
                }
            }
        }
            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Verification list retrieved successfully',
                'rating_price' => $rating_price,  // Fixed 'paymrnt' typo
                'verificationlist' => $verificationRequests,
                'view_limit' => $ownerLimit,
                'viewed_count' => $viewedCount,
                'remaining_views' => $remainingViews
            ]);


    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => 'An error occurred: ' . $e->getMessage()
        ], 500);
    }
}
public function getVerificationQRCode($verification_id, $property_id)
{
    try {
        $owner = Auth::user();
        
        $qrCode = DB::table('qr_code')
            ->where('owner_id', $owner->id)
            ->where('verification_id', $verification_id)
            ->where('property_id', $property_id)
            ->first();
            
        if (!$qrCode) {
            return response()->json([
                'status' => 'error',
                'message' => 'QR code not found'
            ], 404);
        }
        
        return response()->json([
            'status' => 'success',
            'qr_code' => $qrCode->qr_code_data // Adjust based on your column name
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => 'An error occurred: ' . $e->getMessage()
        ], 500);
    }
}

    public function markAsViewed(Request $request)
    {
        try {
            $owner = Auth::user();
            
            // First check if we can allow this view
            $ownerLimit = $this->calculateOwnerVerificationLimit($owner->id);
            $viewedCount = DB::table('whowe_verification_tenant_information')
                ->where('owner_id', $owner->id)
                ->where('view_status', 1)
                ->count();
                
            $verification = DB::table('whowe_verification_tenant_information')
                ->where('id', $request->verification_id)
                ->where('property_id', $request->property_id)
                ->first();
    
            if (!$verification) {
                return response()->json([
                    'success' => false,
                    'status' => 404,
                    'message' => 'Verification record not found'
                ]);
            }
    
            // If already viewed, just return success
            if ($verification->view_status == 1) {
                return response()->json([
                    'success' => true,
                    'status' => 200,
                    'already_viewed' => true
                ]);
            }
    
            // Check if limit reached
            if ($viewedCount >= $ownerLimit) {
                return response()->json([
                    'success' => false,
                    'status' => 403,
                    'message' => 'View limit reached',
                    'viewed_count' => $viewedCount,
                    'view_limit' => $ownerLimit
                ]);
            }
    
            // Mark as viewed
            DB::table('whowe_verification_tenant_information')
                ->where('id', $request->verification_id)
                ->where('property_id', $request->property_id)
                ->update(['view_status' => 1]);
                
            return response()->json([
                'success' => true,
                'status' => 200,
                'viewed_count' => $viewedCount + 1,
                'view_limit' => $ownerLimit
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'status' => 500,
                'message' => $e->getMessage()
            ]);
        }
    }


// public function mark(Request $request)
// {

//     try {
//         DB::table('whowe_verification_tenant_information')
//             ->where('id', $request->verification_id)
//             ->where('property_id', $request->property_id)
//             ->update(['view_status' => 1]);
            
//         return response()->json(['success' => true, 'status' => 200]);
//     } catch (\Exception $e) {
//         return response()->json(['success' => false, 'message' => $e->getMessage()]);
//     }
// }

    /**
     * Accept the verification request.
     *

     */
   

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
                ->generate("https://hoveerent.com/owner-enrollment-form/{$verification->id}");
                // ->generate("http://hoveerent.com/api/public/owner-enrollment-form/Verficationid-{$verification->id}/Acceptancecode-{$acceptanceCode}/Userid-{$Auth}");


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
            $verification->updated_at = now();
            $verification->save();
            $PropertyType = WhoweProperty::where('id', $verification->property_id)->first();
            $property = WhoweProperty::find($verification->property_id);
            $notificationTenant = WhoweNotification::create([
                'tenant_id' => $verification->user_id, // Assign the tenant's ID
                'owner_id' => Auth::id(), // Assign the owner's ID
                // 'message' => "Your profile has been successfully verified for {$property->property_name} ({$property->category}).",
                'message' => "Your tenancy request for {$property->property_name} ({$property->category}) has been accepted. You can now proceed with tenancy enrollment.",
                'title' => "Tenancy Accepted",
                // 'message' => "Verification Approved. Your profile has been successfully verified.",
                // 'title' => "Verification accepted for {$property->property_name}({$property->category})",
                'module' => 'Verification',
                'send_role' => 1,
                'received_role' => 2,
                'read' => 0,
                'type' =>  $PropertyType->category,
                'property_id' =>  $verification->property_id
            ]);

            $logger = new UserLogController();
            $logger->log(
                'Tenancy Request Accepted',
                'Tenancy request accepted',
                'verification.accept',
                'verification.accept'
            );
        $verificationaccepted = WhoweUsers::find($verification->user_id);
        $owner = WhoweUsers::find(Auth::id()); // Fetch the owner details
        $property = WhoweProperty::find($verification->property_id); // Fetch the property details
        $tenant = whoweUsers::where('id',$verification->user_id)->first();

        $emailType = env('MAIL_TYPE', 'queue'); 
           $mail_trigger = DB::table('mail_controller')
        ->where('name','mail')
        ->where('platform','app')
        ->first();
        if($mail_trigger->status == 'true'){
        $mail = Mail::to($tenant->email);

        $tenantName = $verificationaccepted->first_name;
        $ownerName = $owner->first_name;
        $propertyName = $property->property_name;

        if ($emailType === 'queue') {
            $mail->queue(new OwnerAcceptMail(
                $propertyName,
                $ownerName,
                $tenantName, 
            ));
        } else {
            $mail->send(new OwnerAcceptMail(
                $propertyName,
                $ownerName,
                $tenantName, 
            ));
        }
    }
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
            $title = "Tenancy Accepted";
            $body =  "Your tenancy request for {$property->property_name} ({$property->category}) has been accepted. You can now proceed with tenancy enrollment.";
            // $body = "Verification is approved. Now you can see owner's contact details.";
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
                    'role' => 'Verification Approved',
                ]);
            // }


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
                'message' => 'Verification Approved.',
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




    // public function accept(Request $request, $id)
    // {
    //     try {
    //         $verification = Verification::findOrFail($id);
    //         $user = Auth::user();
    //         $Auth = Auth::user()->id;
    //         $acceptanceCode = substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 5);
    //                 // Generate QR code for URL
    //                 $qrCodeGenerate = QrCode::format('png')
    //                     ->style('round')
    //                     ->eye('circle')
    //                     ->color(0, 0, 255)
    //                     ->margin(1)
    //                     ->size(200)
    //                     ->generate("http://hoveerent.com/api/public/owner-enrollment-form/Verficationid-{$verification->id}/Acceptancecode-{$acceptanceCode}/Userid-{$Auth}");
        
    //                 $filename = time() . '.png';
    //                 $relativePath = 'img/qr-images/' . $filename;
    //                 $publicPath = public_path($relativePath);
        
    //                 // Ensure the directory exists
    //                 if (!File::exists(public_path('img/qr-images'))) {
    //                     File::makeDirectory(public_path('img/qr-images'), 0755, true);
    //                 }
        
    //                 // Save QR Code to public path
    //                 File::put($publicPath, $qrCodeGenerate);
        
    //                 // Save the filename to the database
    //                 $latestProperty = Verification::where('id', $verification->id)->first();
        
    //                 $qrcodeData = [
    //                     'property_id' => $latestProperty->property_id,
    //                     'verification_id' => $latestProperty->id,
    //                     'owner_id' => $latestProperty->user_id,
    //                     'qr_image' => env('MAIN_URL') . $relativePath, // Store the image path relative to the public directory
    //                 ];
    //                 $qrcheck = QrCodeGenerate::where('property_id', $verification->property_id)->first();
    //                 if (!empty($qrcheck)) {
    //                     QrCodeGenerate::where('property_id', $verification->property_id)->update($qrcodeData);
    //                 } else {
    //                     QrCodeGenerate::create($qrcodeData);
    //                 }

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
    //         $verification->view_status = 1;
    //         $verification->save();

    //         $notificationTenant = WhoweNotification::create([
    //             'tenant_id' => $verification->user_id, // Assign the tenant's ID
    //             'owner_id' => Auth::id(), // Assign the owner's ID
    //             'message' => 'Your tenant verification is successful.',
    //             'title' => 'Verification Approved',
    //             'module' => 'Verification',
    //             'send_role' => 1,
    //             'received_role' => 2,
    //             'read' => 0,
    //             'property_id' =>  $verification->property_id
    //         ]);


  
    //     $verificationaccepted = WhoweUsers::find($verification->user_id);
    //     $owner = WhoweUsers::find(Auth::id()); // Fetch the owner details
    //     $property = WhoweProperty::find($verification->property_id); // Fetch the property details

    //     // Assuming the tenant's name is stored in the WhoweUsers table
    //     $tenantName = $verificationaccepted->first_name;
    //     $ownerName = $owner->first_name;
    //     $propertyName = $property->property_name;
    //     // dd($propertyName, $ownerName, $tenantName);

    //         $deviceToken = $request->input('fcm_token');
    //         $propertyImage = WhowePropertyMedia::where('property_id', $verification->property_id)->first();
    //         $tenant = WhoweUsers::find($verification->user_id);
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
    //         $title = "Verification accepted for {$property->property_name}({$property->category})";
    //         $body = "Verification is approved. Now you can see owner's contact details.";
    //         $image = $propertyImage->file_path;
            
    //         $messageId='';

    //         if ($tenant->platform == "ANDROID") {
    //             $notify = new NotificationController();
    //             $response = $notify->PushNotification($title, $body, $token, $image);

    //             $messageId = $response['name'] ?? null;


    //             $acceptNotification = PushNotification::create([
    //                 'user_id' => Auth::id(), // Assign the owner's ID
    //                 'property_id' => $verification->property_id,
    //                 'title' => $title,
    //                 'body' => $body,
    //                 'message_id' => $messageId,
    //                 'role' => 'Verification Accepted',
    //             ]);
    //         }



    //         return response()->json([
    //             'status' => 'success',
    //             'status_code' => 200,
    //             'message' => 'Verification Approved.',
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

        // Check if this is a resubmission
        $verification = Verification::where('id', $id)
            ->where('property_id', $verification->property_id)
            ->first();

        // Update the status to rejected (status code: 2)
        if($verification->resubmit_count == '4'){
            $verification->update(['status' => 3, 'reject_reason' => "Resubmission limit reached"]);   
        } else {
            $verification->status = 2;
            $verification->view_status = 1;
            $verification->reject_reason = $request->input('rejectReason');
            $verification->updated_at = now();
            $verification->save(); 
        }
        
        $PropertyType = WhoweProperty::where('id', $verification->property_id)->first();
        $property = WhoweProperty::find($verification->property_id);
        $user = Auth::user();
        
        // Create notification
        $notificationMessage = "The owner of {$property->property_name} ({$property->category}) has sent a query on your tenancy request. Please respond.";
        $notificationTitle = "Query from Owner";
         
        $notificationTenant = WhoweNotification::create([
            'tenant_id' => $verification->user_id,
            'owner_id' => Auth::id(),
            'message' => $notificationMessage,
            'title' => $notificationTitle,
            'module' => 'Verification',
            'send_role' => 1,
            'received_role' => 2,
            'read' => 0,
            'type' => $PropertyType->category,
            'property_id' => $verification->property_id
        ]);

        // Create log
        $ReceiverName = WhoweUsers::where('id', $verification->user_id)->first();
        $datetime = new \DateTime('now', new \DateTimeZone('Asia/Kolkata'));
        $Log = whoweLog::create([
            'owner_id' => Auth::user()->id,
            'sender_name' => Auth::user()->first_name . ' ' . Auth::user()->last_name,
            'tenant_id' => $verification->user_id,
            'receiver_name' => $ReceiverName->first_name . ' ' . $ReceiverName->last_name,
            'title' => 'Verification Query',
            'property_id' => $verification->property_id,
            'log_message' => $notificationMessage,
            'reject_reason' => $request->reject_reason,
            'date' => $datetime->format('d/m/Y h:i A'),
            'verification_id' => $id
        ]);
            $logger = new UserLogController();
            $logger->log(
                'Tenancy Request Query',
                'Tenancy request query',
                'verification.reject',
                'verification.reject'
            );
        // Send email notification
        $verificationQuery = WhoweUsers::find($verification->user_id);
        $owner = WhoweUsers::find(Auth::id());
        $tenantName = $verificationQuery->first_name;
        $ownerName = $owner->first_name;
        $propertyName = $property->property_name;
        $rejectReason = $request->reject_reason;

        $emailType = env('MAIL_TYPE', 'queue'); 
           $mail_trigger = DB::table('mail_controller')
        ->where('name','mail')
        ->where('platform','app')
        ->first();
        if($mail_trigger->status == 'true'){
        if ($verificationQuery->email) {
            $mail = Mail::to($verificationQuery->email);
            
            if ($emailType === 'queue') {
                $mail->queue(new OwnerQueryMail(
                    $propertyName, 
                    $ownerName, 
                    $tenantName,
                    $rejectReason
                ));
            } else {
                $mail->send(new OwnerQueryMail(
                    $propertyName, 
                    $ownerName, 
                    $tenantName,
                    $rejectReason
                ));
            }
        }
    }

        // Send push notification
        $propertyImage = WhowePropertyMedia::where('property_id', $verification->property_id)->first();
        $tenant = WhoweUsers::find($verification->user_id);
        
        if ($tenant && $property && $propertyImage) {
            $token = $tenant->fcm_token ?: "d0I6SVkZRE2T8yGx10hxIf:APA91bEkgwDJXsPQAEgN3R7Vdf_o9_H4bprCOqpaOO-naRVSpLymZrAkJ_HV2sGAHg87_7WxWCDLaja0SFBacre5xNsMJBRWrWVctWaW9PEVaEWLyTAUvyp4uOKBOTgapDXCzUaH9mNX";
            
            $notify = new NotificationController();
            $response = $notify->PushNotification(
                $notificationTitle,
                $notificationMessage,
                $token,
                $propertyImage->file_path
            );

            $messageId = $response['name'] ?? null;

            PushNotification::create([
                'user_id' => Auth::id(),
                'property_id' => $verification->property_id,
                'title' => $notificationTitle,
                'body' => $notificationMessage,
                'message_id' => $messageId,
                'role' => 'Verification Rejected',
            ]);
        }

        return response()->json([
            'status' => 'success',
            'status_code' => 200,
            'message' => 'Verification request rejected successfully.',
            'data' => [
                'verification_id' => $verification->id,
                'notification_id' => $notificationTenant->id,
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
            $verification->view_status = 1;
            $verification->reject_reason = $request->input('reject_reason');
            $verification->updated_at = now();
            $verification->save();
            $property = WhoweProperty::find($verification->property_id);
            $notificationTenant = WhoweNotification::create([
                'tenant_id' => $verification->user_id, // Assign the tenant's ID
                'owner_id' => Auth::id(), // Assign the owner's ID
                // 'message' => "{$user->first_name}, your verification request for {$property->property_name} ({$property->category}) has been rejected.",
                'message' => "Your tenancy requested for {$property->property_name} ({$property->category}) has been rejected by the owner.",
                'title' => "Tenancy Rejected",
                // 'message' => "{$user->first_name}, your verification request is rejected.",
                // 'title' => "Verification Rejected for {$property->property_name} ({$property->category})",
                'module' => 'Verification',
                'send_role' => 1,
                'received_role' => 2,
                'read' => 0,
                'type' =>  $property->category,
                'property_id' => $verification->property_id
            ]);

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
            $title = "Tenancy Rejected";
            $body =  "Your tenancy request for {$property->property_name} ({$property->category}) has been rejected by the owner.";
            // $title = "Verification Rejected for {$property->property_name} ({$property->category})";
            // $body =  "{$user->first_name}, your verification request is rejected.";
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
            $verificationRejectPermanently = WhoweUsers::find($verification->user_id);
            $owner = WhoweUsers::find(Auth::id());
            $property = WhoweProperty::find($verification->property_id);
            $logger = new UserLogController();
            $logger->log(
                'Tenancy Request rejected',
                'Tenancy request rejected by the owner',
                'verification.rejectpermanently',
                'verification.rejectpermanently'
            );
            // Prepare data for the email
            $tenantName = $verificationRejectPermanently->first_name;
            $ownerName = $owner->first_name;
            $propertyName = $property->property_name;
            $rejectReason = $verification->reject_reason;

            $emailType = env('MAIL_TYPE', 'queue'); 
               $mail_trigger = DB::table('mail_controller')
        ->where('name','mail')
        ->where('platform','app')
        ->first();
        if($mail_trigger->status == 'true'){
            $mail = Mail::to($verificationRejectPermanently->email);
            
            if ($emailType === 'queue') {
                $mail->queue(new OwnerRejectMail(
                    $propertyName, 
                    $ownerName, 
                    $tenantName,
                    $rejectReason
                ));
            } else {
                $mail->send(new OwnerRejectMail(
                    $propertyName, 
                    $ownerName, 
                    $tenantName,
                    $rejectReason
                ));
            }
        }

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
        // $verification = Verification::findOrFail($request->verification_id);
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
        // $verification->update(['status' => 5]);
        $enrollment?->update(['status' => 6]);
       Verification::findOrFail($request->verification_id)->delete();
        // Delete the associated log records
        whoweLog::where('verification_id', $request->verification_id)->delete();

        return response()->json([
            'status' => 'success',
            'statuscode' => 200,
            'message' => 'Tenancy request and associated logs deleted successfully',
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
