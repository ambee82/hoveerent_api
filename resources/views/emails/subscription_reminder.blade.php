<!DOCTYPE html>
<html lang="en-US">
<head>
    <meta content="text/html; charset=utf-8" http-equiv="Content-Type" />
    <title>Subscription Expiry Reminder</title>
    <meta name="description" content="Subscription Expiry Reminder">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" integrity="sha512-Evv84Mr4kqVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body marginheight="0" topmargin="0" marginwidth="0" style="margin: 0px; background-color: white;" leftmargin="0">
    <table width="100%" cellspacing="0" cellpadding="0" bgcolor="#f2f3f8" style="background-color: white; font-family: 'Open Sans', sans-serif;">
        <tr>
            <td align="center" style="background-color: white;">
                <table width="670" cellspacing="0" cellpadding="0" align="center" style="max-width: 670px; margin: 0 auto; background-color: white;">
                    <!-- Spacer -->
                    <tr>
                        <td style="height: 80px;">&nbsp;</td>
                    </tr>

                    <!-- Header -->
                    <tr>
                        <td style="background: #f7f7f7; padding: 20px;">
                            <a href="https://hoveerent.com/" style="text-decoration: none; font-size: 14px; color: #fff; line-height: 18px; margin: 0;">
                                <img src="https://hoveerent.com/public/email_images/hovee_rent_logo_250px_width.png" alt="Hovee Rent Logo">
                            </a>
                            <span style="float: right; color: white; margin-top: 17px;">
                                <a style="color: black; text-decoration: none; padding: 3px;" href="">
                                    Download Our App &nbsp;
                                    <img src="https://hoveerent.com/public/email_images/google-play-brands.png" width="20">
                                    &nbsp;&nbsp;
                                    <img src="https://hoveerent.com/public/email_images/apple-brands.png" width="20">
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
                                        <p style="font-family: 'Rubik', sans-serif;">Hello {{ $user_name }},</p>
                                        <h1 style="color: #1e1e2d; text-align: center; font-weight: 500; margin: 0; font-size: 28px; font-family: 'Rubik', sans-serif;">
                                            Subscription Expiry Reminder
                                        </h1>
                                    </td>
                                </tr>

                                <!-- Details -->
                                <tr>
                                    <td style="padding: 20px 0;">
                                        <table width="100%" cellpadding="0" cellspacing="0" style="width: 100%; border: 1px solid #e0e0e0; border-radius: 4px;">
                                            <tbody>
                                                <tr>
                                                    <td style="padding: 0px 8px; font-size: 14px;">
                                                        <p style="font-family: 'Rubik', sans-serif; margin-top: 8px;">
                                                            <strong>Plan:</strong> {{ $plan_name }}
                                                        </p>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="padding: 0px 8px; font-size: 14px;">
                                                        <p style="font-family: 'Rubik', sans-serif; margin-top: 8px;">
                                                            <strong>Price:</strong> ₹{{ $plan_price }}
                                                        </p>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="padding: 0px 8px; font-size: 14px;">
                                                        <p style="font-family: 'Rubik', sans-serif; margin-top: 8px;">
                                                            <strong>Expiry Date:</strong> {{ $expiry_date }}
                                                        </p>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="padding: 0px 8px; font-size: 14px;">
                                                        <p style="font-family: 'Rubik', sans-serif; margin-top: 8px;">
                                                            <strong>Days Remaining:</strong> {{ $days_remaining }}
                                                        </p>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="padding: 0px 8px; font-size: 14px;">
                                                        <p style="font-family: 'Rubik', sans-serif; margin-top: 8px;">
                                                            <strong>Description:</strong> {{ $plan_description }}
                                                        </p>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>

                                <!-- Call to Action -->
                                <tr>
                                    <td style="padding: 0px 8px; font-size: 14px;">
                                        <p style="font-family: 'Rubik', sans-serif; margin-top: 8px;">
                                            Your {{ $plan_name }} subscription will expire on {{ $expiry_date }} (in {{ $days_remaining }} days). Please renew to continue enjoying our services.
                                        </p>
                                        <p style="font-family: 'Rubik', sans-serif; margin-top: 8px;">
                                            <a href="https://hoveerent.com/subscription-plans" style="color: #ffa012; text-decoration: none; font-weight: bold;">
                                                Renew Now
                                            </a>
                                        </p>
                                    </td>
                                </tr>

                                <!-- Support -->
                                <tr>
                                    <td style="padding: 0px 8px; font-size: 14px;">
                                        <p style="font-family: 'Rubik', sans-serif; margin-top: 8px;">
                                            For assistance, contact us at <a href="mailto:support@hoveerent.com" style="color: grey;">support@hoveerent.com</a>.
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
                                    <td colspan="4" style="padding: 20px 0;">
                                        <div style="margin-bottom: 8px; font-size: 18px; color: white;">Follow us on</div>
                                        <a href="https://facebook.com/" style="margin: 0 10px;"><img src="https://hoveerent.com/public/email_images/youtube-brands.png" alt="" width="20"></a>
                                        <a href="https://twitter.com/" style="margin: 0 10px;"><img src="https://hoveerent.com/public/email_images/linkedin-brands.png" alt="" width="20"></a>
                                        <a href="https://twitter.com/" style="margin: 0 10px;"><img src="https://hoveerent.com/public/email_images/x-twitter-brands.png" alt="" width="20"></a>
                                        <a href="https://twitter.com/" style="margin: 0 10px;"><img src="https://hoveerent.com/public/email_images/instagram-brands.png" alt="" width="20"></a>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="4" style="background-color: #ffa012; padding: 0px 12px;">
                                        <span style="color: white; font-size: 14px;">
                                            © 2025 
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