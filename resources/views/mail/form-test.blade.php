@php
    $t = fn (string $key, array $replace = []): string => __('made-cms-package::mail.form_test.'.$key, $replace);
    $heading = "Nunito, 'Trebuchet MS', Arial, sans-serif";
    $body = "'Instrument Sans', 'Segoe UI', Helvetica, Arial, sans-serif";
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>{{ $title }}</title>
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;600&amp;family=Nunito:wght@700&amp;display=swap" rel="stylesheet">
</head>
<body style="margin: 0; padding: 0; background-color: #e9e6dc; -webkit-text-size-adjust: 100%;">
{{-- The preheader: the line mail apps show next to the subject. --}}
<div style="display: none; max-height: 0; overflow: hidden; mso-hide: all;">{{ $preheader }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #e9e6dc;">
<tr>
<td align="center" style="padding: 24px 12px;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 600px; background-color: #f3f1e8; border: 1px solid #dedbcd; border-radius: 16px; border-collapse: separate; overflow: hidden;">

    @include('made-cms-package::mail.partials.brand', ['label' => $host])

    {{-- What this mail is --}}
    <tr>
        <td style="padding: 34px 40px 0;">
            <p style="margin: 0 0 10px; font-family: {{ $body }}; font-size: 11px; font-weight: 600; letter-spacing: 0.14em; text-transform: uppercase; color: #6e7f78;">{{ $t('label') }}</p>
            <h1 style="margin: 0; font-family: {{ $heading }}; font-size: 28px; line-height: 1.2; font-weight: 700; letter-spacing: -0.015em; color: #0e2b26;">{{ $title }}</h1>
            <p style="margin: 16px 0 0; font-family: {{ $body }}; font-size: 16px; line-height: 1.6; color: #47564f;">{{ $intro }}</p>
        </td>
    </tr>

    {{-- The forms that mail to this address --}}
    <tr>
        <td style="padding: 22px 40px 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #fbfaf5; border: 1px solid #dedbcd; border-radius: 16px; border-collapse: separate;">
                <tr>
                    <td style="padding: 12px 26px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            @foreach ($forms as $form)
                                <tr>
                                    <td style="padding: 8px 0;{{ $loop->first ? '' : ' border-top: 1px solid #dedbcd;' }} font-family: {{ $heading }}; font-size: 16px; line-height: 1.4; font-weight: 700; color: #0e2b26; word-break: break-word;">{{ $form }}</td>
                                </tr>
                            @endforeach
                        </table>
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    {{-- Spam, and nothing else to do --}}
    <tr>
        <td style="padding: 22px 40px 0; font-family: {{ $body }}; font-size: 15px; line-height: 1.6; color: #47564f;">
            <p style="margin: 0;"><strong style="color: #0e2b26;">{{ $t('spam_title') }}</strong> {{ $t('spam') }}</p>
            <p style="margin: 12px 0 0;">{{ $t('nothing') }}</p>
        </td>
    </tr>

    @include('made-cms-package::mail.partials.footer', ['reason' => $t('footer_reason', ['host' => $host]), 'help' => $t('help')])
</table>
</td>
</tr>
</table>
</body>
</html>
