<?php

namespace App\Console\Commands;

use App\Http\Controllers\NotificationController;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DeactivateProperties extends Command
{
    protected $signature = 'property:deactivate';
    protected $description = 'Send reminders one week before and deactivate properties without tenant verification for 3 months';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        $threeMonthsAgo = Carbon::now()->subMonths(3)->toDateTimeString();
        $oneWeekBeforeThreeMonths = Carbon::now()->subMonths(3)->addWeek()->toDateTimeString();

        // Send reminders for properties approaching 3 months of inactivity
        $propertiesForReminder = DB::table('whowe_properties as p')
            ->select('p.*')
            ->where('p.status', 5)
            ->where('p.is_active', 2)
            ->whereNotExists(function ($query) use ($oneWeekBeforeThreeMonths) {
                $query->select(DB::raw(1))
                    ->from('whowe_verification_tenant_information as v')
                    ->whereRaw('v.property_id = p.id')
                    ->where('v.created_at', '>=', $oneWeekBeforeThreeMonths);
            })
            ->get();

        foreach ($propertiesForReminder as $property) {
            $owner = DB::table('whowe_users')
                ->where('id', $property->user_id)
                ->first();

            // Send reminder email
            if ($owner && $owner->email) {
                Mail::send('emails.property_deactivation_reminder', [
                    'user' => (object) $owner,
                    'property' => (object) $property,
                ], function ($message) use ($owner) {
                    $message->to($owner->email)
                        ->subject('Reminder: Your Property Faces Deactivation in One Week');
                });
            }

            // Send reminder push notification
            if ($owner) {
                $notificationController = new NotificationController();
                $notificationController->PushNotification(
                    'Property Deactivation Reminder',
                    "Your property '{$property->property_name}' will be deactivated in one week due to no tenant verification activity.",
                    $owner->fcm_token,
                     null
                );
            }
        }

        // Deactivate properties with no verification for 3 months
        $propertiesForDeactivation = DB::table('whowe_properties as p')
            ->select('p.*')
            ->where('p.status', 5)
            ->where('p.is_active', 2)
            ->whereNotExists(function ($query) use ($threeMonthsAgo) {
                $query->select(DB::raw(1))
                    ->from('whowe_verification_tenant_information as v')
                    ->whereRaw('v.property_id = p.id')
                    ->where('v.created_at', '>=', $threeMonthsAgo);
            })
            ->get();

        foreach ($propertiesForDeactivation as $property) {
            $owner = DB::table('whowe_users')
                ->where('id', $property->user_id)
                ->first();

            // Deactivate property
            DB::table('whowe_properties')
                ->where('id', $property->id)
                ->update([
                    'status' => 3,
                    'is_active' => 0,
                    'is_blocked' => 1,
                    'updated_at' => Carbon::now(),
                ]);

            // Send deactivation email
            if ($owner && $owner->email) {
                Mail::send('emails.property_deactivation', [
                    'user' => (object) $owner,
                    'property' => (object) $property,
                ], function ($message) use ($owner) {
                    $message->to($owner->email)
                        ->subject('Property Deactivation Notice - No Activity for 3 Months');
                });
            }

            // Send deactivation push notification
            if ($owner) {
                $notificationController = new NotificationController();
                $notificationController->sendPushNotification(
                    $owner->id,
                    'Property Deactivation',
                    "Your property '{$property->property_name}' has been deactivated due to no tenant verification activity for 3 months."
                );
            }
        }

        $this->info("Processed " . $propertiesForReminder->count() . " reminders and " . $propertiesForDeactivation->count() . " deactivations successfully.");
    }
}