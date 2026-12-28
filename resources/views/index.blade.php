@extends('inbox::layout')

@section('title', __('inbox::inbox.notifications'))

@section('content')
@include('inbox::partials.styles')
<div class="inbox-page" @if ($channel) data-inbox-live-channel="{{ $channel }}" @endif>
    <main class="inbox-main">
        @if (session('inbox.status'))
            <p class="inbox-flash" role="status">{{ session('inbox.status') }}</p>
        @endif
        @if ($channel)
            <p class="inbox-flash" role="status" data-inbox-live-banner hidden>
                <span data-inbox-live-text>{{ __('inbox::inbox.new_notifications') }}</span>
                <a href="{{ request()->fullUrl() }}">{{ __('inbox::inbox.show_them') }}</a>
            </p>
        @endif

        <div class="inbox-head">
            <div>
                <h1>{{ __('inbox::inbox.notifications') }}</h1>
                <p class="inbox-sub">
                    @if ($unread > 0)
                        {!! __('inbox::inbox.you_have', ['unread' => '<strong>'.e(__('inbox::inbox.n_unread', ['count' => $unread])).'</strong>']) !!}
                    @else
                        {{ __('inbox::inbox.caught_up_sentence') }}
                    @endif
                </p>
            </div>
            <div class="inbox-actions">
                <form method="post" action="{{ route('inbox.read-all') }}">
                    @csrf
                    <button type="submit" class="inbox-btn inbox-btn--quiet" @disabled($unread === 0)>
                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m1.5 8.5 3 3 6-7"/><path d="m8 11.5 6-7"/></svg>
                        {{ __('inbox::inbox.mark_all_read') }}
                    </button>
                </form>
                <a class="inbox-btn inbox-btn--quiet" href="{{ route('inbox.preferences') }}">
                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M2 4h7M13 4h1M2 12h1M7 12h7"/><circle cx="11" cy="4" r="2"/><circle cx="5" cy="12" r="2"/></svg>
                    {{ __('inbox::inbox.preferences') }}
                </a>
            </div>
        </div>

        <div class="inbox-toolbar">
            <nav class="inbox-tabs" aria-label="{{ __('inbox::inbox.show') }}">
                <a href="{{ route('inbox.index', array_filter(['type' => $type])) }}" @if ($filter === 'all') aria-current="page" @endif>{{ __('inbox::inbox.all') }}</a>
                <a href="{{ route('inbox.index', array_filter(['filter' => 'unread', 'type' => $type])) }}" @if ($filter === 'unread') aria-current="page" @endif>
                    {{ __('inbox::inbox.unread') }} @if ($unread > 0)<span class="inbox-count">{{ $unread > 99 ? '99+' : $unread }}</span>@endif
                </a>
            </nav>

            @if (count($types) > 1 || $type !== null)
                <form class="inbox-filter" method="get" action="{{ route('inbox.index') }}" data-inbox-filter>
                    @if ($filter === 'unread')
                        <input type="hidden" name="filter" value="unread">
                    @endif
                    <label class="inbox-sr" for="inbox-type">{{ __('inbox::inbox.type') }}</label>
                    <select id="inbox-type" name="type">
                        <option value="">{{ __('inbox::inbox.all_types') }}</option>
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="inbox-btn inbox-btn--quiet" data-inbox-filter-button>{{ __('inbox::inbox.filter') }}</button>
                </form>
            @endif
        </div>

        @forelse ($groups as $day => $items)
            <section class="inbox-day" aria-labelledby="inbox-day-{{ $loop->index }}">
                <h2 id="inbox-day-{{ $loop->index }}">{{ $day }}</h2>
                <ul class="inbox-list">
                    @foreach ($items as $notification)
                        @php($message = $notification->message())
                        <li @class(['inbox-item', 'inbox-unread' => $notification->isUnread()]) data-inbox-type="{{ $notification->type }}">
                            @include('inbox::partials.avatar', ['message' => $message])
                            <div class="inbox-body">
                                <a class="inbox-title" href="{{ route('inbox.open', $notification->id) }}">
                                    @if ($notification->isUnread())<span class="inbox-sr">{{ __('inbox::inbox.unread_label') }} </span>@endif{{ $message->title }}
                                </a>
                                @if ($message->body !== null)
                                    <p class="inbox-text">{{ $message->body }}</p>
                                @endif
                                <div class="inbox-meta">
                                    @if ($message->actor !== null)
                                        <span>{{ $message->actor }}</span>
                                    @endif
                                    <time datetime="{{ $notification->created_at->toIso8601String() }}" title="{{ $notification->created_at->copy()->setTimezone(\Ruvelo\Inbox\Inbox::timezone())->toDayDateTimeString() }}">{{ $notification->created_at->diffForHumans() }}</time>
                                    <span class="inbox-chip">{{ \Ruvelo\Inbox\Inbox::typeLabel($notification->type, $notification->data) }}</span>
                                </div>
                            </div>
                            <div class="inbox-tools">
                                @if ($notification->isUnread())
                                    <form method="post" action="{{ route('inbox.read', $notification->id) }}">
                                        @csrf
                                        <button type="submit" class="inbox-icon" title="{{ __('inbox::inbox.mark_read') }}">
                                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 8.5 3 3 7-7"/></svg>
                                            <span class="inbox-sr">{{ __('inbox::inbox.mark_read_named', ['title' => $message->title]) }}</span>
                                        </button>
                                    </form>
                                @else
                                    <form method="post" action="{{ route('inbox.unread', $notification->id) }}">
                                        @csrf
                                        <button type="submit" class="inbox-icon" title="{{ __('inbox::inbox.mark_unread') }}">
                                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="8" cy="8" r="3.25"/></svg>
                                            <span class="inbox-sr">{{ __('inbox::inbox.mark_unread_named', ['title' => $message->title]) }}</span>
                                        </button>
                                    </form>
                                @endif
                                <form method="post" action="{{ route('inbox.destroy', $notification->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inbox-icon inbox-icon--danger" title="{{ __('inbox::inbox.delete') }}">
                                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 4h11M6.5 4V2.5h3V4M4 4l.6 9.5h6.8L12 4"/></svg>
                                        <span class="inbox-sr">{{ __('inbox::inbox.delete_named', ['title' => $message->title]) }}</span>
                                    </button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <div class="inbox-empty">
                <span class="inbox-empty-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                </span>
                @if ($type !== null)
                    <h2>{{ __('inbox::inbox.'.($filter === 'unread' ? 'nothing_of_type_unread' : 'nothing_of_type')) }}</h2>
                    <p><a href="{{ route('inbox.index', array_filter(['filter' => $filter === 'unread' ? 'unread' : null])) }}">{{ __('inbox::inbox.show_every_type') }}</a></p>
                @elseif ($filter === 'unread')
                    <h2>{{ __('inbox::inbox.caught_up') }}</h2>
                    <p>{{ __('inbox::inbox.nothing_unread') }} <a href="{{ route('inbox.index') }}">{{ __('inbox::inbox.see_everything') }}</a></p>
                @else
                    <h2>{{ __('inbox::inbox.no_notifications') }}</h2>
                    <p>{{ __('inbox::inbox.no_notifications_hint') }}</p>
                @endif
            </div>
        @endforelse

        @if ($notifications->hasPages())
            <nav class="inbox-pages" aria-label="{{ __('inbox::inbox.pages') }}">
                <span>{{ __('inbox::inbox.page_of', ['page' => $notifications->currentPage(), 'pages' => $notifications->lastPage()]) }}</span>
                <div>
                    @if (! $notifications->onFirstPage())
                        <a class="inbox-btn inbox-btn--quiet" href="{{ $notifications->previousPageUrl() }}" rel="prev">{{ __('inbox::inbox.newer') }}</a>
                    @endif
                    @if ($notifications->hasMorePages())
                        <a class="inbox-btn inbox-btn--quiet" href="{{ $notifications->nextPageUrl() }}" rel="next">{{ __('inbox::inbox.older') }}</a>
                    @endif
                </div>
            </nav>
        @endif
    </main>
</div>
<script @if (\Illuminate\Support\Facades\Vite::cspNonce()) nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}" @endif>
    // New notifications while the page is open: say so, without moving the list under the reader.
    document.querySelectorAll('[data-inbox-live-channel]').forEach((page) => {
        const one = @js(trans_choice('inbox::inbox.new_count', 1, ['count' => ':count'])), many = @js(trans_choice('inbox::inbox.new_count', 2, ['count' => ':count']));
        let fresh = 0;
        const listen = () => {
            if (page.dataset.inboxLive || !window.Echo || typeof window.Echo.private !== 'function') return;
            page.dataset.inboxLive = '1';
            window.Echo.private(page.dataset.inboxLiveChannel).listen('.inbox.changed', (e) => {
                if (!e || e.reason !== 'created') return;
                fresh += 1;
                const banner = page.querySelector('[data-inbox-live-banner]');
                if (!banner) return;
                banner.querySelector('[data-inbox-live-text]').textContent = (fresh === 1 ? one : many).replace(':count', fresh);
                banner.hidden = false;
            });
        };
        listen();
        window.addEventListener('load', listen, { once: true });
    });

    // The type filter applies as soon as you pick one.
    document.querySelectorAll('[data-inbox-filter]').forEach((form) => {
        form.querySelector('[data-inbox-filter-button]')?.setAttribute('hidden', '');
        form.querySelector('select')?.addEventListener('change', () => form.submit());
    });
</script>
@endsection
