{{-- Plain text: nothing here is html, so nothing is escaped. --}}
@php
    $t = fn (string $key, array $replace = []): string => __('made-cms-package::mail.form_test.'.$key, $replace);
@endphp
{!! $title !!}

{!! $intro !!}

@foreach ($forms as $form)
- {!! $form !!}
@endforeach

{!! $t('spam_title') !!} {!! $t('spam') !!}

{!! $t('nothing') !!}

---
{!! $t('footer_reason', ['host' => $host]) !!}

{!! __('made-cms-package::mail.footer.built') !!} MADE{!! __('made-cms-package::mail.footer.people') !!}
