<!DOCTYPE html>
<html>
<head>
    <title>Verification Code</title>
</head>
<body style="font-family: sans-serif; background-color: #f4f4f4; padding: 20px;">
    <div style="background: #fff; padding: 20px; border-radius: 10px; max-width: 500px; margin: auto;">
        <h2 style="color: #333;">Hello, {{ $user_name }}!</h2>
        <p>Thank you for registering at <strong>Ezitech LMS</strong>.</p>
        <p>Your verification code is:</p>
        <div style="font-size: 32px; font-weight: bold; color: #4A90E2; letter-spacing: 5px; margin: 20px 0;">
            {{ $code }}
        </div>
        
        <p>This code will expire in 24 hours.</p>
        <hr style="border: none; border-top: 1px solid #eee;">
        <p style="font-size: 12px; color: #888;">If you didn't request this, please ignore this email.</p>
    </div>
</body>
</html>