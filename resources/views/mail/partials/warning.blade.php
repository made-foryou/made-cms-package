{{-- What to do when the editor did not ask for this: $title in bold, then $text. --}}
<tr>
    <td class="rand" style="padding: 34px 40px 0;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border: 1.5px solid #dedbcd; border-radius: 10px; border-collapse: separate;">
            <tr>
                <td valign="top" style="padding: 16px 0 16px 20px; width: 14px; font-family: {{ $heading }}; font-size: 22px; line-height: 1; font-weight: 700; color: #be8a1c;" aria-hidden="true">/</td>
                <td style="padding: 18px 20px 18px 10px; font-family: {{ $body }}; font-size: 14px; line-height: 1.55; color: #47564f;"><strong style="font-weight: 600; color: #0e2b26;">{{ $title }}</strong> {{ $text }}</td>
            </tr>
        </table>
    </td>
</tr>
