<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>PG Payment Invoice</title>
    <link rel="preload" href="{{ asset('logo/hovee_logo.png') }}" as="image">
    <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon" />
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('favicon.ico') }}" />
    <link rel="icon" href="{{ asset('assets/images/hoveelogo.png') }}" type="image/x-icon" />
</head>

<body>
    <style>
        thead th {
            text-transform: none !important;
        }
        .room-limits {
            margin-top: 20px;
            border-top: 1px solid #eee;
            padding-top: 15px;
        }
        .room-limit-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
    </style>
    
    {{-- @include('header') --}}
    
    <section>
        <div style="padding:10px; background: #5a75cc;" class="text-center text-white">
        </div>
    </section>

    <section class="sptb invoice">
        <h1 style="color: #112E89; padding:10px" class="text-center">PG Payment Invoice</h1>
        <div class="container">
            @if($Invoice && $user)
            <div class="card mb-0 print-container" id="printableArea">
                <div class="card-header" style="display: flex; justify-content:space-between">
                    <div class="invoice">
                        <h3 class="card-title">#{{ $Invoice->invoice }}</h3>
                    </div>
                    <div class="logo">
                        <img src="{{asset('assets/images/hovee-logo/hovee-rent-logo.png')}}" alt="logo" loading="lazy">
                    </div>
                </div>

                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6">
                            <p class="h3">Client: {{ $user->first_name }} {{ $user->last_name }}</p>
                            <address>
                                {{ $user->address1 }}, {{ $user->address2 }},<br>
                                {{ $user->city }}, {{ $user->state }} - {{ $user->pincode }}<br>
                            </address>
                            <p><strong>Email:</strong> {{ $user->email }}</p>
                            <p><strong>Phone:</strong> {{ $user->mobile }}</p>
                        </div>
                        <div class="col-lg-6 text-end">
                            <p class="h3">Invoice to</p>
                            <address>
                                12, Gopal St, Vadapalani,<br>
                                Chennai, Tamil Nadu 600026.<br>
                            </address>
                            <p><strong>Email:</strong> info@hovee.in</p>
                            <p><strong>Phone:</strong> +91 1234567890</p>
                        </div>
                    </div>
                    <div class="text-dark">
                        <p class="mb-1 mt-5"><span class="font-weight-semibold">Invoice Date:</span> {{ \Carbon\Carbon::parse($Invoice->created_at)->format('jS F Y') }}</p>
                        <p><span class="font-weight-semibold">Payment Status:</span> 
                            @if($Invoice->status == 'Paid')
                            <span class="text-success">Paid</span>
                            @else
                            <span class="text-danger">Failed</span>
                            @endif
                        </p>
                        @if($Invoice->razorpay_id)
                        <p><span class="font-weight-semibold">Transaction ID:</span> {{ $Invoice->razorpay_id }}</p>
                        @endif
                    </div>
                    <div class="table-responsive push">
                        <table class="table table-bordered table-hover text-nowrap">
                            <thead>
                                <tr>
                                    <th class="text-center">S.no</th>
                                    <th>Description</th>
                                    <th class="text-end">Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="text-center">1</td>
                                    <td>
                                        <p class="font-w600 mb-1">PG Service Payment</p>
                                        <div class="text-muted">Payment for PG management services</div>
                                    </td>
                                    <td class="text-end">₹{{ number_format($Invoice->price, 2) }}</td>
                                </tr>
                                
                                @if($Invoice->single_room_limit > 0 || $Invoice->double_room_limit > 0 || $Invoice->triple_room_limit > 0)
                                <tr>
                                    <td class="text-center">2</td>
                                    <td>
                                        <p class="font-w600 mb-1">Room Limit Add-ons</p>
                                        <div class="room-limits">
                                            @if($Invoice->single_room_limit > 0)
                                            <div class="room-limit-item">
                                                <span>Single Room Limit:</span>
                                                <span>{{ $Invoice->single_room_limit }}</span>
                                            </div>
                                            @endif
                                            @if($Invoice->double_room_limit > 0)
                                            <div class="room-limit-item">
                                                <span>Double Room Limit:</span>
                                                <span>{{ $Invoice->double_room_limit }}</span>
                                            </div>
                                            @endif
                                            @if($Invoice->triple_room_limit > 0)
                                            <div class="room-limit-item">
                                                <span>Triple Room Limit:</span>
                                                <span>{{ $Invoice->triple_room_limit }}</span>
                                            </div>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-end">-</td>
                                </tr>
                                @endif
                                
                                <tr style="border:1px solid #eeeeee;">
                                    <td style="" colspan="2" class="font-weight-semibold text-uppercase text-end" style="text-transform: none !important;"></td>
                                    <td style="border:none;display: flex; gap: 40px; justify-content:end; width: 100%; float: right; padding-left: 3rem; align-items: center;" class="font-weight-bold text-end fs-18">
                                        <p>Total Amount</p>
                                        <p>₹{{ number_format($Invoice->price, 2) }}</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-4">
                        <p><strong>Notes:</strong></p>
                        <ul>
                            <li>This is a system generated invoice and doesn't require signature</li>
                            <li>Please keep this invoice for your records</li>
                            <li>For any queries, contact support@hovee.in</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div style="width: 100%;display: flex; justify-content:end; pdding:10px">
                <a class="btn btn-secondary me-3" href="{{ url()->previous() }}">Back</a>
                <button style=" " type="button" class="btn btn-info" onclick="printDiv('printableArea')">
                    <i class="icon icon-printer"></i> Print Invoice
                </button>
            </div>
            @else
            <p>No payment details available.</p>
            @endif
        </div>
    </section>

    <script>
        function printDiv(divId) {
            const printContents = document.getElementById(divId).innerHTML;

            const iframe = document.createElement('iframe');
            iframe.style.position = 'absolute';
            iframe.style.top = '-1000px';
            iframe.style.left = '-1000px';
            document.body.appendChild(iframe);

            const doc = iframe.contentWindow.document;
            doc.open();
            doc.write(`
        <html>
            <head>
                <title>PG Payment Invoice</title>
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
                    }
                    .table th, .table td {
                        border: 1px solid #ddd;
                        padding: 8px;
                    }
                    .text-end {
                        text-align: end;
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
                    .text-success {
                        color: green;
                    }
                    .text-danger {
                        color: red;
                    }
                    .room-limits {
                        margin-top: 20px;
                        border-top: 1px solid #eee;
                        padding-top: 15px;
                    }
                    .room-limit-item {
                        display: flex;
                        justify-content: space-between;
                        margin-bottom: 5px;
                    }
                </style>
            </head>
            <body>
                ${printContents}
            </body>
        </html>
    `);
            doc.close();

            iframe.contentWindow.focus();
            iframe.contentWindow.print();

            document.body.removeChild(iframe);
        }
    </script>

    {{-- @include('footer') --}}
</body>

</html>