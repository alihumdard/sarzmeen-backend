@component('mail::message')
# {{ $returning ? 'A Reader Came Back' : 'New Newsletter Subscriber' }}

Hello {{ $notifiable->name }},

@if ($returning)
Someone who had previously left the list has signed up again.
@else
Someone signed up for the Sarzameen X newsletter.
@endif

@component('mail::panel')
**Email:** {{ $subscriber->email }}
**Signed up from:** {{ $where }}
**Date:** {{ $subscriber->created_at->format('d M Y, g:i A') }}
@endcomponent

@component('mail::button', ['url' => $actionUrl])
View Subscribers
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent
