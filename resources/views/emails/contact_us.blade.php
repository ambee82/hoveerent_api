<!doctype html>
<html lang="en-US">

<head>
    <meta content="text/html; charset=utf-8" http-equiv="Content-Type" />
    <meta name="description" content="New Ticket Created">
</head>
<style>
    a:hover {
        text-decoration: underline !important;
    }
</style>
<body marginheight="0" topmargin="0" marginwidth="0" style="margin: 0px; background-color:#f2f3f8;" leftmargin="0">
    <table width="100%" cellspacing="0" cellpadding="0" bgcolor="#f2f3f8"
    style="background-color: #f2f3f8; font-family: 'Open Sans', sans-serif;">
    <tr>
        <td align="center">
            <table width="670" cellspacing="0" cellpadding="0" align="center"
                style="max-width: 670px; margin: 0 auto; background-color: #f2f3f8;">
                <!-- Spacer -->
                <tr>
                    <td style="height: 80px;">&nbsp;</td>
                </tr>

                <!-- Card -->
                <tr>
                    <td>
                        <table width="100%" cellspacing="0" cellpadding="0"
                            style="background: #fff; border-radius: 8px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); padding: 0 40px;">
                            <!-- Logo -->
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

                            <!-- Heading -->
                            <tr>
                                <td style="padding: 0 15px; text-align: center;">
                                    <h1
                                        style="color: #1e1e2d; font-weight: 500; margin: 0; font-size: 28px; font-family: 'Rubik', sans-serif;">
                                      New Ticket Created
                                    </h1>
                                    <span
                                        style="display: inline-block; vertical-align: middle; margin: 20px 0; border-bottom: 1px solid #e0e0e0; width: 60px;"></span>
                                </td>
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
                                                  Enquiry Type:
                                                </td>
                                                <td
                                                    style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                    {{ $userType }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td
                                                    style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                    Phone Number:
                                                </td>
                                                <td
                                                    style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                    {{ $phoneNumber }}
                                                </td>
                                            </tr>
                                            {{-- <tr>
                                                <td
                                                    style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                   Subject:
                                                </td>
                                                <td
                                                    style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                    {{ $subject }}
                                                </td>
                                            </tr> --}}
                                            <tr>
                                                <td
                                                    style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                   Email:
                                                </td>
                                                <td
                                                    style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                    {{ $email }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td
                                                    style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                   Description:
                                                </td>
                                                <td
                                                    style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                    {{ $description }}
                                                </td>
                                            </tr>
                                            @if ($imagePath)
                                            <tr>
                                                <td
                                                    style="padding: 12px; border-bottom: 1px solid #e0e0e0; border-right: 1px solid #e0e0e0; width: 35%; font-weight: 500; color: rgba(0,0,0,.64);">
                                                   Image:
                                                </td>
                                                <td
                                                    style="padding: 12px; border-bottom: 1px solid #e0e0e0; color: #455056;">
                                                    <img src="{{ $imagePath }}" alt="Ticket Image" style="max-width: 100%; height: auto;" loading="lazy">
                                                </td>
                                            </tr>
                                            @endif
                                        </tbody>
                                    </table>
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
                            <!-- Spacer -->
                            <tr>
                                <td style="height: 40px;">&nbsp;</td>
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
    </td>
    </tr>
    </table>
</body>
</html>