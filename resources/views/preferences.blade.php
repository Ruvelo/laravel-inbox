@extends($inboxLayout)

@section('title', __('inbox::inbox.preferences_title'))

@section($inboxSection)
@include('inbox::partials.styles')
<div class="inbox-page">
    <main class="inbox-main">
        @if (session('inbox.status'))
            <p class="inbox-flash" role="status">{{ session('inbox.status') }}</p>
        @endif

        <div class="inbox-head">
            <div>
                <h1>{{ __('inbox::inbox.preferences_title') }}</h1>
                <p class="inbox-prefs-intro">{{ __('inbox::inbox.preferences_intro') }}</p>
            </div>
            <div class="inbox-actions">
                <a class="inbox-btn inbox-btn--quiet" href="{{ route('inbox.index') }}">{{ __('inbox::inbox.back') }}</a>
            </div>
        </div>

        @if ($groups === [] && $digest === null)
            <div class="inbox-empty">
                <span class="inbox-empty-mark" aria-hidden="true">
                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" aria-hidden="true"><path d="M2 4h7M13 4h1M2 12h1M7 12h7"/><circle cx="11" cy="4" r="2"/><circle cx="5" cy="12" r="2"/></svg>
                </span>
                <h2>{{ __('inbox::inbox.nothing_to_set') }}</h2>
                <p>{{ __('inbox::inbox.nothing_to_set_hint') }}</p>
            </div>
        @else
            <form method="post" action="{{ route('inbox.preferences.update') }}">
                @csrf
                @method('PUT')

                @if ($digest !== null)
                    <section class="inbox-prefs-group" aria-labelledby="inbox-digest-title">
                        <h2 id="inbox-digest-title">{{ __('inbox::inbox.digest_title') }}</h2>
                        <fieldset class="inbox-digest">
                            <legend class="inbox-prefs-desc">{{ __('inbox::inbox.digest_description') }}</legend>
                            @foreach (['none', 'daily', 'weekly'] as $value)
                                @if ($value === 'none' || in_array($value, $frequencies, true))
                                    <label class="inbox-digest-option">
                                        <input type="radio" name="digest" value="{{ $value }}" @checked($digest === $value)>
                                        <span>{{ __('inbox::inbox.digest_options.'.$value) }}</span>
                                    </label>
                                @endif
                            @endforeach
                        </fieldset>
                    </section>
                @endif

                @foreach ($groups as $group => $types)
                    <section class="inbox-prefs-group" @if ($group !== '') aria-labelledby="inbox-group-{{ $loop->index }}" @endif>
                        @if ($group !== '')
                            <h2 id="inbox-group-{{ $loop->index }}">{{ $group }}</h2>
                        @endif
                        <table class="inbox-prefs">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('inbox::inbox.notification') }}</th>
                                    @foreach ($channels as $channel)
                                        <th scope="col" class="inbox-prefs-channel">{{ \Ruvelo\Inbox\Inbox::channelLabel($channel) }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($types as $type)
                                    <tr>
                                        <th scope="row" id="{{ $type->id() }}">
                                            <span class="inbox-prefs-label">
                                                {{ $type->label }}
                                                @if ($type->required)
                                                    <span class="inbox-chip inbox-chip--accent">{{ __('inbox::inbox.always_on') }}</span>
                                                @endif
                                            </span>
                                            @if ($type->description !== null)
                                                <span class="inbox-prefs-desc">{{ $type->description }}</span>
                                            @endif
                                        </th>
                                        @foreach ($channels as $channel)
                                            <td class="inbox-prefs-channel">
                                                @if ($type->allows($channel))
                                                    @php($on = $choices[$type->key][$channel] ?? $type->defaultFor($channel))
                                                    <span class="inbox-switch">
                                                        @unless ($type->required)
                                                            <input type="hidden" name="prefs[{{ $type->id() }}][{{ $channel }}]" value="0">
                                                        @endunless
                                                        <input type="checkbox" role="switch"
                                                               name="prefs[{{ $type->id() }}][{{ $channel }}]" value="1"
                                                               aria-label="{{ \Ruvelo\Inbox\Inbox::channelLabel($channel) }}: {{ $type->label }}"
                                                               @checked($on) @disabled($type->required)>
                                                    </span>
                                                @else
                                                    <span class="inbox-none" title="{{ __('inbox::inbox.not_available') }}">–<span class="inbox-sr">{{ __('inbox::inbox.not_available') }}</span></span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </section>
                @endforeach

                <div class="inbox-prefs-save">
                    <button type="submit" class="inbox-btn">{{ __('inbox::inbox.save') }}</button>
                    @if (collect($groups)->flatten()->contains(fn ($type) => $type->required))
                        <p>{{ __('inbox::inbox.always_on_note') }}</p>
                    @endif
                </div>
            </form>
        @endif
    </main>
</div>
@endsection
