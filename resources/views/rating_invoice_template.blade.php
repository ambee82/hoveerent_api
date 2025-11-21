
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <style>
            * { font-family: 'DejaVu Sans', sans-serif; }
        </style>
    <title>Rating Invoice</title>

</head>
<body style="font-family: Arial, sans-serif; margin: 0; padding: 20px; color: #333;">

    <div style="border: 1px solid #eee; padding: 20px; max-width: 800px; margin: 0 auto;" id="printableArea">
        
        <!-- Header -->
        <div style="display: flex; justify-content: space-between; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 20px;">
            <div>
                <h2 style="color: #112E89; margin: 0 0 5px 0;">Invoice #{{ $Invoice->invoice }}</h2>
                <p style="margin: 5px 0;"><strong>Date:</strong> {{ \Carbon\Carbon::parse($Invoice->created_at)->format('jS F Y') }}</p>
                @if($Invoice->status == 'Paid')
                <p style="margin: 5px 0;"><strong>Status:</strong> <span style="color: green;">Paid</span></p>
                @else
                <p style="margin: 5px 0;"><strong>Status:</strong> <span style="color: red;">Pending</span></p>
                @endif
            </div>
            <!-- <div>
                <img src="{{ public_path('assets/images/hovee-logo/hovee-rent-logo.png') }}" alt="Hovee Logo" style="height: 60px;">
            </div> -->
        </div>

        <!-- Addresses -->
        <div style="display: flex; justify-content: space-between; margin-bottom: 30px;">
            <div style="width: 48%;">
                <h3 style="margin-bottom: 10px; color: #112E89;">Bill To:</h3>
                <p style="margin: 5px 0;">{{ $user->first_name }} {{ $user->last_name }}</p>
                <p style="margin: 5px 0;">{{ $user->address1 }}</p>
                <p style="margin: 5px 0;">{{ $user->city }}, {{ $user->state }}</p>
                <p style="margin: 5px 0;">{{ $user->country }} - {{ $user->pincode }}</p>
                <p style="margin: 5px 0;">{{ $user->email }}</p>
            </div>
            <div style="width: 48%;">
                <h3 style="margin-bottom: 10px; color: #112E89;">Hovee:</h3>
                <p style="margin: 5px 0;">12th Gopal St, Vadapalani,</p>
                <p style="margin: 5px 0;">Tamilnadu, Chennai</p>
                <p style="margin: 5px 0;">Chennai, Tamil Nadu 600026.</p>
                <p style="margin: 5px 0;">info@hovee.in</p>
            </div>
        </div>

        <!-- Invoice Items -->
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 30px;">
            <thead>
                <tr style="background-color: #f2f2f2;">
                    <th style="border: 1px solid #ddd; padding: 8px; text-align: center;">S.no</th>
                    <th style="border: 1px solid #ddd; padding: 8px; text-align: left;">Description</th>
                    <th style="border: 1px solid #ddd; padding: 8px; text-align: right;">Price</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="border: 1px solid #ddd; padding: 8px; text-align: center;">1</td>
                    <td style="border: 1px solid #ddd; padding: 8px;">
                        <p style="font-weight: 600; margin-bottom: 5px; margin-top: 0;">Property Rating Purchase</p>
                        <div style="color: #777; margin-top: 0;">Rating purchase invoice</div>
                    </td>
                    <td style="border: 1px solid #ddd; padding: 8px; text-align: right;"> &#8377;{{ number_format($Invoice->price, 2) }}</td>
                </tr>
                <tr style="font-weight: bold;">
                    <td colspan="2" style="border: 1px solid #ddd; padding: 8px; text-align: right;">Total Amount</td>
                    <td style="border: 1px solid #ddd; padding: 8px; text-align: right;"> &#8377;{{ number_format($Invoice->price, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Footer -->
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; text-align: center; font-size: 12px; color: #777;">
            <p style="margin: 5px 0;">Thank you for your business!</p>
            <p style="margin: 5px 0;">Payment ID: {{ $Invoice->razorpay_id }}</p>
        </div>

    </div>

</body>
</html>