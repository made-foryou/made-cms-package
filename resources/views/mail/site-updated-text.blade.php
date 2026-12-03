{{-- Plain text: nothing here is html, so nothing is escaped. --}}
@php
    /** @var \Made\CmsPackage\Support\ReleaseNote $note */
    $t = fn (string $key, array $replace = []): string => __('made-cms-package::mail.update.'.$key, $replace);
    $improved = count($note->improved);
@endphp
{!! $name === null ? $t('greeting') : $t('greeting_named', ['name' => $name]) !!}

{!! $t('heading', ['site' => $site, 'version' => $version]) !!}

{!! $note->title !!}
@if ($note->lead !== '')
{!! $note->lead !!}
@endif
@if ($note->new !== [])

{!! $t('new') !!}
@foreach ($note->new as $item)
- {!! $item->text === '' ? $item->title : $item->title.': '.$item->text !!}
@endforeach
@endif
@if ($improved > 0)

{!! trans_choice('made-cms-package::mail.update.'.($note->new === [] ? 'improved_only' : 'improved'), $improved, ['count' => $improved]) !!}
@endif

{!! $t('text_action') !!}
{!! $url !!}

---
{!! $t('footer_reason', ['site' => $site]) !!}

{!! __('made-cms-package::mail.footer.built') !!} MADE{!! __('made-cms-package::mail.footer.people') !!}
