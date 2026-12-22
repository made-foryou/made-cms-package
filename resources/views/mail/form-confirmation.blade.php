{{--
    The confirmation to a visitor. It comes from the site, so it carries nothing of Made CMS: publish the views of the
    package (made-cms-package-views) and give it the colours, logo and address of the site in
    resources/views/vendor/made-cms-package/mail/form-confirmation.blade.php.
--}}
@php
    $t = fn (string $key, array $replace = []): string => __('made-cms-package::mail.form_confirmation.'.$key, $replace);
    $font = "-apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif";
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<title>{{ $t('heading') }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f4f4f5; -webkit-text-size-adjust: 100%;">
{{-- The preheader: the line mail apps show next to the subject. --}}
<div style="display: none; max-height: 0; overflow: hidden; mso-hide: all;">{{ $t('preheader', ['host' => $host]) }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f5;">
<tr>
<td align="center" style="padding: 24px 12px;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 600px; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 12px; border-collapse: separate; overflow: hidden;">

    {{-- The name of the site --}}
    <tr>
        <td style="padding: 28px 40px 0; font-family: {{ $font }}; font-size: 16px; font-weight: 700; color: #18181b;">{{ $site }}</td>
    </tr>

    {{-- That it came in, through which form and from where --}}
    <tr>
        <td style="padding: 26px 40px 0;">
            <h1 style="margin: 0 0 14px; font-family: {{ $font }}; font-size: 26px; line-height: 1.25; font-weight: 700; color: #18181b;">{{ $t('heading') }}</h1>
            <p style="margin: 0; font-family: {{ $font }}; font-size: 16px; line-height: 1.6; color: #3f3f46;">{{ $intro }}</p>
        </td>
    </tr>

    {{-- What the form is for --}}
    @if ($purpose !== null)
        <tr>
            <td style="padding: 24px 40px 0;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f5; border-radius: 10px; border-collapse: separate;">
                    <tr>
                        <td style="padding: 18px 22px; font-family: {{ $font }}; font-size: 15px; line-height: 1.6; color: #3f3f46;">
                            <p style="margin: 0 0 6px; font-weight: 700; color: #18181b;">{{ $t('purpose_title') }}</p>
                            <p style="margin: 0;">{!! nl2br(e($purpose)) !!}</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    @endif

    <tr>
        <td style="padding: 24px 40px 0; font-family: {{ $font }}; font-size: 16px; line-height: 1.6; color: #3f3f46;">{{ $t('closing') }}</td>
    </tr>

    {{-- Why it came --}}
    <tr>
        <td style="padding: 32px 40px 28px;">
            <p style="margin: 0; padding-top: 18px; border-top: 1px solid #e4e4e7; font-family: {{ $font }}; font-size: 13px; line-height: 1.5; color: #71717a;">
                <a href="{{ $siteUrl }}" style="color: #3f3f46; text-decoration: underline;">{{ $site }}</a> · {{ $t('footer_reason', ['form' => $form, 'host' => $host]) }}
            </p>
        </td>
    </tr>
</table>
</td>
</tr>
</table>
</body>
</html>
