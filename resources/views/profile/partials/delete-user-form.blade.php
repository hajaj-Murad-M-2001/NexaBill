<section class="space-y-6" x-data="{ confirmingUserDeletion: false }">
    @php
        $isArabic = app()->getLocale() === 'ar';
    @endphp

    <header>
        <h3 class="text-xl font-black text-rose-900">
            {{ $isArabic ? 'حذف الحساب' : 'Delete Account' }}
        </h3>
        <p class="mt-1 text-sm font-medium text-slate-600">
            {{ $isArabic ? 'بمجرد حذف حسابك، سيتم حذف جميع موارد البيانات الخاصة بك نهائياً. قبل الحذف، يرجى تنزيل أي بيانات أو معلومات ترغب في الاحتفاظ بها.' : 'Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.' }}
        </p>
    </header>

    <div>
        <button type="button" @click="confirmingUserDeletion = true" class="inline-flex items-center justify-center rounded-xl bg-rose-600 px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2">
            {{ $isArabic ? 'حذف الحساب نهائياً' : 'Delete Account' }}
        </button>
    </div>

    {{-- نافذة التأكيد المنبثقة (Modal) --}}
    <div x-show="confirmingUserDeletion" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
        <div @click.outside="confirmingUserDeletion = false" class="w-full max-w-md rounded-3xl bg-white p-6 sm:p-8 shadow-2xl border border-slate-100">
            <form method="post" action="{{ route('profile.destroy') }}" class="space-y-6" x-data="{ deleting: false }" @submit="deleting = true">
                @csrf
                @method('delete')

                <h2 class="text-xl font-black text-slate-900">
                    {{ $isArabic ? 'هل أنت متأكد من رغبتك في حذف حسابك؟' : 'Are you sure you want to delete your account?' }}
                </h2>

                <p class="text-sm font-medium text-slate-600 leading-relaxed">
                    {{ $isArabic ? 'بمجرد حذف حسابك، سيتم حذف جميع مواردك وبياناتك نهائياً. يرجى إدخال كلمة المرور الخاصة بك لتأكيد رغبتك في حذف الحساب بشكل دائم.' : 'Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.' }}
                </p>

                <div>
                    <x-input-label for="password" value="{{ $isArabic ? 'كلمة المرور' : 'Password' }}" class="sr-only" />
                    <x-text-input id="password" name="password" type="password" class="mt-1 block w-full rounded-xl border-slate-300 py-2.5 text-sm" placeholder="{{ $isArabic ? 'كلمة المرور الحالية' : 'Current Password' }}" />
                    <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2 text-xs font-semibold text-rose-600" />
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" @click="confirmingUserDeletion = false" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50">
                        {{ $isArabic ? 'إلغاء' : 'Cancel' }}
                    </button>

                    <button type="submit" :disabled="deleting" class="inline-flex items-center justify-center rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-rose-700 disabled:opacity-50">
                        <span x-show="!deleting">{{ $isArabic ? 'تأكيد الحذف' : 'Confirm Deletion' }}</span>
                        <span x-show="deleting" x-cloak>{{ $isArabic ? 'جاري الحذف...' : 'Deleting...' }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>