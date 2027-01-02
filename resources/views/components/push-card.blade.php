{{-- Notifications on this device. Filled in by resources/js/push.js; stays hidden without JavaScript or push keys.
     Home page: only asks to turn them on. With "settings" (account page): always shows the state and the switch. --}}
@props(['settings' => false])
<section id="push-card" class="card" data-push-user="{{ auth()->id() }}" @if ($settings) data-push-settings @endif hidden>
    <h2 class="text-lg font-semibold">{{ $settings ? __('This device') : __('Notifications') }}</h2>
    <div data-push-state="off" hidden>
        <p class="mt-1 text-muted">{{ __('Get a message on this device when someone finishes a task you created.') }}</p>
        <button type="button" class="btn-primary mt-3" data-push-action="on">{{ __('Turn on notifications') }}</button>
    </div>
    <div data-push-state="on" hidden>
        <p class="mt-1 text-muted" role="status">{{ __('Notifications are on for this device.') }}</p>
        @if ($settings)
            <button type="button" class="btn-secondary mt-3" data-push-action="off">{{ __('Turn off') }}</button>
        @endif
    </div>
    <p data-push-state="install" class="mt-1 text-muted" hidden>{{ __('On iPhone and iPad, notifications only work in the installed app: tap Share, then "Add to Home Screen", and open :app from there.', ['app' => config('app.name')]) }}</p>
    <p data-push-state="denied" class="mt-1 text-muted" hidden>{{ __('Notifications are blocked for this site. You can allow them in your browser or system settings.') }}</p>
    <div data-push-state="error" hidden>
        <p class="error" role="alert">{{ __('That did not work. Please try again later.') }}</p>
        <button type="button" class="btn-secondary mt-3" data-push-action="retry">{{ __('Try again now') }}</button>
    </div>
</section>
