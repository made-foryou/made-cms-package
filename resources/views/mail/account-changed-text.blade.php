{{-- Plain text: nothing here is html, so nothing is escaped. --}}
@php
    $t = fn (string $key, array $replace = []): string => __('made-cms-package::mail.account_changed.'.$key, $replace);
    $c = fn (string $key, array $replace = []): string => $t('changes.'.$change.'.'.$key, $replace);
    $changedAt = $changedAt->locale(app()->getLocale());
    $date = $changedAt->translatedFormat('j F');
    $time = $changedAt->format('H:i');
@endphp
{!! $name === null ? $c('text', ['site' => $site, 'date' => $date, 'time' => $time]) : $c('text_named', ['name' => $name, 'site' => $site, 'date' => $date, 'time' => $time]) !!}

{!! $device === null ? $t('done', ['date' => $date, 'time' => $time]) : $t('done_on', ['date' => $date, 'time' => $time, 'device' => $device]) !!}

{!! $t('text_warning') !!}

{!! $t('text_account', ['url' => $url]) !!}
