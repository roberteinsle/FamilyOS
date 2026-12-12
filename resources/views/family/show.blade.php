<x-layouts.app :title="__('Family')">
    <h1 class="text-2xl font-semibold">{{ $family->name }}</h1>

    @if (session('status'))
        <p class="notice" role="status">
            @switch(session('status'))
                @case('family-created') {{ __('Your family is ready. Add the others now.') }} @break
                @case('member-added') {{ __('Member added.') }} @break
                @case('member-removed') {{ __('Member removed.') }} @break
                @case('invitation-sent') {{ __('Invitation sent.') }} @break
            @endswitch
        </p>
    @endif
    @if ($family->deletion_requested_at)
        <p class="error" role="alert">
            {{ __(':family and everything in it will be deleted for good on :date.', ['family' => $family->name, 'date' => $family->deletionDueAt()->timezone('Europe/Berlin')->locale(app()->getLocale())->isoFormat('LL')]) }}
            <a href="{{ route('account.data') }}" class="underline">{{ __('Your data') }}</a>
        </p>
    @endif
    @error('member')<p class="error" role="alert">{{ $message }}</p>@enderror
    @error('email')<p class="error" role="alert">{{ $message }}</p>@enderror

    <section class="card">
        <h2 class="text-lg font-semibold">{{ __('Members') }}</h2>
        <ul class="mt-3 divide-y divide-line">
            @foreach ($members as $member)
                <li class="py-3">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="font-medium">{{ $member->name }} @if ($member->is($me))<span class="text-sm text-muted">({{ __('you') }})</span>@endif</p>
                            <p class="text-sm text-muted">
                                {{ $member->isParent() ? __('Parent') : __('Child') }} ·
                                @if ($member->user_id)
                                    {{ __('has an account') }}
                                @elseif ($member->invitations->contains(fn ($i) => $i->isOpen()))
                                    {{ __('invited') }}
                                @else
                                    {{ __('no account') }}
                                @endif
                            </p>
                        </div>
                        @if ($me->isParent() && ! $member->is($me))
                            <form method="POST" action="{{ route('family.members.destroy', $member) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-link text-danger">{{ __('Remove') }}</button>
                            </form>
                        @endif
                    </div>

                    @if ($me->isParent() && ! $member->user_id)
                        <form method="POST" action="{{ route('family.members.invite', $member) }}" class="mt-2 flex gap-2">
                            @csrf
                            <label for="invite-{{ $member->id }}" class="sr-only">{{ __('Email') }}</label>
                            <input id="invite-{{ $member->id }}" name="email" type="email" required maxlength="255" class="input py-2" placeholder="{{ __('Email to invite') }}">
                            <button type="submit" class="btn-secondary w-auto py-2">{{ __('Invite') }}</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    @if ($me->isParent())
        <section class="card">
            <h2 class="text-lg font-semibold">{{ __('Add member') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('Children without a phone do not need an account; parents can tick off tasks for them.') }}</p>
            <form method="POST" action="{{ route('family.members.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="member-name" class="field-label">{{ __('First name') }}</label>
                    <input id="member-name" name="name" type="text" required maxlength="50" value="{{ old('name') }}" class="input">
                    @error('name')<p class="error">{{ $message }}</p>@enderror
                </div>
                <fieldset>
                    <legend class="field-label">{{ __('Role') }}</legend>
                    <div class="flex gap-4">
                        <label class="flex items-center gap-2"><input type="radio" name="role" value="child" checked> {{ __('Child') }}</label>
                        <label class="flex items-center gap-2"><input type="radio" name="role" value="parent"> {{ __('Parent') }}</label>
                    </div>
                    @error('role')<p class="error">{{ $message }}</p>@enderror
                </fieldset>
                <button type="submit" class="btn-primary">{{ __('Add member') }}</button>
            </form>
        </section>
    @endif
</x-layouts.app>
