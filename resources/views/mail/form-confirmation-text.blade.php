{{-- Plain text: nothing here is html, so nothing is escaped. --}}
@php
    $t = fn (string $key, array $replace = []): string => __('made-cms-package::mail.form_confirmation.'.$key, $replace);
@endphp
{!! $t('heading') !!}

{!! $intro !!}
@if ($purpose !== null)

{!! $t('purpose_title') !!}
{!! $purpose !!}
@endif

{!! $t('closing') !!}

--
{!! $site !!} · {!! $siteUrl !!}
{!! $t('footer_reason', ['form' => $form, 'host' => $host]) !!}
