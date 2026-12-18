{{-- Plain text: nothing here is html, so nothing is escaped. --}}
@php
    $t = fn (string $key, array $replace = []): string => __('made-cms-package::mail.email_changed.'.$key, $replace);
    $changedAt = $changedAt->locale(app()->getLocale());
    $undoExpiresAt = $undoExpiresAt->locale(app()->getLocale());
    $facts = ['site' => $site, 'date' => $changedAt->translatedFormat('j F'), 'time' => $changedAt->format('H:i'), 'old' => $previousEmail, 'new' => $email];
    $until = $t('text_until', ['date' => $undoExpiresAt->translatedFormat('j F'), 'time' => $undoExpiresAt->format('H:i')]);
@endphp
{!! $name === null ? $t('text', $facts) : $t('text_named', ['name' => $name, ...$facts]) !!}

{!! trans_choice('made-cms-package::mail.email_changed.text_action', $hours, ['hours' => $hours, 'until' => $until, 'url' => $undoUrl]) !!}

{!! $t('text_warning') !!}
