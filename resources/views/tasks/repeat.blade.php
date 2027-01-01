{{--
    Choice "Repeat" of a task: quick picks or an own number of days, which shows only when it is
    chosen (app.css). $days: current value, $key: keeps the ids on the page unique.
--}}
@php
    $presets = \App\Models\Task::REPEAT_PRESETS;
    $choice = $days === null ? '' : (in_array($days, $presets, true) ? (string) $days : 'custom');
    $choice = ($old ?? false) ? (string) old('repeat', $choice) : $choice;
    $custom = ($old ?? false) ? old('repeat_custom') : ($choice === 'custom' ? $days : '');
@endphp
<fieldset class="repeat-field" data-repeat-field>
    <legend class="field-label">{{ __('Repeat') }}</legend>
    <div class="flex flex-wrap items-center gap-2">
        @foreach (['' => __('Never')] + collect($presets)->mapWithKeys(fn (int $n) => [$n => \Illuminate\Support\Str::ucfirst(\App\Models\Task::repeatText($n))])->all() + ['custom' => __('Other interval')] as $value => $label)
            <label class="choice-chip">
                <input type="radio" name="repeat" value="{{ $value }}" class="sr-only" @checked($choice === (string) $value)>
                <span>{{ $label }}</span>
            </label>
        @endforeach
    </div>
    <div class="repeat-custom mt-3">
        <label for="repeat-custom-{{ $key }}" class="field-label">{{ __('Number of days') }}</label>
        <input id="repeat-custom-{{ $key }}" name="repeat_custom" type="number" inputmode="numeric" min="1" max="{{ \App\Models\Task::MAX_REPEAT_DAYS }}" step="1" class="input max-w-32" value="{{ $custom }}">
    </div>
    <p class="mt-1 text-sm text-muted">{{ __('Once ticked off, the task comes back with its next date.') }}</p>
    @if ($old ?? false)
        @error('repeat_days')<p class="error">{{ $message }}</p>@enderror
    @endif
</fieldset>
