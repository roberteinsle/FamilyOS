{{-- One shared confirmation for forms with data-confirm-* (resources/js/confirm.js). Without JavaScript the forms submit directly. --}}
<dialog id="confirm-dialog" class="sheet" role="alertdialog" aria-labelledby="confirm-title" aria-describedby="confirm-text">
    <div class="flex items-start justify-between gap-3">
        <h2 id="confirm-title" class="min-w-0 text-lg font-semibold break-words"></h2>
        <button type="button" class="btn-icon -mt-2 -mr-3 text-muted" data-confirm-cancel>
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            <span class="sr-only">{{ __('Close') }}</span>
        </button>
    </div>
    <p id="confirm-text" class="mt-2 break-words text-muted"></p>
    <div class="mt-5 flex flex-wrap justify-end gap-3">
        <button type="button" class="btn-secondary w-auto" data-confirm-cancel autofocus>{{ __('Cancel') }}</button>
        <button type="button" class="btn-danger w-auto" data-confirm-accept></button>
    </div>
</dialog>
