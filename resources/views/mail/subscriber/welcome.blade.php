@component('mail::message')
# Thanks for Subscribing

You are on the Sarzameen X list. We will send you new listings, project
updates and what is happening in the Pakistani property market, without
filling your inbox.

@component('mail::button', ['url' => $siteUrl])
Visit Sarzameen X
@endcomponent

Thanks,<br>
{{ config('app.name') }}

@slot('subcopy')
This went to {{ $email }}. If you did not sign up, reply to this email
and we will take the address off the list.
@endslot
@endcomponent
