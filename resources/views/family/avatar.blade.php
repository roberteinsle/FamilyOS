@php($heading = $isMe ? __('Profile picture') : __('Profile picture of :name', ['name' => $member->name]))
<x-layouts.app :title="$heading">
    <div>
        <nav class="text-sm text-muted" aria-label="{{ __('You are here') }}">
            <a href="{{ route('family.show') }}" class="text-link inline-flex min-h-11 items-center">{{ __('Family') }}</a>
            <span aria-hidden="true">›</span> <span aria-current="page">{{ $member->name }}</span>
        </nav>
        <h1 class="text-2xl font-semibold">{{ $heading }}</h1>
        <p class="mt-1 text-muted">{{ __('Only your family can see it.') }}</p>
    </div>

    @if (session('status'))
        <p class="notice" role="status">
            @switch(session('status'))
                @case('avatar-saved') {{ __('Profile picture saved.') }} @break
                @case('avatar-removed') {{ __('Profile picture removed.') }} @break
            @endswitch
        </p>
    @endif

    <section class="card">
        <form method="POST" action="{{ route('family.members.avatar.store', $member) }}" enctype="multipart/form-data" data-busy="{{ __('Saving…') }}" data-avatar-form>
            @csrf
            <div class="flex flex-col items-center gap-4 sm:flex-row sm:gap-6">
                <x-avatar :member="$member" class="avatar-lg" aria-hidden="true" data-avatar-preview />
                <div class="w-full min-w-0 flex-1">
                    <label for="avatar-image" class="field-label">{{ __('Photo') }}</label>
                    <input id="avatar-image" name="image" type="file" required accept="image/jpeg,image/png,image/webp" class="file-input"
                           aria-describedby="avatar-hint @error('image') avatar-error @enderror" @error('image') aria-invalid="true" @enderror>
                    <p id="avatar-hint" class="mt-1.5 text-sm text-muted">{{ __('JPEG, PNG or WebP, up to :size MB. The photo is cropped to a square. Location and camera data are removed.', ['size' => intdiv((int) config('familyos.task_images.max_upload_kb'), 1024)]) }}</p>
                    @error('image')<p id="avatar-error" class="error" role="alert">{{ $message }}</p>@enderror
                </div>
            </div>
            <button type="submit" class="btn-primary mt-5">{{ __('Save picture') }}</button>
        </form>

        @if ($member->avatar_id)
            <form method="POST" action="{{ route('family.members.avatar.destroy', $member) }}" class="mt-3 text-center"
                  data-confirm-title="{{ __('Remove profile picture?') }}"
                  data-confirm-text="{{ __('The picture will be deleted. The family sees the initial again.') }}"
                  data-confirm-action="{{ __('Remove picture') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-link min-h-11 text-danger">{{ __('Remove picture') }}</button>
            </form>
        @endif
    </section>
</x-layouts.app>
