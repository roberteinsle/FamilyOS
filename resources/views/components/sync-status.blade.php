{{-- State of changes on their way to the server, on the task page and the home page card (resources/js/sync-status.js). --}}
<div id="sync-status" {{ $attributes->class(['sync-status']) }}
     data-uploading="{{ __('Uploading photo :current of :total') }}"
     data-photos-done="{{ __('Task and photos saved.') }}"
     data-task-added="{{ __('Task added.') }}"
     data-task-repeats="{{ __('Done. The task comes back with its next date.') }}"
     data-create-rejected="{{ __('The task ":title" was not saved: :reason Your text is still in the form for a new task.') }}"
     data-photos-again="{{ __('Please choose its photos again.') }}"
     data-photo-rejected="{{ __('The photo ":name" was not saved: :reason') }}"
     data-change-rejected="{{ __('Your last change was not saved: :reason') }}"
     data-gone="{{ __('Someone has deleted the task in the meantime.') }}"
     data-too-large="{{ __('The file is too large.') }}"
     data-refused="{{ __('The server did not accept it.') }}">
    <x-notice id="offline-notice" hidden>{{ __('You are offline. Your changes are saved on this device and sent as soon as you are back online.') }}</x-notice>
    <x-notice type="error" data-sync-waiting hidden>
        <p>{{ __('The server has a problem, your last changes are not saved there yet. They stay on this device and are sent again automatically.') }}</p>
        <button type="button" class="text-link min-h-11" data-sync-retry>{{ __('Try again now') }}</button>
    </x-notice>
    <x-notice type="error" data-sync-error hidden></x-notice>
    <div class="rounded-xl border border-line bg-surface px-4 py-3 text-sm" data-sync-upload hidden>
        <div class="flex items-baseline justify-between gap-3">
            <p class="font-medium" role="status" data-upload-text></p>
            <span class="text-muted tabular-nums" aria-hidden="true" data-upload-percent></span>
        </div>
        <progress class="upload-bar" max="100" value="0" aria-label="{{ __('Upload progress') }}"></progress>
    </div>
</div>
