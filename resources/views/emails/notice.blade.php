<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
</head>
<body style="margin:0;padding:0;background:#f1f3f8;font-family:Montserrat,Arial,Helvetica,sans-serif;color:#0f172a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f3f8;">
    <tr><td align="center" style="padding:24px 12px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:12px;overflow:hidden;">
            <tr><td style="background:#0b2a66;padding:18px 24px;">
                <a href="{{ $siteUrl }}" style="color:#ffffff;text-decoration:none;font-size:20px;font-weight:800;">DEAL <span style="background:#fdb813;color:#071a45;border-radius:4px;padding:1px 5px;font-size:13px;">TO</span> DEAL</a>
            </td></tr>
            <tr><td style="padding:28px 24px 8px;">
                <h1 style="margin:0 0 16px;font-size:20px;line-height:1.35;color:#0b2a66;">{{ $title }}</h1>
                <p style="margin:0 0 12px;font-size:15px;line-height:1.6;">Bonjour {{ $name }},</p>
                @foreach ($lines as $line)
                    <p style="margin:0 0 12px;font-size:15px;line-height:1.6;">{{ $line }}</p>
                @endforeach
                @if ($rows)
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:8px 0 16px;border:1px solid #e2e8f0;border-radius:8px;">
                        @foreach ($rows as $label => $value)
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#5b6477;vertical-align:top;{{ $loop->last ? '' : 'border-bottom:1px solid #e2e8f0;' }}">{{ $label }}</td>
                                <td align="right" style="padding:10px 14px;font-size:14px;font-weight:bold;{{ $loop->last ? '' : 'border-bottom:1px solid #e2e8f0;' }}">{{ $value }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif
                @if ($actionUrl)
                    <p style="margin:20px 0;"><a href="{{ $actionUrl }}" style="display:inline-block;background:#fdb813;color:#071a45;text-decoration:none;font-size:15px;font-weight:bold;padding:13px 22px;border-radius:8px;">{{ $actionLabel }}</a></p>
                @endif
                @if ($note)
                    <p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:#5b6477;">{{ $note }}</p>
                @endif
            </td></tr>
            <tr><td style="padding:16px 24px 24px;border-top:1px solid #e2e8f0;font-size:12px;line-height:1.6;color:#5b6477;">
                Pour votre protection, gardez vos échanges et vos paiements sur DEAL TO DEAL. Nous ne demandons jamais votre mot de passe.
                @if ($optOutUrl)
                    <br><a href="{{ $optOutUrl }}" style="color:#5b6477;">Ne plus recevoir ces alertes</a>
                @endif
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
