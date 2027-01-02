<x-layouts.app :title="__('Your data')">
    <div>
        <h1 class="text-2xl font-semibold">{{ __('Your data') }}</h1>
        <p class="mt-1 text-muted">{{ __('Take your family\'s data with you or delete it.') }}</p>
    </div>

    @if (session('status'))
        <x-notice type="success">
            @switch(session('status'))
                @case('family-deletion-requested') {{ __('Your family will be deleted. You can still undo this.') }} @break
                @case('family-deletion-cancelled') {{ __('Your family will not be deleted.') }} @break
            @endswitch
        </x-notice>
    @endif

    @if ($family?->deletion_requested_at)
        <section class="card border-danger" role="alert">
            <h2 class="text-lg font-semibold text-danger">{{ __('Family will be deleted') }}</h2>
            <p class="mt-2">{{ __(':family and everything in it will be deleted for good on :date.', ['family' => $family->name, 'date' => $family->deletionDueAt()->timezone('Europe/Berlin')->locale(app()->getLocale())->isoFormat('LL')]) }}</p>
            @if ($member->isParent())
                <form method="POST" action="{{ route('family.deletion.destroy') }}" class="mt-4">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-primary">{{ __('Keep the family') }}</button>
                </form>
            @endif
        </section>
    @endif

    @if ($member?->isParent())
        <section class="card">
            <h2 class="text-lg font-semibold">{{ __('Export') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('Download everything your family stored as a JSON file: members, invitations and the data of every module.') }}</p>
            <a href="{{ route('account.export') }}" data-download class="btn-secondary mt-4">{{ __('Download export') }}</a>
        </section>

        @unless ($family->deletion_requested_at)
            <section class="card">
                <h2 class="text-lg font-semibold">{{ __('Delete family') }}</h2>
                <p class="mt-1 text-sm text-muted">{{ __('Deletes the family, all members and everything stored in it after :days days. Until then, any parent can undo it. Accounts stay; everyone can delete their own.', ['days' => \App\Models\Family::DELETION_GRACE_DAYS]) }}</p>
                <form method="POST" action="{{ route('family.deletion.store') }}" class="mt-4 space-y-4" data-busy="{{ __('One moment…') }}">
                    @csrf
                    <div>
                        <label for="family-confirmation" class="field-label">{{ __('Type the family name to confirm: :name', ['name' => $family->name]) }}</label>
                        <input id="family-confirmation" name="confirmation" type="text" required maxlength="255" autocomplete="off" class="input">
                        @if ($errors->has('confirmation') && old('_form') === 'family')<p class="error">{{ $errors->first('confirmation') }}</p>@endif
                    </div>
                    <input type="hidden" name="_form" value="family">
                    <button type="submit" class="btn-secondary text-danger">{{ __('Delete family') }}</button>
                </form>
            </section>
        @endunless
    @endif

    <section class="card">
        <h2 class="text-lg font-semibold">{{ __('Delete account') }}</h2>
        <p class="mt-1 text-sm text-muted">{{ __('Deletes your account, profile picture, passkeys and notification settings right away. Your name stays in the family as a member without an account. If nobody else in your family has an account, the family is deleted too.') }}</p>
        @error('account')<p class="error" role="alert">{{ $message }}</p>@enderror
        <form method="POST" action="{{ route('account.destroy') }}" class="mt-4 space-y-4" data-logout data-busy="{{ __('One moment…') }}">
            @csrf
            @method('DELETE')
            <div>
                <label for="account-confirmation" class="field-label">{{ __('Type your email address to confirm: :email', ['email' => $user->email]) }}</label>
                <input id="account-confirmation" name="confirmation" type="email" required maxlength="255" autocomplete="off" class="input">
                @if ($errors->has('confirmation') && old('_form') === 'account')<p class="error">{{ $errors->first('confirmation') }}</p>@endif
            </div>
            <input type="hidden" name="_form" value="account">
            <button type="submit" class="btn-secondary text-danger">{{ __('Delete account') }}</button>
        </form>
    </section>
</x-layouts.app>
