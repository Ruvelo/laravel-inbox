{{--
    Both pages extend this. Without a layout of yours (INBOX_LAYOUT or
    RUVELO_LAYOUT) they stand on their own; with one, they sit inside that
    layout's `section`, under your header, in your colours. The older
    setting, a view name in `inbox.layout` with `inbox.section` beside it,
    works as it always has, in the house colours.
--}}
@php
    $inboxLegacy = is_string(config('inbox.layout')) && config('inbox.layout') !== '' ? config('inbox.layout') : null;
    $inboxHost = $inboxLegacy === null ? config('inbox.layout.view') : null;
@endphp
@if ($inboxLegacy)
    @section(config('inbox.section', 'content'))
        @yield('content')
    @overwrite
@elseif ($inboxHost)
    @if ($inboxHead = config('inbox.layout.head_section'))
        @section($inboxHead)
            {!! View::yieldContent($inboxHead) !!}
            @include('inbox::partials.styles', ['embedded' => true, 'inboxInHead' => true])
        @overwrite
    @endif
    {{-- The page's own `content` (styles included, unless they went in your head section) is printed in this frame first, so your section may be called `content` too. --}}
    @section(config('inbox.layout.section', 'content'))
        <div class="ruvelo-inbox ruvelo-inbox--embedded">
            @yield('content')
        </div>
    @overwrite
@endif
@extends($inboxLegacy ?: ($inboxHost ?: 'inbox::standalone'))
