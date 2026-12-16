@component('mail::message')
{!! nl2br(e($campaign->body)) !!}

@component('mail::button', ['url' => $siteUrl])
Visit Sarzameen X
@endcomponent

Thanks,<br>
{{ config('app.name') }}

@slot('subcopy')
You are receiving this because you subscribed to the Sarzameen X
newsletter. [Unsubscribe]({{ $unsubscribeUrl }}) at any time.
@endslot
@endcomponent
