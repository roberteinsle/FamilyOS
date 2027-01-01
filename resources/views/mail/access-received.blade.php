<x-mail::message>
# {{ __('Thank you for your request, :name', ['name' => $firstName]) }}

{{ $decider === null
    ? __('Your email address is confirmed. You get the invitation link to :app as soon as the invitation is approved.', ['app' => config('app.name')])
    : __('Your email address is confirmed. You get the invitation link to :app as soon as :name has approved the invitation.', ['app' => config('app.name'), 'name' => $decider]) }}

{{ __('You do not need to do anything until then.') }}

@include('mail.partials.legal')
</x-mail::message>
