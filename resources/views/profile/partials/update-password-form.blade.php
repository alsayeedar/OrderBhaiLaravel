<section>
    <header>
        <h2 class="text-xl font-semibold text-ink">
            {{ __('Update Password') }}
        </h2>

        <p class="mt-1 text-sm text-muted">
            {{ __('Ensure your account is using a long, random password to stay secure.') }}
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-4">
        @csrf
        @method('put')

        <div>
            <x-label for="update_password_current_password" :value="__('Current Password')" />
            <x-input id="update_password_current_password" name="current_password" type="password" :error="$errors->updatePassword->has('current_password')" autocomplete="current-password" />
            <x-field-error :messages="$errors->updatePassword->get('current_password')" />
        </div>

        <div>
            <x-label for="update_password_password" :value="__('New Password')" />
            <x-input id="update_password_password" name="password" type="password" :error="$errors->updatePassword->has('password')" autocomplete="new-password" />
            <x-field-error :messages="$errors->updatePassword->get('password')" />
        </div>

        <div>
            <x-label for="update_password_password_confirmation" :value="__('Confirm Password')" />
            <x-input id="update_password_password_confirmation" name="password_confirmation" type="password" :error="$errors->updatePassword->has('password_confirmation')" autocomplete="new-password" />
            <x-field-error :messages="$errors->updatePassword->get('password_confirmation')" />
        </div>

        <div class="flex items-center gap-4 pt-2">
            <x-button type="submit">{{ __('Save') }}</x-button>

            @if (session('status') === 'password-updated')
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
