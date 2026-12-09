<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $appName }} Email Verification</title>
</head>
<body style="margin:0;padding:0;background-color:#f8f5f0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #eadfd2;box-shadow:0 4px 16px rgba(0,0,0,0.04);">
                    <tr>
                        <td style="background:linear-gradient(135deg,#b45309,#d97706);padding:24px 32px;text-align:center;">
                            <h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:700;letter-spacing:0.3px;">
                                {{ $appName }}
                            </h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 16px;font-size:16px;line-height:1.5;">
                                Namaste{{ !empty($recipientName) ? ' ' . e($recipientName) : '' }},
                            </p>
                            <p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#4b5563;">
                                Please use the following 6-digit verification code to verify your email address and activate your {{ $appName }} account:
                            </p>
                            <div style="background-color:#fffbeb;border:1px dashed #d97706;border-radius:12px;padding:20px;text-align:center;margin:0 0 24px;">
                                <span style="font-size:34px;font-weight:800;letter-spacing:10px;color:#92400e;font-family:'Courier New',Courier,monospace;">
                                    {{ $otp }}
                                </span>
                            </div>
                            <p style="margin:0 0 12px;font-size:14px;line-height:1.5;color:#6b7280;">
                                This code will expire in <strong>10 minutes</strong>. Do not share this code with anyone.
                            </p>
                            <p style="margin:0;font-size:13px;line-height:1.5;color:#9ca3af;">
                                If you did not create an account on {{ $appName }}, you can safely ignore this email.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
