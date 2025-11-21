<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;
use App\Models\Subscriptionplan;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function subscriptions(Request $request)
    {
        try {
            // Fetch all payment records for the authenticated user
            $payments = DB::table('whowe_subscription_plans')->get();

            // Return all data as a JSON response
            return response()->json([
                'success' => true,
                'message' => 'All payments fetched successfully.',
                'data' => $payments
            ], 200);
        } catch (\Exception $e) {
            // Handle any errors
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while fetching payments.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

//     $join->on(DB::raw('BINARY payment_method.name'), '=', DB::raw('BINARY whowe_subscription_plans.name'))
//     ->on(DB::raw('BINARY payment_method.duration_type'), '=', DB::raw('BINARY whowe_subscription_plans.duration_type'))
//     ->on(DB::raw('BINARY payment_method.duration'), '=', DB::raw('BINARY whowe_subscription_plans.duration'));
// })

private function extractTextFromHtml($html)
{
    if (empty($html)) {
        return [];
    }

    $dom = new \DOMDocument();
    @$dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));

    $features = [];
    $items = $dom->getElementsByTagName('li');

    foreach ($items as $item) {
        $text = $item->textContent;
        
        // Normalize encoding to remove broken emoji characters like �
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        $text = preg_replace('/[\x{FFFD}]/u', '', $text); // Remove '�'

        // Remove common emoji (if still there) — customize if needed
        $text = preg_replace('/[✅❌]/u', '', $text);

        // Remove &nbsp; and trim whitespace
        $text = str_replace('&nbsp;', '', $text);
        $text = trim($text);
        
        if (!empty($text)) {
            $features[] = $text;
        }
    }

    return $features;
}

public function subscriptionPlansStatus()
{
    $userId = Auth::id();
    $userRole = $userId ? DB::table('whowe_users')->where('id', $userId)->value('role') : null;
    $roleText = ($userRole == 1) ? 'owner' : 'tenant';

    // Fetch all active plans
    $plans = DB::table('whowe_subscription_plans')
        ->where('is_active', 1)
        ->select([
            'id',
            'name',
            'description',
            'price',
            'image',
            'color_code',
            'duration',
            'duration_type',
            'is_active',
            'features',
            'tenant_features'
        ])
        ->orderBy('price', 'asc')
        ->get();

    // Process plans with features and images
    $processedPlans = $plans->map(function ($plan) use ($userRole) {
        // Determine which features content to use based on role
        $featuresContent = ($userRole == 1) ? $plan->features : $plan->tenant_features;
        
        // Extract features from HTML
        $features = $this->extractTextFromHtml($featuresContent ?? '');
        
        // Remove duplicates while preserving order
        $features = array_unique($features);
        
        // Process features with images
        $featureImages = [];
        foreach ($features as $feature) {
            $text = is_array($feature) ? ($feature['text'] ?? '') : $feature;
            $trimmed = trim($text);
            
            // Skip empty or whitespace-only text
            if (empty($trimmed) || preg_match('/^\s*$/', $trimmed)) {
                continue;
            }

            $lowerText = strtolower($trimmed);

            // Set image to empty string for "Add-ons" (case-insensitive)
            if (preg_match('/^add-ons\s*:/i', $trimmed)) {
                $image = '';
            } else {
                // Default to positive (ok.jpg)
                $image = url('sub-images/ok.jpg');
                
                // Negative indicators
                $negativeKeywords = ['no', 'not', 'limited', 'standard'];
               
                foreach ($negativeKeywords as $keyword) {
                    if (str_starts_with($lowerText, $keyword.' ') || 
                        str_contains(' '.$lowerText.' ', ' '.$keyword.' ')) {
                        $image = url('sub-images/no.jpg');
                        break;
                    }
                }

                // Positive patterns
                $positivePatterns = [
                    '/^all .* features$/i',
                    '/^plan valid for/i',
                    '/Basic /i',
                    '/early access/i',
                    '/personalized/i',
                    '/direct chat/i',
                    '/bookmark/i'
                ];
                
                foreach ($positivePatterns as $pattern) {
                    if (preg_match($pattern, $trimmed)) {
                        $image = url('sub-images/ok.jpg');
                        break;
                    }
                }
            }

            // Fix incomplete text (e.g., "Posting P" to "Posting")
            if (str_ends_with($trimmed, ' P')) {
                $trimmed = rtrim($trimmed, ' P');
            }

            $featureImages[] = [
                'image' => $image,
                'text' => $trimmed
            ];
        }

        return [
            'id' => $plan->id,
            'name' => $plan->name,
            'description' => $plan->description,
            'price' => $plan->price,
            'image' => $plan->image,
            'color_code' => $plan->color_code,
            'duration' => $plan->duration,
            'duration_type' => $plan->duration_type,
            'is_active' => $plan->is_active,
            'features' => [],
            'feature_image' => $featureImages,
            'disabled' => false // Will be updated later
        ];
    });

    // Handle purchased plans logic for authenticated users
    if ($userId) {
        $purchasedPlans = DB::table('payment_method')
            ->join('whowe_subscription_plans', function ($join) {
                $join->on(DB::raw('BINARY payment_method.name'), '=', DB::raw('BINARY whowe_subscription_plans.name'))
                    ->on(DB::raw('BINARY payment_method.duration_type'), '=', DB::raw('BINARY whowe_subscription_plans.duration_type'))
                    ->on(DB::raw('BINARY payment_method.duration'), '=', DB::raw('BINARY whowe_subscription_plans.duration'));
            })
            ->where('payment_method.user_id', $userId)
            ->where('payment_method.status', 'Paid')
            ->where('payment_method.role', $roleText)
            ->select(
                'payment_method.name',
                'payment_method.duration_type',
                'payment_method.purchase_date',
                'payment_method.active',
                'payment_method.duration',
                'whowe_subscription_plans.id as plan_id',
                'whowe_subscription_plans.price as plan_price'
            )
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->name . '|' . $item->duration_type => [
                    'purchase_date' => $item->purchase_date,
                    'duration_type' => $item->duration_type,
                    'active' => $item->active,
                    'duration' => $item->duration,
                    'plan_id' => $item->plan_id,
                    'plan_price' => $item->plan_price,
                ]];
            });

        // Add default plan if no purchased plans
        if ($purchasedPlans->isEmpty()) {
            $defaultPlan = DB::table('whowe_subscription_plans')->where('price', 0)->first();
            if ($defaultPlan) {
                $purchasedPlans[$defaultPlan->name . '|' . $defaultPlan->duration_type] = [
                    'purchase_date' => now()->toDateString(),
                    'duration_type' => $defaultPlan->duration_type,
                    'active' => 1,
                    'duration' => 1,
                    'plan_id' => $defaultPlan->id,
                    'plan_price' => $defaultPlan->price,
                ];
            }
        }

        // Determine highest-priority active plan
        $highestPriorityPlan = collect($purchasedPlans)->firstWhere('active', 1);

        // Update disabled status for each plan
        $processedPlans = $processedPlans->map(function ($plan) use ($highestPriorityPlan) {
            if (!$highestPriorityPlan) {
                $plan['disabled'] = false;
                return $plan;
            }

            $currentDurationType = $highestPriorityPlan['duration_type'];
            $currentDuration = $highestPriorityPlan['duration'];

            if ($currentDurationType === 'yearly') {
                $plan['disabled'] = $plan['duration_type'] === 'monthly' || 
                                  ($plan['duration_type'] === 'yearly' && $plan['duration'] < $currentDuration);
            } elseif ($currentDurationType === 'monthly') {
                $plan['disabled'] = $plan['duration_type'] === 'monthly' && $plan['duration'] < $currentDuration;
            }

            return $plan;
        });
    }

    return response()->json([
        'plans' => $processedPlans,
    ]);
}
}