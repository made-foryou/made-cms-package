{{-- Plain text: nothing here is html, so nothing is escaped. --}}
@php
    $t = fn (string $key, array $replace = []): string => __('made-cms-package::mail.form_submission.'.$key, $replace);
@endphp
{!! $title !!}

@foreach ($rows as $row)
{!! $row['label'] !!}: {!! $row['value'] !!}
@endforeach
@foreach ($texts as $text)

{!! $text['label'] !!}:
{!! $text['value'] !!}
@endforeach

{!! $t('received') !!}: {!! $received !!}
@if ($pageUrl !== null)
{!! $t('page') !!}: {!! $pageUrl !!}
@endif
{!! $t('form') !!}: {!! $form !!}
@if ($replyTo !== null)

{!! $t('reply_note', ['name' => $replyName]) !!}
@endif

{!! $t('kept_nowhere') !!}
