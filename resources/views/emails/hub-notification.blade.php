<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $emailSubject }}</title>
</head>
<body style="margin:0;padding:0;background-color:#F3F5F4;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#192C27;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F3F5F4;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background-color:#FFFFFF;border-radius:16px;overflow:hidden;border:1px solid #DDE5E1;">
                    <tr>
                        <td style="background-color:#163A35;padding:24px 28px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td>
                                        <span style="display:inline-block;padding:4px 10px;border-radius:999px;background-color:#B8DB76;color:#102C22;font-size:11px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;">
                                            {{ $badgeLabel }}
                                        </span>
                                        <div style="margin-top:12px;color:#FFFFFF;font-size:20px;font-weight:700;line-height:1.3;">
                                            {{ $emailSubject }}
                                        </div>
                                        <div style="margin-top:4px;color:#A5C0B5;font-size:12px;">
                                            YOTA HUB • Ekosistem SIYOTA Adiwidya Center
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;font-size:15px;line-height:1.65;color:#202820;">
                            @if(!empty($recipientName))
                                <p style="margin:0 0 14px 0;font-weight:600;color:#163A35;">Halo, {{ $recipientName }}!</p>
                            @endif

                            <div style="color:#2E3E39;">
                                {!! $bodyHtml !!}
                            </div>

                            @if(!empty($ctaLabel) && !empty($ctaUrl))
                                <div style="margin-top:26px;">
                                    <a href="{{ $ctaUrl }}" target="_blank" rel="noopener noreferrer"
                                       style="display:inline-block;background-color:#163A35;color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:600;padding:12px 22px;border-radius:10px;">
                                        {{ $ctaLabel }} →
                                    </a>
                                </div>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#F8FAF9;padding:18px 28px;border-top:1px solid #E5ECE9;font-size:12px;color:#5D726B;line-height:1.5;">
                            Email ini dikirim otomatis oleh sistem notifikasi <strong>YOTA HUB</strong> (<a href="https://hub.siyota.or.id" style="color:#163A35;">hub.siyota.or.id</a>).
                            Anda dapat mengatur preferensi notifikasi akun melalui halaman profil Anda.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
