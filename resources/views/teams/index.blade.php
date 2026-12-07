
<x-app-layout>
    @php
        $isArabic = app()->getLocale() === 'ar';
        $currentUser = auth()->user();
        $isOwner = (int) $team->owner_id === (int) $currentUser->id;
        $currentMembership = $team->users()
            ->where('users.id', $currentUser->id)
            ->first();

        $currentRole = $isOwner
            ? 'owner'
            : ($currentMembership?->pivot?->role ?? 'member');

        $canManageMembers = in_array($currentRole, ['owner', 'admin'], true);
    @endphp

    <x-slot name="header">
        <div class="mx-auto flex max-w-6xl flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-2xl font-black text-slate-900 dark:text-white">
                    {{ $isArabic ? 'إدارة الفريق' : 'Team Management' }}
                </h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ $isArabic ? 'إدارة أعضاء فريقك وصلاحياتهم' : 'Manage your team members and permissions' }}
                </p>
            </div>

            @if($canManageMembers)
                <button type="button"
                    onclick="teamManager.openAddModal()"
                    class="rounded-2xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-700">
                    + {{ $isArabic ? 'إضافة عضو' : 'Add Member' }}
                </button>
            @endif
        </div>
    </x-slot>

    <div dir="{{ $isArabic ? 'rtl' : 'ltr' }}"
         class="min-h-screen bg-slate-50/80 py-8 transition-colors dark:bg-slate-950 sm:py-10">

        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">

            <div id="team-alert" class="hidden rounded-2xl border p-4 text-sm font-semibold"></div>

            <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                    <div>
                        <p class="text-xs font-bold text-slate-400">
                            {{ $isArabic ? 'الفريق الحالي' : 'CURRENT TEAM' }}
                        </p>
                        <h3 class="mt-2 text-2xl font-black text-slate-900 dark:text-white">
                            {{ $team->name }}
                        </h3>
                        <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                            {{ $isArabic ? 'دورك في الفريق:' : 'Your team role:' }}
                            <span class="font-bold text-indigo-600 dark:text-indigo-400">
                                {{ ucfirst(str_replace('_', ' ', $currentRole)) }}
                            </span>
                        </p>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
    <div class="rounded-2xl bg-indigo-50 px-6 py-4 dark:bg-indigo-950/40">
        <p class="text-xs font-bold text-indigo-500">
            {{ $isArabic ? 'عدد الأعضاء' : 'TEAM MEMBERS' }}
        </p>
        <p id="member-count" class="mt-1 text-3xl font-black text-indigo-700 dark:text-indigo-300">
            {{ $members->count() }}
        </p>
    </div>

    @if($isOwner)
        <button
            type="button"
            onclick="teamManager.openTransferOwnershipModal()"
            class="inline-flex items-center justify-center gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm font-bold text-amber-700 transition hover:bg-amber-100 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/20"
        >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M8 7h12m0 0-4-4m4 4-4 4M16 17H4m0 0 4 4m-4-4 4-4"/>
            </svg>
            {{ $isArabic ? 'نقل ملكية الفريق' : 'Transfer Ownership' }}
        </button>
    @endif
</div>
                </div>
            </div>

            <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="border-b border-slate-100 px-6 py-5 dark:border-slate-800">
                    <h3 class="text-lg font-black text-slate-900 dark:text-white">
                        {{ $isArabic ? 'أعضاء الفريق' : 'Team Members' }}
                    </h3>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ $isArabic ? 'الأعضاء المسجلون في مساحة العمل الحالية' : 'Members registered in this workspace' }}
                    </p>
                </div>


{{-- Members Search & Role Filter --}}
<div class="flex flex-col gap-4 border-b border-slate-100 bg-white/70 px-4 py-5 dark:border-slate-800 dark:bg-slate-900/40 sm:flex-row sm:items-center sm:px-6">

    {{-- Search --}}
    <div class="relative min-w-0 flex-1">
        <div class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-4 text-slate-400">
            <svg xmlns="http://www.w3.org/2000/svg"
                 class="h-5 w-5"
                 fill="none"
                 viewBox="0 0 24 24"
                 stroke="currentColor"
                 stroke-width="1.8">
                <circle cx="11" cy="11" r="7"/>
                <path stroke-linecap="round" d="m16 16 4 4"/>
            </svg>
        </div>

        <input
            type="search"
            id="member-search"
            placeholder="{{ $isArabic ? 'ابحث بالاسم أو البريد الإلكتروني...' : 'Search by name or email...' }}"
            class="w-full rounded-2xl border border-slate-200 bg-slate-50 py-3 ps-11 pe-4 text-sm text-slate-700 outline-none transition-all duration-200 placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:focus:bg-slate-900"
        >
    </div>

    {{-- Role Filter --}}
    <div class="w-full sm:w-56">
        <div class="relative">
            <div class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-4 text-slate-400">
                <svg xmlns="http://www.w3.org/2000/svg"
                     class="h-5 w-5"
                     fill="none"
                     viewBox="0 0 24 24"
                     stroke="currentColor"
                     stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M4 6h16M7 12h10m-7 6h4"/>
                </svg>
            </div>

            <select
                id="member-role-filter"
                class="w-full appearance-none rounded-2xl border border-slate-200 bg-slate-50 py-3 ps-11 pe-4 text-sm font-semibold text-slate-700 outline-none transition-all duration-200 focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:focus:bg-slate-900"
            >
                <option value="all">{{ $isArabic ? 'جميع الأدوار' : 'All Roles' }}</option>
                <option value="owner">{{ $isArabic ? 'المالك' : 'Owner' }}</option>
                <option value="admin">{{ $isArabic ? 'مدير الفريق' : 'Admin' }}</option>
                <option value="member">{{ $isArabic ? 'عضو' : 'Member' }}</option>
                <option value="billing_manager">{{ $isArabic ? 'مدير الفوترة' : 'Billing Manager' }}</option>
            </select>
        </div>
    </div>

</div>

</div>


                <div class="overflow-x-auto rounded-xl">
    <table class="w-full min-w-[760px] text-start text-sm">
                        <thead class="bg-slate-50 text-xs font-bold text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                           <tr>
    <th class="whitespace-nowrap px-4 py-4 sm:px-6">{{ $isArabic ? 'العضو' : 'Member' }}</th>
    <th class="whitespace-nowrap px-4 py-4 sm:px-6">{{ $isArabic ? 'الدور' : 'Role' }}</th>
    <th class="whitespace-nowrap px-4 py-4 sm:px-6">{{ $isArabic ? 'تاريخ الانضمام' : 'Joined' }}</th>
    <th class="whitespace-nowrap px-4 py-4 sm:px-6">{{ $isArabic ? 'الإجراءات' : 'Actions' }}</th>
        </tr>
                        </thead>



<tbody id="members-table" class="divide-y divide-slate-100 dark:divide-slate-800">
    @forelse($members as $member)
        @php
            $memberRole = $member->pivot->role;
            $isMemberOwner = (int) $member->id === (int) $team->owner_id;
            $isSelf = (int) $member->id === (int) $currentUser->id;

            $canEditMember = !$isSelf && !$isMemberOwner && (
                $isOwner ||
                ($currentRole === 'admin' && in_array($memberRole, ['member', 'billing_manager'], true))
            );

            $canRemoveMember = !$isSelf && !$isMemberOwner && (
                $isOwner ||
                ($currentRole === 'admin' && in_array($memberRole, ['member', 'billing_manager'], true))
            );

            $canLeaveTeam = $isSelf && !$isOwner;
        @endphp

        <tr id="member-row-{{ $member->id }}"
         data-member-role="{{ $memberRole }}"
             class="transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/40">

<td class="px-6 py-4">
    <div class="flex items-center gap-3">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-sm font-black text-white shadow-sm transition-transform duration-200 hover:scale-105">
            {{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}
        </div>

        <div class="min-w-0">
            <div class="flex min-w-0 flex-wrap items-center gap-2 break-words font-bold text-slate-900 dark:text-white">
                {{ $member->name }}

                @if($isSelf)
                    <span class="text-xs font-medium text-indigo-500">
                        ({{ $isArabic ? 'أنت' : 'You' }})
                    </span>
                @endif
            </div>

            <div class="mt-1 break-all text-xs text-slate-500 dark:text-slate-400">
                {{ $member->email }}
            </div>
        </div>
    </div>
</td>


            <td class="px-4 py-4 sm:px-6">
                <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300">
                    @switch($memberRole)
                        @case('owner')
                            {{ $isArabic ? 'المالك' : 'Owner' }}
                            @break
                        @case('admin')
                            {{ $isArabic ? 'مدير الفريق' : 'Admin' }}
                            @break
                        @case('billing_manager')
                            {{ $isArabic ? 'مدير الفوترة' : 'Billing Manager' }}
                            @break
                        @default
                            {{ $isArabic ? 'عضو' : 'Member' }}
                    @endswitch
                </span>
            </td>

            <td class="px-6 py-4 text-xs text-slate-500 dark:text-slate-400">
                {{ $member->pivot->created_at?->format('Y-m-d') ?? '—' }}
            </td>

            <td class="px-6 py-4">
                <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                    @if($canEditMember)
                        <select
                            id="role-{{ $member->id }}"
                            class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 outline-none focus:border-indigo-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            <option value="member" @selected($memberRole === 'member')>
                                {{ $isArabic ? 'عضو' : 'Member' }}
                            </option>
                            <option value="billing_manager" @selected($memberRole === 'billing_manager')>
                                {{ $isArabic ? 'مدير الفوترة' : 'Billing Manager' }}
                            </option>

                            @if($isOwner)
                                <option value="admin" @selected($memberRole === 'admin')>
                                    {{ $isArabic ? 'مدير الفريق' : 'Admin' }}
                                </option>
                            @endif
                        </select>

                        <button
                            type="button"
                            onclick="teamManager.updateRole({{ $member->id }})"
                            class="rounded-xl bg-indigo-50 px-3 py-2 text-xs font-bold text-indigo-700 transition hover:bg-indigo-100 dark:bg-indigo-950/50 dark:text-indigo-300 dark:hover:bg-indigo-900"
                        >
                            {{ $isArabic ? 'حفظ الدور' : 'Save Role' }}
                        </button>
                    @endif

                    @if($canRemoveMember)
                        <button
                            type="button"
                            onclick="teamManager.removeMember({{ $member->id }}, @js($member->name))"
                            class="rounded-xl bg-rose-50 px-3 py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-300 dark:hover:bg-rose-900"
                        >
                            {{ $isArabic ? 'إزالة' : 'Remove' }}
                        </button>
                    @endif

                    @if($canLeaveTeam)
                        <button
                            type="button"
                            onclick="teamManager.leaveTeam()"
                            class="rounded-xl bg-amber-50 px-3 py-2 text-xs font-bold text-amber-700 transition hover:bg-amber-100 dark:bg-amber-950/40 dark:text-amber-300 dark:hover:bg-amber-900"
                        >
                            {{ $isArabic ? 'مغادرة الفريق' : 'Leave Team' }}
                        </button>
                    @endif

                    @if(!$canEditMember && !$canRemoveMember && !$canLeaveTeam)
                        <span class="text-xs text-slate-400">
                            {{ $isArabic ? 'لا توجد إجراءات' : 'No actions' }}
                        </span>
                    @endif
                </div>
            </td>
        </tr>
    @empty
        <tr id="empty-members-row">
            <td colspan="4" class="px-6 py-14 text-center">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-3xl bg-indigo-50 text-indigo-500 dark:bg-indigo-950/50 dark:text-indigo-300">
                    <svg xmlns="http://www.w3.org/2000/svg"
                         class="h-8 w-8"
                         fill="none"
                         viewBox="0 0 24 24"
                         stroke="currentColor"
                         stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m16-10a4 4 0 1 0 0-8m4 18v-2a4 4 0 0 0-3-3.87M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z"/>
                    </svg>
                </div>

                <h3 class="mt-5 text-lg font-black text-slate-900 dark:text-white">
                    {{ $isArabic ? 'لا يوجد أعضاء بعد' : 'No team members yet' }}
                </h3>

                <p class="mx-auto mt-2 max-w-sm text-sm leading-7 text-slate-500 dark:text-slate-400">
                    {{ $isArabic ? 'ابدأ بإضافة أعضاء إلى فريقك لتتمكنوا من العمل معاً.' : 'Start by adding members to your team and collaborate together.' }}
                </p>

                @if($canManageMembers)
                    <button
    type="button"
    onclick="teamManager.openAddModal()"
    class="mt-6 inline-flex items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-indigo-600 to-violet-600 px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-indigo-600/25 transition-all duration-200 hover:-translate-y-0.5 hover:from-indigo-700 hover:to-violet-700 hover:shadow-xl hover:shadow-indigo-600/30 active:translate-y-0"
>
    <svg xmlns="http://www.w3.org/2000/svg"
         class="h-5 w-5"
         fill="none"
         viewBox="0 0 24 24"
         stroke="currentColor"
         stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round"
              d="M12 5v14m-7-7h14"/>
    </svg>

    {{ $isArabic ? 'إضافة عضو جديد' : 'Add Team Member' }}
</button>
                @endif
            </td>
        </tr>
    @endforelse
</tbody>

 </table>
                </div>
            </div>
        </div>
    </div>



{{-- Add Member Modal --}}
<div id="add-member-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto bg-slate-950/60 p-4 backdrop-blur-sm"
     dir="{{ $isArabic ? 'rtl' : 'ltr' }}">

    <div class="my-auto w-full max-w-lg overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">

        {{-- Header --}}
        <div class="border-b border-slate-100 px-6 py-6 dark:border-slate-800 sm:px-8">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm10 0v6m3-3h-6"/>
                        </svg>
                    </div>

                    <div>
                        <h3 class="text-lg font-black text-slate-900 dark:text-white">
                            {{ $isArabic ? 'إضافة عضو جديد' : 'Add New Member' }}
                        </h3>
                        <p class="mt-1 text-xs leading-5 text-slate-500 dark:text-slate-400">
                            {{ $isArabic ? 'أضف شخصاً جديداً إلى مساحة عمل فريقك' : 'Invite someone to join your team workspace' }}
                        </p>
                    </div>
                </div>

                <button type="button"
                        onclick="teamManager.closeAddModal()"
                        aria-label="{{ $isArabic ? 'إغلاق' : 'Close' }}"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Form --}}
        <form id="add-member-form" class="space-y-6 p-6 sm:p-8">

            {{-- Email --}}
            <div>
                <label for="add-member-email" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-300">
                    {{ $isArabic ? 'البريد الإلكتروني' : 'Email Address' }}
                    <span class="text-rose-500">*</span>
                </label>

                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-4 text-slate-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="m3 7 9 6 9-6"/>
                        </svg>
                    </div>

                    <input type="email"
                           id="add-member-email"
                           name="email"
                           required
                           autocomplete="email"
                           placeholder="example@email.com"
                           class="w-full rounded-2xl border border-slate-200 bg-slate-50 py-3.5 ps-12 pe-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:focus:bg-slate-900">
                </div>

                <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                    {{ $isArabic ? 'أدخل البريد الإلكتروني للحساب الذي تريد إضافته.' : 'Enter the email address of the account you want to add.' }}
                </p>
            </div>



{{-- Role --}}
<div>
    <label for="add-member-role" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-300">
        {{ $isArabic ? 'دور العضو' : 'Member Role' }}
    </label>

    <div class="relative">
        <select name="role"
                id="add-member-role"
                required
                onchange="teamManager.updateRoleDescription(this.value)"
                class="w-full appearance-none rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3.5 pe-11 text-sm font-semibold text-slate-800 outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:focus:bg-slate-900">

            <option value="member">
                {{ $isArabic ? 'عضو' : 'Member' }}
            </option>

            <option value="billing_manager">
                {{ $isArabic ? 'مدير الفوترة' : 'Billing Manager' }}
            </option>

            @if($isOwner)
                <option value="admin">
                    {{ $isArabic ? 'مدير الفريق' : 'Admin' }}
                </option>
            @endif
        </select>

        <div class="pointer-events-none absolute inset-y-0 end-0 flex items-center pe-4 text-slate-400">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="m7 10 5 5 5-5"/>
            </svg>
        </div>
    </div>

    {{-- Role Description --}}
    <div class="mt-3 flex items-start gap-3 rounded-2xl border border-indigo-100 bg-indigo-50/70 p-4 dark:border-indigo-500/20 dark:bg-indigo-500/5">
        <div class="mt-0.5 shrink-0 text-indigo-600 dark:text-indigo-400">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <circle cx="12" cy="12" r="9"/>
                <path stroke-linecap="round" d="M12 11v5m0-8h.01"/>
            </svg>
        </div>

        <div>
            <p id="add-member-role-title" class="text-xs font-black text-indigo-900 dark:text-indigo-300">
                {{ $isArabic ? 'عضو' : 'Member' }}
            </p>

            <p id="add-member-role-description" class="mt-1 text-xs leading-6 text-indigo-800/80 dark:text-indigo-200/70">
                {{ $isArabic
                    ? 'يمكنه استخدام موارد الفريق ضمن الصلاحيات الممنوحة له.'
                    : 'Can use team resources within the permissions granted to them.' }}
            </p>
        </div>
    </div>
</div>


            {{-- Error --}}
            <div id="add-member-error"
                 role="alert"
                 aria-live="polite"
                 class="hidden rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm leading-6 text-rose-700 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-300">
            </div>

            {{-- Actions --}}
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 dark:border-slate-800 sm:flex-row sm:justify-end">

                <button type="button"
                        onclick="teamManager.closeAddModal()"
                        class="rounded-2xl border border-slate-200 bg-white px-6 py-3 text-sm font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                    {{ $isArabic ? 'إلغاء' : 'Cancel' }}
                </button>

                <button type="submit"
                        id="add-member-submit"
                        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-indigo-600 to-violet-600 px-7 py-3 text-sm font-bold text-white shadow-lg shadow-indigo-500/20 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-indigo-500/25 disabled:cursor-not-allowed disabled:opacity-50">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14"/>
                    </svg>
                    {{ $isArabic ? 'إضافة العضو' : 'Add Member' }}
                </button>

            </div>
        </form>
    </div>
</div>

{{-- Transfer Ownership Modal --}}
@if($isOwner)
    <div id="transfer-ownership-modal"
         class="fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto bg-slate-950/60 p-4 backdrop-blur-sm"
         dir="{{ $isArabic ? 'rtl' : 'ltr' }}">

        <div class="my-auto w-full max-w-lg overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">

            {{-- Header --}}
            <div class="border-b border-slate-100 px-6 py-6 dark:border-slate-800 sm:px-8">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                      d="M8 7h12m0 0-4-4m4 4-4 4M16 17H4m0 0 4 4m-4-4 4-4"/>
                            </svg>
                        </div>

                        <div>
                            <h3 class="text-lg font-black text-slate-900 dark:text-white">
                                {{ $isArabic ? 'نقل ملكية الفريق' : 'Transfer Team Ownership' }}
                            </h3>
                            <p class="mt-1 text-xs leading-5 text-slate-500 dark:text-slate-400">
                                {{ $isArabic ? 'اختر عضواً ليصبح المالك الجديد للفريق.' : 'Choose a member to become the new team owner.' }}
                            </p>
                        </div>
                    </div>

                    <button type="button"
                            onclick="teamManager.closeTransferOwnershipModal()"
                            aria-label="{{ $isArabic ? 'إغلاق' : 'Close' }}"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="m6 6 12 12M18 6 6 18"/>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Content --}}
            <div class="space-y-6 p-6 sm:p-8">

                <div>
                    <label for="new-owner-id" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-300">
                        {{ $isArabic ? 'المالك الجديد' : 'New Owner' }}
                    </label>

                    <select id="new-owner-id"
                            class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3.5 text-sm font-semibold text-slate-800 outline-none transition focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 dark:border-slate-700 dark:bg-slate-800 dark:text-white">

                        <option value="">
                            {{ $isArabic ? 'اختر عضواً...' : 'Select a member...' }}
                        </option>

                        @foreach($members as $member)
                            @if((int) $member->id !== (int) $currentUser->id)
                                <option value="{{ $member->id }}">
                                    {{ $member->name }} — {{ $member->email }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>

                {{-- Warning --}}
                <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-500/20 dark:bg-amber-500/5">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-600 dark:text-amber-400"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M12 9v4m0 4h.01M10.3 3.86 2.82 17a2 2 0 0 0 1.74 3h14.88a2 2 0 0 0 1.74-3L13.7 3.86a2 2 0 0 0-3.48 0Z"/>
                    </svg>

                    <p class="text-xs leading-6 text-amber-800 dark:text-amber-300">
                        {{ $isArabic
                            ? 'تنبيه: بعد نقل الملكية، سيصبح العضو المختار هو المالك الجديد، وسيتحول دورك تلقائياً إلى Admin.'
                            : 'Warning: The selected member will become the new owner, and your role will automatically change to Admin.' }}
                    </p>
                </div>

                {{-- Actions --}}
                <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 dark:border-slate-800 sm:flex-row sm:justify-end">

                    <button type="button"
                            onclick="teamManager.closeTransferOwnershipModal()"
                            class="rounded-2xl border border-slate-200 bg-white px-6 py-3 text-sm font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                        {{ $isArabic ? 'إلغاء' : 'Cancel' }}
                    </button>

                    <button type="button"
                            onclick="teamManager.transferOwnership()"
                            id="transfer-ownership-submit"
                            class="inline-flex items-center justify-center gap-2 rounded-2xl bg-amber-600 px-7 py-3 text-sm font-bold text-white shadow-lg shadow-amber-500/20 transition hover:bg-amber-700 disabled:cursor-not-allowed disabled:opacity-50">
                        {{ $isArabic ? 'متابعة النقل' : 'Continue Transfer' }}
                    </button>

                </div>
            </div>
        </div>
    </div>
@endif

{{-- Team Action Confirmation Modal --}}
<div id="team-confirm-modal"
     class="fixed inset-0 z-[110] hidden items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
     dir="{{ $isArabic ? 'rtl' : 'ltr' }}">

    <div class="w-full max-w-md scale-95 rounded-3xl border border-slate-200 bg-white p-7 opacity-0 shadow-2xl transition-all duration-200 dark:border-slate-700 dark:bg-slate-900"
         id="team-confirm-panel">

        <div class="mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-50 text-rose-600 dark:bg-rose-950/50 dark:text-rose-300">
            <svg xmlns="http://www.w3.org/2000/svg"
                 class="h-7 w-7"
                 fill="none"
                 viewBox="0 0 24 24"
                 stroke="currentColor"
                 stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M12 9v3m0 4h.01M10.3 3.9 2.7 17.2A2 2 0 0 0 4.4 20h15.2a2 2 0 0 0 1.7-2.8L13.7 3.9a2 2 0 0 0-3.4 0Z"/>
            </svg>
        </div>

        <h3 id="team-confirm-title"
            class="text-xl font-black text-slate-900 dark:text-white">
            {{ $isArabic ? 'تأكيد الإجراء' : 'Confirm Action' }}
        </h3>

        <p id="team-confirm-message"
           class="mt-3 text-sm leading-7 text-slate-500 dark:text-slate-400">
        </p>

        <div class="mt-7 flex justify-end gap-3">
            <button type="button"
                    onclick="teamManager.closeConfirmModal()"
                    class="rounded-2xl bg-slate-100 px-5 py-3 text-sm font-bold text-slate-600 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                {{ $isArabic ? 'إلغاء' : 'Cancel' }}
            </button>

            <button type="button"
                    id="team-confirm-submit"
                    onclick="teamManager.confirmAction()"
                    class="rounded-2xl bg-rose-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60">
                {{ $isArabic ? 'تأكيد' : 'Confirm' }}
            </button>
        </div>
    </div>
</div>


<script>

const teamManager = {
    teamId: @json($team->id),

    openAddModal() {
        const modal = document.getElementById('add-member-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    },

    closeAddModal() {
        const modal = document.getElementById('add-member-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    },


openTransferOwnershipModal() {
    const modal = document.getElementById('transfer-ownership-modal');
    const select = document.getElementById('new-owner-id');

    if (!modal || !select) return;

    select.value = '';

    modal.classList.remove('hidden');
    modal.classList.add('flex');
},

closeTransferOwnershipModal() {
    const modal = document.getElementById('transfer-ownership-modal');

    if (!modal) return;

    modal.classList.add('hidden');
    modal.classList.remove('flex');
},


transferOwnership() {
    const select = document.getElementById('new-owner-id');
    const newOwnerId = select?.value;

    if (!newOwnerId) {
        this.showAlert(
            @json($isArabic ? 'يرجى اختيار العضو الذي سيتولى الملكية.' : 'Please select the new owner.'),
            'error'
        );
        return;
    }

    const selectedName = select.options[select.selectedIndex].text;

    this.closeTransferOwnershipModal();

    this.openConfirmModal(
        @json($isArabic ? 'تأكيد نقل ملكية الفريق' : 'Confirm Team Ownership Transfer'),

        @json($isArabic ? 'هل أنت متأكد من نقل ملكية الفريق إلى:' : 'Are you sure you want to transfer team ownership to:')
        + ' ' + selectedName + '\n\n' +
        @json($isArabic ? 'بعد إتمام النقل، سيتحول دورك تلقائياً إلى Admin ولن تعود مالك الفريق.' : 'Your role will become Admin after the transfer, and you will no longer be the team owner.'),

        async () => {
            const result = await this.sendRequest(
                `/api/teams/${this.teamId}/transfer-ownership`,
                'POST',
                {
                    new_owner_id: Number(newOwnerId)
                }
            );

            this.showAlert(
                result.message || @json($isArabic ? 'تم نقل ملكية الفريق بنجاح.' : 'Team ownership transferred successfully.'),
                'success'
            );
               setTimeout(() => window.location.reload(), 1200);
        }
    );
},
     showAlert(message, type = 'success') {
    const alertBox = document.getElementById('team-alert');

    const isSuccess = type === 'success';

    alertBox.className = `
        fixed top-5 z-[100] start-1/2 -translate-x-1/2
        flex items-center gap-3
        w-[calc(100%-2rem)] max-w-md
        rounded-2xl border p-4 shadow-xl backdrop-blur
        transition-all duration-300
        ${isSuccess
            ? 'border-emerald-200 bg-white/95 text-emerald-700 dark:border-emerald-800 dark:bg-slate-900/95 dark:text-emerald-300'
            : 'border-rose-200 bg-white/95 text-rose-700 dark:border-rose-800 dark:bg-slate-900/95 dark:text-rose-300'
        }
    `;

    alertBox.innerHTML = '';

    const icon = document.createElement('span');
    icon.textContent = isSuccess ? '✓' : '!';
    icon.className = 'flex h-8 w-8 shrink-0 items-center justify-center rounded-full font-black ' +
        (isSuccess ? 'bg-emerald-100 dark:bg-emerald-900/50' : 'bg-rose-100 dark:bg-rose-900/50');

    const text = document.createElement('span');
    text.textContent = message;
    text.className = 'text-sm font-bold';

    alertBox.append(icon, text);
    alertBox.classList.remove('hidden');

    clearTimeout(this.toastTimer);

    this.toastTimer = setTimeout(() => {
        alertBox.classList.add('hidden');
    }, 3500);
},

setButtonLoading(button, loading, loadingText = 'Processing...') {
    if (!button) return;

    if (loading) {
        button.dataset.originalHtml = button.innerHTML;
        button.disabled = true;
        button.innerHTML = `
            <span class="inline-flex items-center gap-2">
                <span class="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent"></span>
                <span>${loadingText}</span>
            </span>
        `;
        button.classList.add('cursor-not-allowed', 'opacity-70');
    } else {
        button.innerHTML = button.dataset.originalHtml || button.innerHTML;
        button.disabled = false;
        button.classList.remove('cursor-not-allowed', 'opacity-70');
    }
},

confirmCallback: null,

openConfirmModal(title, message, callback) {
    const modal = document.getElementById('team-confirm-modal');
    const panel = document.getElementById('team-confirm-panel');

    document.getElementById('team-confirm-title').textContent = title;
    document.getElementById('team-confirm-message').textContent = message;

    this.confirmCallback = callback;

    modal.classList.remove('hidden');
    modal.classList.add('flex');

    requestAnimationFrame(() => {
        panel.classList.remove('scale-95', 'opacity-0');
        panel.classList.add('scale-100', 'opacity-100');
    });
},

closeConfirmModal() {
    const modal = document.getElementById('team-confirm-modal');
    const panel = document.getElementById('team-confirm-panel');

    panel.classList.remove('scale-100', 'opacity-100');
    panel.classList.add('scale-95', 'opacity-0');

    setTimeout(() => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }, 200);

    this.confirmCallback = null;
},

filterMembers() {
    const searchInput = document.getElementById('member-search');
    const roleFilter = document.getElementById('member-role-filter');

    const search = searchInput.value.trim().toLocaleLowerCase();
    const selectedRole = roleFilter.value;

    const rows = document.querySelectorAll(
        '#members-table tr[id^="member-row-"]'
    );

    let visibleCount = 0;

    rows.forEach(row => {
        const text = row.textContent.toLocaleLowerCase();
        const role = row.dataset.memberRole;

        const matchesSearch = text.includes(search);
        const matchesRole =
            selectedRole === 'all' || role === selectedRole;

        const visible = matchesSearch && matchesRole;

        row.classList.toggle('hidden', !visible);

        if (visible) visibleCount++;
    });

    let emptyRow = document.getElementById('no-search-results');

    if (rows.length > 0 && visibleCount === 0) {
        if (!emptyRow) {
            emptyRow = document.createElement('tr');
            emptyRow.id = 'no-search-results';
            emptyRow.innerHTML = `
                <td colspan="4" class="px-6 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                    ${document.documentElement.lang === 'ar'
                        ? 'لا توجد نتائج مطابقة لبحثك'
                        : 'No matching members found'}
                </td>
            `;
            document.getElementById('members-table').appendChild(emptyRow);
        }
    } else {
        emptyRow?.remove();
    }
},

async confirmAction() {
    if (!this.confirmCallback) return;

    const button = document.getElementById('team-confirm-submit');

    this.setButtonLoading(
        button,
        true,
        @json($isArabic ? 'جارٍ التنفيذ...' : 'Processing...')
    );

    try {
    await this.confirmCallback();
} catch (error) {
    this.showAlert(error.message, 'error');
} finally {
    this.setButtonLoading(button, false);
    this.closeConfirmModal();
}
},



    async sendRequest(url, method, body = null) {
        const headers = {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        };

        const options = {
            method,
            credentials: 'same-origin',
            headers
        };

        if (body !== null) {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }

        const response = await fetch(url, options);
        const result = await response.json();

        if (!response.ok) {
            let message = result.message || 'Something went wrong.';

            if (result.errors) {
                message = Object.values(result.errors).flat().join('\n');
            }

            throw new Error(message);
        }

        return result;
    },


async addMember(event) {
    event.preventDefault();

    const form = event.target;
    const submitButton = document.getElementById('add-member-submit');
    const errorBox = document.getElementById('add-member-error');

    if (submitButton.disabled) return;

    errorBox.textContent = '';
    errorBox.classList.add('hidden');

    const originalButtonContent = submitButton.innerHTML;
    const formData = new FormData(form);

    submitButton.disabled = true;
    submitButton.innerHTML = `
        <svg class="h-5 w-5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"></path>
        </svg>
        ${@json($isArabic ? 'جارٍ الإضافة...' : 'Adding...')}
    `;

    try {
        await this.sendRequest(
            `/api/teams/${this.teamId}/members`,
            'POST',
            {
                email: formData.get('email').trim(),
                role: formData.get('role')
            }
        );

        this.closeAddModal();

        this.showAlert(
            @json($isArabic ? 'تمت إضافة العضو بنجاح.' : 'Team member added successfully.'),
            'success'
        );

        setTimeout(() => window.location.reload(), 900);

    } catch (error) {
        errorBox.textContent = error.message || @json($isArabic ? 'حدث خطأ أثناء إضافة العضو.' : 'An error occurred while adding the member.');
        errorBox.classList.remove('hidden');

    } finally {
        submitButton.disabled = false;
        submitButton.innerHTML = originalButtonContent;
    }
},



async updateRole(userId) {
    const select = document.getElementById(`role-${userId}`);
    const button = select.nextElementSibling;
    const selectedRole = select.value;

    this.setButtonLoading(
        button,
        true,
        @json($isArabic ? 'جارٍ الحفظ...' : 'Saving...')
    );

    select.disabled = true;

    try {
        const result = await this.sendRequest(
            `/api/teams/${this.teamId}/members/${userId}`,
            'PATCH',
            { role: selectedRole }
        );

        this.showAlert(
            result.message || @json($isArabic ? 'تم تحديث الدور بنجاح.' : 'Role updated successfully.')
        );

        const roleBadge = document.querySelector(`#member-row-${userId} td:nth-child(2) span`);

        if (roleBadge) {
            const labels = {
                member: @json($isArabic ? 'عضو' : 'Member'),
                billing_manager: @json($isArabic ? 'مدير الفوترة' : 'Billing Manager'),
                admin: @json($isArabic ? 'مدير الفريق' : 'Admin')
            };

            roleBadge.textContent = labels[selectedRole] || selectedRole;
        }

    } catch (error) {
        this.showAlert(error.message, 'error');
    } finally {
        select.disabled = false;
        this.setButtonLoading(button, false);
    }
},


updateRoleDescription(role) {
    const title = document.getElementById('add-member-role-title');
    const description = document.getElementById('add-member-role-description');

    const roleDescriptions = {
        member: {
            title: @json($isArabic ? 'عضو' : 'Member'),
            description: @json($isArabic
                ? 'يمكنه استخدام موارد الفريق ضمن الصلاحيات الممنوحة له.'
                : 'Can use team resources within the permissions granted to them.')
        },
        billing_manager: {
            title: @json($isArabic ? 'مدير الفوترة' : 'Billing Manager'),
            description: @json($isArabic
                ? 'يمكنه الوصول إلى مهام الفوترة وإدارة الفواتير والاشتراكات حسب صلاحياته.'
                : 'Can access billing tasks and manage invoices and subscriptions within their permissions.')
        },
        admin: {
            title: @json($isArabic ? 'مدير الفريق' : 'Admin'),
            description: @json($isArabic
                ? 'يمكنه إدارة أعضاء الفريق وتعديل أدوار الأعضاء العاديين، دون صلاحيات المالك.'
                : 'Can manage team members and update ordinary member roles, without owner privileges.')
        }
    };

    const selectedRole = roleDescriptions[role] || roleDescriptions.member;

    title.textContent = selectedRole.title;
    description.textContent = selectedRole.description;
},



removeMember(userId, memberName) {
    const title = @json($isArabic ? 'إزالة عضو من الفريق' : 'Remove Team Member');
    const message = @json($isArabic ? 'هل أنت متأكد من إزالة هذا العضو؟ لا يمكنه الوصول إلى مساحة العمل بعد ذلك.' : 'Are you sure you want to remove this member? They will lose access to this workspace.');

    this.openConfirmModal(title, `${message}\n${memberName}`, async () => {
        const row = document.getElementById(`member-row-${userId}`);

        try {
            const result = await this.sendRequest(
                `/api/teams/${this.teamId}/members/${userId}`,
                'DELETE'
            );


row?.remove();

const remainingRows = document.querySelectorAll(
    '#members-table tr[id^="member-row-"]'
);

if (remainingRows.length === 0) {
    document.getElementById('members-table').innerHTML = `
        <tr id="empty-members-row">
            <td colspan="4" class="px-6 py-14 text-center">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-3xl bg-indigo-50 text-indigo-500 dark:bg-indigo-950/50 dark:text-indigo-300">
                    <span class="text-3xl">👥</span>
                </div>

                <h3 class="mt-5 text-lg font-black text-slate-900 dark:text-white">
                    ${@json($isArabic ? 'لا يوجد أعضاء بعد' : 'No team members yet')}
                </h3>

                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                    ${@json($isArabic ? 'يمكنك إضافة أعضاء جدد إلى فريقك.' : 'You can add new members to your team.')}
                </p>

                <button
    type="button"
    onclick="teamManager.openAddModal()"
    class="mt-6 inline-flex items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-indigo-600 to-violet-600 px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-indigo-600/25 transition-all duration-200 hover:-translate-y-0.5 hover:from-indigo-700 hover:to-violet-700 hover:shadow-xl hover:shadow-indigo-600/30 active:translate-y-0"
>
    <svg xmlns="http://www.w3.org/2000/svg"
         class="h-5 w-5"
         fill="none"
         viewBox="0 0 24 24"
         stroke="currentColor"
         stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round"
              d="M12 5v14m-7-7h14"/>
    </svg>

    ${@json($isArabic ? 'إضافة عضو جديد' : 'Add Team Member')}
</button>
            </td>
        </tr>
    `;
}

const count = document.getElementById('member-count');


            if (count) {
                count.textContent = Math.max(0, Number(count.textContent) - 1);
            }

            this.showAlert(
                result.message || @json($isArabic ? 'تمت إزالة العضو بنجاح.' : 'Member removed successfully.')
            );
        } catch (error) {
            this.showAlert(error.message, 'error');
        }
    });
},





leaveTeam() {
    this.openConfirmModal(
        @json($isArabic ? 'مغادرة الفريق' : 'Leave Team'),
        @json($isArabic ? 'هل أنت متأكد من مغادرة هذا الفريق؟ ستفقد إمكانية الوصول إلى مساحة العمل.' : 'Are you sure you want to leave this team? You will lose access to this workspace.'),
        async () => {
            try {
                await this.sendRequest(
                    `/api/teams/${this.teamId}/members/${@json($currentUser->id)}`,
                    'DELETE'
                );

                window.location.href = @json(route('dashboard'));
            } catch (error) {
                this.showAlert(error.message, 'error');
            }
        }
    );
},

};


    document.getElementById('add-member-form')
        .addEventListener('submit', event => teamManager.addMember(event));

        // Members Search & Role Filter
const memberSearch = document.getElementById('member-search');
const memberRoleFilter = document.getElementById('member-role-filter');

if (memberSearch) {
    memberSearch.addEventListener('input', () => {
        teamManager.filterMembers();
    });
}

if (memberRoleFilter) {
    memberRoleFilter.addEventListener('change', () => {
        teamManager.filterMembers();
    });
}
</script>

</x-app-layout>
