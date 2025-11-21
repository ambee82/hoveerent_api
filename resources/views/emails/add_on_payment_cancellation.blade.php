<!doctype html>
<html lang="en-US">
<head>
    <meta content="text/html; charset=utf-8" http-equiv="Content-Type" />
    <title>Payment Cancellation</title>
    <meta name="description" content="Payment Cancellation Confirmation">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" integrity="sha512-Evv84Mr4kqVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <style>
        a:hover {
            text-decoration: underline !important;
        }
        body {
            font-family: 'Open Sans', sans-serif;
            background-color: #f2f3f8;
            margin: 0;
        }
        table {
            max-width: 670px;
            margin: 0 auto;
            background-color: white;
        }
    </style>
</head>
<body marginheight="0" topmargin="0" marginwidth="0" leftmargin="0">
    <table width="100%" cellspacing="0" cellpadding="0" bgcolor="#f2f3f8">
        <tr>
            <td align="center">
                <table width="670" cellspacing="0" cellpadding="0" align="center">
                    <!-- Spacer -->
                    <tr>
                        <td style="height: 80px;">&nbsp;</td>
                    </tr>

                    <!-- Header -->
                    <tr>
                        <td style="background: #f7f7f7; padding: 20px;">
                            <a href="https://hoveerent.com/" style="text-decoration: none;">
                                <img src="https://hoveerent.com/public/email_images/hovee_rent_logo_250px_width.png" alt="Hovee Rent Logo" width="250">
                            </a>
                            <span style="float: right; color: black; margin-top: 17px;">
                                <a style="color: black; text-decoration: none; padding: 3px;" href="https://hoveerent.com/download">Download Our App &nbsp;
                                    <img src="https://hoveerent.com/public/email_images/google-play-brands.png" alt="Google Play" width="20">&nbsp;&nbsp;
                                    <img src="https://hoveerent.com/public/email_images/apple-brands.png" alt="Apple App Store" width="20">
                                </a>
                            </span>
                        </td>
                    </tr>

                    <!-- Card -->
                    <tr>
                        <td>
                            <table width="100%" cellspacing="0" cellpadding="0" style="background: white; border-radius: 8px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); padding: 0 40px;">
                                <!-- Heading -->
                                <tr>
                                    <td style="padding: 40px 15px 0 8px;">
                                        <p style="font-family: 'Rubik', sans-serif;">Hello {{ $userData->first_name }},</p>
                                        <h1 style="color: #1e1e2d; text-align: center; font-weight: 500; margin: 0; font-size: 28px; font-family: 'Rubik', sans-serif;">
                                             Unfortunately, your payment for the Tenancy Request Add-On was not completed.
                                        </h1>
                                    </td>
                                </tr>

                                <!-- Details Table -->
                                <tr>
                                    <td style="padding: 20px 0;">
                                        <table width="100%" cellpadding="0" cellspacing="0" style="width: 100%; border: 1px solid #e0e0e0; border-radius: 4px;">
                                            <tbody>
                                                <tr>
                                                    <td style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                        Tenancy Requests Added:
                                                    </td>
                                                    <td style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                        {{ $verificationLimit }}
                                                    </td>
                                                </tr>
                                                @if(auth()->user()->role == 1)
                                                <tr>
                                                    <td style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                        Property Live Limit:
                                                    </td>
                                                    <td style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                        {{ $postLimit }}
                                                    </td>
                                                </tr>
                                                @endif
                                                <tr>
                                                    <td style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                        Price:
                                                    </td>
                                                    <td style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                        ₹{{ $paymentData->add_on_price }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                        Status:
                                                    </td>
                                                    <td style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                        {{ $paymentData->status }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                        Cancellation Date:
                                                    </td>
                                                    <td style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                        {{ $paymentData->created_at }}
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding: 0 8px; font-size: 14px;">
                                        <p style="font-family: 'Rubik', sans-serif; margin-top: 8px;">Please try again or contact our support team if you need assistance.</p>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 0 8px; font-size: 14px;">
                                        <p style="font-family: 'Rubik', sans-serif; margin-top: 8px;">
                                            For assistance: <a href="mailto:support@hoveerent.com" style="color: #1e90ff; text-decoration: none;">support@hoveerent.com</a>.
                                        </p>
                                    </td>
                                </tr>

                                <!-- Spacer -->
                                <tr>
                                    <td style="padding-bottom: 30px; padding-top: 20px; padding-left: 8px;">
                                        <p style="width: 50%; font-family: 'Rubik', sans-serif; margin: 0; font-size: 13px;">
                                            Thank you for choosing hovee Rent,<br><br>The hovee Rent Team
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td colspan="4" style="background-color: #ffa012; padding: 12px;">
                            <table width="100%" cellpadding="0" cellspacing="0" style="font-family: 'Rubik', sans-serif; text-align: center; padding: 20px 0;">
                                <tr>
                                    <td colspan="4" style="">
                                        <div style="margin-bottom: 8px; font-size: 18px;">Follow us on</div>
                                        <a href="https://www.youtube.com/hoveerent" style="margin: 0 10px;"><img src="https://hoveerent.com/public/email_images/youtube-brands.png" alt="YouTube" width="20"></a>
                                        <a href="https://www.linkedin.com/company/hoveerent" style="margin: 0 10px;"><img src="https://hoveerent.com/public/email_images/linkedin-brands.png" alt="LinkedIn" width="20"></a>
                                        <a href="https://twitter.com/hoveerent" style="margin: 0 10px;"><img src="https://hoveerent.com/public/email_images/x-twitter-brands.png" alt="Twitter" width="20"></a>
                                        <a href="https://www.instagram.com/hoveerent" style="margin: 0 10px;"><img src="https://hoveerent.com/public/email_images/instagram-brands.png" alt="Instagram" width="20"></a>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="4" style="background-color: #ffa012;">
                                        <span style="font-size: 14px;">
                                            © {{ date('Y') }} 
                                            <a href="https://hoveerent.com/" style="text-decoration: none; color: white; font-weight: bold; margin-left: 5px;">
                                                www.hoveerent.com
                                            </a>
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>