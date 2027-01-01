{{-- Banner on a page. Types: info (default), success, error; each has its own icon, so the meaning never depends on the color alone. --}}
@props(['type' => 'info'])
<div {{ $attributes->class(['notice', 'notice-success' => $type === 'success', 'notice-error' => $type === 'error'])->merge(['role' => $type === 'error' ? 'alert' : 'status']) }}>
    <svg class="mt-px size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        @switch($type)
            @case('success') <circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/> @break
            @case('error') <path d="M12 4 2.5 20h19z"/><path d="M12 10v4M12 17h.01"/> @break
            @default <circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>
        @endswitch
    </svg>
    <div class="min-w-0 flex-1 break-words" data-notice-text>{{ $slot }}</div>
</div>
