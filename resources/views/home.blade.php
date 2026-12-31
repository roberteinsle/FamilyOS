<x-layouts.app :title="$family->name">
    <div>
        <p class="text-sm text-muted">{{ $family->name }}</p>
        <h1 class="text-2xl font-semibold">{{ __('Hello, :name!', ['name' => $me->name]) }}</h1>
    </div>

    <x-push-card />

    {{-- Cards of the active modules (App\Modules\ModuleRegistry). --}}
    @foreach ($widgets as $widget)
        @include($widget['view'], $widget['data'])
    @endforeach
</x-layouts.app>
