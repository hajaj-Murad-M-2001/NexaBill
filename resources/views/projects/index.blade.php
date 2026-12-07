<x-app-layout>
    @php
    $isArabic = app()->getLocale() === 'ar';
@endphp
    <x-slot name="header">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="font-black text-2xl text-gray-900 leading-tight">
                    {{ __('المشاريع') }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">إدارة وتنظيم مشاريعك الفردية والفريقية بكل كفاءة</p>
            </div>
            @if(!$projects->isEmpty())
                <button onclick="document.getElementById('create-project-modal').classList.remove('hidden');
                    document.getElementById('create-project-modal').classList.add('flex');"
                        class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] text-white text-xs font-bold rounded-2xl shadow-sm transition-all flex items-center gap-2">
                    <span>+ إنشاء مشروع</span>
                </button>
            @endif
        </div>
    </x-slot>

    <div class="min-h-screen bg-slate-50/80 py-8 transition-colors duration-200 dark:bg-slate-950 sm:py-10"
     dir="{{ $isArabic ? 'rtl' : 'ltr' }}">
        <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">

            {{-- رسائل النجاح والخطأ --}}
            @if (session('success'))
                <div class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800 shadow-sm dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300">
                    <svg class="w-5 h-5 text-emerald-500 shrink-0 fill-currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <span class="font-medium">{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="flex items-center gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 shadow-sm dark:border-rose-900/60 dark:bg-rose-950/40 dark:text-rose-300">
                    <span class="font-medium">{{ session('error') }}</span>
                </div>
            @endif

            {{-- المحتوى الرئيسي --}}
            @if($projects->isEmpty())
                {{-- حالة عدم وجود مشاريع (حالة بداية مركزية ومتوازنة) --}}
                <div class="mx-auto my-12 max-w-2xl rounded-3xl border border-slate-200/80 bg-white p-8 text-center shadow-sm transition-colors duration-200 dark:border-slate-800 dark:bg-slate-900 sm:p-12">
                    <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 shadow-sm dark:bg-indigo-950/60 dark:text-indigo-300">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>
                    </div>
                    <h3 class="mb-2 text-xl font-black text-slate-900 dark:text-white">ابدأ مشروعك الأول</h3>
                    <p class="mx-auto mb-8 max-w-md text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                        قم بإنشاء مشروعك الأول لتتمكن من إدارة المهام، وتتبع الاستهلاك، وتنظيم عمل فريقك ضمن بيئة عمل احترافية.
                    </p>
                    <button onclick="document.getElementById('create-project-modal').classList.remove('hidden')"
                            class="px-6 py-3 bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] text-white text-sm font-bold rounded-2xl transition-all shadow-sm">
                        + إنشاء مشروع
                    </button>
                </div>
            @else
                {{-- شبكة عرض المشاريع المتجاوبة --}}
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($projects as $project)
                        <div class="group flex flex-col justify-between rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm transition-all duration-200 hover:-translate-y-1 hover:border-indigo-200 hover:shadow-xl hover:shadow-slate-200/50 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-500/40 dark:hover:shadow-black/20">
                            <div>
                                <div class="flex justify-between items-start mb-3">
                                    <h3 class="text-lg font-black tracking-tight text-slate-900 dark:text-white">
    {{ $project->name }}
</h3>
                                    <span class="rounded-full border border-emerald-200/70 bg-emerald-50 px-3 py-1 text-[11px] font-bold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">نشط</span>
                                </div>
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">تاريخ الإنشاء: {{ $project->created_at->translatedFormat('Y-m-d') }}</p>
                            </div>

                            <div class="mt-6 pt-4 border-t border-gray-100 flex justify-end">
                                <form action="{{ route('projects.destroy', $project) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا المشروع؟');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-xl px-3 py-2 text-xs font-bold text-rose-600 transition-colors hover:bg-rose-50 hover:text-rose-800 dark:text-rose-400 dark:hover:bg-rose-950/50 dark:hover:text-rose-300">
                                        حذف المشروع
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

        </div>
    </div>

    {{-- نافذة منبثقة (Modal) لإنشاء مشروع جديد --}}
    <div id="create-project-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm" dir="{{ $isArabic ? 'rtl' : 'ltr' }}">
        <div class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-7 shadow-2xl shadow-slate-950/10 transition-colors duration-200 dark:border-slate-700 dark:bg-slate-900 dark:shadow-black/30">
            <div class="flex justify-between items-center mb-5">
                <h3 class="text-lg font-black text-gray-900">إنشاء مشروع جديد</h3>
                <button onclick="document.getElementById('create-project-modal').classList.add('hidden')" class="w-8 h-8 rounded-full bg-gray-50 hover:bg-gray-100 flex items-center justify-center text-gray-500 transition">
                    ✕
                </button>
            </div>

            <form action="{{ route('projects.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="name" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">اسم المشروع</label>
                    <input type="text" name="name" id="name" required placeholder="أدخل اسم المشروع..." class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:placeholder:text-slate-500">
                </div>

                <div class="flex justify-end gap-2 pt-3">
                    <button type="button" onclick="document.getElementById('create-project-modal').classList.add('hidden')"
                            class="rounded-2xl bg-slate-100 px-5 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                        إلغاء
                    </button>
                    <button type="submit"
                    class="rounded-2xl bg-indigo-600 px-6 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-indigo-700 active:scale-[0.98] focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-900">
                        حفظ المشروع
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>