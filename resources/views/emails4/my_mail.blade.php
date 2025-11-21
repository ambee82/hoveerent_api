<!DOCTYPE html>
<html>

<head>
    <title>My Email</title>
</head>

<body>
    @if (isset($user) && is_null($otp))
        <h3>Hello Admin,</h3>
        <p style="font-size: medium;">A new user has successfully registered on Hovee. Below are the details:</p>
        <p style="font-size: medium;">User Name: {{ $user->first_name }} {{ $user->last_name }}</p>
        <p style="font-size: medium;">Hovee ID: {{ $user->whowe_id }}</p>
        <p style="font-size: medium;">Registered Mobile Number: {{ $user->mobile_no }}</p>
        <p style="font-size: medium;">Registration Date: {{ date('d/m/Y') }}</p>
        <p style="font-size: medium;">Please ensure all necessary onboarding steps are completed.</p>
        <p style="font-size: medium;">Best regards, <br>The hovee Team.</p>
    @elseif(isset($user) && isset($otp))
        <h3>Hello {{ $user->first_name }} {{ $user->last_name }},</h3>
        <p style="font-size: medium;">To complete your login/verification, please use the following One-Time Password
            (OTP): {{ $otp }}</p>
        <p style="font-size: medium;">This code is valid for 10 minutes. For your security, please don’t share this
            code with anyone.
            If you did not request this, please disregard this email, or let us know at info@hovee.in.
            Thank you for choosing Hovee!
        </p>
        <p style="font-size: medium;">Best regards, <br>The hovee Team.</p>
    @elseif(isset($verfiyregister))
        <h3>Hi {{ $verfiyregister->first_name }} {{ $verfiyregister->last_name }},</h3>
        <p style="font-size: medium;">Welcome to hovee, We're thrilled to have you join our community.</p>
        <p style="font-size: medium;">With your new account, you're all set to explore everything we have to offer.
            Here’s a quick overview to get started:</p>
        <p style="font-size: medium;">📲 Getting Started is Easy</p>
        <p style="font-size: medium;">1. Log in with your new account: https://web.hoveerent.com/login</p>
        <p style="font-size: medium;">2. Update your profile and explore the settings.</p>
        <p style="font-size: medium;">We’re here to help you every step of the way. Feel free to reach out to us with
            any questions at info@hovee.in or visit our https://web.hoveerent.com/help-and-support.</p>
        <p style="font-size: medium;">Thank you for joining hovee!</p>
        <p style="font-size: medium;">Best regards, <br>The hovee Team.</p>
    @elseif(isset($verificationstore) && isset($notificationTenant))
        <h3>Hi {{ $verificationstore->first_name }} {{ $verificationstore->last_name }},</h3>
        <p style="font-size: medium;">{{ $notificationTenant->message }}</p>
        <p style="font-size: medium;">Best regards, <br>The Hovee Team.</p>
    @elseif(isset($verificationaccepted) && isset($notificationTenant))
        <h3>Hi {{ $verificationaccepted->first_name }} {{ $verificationaccepted->last_name }},</h3>
        <p style="font-size: medium;">{{ $notificationTenant->message }}</p>
        <p style="font-size: medium;">Best regards, <br>The Hovee Team.</p>
    @elseif(isset($verificationreject) && isset($notificationTenant))
        <h3>Hi {{ $verificationreject->first_name }} {{ $verificationreject->last_name }},</h3>
        <p style="font-size: medium;">{{ $notificationTenant->message }}</p>
        <p style="font-size: medium;">Best regards, <br>The Hovee Team.</p>
    @elseif(isset($verificationrejectpermanently) && isset($notificationTenant))
        <h3>Hi {{ $verificationrejectpermanently->first_name }} {{ $verificationrejectpermanently->last_name }},</h3>
        <p style="font-size: medium;">{{ $notificationTenant->message }}</p>
        <p style="font-size: medium;">Best regards, <br>The Hovee Team.</p>
    @elseif(isset($verificationrerequest) && isset($notificationTenant))
        <h3>Hi {{ $verificationrerequest->first_name }} {{ $verificationrerequest->last_name }},</h3>
        <p style="font-size: medium;">{{ $notificationTenant->message }}</p>
        <p style="font-size: medium;">Best regards, <br>The Hovee Team.</p>
    @elseif(isset($enrollmentsendtenant) && isset($notificationTenant))
        <h3>Hi {{ $enrollmentsendtenant->first_name }} {{ $enrollmentsendtenant->last_name }},</h3>
        <p style="font-size: medium;">{{ $notificationTenant->message }}</p>
        <p style="font-size: medium;">Best regards, <br>The Hovee Team.</p>
    @elseif(isset($enrollmentgeneratecode) && isset($notificationTenant))
        <h3>Hi {{ $enrollmentgeneratecode->first_name }} {{ $enrollmentgeneratecode->last_name }},</h3>
        <p style="font-size: medium;">{{ $notificationTenant->message }}</p>
        <p style="font-size: medium;">Best regards, <br>The Hovee Team.</p>
    @endif
</body>

</html>
