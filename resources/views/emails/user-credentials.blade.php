@php
    $appName = config('app.name', 'SmartSpend');
    $loginUrl = route('login');
    $roleLabel = $user->role ? ucwords(str_replace('_', ' ', $user->role)) : null;
@endphp
<!DOCTYPE html>
<html>
<body style="margin:0;padding:24px;background:#f4f7f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:12px;border:1px solid #e5e7eb;">
        <tr>
            <td style="padding:28px 28px 8px;">
                <h2 style="margin:0 0 12px;font-size:20px;">Hello {{ $user->name }},</h2>
                <p style="margin:0 0 16px;line-height:1.5;">Your {{ $appName }} account has been created. Use these details to log in:</p>

                <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;">
                    <tr>
                        <td style="padding:14px 16px;line-height:1.8;font-size:14px;">
                            <strong>Email:</strong> {{ $user->email }}<br>
                            @if($password)
                                <strong>Password:</strong> <span style="font-family:Consolas,monospace;font-size:15px;">{{ $password }}</span>
                            @else
                                <strong>Password:</strong> the one you chose when you signed up
                            @endif
                            @if($roleLabel)<br><strong>Role:</strong> {{ $roleLabel }}@endif
                        </td>
                    </tr>
                </table>

                <p style="margin:20px 0;">
                    <a href="{{ $loginUrl }}" style="display:inline-block;background:#0e7c6b;color:#ffffff;text-decoration:none;font-weight:bold;padding:10px 20px;border-radius:8px;">Log in to {{ $appName }}</a>
                </p>

                <p style="margin:0 0 20px;line-height:1.5;font-size:14px;color:#6b7280;">
                    @if($password)
                        For your security, change this password after your first login.
                    @endif
                    If you weren't expecting this email, you can ignore it.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
