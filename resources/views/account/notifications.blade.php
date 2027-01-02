<x-layouts.app :title="__('Notifications')">
    <div>
        <h1 class="text-2xl font-semibold">{{ __('Notifications') }}</h1>
        <p class="mt-1 text-muted">{{ __('Choose how you want to hear about what happens in your family.') }}</p>
    </div>

    @if (session('status') === 'notifications-saved')
        <x-toast>{{ __('Saved.') }}</x-toast>
    @endif

    <x-push-card settings />

    @unless ($mailReady)
        <p class="text-sm text-muted">{{ __('Email is only available once a parent has set up a mail account on the family page. Until then, email choices fall back to push.') }}</p>
    @endunless

    <form method="POST" action="{{ route('account.notifications.update') }}" class="card space-y-5" data-busy="{{ __('Saving…') }}">
        @csrf
        @method('PUT')
        @foreach ($types as $type => $label)
            <fieldset>
                <legend class="field-label">{{ $label }}</legend>
                <div class="flex flex-wrap gap-4">
                    @foreach (['push' => __('Push'), 'mail' => __('Email'), 'both' => __('Both'), 'none' => __('Off')] as $channel => $channelLabel)
                        <label class="flex items-center gap-2">
                            <input type="radio" name="preferences[{{ $type }}]" value="{{ $channel }}" @checked($channels[$type] === $channel)>
                            {{ $channelLabel }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
        @error('preferences')<p class="error">{{ $message }}</p>@enderror
        <button type="submit" class="btn-primary">{{ __('Save') }}</button>
    </form>
</x-layouts.app>
