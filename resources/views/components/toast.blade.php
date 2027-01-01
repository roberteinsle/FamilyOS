{{-- Short confirmation after an action, gone after a few seconds (resources/js/toast.js). Without JavaScript it stays in the page.
     Only for "it worked"; errors and anything to read carefully use <x-notice>. --}}
<div {{ $attributes->class(['toast']) }} role="status" data-toast>
    <svg class="toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
    <p class="min-w-0 flex-1 break-words" data-toast-text>{{ $slot }}</p>
    <button type="button" class="text-link min-h-11 px-2" data-toast-undo hidden>{{ __('Undo') }}</button>
    <button type="button" class="toast-close btn-icon -my-2 -mr-2" data-toast-close>
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        <span class="sr-only">{{ __('Close') }}</span>
    </button>
</div>
