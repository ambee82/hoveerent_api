<!doctype html>
<html lang="en-US">

<head>
    <meta content="text/html; charset=utf-8" http-equiv="Content-Type" />
    <title></title>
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
                                <td style="padding: 40px 20px 20px 20px; text-align: center;">
                                    <a href="https:hoveerent.com/public" title="logo" target="_blank"
                                        style="margin-bottom: 20px; display: inline-block;">
                                        <img width="200" src="{{ env('MAIN_URL') }}assets/images/hovee_rent_logo_web_40px.png" title="logo"
                                            alt="logo" style="border: 0; line-height: 100%;" loading="lazy">
                                    </a>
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

                            <!-- Spacer -->
                            <tr>
                                <td style="height: 40px;">&nbsp;</td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- Footer -->
                <tr>
                    <td style="text-align: center; background-color: rgb(0, 0, 230); padding: 20px;">
                        <p style="font-size: 14px; color: #fff; line-height: 18px; margin: 0;">
                            &copy; <strong>Hovee</strong>
                        </p>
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
                
    <p>Thank you for choosing us!</p>

    <p>Best Regards,<br>Hovee Team</p>
</body>
</html>