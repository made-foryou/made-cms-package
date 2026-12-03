{{-- The foot of every mail: why it came ($reason), who built the CMS, and with a help url ($helpUrl) where to find help ($help). --}}
<tr>
    <td style="padding-top: 34px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #0e2b26;">
            <tr>
                <td class="rand" style="padding: 22px 40px 26px; font-family: {{ $body }}; font-size: 13px; line-height: 1.5; color: #a9b6b1;">
                    <p style="margin: 0 0 8px; font-family: {{ $heading }}; font-size: 14px; font-weight: 700; color: #f3f1e8;">Made CMS</p>
                    <p style="margin: 0 0 8px;">{{ $reason }}</p>
                    <p style="margin: 0;">{{ __('made-cms-package::mail.footer.built') }} <a href="https://made-foryou.nl" style="color: #d9a63a; text-decoration: underline;">MADE</a>{{ __('made-cms-package::mail.footer.people') }}@if (is_string($helpUrl) && $helpUrl !== '') <span style="white-space: nowrap;">· <a href="{{ $helpUrl }}" style="color: #d9a63a; text-decoration: underline;">{{ $help }}</a></span>@endif</p>
                </td>
            </tr>
        </table>
    </td>
</tr>
