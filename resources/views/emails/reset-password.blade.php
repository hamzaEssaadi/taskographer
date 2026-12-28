<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset your password</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:40px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:440px;">
                    <!-- Logo -->
                    <tr>
                        <td align="center" style="padding-bottom:24px;">
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="width:48px;height:48px;background-color:#4f46e5;border-radius:12px;text-align:center;vertical-align:middle;">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="display:inline-block;vertical-align:middle;">
                                            <path d="M9 6.75L4.5 12l4.5 5.25M14.25 6.75L18.75 12l-4.5 5.25" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </td>
                                </tr>
                            </table>
                            <div style="margin-top:12px;font-size:20px;font-weight:600;color:#0f172a;">Taskographer</div>
                        </td>
                    </tr>

                    <!-- Card -->
                    <tr>
                        <td style="background-color:#ffffff;border:1px solid #e2e8f0;border-radius:16px;padding:32px;">
                            <h1 style="margin:0 0 8px;font-size:18px;font-weight:600;color:#0f172a;">Reset your password</h1>
                            <p style="margin:0 0 24px;font-size:14px;line-height:1.6;color:#64748b;">
                                We received a request to reset the password for your Taskographer account. Click the button below to choose a new password.
                            </p>

                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto 24px;">
                                <tr>
                                    <td style="border-radius:10px;background-color:#4f46e5;">
                                        <a href="{{ $resetUrl }}" style="display:inline-block;padding:12px 28px;font-size:14px;font-weight:600;color:#ffffff;text-decoration:none;border-radius:10px;">
                                            Reset password
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#64748b;">
                                This link expires in {{ $expireMinutes }} minutes. If you didn't request a password reset, you can safely ignore this email.
                            </p>
                            <p style="margin:0;font-size:12px;line-height:1.6;color:#94a3b8;word-break:break-all;">
                                Button not working? Paste this link into your browser:<br>
                                <a href="{{ $resetUrl }}" style="color:#4f46e5;">{{ $resetUrl }}</a>
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" style="padding-top:24px;">
                            <p style="margin:0;font-size:12px;color:#94a3b8;">
                                &copy; {{ date('Y') }} Taskographer. All rights reserved.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
