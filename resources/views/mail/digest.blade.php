@php($md = fn (?string $text) => \Ruvelo\Inbox\Digests\DigestSummary::markdown($text))
<x-mail::message>
# {{ $summary->subject() }}

{{ $summary->total === 1 ? 'One notification came in' : $summary->total.' notifications came in' }} {{ $summary->period() }} that you haven’t read yet.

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
…and {{ $summary->more() }} more.

@endif
<x-mail::button :url="$inboxUrl">
Open your inbox
</x-mail::button>

@if ($preferencesUrl !== null)
<small>You get this email {{ $summary->frequency }} because you asked for it. [Change or stop it]({{ $preferencesUrl }}).</small>
@endif
</x-mail::message>
