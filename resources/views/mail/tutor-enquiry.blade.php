<!DOCTYPE html>
<html>
<head>
    <title>New Tutor Enquiry</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body style="margin:0; padding:0; background:#ffffff;">

    <div style="max-width:640px; margin:0 auto;">

        <div style="max-width:620px; border:1px solid #f0f0f0; margin:0 auto; padding:15px;">

            <h1 style="font-family:Arial; font-size:16px; font-weight:500; margin:5px 0 12px 0; color:#363839;">
               Dear {{ $tutor->full_name }},
            </h1>

            <div style="display:block; overflow:hidden; width:100%; margin:5px 0 10px 0;">

                <p style="font-family:Arial; font-size:14px; font-weight:500; text-align:left; padding:4px; color:#363839;">
                    You have received a new enquiry through V-Tutor.
                </p>

                <p style="font-family:Arial; font-size:14px; font-weight:500; text-align:left; padding:4px; color:#363839;">
                    A parent is interested in contacting you regarding your tutoring services. Please find the enquiry details below.
                </p>

            </div>

            <div style="background:#f7f7f7; border:1px solid #e0e0e0; padding:15px; margin:15px 0;">

                <h3 style="font-family:Arial; font-size:15px; font-weight:600; color:#d73c5e; margin:0 0 15px 0;">
                    Enquiry Details
                </h3>

                <p style="font-family:Arial; font-size:14px; color:#363839; margin:8px 0;">
                    <strong>Reference ID:</strong>
                    {{ $enquiry->reference_id }}
                </p>

                <p style="font-family:Arial; font-size:14px; color:#363839; margin:8px 0;">
                    <strong>Parent Name:</strong>
                    {{ $enquiry->sender_name }}
                </p>

                <p style="font-family:Arial; font-size:14px; color:#363839; margin:8px 0;">
                    <strong>Subject:</strong>
                    {{ $subjectName }}
                </p>

            </div>

            <div style="margin:15px 0;">

                <h3 style="font-family:Arial; font-size:15px; font-weight:600; color:#363839; margin:0 0 10px 0;">
                    Parent's Message
                </h3>

                <div style="background:#ffffff; border:1px solid #e0e0e0; border-left:4px solid #d73c5e; padding:15px;">

                    <p style="font-family:Arial; font-size:14px; line-height:1.7; color:#363839; margin:0;">
                        {!! nl2br(e($messageBody)) !!}
                    </p>

                </div>

            </div>

            <div style="background:#f7f7f7; border:1px solid #e0e0e0; padding:12px; margin:15px 0;">

                <p style="font-family:Arial; font-size:14px; margin:0; color:#363839; line-height:1.6;">
                    <strong>Important:</strong> To respond to this enquiry, please reply directly to this email. Your reply will be delivered to the parent.
            </p>

            </div>

            <p style="font-family:Arial; font-size:14px; font-weight:500; color:#363839; margin:15px 0 10px 0;">
                Kind Regards,
            </p>

            <p style="font-family:Arial; font-size:14px; font-weight:500; color:#363839; margin:0 0 10px 0;">
                V-Tutor Messaging Team
            </p>

            <p style="font-family:Arial; font-size:14px; color:#363839; margin:0 0 10px 0;">
                <a href="{{ url('/') }}" style="color:#d73c5e; text-decoration:none;">
                    {{ url('/') }}
                </a>
            </p>

            <p style="font-family:Arial; font-size:13px; font-style:italic; line-height:1.5; color:#666;">
                This email and its contents are confidential and intended only for the named recipient. If you received this message in error, please notify us immediately and delete it. Any unauthorized use, disclosure, or distribution is prohibited.
            </p>

        </div>

    </div>

</body>
</html>
