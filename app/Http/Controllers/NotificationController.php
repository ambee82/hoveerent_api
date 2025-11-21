<?php

namespace App\Http\Controllers;

use App\Models\WhoweUsers;
use App\Models\WhoweNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Kreait\Firebase\Messaging\RawMessageFromArray;

class NotificationController extends Controller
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
        try {
            $notification = WhoweNotification::findOrFail($id);
            // Get the authenticated user
            $user = Auth::user();

            // Check if the user is authorized to delete the notification
            if ($user->id !== $notification->tenant_id && $user->id !== $notification->owner_id) {
                return response()->json([
                    'status' => 'error',
                    'statuscode' => 400,
                    'message' => 'You are not authorized to delete this notification.'
                ], 403);
            }
            $notification->delete();

            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'Notification deleted successfully.'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => 'Failed to delete notification.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getNotifications()
    {
        // Retrieve authenticated user's role
        $userId = Auth::id();
        $user = WhoweUsers::findOrFail($userId);
        $role = $user->role;

        // Initialize the notifications variable
        $notifications = collect(); // An empty collection to avoid undefined variable issues

        // Retrieve notifications based on role
        switch ($role) {
            case 1: // Owner
                $notifications = WhoweNotification::where('whowe_notifications.owner_id', $userId)
                    ->leftJoin('whowe_verification_tenant_information as verification_info', 'whowe_notifications.property_id', '=', 'verification_info.property_id')
                    ->leftJoin('whowe_enrollment as enrollment', 'whowe_notifications.property_id', '=', 'enrollment.property_id')
                    ->select(
                        'whowe_notifications.*',
                        'verification_info.status as verification_status',
                        'enrollment.status as enrollment_status'
                    )
                    ->where('whowe_notifications.received_role', 1)
                    // ->where('read', 0) // Uncomment this line if you want to filter by unread notifications
                    ->with(['propertymedia']) // Eager load property media after defining the base query
                    ->groupBy('whowe_notifications.id') // Group by notification ID to remove duplicates
                    ->orderBy('whowe_notifications.id', 'desc')
                    ->get();
                foreach ($notifications as $prop) {
                    $prop->enrollment_status = 4;
                }
                break;

            case 2: // Tenant
                $notifications = WhoweNotification::where('whowe_notifications.tenant_id', $userId)
                    ->leftJoin('whowe_verification_tenant_information as verification_info', 'whowe_notifications.property_id', '=', 'verification_info.property_id')
                    ->leftJoin('whowe_enrollment as enrollment', 'whowe_notifications.property_id', '=', 'enrollment.property_id')
                    ->select(
                        'whowe_notifications.*',
                        'verification_info.status as verification_status',
                        'enrollment.status as enrollment_status'
                    )
                    ->where('whowe_notifications.received_role', 2)
                    // ->where('read', 0) // Uncomment this line if you want to filter by unread notifications
                    ->with(['propertymedia']) // Eager load property media after defining the base query
                    ->groupBy('whowe_notifications.id') // Group by notification ID to remove duplicates
                    ->orderBy('whowe_notifications.id', 'desc')
                    ->get();
                foreach ($notifications as $prop) {
                    $prop->enrollment_status = 4;
                }
                break;

            default:
                return response()->json([
                    'status' => 'Failed',
                    'statuscode' => 400,
                    'message' => 'Forbidden: Invalid role.'
                ], 403);
        }

        return response()->json([
            'status' => 'success',
            'statuscode' => 200,
            'notifications' => $notifications
        ]);
    }


    public function markAsRead($id)
    {
        // Find the notification by ID
        $notification = WhoweNotification::findOrFail($id);

        // Check if the authenticated user is authorized to mark the notification as read
        $userId = Auth::id();
        $userRole = Auth::user()->role;

        // Check if the user is authorized based on their role
        if ($userRole == 1 && $notification->owner_id != $userId) {
            return response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => 'Unauthorized: You are not authorized to mark this notification as read.'
            ], 403);
        } elseif ($userRole == 2 && $notification->tenant_id != $userId) {
            return response()->json([
                'status' => 'error',
                'statuscode' => 400,
                'message' => 'Unauthorized: You are not authorized to mark this notification as read.'
            ], 403);
        }

        // Update the notification's read status
        $notification->read = true;
        $notification->save();

        return response()->json([
            'status' => 'success',
            'statuscode' => 200,
            'message' => 'Notification marked as read successfully.'
        ]);
    }

    public function sendNotification(Request $request)
    {

        $deviceToken = $request->input('token');
        $title = $request->input('title');
        $body = $request->input('body');
        // dd($deviceToken);die;
        $message = CloudMessage::withTarget('token', $deviceToken)
            ->withNotification(Notification::create($title, $body))
            ->withData(['key' => 'value']);
        $messid = $this->messaging->send($message);
        try {
            $this->messaging->send($message);
            return response()->json(['message' => 'Notification sent successfully']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function markAllRead()
    {
        try {
            // Find all unread notifications for the authenticated user
            $userId = Auth::id();
            $userRole = Auth::user()->role;

            // Fetch unread notifications
            $notifications = WhoweNotification::where('read', 0)
                ->where(function ($query) use ($userId, $userRole) {
                    if ($userRole == 1) {
                        $query->where('owner_id', $userId);
                    } elseif ($userRole == 2) {
                        $query->where('tenant_id', $userId);
                    }
                })
                ->get();

            // Check if notifications exist and if user is authorized
            if ($notifications->isEmpty()) {
                return response()->json([
                    'status' => 'error',
                    'statuscode' => 404,
                    'message' => 'No unread notifications found or you are not authorized to mark them as read.'
                ], 404);
            }

            // Update the notifications' read status
            foreach ($notifications as $notification) {
                $notification->read = true;
                $notification->save();
            }

            return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'All notifications marked as read successfully.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'failed',
                'statuscode' => 500,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function PushNotification(string $title, string $body, $FCM_TOKEN, $image = null)
    {

        if (!$FCM_TOKEN) return;
        $notification = $image
            ? Notification::create($title, $body, $image)
            : Notification::create($title, $body);

        $message = CloudMessage::withTarget('token', $FCM_TOKEN)
            ->withNotification($notification)
            ->withData(['key' => 'value']);
        try {
            $PushNotification_trigger = DB::table('mail_controller')
            ->where('name','push_notification')
            ->where('platform','app')
            ->first();
            if($PushNotification_trigger->status == 'true'){
                 return  $this->messaging->send($message);
            }
            return  true;
        } catch (\Exception $e) {
            return false;
        }
    }



public function OnetoOnePushNotification(Request $request)
{
    $userId = $request->input('userId');
    $body = $request->input('body');
    $title = $request->input('title');

    $user = DB::table('whowe_users')->where('id', $userId)->first();
    $fcm_token = $user->fcm_token;

    if (!$fcm_token) return false;

    $notification = Notification::create($title, $body);

    $message = CloudMessage::withTarget('token', $fcm_token)
        ->withNotification($notification)
        ->withData([
            'key' => 'value',
        ]);

    try {
         $this->messaging->send($message);
           return response()->json([
                'status' => 'success',
                'statuscode' => 200,
                'message' => 'PushNotification sent successfully.'
            ]);
    } catch (\Exception $e) {
       return response()->json([
                'status' => 'success',
                'statuscode' => 400,
                'message' => 'Error'
            ]);
    }
}

//     public function PushNotification(string $title, string $body, $FCM_TOKEN, $image = null)
// {
//     if (!$FCM_TOKEN) return false;
    
//     try {
//         $payload = [
//             'to' => $FCM_TOKEN,
//             'data' => [
//                 'title' => $title,
//                 'body' => $body,
//                 // 'click_action' => 'FLUTTER_NOTIFICATION_CLICK'
//             ],
//             'notification' => [
//                 'title' => $title,
//                 'body' => $body
//             ]
//         ];

//         // Add image to notification if provided
//         if ($image) {
//             $payload['notification']['image'] = $image;
//         }

//         // Create the message with the payload
//         $message = CloudMessage::fromArray($payload);
        
//         return $this->messaging->send($message);
//     } catch (\Exception $e) {
//         return false;
//     }
// }
}
