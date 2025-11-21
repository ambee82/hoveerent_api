<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        * { 
            font-family: DejaVu Sans, sans-serif; 
            font-size: 13px;
        }
    </style>
    <title>Add-On Subscription Invoice</title>
</head>
<body style="font-family: Arial, sans-serif; margin: 0; padding: 0; color: #333; font-size: 13px;">

<div style="max-width: 800px; margin: 0 auto; padding: 20px; border: 1px solid #eee;" id="printableArea">
    
    <!-- Header -->
    <div style="display: flex; justify-content: space-between; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 20px;">
        <div>
            <h1 style="color: #112E89; margin: 0 0 5px 0; font-size: 20px;">Add-On Subscription Invoice</h1>
            <h2 style="color: #112E89; margin: 0 0 10px 0; font-size: 16px;">#{{ $Invoice->invoice }}</h2>
            <p style="margin: 5px 0; font-size: 13px;"><strong>Date:</strong> {{ \Carbon\Carbon::parse($Invoice->created_at)->format('jS F Y') }}</p>
            @if(strtolower($Invoice->status) == 'paid')
            <p style="margin: 5px 0; font-size: 13px;"><strong>Status:</strong> <span style="color: green;">Paid</span></p>
            @else
            <p style="margin: 5px 0; font-size: 13px;"><strong>Status:</strong> <span style="color: red;">Pending</span></p>
            @endif
        </div>
    </div>

    <!-- Addresses -->
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 13px;">
        <tr>
            <!-- Bill To (Left Side) -->
            <td style="width: 48%; vertical-align: top; padding: 0;">
                <h3 style="margin-bottom: 10px; color: #112E89; font-size: 15px;">Bill To:</h3>
                <p style="margin: 5px 0;">{{ $user->first_name }} {{ $user->last_name }}</p>
                <p style="margin: 5px 0;">{{ $user->address1 }} - {{ $user->city }}</p>
                <p style="margin: 5px 0;">, {{ $user->state }}</p>
                <p style="margin: 5px 0;">{{ $user->country }}</p>
                <p style="margin: 5px 0;">{{ $user->email }}</p>
            </td>
            
            <!-- Spacer Column -->
            <td style="width: 4%;"></td>
            
            <!-- Hovee Address (Right Side) -->
            <td style="width: 48%; vertical-align: top; padding: 0; text-align: right;">
                <h3 style="margin-bottom: 10px; color: #112E89; font-size: 15px;">Hovee:</h3>
                <p style="margin: 5px 0;">12th Gopal St, Vadapalani,</p>
                <p style="margin: 5px 0;">Tamilnadu, Chennai</p>
                <p style="margin: 5px 0;">Chennai, Tamil Nadu 600026.</p>
                <p style="margin: 5px 0;">info@hovee.in</p>
            </td>
        </tr>
    </table>
    

    <!-- Main Invoice Table -->
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 30px; border: 1px solid #ddd; font-size: 13px;">
        <!-- Subscription Details -->
        <thead>
            <tr style="background-color: #f2f2f2;">
                <th colspan="3" style="border: 1px solid #ddd; padding: 10px; text-align: left; color: #112E89; font-size: 14px;">Subscription Details</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="border: 1px solid #ddd; padding: 10px; width: 50%; text-align: left;"><strong>Plan Name:</strong> Plus</td>
                <td style="border: 1px solid #ddd; padding: 10px; width: 50%; text-align: right;"><strong>Expiry Date:</strong> {{ \Carbon\Carbon::parse($Invoice->expiry_date)->format('jS F Y') }}</td>
            </tr>
            
            <!-- Invoice Items Header -->
            <tr style="background-color: #f2f2f2;">
                <th style="border: 1px solid #ddd; padding: 10px; text-align: center; font-size: 13px;">S.no</th>
                <th style="border: 1px solid #ddd; padding: 10px; text-align: left; font-size: 13px;">Description</th>
                <th style="border: 1px solid #ddd; padding: 10px; text-align: right; font-size: 13px;">Price</th>
            </tr>
            
            <!-- Invoice Item -->
            <tr>
                <td style="border: 1px solid #ddd; padding: 10px; text-align: center;">1</td>
                <td style="border: 1px solid #ddd; padding: 10px;">
                    <p style="font-weight: 600; margin-bottom: 5px; margin-top: 0; font-size: 13px;">Plus Add-On Features</p>
                    <div style="color: #777; margin-top: 0; font-size: 12px;">Additional features purchase</div>
                </td>
                <td style="border: 1px solid #ddd; padding: 10px; text-align: right;">&#8377;{{ number_format($Invoice->add_on_price, 2) }}</td>
            </tr>
            
            <!-- Total Amount -->
            <tr style="font-weight: bold;">
                <td colspan="2" style="border: 1px solid #ddd; padding: 10px; text-align: right;">Total Amount</td>
                <td style="border: 1px solid #ddd; padding: 10px; text-align: right;">&#8377;{{ number_format($Invoice->add_on_price, 2) }}</td>
            </tr>
            
            <!-- Features Included -->
            <tr>
                <td colspan="3" style="border: 1px solid #ddd; padding: 10px; color: #112E89; font-weight: bold; font-size: 14px;">Features Included:</td>
            </tr>
            <tr>
                <td colspan="3" style="border: 1px solid #ddd; padding: 10px;">
                    <ul style="margin: 0; padding-left: 20px; font-size: 13px;">
                        @if($Invoice->property_post_limit > 0)
                        <li style="margin-bottom: 5px;">Additional Property Post Limit: {{ $Invoice->property_post_limit }}</li>
                        @endif
                        @if($Invoice->property_verification_limit > 0)
                        <li style="margin-bottom: 5px;">Property Verification Limit: {{ $Invoice->property_verification_limit }}</li>
                        @endif
                        @if($Invoice->property_owner_verification_limit > 0)
                        <li style="margin-bottom: 5px;">Owner Verification Limit: {{ $Invoice->property_owner_verification_limit }}</li>
                        @endif
                    </ul>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- Payment Details -->
    <div style="margin-top: 20px; padding: 15px; background-color: #f8f9fa; border-radius: 5px; border: 1px solid #ddd; font-size: 13px;">
        <h4 style="color: #112E89; margin-top: 0; margin-bottom: 10px; font-size: 14px;">Payment Information</h4>
        <p style="margin: 5px 0;"><strong>Payment ID:</strong> {{ $Invoice->razor_pay_id }}</p>
        <p style="margin: 5px 0;"><strong>Payment Date:</strong> {{ \Carbon\Carbon::parse($Invoice->created_at)->format('jS F Y h:i A') }}</p>
    </div>

    <!-- Footer -->
    <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; text-align: center; font-size: 12px; color: #777;">
        <p style="margin: 5px 0;">Thank you for your business!</p>
        <p style="margin: 5px 0;">For any questions, please contact info@hovee.in</p>
        <p style="margin: 5px 0;">© {{ date('Y') }} Hovee. All rights reserved.</p>
    </div>

</div>

</body>
</html>