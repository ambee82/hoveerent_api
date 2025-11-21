<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AddOnController extends Controller
{

    public function planAddOn()
    {
        $user = Auth::user();
        $role = ($user->role == 1) ? 'Owner' : 'Tenant';
        $userPayments = DB::table('payment_method')
            ->where('user_id', $user->id)
            ->where('role', $role)
            ->where('active', 1)
            ->first();
    
        if (!$userPayments) {
            return response()->json([
                'success' => false,
                'message' => 'Please subscribe to a plan before accessing add-ons.'
            ], 400);
        }
    
        $userSubscriptionPlans = DB::table('whowe_subscription_plans')
            ->where('id', $userPayments->plan_id)
            ->first();
    
        if (!$userSubscriptionPlans) {
            return response()->json([
                'success' => false,
                'message' => 'Please subscribe to a plan before accessing add-ons.'
            ], 400);
        }
    
        // Fetch add-on history from the database
    $addOnHistory = DB::table('whowe_subscription_add_on')
    ->where('user_id', $user->id)
    ->where('role', $user->role)
    ->get();

        // Modify the response based on the user's role
        $filteredAddOnHistory = $addOnHistory->map(function ($item) use ($user) {
            // Remove fields based on the user's role
            if ($user->role == 1) {
                // For role 1, remove 'property_verification_limit'
                unset($item->property_verification_limit);
            } elseif ($user->role == 2) {
                // For role 2, remove 'property_post_limit'
                unset($item->property_post_limit);
            }
            return $item;
        });
    
        return response()->json([
            'success' => true,
            'userSubscriptionPlans' => [
               'id' => $userSubscriptionPlans->id,
               'name' => $userSubscriptionPlans->name,
               'description' => $userSubscriptionPlans->description,
               'add_on_verification_limit_price' => $userSubscriptionPlans->add_on_verification_limit_price,
               'add_on__post_price' => $userSubscriptionPlans->add_on_post_limit_price,
               'property_verification_limit' => $userSubscriptionPlans->property_verification_limit,
               'property_post_limit' => $userSubscriptionPlans->property_post_limit
            ],
            'userPayments' => $userPayments,
            'user' => [
                'id' => $user->id,
                'role' => $user->role,
            ],
            'addOnHistory' => $filteredAddOnHistory
           ], 200);
    }


    public function storeRazorpayPayment(Request $request)
    {
        try {
            // Validate the request data
            $request->validate([
                'razorpay_payment_id' => 'required|string',
                'plan_id' => 'required|integer',
                'add_on_price' => 'required|numeric',
                'property_post_limit' => 'nullable|integer',
                'property_verification_limit' => 'nullable|integer',
            ]);
    
            $user = Auth::user();

            // Generate a unique invoice number
            $invoiceBase = 'INV-' . date('Ymd') . '-' . str_pad($user->id, 3, '0', STR_PAD_LEFT);
            $counter = 0;
            do {
                $invoiceNumber = $counter === 0 ? $invoiceBase : $invoiceBase . '-' . $counter;
                $existingInvoice = DB::table('whowe_subscription_add_on')->where('invoice', $invoiceNumber)->first();
                $counter++;
            } while ($existingInvoice);

            // Assuming the payment is successful if the Razorpay payment ID is present
            $paymentStatus = $request->input('razorpay_payment_id') ? 'paid' : 'not paid';

    
            // Insert data into the database
            DB::table('whowe_subscription_add_on')->insert([
                'user_id' => $user->id,
                'invoice' => $invoiceNumber, // Add the generated unique invoice number
                'status'  => $paymentStatus, // Set the payment status
                'plan_id' => $request->input('plan_id'),
                'role' => $user->role,
                'add_on_price' => $request->input('add_on_price'),
                'razor_pay_id' => $request->input('razorpay_payment_id'),
                'property_post_limit' => $request->input('property_post_limit'),
                'property_verification_limit' => $request->input('property_verification_limit'),
                'created_at' => now(),
            ]);
    
            // Return a success response
            return response()->json([
                'success' => true,
                'message' => 'Payment successful!'
            ], 200);
    
        } catch (\Exception $e) {
            // Log the error and return a failure response
            \Log::error('Error storing Razorpay payment: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while processing your payment.'
            ], 500);
        }
    }

}
