{{-- Plain text: nothing here is html, so nothing is escaped. --}}
@php
    $t = fn (string $key, array $replace = []): string => __('made-cms-package::mail.account_changed.'.$key, $replace);
    // Every line of a change can count recovery codes or passkeys (:count), with a plural where it does, and name the passkey.
    $c = fn (string $key, array $replace = []): string => trans_choice('made-cms-package::mail.account_changed.changes.'.$change.'.'.$key, $count, $replace + ['passkey' => $passkey]);
    $changedAt = $changedAt->locale(app()->getLocale());
    $date = $changedAt->translatedFormat('j F');
    $time = $changedAt->format('H:i');
    $warning = \Illuminate\Support\Facades\Lang::has('made-cms-package::mail.account_changed.changes.'.$change.'.text_warning') ? $c('text_warning') : $t('text_warning');
@endphp
{!! $name === null ? $c('text', ['site' => $site, 'date' => $date, 'time' => $time]) : $c('text_named', ['name' => $name, 'site' => $site, 'date' => $date, 'time' => $time]) !!}

{!! $device === null ? $t('done', ['date' => $date, 'time' => $time]) : $t('done_on', ['date' => $date, 'time' => $time, 'device' => $device]) !!}

{!! $warning !!}

{!! $t('text_account', ['url' => $url]) !!}
