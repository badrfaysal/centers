@extends('layouts.app')

@section('title', 'لوحة التحكم الرئيسية')

@section('content')
@php
    $availableRoomsCount = collect($rooms)->where('status', 'available')->count();
    $totalRoomsCount = count($rooms);
    $currency = $centerSettings['currency'] ?? 'ج.م';
    $roomThemes = [
        ['border' => '#12C2A0', 'bg' => '#12C2A0', 'text' => '#032E24'],
        ['border' => '#FF9BC4', 'bg' => '#FF9BC4', 'text' => '#45061F'],
        ['border' => '#7CD4FF', 'bg' => '#7CD4FF', 'text' => '#052F47'],
        ['border' => '#C7B2FF', 'bg' => '#C7B2FF', 'text' => '#231455'],
    ];
    $sessionTypesList = array_map(fn($s) => $s['session_type'] ?? '', $todaySessions);
@endphp

<div class="space-y-[22px]" x-data="{
    selectedFilter: 'all',
    reportModalOpen: false,
    videoModalOpen: false,
    selectedChild: null,
    sessionTypes: @js($sessionTypesList),
    matchesFilter(type) {
        if (this.selectedFilter === 'all') return true;
        const t = (type || '').toLowerCase();
        if (this.selectedFilter === 'speech') return t.includes('تخاطب') || t.includes('نطق') || t.includes('كلام');
        if (this.selectedFilter === 'sensory') return t.includes('حسي');
        if (this.selectedFilter === 'skills') return t.includes('مهارات') || t.includes('سلوك');
        return true;
    },
    visibleCount() {
        return this.sessionTypes.filter(t => this.matchesFilter(t)).length;
    }
}">

    <!-- ==================== 1. بانر الترحيب (Hero Banner) ==================== -->
    <section class="bg-[#6C43E0] text-white rounded-[32px] px-6 py-6 md:px-[30px] md:py-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex-1 min-w-[280px] flex flex-col gap-2.5">
            <div class="text-[16px] text-[#FFE29A] font-semibold">
                {{ now()->translatedFormat('l، d F Y') }}
            </div>
            <h1 class="text-[28px] md:text-[36px] leading-[1.35] font-extrabold m-0">
                أهلاً بيك! كل كلمة جديدة إنجاز
            </h1>
            <div class="text-[16px] text-white/95">
                @if($stats['today_sessions_total'] == 0)
                    لا توجد جلسات مجدولة اليوم، {{ $availableRoomsCount > 0 ? "والغرف المتاحة ($availableRoomsCount من $totalRoomsCount) جاهزة للحجز." : 'ويمكنك إضافة مواعيد جديدة من الكالندر.' }}
                @else
                    اليوم لديك {{ $stats['today_sessions_total'] }} جلسة مجدولة ({{ $stats['today_sessions_active'] }} جارية الآن · {{ $stats['today_sessions_pending'] }} متبقية) و{{ $availableRoomsCount }} غرفة متاحة.
                @endif
            </div>
            <div class="flex flex-wrap gap-2.5 pt-1.5">
                <a href="{{ route('children.create') }}" class="h-12 px-[22px] rounded-full bg-[#FFD166] text-[#2E1A00] text-[15px] font-extrabold inline-flex items-center justify-center hover:opacity-95 transition">
                    + تسجيل طفل جديد
                </a>
                <a href="{{ route('finances.create') }}" class="h-12 px-5 rounded-full bg-white text-[#3C1F94] text-[15px] font-bold inline-flex items-center justify-center hover:bg-[#EEE8FF] transition">
                    سند قبض / باقة
                </a>
                <a href="{{ route('reports.index') }}" class="h-12 px-5 rounded-full border-2 border-white bg-transparent text-white text-[15px] font-bold inline-flex items-center justify-center hover:bg-white/10 transition">
                    تقرير اليوم PDF
                </a>
            </div>
        </div>

        <svg role="img" aria-label="طفل يتكلم وحوله فقاعات حروف ومكعبات" width="330" height="210" viewBox="0 0 330 210" class="max-w-full shrink-0 mx-auto md:mx-0">
            <circle cx="165" cy="112" r="96" fill="#7F5AF0"></circle>
            <path d="M105 210c0-42 26-62 60-62s60 20 60 62z" fill="#12C2A0"></path>
            <circle cx="165" cy="102" r="52" fill="#FFCBA4"></circle>
            <path d="M113 98c-2-40 26-60 56-58 30 0 52 24 49 58-14-4-24-16-28-28-18 18-46 28-77 28z" fill="#3B2314"></path>
            <circle cx="147" cy="106" r="5.5" fill="#221A45"></circle>
            <circle cx="185" cy="106" r="5.5" fill="#221A45"></circle>
            <circle cx="134" cy="122" r="8" fill="#FF8F82"></circle>
            <circle cx="198" cy="122" r="8" fill="#FF8F82"></circle>
            <path d="M150 123c4 20 28 20 32 0z" fill="#8F1F14"></path>
            <path d="M22 24h66a14 14 0 0 1 14 14v26a14 14 0 0 1-14 14H64l24 18-46-18H22A14 14 0 0 1 8 64V38a14 14 0 0 1 14-14z" fill="#FFD166"></path>
            <text x="55" y="65" text-anchor="middle" font-size="38" font-weight="800" fill="#2E1A73">أ</text>
            <circle cx="285" cy="48" r="34" fill="#FF6F61"></circle>
            <text x="285" y="60" text-anchor="middle" font-size="36" font-weight="800" fill="#231455">ب</text>
            <rect x="254" y="150" width="50" height="50" rx="10" fill="#7CD4FF" transform="rotate(10 279 175)"></rect>
            <text x="279" y="187" text-anchor="middle" font-size="32" font-weight="800" fill="#231455">ت</text>
            <rect x="34" y="152" width="44" height="44" rx="10" fill="#FF9BC4" transform="rotate(-12 56 174)"></rect>
            <path d="M236 96l5 10 11 2-8 8 2 11-10-5-10 5 2-11-8-8 11-2z" fill="#FFD166"></path>
        </svg>
    </section>

    <!-- ==================== 2. بطاقات ملخص اليوم (KPIs) ==================== -->
    <section aria-label="ملخص اليوم" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- جلسات اليوم -->
        <div class="bg-[#FFD166] text-[#3A2500] rounded-[26px] px-[22px] py-[18px]">
            <div class="flex justify-between items-center gap-2 text-[16px] font-bold">
                <span>جلسات اليوم</span>
                <span class="w-11 h-11 rounded-full bg-white flex items-center justify-center shrink-0 text-[#3A2500]">
                    <svg class="ic" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 5h14v15H5zM5 10h14M8 3v4M16 3v4"></path></svg>
                </span>
            </div>
            <div class="text-[46px] font-extrabold leading-[1.3]">{{ $stats['today_sessions_total'] }}</div>
            <div class="text-[14px] font-medium">
                {{ $stats['today_sessions_done'] }} اكتملت · {{ $stats['today_sessions_pending'] }} متبقية · {{ $stats['today_sessions_absent'] }} غياب
            </div>
        </div>

        <!-- أطفال بالخطة التأهيلية -->
        <div class="bg-[#FF8F82] text-[#3D0A05] rounded-[26px] px-[22px] py-[18px]">
            <div class="flex justify-between items-center gap-2 text-[16px] font-bold">
                <span>أطفال بالخطة التأهيلية</span>
                <span class="w-11 h-11 rounded-full bg-white flex items-center justify-center shrink-0 text-[#3D0A05]">
                    <svg class="ic" aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"></circle><path d="M9 10h.01M15 10h.01M8 14c2 3 6 3 8 0"></path></svg>
                </span>
            </div>
            <div class="text-[46px] font-extrabold leading-[1.3]">{{ $stats['active_children_count'] }}</div>
            <div class="text-[14px] font-medium">
                +{{ $stats['new_children_month'] }} تسجيل جديد هذا الشهر
            </div>
        </div>

        <!-- الأخصائيين المتواجدين -->
        <div class="bg-[#7CD4FF] text-[#052F47] rounded-[26px] px-[22px] py-[18px]">
            <div class="flex justify-between items-center gap-2 text-[16px] font-bold">
                <span>الأخصائيين المتواجدين</span>
                <span class="w-11 h-11 rounded-full bg-white flex items-center justify-center shrink-0 text-[#052F47]">
                    <svg class="ic" aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"></circle><path d="M5 21c0-4 3-6 7-6s7 2 7 6"></path></svg>
                </span>
            </div>
            <div class="text-[46px] font-extrabold leading-[1.3]">
                {{ $stats['active_specialists'] }}
                <span class="text-[20px] font-bold">من {{ $stats['total_specialists'] }}</span>
            </div>
            <div class="text-[14px] font-medium">
                {{ $stats['today_sessions_active'] }} جلسات مباشرة الآن
            </div>
        </div>

        <!-- إيراد الخزينة اليوم -->
        <div class="bg-[#5EE0B5] text-[#043526] rounded-[26px] px-[22px] py-[18px]">
            <div class="flex justify-between items-center gap-2 text-[16px] font-bold">
                <span>إيراد الخزينة اليوم</span>
                <span class="w-11 h-11 rounded-full bg-white flex items-center justify-center shrink-0 text-[#043526]">
                    <svg class="ic" aria-hidden="true" viewBox="0 0 24 24"><path d="M3 7h18v10H3z"></path><circle cx="12" cy="12" r="2.5"></circle></svg>
                </span>
            </div>
            <div class="text-[46px] font-extrabold leading-[1.3]">
                {{ number_format($stats['today_revenue']) }}
                <span class="text-[20px] font-bold">{{ $currency }}</span>
            </div>
            <div class="text-[14px] font-medium">
                إجمالي الشهر: {{ number_format($stats['month_revenue']) }} {{ $currency }}
            </div>
        </div>
    </section>

    <!-- ==================== 3. المحتوى الرئيسي: الغرف + جدول اليوم + ملاحظات الأهل ==================== -->
    <div class="flex flex-wrap gap-5 items-start">

        <!-- العمود الرئيسي (الغرف الآن + جدول جلسات اليوم) -->
        <div class="flex-[999_1_540px] min-w-0 flex flex-col gap-5">

            <!-- الغرف الآن -->
            <section class="flex flex-col gap-3">
                <div class="flex justify-between items-center gap-3 flex-wrap">
                    <h2 class="text-[22px] font-extrabold text-[#221A45] m-0">الغرف الآن</h2>
                    <a href="{{ route('settings.index') }}" onclick="localStorage.setItem('settingsTab', 'dropdowns')" class="h-11 px-[18px] rounded-full bg-[#EEE8FF] text-[#3C1F94] text-[14px] font-bold inline-flex items-center hover:bg-[#E4D9FF] transition">
                        + إضافة قاعة
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @forelse($rooms as $idx => $room)
                        @php
                            $isBusy = $room['status'] === 'busy';
                            $theme = $isBusy
                                ? ['border' => '#FFD166', 'bg' => '#FFD166', 'text' => '#3A2500']
                                : $roomThemes[$idx % count($roomThemes)];
                        @endphp
                        <article class="bg-white rounded-[26px] overflow-hidden" style="border: 3px solid {{ $theme['border'] }};">
                            <div class="px-[18px] py-3 flex justify-between items-center gap-2" style="background: {{ $theme['bg'] }}; color: {{ $theme['text'] }};">
                                <h3 class="text-[18px] font-extrabold m-0 truncate">{{ $room['name'] }}</h3>
                                @if($isBusy)
                                    <span class="bg-white text-[#3A2500] text-[13px] font-bold rounded-full px-3 py-0.5 inline-flex items-center gap-1.5 shrink-0">
                                        <span class="w-2 h-2 rounded-full bg-[#FF6F61] animate-ping"></span>
                                        جارية الآن
                                    </span>
                                @else
                                    <span class="bg-white text-[13px] font-bold rounded-full px-3 py-0.5 shrink-0" style="color: {{ $theme['text'] }};">
                                        متاحة
                                    </span>
                                @endif
                            </div>

                            @if($isBusy)
                                <div class="p-[18px] space-y-3">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $room['child']['avatar'] }}" alt="avatar" class="w-11 h-11 rounded-2xl bg-[#FFF0C9] p-1 shrink-0">
                                        <div class="min-w-0">
                                            <p class="text-[15px] font-extrabold text-[#221A45] truncate">{{ $room['child']['name'] }}</p>
                                            <p class="text-[13px] text-[#55507A] font-medium truncate">{{ $room['specialist'] }} · {{ $room['category'] }}</p>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="flex justify-between text-[12px] font-bold text-[#6A4B0A] mb-1.5">
                                            <span><i class="fa-regular fa-clock ml-1"></i> متبقي {{ $room['remaining_minutes'] }} دقيقة</span>
                                            <span>{{ $room['end_time'] }}</span>
                                        </div>
                                        <div class="w-full bg-[#FFF0C9] rounded-full h-2 overflow-hidden">
                                            <div class="bg-[#FFB03A] h-2 rounded-full transition-all" style="width: {{ $room['progress_percentage'] }}%"></div>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="p-[18px] text-[14px] text-[#55507A]">
                                    @if($room['next_session_time'] !== 'لا يوجد موعد قادم اليوم')
                                        <div class="bg-[#FFF6EA] p-3 rounded-2xl space-y-1.5">
                                            <div class="flex items-center justify-between font-bold">
                                                <span class="text-[#221A45]">{{ $room['next_session_time'] }}</span>
                                                <span class="text-[11px] bg-[#EEE8FF] text-[#3C1F94] px-2.5 py-0.5 rounded-full">{{ $room['next_session_title'] }}</span>
                                            </div>
                                            <div class="flex items-center justify-between text-[12px] text-[#55507A] font-semibold pt-1">
                                                <span><i class="fa-solid fa-user-doctor ml-1"></i>{{ $room['specialist'] }}</span>
                                                <span class="truncate max-w-[120px]"><i class="fa-solid fa-child ml-1"></i>{{ $room['child_name'] }}</span>
                                            </div>
                                        </div>
                                    @else
                                        لا يوجد موعد قادم اليوم
                                    @endif
                                </div>
                            @endif
                        </article>
                    @empty
                        <div class="col-span-full bg-white rounded-[26px] p-6 text-center text-[14px] text-[#55507A] border-2 border-[#EEE8FF]">
                            لا توجد قاعات مضافة حتى الآن.
                        </div>
                    @endforelse
                </div>
            </section>

            <!-- جدول جلسات اليوم -->
            <section class="bg-white rounded-[28px] p-[22px] flex flex-col gap-3.5">
                <div class="flex flex-wrap justify-between items-center gap-3">
                    <h2 class="text-[22px] font-extrabold text-[#221A45] m-0">جدول جلسات اليوم</h2>

                    <div role="group" aria-label="تصفية الجلسات" class="flex flex-wrap gap-1.5">
                        <button type="button"
                                @click="selectedFilter = 'all'"
                                :aria-pressed="selectedFilter === 'all'"
                                :class="selectedFilter === 'all' ? 'bg-[#6C43E0] text-white' : 'bg-[#EEE8FF] text-[#3C1F94]'"
                                class="h-10 px-[18px] border-0 rounded-full font-bold text-[14px] transition cursor-pointer">
                            الكل
                        </button>
                        <button type="button"
                                @click="selectedFilter = 'speech'"
                                :aria-pressed="selectedFilter === 'speech'"
                                :class="selectedFilter === 'speech' ? 'bg-[#6C43E0] text-white' : 'bg-[#FFE9B0] text-[#4A3000]'"
                                class="h-10 px-4 border-0 rounded-full font-bold text-[14px] transition cursor-pointer">
                            تخاطب
                        </button>
                        <button type="button"
                                @click="selectedFilter = 'sensory'"
                                :aria-pressed="selectedFilter === 'sensory'"
                                :class="selectedFilter === 'sensory' ? 'bg-[#6C43E0] text-white' : 'bg-[#D8F3FF] text-[#0A4A6E]'"
                                class="h-10 px-4 border-0 rounded-full font-bold text-[14px] transition cursor-pointer">
                            تكامل حسي
                        </button>
                        <button type="button"
                                @click="selectedFilter = 'skills'"
                                :aria-pressed="selectedFilter === 'skills'"
                                :class="selectedFilter === 'skills' ? 'bg-[#6C43E0] text-white' : 'bg-[#D5F7EA] text-[#075A41]'"
                                class="h-10 px-4 border-0 rounded-full font-bold text-[14px] transition cursor-pointer">
                            مهارات
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="t min-w-[520px]">
                        <thead>
                            <tr>
                                <th scope="col" style="width: 28%">الطفل والتشخيص</th>
                                <th scope="col" style="width: 28%">الأخصائي والغرفة</th>
                                <th scope="col" style="width: 16%">الموعد</th>
                                <th scope="col" style="width: 12%">الحالة</th>
                                <th scope="col" style="width: 16%">إجراءات</th>
                            </tr>
                        </thead>
                        @if(count($todaySessions) > 0)
                        <tbody class="font-medium text-[14px]">
                            @foreach($todaySessions as $session)
                            <tr x-show="matchesFilter(@js($session['session_type'] ?? ''))" class="hover:bg-[#FFF6EA]/60 transition">
                                <td>
                                    <div class="font-extrabold text-[#221A45] flex items-center gap-2 flex-wrap">
                                        <span>{{ $session['child_name'] }}</span>
                                        <span class="font-mono bg-[#EEE8FF] text-[#3C1F94] text-[11px] px-2 py-0.5 rounded-full font-bold">{{ $session['child_code'] }}</span>
                                    </div>
                                    <div class="text-[12px] text-[#55507A] mt-0.5 truncate max-w-xs" title="{{ $session['diagnosis'] }}">
                                        {{ $session['diagnosis'] }}
                                    </div>
                                </td>
                                <td>
                                    <div class="text-[#221A45] font-bold">{{ $session['specialist_name'] }}</div>
                                    <div class="text-[12px] text-[#5B34C9] font-semibold mt-0.5">{{ $session['room_name'] }}</div>
                                </td>
                                <td class="font-mono text-[13px] text-[#55507A] whitespace-nowrap">
                                    {{ $session['time_slot'] }}
                                </td>
                                <td class="whitespace-nowrap">
                                    @if($session['status'] === 'completed')
                                        <span class="px-3 py-1 rounded-full text-[12px] font-bold bg-[#D5F7EA] text-[#075A41] inline-flex items-center gap-1">
                                            <i class="fa-solid fa-check text-[10px]"></i> تمت بنجاح
                                        </span>
                                    @elseif($session['status'] === 'in_progress')
                                        <span class="px-3 py-1 rounded-full text-[12px] font-bold bg-[#FFF0C9] text-[#6A4B0A] inline-flex items-center gap-1.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#FFB03A] animate-ping"></span> جارية الآن
                                        </span>
                                    @elseif($session['status'] === 'scheduled')
                                        <span class="px-3 py-1 rounded-full text-[12px] font-bold bg-[#D8F3FF] text-[#0A4A6E]">
                                            مجدولة
                                        </span>
                                    @elseif($session['status'] === 'absent')
                                        <span class="px-3 py-1 rounded-full text-[12px] font-bold bg-[#FFE0DC] text-[#8F1F14]">
                                            غياب بعذر
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex items-center gap-1.5">
                                        <a href="https://wa.me/2{{ preg_replace('/[^0-9]/', '', $session['parent_phone'] ?? '') }}" target="_blank" class="w-8 h-8 rounded-full bg-[#D5F7EA] text-[#075A41] hover:opacity-80 flex items-center justify-center text-sm transition" title="تواصل واتساب مع ولي الأمر">
                                            <i class="fa-brands fa-whatsapp"></i>
                                        </a>
                                        <button type="button" @click="selectedChild = @js($session['child_name']); reportModalOpen = true" class="w-8 h-8 rounded-full bg-[#EEE8FF] text-[#3C1F94] hover:opacity-80 flex items-center justify-center text-xs transition" title="تسجيل تقرير سريع">
                                            <i class="fa-solid fa-file-signature"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        @endif
                    </table>
                </div>

                <!-- حالة عدم وجود جلسات (أو عدم وجود نتائج للتصفية) -->
                <div x-show="visibleCount() === 0" class="flex flex-col items-center gap-1.5 py-4 px-4 text-center">
                    <svg aria-hidden="true" width="120" height="80" viewBox="0 0 120 80">
                        <rect x="12" y="36" width="34" height="34" rx="8" fill="#FF8F82"></rect>
                        <rect x="50" y="36" width="34" height="34" rx="8" fill="#7CD4FF"></rect>
                        <rect x="31" y="4" width="34" height="30" rx="8" fill="#FFD166"></rect>
                        <circle cx="100" cy="54" r="16" fill="#5EE0B5"></circle>
                    </svg>
                    <div class="font-extrabold text-[18px] text-[#221A45]">لسه مفيش جلسات النهارده</div>
                    <div class="text-[14px] text-[#55507A]">أضف موعداً ليظهر هنا وتتابع الحضور والتقارير.</div>
                    <a href="{{ route('calendar.index') }}" class="mt-1 h-[46px] px-6 rounded-full bg-[#6C43E0] text-white text-[15px] font-extrabold inline-flex items-center justify-center hover:opacity-95 transition">
                        + حجز جلسة
                    </a>
                </div>

                @if(count($todaySessions) > 0)
                <div class="pt-3 border-t border-[#EEE8FF] flex items-center justify-between text-[13px] text-[#55507A] font-semibold">
                    <span>عرض {{ count($todaySessions) }} من أصل {{ $stats['today_sessions_total'] }} جلسة مجدولة لليوم</span>
                    <a href="{{ route('calendar.index') }}" class="text-[#5B34C9] font-extrabold hover:underline">عرض الجدول بالكامل ←</a>
                </div>
                @endif
            </section>
        </div>

        <!-- العمود الجانبي (ملاحظات الأهل + التنبيهات) -->
        <div class="flex-[1_1_300px] min-w-0 flex flex-col gap-5">

            <!-- ملاحظات الأهل -->
            <section id="notes" class="bg-white rounded-[28px] p-[22px] flex flex-col gap-3.5">
                <div class="flex justify-between items-center gap-2">
                    <h2 class="text-[22px] font-extrabold text-[#221A45] m-0">ملاحظات الأهل</h2>
                    <span class="bg-[#FF6F61] text-[#2B0602] text-[13px] font-extrabold rounded-full px-3 py-1">
                        {{ $stats['unread_parent_notes'] }} جديدة
                    </span>
                </div>

                @forelse($parentNotes as $idx => $note)
                    @php $isEven = $idx % 2 === 0; @endphp
                    <article class="p-4 flex flex-col gap-2"
                             style="background: {{ $isEven ? '#FFF0C9' : '#E4F6FF' }}; border-radius: {{ $isEven ? '22px 6px 22px 22px' : '6px 22px 22px 22px' }};">
                        <div class="flex justify-between items-center gap-2">
                            <strong class="text-[15px] text-[#221A45]">{{ $note['parent_name'] }}</strong>
                            <span class="text-[13px] font-medium" style="color: {{ $isEven ? '#6A4B0A' : '#0A4A6E' }};">{{ $note['time_ago'] }}</span>
                        </div>
                        <p class="m-0 text-[14px] leading-[1.7] text-[#221A45]">{{ $note['note'] }}</p>
                        <a href="{{ route('admin.parent-notes.index') }}" class="self-start h-10 px-[22px] rounded-full bg-white text-[#3C1F94] text-[14px] font-extrabold inline-flex items-center justify-center hover:bg-[#EEE8FF] transition">
                            رد
                        </a>
                    </article>
                @empty
                    <div class="bg-[#FFF6EA] rounded-[22px] p-5 text-center text-[14px] text-[#55507A]">
                        لا توجد ملاحظات واردة حالياً.
                    </div>
                @endforelse

                <a href="{{ route('admin.parent-notes.index') }}" class="text-[14px] font-extrabold text-[#5B34C9] hover:text-[#3C1F94]">
                    عرض كل الملاحظات ←
                </a>
            </section>

            <!-- تنبيه تجديد باقات الجلسات (يظهر عند وجود باقات منخفضة الرصيد) -->
            @if(count($lowBalancePackages) > 0)
            <section class="bg-[#FFF0C9] rounded-[28px] p-[22px] flex flex-col gap-3.5">
                <div class="flex items-center justify-between">
                    <h3 class="text-[18px] font-extrabold text-[#3A2500] m-0 flex items-center gap-2">
                        <i class="fa-solid fa-triangle-exclamation text-[#FFB03A]"></i>
                        <span>تجديد الباقات</span>
                    </h3>
                    <span class="bg-white text-[#3A2500] text-[12px] px-2.5 py-0.5 rounded-full font-extrabold">{{ count($lowBalancePackages) }} أطفال</span>
                </div>
                <div class="space-y-2.5">
                    @foreach($lowBalancePackages as $item)
                    <div class="bg-white p-3.5 rounded-[20px] space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[14px] font-extrabold text-[#221A45]">{{ $item['child_name'] }}</span>
                            <span class="text-[12px] font-bold text-[#8F1F14] bg-[#FFE0DC] px-2.5 py-0.5 rounded-full">متبقي {{ $item['remaining_sessions'] }} من {{ $item['total_sessions'] }}</span>
                        </div>
                        <p class="text-[12px] text-[#55507A] truncate">{{ $item['package_name'] }}</p>
                        <div class="pt-1 border-t border-[#EEE8FF] flex items-center justify-between text-[12px]">
                            <span class="text-[#55507A] font-mono">{{ $item['parent_phone'] }}</span>
                            <a href="https://wa.me/2{{ $item['parent_phone'] }}" target="_blank" class="text-[#075A41] font-bold hover:underline flex items-center gap-1">
                                <i class="fa-brands fa-whatsapp"></i>
                                <span>رابط التجديد</span>
                            </a>
                        </div>
                    </div>
                    @endforeach
                </div>
            </section>
            @endif

            <!-- نشاط رسائل الواتساب الآلية اليوم (يظهر عند وجود نشاط) -->
            @if(($whatsappStats['sent_reminders'] ?? 0) > 0)
            <section class="bg-white rounded-[28px] p-5 space-y-3">
                <div class="flex items-center justify-between text-[14px] font-extrabold text-[#221A45]">
                    <span class="flex items-center gap-1.5 text-[#075A41]">
                        <i class="fa-brands fa-whatsapp text-base"></i>
                        <span>تذكير الواتساب اليوم</span>
                    </span>
                    <span class="text-[#55507A] text-[13px]">{{ $whatsappStats['sent_reminders'] }} رسالة</span>
                </div>
                <div class="grid grid-cols-3 gap-2 text-center text-xs">
                    <div class="bg-[#D5F7EA] p-2.5 rounded-2xl text-[#075A41] font-bold">
                        <p class="text-base font-extrabold">{{ $whatsappStats['confirmed_by_parent'] }}</p>
                        <p class="text-[11px]">أكدوا</p>
                    </div>
                    <div class="bg-[#FFF0C9] p-2.5 rounded-2xl text-[#6A4B0A] font-bold">
                        <p class="text-base font-extrabold">{{ $whatsappStats['rescheduled'] }}</p>
                        <p class="text-[11px]">تأجيل</p>
                    </div>
                    <div class="bg-[#EEE8FF] p-2.5 rounded-2xl text-[#3C1F94] font-bold">
                        <p class="text-base font-extrabold">{{ $whatsappStats['waiting_reply'] }}</p>
                        <p class="text-[11px]">انتظار</p>
                    </div>
                </div>
            </section>
            @endif

        </div>
    </div>

    <!-- ==================== نافذة تفاعلية: كتابة تقرير الجلسة ==================== -->
    <div x-show="reportModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#221A45]/60 backdrop-blur-xs">
        <div @click.outside="reportModalOpen = false" class="bg-white rounded-[28px] shadow-2xl border-2 border-[#E4D9FF] max-w-lg w-full p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-[#EEE8FF] pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-2xl bg-[#EEE8FF] text-[#3C1F94] flex items-center justify-center">
                        <i class="fa-solid fa-file-signature"></i>
                    </div>
                    <div>
                        <h4 class="font-extrabold text-[17px] text-[#221A45]">تسجيل تقرير الجلسة السريع</h4>
                        <p class="text-xs text-[#5B34C9] font-bold" x-text="'الطفل: ' + selectedChild"></p>
                    </div>
                </div>
                <button type="button" @click="reportModalOpen = false" class="w-9 h-9 rounded-full bg-[#EEE8FF] text-[#3C1F94] hover:opacity-80 flex items-center justify-center">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="space-y-3 text-xs">
                <div>
                    <label class="block font-bold text-[#221A45] mb-1.5">حالة واستجابة الطفل في الجلسة:</label>
                    <div class="grid grid-cols-3 gap-2 font-bold">
                        <label class="flex items-center justify-center gap-1.5 p-2.5 rounded-2xl bg-[#D5F7EA] text-[#075A41] cursor-pointer">
                            <input type="radio" name="mood" checked class="accent-[#12C2A0]">
                            <span>ممتاز ومتعاون</span>
                        </label>
                        <label class="flex items-center justify-center gap-1.5 p-2.5 rounded-2xl bg-[#FFF0C9] text-[#6A4B0A] cursor-pointer">
                            <input type="radio" name="mood" class="accent-[#FFB03A]">
                            <span>متوسط / مشتت</span>
                        </label>
                        <label class="flex items-center justify-center gap-1.5 p-2.5 rounded-2xl bg-[#FFE0DC] text-[#8F1F14] cursor-pointer">
                            <input type="radio" name="mood" class="accent-[#FF6F61]">
                            <span>مقاوم / غاضب</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-[#221A45] mb-1">ملاحظة لولي الأمر (تظهر في تطبيق الأهل):</label>
                    <textarea rows="2" placeholder="اكتب ما تم إنجازه اليوم وما تم التدريب عليه..." class="w-full p-3 bg-[#FFF6EA]/60 border-2 border-[#E4D9FF] rounded-2xl outline-none focus:border-[#6C43E0] text-xs font-medium"></textarea>
                </div>

                <div>
                    <label class="block font-bold text-[#221A45] mb-1">تمرين منزلي مطلوب من ولي الأمر:</label>
                    <input type="text" placeholder="مثال: تكرار نطق صوت حرف الكاف 10 مرات قبل النوم بالمرآة" class="w-full p-3 bg-[#FFF6EA]/60 border-2 border-[#E4D9FF] rounded-2xl outline-none focus:border-[#6C43E0] text-xs font-medium">
                </div>
            </div>

            <div class="pt-3 border-t border-[#EEE8FF] flex items-center justify-end gap-2">
                <button type="button" @click="reportModalOpen = false" class="h-10 px-5 rounded-full text-[#55507A] font-bold hover:bg-[#EEE8FF] text-xs">إلغاء</button>
                <button type="button" @click="reportModalOpen = false; alert('تم حفظ التقرير وإرسال إشعار لولي الأمر بنجاح')" class="h-10 px-6 rounded-full bg-[#6C43E0] hover:opacity-95 text-white font-extrabold text-xs">حفظ وإرسال للأهل</button>
            </div>
        </div>
    </div>

    <!-- ==================== نافذة تفاعلية: رفع فيديو للطفل ==================== -->
    <div x-show="videoModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#221A45]/60 backdrop-blur-xs">
        <div @click.outside="videoModalOpen = false" class="bg-white rounded-[28px] shadow-2xl border-2 border-[#E4D9FF] max-w-md w-full p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-[#EEE8FF] pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-2xl bg-[#EEE8FF] text-[#6C43E0] flex items-center justify-center">
                        <i class="fa-solid fa-video"></i>
                    </div>
                    <div>
                        <h4 class="font-extrabold text-[17px] text-[#221A45]">رفع فيديو الجلسة لولي الأمر</h4>
                        <p class="text-xs text-[#6C43E0] font-bold" x-text="'الطفل: ' + selectedChild"></p>
                    </div>
                </div>
                <button type="button" @click="videoModalOpen = false" class="w-9 h-9 rounded-full bg-[#EEE8FF] text-[#3C1F94] hover:opacity-80 flex items-center justify-center">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="space-y-3 text-xs">
                <div class="border-2 border-dashed border-[#C7B2FF] rounded-2xl p-6 text-center bg-[#EEE8FF]/40 hover:bg-[#EEE8FF] transition cursor-pointer">
                    <i class="fa-solid fa-cloud-arrow-up text-3xl text-[#6C43E0] mb-2"></i>
                    <p class="font-bold text-[#221A45]">اسحب مقطع الفيديو هنا أو اضغط للاختيار</p>
                    <p class="text-[11px] text-[#55507A] mt-1">يدعم MP4, MOV (مقاطع قصيرة 10-45 ثانية لتسليط الضوء على الإنجاز)</p>
                </div>

                <div>
                    <label class="block font-bold text-[#221A45] mb-1">عنوان الفيديو أو وصف الإنجاز:</label>
                    <input type="text" placeholder="مثال: نطق صوت /ك/ بمساعدة بصرية بنجاح" class="w-full p-3 bg-[#FFF6EA]/60 border-2 border-[#E4D9FF] rounded-2xl outline-none focus:border-[#6C43E0] text-xs font-medium">
                </div>
            </div>

            <div class="pt-3 border-t border-[#EEE8FF] flex items-center justify-end gap-2">
                <button type="button" @click="videoModalOpen = false" class="h-10 px-5 rounded-full text-[#55507A] font-bold hover:bg-[#EEE8FF] text-xs">إلغاء</button>
                <button type="button" @click="videoModalOpen = false; alert('تم رفع الفيديو وحفظه في ملف الطفل بنجاح')" class="h-10 px-6 rounded-full bg-[#6C43E0] hover:opacity-95 text-white font-extrabold text-xs">رفع ونشر لولي الأمر</button>
            </div>
        </div>
    </div>

</div>
@endsection
