
<section
    class="space-y-6"
    x-data="{ confirmingUserDeletion: false, deleting: false }"
    @keydown.escape.window="confirmingUserDeletion = false"
>
    @php
        $isArabic = app()->getLocale() === 'ar';
    @endphp

    <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
        <div class="flex items-start gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M4 7h16m-10-3h4a1 1 0 011 1v2H9V5a1 1 0 011-1z" />
                </svg>
            </div>

            <div>
                <h3 class="text-lg font-black text-rose-900 dark:text-rose-400">
                    {{ $isArabic ? 'حذف الحساب' : 'Delete Account' }}
                </h3>

                <p class="mt-2 max-w-xl text-sm leading-7 text-slate-600 dark:text-slate-400">
                    {{ $isArabic
                        ? 'يمكنك حذف حسابك نهائياً، لكن يرجى الانتباه إلى أن هذه العملية قد تؤدي إلى فقدان بياناتك ومواردك المرتبطة بالحساب.'
                        : 'You can permanently delete your account. Please be aware that this action may result in losing your account data and associated resources.' }}
                </p>
            </div>
        </div>

        <button
            type="button"
            @click="confirmingUserDeletion = true"
            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-rose-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-rose-600/20 transition hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2 dark:focus:ring-offset-slate-900"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M4 7h16" />
            </svg>

            {{ $isArabic ? 'حذف الحساب' : 'Delete Account' }}
        </button>
    </div>

    <div class="rounded-2xl border border-rose-200 bg-rose-50/70 p-4 dark:border-rose-900/60 dark:bg-rose-950/20">
        <div class="flex items-start gap-3">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 9v4m0 4h.01M10.3 3.9L1.8 18.2A2 2 0 003.5 21h17a2 2 0 001.7-2.8L13.7 3.9a2 2 0 00-3.4 0z" />
            </svg>

            <p class="text-sm font-medium leading-6 text-rose-800 dark:text-rose-300">
                {{ $isArabic
                    ? 'تنبيه: حذف الحساب إجراء نهائي. تأكد من الاحتفاظ بنسخة من المعلومات التي قد تحتاج إليها.'
                    : 'Warning: Account deletion is permanent. Make sure to keep a copy of any information you may need.' }}
            </p>
        </div>
    </div>

    {{-- Confirmation Modal --}}
    <div
        x-show="confirmingUserDeletion"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4 backdrop-blur-sm"
        role="dialog"
        aria-modal="true"
        aria-labelledby="delete-account-title"
        @click.self="if (!deleting) confirmingUserDeletion = false"
    >
        <div
            x-show="confirmingUserDeletion"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-4 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            class="my-auto w-full max-w-md overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900"
        >
            <div class="p-6 sm:p-8">
                <div class="mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M12 9v3m0 4h.01M10.3 3.9L1.8 18.2A2 2 0 003.5 21h17a2 2 0 001.7-2.8L13.7 3.9a2 2 0 00-3.4 0z" />
                    </svg>
                </div>

                <h2 id="delete-account-title" class="text-xl font-black text-slate-900 dark:text-white">
                    {{ $isArabic ? 'هل أنت متأكد من حذف حسابك؟' : 'Are you sure you want to delete your account?' }}
                </h2>

                <p class="mt-3 text-sm leading-7 text-slate-600 dark:text-slate-400">
                    {{ $isArabic
                        ? 'هذا الإجراء نهائي ولا يمكن التراجع عنه. أدخل كلمة المرور الحالية لتأكيد عملية الحذف.'
                        : 'This action is permanent and cannot be undone. Enter your current password to confirm account deletion.' }}
                </p>

                <form
                    method="POST"
                    action="{{ route('profile.destroy') }}"
                    class="mt-6 space-y-5"
                    @submit="deleting = true"
                >
                    @csrf
                    @method('delete')

                    <div>
                        <x-input-label
                            for="delete_account_password"
                            :value="$isArabic ? 'كلمة المرور الحالية' : 'Current Password'"
                            class="mb-2 font-bold text-slate-700 dark:text-slate-300"
                        />

                        <x-text-input
                            id="delete_account_password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                            class="block w-full rounded-xl border-slate-200 py-3 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            :placeholder="$isArabic ? 'أدخل كلمة المرور لتأكيد الحذف' : 'Enter your password to confirm'"
                        />

                        <x-input-error
                            :messages="$errors->userDeletion->get('password')"
                            class="mt-2 text-xs font-semibold text-rose-600"
                        />
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 dark:border-slate-700 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            @click="confirmingUserDeletion = false"
                            :disabled="deleting"
                            class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50 disabled:opacity-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
                        >
                            {{ $isArabic ? 'إلغاء' : 'Cancel' }}
                        </button>

                        <button
                            type="submit"
                            :disabled="deleting"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-rose-600/20 transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <svg x-show="deleting" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                            </svg>

                            <span x-show="!deleting">
                                {{ $isArabic ? 'تأكيد حذف الحساب' : 'Confirm Deletion' }}
                            </span>

                            <span x-show="deleting" x-cloak>
                                {{ $isArabic ? 'جارٍ الحذف...' : 'Deleting...' }}
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
