@php
    $t = fn (string $key, array $replace = []): string => __('made-cms-package::mail.confirmation_code.'.$key, $replace);
    $heading = "Nunito, 'Trebuchet MS', Arial, sans-serif";
    $body = "'Instrument Sans', 'Segoe UI', Helvetica, Arial, sans-serif";

    $date = $requestedAt->locale(app()->getLocale())->translatedFormat('j F');

    $requested = $device === null
        ? $t('requested', ['date' => $date, 'time' => $requestedAt->format('H:i')])
        : $t('requested_from', ['date' => $date, 'time' => $requestedAt->format('H:i'), 'device' => $device]);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>{{ $t('subject', ['code' => implode(' ', $halves)]) }}</title>
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;600&amp;family=Nunito:wght@700&amp;display=swap" rel="stylesheet">
</head>
<body style="margin: 0; padding: 0; background-color: #e9e6dc; -webkit-text-size-adjust: 100%;">
{{-- The preheader: the line mail apps show next to the subject. --}}
<div style="display: none; max-height: 0; overflow: hidden; mso-hide: all;">{{ $t('preheader', ['minutes' => $minutes]) }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #e9e6dc;">
<tr>
<td align="center" style="padding: 24px 12px;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 600px; background-color: #f3f1e8; border: 1px solid #dedbcd; border-radius: 16px; border-collapse: separate; overflow: hidden;">

    @include('made-cms-package::mail.partials.brand', ['label' => $site])

    {{-- Greeting --}}
    <tr>
        <td style="padding: 34px 40px 0;">
            <h1 style="margin: 0 0 14px; font-family: {{ $heading }}; font-size: 28px; line-height: 1.2; font-weight: 700; letter-spacing: -0.015em; color: #0e2b26;">{{ $name === null ? $t('greeting') : $t('greeting_named', ['name' => $name]) }}</h1>
            <p style="margin: 0; font-family: {{ $body }}; font-size: 17px; line-height: 1.6; color: #47564f;">{{ $t('intro') }}</p>
        </td>
    </tr>

    {{-- No button: this code confirms on the screen that is open, it never logs in --}}
    @include('made-cms-package::mail.partials.code', [
        'label' => $t('label'),
        'codeLabel' => $t('code_label', ['code' => implode(' ', $halves)]),
        'note' => $t('expires', ['minutes' => $minutes, 'time' => $expiresAt->format('H:i')]),
    ])

    @include('made-cms-package::mail.partials.warning', ['title' => $t('warning_title'), 'text' => $t('warning')])

    {{-- When and from where --}}
    <tr>
        <td style="padding: 26px 40px 0; font-family: {{ $body }}; font-size: 14px; line-height: 1.55; color: #47564f;">{{ $requested }}</td>
    </tr>

    @include('made-cms-package::mail.partials.footer', ['reason' => $t('footer_reason', ['site' => $site]), 'help' => $t('help')])
</table>
</td>
</tr>
</table>
</body>
</html>
