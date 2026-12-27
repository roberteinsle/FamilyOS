<x-layouts.app :title="__('Create your family')">
    <div class="card mx-auto w-full max-w-md">
        <h1 class="text-2xl font-semibold">{{ __('Create your family') }}</h1>
        <p class="mt-2 text-muted">{{ __('Give your family a name. You can add the others in the next step.') }}</p>

        <form method="POST" action="{{ route('family.store') }}" class="mt-6 space-y-4" data-busy="{{ __('Saving…') }}">
            @csrf
            <div>
                <label for="family_name" class="field-label">{{ __('Family name') }}</label>
                <input id="family_name" name="family_name" type="text" required maxlength="100" value="{{ old('family_name') }}"
                       class="input" placeholder="{{ __('e.g. Family Mustermann') }}" autofocus>
                @error('family_name')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="name" class="field-label">{{ __('Your first name') }}</label>
                <input id="name" name="name" type="text" required maxlength="50" value="{{ old('name') }}" class="input" autocomplete="given-name">
                @error('name')<p class="error">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn-primary">{{ __('Create family') }}</button>
        </form>
    </div>
</x-layouts.app>
