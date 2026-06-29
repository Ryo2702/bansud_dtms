<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Account</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }

        .container {
            background-color: #ffffff;
            border-radius: 8px;
            padding: 40px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #4F46E5;
        }

        .header h1 {
            color: #4F46E5;
            margin: 0;
            font-size: 28px;
        }

        .content {
            margin: 30px 0;
        }

        .info-box {
            background-color: #F3F4F6;
            border-left: 4px solid #4F46E5;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }

        .info-box p {
            margin: 5px 0;
        }

        .info-box strong {
            color: #4F46E5;
        }

        .button {
            display: inline-block;
            padding: 14px 32px;
            background-color: #4F46E5;
            color: #ffffff !important;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            text-align: center;
            margin: 20px 0;
        }

        .button:hover {
            background-color: #4338CA;
        }

        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #E5E7EB;
            text-align: center;
            font-size: 12px;
            color: #6B7280;
        }

        .warning {
            background-color: #FEF3C7;
            border-left: 4px solid #F59E0B;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
    </style>

<body>
    <div class="container">
        <div class="header">
            <h1>Welcome to DTMS!</h1>
        </div>

        <div class="content">
            <p>Dear <strong>{{ $userName }}</strong>,</p>

            <p>Your account has been successfully created by the administrator. We're excited to have you on board!</p>

            <div class="info-box">
                <p><strong>Your Employee Details:</strong></p>
                <p><strong>Name:</strong> {{ $userName }}</p>
                <p><strong>Email:</strong> {{ $userEmail }}</p>
                <p><strong>Employee ID:</strong> <code
                        style="background: #4F46E5; color: white; padding: 4px 8px; border-radius: 4px;">{{ $employeeId }}</code>
                </p>
                <p><strong>Department:</strong> {{ $departmentName }}</p>
            </div>

            <p>To complete your registration and access your account, please verify your email address and set your
                password by clicking the button below:</p>

            <div style="text-align: center;">
                <a href="{{ $verificationUrl }}" class="button">
                    ✓ Verify Email & Set Password
                </a>
            </div>

            <div class="warning">
                <p><strong>Important:</strong></p>
                <ul style="margin: 10px 0; padding-left: 20px;">
                    <li>This verification link will expire on <strong>{{ $expiresAt }}</strong></li>
                    <li>For security reasons, this link can only be used once</li>
                    <li>You will be required to create a strong password during registration</li>
                </ul>
            </div>

            <p>If the button above doesn't work, you can copy and paste the following link into your browser:</p>
            <p style="word-break: break-all; background: #F3F4F6; padding: 10px; border-radius: 4px; font-size: 12px;">
                {{ $verificationUrl }}
            </p>

            <p style="margin-top: 30px;">If you didn't expect this email or have any questions, please contact your
                administrator immediately.</p>

            <p>Best regards,<br>
        </div>

        <div class="footer">
            <p>This is an automated message, please do not reply to this email.</p>
            <p>© {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
        </div>
    </div>
</body>

</html>
