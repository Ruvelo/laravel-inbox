@php($md = fn (?string $text) => \Ruvelo\Inbox\Digests\DigestSummary::markdown($text))
<x-mail::message>
# {{ $summary->subject() }}

{{ trans_choice('inbox::inbox.digest.intro', $summary->total, ['period' => $summary->period()]) }}

@foreach ($summary->groups as $group)
## {{ $md($group['label']) }} ({{ $group['count'] }})

@foreach ($group['notifications'] as $notification)
@php($message = $notification->message())
@php($link = $openRoute ? route('inbox.open', $notification->id) : $message->url)
- @if ($link !== null)[{{ $md($message->title) }}]({{ $link }})@else**{{ $md($message->title) }}**@endif
@if ($message->excerpt(140) !== null)
  {{ $md($message->excerpt(140)) }}
@endif
@endforeach

@endforeach
@if ($summary->more() > 0)
{{ __('inbox::inbox.digest.more', ['count' => $summary->more()]) }}

@endif
<x-mail::button :url="$inboxUrl">
{{ __('inbox::inbox.digest.open') }}
</x-mail::button>

@if ($preferencesUrl !== null)
<small>{{ __('inbox::inbox.digest.why', ['frequency' => ((array) __('inbox::inbox.digest.frequencies'))[$summary->frequency] ?? $summary->frequency]) }} [{{ __('inbox::inbox.digest.change') }}]({{ $preferencesUrl }}).</small>
@endif
</x-mail::message>
