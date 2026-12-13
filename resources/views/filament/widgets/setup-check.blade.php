<x-filament-widgets::widget>
    <x-filament::section :heading="__('Setup check')" :description="__('What this instance still needs. Values are never shown, only whether they are set.')">
        <ul style="display: grid; gap: 0.75rem;">
            @foreach ($items as $item)
                <li style="display: flex; gap: 0.75rem; align-items: flex-start;" data-check="{{ $item['key'] }}" data-ok="{{ $item['ok'] ? 'yes' : 'no' }}">
                    <x-filament::badge :color="$item['ok'] ? 'success' : ($item['required'] ? 'danger' : 'gray')">
                        {{ $item['ok'] ? __('OK') : ($item['required'] ? __('Missing') : __('Optional')) }}
                    </x-filament::badge>
                    <div>
                        <p style="font-weight: 600;">{{ $item['label'] }}</p>
                        @unless ($item['ok'])
                            <p style="font-size: 0.875rem; opacity: 0.75;">{{ $item['hint'] }}</p>
                        @endunless
                    </div>
                </li>
            @endforeach
        </ul>
    </x-filament::section>
</x-filament-widgets::widget>
