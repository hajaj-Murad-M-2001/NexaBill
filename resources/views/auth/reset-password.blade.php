<x-auth-layout>
    <form
    method="POST"
    action="{{ route('password.store') }}"
    x-data="{
        showPassword: false,
        showConfirmPassword: false,
        isSubmitting: false
    }"
    @submit="if (isSubmitting) { $event.preventDefault(); return; } isSubmitting = true">
        @csrf

        <!-- Password Reset Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input
    id="email"
    class="block mt-1 w-full"
    type="email"
    name="email"
    :value="old('email', $request->email)"
    required
    autofocus
    autocomplete="username"
    dir="ltr"/>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
           <div class="mt-4">
    <x-input-label for="password" :value="__('Password')" />

    <div class="flex items-center gap-2 mt-1">
        <x-text-input
            id="password"
            class="block w-full"
            x-bind:type="showPassword ? 'text' : 'password'"
            name="password"
            required
            autocomplete="new-password"
            dir="ltr"
        />

        <button
            type="button"
            @click="showPassword = !showPassword"
            class="shrink-0 text-sm font-medium text-blue-600 hover:text-blue-700"
            x-text="showPassword ? '{{ __('Hide') }}' : '{{ __('Show') }}'"
        ></button>
    </div>
    <x-input-error :messages="$errors->get('password')" class="mt-2" />
</div>

        <!-- Confirm Password -->
<div class="mt-4">
    <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

    <div class="flex items-center gap-2 mt-1">
        <x-text-input
            id="password_confirmation"
            class="block w-full"
            x-bind:type="showConfirmPassword ? 'text' : 'password'"
            name="password_confirmation"
            required
            autocomplete="new-password"
            dir="ltr"
        />

        <button
            type="button"
            @click="showConfirmPassword = !showConfirmPassword"
            class="shrink-0 text-sm font-medium text-blue-600 hover:text-blue-700"
            x-text="showConfirmPassword ? '{{ __('Hide') }}' : '{{ __('Show') }}'"
        ></button>
    </div>

    <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
</div>

        <div class="flex items-center justify-end mt-6">
    <x-primary-button
        class="inline-flex items-center justify-center gap-2"
        x-bind:disabled="isSubmitting"
    >
        <svg
            x-show="isSubmitting"
            x-cloak
            class="w-4 h-4 animate-spin"
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
            viewBox="0 0 24 24"
        >
            <circle class="opacity-25" cx="12" cy="12" r="10"
                stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor"
                d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
        </svg>

        <span x-show="!isSubmitting">
            {{ __('Reset Password') }}
        </span>

        <span x-show="isSubmitting" x-cloak>
            {{ __('Processing...') }}
        </span>
    </x-primary-button>
</div>
    </form>
</x-auth-layout>
