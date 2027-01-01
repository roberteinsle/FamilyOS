{{-- "Request an invitation" (REGISTRATION_MODE=invite), decided in the admin area. --}}
@php
    $privacy = app(\App\Services\Instance\InstanceService::class)->legalLinks()['privacy'] ?? null;
    $fields = [
        ['name' => 'first_name', 'label' => __('First name'), 'type' => 'text', 'autocomplete' => 'given-name', 'max' => 50, 'required' => true, 'hint' => null],
        ['name' => 'last_name', 'label' => __('Last name'), 'type' => 'text', 'autocomplete' => 'family-name', 'max' => 50, 'required' => true, 'hint' => null],
        ['name' => 'email', 'label' => __('Email'), 'type' => 'email', 'autocomplete' => 'email', 'max' => 255, 'required' => true, 'hint' => __('The invitation goes to this address.')],
        ['name' => 'phone', 'label' => __('Phone (optional)'), 'type' => 'tel', 'autocomplete' => 'tel', 'max' => 40, 'required' => false, 'hint' => null],
    ];
@endphp
<x-layouts.app :title="__('Request an invitation')">
    <div class="card mx-auto w-full max-w-md">
        @if (session('status') === 'request-sent')
            <div role="status">
                <h1 class="text-2xl font-semibold">{{ __('Almost done: please confirm your email address') }}</h1>
                <p class="mt-2 text-muted">{{ __('We have sent you an email. Tap the button in it, only then your request is passed on. Please also check your spam folder.') }}</p>
            </div>
            <a href="{{ route('home') }}" class="btn-secondary mt-6">{{ __('Back to the home page') }}</a>
        @elseif (session('status') === 'request-confirmed')
            <div role="status">
                <h1 class="text-2xl font-semibold">{{ __('Thank you. Your request has been sent.') }}</h1>
                <p class="mt-2 text-muted">{{ __('When it is approved, you get an email with your invitation. Please also check your spam folder.') }}</p>
            </div>
            <a href="{{ route('home') }}" class="btn-secondary mt-6">{{ __('Back to the home page') }}</a>
        @else
            <h1 class="text-2xl font-semibold">{{ __('Request an invitation') }}</h1>
            <p class="mt-2 text-muted">{{ __('Tell us briefly who you are. The invitation then comes by email.') }}</p>

            <form method="POST" action="{{ route('access-request.store') }}" class="mt-6 space-y-4" novalidate data-busy="{{ __('Sending…') }}">
                @csrf
                @foreach ($fields as $field)
                    @php($error = $errors->first($field['name']))
                    <div>
                        <label for="{{ $field['name'] }}" class="field-label">{{ $field['label'] }}</label>
                        <input id="{{ $field['name'] }}" name="{{ $field['name'] }}" type="{{ $field['type'] }}" autocomplete="{{ $field['autocomplete'] }}"
                               maxlength="{{ $field['max'] }}" value="{{ old($field['name']) }}" class="input" @required($field['required'])
                               @if ($error !== '') aria-invalid="true" @endif
                               @if ($error !== '' || $field['hint']) aria-describedby="{{ $error !== '' ? $field['name'].'-error' : $field['name'].'-hint' }}" @endif>
                        @if ($error !== '')
                            <p id="{{ $field['name'] }}-error" class="error" role="alert">{{ $error }}</p>
                        @elseif ($field['hint'])
                            <p id="{{ $field['name'] }}-hint" class="mt-1 text-sm text-muted">{{ $field['hint'] }}</p>
                        @endif
                    </div>
                @endforeach
                <div>
                    <label for="message" class="field-label">{{ $question }}</label>
                    <textarea id="message" name="message" rows="3" maxlength="{{ \App\Http\Requests\AccessRequestRequest::MESSAGE_MAX }}" class="input" required
                              @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ old('message') }}</textarea>
                    @error('message')<p id="message-error" class="error" role="alert">{{ $message }}</p>@enderror
                </div>
                {{-- Not for people: whatever fills this in is a bot. --}}
                <div hidden>
                    <label for="website">Website</label>
                    <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                </div>
                <button type="submit" class="btn-primary">{{ __('Send request') }}</button>
            </form>

            @if ($privacy)
                <p class="mt-4 text-sm text-muted">{{ __('How we handle your data:') }}
                    <a href="{{ $privacy['url'] }}" class="text-link" target="_blank" rel="noopener">{{ $privacy['label'] }}</a>.</p>
            @endif
        @endif
    </div>
</x-layouts.app>
