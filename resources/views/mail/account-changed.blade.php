@php
    $t = fn (string $key, array $replace = []): string => __('made-cms-package::mail.account_changed.'.$key, $replace);
    // Every line of a change can count recovery codes or passkeys (:count), with a plural where it does, and name the passkey.
    $c = fn (string $key, array $replace = []): string => trans_choice('made-cms-package::mail.account_changed.changes.'.$change.'.'.$key, $count, $replace + ['passkey' => $passkey]);
    $heading = "Nunito, 'Trebuchet MS', Arial, sans-serif";
    $body = "'Instrument Sans', 'Segoe UI', Helvetica, Arial, sans-serif";
    $mono = "ui-monospace, 'SF Mono', Menlo, Consolas, monospace";

    $changedAt = $changedAt->locale(app()->getLocale());
    $date = $changedAt->translatedFormat('j F');
    $time = $changedAt->format('H:i');

    $facts = [
        $t('what') => $c('what'),
        $t('when') => $t('moment', ['date' => $changedAt->translatedFormat('j F Y'), 'time' => $time]),
    ];

    if ($device !== null) {
        $facts[$t('where')] = \Illuminate\Support\Str::ucfirst($device);
    }

    // A change says what to do when it was not you in its own words when the general ones are not enough.
    $own = fn (string $key): bool => \Illuminate\Support\Facades\Lang::has('made-cms-package::mail.account_changed.changes.'.$change.'.'.$key);
    $warningTitle = $own('warning_title') ? $c('warning_title') : $t('warning_title');
    $warning = $own('warning') ? $c('warning') : $t('warning');
    $preheader = $own('preheader') ? $c('preheader', ['date' => $date, 'time' => $time]) : $t('preheader', ['date' => $date, 'time' => $time]);

    $done = $device === null
        ? $t('done', ['date' => $date, 'time' => $time])
        : $t('done_on', ['date' => $date, 'time' => $time, 'device' => $device]);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>{{ $c('subject', ['site' => $site]) }}</title>
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;600&amp;family=Nunito:wght@700&amp;display=swap" rel="stylesheet">
</head>
<body style="margin: 0; padding: 0; background-color: #e9e6dc; -webkit-text-size-adjust: 100%;">
{{-- The preheader: the line mail apps show next to the subject. --}}
<div style="display: none; max-height: 0; overflow: hidden; mso-hide: all;">{{ $preheader }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #e9e6dc;">
<tr>
<td align="center" style="padding: 24px 12px;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 600px; background-color: #f3f1e8; border: 1px solid #dedbcd; border-radius: 16px; border-collapse: separate; overflow: hidden;">

    @include('made-cms-package::mail.partials.brand', ['label' => $t('label', ['site' => $site])])

    {{-- Greeting --}}
    <tr>
        <td style="padding: 34px 40px 0;">
            <h1 style="margin: 0 0 14px; font-family: {{ $heading }}; font-size: 28px; line-height: 1.2; font-weight: 700; letter-spacing: -0.015em; color: #0e2b26;">{{ $name === null ? $c('heading') : $c('heading_named', ['name' => $name]) }}</h1>
            <p style="margin: 0; font-family: {{ $body }}; font-size: 17px; line-height: 1.6; color: #47564f;">{{ $c('intro') }}</p>
        </td>
    </tr>

    {{-- What changed, when and on which device --}}
    <tr>
        <td style="padding: 26px 40px 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #fbfaf5; border: 1px solid #dedbcd; border-radius: 16px; border-collapse: separate;">
                <tr>
                    <td style="padding: 22px 26px 18px;">
                        <p style="margin: 0 0 10px; font-family: {{ $body }}; font-size: 11px; font-weight: 600; letter-spacing: 0.14em; text-transform: uppercase; color: #6e7f78;">{{ $t('facts') }}</p>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            @foreach ($facts as $label => $value)
                                <tr>
                                    <td valign="top" style="padding: 4px 16px 4px 0; width: 90px; font-family: {{ $body }}; font-size: 14px; line-height: 1.5; color: #6e7f78;">{{ $label }}</td>
                                    <td valign="top" style="padding: 4px 0; font-family: {{ $body }}; font-size: 15px; line-height: 1.5; font-weight: 600; color: #0e2b26;">{{ $value }}</td>
                                </tr>
                            @endforeach
                        </table>
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    {{-- The button --}}
    <tr>
        <td align="center" style="padding: 26px 40px 0;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                <tr>
                    <td style="background-color: #be8a1c; border-radius: 10px;">
                        <a href="{{ $url }}" style="display: inline-block; padding: 16px 28px; font-family: {{ $heading }}; font-size: 16px; line-height: 1; font-weight: 700; color: #0e2b26; text-decoration: none; border-radius: 10px;">{{ $t('action') }}</a>
                    </td>
                </tr>
            </table>
            <p style="margin: 14px 0 0; font-family: {{ $body }}; font-size: 13px; line-height: 1.5; color: #47564f; text-align: center;">
                {{ $t('fallback') }}<br>
                <a href="{{ $url }}" style="font-family: {{ $mono }}; font-size: 12px; color: #0e2b26; word-break: break-all;">{{ $url }}</a>
            </p>
        </td>
    </tr>

    @include('made-cms-package::mail.partials.warning', ['title' => $warningTitle, 'text' => $warning])

    {{-- When and on which device --}}
    <tr>
        <td style="padding: 26px 40px 0; font-family: {{ $body }}; font-size: 14px; line-height: 1.55; color: #47564f;">{{ $done }}</td>
    </tr>

    @include('made-cms-package::mail.partials.footer', ['reason' => $t('footer_reason', ['site' => $site]), 'help' => $t('help')])
</table>
</td>
</tr>
</table>
</body>
</html>
