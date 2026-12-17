@extends('layouts.app')

@section('title', 'مركز الرسائل وملاحظات الأهالي')

@push('styles')
<style>
    .pn-tabs-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        background: var(--tk-surface, #ffffff);
        border: 1px solid var(--tk-border, #E9E2FF);
        padding: 8px;
        border-radius: 22px;
        box-shadow: 0 4px 16px rgba(46, 26, 115, 0.04);
    }
    .pn-tab {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 16px;
        border-radius: 15px;
        font-size: 13px;
        font-weight: 800;
        color: var(--tk-muted, #55507A);
        background: transparent;
        transition: all 0.18s ease;
        text-decoration: none;
        white-space: nowrap;
    }
    .pn-tab:hover {
        background: var(--tk-surface-soft, #F7F4FF);
        color: var(--tk-ink, #221A45);
    }
    .pn-tab.active {
        background: rgb(var(--brand-primary));
        color: #ffffff !important;
        box-shadow: 0 6px 16px rgb(var(--brand-primary) / 0.28);
    }
    .pn-tab-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 22px;
        height: 22px;
        padding: 0 7px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 800;
        background: rgba(108, 67, 224, 0.1);
        color: rgb(var(--brand-primary));
    }
    .pn-tab.active .pn-tab-badge {
        background: rgba(255, 255, 255, 0.22);
        color: #ffffff;
    }
    .pn-tab-badge.pending {
        background: #FFE4E1;
        color: #B91C1C;
    }
    .pn-tab.active .pn-tab-badge.pending {
        background: #FFD166;
        color: #2B1A00;
    }

    .pn-thread-card {
        background: var(--tk-surface, #ffffff);
        border: 1.5px solid var(--tk-border, #EBE5FF);
        border-radius: 24px;
        overflow: hidden;
        transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
        box-shadow: 0 4px 18px rgba(34, 26, 69, 0.04);
    }
    .pn-thread-card:hover {
        border-color: rgb(var(--brand-primary) / 0.35);
        box-shadow: 0 10px 28px rgba(34, 26, 69, 0.07);
    }
    .pn-thread-card.is-urgent {
        border-color: #FDA4AF;
        box-shadow: 0 6px 22px rgba(244, 63, 94, 0.10);
    }

    .pn-bubble-parent {
        background: var(--tk-surface-soft, #FAF8FF);
        border: 1px solid var(--tk-border, #EAE3FF);
        border-radius: 18px;
        border-top-right-radius: 4px;
    }
    .pn-bubble-reply-spec {
        background: #ECFDF5;
        border: 1px solid #A7F3D0;
        border-radius: 18px;
        border-top-left-radius: 4px;
    }
    .pn-bubble-reply-admin {
        background: #EEF2FF;
        border: 1px solid #C7D2FE;
        border-radius: 18px;
        border-top-left-radius: 4px;
    }
    .pn-internal-note {
        background: #FFFBEB;
        border: 1px dashed #F59E0B;
        border-radius: 14px;
    }

    /* Dark Mode Overrides */
    html[data-theme="dark"] .pn-tabs-bar,
    html[data-theme="dark"] .pn-thread-card {
        background: #1B1830;
        border-color: rgba(167, 139, 250, 0.18);
    }
    html[data-theme="dark"] .pn-thread-card.is-urgent {
        border-color: rgba(251, 113, 133, 0.55);
    }
    html[data-theme="dark"] .pn-tab {
        color: #C4BFE0;
    }
    html[data-theme="dark"] .pn-tab:hover {
        background: rgba(255, 255, 255, 0.06);
        color: #FFFFFF;
    }
    html[data-theme="dark"] .pn-bubble-parent {
        background: #242040;
        border-color: rgba(167, 139, 250, 0.2);
    }
    html[data-theme="dark"] .pn-bubble-reply-spec {
        background: rgba(16, 185, 129, 0.14);
        border-color: rgba(52, 211, 153, 0.35);
    }
    html[data-theme="dark"] .pn-bubble-reply-admin {
        background: rgba(99, 102, 241, 0.16);
        border-color: rgba(129, 140, 248, 0.38);
    }
    html[data-theme="dark"] .pn-internal-note {
        background: rgba(245, 158, 11, 0.14);
        border-color: rgba(251, 191, 36, 0.45);
    }
</style>
@endpush

@section('content')
@php
    $currentFilter = request('filter', '');
    $currentSpecId = request('specialist_id', '');
    $currentSearch = request('search', '');
    $currentUserName = auth()->user()?->name ?? 'مدير النظام';
@endphp

<div class="space-y-6 pb-10">

    <!-- ==================== العنوان الرئيسي والتوجيه ==================== -->
    <div class="tk-head">
        <div>
            <h1 class="flex items-center gap-3">
                <span>مركز رسائل وملاحظات الأهالي</span>
            </h1>
            <p class="mt-1">
                رؤية شاملة لإدارة المركز لمتابعة <strong>رسائل وشكاوى الأهالي للإدارة</strong> و<strong>المحادثات بين الأهالي والأخصائيين</strong> — بينما يرى كل أخصائي رسائله الخاصة فقط.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-2xl text-xs font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800">
                <i class="fa-solid fa-shield-halved"></i>
                صلاحية الإدارة: عرض كامل
            </span>
        </div>
    </div>

    <!-- ==================== مؤشرات سريعة ==================== -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('admin.parent-notes.index', ['tab' => $tab === 'ratings' ? 'all' : $tab, 'filter' => 'new']) }}"
           class="tk-card p-5 flex items-center justify-between hover:-translate-y-0.5 transition group">
            <div>
                <p class="text-xs font-bold text-slate-500">رسائل بانتظار الرد</p>
                <p class="text-3xl font-black text-rose-600 mt-1">{{ $newNotesCount }}</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg group-hover:scale-105 transition">
                <i class="fa-solid fa-envelope-open-text"></i>
            </div>
        </a>

        <a href="{{ route('admin.parent-notes.index', ['tab' => $tab === 'ratings' ? 'all' : $tab, 'filter' => 'urgent']) }}"
           class="tk-card p-5 flex items-center justify-between hover:-translate-y-0.5 transition group">
            <div>
                <p class="text-xs font-bold text-slate-500">رسائل عاجلة</p>
                <p class="text-3xl font-black text-amber-600 mt-1">{{ $urgentNotesCount }}</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg group-hover:scale-105 transition">
                <i class="fa-solid fa-fire"></i>
            </div>
        </a>

        <a href="{{ route('admin.parent-notes.index', ['tab' => $tab === 'ratings' ? 'all' : $tab, 'filter' => 'resolved']) }}"
           class="tk-card p-5 flex items-center justify-between hover:-translate-y-0.5 transition group">
            <div>
                <p class="text-xs font-bold text-slate-500">تم الرد والمتابعة</p>
                <p class="text-3xl font-black text-emerald-600 mt-1">{{ $resolvedNotesCount }}</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg group-hover:scale-105 transition">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </a>

        <a href="{{ route('admin.parent-notes.index', ['tab' => 'ratings']) }}"
           class="tk-card p-5 flex items-center justify-between hover:-translate-y-0.5 transition group">
            <div>
                <p class="text-xs font-bold text-slate-500">متوسط تقييمات الأهالي</p>
                <div class="flex items-baseline gap-1.5 mt-1">
                    <p class="text-3xl font-black text-purple-700">{{ $avgRating }}</p>
                    <span class="text-xs font-bold text-amber-500"><i class="fa-solid fa-star"></i> ({{ $totalRatingsCount }})</span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center text-lg group-hover:scale-105 transition">
                <i class="fa-solid fa-award"></i>
            </div>
        </a>
    </div>

    <!-- ==================== شريط التبويبات المنظّم ==================== -->
    <div class="pn-tabs-bar">
        <a href="{{ route('admin.parent-notes.index', ['tab' => 'all']) }}"
           class="pn-tab {{ $tab === 'all' ? 'active' : '' }}">
            <i class="fa-solid fa-inbox"></i>
            <span>كل رسائل الأهالي</span>
            <span class="pn-tab-badge {{ $allParentsPendingCount > 0 ? 'pending' : '' }}">
                {{ $allParentsCount }}
            </span>
        </a>

        <a href="{{ route('admin.parent-notes.index', ['tab' => 'center']) }}"
           class="pn-tab {{ $tab === 'center' ? 'active' : '' }}">
            <i class="fa-solid fa-building"></i>
            <span>رسائل وشكاوى للإدارة</span>
            <span class="pn-tab-badge {{ $centerPendingCount > 0 ? 'pending' : '' }}">
                {{ $centerCount }}
            </span>
        </a>

        <a href="{{ route('admin.parent-notes.index', ['tab' => 'specialists']) }}"
           class="pn-tab {{ $tab === 'specialists' ? 'active' : '' }}">
            <i class="fa-solid fa-user-doctor"></i>
            <span>المحادثات بين الأهل والأخصائيين</span>
            <span class="pn-tab-badge {{ $specialistsPendingCount > 0 ? 'pending' : '' }}">
                {{ $specialistsCount }}
            </span>
        </a>

        <a href="{{ route('admin.parent-notes.index', ['tab' => 'apologies']) }}"
           class="pn-tab {{ $tab === 'apologies' ? 'active' : '' }}">
            <i class="fa-solid fa-bell-slash"></i>
            <span>الاعتذارات وإشعارات النظام</span>
            <span class="pn-tab-badge">
                {{ $apologiesCount }}
            </span>
        </a>

        <a href="{{ route('admin.parent-notes.index', ['tab' => 'ratings']) }}"
           class="pn-tab {{ $tab === 'ratings' ? 'active' : '' }}">
            <i class="fa-solid fa-star"></i>
            <span>تقييمات الأهالي</span>
            <span class="pn-tab-badge">
                {{ $totalRatingsCount }}
            </span>
        </a>
    </div>

    <!-- ==================== شريط البحث والفلترة ==================== -->
    <div class="tk-card p-4">
        <form action="{{ route('admin.parent-notes.index') }}" method="GET" class="flex flex-col lg:flex-row items-stretch lg:items-center gap-3">
            <input type="hidden" name="tab" value="{{ $tab }}">
            @if($currentFilter)
                <input type="hidden" name="filter" value="{{ $currentFilter }}">
            @endif

            <!-- حقل البحث -->
            <div class="relative flex-1 min-w-[220px]">
                <i class="fa-solid fa-magnifying-glass absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="text"
                       name="search"
                       value="{{ $currentSearch }}"
                       placeholder="ابحث باسم الطفل، الكود، ولي الأمر، الأخصائي، أو محتوى الرسالة..."
                       class="w-full pr-9 pl-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold outline-none focus:border-purple-400 focus:bg-white transition">
            </div>

            <!-- فلتر الأخصائي (يظهر في كل التبويبات ما عدا شكاوى الإدارة المباشرة) -->
            @if($tab !== 'center')
            <div class="min-w-[200px]">
                <select name="specialist_id" onchange="this.form.submit()"
                        class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-extrabold outline-none focus:border-purple-400 cursor-pointer">
                    <option value="">كل الأخصائيين</option>
                    @foreach($specialists as $spec)
                        <option value="{{ $spec->id }}" {{ (string)$currentSpecId === (string)$spec->id ? 'selected' : '' }}>
                            الأخصائي: {{ $spec->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            @endif

            <!-- أزرار حالة الرد (في تبويبات الرسائل) -->
            @if($tab !== 'ratings')
            <div class="flex flex-wrap items-center gap-1.5">
                @php
                    $statusChips = [
                        ''         => 'الكل',
                        'new'      => 'بانتظار الرد',
                        'urgent'   => 'عاجل',
                        'resolved' => 'تم الرد',
                    ];
                @endphp
                @foreach($statusChips as $val => $label)
                    <a href="{{ route('admin.parent-notes.index', array_filter(['tab' => $tab, 'search' => $currentSearch, 'specialist_id' => $currentSpecId, 'filter' => $val])) }}"
                       class="px-3 py-2 rounded-xl text-xs font-extrabold transition border {{ $currentFilter === $val ? 'bg-purple-600 text-white border-purple-600 shadow-sm' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
            @endif

            <div class="flex items-center gap-2">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-extrabold hover:opacity-90 transition cursor-pointer">
                    بحث
                </button>
                @if($currentSearch || $currentSpecId || $currentFilter)
                    <a href="{{ route('admin.parent-notes.index', ['tab' => $tab]) }}"
                       class="px-3.5 py-2.5 rounded-xl bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200 transition">
                        مسح
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- ==================== المحتوى الرئيسي حسب التبويب ==================== -->
    @if($tab === 'ratings')
        <!-- تبويب التقييمات -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($ratings as $rate)
                <div class="pn-thread-card p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <img src="{{ $rate->child ? $rate->child->avatar_url : 'https://api.dicebear.com/7.x/initials/svg?seed=' . urlencode($rate->parent_name ?? 'P') }}"
                                 class="w-11 h-11 rounded-2xl object-cover border border-slate-200 shrink-0" alt="">
                            <div>
                                <h3 class="text-sm font-black text-slate-800">{{ $rate->parent_name }}</h3>
                                <p class="text-xs font-bold text-slate-500">
                                    الطفل:
                                    @if($rate->child)
                                        <a href="{{ route('children.show', $rate->child) }}" class="text-purple-600 hover:underline">{{ $rate->child->name }}</a>
                                    @else
                                        غير محدد
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="text-left shrink-0">
                            <div class="flex items-center gap-0.5 text-amber-400 text-sm">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="fa-solid fa-star {{ $i <= (int) $rate->rating ? '' : 'text-slate-200' }}"></i>
                                @endfor
                            </div>
                            <span class="text-[11px] font-bold text-slate-400 block mt-0.5">{{ $rate->created_at?->diffForHumans() }}</span>
                        </div>
                    </div>

                    @if($rate->specialist_name)
                        <div>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-teal-50 text-teal-700 border border-teal-200">
                                <i class="fa-solid fa-user-doctor text-[11px]"></i>
                                تقييم للأخصائي: {{ $rate->specialist_name }}
                            </span>
                        </div>
                    @endif

                    @if($rate->feedback)
                        <div class="pn-bubble-parent p-4">
                            <p class="text-xs font-semibold text-slate-700 leading-relaxed whitespace-pre-line">{{ $rate->feedback }}</p>
                        </div>
                    @else
                        <p class="text-xs font-bold text-slate-400 italic">تم إرسال تقييم بالنجوم بدون تعليق نصي.</p>
                    @endif
                </div>
            @empty
                <div class="col-span-full tk-card p-14 text-center">
                    <div class="w-16 h-16 mx-auto rounded-3xl bg-amber-50 text-amber-500 flex items-center justify-center text-2xl mb-3">
                        <i class="fa-solid fa-star"></i>
                    </div>
                    <h3 class="text-base font-black text-slate-700">لا توجد تقييمات مطابقة حالياً</h3>
                    <p class="text-xs font-semibold text-slate-400 mt-1">عندما يضيف أولياء الأمور تقييمات للأخصائيين أو المركز ستظهر هنا.</p>
                </div>
            @endforelse
        </div>

        @if($ratings->hasPages())
            <div class="tk-card p-4">{{ $ratings->links() }}</div>
        @endif

    @else
        <!-- شريط توضيحي للتبويب النشط -->
        @if($tab === 'specialists')
            <div class="px-4 py-3 rounded-2xl bg-teal-50/80 border border-teal-200 text-teal-900 text-xs font-bold flex items-center gap-2.5">
                <i class="fa-solid fa-eye text-teal-600 text-sm"></i>
                <span>هنا تعرض الإدارة جميع المحادثات والرسائل بين أولياء الأمور والأخصائيين لمتابعة جودة الردود. كل أخصائي يرى في بوابته الرسائل الموجهة إليه فقط.</span>
            </div>
        @elseif($tab === 'apologies')
            <div class="px-4 py-3 rounded-2xl bg-amber-50/80 border border-amber-200 text-amber-900 text-xs font-bold flex items-center gap-2.5">
                <i class="fa-solid fa-circle-info text-amber-600 text-sm"></i>
                <span>تم فصل اعتذارات المواعيد وإشعارات النظام (الاسترداد، النقل، اعتذار الأخصائي) هنا تلقائياً لتبقى رسائل وشكاوى الأهالي واضحة ومنظمة.</span>
            </div>
        @endif

        <!-- قائمة الرسائل والمحادثات -->
        <div class="space-y-4">
            @forelse($messages as $msg)
                @php
                    $resolvedSpecialistName = $msg->specialist?->name
                        ?? $msg->sessionSchedule?->specialist_name
                        ?? $msg->child?->main_specialist
                        ?? null;

                    $isCenterChannel = $msg->recipient_type === 'center';
                    $isSpecialistChannel = $msg->recipient_type === 'specialist';
                    $isSystemSender = $msg->sender_role === 'system';
                    $isSpecialistSender = $msg->sender_role === 'specialist';
                    $isAdminReplied = $msg->replied_by && (
                        str_contains($msg->replied_by, 'إدارة')
                        || str_contains($msg->replied_by, 'الاستقبال')
                        || str_contains($msg->replied_by, 'الإشراف')
                        || str_contains($msg->replied_by, 'المدير')
                    );
                    $waPhone = $msg->child && $msg->child->phone
                        ? \App\Http\Controllers\DashboardController::formatWaPhone($msg->child->phone)
                        : null;
                @endphp

                <div class="pn-thread-card {{ $msg->is_urgent && !$msg->doctor_reply ? 'is-urgent' : '' }}"
                     x-data="{ openReply: false }">

                    <!-- 1) شريط رأس البطاقة: المرسل ← الجهة المستلمة + الحالة -->
                    <div class="px-5 py-4 border-b border-slate-100/90 flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <div class="flex items-start sm:items-center gap-3 min-w-0">
                            <img src="{{ $msg->child ? $msg->child->avatar_url : 'https://api.dicebear.com/7.x/initials/svg?seed=' . urlencode($msg->parent_name ?? 'M') }}"
                                 class="w-11 h-11 rounded-2xl object-cover border border-slate-200 shrink-0" alt="">

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-black text-slate-800">
                                        {{ $msg->parent_name ?: 'ولي الأمر' }}
                                    </span>

                                    @if($msg->child)
                                        <a href="{{ route('children.show', $msg->child) }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg bg-slate-100 hover:bg-purple-100 text-slate-700 hover:text-purple-700 text-[11px] font-extrabold transition">
                                            <i class="fa-solid fa-child text-[10px]"></i>
                                            {{ $msg->child->name }}
                                            @if($msg->child->code)
                                                <span class="opacity-70 font-mono">({{ $msg->child->code }})</span>
                                            @endif
                                        </a>
                                    @endif

                                    <i class="fa-solid fa-arrow-left text-[10px] text-slate-400"></i>

                                    <!-- شارة القناة بوضوح تام -->
                                    @if($isSystemSender)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-extrabold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            <i class="fa-solid fa-gear text-[10px]"></i>
                                            إشعار نظام آلي
                                            @if($resolvedSpecialistName)
                                                — {{ $resolvedSpecialistName }}
                                            @endif
                                        </span>
                                    @elseif($isSpecialistSender)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200">
                                            <i class="fa-solid fa-user-doctor text-[10px]"></i>
                                            اعتذار من الأخصائي: {{ $resolvedSpecialistName ?? 'غير محدد' }}
                                        </span>
                                    @elseif($isSpecialistChannel)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-extrabold bg-teal-50 text-teal-800 border border-teal-200">
                                            <i class="fa-solid fa-stethoscope text-[10px]"></i>
                                            إلى الأخصائي: {{ $resolvedSpecialistName ?? 'الأخصائي المعالج' }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-extrabold bg-purple-50 text-purple-800 border border-purple-200">
                                            <i class="fa-solid fa-building text-[10px]"></i>
                                            إلى إدارة المركز
                                        </span>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-3 mt-1 text-[11px] font-bold text-slate-400">
                                    <span><i class="fa-regular fa-clock ml-1"></i>{{ $msg->created_at?->diffForHumans() }}</span>
                                    <span class="font-mono opacity-80">{{ $msg->created_at?->format('Y-m-d h:i A') }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- شارات الحالة -->
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if($msg->is_urgent)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-rose-100 text-rose-700 text-[11px] font-black">
                                    <i class="fa-solid fa-fire text-[10px]"></i> عاجل
                                </span>
                            @endif

                            @if($msg->doctor_reply)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-black {{ $isAdminReplied ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800' }}">
                                    <i class="fa-solid fa-check-double text-[10px]"></i>
                                    {{ $isAdminReplied ? 'تم رد الإدارة' : 'تم رد الأخصائي' }}
                                </span>
                            @elseif($msg->status === 'resolved')
                                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-black">
                                    <i class="fa-solid fa-check text-[10px]"></i> مكتمل
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-[11px] font-black">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                    {{ $isSpecialistChannel && !$isSystemSender ? 'بانتظار رد الأخصائي' : 'بانتظار رد الإدارة' }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- 2) جسم المحادثة (رسالة ولي الأمر + الرد + الملاحظة الداخلية) -->
                    <div class="p-5 space-y-3.5">
                        <!-- فقاعة الرسالة الأصلية -->
                        <div class="pn-bubble-parent p-4">
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <h3 class="text-sm font-black text-slate-800">
                                    {{ $msg->subject ?: 'رسالة / ملاحظة بدون عنوان' }}
                                </h3>
                                <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-md bg-white/80 text-slate-500 border border-slate-200/80 shrink-0">
                                    @if($isSystemSender)
                                        النظام
                                    @elseif($isSpecialistSender)
                                        الأخصائي
                                    @else
                                        رسالة ولي الأمر
                                    @endif
                                </span>
                            </div>
                            <p class="text-[13px] font-semibold text-slate-700 leading-relaxed whitespace-pre-line">{{ $msg->message }}</p>
                        </div>

                        <!-- فقاعة الرد (إن وُجد) -->
                        @if($msg->doctor_reply)
                            <div class="{{ $isAdminReplied ? 'pn-bubble-reply-admin' : 'pn-bubble-reply-spec' }} p-4 mr-0 sm:mr-8">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                    <span class="text-xs font-black {{ $isAdminReplied ? 'text-indigo-800' : 'text-emerald-800' }} flex items-center gap-1.5">
                                        <i class="fa-solid {{ $isAdminReplied ? 'fa-building-shield' : 'fa-user-doctor' }}"></i>
                                        {{ $isAdminReplied ? 'رد إدارة المركز:' : 'رد الأخصائي:' }}
                                        <span>{{ $msg->replied_by ?: 'الفريق المختص' }}</span>
                                    </span>
                                    @if($msg->replied_at)
                                        <span class="text-[11px] font-bold opacity-70 font-mono">
                                            {{ $msg->replied_at->diffForHumans() }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-[13px] font-semibold {{ $isAdminReplied ? 'text-indigo-950' : 'text-emerald-950' }} leading-relaxed whitespace-pre-line">{{ $msg->doctor_reply }}</p>
                            </div>
                        @elseif($isSpecialistChannel && !$isSystemSender && !$isSpecialistSender)
                            <div class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200/80 text-[11px] font-bold text-slate-500 flex items-center gap-2">
                                <i class="fa-regular fa-hourglass-half text-amber-500"></i>
                                <span>لم يقم الأخصائي <strong>{{ $resolvedSpecialistName ?? 'المعالج' }}</strong> بالرد بعد — يمكن للإدارة المتابعة أو إرسال رد مباشر.</span>
                            </div>
                        @endif

                        <!-- الملاحظة الإدارية الداخلية (لا تظهر للأخصائي ولا لولي الأمر) -->
                        @if($msg->admin_notes)
                            <div class="pn-internal-note px-4 py-3 flex items-start gap-2.5">
                                <i class="fa-solid fa-lock text-amber-600 text-xs mt-0.5 shrink-0"></i>
                                <div class="text-xs">
                                    <span class="font-black text-amber-900">ملاحظة إدارية داخلية (للإدارة فقط):</span>
                                    <p class="font-semibold text-amber-800 mt-0.5 whitespace-pre-line">{{ $msg->admin_notes }}</p>
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- 3) شريط الإجراءات السريعة -->
                    <div class="px-5 py-3 bg-slate-50/70 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button"
                                    @click="openReply = !openReply"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer {{ $msg->doctor_reply ? 'bg-white text-slate-700 border border-slate-200 hover:border-purple-300' : 'bg-purple-600 text-white hover:bg-purple-700 shadow-sm' }}">
                                <i class="fa-solid fa-reply"></i>
                                <span>{{ $msg->doctor_reply ? 'تعديل الرد / ملاحظة داخلية' : 'الرد على الرسالة' }}</span>
                            </button>

                            <form action="{{ route('admin.parent-notes.urgent', $msg) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-extrabold border transition cursor-pointer {{ $msg->is_urgent ? 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                                    <i class="fa-solid fa-fire"></i>
                                    <span>{{ $msg->is_urgent ? 'إلغاء العاجل' : 'تمييز كعاجل' }}</span>
                                </button>
                            </form>

                            @if($waPhone)
                                <a href="https://wa.me/{{ $waPhone }}" target="_blank" rel="noopener"
                                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition">
                                    <i class="fa-brands fa-whatsapp text-sm"></i>
                                    <span>واتساب ولي الأمر</span>
                                </a>
                            @endif

                            @if($msg->child)
                                <a href="{{ route('children.show', $msg->child) }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-extrabold bg-white text-slate-600 border border-slate-200 hover:border-purple-300 hover:text-purple-700 transition">
                                    <i class="fa-solid fa-folder-open"></i>
                                    <span>ملف الطفل</span>
                                </a>
                            @endif
                        </div>

                        <form action="{{ route('admin.parent-notes.destroy', $msg) }}" method="POST"
                              onsubmit="return confirm('هل أنت متأكد من حذف هذه الرسالة من السجل؟');">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="inline-flex items-center gap-1 px-3 py-2 rounded-xl text-xs font-bold text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                                <i class="fa-solid fa-trash-can"></i>
                                <span>حذف</span>
                            </button>
                        </form>
                    </div>

                    <!-- 4) نموذج الرد القابل للفتح -->
                    <div x-show="openReply" x-cloak x-transition class="p-5 border-t border-slate-200/80 bg-white">
                        <form action="{{ route('admin.parent-notes.reply', $msg) }}" method="POST" class="space-y-4">
                            @csrf

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-extrabold text-slate-700 mb-1.5">صفة المُرسِل للرد:</label>
                                    <select name="replied_by" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold outline-none focus:border-purple-400">
                                        <option value="إدارة المركز ({{ $currentUserName }})">إدارة المركز ({{ $currentUserName }})</option>
                                        <option value="الاستقبال وخدمة العملاء">الاستقبال وخدمة العملاء</option>
                                        <option value="الإشراف الطبي بالمركز">الإشراف الطبي بالمركز</option>
                                    </select>
                                </div>
                                <div class="flex items-end">
                                    <p class="text-[11px] font-bold text-slate-400 leading-relaxed">
                                        <i class="fa-solid fa-circle-info text-purple-500 ml-1"></i>
                                        الرد الرسمي يظهر لولي الأمر في بوابته فوراً، بينما الملاحظة الداخلية سرية للإدارة فقط.
                                    </p>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-extrabold text-slate-700 mb-1.5">الرد الرسمي لولي الأمر:</label>
                                <textarea name="admin_reply" rows="3"
                                          placeholder="اكتب رد إدارة المركز الواضح لولي الأمر..."
                                          class="w-full p-3.5 bg-slate-50 border border-slate-200 rounded-2xl text-xs font-semibold outline-none focus:bg-white focus:border-purple-400 leading-relaxed">{{ $msg->doctor_reply }}</textarea>
                            </div>

                            <div>
                                <label class="block text-xs font-extrabold text-amber-800 mb-1.5">
                                    <i class="fa-solid fa-lock ml-1 text-amber-600"></i>
                                    ملاحظة إدارية داخلية (اختياري — للإدارة فقط):
                                </label>
                                <input type="text" name="admin_notes" value="{{ $msg->admin_notes }}"
                                       placeholder="مثال: تم التنبيه على الأخصائي بمتابعة حالة الطفل قبل الجلسة القادمة..."
                                       class="w-full px-3.5 py-2.5 bg-amber-50/50 border border-amber-200 rounded-xl text-xs font-semibold outline-none focus:bg-white focus:border-amber-400">
                            </div>

                            <div class="flex items-center justify-end gap-2">
                                <button type="button" @click="openReply = false"
                                        class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200 transition cursor-pointer">
                                    إلغاء
                                </button>
                                <button type="submit"
                                        class="px-5 py-2.5 rounded-xl bg-purple-600 text-white text-xs font-extrabold hover:bg-purple-700 shadow-sm transition cursor-pointer flex items-center gap-1.5">
                                    <i class="fa-solid fa-paper-plane"></i>
                                    <span>حفظ وإرسال</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @empty
                <div class="tk-card p-14 text-center">
                    <div class="w-16 h-16 mx-auto rounded-3xl bg-purple-50 text-purple-600 flex items-center justify-center text-2xl mb-3">
                        <i class="fa-regular fa-envelope-open"></i>
                    </div>
                    <h3 class="text-base font-black text-slate-700">لا توجد رسائل في هذا القسم حالياً</h3>
                    <p class="text-xs font-semibold text-slate-400 mt-1">
                        @if($tab === 'center')
                            لا توجد رسائل أو شكاوى موجهة مباشرة لإدارة المركز ضمن الفلتر الحالي.
                        @elseif($tab === 'specialists')
                            لا توجد محادثات مسجلة بين الأهالي والأخصائيين ضمن الفلتر الحالي.
                        @elseif($tab === 'apologies')
                            لا توجد اعتذارات أو إشعارات نظام مطابقة للفلتر الحالي.
                        @else
                            كل الرسائل مرتبة — يمكنك التنقل بين التبويبات بالأعلى لمتابعة الاعتذارات أو التقييمات.
                        @endif
                    </p>
                    <div class="flex flex-wrap items-center justify-center gap-2 mt-4">
                        @if($currentSearch || $currentSpecId || $currentFilter)
                            <a href="{{ route('admin.parent-notes.index', ['tab' => $tab]) }}"
                               class="px-4 py-2 rounded-xl bg-purple-600 text-white text-xs font-extrabold">
                                عرض الكل في هذا التبويب
                            </a>
                        @endif
                        @if($tab !== 'apologies' && $apologiesCount > 0)
                            <a href="{{ route('admin.parent-notes.index', ['tab' => 'apologies']) }}"
                               class="px-4 py-2 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 text-xs font-extrabold">
                                عرض الاعتذارات وإشعارات النظام ({{ $apologiesCount }})
                            </a>
                        @endif
                    </div>
                </div>
            @endforelse
        </div>

        @if($messages && $messages->hasPages())
            <div class="tk-card p-4">{{ $messages->links() }}</div>
        @endif
    @endif
</div>
@endsection
