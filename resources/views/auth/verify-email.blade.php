<x-auth-layout>
    <div class="mb-4 text-sm text-gray-600">
        {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-green-600">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <form
    method="POST"
    action="{{ route('verification.send') }}"
    x-data="{ isSubmitting: false }"
    @submit="if (isSubmitting) { $event.preventDefault(); return; } isSubmitting = true"
>
    @csrf

    <div>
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
                {{ __('Resend Verification Email') }}
            </span>

            <span x-show="isSubmitting" x-cloak>
                {{ __('Processing...') }}
            </span>
        </x-primary-button>
    </div>
</form>

        <form
    method="POST"
    action="{{ route('logout') }}"
    x-data="{ isSubmitting: false }"
    @submit="if (isSubmitting) { $event.preventDefault(); return; } isSubmitting = true"
>
    @csrf

    <button
        type="submit"
        x-bind:disabled="isSubmitting"
        class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50"
    >
        <span x-show="!isSubmitting">
            {{ __('Log Out') }}
        </span>

        <span x-show="isSubmitting" x-cloak>
            {{ __('Processing...') }}
        </span>
    </button>
</form>
    </div>
</x-auth-layout>
