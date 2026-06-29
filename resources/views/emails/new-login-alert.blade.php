<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Login Detected</title>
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
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #DC2626;
        }
        .header h1 {
            color: #DC2626;
            margin: 0;
            font-size: 24px;
        }
        .content {
            margin: 30px 0;
        }
        .info-box {
            background-color: #F3F4F6;
            border-left: 4px solid #DC2626;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .info-box p {
            margin: 5px 0;
            font-size: 14px;
        }
        .info-box strong {
            color: #111827;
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
            border-left: 4px solid #D97706;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .warning p {
            margin: 0 0 10px 0;
            font-weight: bold;
            color: #92400E;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Security Alert: New Login Detected</h1>
        </div>

        <div class="content">
            <p>Dear <strong>{{ $userName }}</strong>,</p>

            <p>We detected a new login to your account. Because you already have active sessions on another device or browser, we are sending this security notification to keep your account safe.</p>

            <div class="info-box">
                <p><strong>Login Details:</strong></p>
                <p><strong>Time:</strong> {{ $time }}</p>
                <p><strong>IP Address:</strong> {{ $ipAddress }}</p>
                <p><strong>Device/Browser:</strong> {{ $userAgent }}</p>
            </div>

            <div class="warning">
                <p>⚠️ Action Required</p>
                <p style="font-weight: normal; color: #92400E; font-size: 14px; margin: 0;">
                    If you did not authorize this login, please change your password immediately. 
                    If this was you, you can ignore this alert, but we recommend logging out of other devices to refresh your session.
                </p>
            </div>

            <p>Best regards,<br>
            <strong>DTMS Security Team</strong></p>
        </div>

        <div class="footer">
            <p>This is an automated message, please do not reply to this email.</p>
            <p>© {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
