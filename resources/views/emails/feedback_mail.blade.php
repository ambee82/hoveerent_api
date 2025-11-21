<!doctype html>
<html lang="en-US">

<head>
    <meta content="text/html; charset=utf-8" http-equiv="Content-Type" />
    <title>Feedback Received</title>
    <meta name="description" content="User Feedback Submission">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" integrity="sha512-Evv84Mr4kqVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <style>
        a:hover {
            text-decoration: underline !important;
        }
    </style>
</head>

<body marginheight="0" topmargin="0" marginwidth="0" style="margin: 0px; background-color:white" leftmargin="0">
    <table width="100%" cellspacing="0" cellpadding="0" bgcolor="#f2f3f8"
        style="background-color: white; font-family: 'Open Sans', sans-serif;">
        <tr>
            <td align="center" style="background-color: white;">
                <table width="670" cellspacing="0" cellpadding="0" align="center"
                    style="max-width: 670px; margin: 0 auto; background-color:white">
                    <!-- Spacer -->
                    <tr>
                        <td style="height: 80px;">&nbsp;</td>
                    </tr>

                    <!-- Header -->
                    <tr>
                        <td style="background: #f7f7f7; padding: 20px;">
                            <a href="https://hoveerent.com/"
                                style="text-decoration: none; font-size: 14px; color: #fff; line-height: 18px; margin: 0;">
                                <img src="https://hoveerent.com/public/email_images/hovee_rent_logo_250px_width.png" alt="">
                            </a>
                            <span style="float: right; color: white; margin-top: 17px;">
                                <a style="color: black;text-decoration: none;padding: 3px;" href=""> Download Our App &nbsp;<img src="https://hoveerent.com/public/email_images/google-play-brands.png" width="20">&nbsp;&nbsp;<img src="https://hoveerent.com/public/email_images/apple-brands.png" width="20">
                                </a>
                            </span>
                        </td>
                    </tr>

                    <!-- Card -->
                    <tr>
                        <td>
                            <table width="100%" cellspacing="0" cellpadding="0"
                                style="background: white; border-radius: 8px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); padding: 0 40px;">

                                <!-- Heading -->
                                <tr>
                                    <td style="padding:40px 15px 0 8px; ">
                                  <h1
                                            style="color: #1e1e2d;text-align: center; font-weight: 500; margin: 0; font-size: 28px; font-family: 'Rubik', sans-serif;">
                                            Feedback Received from {{ $data['name'] }}
                                        </h1>
                                        <p style="font-family: 'Rubik', sans-serif;">Thank you for submitting your feedback. Here's what you shared:</p></td>
                                </tr>

                                <!-- Details Table -->
                                <tr>
                                    <td style="padding: 20px 0;">
                                        <table width="100%" cellpadding="0" cellspacing="0"
                                            style="width: 100%; border: 1px solid #e0e0e0; border-radius: 4px;">
                                            <tbody>
                                                <tr>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                        Email:
                                                    </td>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                        {{ $data['email'] }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                        1. Overall satisfaction:
                                                    </td>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                        {{ $data['overall_satisfaction'] }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                        2. Ease of use:
                                                    </td>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                        {{ $data['ease_of_use'] }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                        3. Performance rating:
                                                    </td>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                        {{ $data['performance_rating'] }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                        4. Technical issues:
                                                    </td>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                        {{ $data['technical_issues'] }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                        5. Would recommend:
                                                    </td>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                        {{ $data['recommendation'] }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                        6. Navigation ease:
                                                    </td>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                        {{ $data['navigation_ease'] }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                        7. Support satisfaction:
                                                    </td>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                        {{ $data['support_satisfaction'] }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                        8. Feature usefulness:
                                                    </td>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                        {{ $data['feature_usefulness'] }}
                                                    </td>
                                                </tr>
                                                @if(!empty($data['additional_comments']))
                                                <tr>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                        9. Additional comments:
                                                    </td>
                                                    <td
                                                        style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                        {{ $data['additional_comments'] }}
                                                    </td>
                                                </tr>
                                                @endif
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                                
                                <tr>
                                    <td style="padding: 0px 8px; font-size: 14px;">
                                        <p style=" font-family: 'Rubik', sans-serif;margin-top: 8px;">This feedback has been recorded in our system for review.</p>
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding: 0px 8px; font-size: 14px;">
                                        <p style=" font-family: 'Rubik', sans-serif;margin-top: 8px;">If you have any further questions or need assistance, please contact our support team at <a href="mailto:support@hoveerent.com" style="color: grey;">support@hoveerent.com</a>.</p>
                                    </td>
                                </tr>

                                <!-- Spacer -->
                                <tr>
                                    <td style="padding-bottom: 30px; padding-top: 20px; padding-left: 8px;">
                                        <p style="width: 50%; font-family: 'Rubik', sans-serif; margin: 0; font-size: 13px;">
                                            Thank you for your valuable feedback,<br><br>The hovee Team
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td colspan="4" style="background-color: #ffa012; padding: 12px;">
                            <table width="100%" cellpadding="0" cellspacing="0" style="font-family: 'Rubik', sans-serif; text-align: center;  padding: 20px 0;">
                                {{-- <tr>
                                    <td>
                                        <img src="https://hoveerent.com/public/email_images/indian-rupee-sign-solid.png" alt="" width="15px">
                                        <div style="margin-top: 8px; font-size: 12px;color:  #ffffff;">No Brokerage</div>
                                    </td>
                                    <td>
                                        <img src="https://hoveerent.com/public/email_images/whatsapp-brands.png" alt="" width="20px">
                                        <div style="margin-top: 8px; font-size: 12px ;color:  #ffffff;">Whatsapp us on <strong>+ 91 80153 29279</strong></div>
                                    </td>
                                    <td>
                                        <img src="https://hoveerent.com/public/email_images/check-solid.png" alt="" width="20px">
                                        <div style="margin-top: 8px; font-size: 12px; color:  #ffffff;">Free Owner Listings</div>
                                    </td>
                                    <td>
                                        <img src="https://hoveerent.com/public/email_images/file-solid.png" alt="" width="15px">
                                        <div style="margin-top: 8px; font-size: 12px; color:  #ffffff;">Online Rental Agreement</div>
                                    </td>
                                </tr> --}}
                                <tr>
                                    <td colspan="4" style="padding: 20px 0;">
                                        <div style="margin-bottom: 8px;font-size: 18px; color: white;">Follow us on</div>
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
                                            www.hoveerent.com.
                                            </a>
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Spacer -->
                    <tr>
                        <td style="height: 80px;">&nbsp;</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>