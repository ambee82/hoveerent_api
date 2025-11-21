<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;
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
}
