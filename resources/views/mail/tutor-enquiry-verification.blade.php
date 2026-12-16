<!DOCTYPE html>
<html>

<head>
    <title>Verify Your Email</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body>
    <div style="max-width:640px; margin:0 auto;">

        <div style="max-width:620px; border:1px solid #f0f0f0; margin:0 0; padding:15px;">

            <h1 style="font-family:Arial; font-size:16px; font-weight:500; margin:5px 0 12px 0;">
                Dear {{ $name }},
            </h1>

            <div style="display:block; overflow:hidden; width:100%; margin:5px 0px 10px 0px;">

                <p style="font-family:Arial; font-size:14px; font-weight:500; text-align:left; padding:4px; color:#363839;">
                    Thank you for contacting a tutor through V-Tutor.
                </p>

                <p style="font-family:Arial; font-size:14px; font-weight:500; text-align:left; padding:4px; color:#363839;">
                    To proceed with your enquiry, please verify your email address by clicking the button below.
                </p>

            </div>

            <div style="display:block; overflow:hidden; width:100%; text-align:center; margin:0px 0px 15px 0px;">

                <a href="{{ $verificationUrl }}"
                   style="font-family:Arial; border-radius:4px; font-size:17px; font-weight:500; color:#FFF; display:inline-block; padding:10px 20px; background:#d73c5e; text-decoration:none;">
                    Verify Email Address
                </a>

            </div>

            <div style="background:#f7f7f7; border:1px solid #e0e0e0; padding:12px; margin-bottom:15px;">

                <p style="font-family:Arial; font-size:14px; margin:0; color:#363839;">
                    <strong>Important:</strong> This verification link expires in 30 minutes.
                </p>

            </div>

            <p style="font-family:Arial; font-size:14px; font-weight:500; color:#363839; margin:0px 0px 10px 0px;">
                Your enquiry will only be forwarded to the tutor after successful email verification.
            </p>

            <p style="font-family:Arial; font-size:14px; font-weight:500; color:#363839; margin:15px 0px 10px 0px;">
                Kind Regards,
            </p>

            <p style="font-family:Arial; font-size:14px; font-weight:500; color:#363839; margin:0px 0px 10px 0px;">
                V-Tutor Messaging Team
            </p>

            <p style="font-family:Arial; font-size:14px; font-weight:500; color:#363839; margin:0px 0px 10px 0px;">
                <a href="{{ url('/') }}">{{ url('/') }}</a>
            </p>

            <p style="font-family:Arial; font-size:13px; font-style:italic; color:#666;">
                This email and its attachments are confidential and intended only for the named recipient.
                If you received this message in error, please notify us immediately and delete it.
                Any unauthorized use, disclosure, or distribution is prohibited.
            </p>

        </div>
    </div>
</body>

</html>
