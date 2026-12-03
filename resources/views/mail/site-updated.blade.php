@php
    /** @var \Made\CmsPackage\Support\ReleaseNote $note */
    $t = fn (string $key, array $replace = []): string => __('made-cms-package::mail.update.'.$key, $replace);
    $heading = "Nunito, 'Trebuchet MS', Arial, sans-serif";
    $body = "'Instrument Sans', 'Segoe UI', Helvetica, Arial, sans-serif";
    $mono = "ui-monospace, 'SF Mono', Menlo, Consolas, monospace";

    $improved = count($note->improved);
    $improvedLine = $improved === 0 ? null : trans_choice('made-cms-package::mail.update.'.($note->new === [] ? 'improved_only' : 'improved'), $improved, ['count' => $improved]);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>{{ $t('subject', ['site' => $site, 'version' => $version]) }}</title>
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;600&amp;family=Nunito:wght@700&amp;display=swap" rel="stylesheet">
<style>
    /* On a phone (design 1.13): narrower edges, the card closer to the edge and a smaller heading. */
    @media (max-width: 480px) {
        .kader { padding: 10px 6px !important; }
        .rand { padding-left: 22px !important; padding-right: 22px !important; }
        .kaart { padding: 24px 14px 0 !important; }
        .kaart-binnen { padding: 20px 18px 18px !important; }
        .kop { font-size: 24px !important; }
    }
</style>
</head>
<body style="margin: 0; padding: 0; background-color: #e9e6dc; -webkit-text-size-adjust: 100%;">
{{-- The preheader: the line mail apps show next to the subject. --}}
<div style="display: none; max-height: 0; overflow: hidden; mso-hide: all;">{{ $preheader }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #e9e6dc;">
<tr>
<td class="kader" align="center" style="padding: 24px 12px;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 600px; background-color: #f3f1e8; border: 1px solid #dedbcd; border-radius: 16px; border-collapse: separate; overflow: hidden;">

    @include('made-cms-package::mail.partials.brand', ['label' => $host])

    {{-- Greeting --}}
    <tr>
        <td class="rand" style="padding: 34px 40px 0;">
            <p style="margin: 0 0 12px; font-family: {{ $body }}; font-size: 17px; line-height: 1.6; color: #47564f;">{{ $name === null ? $t('greeting') : $t('greeting_named', ['name' => $name]) }}</p>
            <h1 class="kop" style="margin: 0; font-family: {{ $heading }}; font-size: 28px; line-height: 1.22; font-weight: 700; letter-spacing: -0.015em; color: #0e2b26;">{{ $t('heading', ['site' => $site, 'version' => $version]) }}</h1>
        </td>
    </tr>

    {{-- The version: its number, title and paragraph, what is new, and the improvements counted --}}
    <tr>
        <td class="kaart" style="padding: 28px 40px 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #fbfaf5; border: 1px solid #dedbcd; border-radius: 16px; border-collapse: separate;">
                <tr>
                    <td class="kaart-binnen" style="padding: 24px 26px 22px;">
                        <span style="display: inline-block; font-family: {{ $heading }}; font-size: 13px; line-height: 1; font-weight: 700; padding: 7px 11px; border-radius: 999px; background-color: #0e2b26; color: #f3f1e8;">{{ $t('version', ['version' => $note->version]) }}</span>
                        <h2 style="margin: 12px 0 0; font-family: {{ $heading }}; font-size: 22px; line-height: 1.25; font-weight: 700; letter-spacing: -0.01em; color: #0e2b26;">{{ $note->title }}</h2>
                        @if ($note->lead !== '')
                            <p style="margin: 12px 0 0; font-family: {{ $body }}; font-size: 16px; line-height: 1.6; color: #47564f;">{{ $note->lead }}</p>
                        @endif
                        @if ($note->new !== [])
                            <p style="margin: 18px 0 10px; font-family: {{ $body }}; font-size: 11px; font-weight: 600; letter-spacing: 0.14em; text-transform: uppercase; color: #6e7f78;">{{ $t('new') }}</p>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-top: 1px solid #dedbcd;">
                                @foreach ($note->new as $item)
                                    <tr>
                                        <td style="padding: 13px 0 14px; border-bottom: 1px solid #dedbcd; font-family: {{ $body }}; font-size: 15px; line-height: 1.55; color: #47564f;"><strong style="font-family: {{ $heading }}; font-weight: 700; font-size: 15.5px; color: #0e2b26;">{{ $item->title }}@if ($item->text !== ''):@endif</strong>@if ($item->text !== '') {{ $item->text }}@endif</td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif
                        @if ($improvedLine !== null)
                            <p style="margin: 18px 0 0; font-family: {{ $body }}; font-size: 15px; line-height: 1.55; color: #47564f;">{{ $improvedLine }}</p>
                        @endif
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    {{-- The button --}}
    <tr>
        <td class="rand" align="center" style="padding: 28px 40px 0;">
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

    @include('made-cms-package::mail.partials.footer', ['reason' => $t('footer_reason', ['site' => $site]), 'help' => $t('help')])
</table>
</td>
</tr>
</table>
</body>
</html>
