
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
</head>
<body>
  <p>Hello {{ $name }},</p>
  <p>Click the link below to verify your email and complete registration (link expires in 24 hours):</p>
  <p><a href="{{ $verificationUrl }}">{{ $verificationUrl }}</a></p>
  <p>If you did not request this, please ignore this email.</p>
</body>
</html>
