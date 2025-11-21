<?php

namespace App\Console\Commands;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Console\Command;
use App\Models\{
    WhoweProperty,
    WhoweEnrollment,
    Verification,
    WhoweUser,
    WhoweNotification,
    PushNotification
};
use App\Http\Controllers\NotificationController;

class CustomTask extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    // protected $signature = 'app:custom-task';
    protected $signature = 'custom:task';

    /**
     * The console command description.
     *
     * @var string
     */
    // protected $description = 'Command description';
    protected $description = 'Update status of properties based on end date';

    /**
     * Execute the console command.
     */

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        try {
            // Retrieve enrollments with end_date greater than today's date
            $enrollments = WhoweEnrollment::where('end_date', '<', date('Y-m-d'))->whereNotIn('status', [4, 5,6])->get();

            // Iterate over each enrollment
            foreach ($enrollments as $enrollment) {
                // Update the property status based on the property_id from the enrollment
                WhoweProperty::where('id', $enrollment->property_id)->update([
                    'status' => 5,
                    'is_active' => 2,
                ]);
                WhoweEnrollment::where('id', $enrollment->id)->update([
                    'status' => 6,
                ]);
                Verification::where('id', $enrollment->verification_id)->update([
                    'status' => 5,
                ]);
                
                    $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();
                    $tenantname = WhoweUser::where('id', $enrollment->owner_id)->first();
                    $notification = WhoweNotification::create([
                        'tenant_id' => $enrollment->tenant_id, // Assign the tenant's ID
                        'owner_id' => $enrollment->owner_id, // Assign the owner's ID
                        'message' => "Your enrollment for {$PropertyType->property_name} has been finished.",
                        'title' => 'Enrollment Confirmation',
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
                    $title = 'Enrollment Confirmation';
                    $body = "Your enrollment for {$PropertyType->property_name} has been finished.";
                    // $image = $propertyImage->file_path;
                    $image = null;
                    if ($tenantname->platform == "ANDROID") {
                        $notify = new NotificationController();
                        $response = $notify->PushNotification($title, $body, $token, $image);

                        $messageId = $response['name'] ?? 0;

                        $acceptNotification = PushNotification::create([
                            'user_id' => $enrollment->owner_id, // Assign the owner's ID
                            'property_id' => $enrollment->property_id,
                            'title' => $title,
                            'body' => $body,
                            'message_id' => $messageId,
                            'role' => 'Enrollment Confirmation',
                        ]);
                    }
               
                    $PropertyType = WhoweProperty::where('id', $enrollment->property_id)->first();
                    $tenantname = WhoweUser::where('id', $enrollment->tenant_id)->first();
                    $notification = WhoweNotification::create([
                        'tenant_id' => $enrollment->tenant_id, // Assign the tenant's ID
                        'owner_id' => $enrollment->owner_id, // Assign the owner's ID
                        'message' => "Your enrollment for {$PropertyType->property_name} has been finished.",
                        'title' => 'Enrollment Confirmation',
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
                    $title = 'Enrollment Confirmation';
                    $body = "Your enrollment for {$PropertyType->property_name} has been finished.";
                    // $image = $propertyImage->file_path;
                    $image = null;
                    if ($tenantname->platform == "ANDROID") {
                        $notify = new NotificationController();
                        $response = $notify->PushNotification($title, $body, $token, $image);

                        $messageId = $response['name'] ?? 0;

                        $acceptNotification = PushNotification::create([
                            'user_id' => $enrollment->tenant_id, // Assign the owner's ID
                            'property_id' => $enrollment->property_id,
                            'title' => $title,
                            'body' => $body,
                            'message_id' => $messageId,
                            'role' => 'Enrollment Confirmation',
                        ]);
                    }
                
            }
            Log::channel('cron')->info("Successfully updated properties with PropertyId:{$enrollment->property_id}");
        } catch (\Exception $e) {
            Log::channel('cron')->error('Error: ' . $e->getMessage());
        }
    }
}
