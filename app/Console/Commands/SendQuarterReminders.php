<?php
namespace App\Console\Commands;

use App\Models\Rating;
use App\Mail\QuarterReminder;
use App\Http\Controllers\NotificationController;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendQuarterReminders extends Command
{
    protected $signature = 'reminders:send';
    protected $description = 'Send email and push notifications for quarter reminders based on created_at date';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        // Calculate the previous three quarters
        $currentQuarter = ceil(now()->month / 3);
        $currentYear = now()->year;
        $quarters = [
            ['quarter' => ($currentQuarter - 1) <= 0 ? 4 : ($currentQuarter - 1), 'year' => ($currentQuarter - 1) <= 0 ? $currentYear - 1 : $currentYear],
            ['quarter' => ($currentQuarter - 2) <= 0 ? 3 : ($currentQuarter - 2), 'year' => ($currentQuarter - 2) <= 0 ? $currentYear - 1 : $currentYear],
            ['quarter' => ($currentQuarter - 3) <= 0 ? 2 : ($currentQuarter - 3), 'year' => ($currentQuarter - 3) <= 0 ? $currentYear - 1 : $currentYear],
        ];

        // Fetch ratings for roles 1 (tenant) and 2 (owner) where created_at < now and reminder_sent = false
        $ratings = Rating::whereIn('role', [1, 2])
            ->where(function ($query) use ($quarters) {
                foreach ($quarters as $q) {
                    $query->orWhere(function ($subQuery) use ($q) {
                        $subQuery->where('quarter', $q['quarter'])
                                 ->whereYear('created_at', $q['year']);
                    });
                }
            })
            ->where('created_at', '<', now())
            ->where('reminder_sent', 0) // Only fetch ratings that haven't been sent reminders
            ->with(['tenant', 'owner', 'property']) // Eager load tenant, owner, and property
            ->get();

        $notify = new NotificationController();

        foreach ($ratings as $rating) {
            // Determine user based on role
            $user = $rating->role == 1 ? $rating->tenant : $rating->owner;
            $property = $rating->property;

            if (!$user || !$user->email) {
                \Log::warning("No email found for user_id: " . ($rating->role == 1 ? $rating->tenant_id : $rating->owner_id) . " (rating_id: {$rating->id}, role: {$rating->role})");
                continue;
            }

            if (!$property) {
                \Log::warning("No property found for property_id: {$rating->property_id} (rating_id: {$rating->id}, role: {$rating->role})");
                continue;
            }
              $rating->quarter += 1; // Increment quarter for the reminder email
            // Send email
            try {
                Mail::to($user->email)->send(new QuarterReminder($user, $rating->quarter, $property));
                \Log::info("Email sent to {$user->email} for Q-{$rating->quarter} (rating_id: {$rating->id}, role: {$rating->role})");
                
                // Mark reminder as sent
                $rating->update(['reminder_sent' => 1]);
            } catch (\Exception $e) {
                \Log::error("Email failed for {$user->email} (rating_id: {$rating->id}, role: {$rating->role}): {$e->getMessage()}");
                continue; // Skip marking as sent if email fails
            }

            // Send push notification if FCM token exists
            if ($user->fcm_token) {
                try {
                    $title = "Q-{$rating->quarter} Reminder";
                    $message = "Please provide your feedback for Q-{$rating->quarter}.";
                    $token = $user->fcm_token;
                    $image = null; // Adjust if you have an image URL

                    $response = $notify->PushNotification($title, $message, $token, $image);
                    \Log::info("Push notification sent to {$user->fcm_token} for Q-{$rating->quarter} (rating_id: {$rating->id}, role: {$rating->role})");
                } catch (\Exception $e) {
                    \Log::error("Push notification failed for {$user->fcm_token} (rating_id: {$rating->id}, role: {$rating->role}): {$e->getMessage()}");
                }
            }
        }

        $this->info('Quarter reminders processed successfully.');
    }
}