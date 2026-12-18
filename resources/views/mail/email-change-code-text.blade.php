{{-- Plain text: nothing here is html, so nothing is escaped. --}}
@php
    $t = fn (string $key, array $replace = []): string => __('made-cms-package::mail.email_change_code.'.$key, $replace);
@endphp
{!! $t('text_greeting', ['code' => implode(' ', $halves)]) !!}

{!! $t('text_intro', ['email' => $email, 'site' => $site]) !!}

{!! $t('text_expires', ['minutes' => $minutes, 'time' => $expiresAt->format('H:i')]) !!}

{!! $t('text_warning') !!}
