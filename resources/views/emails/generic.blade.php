<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:0;background:#f6f7f9;font-family:'Segoe UI',Gill,Roboto,Arial,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f7f9;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="padding:28px 32px;">
                            <h1 style="margin:0 0 16px;font-size:20px;line-height:1.3;">{{ $subject }}</h1>
                            <div style="font-size:15px;line-height:1.7;color:#374151;">
                                {!! $body !!}
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 32px;background:#f9fafb;border-top:1px solid #e5e7eb;font-size:12px;color:#6b7280;">
                            Money Record — pencatatan keuangan pribadi. Anda menerima email ini karena terdaftar di aplikasi Money Record.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>