{{-- Plain text: nothing here is html, so nothing is escaped. --}}
@php
    $t = fn (string $key, array $replace = []): string => __('made-cms-package::mail.confirmation_code.'.$key, $replace);
    $code = implode(' ', $halves);
@endphp
{!! $name === null ? $t('text_greeting', ['code' => $code]) : $t('text_greeting_named', ['name' => $name, 'code' => $code]) !!}

{!! $t('text_expires', ['minutes' => $minutes, 'time' => $expiresAt->format('H:i')]) !!}

{!! $t('text_warning') !!}
