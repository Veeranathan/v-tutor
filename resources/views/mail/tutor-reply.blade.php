
<!DOCTYPE html>
<html>
<head>
    <title>Parent Reply - V-Tutor</title>
</head>
<body style="font-family:Arial; color:#363839;">

    <div style="max-width:620px; margin:auto; padding:20px;
                border:1px solid #eee;">

        <h3>Dear {{ $enquiry->tutor->name ?? 'Tutor' }},</h3>

        <p>
            You have received a new reply from a parent
            regarding your enquiry through V-Tutor.
        </p>

        <div style="background:#f7f7f7; padding:15px;
                    border:1px solid #e0e0e0;">

            <p>
                <strong>Reference ID:</strong>
                {{ $enquiry->reference_id }}
            </p>

            <p>
                <strong>Parent:</strong>
                {{ $enquiry->sender_name }}
            </p>

            <p>
                <strong>Subject:</strong>
                {{ $subjectName }}
            </p>

        </div>

        <h3>Parent's Reply</h3>

        <div style="border:1px solid #ddd;
                    border-left:4px solid #d73c5e;
                    padding:15px;">

            {!! nl2br(e($messageBody)) !!}

        </div>

        <p>
            You can reply directly to this email
            to continue the conversation with the parent.
        </p>

        <p>Kind Regards,<br>V-Tutor Messaging Team</p>

      <p style="font-family:Arial; font-size:14px; color:#363839; margin:0 0 10px 0;">
                <a href="{{ url('/') }}" style="color:#d73c5e; text-decoration:none;">
                    {{ url('/') }}
                </a>
            </p>
    </div>

</body>
</html>
