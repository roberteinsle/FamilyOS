<x-layouts.app :title="__('Invitation')">
    <div class="card mx-auto w-full max-w-md">
        <h1 class="text-2xl font-semibold">{{ __('Join :family', ['family' => $familyName]) }}</h1>
        <p class="mt-2 text-muted">{{ __('You have been invited as :name. We will send a sign-in link to the invited email address.', ['name' => $memberName]) }}</p>

        <form method="POST" action="{{ route('invitation.send', $token) }}" class="mt-6" data-busy="{{ __('Sending…') }}">
            @csrf
            <button type="submit" class="btn-primary">{{ __('Accept invitation') }}</button>
        </form>
    </div>
</x-layouts.app>
