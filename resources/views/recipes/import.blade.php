@php
    $fieldError = fn (string $id, string $field) => $errors->has($field) ? 'aria-invalid="true" aria-describedby="'.$id.'-error"' : '';
    $title = __('Import a recipe');
@endphp
<x-layouts.app :title="$title">
    @include('recipes.breadcrumb', ['current' => $title])

    <h1 class="text-2xl font-semibold">{{ $title }}</h1>

    @if ($failed)
        <div class="card border-danger" role="alert">
            <h2 class="text-lg font-semibold">{{ __('That did not work') }}</h2>
            <p class="mt-1">{{ $failed->errorMessage() }}</p>
            @if ($failed->source_url)<p class="mt-2 text-sm break-all text-muted">{{ $failed->source_url }}</p>@endif
        </div>
    @endif
    @error('import')<p class="error" role="alert">{{ $message }}</p>@enderror

    @if ($imports->isNotEmpty())
        <section class="card">
            <h2 class="text-lg font-semibold">{{ __('Not saved yet') }}</h2>
            <ul class="mt-2 divide-y divide-line">
                @foreach ($imports as $import)
                    <li class="flex items-center justify-between gap-3 py-2">
                        <div class="min-w-0">
                            <p class="font-medium break-words">{{ $import->draft['title'] ?? parse_url((string) $import->source_url, PHP_URL_HOST) ?: ($import->kind === 'photo' ? __('Photo') : __('Text')) }}</p>
                            @if ($import->status === \App\Models\RecipeImport::READY)
                                <a href="{{ route('recipes.create', ['import' => $import->id]) }}" class="btn-link inline-block py-2">{{ __('Check and save') }}</a>
                            @elseif ($import->status === \App\Models\RecipeImport::READING)
                                <a href="{{ route('recipes.import.show', $import->id) }}" class="btn-link inline-block py-2">{{ __('Reading the recipe…') }}</a>
                            @else
                                <p class="text-sm text-danger">{{ $import->errorMessage() }}</p>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('recipes.import.destroy', $import->id) }}"
                              @if ($import->draft !== null)
                                  data-confirm-title="{{ __('Discard the recipe?') }}"
                                  data-confirm-text="{{ __(':title was read but not saved. To get it back, you have to import it again.', ['title' => $import->draft['title']]) }}"
                                  data-confirm-action="{{ __('Discard recipe') }}"
                              @endif>
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-link min-h-11 text-danger">{{ __('Discard') }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="card">
        <h2 class="text-lg font-semibold">{{ __('From a link') }}</h2>
        <form method="POST" action="{{ route('recipes.import.store') }}" class="mt-3 space-y-4" data-busy="{{ __('Reading…') }}">
            @csrf
            <div>
                <label for="import-url" class="field-label">{{ __('Link to the recipe') }}</label>
                <input id="import-url" name="url" type="text" inputmode="url" autocapitalize="none" autocomplete="off" required maxlength="2048" class="input" placeholder="https://…" value="{{ old('url', $failed?->source_url) }}" {!! $fieldError('import-url', 'url') !!}>
                <p class="mt-1 text-sm text-muted">{{ __('Of a web page or a video on TikTok, Instagram or Facebook. Copy the link there and paste it here.') }}</p>
                @error('url')<p id="import-url-error" class="error">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn-primary">{{ __('Read recipe') }}</button>
        </form>
    </section>

    @if ($aiAvailable)
        <section class="card">
            <h2 class="text-lg font-semibold">{{ __('From a photo') }}</h2>
            <form method="POST" action="{{ route('recipes.import.store') }}" enctype="multipart/form-data" class="mt-3 space-y-4" data-busy="{{ __('Reading…') }}">
                @csrf
                <div>
                    <label for="import-image" class="field-label">{{ __('Photo of the recipe') }}</label>
                    <input id="import-image" name="image" type="file" required accept="image/jpeg,image/png,image/webp" class="input file:mr-3 file:rounded-full file:border-0 file:bg-brand-soft file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-strong" {!! $fieldError('import-image', 'image') !!}>
                    <p class="mt-1 text-sm text-muted">{{ __('A cookbook page, a handwritten card or a screenshot.') }}</p>
                    @error('image')<p id="import-image-error" class="error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn-secondary">{{ __('Read recipe') }}</button>
            </form>
        </section>

        <section class="card">
            <h2 class="text-lg font-semibold">{{ __('From a text') }}</h2>
            <form method="POST" action="{{ route('recipes.import.store') }}" class="mt-3 space-y-4" data-busy="{{ __('Reading…') }}">
                @csrf
                <div>
                    <label for="import-text" class="field-label">{{ __('Text of the recipe') }}</label>
                    <textarea id="import-text" name="text" rows="6" required maxlength="{{ \App\Http\Requests\RecipeImportRequest::MAX_TEXT }}" class="input" {!! $fieldError('import-text', 'text') !!}>{{ old('text') }}</textarea>
                    <p class="mt-1 text-sm text-muted">{{ __('For example the description below a video.') }}</p>
                    @error('text')<p id="import-text-error" class="error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn-secondary">{{ __('Read recipe') }}</button>
            </form>
        </section>
        <p class="text-sm text-muted">{{ __('Texts, photos and pages without recipe data are sent to the AI provider your family chose. Nothing else about your family is sent.') }}</p>
    @else
        <section class="card">
            <h2 class="text-lg font-semibold">{{ __('Videos, photos, texts and more') }}</h2>
            <p class="mt-1 text-muted">{{ __('Many recipe websites work right away. For videos, photos, texts and all other pages your family needs its own AI key.') }}</p>
            @if ($me->isParent())
                <a href="{{ route('family.show') }}#family-ai" class="btn-secondary mt-4">{{ __('Set up the AI key') }}</a>
            @else
                <p class="mt-2 text-sm text-muted">{{ __('A parent can add it on the family page.') }}</p>
            @endif
        </section>
    @endif
</x-layouts.app>
