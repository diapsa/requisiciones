{{-- Email clients ignore most stylesheets, so the styles are inline and the layout uses tables. --}}
@props(['message', 'title', 'preview', 'intro', 'action', 'url', 'note', 'reason'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $title }}</title>
    <style>
        @media only screen and (max-width: 480px) {
            .page { padding: 0 !important; }
            .sheet { border-radius: 0 !important; }
            .gutter { padding-left: 20px !important; padding-right: 20px !important; }
            .stack { display: block !important; width: auto !important; text-align: left !important; }
            .stack-due { padding-top: 0 !important; }
            .stack-name { border-bottom: 0 !important; padding-bottom: 8px !important; }
            .button { display: block !important; }
        }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #eef2f7; font-family: 'Segoe UI', Helvetica, Arial, sans-serif; color: #1b2638;">
<div style="display: none; max-height: 0; overflow: hidden;">{{ $preview }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#eef2f7">
<tr>
<td class="page" align="center" style="padding: 32px 16px;">
    <table role="presentation" class="sheet" width="100%" cellpadding="0" cellspacing="0" bgcolor="#ffffff" style="max-width: 600px; background-color: #ffffff; border-radius: 12px; overflow: hidden;">
        <tr>
            <td class="gutter" bgcolor="#0f2447" style="padding: 20px 36px; background-color: #0f2447; border-bottom: 4px solid #f5a11c;">
                <table role="presentation" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="padding-right: 14px;">
                            <img src="{{ $message->embed(public_path('images/brand/dap/emblem-requisitions-email.png')) }}" width="60" height="48" alt="" style="display: block; border: 0;">
                        </td>
                        <td>
                            <div style="font-size: 22px; line-height: 26px; font-weight: 700; letter-spacing: 1px; color: #ffffff;">DAP</div>
                            <div style="font-size: 13px; line-height: 18px; color: #c5d0e0;">Equipment Requisitions Administration</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td class="gutter" style="padding: 32px 36px 8px;">
                <h1 style="margin: 0 0 12px; font-size: 24px; line-height: 31px; font-weight: 700; color: #0f2447;">{{ $title }}</h1>
                <p style="margin: 0; font-size: 15px; line-height: 23px; color: #45546b;">{{ $intro }}</p>
            </td>
        </tr>
        {{ $slot }}
        <tr>
            <td class="gutter" style="padding: 28px 36px 32px;">
                <a href="{{ $url }}" class="button" style="display: inline-block; padding: 13px 28px; background-color: #0f2447; border-radius: 8px; font-size: 15px; line-height: 20px; font-weight: 600; text-align: center; text-decoration: none; color: #ffffff;">{{ $action }}</a>
                <p style="margin: 20px 0 0; font-size: 14px; line-height: 21px; color: #45546b;">{{ $note }}</p>
            </td>
        </tr>
        <tr>
            <td class="gutter" style="padding: 18px 36px 22px; border-top: 1px solid #e8edf4; font-size: 12px; line-height: 18px; color: #5a6880;">
                {{ $reason }}<br>
                Si el botón no funciona, abre este enlace: <a href="{{ $url }}" style="color: #0f2447; word-break: break-all;">{{ $url }}</a>
            </td>
        </tr>
    </table>
</td>
</tr>
</table>
</body>
</html>
