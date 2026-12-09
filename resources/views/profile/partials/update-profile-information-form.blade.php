<section>
    <header>
        <h2 class="text-xl font-semibold text-ink">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-muted">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-4">
        @csrf
        @method('patch')

        <div>
            <x-label for="name" :value="__('Name')" />
            <x-input id="name" name="name" type="text" :value="old('name', $user->name)" :error="$errors->has('name')" required autofocus autocomplete="name" />
            <x-field-error :messages="$errors->get('name')" />
        </div>

        <div>
            <x-label for="email" :value="__('Email')" />
            <x-input id="email" name="email" type="email" :value="old('email', $user->email)" :error="$errors->has('email')" required autocomplete="username" />
            <x-field-error :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-2">
                    <p class="text-sm text-ink">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="btn-tertiary">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 text-sm font-medium text-ink">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4 pt-2">
            <x-button type="submit">{{ __('Save') }}</x-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-muted"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
