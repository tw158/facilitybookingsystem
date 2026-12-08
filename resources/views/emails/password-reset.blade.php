<!doctype html>
<html lang="en">
<body style="margin:0;padding:24px;background:#f1f5f9;color:#1e293b;font-family:Arial,sans-serif">
    <main style="max-width:520px;margin:0 auto;padding:24px;background:#fff;border:1px solid #dbe3eb;border-radius:8px">
        <p style="margin:0;color:#115e59;font-weight:bold">TAR UMT Facilities Booking System</p>
        <h1 style="font-size:24px">Reset Password</h1>
        <p>Use the button below to choose a new password for your account.</p>
        <p><a href="{{ $resetUrl }}" style="display:inline-block;padding:12px 18px;border-radius:6px;background:#0f766e;color:#fff;font-weight:bold;text-decoration:none">Reset Password</a></p>
        <p>This link expires in {{ $expiryMinutes }} minutes and can be used once.</p>
        <p style="margin-bottom:0;color:#475569">If you did not request a password reset, you can ignore this email.</p>
    </main>
</body>
</html>
