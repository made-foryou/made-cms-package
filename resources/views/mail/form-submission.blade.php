@php
    $t = fn (string $key, array $replace = []): string => __('made-cms-package::mail.form_submission.'.$key, $replace);
    $heading = "Nunito, 'Trebuchet MS', Arial, sans-serif";
    $body = "'Instrument Sans', 'Segoe UI', Helvetica, Arial, sans-serif";

    $facts = [['label' => $t('received'), 'value' => $received, 'href' => null]];

    if ($pageUrl !== null) {
        $facts[] = ['label' => $t('page'), 'value' => preg_replace('#^https?://(www\.)?#i', '', $pageUrl), 'href' => $pageUrl];
    }

    $facts[] = ['label' => $t('form'), 'value' => $form, 'href' => null];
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

    {{-- Who filled in which form --}}
    <tr>
        <td style="padding: 34px 40px 0;">
            <p style="margin: 0 0 10px; font-family: {{ $body }}; font-size: 11px; font-weight: 600; letter-spacing: 0.14em; text-transform: uppercase; color: #6e7f78;">{{ $t('label') }}</p>
            <h1 style="margin: 0; font-family: {{ $heading }}; font-size: 28px; line-height: 1.2; font-weight: 700; letter-spacing: -0.015em; color: #0e2b26;">{{ $title }}</h1>
        </td>
    </tr>

    {{-- Every answered field with its label, then when, from where and which form --}}
    <tr>
        <td style="padding: 26px 40px 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #fbfaf5; border: 1px solid #dedbcd; border-radius: 16px; border-collapse: separate;">
                <tr>
                    <td style="padding: 18px 26px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            @foreach ($rows as $row)
                                <tr>
                                    <td valign="top" style="padding: 5px 16px 5px 0; width: 130px; font-family: {{ $body }}; font-size: 14px; line-height: 1.5; color: #6e7f78;">{{ $row['label'] }}</td>
                                    <td valign="top" style="padding: 5px 0; font-family: {{ $body }}; font-size: 15px; line-height: 1.5; font-weight: 600; color: #0e2b26; word-break: break-word;">
                                        @if ($row['mailto'] !== null)
                                            <a href="mailto:{{ $row['mailto'] }}" style="color: #0e2b26; text-decoration: underline;">{{ $row['value'] }}</a>
                                        @else
                                            {{ $row['value'] }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            @foreach ($facts as $fact)
                                <tr>
                                    <td valign="top" style="padding: 5px 16px 5px 0; width: 130px; font-family: {{ $body }}; font-size: 14px; line-height: 1.5; color: #6e7f78;{{ $loop->first ? ' border-top: 1px solid #dedbcd; padding-top: 12px;' : '' }}">{{ $fact['label'] }}</td>
                                    <td valign="top" style="padding: 5px 0; font-family: {{ $body }}; font-size: 15px; line-height: 1.5; color: #0e2b26; word-break: break-word;{{ $loop->first ? ' border-top: 1px solid #dedbcd; padding-top: 12px;' : '' }}">
                                        @if ($fact['href'] !== null)
                                            <a href="{{ $fact['href'] }}" style="color: #0e2b26; text-decoration: underline;">{{ $fact['value'] }}</a>
                                        @else
                                            {{ $fact['value'] }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    {{-- A long text in a box of its own, with its lines --}}
    @foreach ($texts as $text)
        <tr>
            <td style="padding: 18px 40px 0;">
                <p style="margin: 0 0 8px; font-family: {{ $body }}; font-size: 11px; font-weight: 600; letter-spacing: 0.14em; text-transform: uppercase; color: #6e7f78;">{{ $text['label'] }}</p>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #fbfaf5; border: 1px solid #dedbcd; border-radius: 12px; border-collapse: separate;">
                    <tr>
                        <td style="padding: 16px 20px; font-family: {{ $body }}; font-size: 15px; line-height: 1.6; color: #0e2b26; word-break: break-word;">{!! nl2br(e($text['value'])) !!}</td>
                    </tr>
                </table>
            </td>
        </tr>
    @endforeach

    {{-- A reply goes to the sender --}}
    @if ($replyTo !== null)
        <tr>
            <td style="padding: 26px 40px 0;">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="background-color: #be8a1c; border-radius: 10px;">
                            <a href="mailto:{{ $replyTo }}" style="display: inline-block; padding: 16px 28px; font-family: {{ $heading }}; font-size: 16px; line-height: 1; font-weight: 700; color: #0e2b26; text-decoration: none; border-radius: 10px;">{{ $t('reply', ['name' => $replyName]) }}</a>
                        </td>
                    </tr>
                </table>
                <p style="margin: 14px 0 0; font-family: {{ $body }}; font-size: 14px; line-height: 1.55; color: #47564f;"><strong style="color: #0e2b26;">{{ $t('reply_note_title') }}</strong> {{ $t('reply_note', ['name' => $replyName]) }}</p>
            </td>
        </tr>
    @endif

    {{-- Where the submission stays --}}
    <tr>
        <td style="padding: 22px 40px 0; font-family: {{ $body }}; font-size: 13px; line-height: 1.55; color: #6e7f78;">{{ $t('kept_nowhere') }}</td>
    </tr>

    @include('made-cms-package::mail.partials.footer', ['reason' => $t('footer_reason', ['form' => $form, 'host' => $host]), 'help' => $t('help')])
</table>
</td>
</tr>
</table>
</body>
</html>
