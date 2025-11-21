<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
       <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <style>
            * { font-family: DejaVu Sans, sans-serif; }
        </style>
    <title>Invoice</title>
    <style>
        @page {
            margin: 0;
        }
        body {
            font-family: Arial, sans-serif;
            margin: 1cm;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .table th, .table td {
            border: 1px solid #ddd;
            padding: 8px;
        }
        .text-end {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .font-weight-bold {
            font-weight: bold;
        }
        .fs-18 {
            font-size: 18px;
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .logo {
            text-align: center;
            flex-grow: 1;
        }
        .logo img {
            max-width: 150px;
            height: auto;
        }
        .invoice {
            flex-grow: 1;
        }
        .row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .col-lg-6 {
            width: 48%;
        }
        .col-lg-6.text-end {
            text-align: right;
        }
        .address {
            line-height: 1.5;
        }
        .mt-5 {
            margin-top: 20px;
        }
        .mb-1 {
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="card mb-0 print-container" id="printableArea">
        <div class="card-header">
            <div class="invoice">
                <h3 class="card-title">#{{ $payment->invoice }}</h3>
            </div>
            <div class="logo">
                <!-- Use absolute URL or Laravel's asset() helper -->
                {{-- <img src="http://hoveerent.com/public/logo/hovee_logo.png" alt="logo"> --}}
                {{-- <img src="{{ asset('logo/hovee_logo.png') }}" alt="logo"> --}}
                <h2>hovee</h2>
            </div>
        </div>
        <div class="card-body">
            <div style="width:100%; display:flex; justify-content: spacebetween; " class="row">
                <div class="">
                    <p class="h3">Client: {{ $user->first_name }} {{ $user->last_name }}</p>
                    <address class="address">
                        {{ $user->address1 }}<br>
                        {{ $user->city }}, {{ $user->state }}<br>
                        {{ $user->country }} - {{ $user->pincode }}<br>
                        {{ $user->email }}
                    </address>
                </div>
                <div class="text-end">
                    <p class="h3">Invoice to</p>
                    <address class="address">
                        12th Gopal St, Vadapalani,<br>
                        Tamilnadu, Chennai<br>
                        Chennai, Tamil Nadu 600026.<br>
                        info@hovee.in
                    </address>
                </div>
            </div>
            <div class="text-dark">
                <p class="mb-1 mt-5"><span class="font-weight-semibold">Invoice Date:</span> {{ \Carbon\Carbon::parse($payment->purchase_date)->format('jS F Y') }}</p>
                <p><span class="font-weight-semibold">Expiry Date:</span> {{ \Carbon\Carbon::parse($payment->expiry_date)->format('jS F Y') }}</p>
            </div>
            <div class="table-responsive push">
                <table class="table table-bordered table-hover text-nowrap">
                    <thead>
                        <tr>
                            <th class="text-center">S.no</th>
                            <th>Plan</th>
                            <th class="text-center">Package</th>
                            <th class="text-end">Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="text-center">1</td>
                            <td>
                                <p class="font-w600 mb-1">{{ $payment->name }}</p>
                                <div class="text-muted">{{ $payment->description }}</div>
                            </td>
                            <td class="text-center">
                                @if($payment->duration == 1)
                                    {{ $payment->duration }} 
                                    @if($payment->duration_type == 'monthly')
                                        month
                                    @elseif($payment->duration_type == 'yearly')
                                        year
                                    @endif
                                @else
                                    {{ $payment->duration }} 
                                    @if($payment->duration_type == 'monthly')
                                        months
                                    @elseif($payment->duration_type == 'yearly')
                                        years
                                    @endif
                                @endif
                            </td>
                            <td class="text-end">&#8377;{{ number_format($payment->price, 2) }}</td>
                        </tr>
                        <tr>
                            <td colspan="3" class="font-weight-semibold text-uppercase text-end">Total Amount</td>
                            <td class="font-weight-bold text-end fs-18">&#8377;{{ number_format($payment->price) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>