<x-layouts.app :title="__('Family')">
    <h1 class="text-2xl font-semibold">{{ $family->name }}</h1>

    @php($sectionStatus = [
        'mail-saved' => __('Mail account saved.'), 'mail-deleted' => __('Mail account removed.'), 'mail-test-sent' => __('Test email sent. Check your inbox.'),
        'ai-saved' => __('AI key checked and saved.'), 'ai-deleted' => __('AI key removed.'), 'ai-tested' => __('The AI key works.'),
    ][session('status')] ?? null)
    @if (session('status') === 'family-created')
        <x-notice type="success">{{ __('Your family is ready. Add the others now.') }}</x-notice>
    @elseif (session('status') && $sectionStatus === null)
        <x-toast>
            @switch(session('status'))
                @case('member-added') {{ __('Member added.') }} @break
                @case('member-removed') {{ __('Member removed.') }} @break
                @case('invitation-sent') {{ __('Invitation sent.') }} @break
            @endswitch
        </x-toast>
    @endif
    @if ($family->deletion_requested_at)
        <x-notice type="error">
            {{ __(':family and everything in it will be deleted for good on :date.', ['family' => $family->name, 'date' => $family->deletionDueAt()->timezone('Europe/Berlin')->locale(app()->getLocale())->isoFormat('LL')]) }}
            <a href="{{ route('account.data') }}" class="underline">{{ __('Your data') }}</a>
        </x-notice>
    @endif
    @error('member')<x-notice type="error">{{ $message }}</x-notice>@enderror

    <section class="card">
        <h2 class="text-lg font-semibold">{{ __('Members') }}</h2>
        <ul class="mt-3 divide-y divide-line">
            @foreach ($members as $member)
                <li class="py-3">
                    <div class="flex items-center gap-3">
                        @if ($me->isParent() || $member->is($me))
                            <a href="{{ route('family.members.avatar.edit', $member) }}" class="avatar-edit" title="{{ __('Change picture') }}" aria-label="{{ __('Change profile picture of :name', ['name' => $member->name]) }}">
                                <x-avatar :member="$member" class="avatar-md" aria-hidden="true" />
                                <span class="avatar-badge" aria-hidden="true"><svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg></span>
                            </a>
                        @else
                            <x-avatar :member="$member" class="avatar-md" aria-hidden="true" />
                        @endif
                        <div class="min-w-0 flex-1">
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
                            <form method="POST" action="{{ route('family.members.destroy', $member) }}"
                                  data-confirm-title="{{ __('Remove :name?', ['name' => $member->name]) }}"
                                  data-confirm-text="{{ $member->user_id
                                      ? __(':name loses access to the family and its tasks right away. The account itself stays.', ['name' => $member->name])
                                      : __(':name will be removed from the family. An open invitation stops working.', ['name' => $member->name]) }}"
                                  data-confirm-action="{{ __('Remove member') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-link text-danger">{{ __('Remove') }}</button>
                            </form>
                        @endif
                    </div>

                    @if ($me->isParent() && ! $member->user_id)
                        @php($inviteError = old('_member') === $member->id ? $errors->first('email') : '')
                        @php($consentError = old('_member') === $member->id ? $errors->first('parental_consent') : '')
                        <form method="POST" action="{{ route('family.members.invite', $member) }}" class="mt-2" data-busy="{{ __('Sending…') }}">
                            @csrf
                            <input type="hidden" name="_member" value="{{ $member->id }}">
                            <label for="invite-{{ $member->id }}" class="field-label">{{ __('Email to invite') }}</label>
                            <div class="flex gap-2">
                                <input id="invite-{{ $member->id }}" name="email" type="email" required maxlength="255" class="input" placeholder="name@example.com"
                                       value="{{ $inviteError.$consentError !== '' ? old('email') : '' }}" @if ($inviteError !== '') aria-invalid="true" aria-describedby="invite-error-{{ $member->id }}" @endif>
                                <button type="submit" class="btn-secondary w-auto">{{ __('Invite') }}</button>
                            </div>
                            @if ($inviteError !== '')
                                <p id="invite-error-{{ $member->id }}" class="error" role="alert">{{ $inviteError }}</p>
                            @endif
                            @unless ($member->isParent())
                                <label class="mt-1 flex min-h-11 items-center gap-3 text-sm">
                                    <input type="checkbox" name="parental_consent" value="1" required class="size-5 shrink-0 accent-brand" @checked($inviteError !== '' && old('parental_consent'))
                                           @if ($consentError !== '') aria-invalid="true" aria-describedby="consent-error-{{ $member->id }}" @endif>
                                    {{ __('I am a parent or guardian of :name and agree to this account.', ['name' => $member->name]) }}
                                </label>
                                @if ($consentError !== '')
                                    <p id="consent-error-{{ $member->id }}" class="error" role="alert">{{ $consentError }}</p>
                                @endif
                            @endunless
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
            <form method="POST" action="{{ route('family.members.store') }}" class="mt-4 space-y-4" data-busy="{{ __('Saving…') }}">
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

    @if ($me->isParent())
        <section class="card scroll-mt-4" id="family-mail">
            <h2 class="text-lg font-semibold">{{ __('Email notifications') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('Optional: with your own mail account, family members can also get notifications by email. Sign-in links never go through it.') }}</p>
            @if ($mailSettings?->last_failure_at)
                <p class="error" role="alert">{{ __('Sending failed on :date. Check the settings and send a test email.', ['date' => $mailSettings->last_failure_at->timezone('Europe/Berlin')->locale(app()->getLocale())->isoFormat('lll')]) }}</p>
            @elseif ($mailSettings?->last_verified_at)
                <p class="mt-2 text-sm text-muted">{{ __('Tested successfully on :date.', ['date' => $mailSettings->last_verified_at->timezone('Europe/Berlin')->locale(app()->getLocale())->isoFormat('lll')]) }}</p>
            @endif
            <form method="POST" action="{{ route('family.mail.update') }}" class="mt-4 space-y-4" autocomplete="off" data-busy="{{ __('Saving…') }}">
                @csrf
                @method('PUT')
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label for="mail-host" class="field-label">{{ __('SMTP server') }}</label>
                        <input id="mail-host" name="host" type="text" required maxlength="255" value="{{ old('host', $mailSettings?->host) }}" class="input" placeholder="smtp.example.com">
                        @error('host')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="mail-port" class="field-label">{{ __('Port') }}</label>
                        <select id="mail-port" name="port" class="input">
                            @foreach ([587 => '587 (STARTTLS)', 465 => '465 (SSL/TLS)'] as $port => $label)
                                <option value="{{ $port }}" @selected((int) old('port', $mailSettings?->port ?? 587) === $port)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="mail-username" class="field-label">{{ __('User name') }}</label>
                    <input id="mail-username" name="username" type="text" required maxlength="255" value="{{ old('username', $mailSettings?->username) }}" class="input" autocomplete="off">
                    @error('username')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="mail-password" class="field-label">{{ __('Password') }}</label>
                    {{-- The stored password is never sent to the browser. --}}
                    <input id="mail-password" name="password" type="password" maxlength="255" class="input" autocomplete="new-password"
                           @unless ($mailSettings) required @endunless placeholder="{{ $mailSettings ? __('Leave empty to keep the saved password') : '' }}">
                    @error('password')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="mail-from" class="field-label">{{ __('Sender address') }}</label>
                        <input id="mail-from" name="from_address" type="email" required maxlength="255" value="{{ old('from_address', $mailSettings?->from_address) }}" class="input">
                        @error('from_address')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="mail-from-name" class="field-label">{{ __('Sender name') }}</label>
                        <input id="mail-from-name" name="from_name" type="text" maxlength="100" value="{{ old('from_name', $mailSettings?->from_name ?? $family->name) }}" class="input">
                    </div>
                </div>
                <div>
                    <label for="mail-limit" class="field-label">{{ __('Emails per day at most') }}</label>
                    <input id="mail-limit" name="daily_limit" type="number" min="1" max="500" value="{{ old('daily_limit', $mailSettings?->daily_limit ?? 50) }}" class="input">
                    @error('daily_limit')<p class="error">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-center gap-2">
                    <input type="hidden" name="enabled" value="0">
                    <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $mailSettings?->enabled ?? true))>
                    {{ __('Send family notifications by email') }}
                </label>
                <button type="submit" class="btn-primary">{{ __('Save mail account') }}</button>
            </form>
            {{-- Next to the buttons; the page returns to this place. --}}
            <div id="family-mail-status" class="scroll-mt-60">
                @if ($sectionStatus && str_starts_with(session('status'), 'mail-'))<x-toast class="mt-4">{{ $sectionStatus }}</x-toast>@endif
                @error('mail')<p class="error mt-4" role="alert">{{ $message }}</p>@enderror
            </div>
            @if ($mailSettings)
                <div class="mt-4 flex flex-wrap gap-3">
                    <form method="POST" action="{{ route('family.mail.test') }}" data-busy="{{ __('Sending…') }}">
                        @csrf
                        <button type="submit" class="btn-secondary w-auto">{{ __('Send test email to me') }}</button>
                    </form>
                    <form method="POST" action="{{ route('family.mail.destroy') }}"
                          data-confirm-title="{{ __('Remove mail account?') }}"
                          data-confirm-text="{{ __('The server details and the password will be deleted. After that, your family gets no more notifications by email.') }}"
                          data-confirm-action="{{ __('Remove mail account') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-link text-danger">{{ __('Remove mail account') }}</button>
                    </form>
                </div>
            @endif
        </section>

        <section class="card" id="family-ai">
            <h2 class="text-lg font-semibold">{{ __('AI key') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('Optional: with an AI key of your own, the app reads recipes from photos, texts and any web page. The provider bills your family directly, usually a few cents per recipe.') }}</p>
            <p class="mt-2 text-sm text-muted">{{ __('What you import is sent to the provider you choose (USA). Nothing else about your family is sent. Without a key nothing is sent.') }}</p>
            @if ($aiSettings)
                <p class="mt-3">{{ __('Saved key: :provider, ends in :last4', ['provider' => $aiProviders->name($aiSettings->provider), 'last4' => $aiSettings->last4]) }}</p>
                @if ($aiSettings->last_verified_at)
                    <p class="text-sm text-muted">{{ __('Tested successfully on :date.', ['date' => $aiSettings->last_verified_at->timezone('Europe/Berlin')->locale(app()->getLocale())->isoFormat('lll')]) }}</p>
                @endif
            @endif
            <form method="POST" action="{{ route('family.ai.update') }}" class="mt-4 space-y-4" autocomplete="off" data-busy="{{ __('Checking…') }}">
                @csrf
                @method('PUT')
                <div>
                    <label for="ai-provider" class="field-label">{{ __('Provider') }}</label>
                    <select id="ai-provider" name="provider" class="input" @error('provider') aria-invalid="true" aria-describedby="ai-provider-error" @enderror>
                        @foreach ($aiProviders->all() as $provider)
                            <option value="{{ $provider->key() }}" @selected(old('provider', $aiSettings?->provider) === $provider->key())>{{ $provider->name() }}</option>
                        @endforeach
                    </select>
                    @error('provider')<p id="ai-provider-error" class="error" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="ai-key" class="field-label">{{ $aiSettings ? __('New API key') : __('API key') }}</label>
                    {{-- The stored key is never sent to the browser. --}}
                    <input id="ai-key" name="api_key" type="password" required maxlength="500" class="input scroll-mt-40" autocomplete="off" @error('api_key') aria-invalid="true" aria-describedby="ai-key-error" @enderror>
                    @error('api_key')<p id="ai-key-error" class="error" role="alert">{{ $message }}</p>@enderror
                    <p class="mt-1 text-sm text-muted">{{ __('Create the key on the website of the provider and set a monthly spending limit there. A subscription such as ChatGPT Plus or Claude Pro does not include a key.') }}</p>
                    <p class="mt-1 text-sm text-muted">{{ __('If an imported recipe has no picture, OpenAI, Google and OpenRouter create one for a few cents more. Claude cannot create pictures.') }}</p>
                    <ul class="mt-1 text-sm text-muted">
                        @foreach ($aiProviders->all() as $provider)
                            <li>{{ $provider->name() }}: {{ $provider->console() }}@if ($provider->key() === 'google'). {{ __('Google allows this only with a paid account, and its terms exclude apps that under-18s use. Choosing it is your own responsibility.') }}@endif</li>
                        @endforeach
                    </ul>
                </div>
                <button type="submit" class="btn-primary">{{ __('Check and save key') }}</button>
            </form>
            {{-- Next to the buttons; the page returns to this place. --}}
            <div id="family-ai-status" class="scroll-mt-60">
                @if ($sectionStatus && str_starts_with(session('status'), 'ai-'))<x-toast class="mt-4">{{ $sectionStatus }}</x-toast>@endif
                @error('api_key', 'aiTest')<p class="error mt-4" role="alert">{{ $message }}</p>@enderror
            </div>
            @if ($aiSettings)
                <div class="mt-4 flex flex-wrap gap-3">
                    <form method="POST" action="{{ route('family.ai.test') }}" data-busy="{{ __('Checking…') }}">
                        @csrf
                        <button type="submit" class="btn-secondary w-auto">{{ __('Test key') }}</button>
                    </form>
                    <form method="POST" action="{{ route('family.ai.destroy') }}"
                          data-confirm-title="{{ __('Remove AI key?') }}"
                          data-confirm-text="{{ __('The key will be deleted here. Reading recipes from photos and texts stops working for your family. Saved recipes stay.') }}"
                          data-confirm-action="{{ __('Remove AI key') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-link text-danger">{{ __('Remove AI key') }}</button>
                    </form>
                </div>
            @endif
        </section>
    @endif
</x-layouts.app>
