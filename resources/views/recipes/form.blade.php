@php
    $title = $recipe->exists ? __('Edit recipe') : __('New recipe');
    $fieldError = fn (string $id, string ...$fields) => $errors->hasAny($fields) ? 'aria-invalid="true" aria-describedby="'.$id.'-error"' : '';
@endphp
<x-layouts.app :title="$title">
    @include('recipes.breadcrumb', ['current' => $title, 'crumbs' => $recipe->exists ? [route('recipes.show', $recipe) => $recipe->title] : []])

    <h1 class="text-2xl font-semibold">{{ $title }}</h1>

    @if ($import ?? null)
        <p class="notice" role="status">{{ __('The recipe was read for you and is not saved yet. Please compare the amounts with the original, then save.') }}</p>
    @elseif (! $recipe->exists)
        <a href="{{ route('recipes.import') }}" class="btn-secondary">{{ __('Import from a link, photo or text') }}</a>
    @endif

    <form method="POST" action="{{ $recipe->exists ? route('recipes.update', $recipe) : route('recipes.store') }}" enctype="multipart/form-data" class="card flex flex-col gap-5" data-busy="{{ __('Saving…') }}">
        @csrf
        @if ($recipe->exists) @method('PUT') @endif
        @if ($import ?? null)<input type="hidden" name="import" value="{{ $import->id }}">@endif

        <div>
            <label for="recipe-title" class="field-label">{{ __('Title') }}</label>
            <input id="recipe-title" name="title" type="text" required maxlength="200" class="input" placeholder="{{ __('e.g. Grandma\'s potato soup') }}" value="{{ old('title', $recipe->title) }}" {!! $fieldError('title', 'title') !!}>
            @error('title')<p id="title-error" class="error">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="recipe-photo" class="field-label">{{ __('Photo (optional)') }}</label>
            @php
                $photoUrl = match (true) {
                    $recipe->image_id !== null => route('recipes.image', ['recipe' => $recipe, 'size' => 'thumb', 'v' => $recipe->image_id]),
                    (bool) ($import ?? null)?->hasImage() => route('recipes.import.image', $import),
                    default => null,
                };
            @endphp
            @if ($photoUrl && ($recipe->image_generated || ($import ?? null)?->image_generated))
                <p class="mb-2 text-sm text-muted">{{ __('Picture created by AI. The real dish may look different.') }}</p>
            @endif
            @if ($photoUrl)
                <img src="{{ $photoUrl }}" alt="{{ __('Photo of :title', ['title' => $recipe->title]) }}" class="mb-3 h-32 rounded-xl border border-line object-cover">
                <label class="mb-2 flex min-h-11 items-center gap-2">
                    <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image')) class="size-5 accent-brand">
                    <span>{{ __('Remove the photo') }}</span>
                </label>
            @endif
            <input id="recipe-photo" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="input file:mr-3 file:rounded-full file:border-0 file:bg-brand-soft file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-strong" {!! $fieldError('image', 'image') !!}>
            @if ($photoUrl)<p class="mt-1 text-sm text-muted">{{ __('Choose a file to replace the photo.') }}</p>@endif
            <p class="mt-1 text-sm text-muted">{{ __('Of the dish or of a handwritten recipe, up to :size MB.', ['size' => intdiv((int) config('familyos.task_images.max_upload_kb'), 1024)]) }}</p>
            @error('image')<p id="image-error" class="error">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="recipe-source" class="field-label">{{ __('Link (optional)') }}</label>
            <input id="recipe-source" name="source_url" type="text" inputmode="url" autocapitalize="none" autocomplete="off" maxlength="2048" class="input" placeholder="https://…" value="{{ old('source_url', $recipe->source_url) }}" {!! $fieldError('source', 'source_url') !!}>
            <p class="mt-1 text-sm text-muted">{{ __('To the video or website the recipe comes from, e.g. TikTok, Instagram or Facebook.') }}</p>
            @error('source_url')<p id="source-error" class="error">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="recipe-ingredients" class="field-label">{{ __('Ingredients, one per line') }}</label>
            <textarea id="recipe-ingredients" name="ingredients_text" rows="8" class="input" placeholder="{{ __('500 g potatoes') }}&#10;{{ __('1 onion (chopped)') }}&#10;{{ __('salt') }}" {!! $fieldError('ingredients', 'ingredients_text') !!}>{{ old('ingredients_text', $recipe->ingredients->map->line()->implode("\n")) }}</textarea>
            @error('ingredients_text')<p id="ingredients-error" class="error">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="recipe-steps" class="field-label">{{ __('Preparation, one step per line') }}</label>
            <textarea id="recipe-steps" name="steps_text" rows="8" class="input" placeholder="{{ __('Peel and dice the potatoes.') }}&#10;{{ __('Simmer for 20 minutes.') }}" {!! $fieldError('steps', 'steps', 'steps.*') !!}>{{ old('steps_text', implode("\n", $recipe->steps)) }}</textarea>
            @if ($errors->hasAny(['steps', 'steps.*']))<p id="steps-error" class="error">{{ $errors->first('steps') ?: $errors->first('steps.*') }}</p>@endif
        </div>

        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
            <div class="col-span-2 sm:col-span-1">
                <label for="recipe-category" class="field-label">{{ __('Category') }}</label>
                <select id="recipe-category" name="category" class="input" {!! $fieldError('category', 'category') !!}>
                    @foreach (\App\Models\Recipe::categoryLabels() as $value => $label)
                        <option value="{{ $value }}" @selected(old('category', $recipe->category) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('category')<p id="category-error" class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="recipe-portions" class="field-label">{{ __('Portions') }}</label>
                <input id="recipe-portions" name="portions" type="number" inputmode="numeric" min="1" max="100" required class="input" value="{{ old('portions', $recipe->portions) }}" {!! $fieldError('portions', 'portions') !!}>
                @error('portions')<p id="portions-error" class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="recipe-minutes" class="field-label">{{ __('Minutes (optional)') }}</label>
                <input id="recipe-minutes" name="prep_minutes" type="number" inputmode="numeric" min="1" max="10000" class="input" value="{{ old('prep_minutes', $recipe->prep_minutes) }}" {!! $fieldError('minutes', 'prep_minutes') !!}>
                @error('prep_minutes')<p id="minutes-error" class="error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label for="recipe-tags" class="field-label">{{ __('Tags (optional)') }}</label>
            <input id="recipe-tags" name="tags_text" type="text" maxlength="500" class="input" placeholder="{{ __('quick, vegetarian') }}" value="{{ old('tags_text', implode(', ', $recipe->tags)) }}" {!! $fieldError('tags', 'tags', 'tags.*') !!}>
            <p class="mt-1 text-sm text-muted">{{ __('Separated by commas. You can filter by them later.') }}</p>
            @if ($errors->hasAny(['tags', 'tags.*']))<p id="tags-error" class="error">{{ $errors->first('tags') ?: $errors->first('tags.*') }}</p>@endif
        </div>

        <div>
            <label for="recipe-description" class="field-label">{{ __('Note (optional)') }}</label>
            <textarea id="recipe-description" name="description" rows="3" maxlength="2000" class="input" placeholder="{{ __('Note, link, …') }}" {!! $fieldError('description', 'description') !!}>{{ old('description', $recipe->description) }}</textarea>
            @error('description')<p id="description-error" class="error">{{ $message }}</p>@enderror
        </div>

        <div class="flex flex-wrap justify-end gap-3">
            <a href="{{ $recipe->exists ? route('recipes.show', $recipe) : route('recipes.index') }}" class="btn-secondary w-auto">{{ __('Cancel') }}</a>
            <button type="submit" class="btn-primary w-auto">{{ __('Save recipe') }}</button>
        </div>
    </form>
</x-layouts.app>
