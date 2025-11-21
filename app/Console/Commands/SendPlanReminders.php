<?php

namespace App\Console\Commands;

use App\Http\Controllers\NotificationController;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Mail\SubscriptionReminder;
use App\Mail\SubscriptionExpired;

class SendPlanReminders extends Command
{
    protected $signature = 'plan:send-reminders';
    protected $description = 'Send email and push notifications for subscription reminders (1 month, 1 week) and expirations';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        // Get payments due for one-month reminder (30-31 days from now)
        $monthReminderPayments = DB::table('payment_method')
            ->where('status', 'Paid')
            ->where('active', 1)
            ->where('reminder_sent', 0)
            ->whereBetween(DB::raw('DATE(expiry_date)'), [
                Carbon::today()->addDays(30)->toDateString(),
                Carbon::today()->addDays(31)->toDateString()
            ])
            ->get();

        // Get payments due for one-week reminder (7-8 days from now)
        $weekReminderPayments = DB::table('payment_method')
            ->where('status', 'Paid')
            ->where('active', 1)
            ->where('reminder_sent', 0)
            ->whereBetween(DB::raw('DATE(expiry_date)'), [
                Carbon::today()->addDays(7)->toDateString(),
                Carbon::today()->addDays(8)->toDateString()
            ])
            ->get();

        // Get expired payments
        $expiredPayments = DB::table('payment_method')
            ->where('status', 'Paid')
            ->where('active', 1)
            ->where('expiry_date', '<', Carbon::now())
            ->get();

        $notify = new NotificationController();

        // Process one-month reminders
        if ($monthReminderPayments->isNotEmpty()) {
            foreach ($monthReminderPayments as $payment) {
                try {
                    $this->info("Processing one-month reminder for payment ID: {$payment->id}");
                    $user = DB::table('whowe_users')
                        ->where('id', $payment->user_id)
                        ->first();

                    if (!$user) {
                        $this->error("User not found for payment ID: {$payment->id}");
                        continue;
                    }

                    $this->info("User found: {$user->email}");
                    $subscription = DB::table('whowe_subscription_plans')
                        ->where('id', $payment->plan_id)
                        ->where('is_active', 1)
                        ->first();

                    if (!$subscription) {
                        $this->error("Active subscription plan not found for payment ID: {$payment->id}");
                        continue;
                    }

                    $emailData = [
                        'user_name' => $user->first_name ?? 'User',
                        'plan_name' => $payment->name,
                        'expiry_date' => Carbon::parse($payment->expiry_date)->format('d M Y'),
                        'days_remaining' => Carbon::now()->diffInDays($payment->expiry_date),
                        'plan_description' => $subscription->description,
                        'plan_price' => $payment->price,
                        'reminder_type' => 'One Month',
                    ];

                    Mail::to($user->email)->send(new SubscriptionReminder($emailData));

                    $notify->PushNotification(
                        $user->id,
                        'Subscription Reminder',
                        "Your {$payment->name} plan will expire in one month on {$emailData['expiry_date']}",
                        $user->fcm_token,
                        null
                    );

                    DB::table('payment_method')
                        ->where('id', $payment->id)
                        ->update(['reminder_sent' => 1]);

                    $this->info("One-month reminder sent to {$user->email} for plan {$payment->name}");

                } catch (\Exception $e) {
                    $this->error("Error processing one-month reminder for payment ID {$payment->id}: {$e->getMessage()}");
                    continue;
                }
            }
        } else {
            $this->info('No subscriptions due for one-month reminders.');
        }

        // Process one-week reminders
        if ($weekReminderPayments->isNotEmpty()) {
            foreach ($weekReminderPayments as $payment) {
                try {
                    $this->info("Processing one-week reminder for payment ID: {$payment->id}");
                    $user = DB::table('whowe_users')
                        ->where('id', $payment->user_id)
                        ->first();

                    if (!$user) {
                        $this->error("User not found for payment ID: {$payment->id}");
                        continue;
                    }

                    $this->info("User found: {$user->email}");
                    $subscription = DB::table('whowe_subscription_plans')
                        ->where('id', $payment->plan_id)
                        ->where('is_active', 1)
                        ->first();

                    if (!$subscription) {
                        $this->error("Active subscription plan not found for payment ID {$payment->id}");
                        continue;
                    }

                    $emailData = [
                        'user_name' => $user->first_name ?? 'User',
                        'plan_name' => $payment->name,
                        'expiry_date' => Carbon::parse($payment->expiry_date)->format('d M Y'),
                        'days_remaining' => Carbon::now()->diffInDays($payment->expiry_date),
                        'plan_description' => $subscription->description,
                        'plan_price' => $payment->price,
                        'reminder_type' => 'One Week',
                    ];

                    Mail::to($user->email)->send(new SubscriptionReminder($emailData));

                    $notify->PushNotification(
                        $user->id,
                        'Subscription Reminder',
                        "Your {$payment->name} plan will expire in one week on {$emailData['expiry_date']}",
                        $user->fcm_token,
                        null
                    );

                    DB::table('payment_method')
                        ->where('id', $payment->id)
                        ->update(['reminder_sent' => 1]);

                    $this->info("One-week reminder sent to {$user->email} for plan {$payment->name}");

                } catch (\Exception $e) {
                    $this->error("Error processing one-week reminder for payment ID {$payment->id}: {$e->getMessage()}");
                    continue;
                }
            }
        } else {
            $this->info('No subscriptions due for one-week reminders.');
        }

        // Process expired subscriptions
        if ($expiredPayments->isNotEmpty()) {
            foreach ($expiredPayments as $payment) {
                try {
                    $user = DB::table('whowe_users')
                        ->where('id', $payment->user_id)
                        ->first();

                    if (!$user) {
                        $this->error("User not found for expired payment ID: {$payment->id}");
                        continue;
                    }

                    $subscription = DB::table('whowe_subscription_plans')
                        ->where('id', $payment->plan_id)
                        ->first();

                    if (!$subscription) {
                        $this->error("Subscription plan not found for expired payment ID: {$payment->id}");
                        continue;
                    }

                    $emailData = [
                        'user_name' => $user->first_name ?? 'User',
                        'plan_name' => $payment->name,
                        'expiry_date' => Carbon::parse($payment->expiry_date)->format('d M Y'),
                        'plan_description' => $subscription->description,
                        'plan_price' => $payment->price,
                    ];

                    Mail::to($user->email)->send(new SubscriptionExpired($emailData));

                    $notify->PushNotification(
                        $user->id,
                        'Subscription Expired',
                        "Your {$payment->name} plan has expired on {$emailData['expiry_date']}",
                        $user->fcm_token,
                        null
                    );

                    DB::table('payment_method')
                        ->where('id', $payment->id)
                        ->update(['active' => 0]);

                    $this->info("Expiration notice sent to {$user->email} for plan {$payment->name}");

                } catch (\Exception $e) {
                    $this->error("Error processing expiration notice for payment ID {$payment->id}: {$e->getMessage()}");
                    continue;
                }
            }
        } else {
            $this->info('No subscriptions expired.');
        }

        $this->info('Subscription reminder and expiration process completed.');
    }
}