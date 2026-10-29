<x-app-layout>
    <x-slot name="header">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="font-black text-2xl text-gray-900 leading-tight">
                    {{ __('المشاريع') }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">إدارة وتنظيم مشاريعك الفردية والفريقية بكل كفاءة</p>
            </div>
            @if(!$projects->isEmpty())
                <button onclick="document.getElementById('create-project-modal').classList.remove('hidden')" 
                        class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] text-white text-xs font-bold rounded-2xl shadow-sm transition-all flex items-center gap-2">
                    <span>+ إنشاء مشروع</span>
                </button>
            @endif
        </div>
    </x-slot>

    <div class="py-10 bg-gray-50/50 min-h-screen" dir="rtl">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

            {{-- رسائل النجاح والخطأ --}}
            @if (session('success'))
                <div class="p-4 text-sm text-emerald-800 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-center gap-3 shadow-sm">
                    <svg class="w-5 h-5 text-emerald-500 shrink-0 fill-currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <span class="font-medium">{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="p-4 text-sm text-rose-800 rounded-2xl bg-rose-50 border border-rose-200 flex items-center gap-3 shadow-sm">
                    <span class="font-medium">{{ session('error') }}</span>
                </div>
            @endif

            {{-- المحتوى الرئيسي --}}
            @if($projects->isEmpty())
                {{-- حالة عدم وجود مشاريع (حالة بداية مركزية ومتوازنة) --}}
                <div class="bg-white rounded-3xl p-12 text-center shadow-sm border border-gray-100 max-w-2xl mx-auto my-12">
                    <div class="w-16 h-16 bg-indigo-50 text-indigo-600 rounded-2xl flex items-center justify-center mx-auto mb-5 shadow-xs">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-black text-gray-900 mb-2">ابدأ مشروعك الأول</h3>
                    <p class="text-sm text-gray-500 max-w-md mx-auto mb-8 leading-relaxed">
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
                        <div class="bg-white border border-gray-100 p-6 rounded-3xl shadow-sm hover:shadow-md hover:border-indigo-100 transition-all flex flex-col justify-between">
                            <div>
                                <div class="flex justify-between items-start mb-3">
                                    <h3 class="font-black text-lg text-gray-900 tracking-tight">{{ $project->name }}</h3>
                                    <span class="text-[11px] font-bold bg-emerald-50 text-emerald-700 px-3 py-1 rounded-full border border-emerald-200/60">نشط</span>
                                </div>
                                <p class="text-xs text-gray-400 font-medium">تاريخ الإنشاء: {{ $project->created_at->translatedFormat('Y-m-d') }}</p>
                            </div>
                            
                            <div class="mt-6 pt-4 border-t border-gray-100 flex justify-end">
                                <form action="{{ route('projects.destroy', $project) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا المشروع؟');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:text-rose-800 text-xs font-bold transition-colors">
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
    <div id="create-project-modal" class="fixed inset-0 bg-black/40 hidden flex items-center justify-center p-4 z-50 backdrop-blur-xs" dir="rtl">
        <div class="bg-white rounded-3xl p-7 w-full max-w-md shadow-2xl border border-gray-100 animate-in fade-in zoom-in-95 duration-200">
            <div class="flex justify-between items-center mb-5">
                <h3 class="text-lg font-black text-gray-900">إنشاء مشروع جديد</h3>
                <button onclick="document.getElementById('create-project-modal').classList.add('hidden')" class="w-8 h-8 rounded-full bg-gray-50 hover:bg-gray-100 flex items-center justify-center text-gray-500 transition">
                    ✕
                </button>
            </div>
            
            <form action="{{ route('projects.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="name" class="block text-xs font-bold text-gray-700 mb-1.5">اسم المشروع</label>
                    <input type="text" name="name" id="name" required placeholder="أدخل اسم المشروع..." class="w-full rounded-2xl border-gray-200 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm py-3 px-4">
                </div>

                <div class="flex justify-end gap-2 pt-3">
                    <button type="button" onclick="document.getElementById('create-project-modal').classList.add('hidden')" 
                            class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-2xl text-xs font-bold transition">
                        إلغاء
                    </button>
                    <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] text-white rounded-2xl text-xs font-bold transition shadow-sm">
                        حفظ المشروع
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>