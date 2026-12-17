<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $notification->title }}</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f1f5f9;padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="background:#ffffff;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="background:#04103A;padding:18px 24px;color:#ffffff;font-size:16px;font-weight:bold;">
                            Espace Zettat
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px;">
                            <p style="margin:0 0 8px;font-size:12px;text-transform:uppercase;letter-spacing:.05em;color:#64748b;">
                                {{ $eventLabel }}
                            </p>
                            <h1 style="margin:0 0 12px;font-size:20px;color:#04103A;">{{ $mailTitle ?? $notification->title }}</h1>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#334155;">
                                {!! nl2br(e($mailMessage ?? $notification->message)) !!}
                            </p>
                            @if($actionUrl)
                                <p style="margin:0 0 20px;">
                                    <a href="{{ $actionUrl }}" style="display:inline-block;background:#648454;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-size:14px;font-weight:bold;">
                                        Consulter le dossier
                                    </a>
                                </p>
                            @endif
                            <p style="margin:0;font-size:12px;color:#94a3b8;">
                                Notification automatique générée le {{ $notification->created_at?->format('d/m/Y à H:i') }}.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
