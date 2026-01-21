<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
        }
        .container {
            max-width: 600px;
            margin: 20px auto;
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #ffffff;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .content {
            padding: 30px;
        }
        .content p {
            margin: 0 0 15px 0;
        }
        .button-container {
            text-align: center;
            margin: 30px 0;
        }
        .button {
            display: inline-block;
            padding: 14px 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #ffffff;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            font-size: 16px;
        }
        .button:hover {
            opacity: 0.9;
        }
        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 15px;
            margin: 20px 0;
        }
        .footer {
            background: #f8f9fa;
            padding: 20px;
            text-align: center;
            font-size: 12px;
            color: #666;
        }
        .link-text {
            word-break: break-all;
            color: #667eea;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔒 Password Reset Request</h1>
        </div>
        
        <div class="content">
            <p>Hello <strong>{{ $user->first_name }} {{ $user->last_name }}</strong>,</p>
            
            <p>We received a request to reset the password for your DOCTRAMS account (Employee ID: <strong>{{ $user->employee_id }}</strong>).</p>
            
            <p>Click the button below to reset your password:</p>
            
            <div class="button-container">
                <a href="{{ $resetUrl }}" class="button">Reset Password</a>
            </div>
            
            <div class="info-box">
                <p style="margin: 0;"><strong>⏰ This link will expire in 60 minutes.</strong></p>
            </div>
            
            <p>If the button above doesn't work, copy and paste this link into your browser:</p>
            <p class="link-text">{{ $resetUrl }}</p>
            
            <p style="margin-top: 30px;">If you didn't request a password reset, please ignore this email or contact your system administrator if you have concerns.</p>
            
            <p style="margin-top: 20px;">Best regards,<br><strong>DOCTRAMS System</strong></p>
        </div>
        
        <div class="footer">
            <p>This is an automated message from the Document Tracking and Management System (DOCTRAMS).</p>
            <p>Please do not reply to this email.</p>
        </div>
    </div>
</body>
</html>
