<!doctype html>
<html lang="en-US">
<head>
    <meta content="text/html; charset=utf-8" http-equiv="Content-Type" />
    <title>Email Verification OTP</title>
    <meta name="description" content="Email Verification OTP">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" integrity="sha512-Evv84Mr4kqVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <style>
        a:hover { text-decoration: underline !important; }
        body { font-family: 'Open Sans', sans-serif; margin: 0; background-color: #f2f3f8; }
        .container { max-width: 670px; margin: 0 auto; background-color: white; border-radius: 8px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); }
        .otp-code { font-size: 24px; font-weight: bold; color: #1e1e2d; text-align: center; padding: 20px; background: #f7f7f7; border-radius: 4px; }
    </style>
</head>
<body>
    <table width="100%" cellspacing="0" cellpadding="0" bgcolor="#f2f3f8">
        <tr>
            <td align="center">
                <table class="container" cellspacing="0" cellpadding="0">
                    <tr><td style="height: 40px;">&nbsp;</td></tr>
                    <tr>
                        <td style="background: #f7f7f7; padding: 20px; text-align: center;">
                            <a href="https://hoveerent.com/" style="text-decoration: none;">
                                <img src="https://hoveerent.com/public/email_images/hovee_rent_logo_250px_width.png" alt="Hovee Rent Logo">
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 40px;">
                            {{-- <h1 style="color: #1e1e2d; text-align: center; font-weight: 500; font-size: 28px; font-family: 'Rubik', sans-serif;">
                                Email Verification
                            </h1> --}}
                            <p style="font-family: 'Rubik', sans-serif; text-align: center; color: #455056;">
                              To complete your registration with  hovee Rent , please use the One-Time Password (OTP) below:
                            </p>
                            <div class="otp-code">OTP Code: {{ $otp }}</div>
                            <p style="font-family: 'Rubik', sans-serif; text-align: center; color: #455056; font-size: 14px;">
                              This code will expire in 10 minutes. Do not share it with anyone.
                            </p>
                           
                        </td>
                    </tr>
                       <tr>
                                    <td style="padding: 0px 8px; font-size: 14px;">
                                        <p style="font-family: 'Rubik', sans-serif;margin-top: 8px;">
                                           For assistance: <a href="mailto:support@hoveerent.com" style="color: grey;">support@hoveerent.com</a>.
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
                    <tr>
                        <td style="background-color: #ffa012; padding: 20px; text-align: center; color: white;">
                            <p style="font-family: 'Rubik', sans-serif; margin: 0; font-size: 14px;">
                                © 2025 <a href="https://hoveerent.com/" style="text-decoration: none; color: white; font-weight: bold;">www.hoveerent.com</a>
                            </p>
                        </td>
                    </tr>
                    <tr><td style="height: 40px;">&nbsp;</td></tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>