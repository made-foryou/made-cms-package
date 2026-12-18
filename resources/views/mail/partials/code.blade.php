{{-- A code in two halves ($halves) with the slash like the boxes in the panel: $label above it, $note under it. --}}
<tr>
    <td class="rand" style="padding: 26px 40px 0;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #fbfaf5; border: 1px solid #dedbcd; border-radius: 16px; border-collapse: separate;">
            <tr>
                <td align="center" style="padding: 26px 28px;">
                    <p style="margin: 0 0 10px; font-family: {{ $body }}; font-size: 11px; font-weight: 600; letter-spacing: 0.14em; text-transform: uppercase; color: #6e7f78;">{{ $label }}</p>
                    <p aria-label="{{ $codeLabel }}" style="margin: 0 0 10px; font-family: {{ $heading }}; font-size: 48px; line-height: 1; font-weight: 700; letter-spacing: 0.12em; color: #0e2b26;">{{ $halves[0] }}<span aria-hidden="true" style="color: #be8a1c; padding: 0 6px;">/</span>{{ $halves[1] }}</p>
                    <p style="margin: 0; font-family: {{ $body }}; font-size: 14px; line-height: 1.5; color: #47564f;">{{ $note }}</p>
                </td>
            </tr>
        </table>
    </td>
</tr>
