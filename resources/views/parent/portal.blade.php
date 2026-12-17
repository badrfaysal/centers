@extends('layouts.app')

@section('title', 'بوابة ولي الأمر: ' . $child->name)

@section('content')
<div class="space-y-8" x-data="parentPortalCalendarApp()">

    <!-- ==================== 1. بطاقة ترحيب ولي الأمر وهوية الطفل ==================== -->
    <div class="tk-head">
        <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4 text-center sm:text-right">
            <img src="{{ $child->avatar_url }}" alt="{{ $child->name }}" class="w-20 h-20 rounded-3xl object-cover ring-4 ring-white/30 shadow-md">
            <div>
                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                    <span class="tk-tag bg-white text-[#3C1F94]">بوابة أولياء الأمور</span>
                    <h1 class="m-0">{{ $child->name }}</h1>
                    <span class="tk-tag bg-[#FFD166] text-[#2E1A00] font-mono">{{ $child->code }}</span>
                </div>
                <p class="mt-1">
                    مرحباً بك: <strong class="text-white">{{ $child->parent_name }}</strong> ({{ $child->parent_relation }}) • الأخصائي المتابع: <strong class="text-[#FFD166]">{{ $child->main_specialist ?? 'غير محدد' }}</strong>
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($children->count() > 1)
            <select @change="switchChild($event.target.value)" class="tk-field rounded-full text-xs font-bold">
                @foreach($children as $ch)
                <option value="{{ $ch->id }}" {{ $ch->id == $child->id ? 'selected' : '' }}>{{ $ch->name }}</option>
                @endforeach
            </select>
            @endif

            <a href="{{ route('parent.bookings.track', ['phone' => $child->phone]) }}" class="tk-btn sun sm">
                <i class="fa-solid fa-calendar-check text-xs"></i>
                <span>متابعة طلبات الحجز</span>
            </a>

            @php
                $centerWaNum = \App\Http\Controllers\DashboardController::formatWaPhone($centerSettings['whatsapp'] ?? ($centerSettings['phone'] ?? '01012345678'));
            @endphp
            <a href="https://wa.me/{{ $centerWaNum }}" target="_blank" class="tk-btn green sm">
                <i class="fa-brands fa-whatsapp text-sm"></i>
                <span>واتساب المركز</span>
            </a>
        </div>
    </div>

    <div class="tk-card">
        <!-- سطور التشخيص المستقلة -->
        @if(count($child->diagnoses_list) > 0)
        <div class="flex flex-wrap items-center gap-1.5 pb-2 border-b border-[#F0EBFA]">
            @foreach($child->diagnoses_list as $dg)
            <span class="tk-tag text-xs">{{ $dg }}</span>
            @endforeach
        </div>
        @endif

        <!-- إحصائيات سريعة للطفل لولي الأمر -->
        <div class="tk-stats">
            <div class="tk-stat">العمر الزمني<b>{{ $child->age_text }}</b><span class="text-xs">العقلي: {{ $child->mental_age ?? 'غير محدد' }}</span></div>
            <div class="tk-stat">الجلسات الموثقة<b>{{ $sessions->count() }}</b><span class="text-xs">مع تقارير وفيديوهات</span></div>
            @php
                $totalProgress = count($iepGoals) > 0 ? collect($iepGoals)->avg('progress') : 0;
                $c_schedules = $child->sessionSchedules()->get();
                $c_att = $c_schedules->where('attendance_status', 'attended')->count();
                $c_exc = $c_schedules->filter(function($s) { return $s->status === 'cancelled' || str_contains($s->notes ?? '', 'اعتذار'); })->count();
                $c_abs = max(0, $c_schedules->where('attendance_status', 'absent')->count() - $c_exc);
                $c_tot = $c_att + $c_abs + $c_exc;
                $c_att_pct = $c_tot > 0 ? round(($c_att / $c_tot) * 100) : 0;
                $c_abs_pct = $c_tot > 0 ? round(($c_abs / $c_tot) * 100) : 0;
            @endphp
            <div class="tk-stat">نسبة إنجاز الأهداف<b>{{ round($totalProgress) }}%</b><span class="text-xs">متوسط تقدم المهارات</span></div>
            <div class="tk-stat">نسبة الحضور<b>{{ $c_att_pct }}%</b><span class="text-xs">{{ $c_abs_pct }}% غياب</span></div>
        </div>
    </div>


    <!-- رسائل النجاح إن وجدت -->
    @if(session('success'))
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-2xl text-xs font-bold flex items-center gap-3 animate-in fade-in">
        <i class="fa-solid fa-circle-check text-emerald-600 text-lg"></i>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    <!-- إشعارات عاجلة من الإدارة (مثل اعتذار الأخصائي) -->
    @php
        $urgentMessages = collect($messages)->filter(function($msg) {
            $isApology = str_contains($msg->subject, 'اعتذار طارئ') || str_contains($msg->subject, 'استبدال أخصائي');
            $isRecent = $msg->created_at && $msg->created_at->diffInDays(now()) <= 3; // إظهار لمدة 3 أيام
            return ($msg->is_urgent || $isApology) && $isRecent;
        })->take(2);
    @endphp

    @if($urgentMessages->count() > 0)
        <div class="space-y-4">
            @foreach($urgentMessages as $msg)
            @php
                $isReplacement = str_contains($msg->subject, 'استبدال أخصائي');
                // ألوان مختلفة حسب نوع الإشعار
                $bgGradient = $isReplacement ? 'from-indigo-500 to-blue-600 border-indigo-400' : 'from-rose-500 to-rose-600 border-rose-400';
                $shadowColor = $isReplacement ? 'shadow-indigo-500/30' : 'shadow-rose-500/30';
                $iconColor = $isReplacement ? 'text-indigo-700' : 'text-rose-700';
                $textColor = $isReplacement ? 'text-indigo-50' : 'text-rose-50';
                $btnColor = $isReplacement ? 'text-indigo-600 hover:bg-indigo-50' : 'text-rose-600 hover:bg-rose-50';
                $timeColor = $isReplacement ? 'text-indigo-100' : 'text-rose-100';
                $replyBg = $isReplacement ? 'bg-indigo-900/50 border-indigo-800/60' : 'bg-rose-900/50 border-rose-800/60';
                $replyIcon = $isReplacement ? 'text-indigo-300' : 'text-rose-300';
                $replyLabel = $isReplacement ? 'text-indigo-100' : 'text-rose-100';
            @endphp
            <div x-data="{ show: true }" x-show="show" x-transition.opacity.duration.300ms class="bg-gradient-to-l {{ $bgGradient }} rounded-3xl p-5 md:p-6 shadow-lg {{ $shadowColor }} text-white relative overflow-hidden flex flex-col md:flex-row md:items-center justify-between gap-5 animate-in fade-in slide-in-from-top-4 duration-500 border">
                
                <!-- زر الإغلاق -->
                <button @click="show = false" class="absolute top-4 left-4 w-8 h-8 flex items-center justify-center rounded-full bg-black/10 hover:bg-black/20 text-white/80 hover:text-white transition-colors z-20">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>

                <!-- أيقونة الخلفية -->
                <div class="absolute -right-6 -bottom-8 {{ $iconColor }} opacity-40 pointer-events-none transform -rotate-12">
                    <i class="fa-solid fa-triangle-exclamation text-9xl"></i>
                </div>

                <div class="relative z-10 flex items-start gap-4 w-full">
                    <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center shrink-0 backdrop-blur-sm border border-white/20 shadow-sm">
                        <i class="fa-solid {{ $isReplacement ? 'fa-arrows-rotate animate-spin-slow' : 'fa-bell animate-bounce' }} text-xl"></i>
                    </div>
                    <div class="flex-1 ml-6 sm:ml-0">
                        <h4 class="font-black text-lg flex items-center gap-2 drop-shadow-md">
                            {{ $msg->subject }}
                        </h4>
                        <p class="{{ $textColor }} font-semibold text-sm mt-1.5 leading-relaxed drop-shadow-sm">{{ $msg->message }}</p>
                        
                        @if($msg->doctor_reply)
                        <div class="mt-3 inline-block px-4 py-2 {{ $replyBg }} rounded-xl text-xs font-bold border shadow-inner">
                            <i class="fa-solid fa-info-circle mr-1 {{ $replyIcon }}"></i> <span class="{{ $replyLabel }}">تحديث الإدارة:</span> {{ $msg->doctor_reply }}
                        </div>
                        @endif
                    </div>
                </div>

                <div class="relative z-10 shrink-0 text-left flex flex-col gap-3 items-start md:items-end w-full md:w-auto mt-4 md:mt-0">
                    <span class="text-xs font-bold {{ $timeColor }} block bg-black/10 px-3 py-1 rounded-lg border border-black/5 shadow-inner">
                        <i class="fa-regular fa-clock ml-1"></i>{{ $msg->created_at ? $msg->created_at->diffForHumans() : '' }}
                    </span>
                    <a href="https://wa.me/201012345678?text={{ urlencode('مرحباً، أستفسر بخصوص الإشعار: ' . $msg->subject) }}" target="_blank" class="px-5 py-2.5 bg-white {{ $btnColor }} hover:scale-105 rounded-xl text-xs font-black transition-all flex items-center justify-center gap-2 shadow-md w-full md:w-auto">
                        <i class="fa-brands fa-whatsapp text-lg"></i> تواصل للاستفسار
                    </a>
                </div>
            </div>
            @endforeach
        </div>
    @endif

    <!-- ==================== 2. ???? ????????? ??????? (???? ???? ??????) ==================== -->
    <!-- ==================== تبويب 0: جدول وكالندر مواعيد جلسات طفلي (Interactive Visual Calendar) ==================== -->
    <div x-show="activeTab === 'calendar'" class="space-y-6">
        
        <!-- رصيد الجلسات المدفوعة مسبقاً لولي الأمر (يتحدث لحظياً بدون ريفريش) -->
        <template x-if="prepaidSessionsCount > 0">
            <div class="rounded-2xl px-5 py-3.5 bg-emerald-50 border border-emerald-200 text-emerald-900 flex flex-wrap items-center justify-between gap-2 text-xs font-bold">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center"><i class="fa-solid fa-wallet"></i></span>
                    <div>
                        <div class="font-black text-sm" x-text="'رصيدك المدفوع مسبقاً: ' + prepaidSessionsCount + (prepaidSessionsCount == 1 ? ' جلسة متاحة' : ' جلسات متاحة')"></div>
                        <div class="text-[11px] font-semibold text-emerald-700">تُخصم الجلسة من رصيدك فقط بعد تسجيل الأخصائي للحضور الفعلي.</div>
                    </div>
                </div>
            </div>
        </template>

        <!-- الجلسة القادمة المميزة إن وجدت (تتحدث لحظياً بدون ريفريش فور الحجز من الكالندر) -->
        <template x-if="nextUpcomingSession">
            <div class="rounded-3xl p-6 md:p-8 bg-gradient-to-r from-amber-500/10 via-teal-500/10 to-emerald-500/5 border-2 border-amber-300 shadow-sm space-y-4">
                <div class="flex items-center justify-between flex-wrap gap-2">
                    <div class="flex items-center gap-2 text-amber-900 font-black text-xs uppercase tracking-wider">
                        <span class="relative flex h-3 w-3">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-3 w-3 bg-amber-500"></span>
                        </span>
                        <span>الجلسة القادمة للبطل ({{ $child->name }}):</span>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-black bg-amber-500 text-white shadow-xs"
                          x-text="(nextUpcomingSession.day_name_arabic || '') + ' ' + nextUpcomingSession.session_date"></span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                    <div class="p-4 rounded-2xl bg-white border border-amber-200 shadow-2xs space-y-1">
                        <span class="text-[10px] text-slate-400 font-bold block">الوقت المحدد:</span>
                        <p class="font-black text-base text-slate-900 font-mono" x-text="nextUpcomingSession.formatted_time_range"></p>
                    </div>

                    <div class="p-4 rounded-2xl bg-white border border-amber-200 shadow-2xs space-y-1">
                        <span class="text-[10px] text-slate-400 font-bold block">الأخصائي المعالج:</span>
                        <p class="font-black text-sm text-slate-900" x-text="nextUpcomingSession.specialist_name"></p>
                        <p class="text-[10px] text-teal-700 font-bold" x-text="nextUpcomingSession.room_name"></p>
                    </div>

                    <div class="p-4 rounded-2xl bg-white border border-amber-200 shadow-2xs space-y-1">
                        <span class="text-[10px] text-slate-400 font-bold block">نوع الجلسة:</span>
                        <p class="font-bold text-xs text-slate-800" x-text="nextUpcomingSession.session_title"></p>
                    </div>
                </div>

                <div x-show="nextUpcomingSession.notes" class="p-3 bg-white/80 rounded-2xl border border-amber-200 text-xs text-slate-600">
                    <span class="font-bold text-slate-800">توجيهات الأخصائي:</span>
                    <span x-text="nextUpcomingSession.notes"></span>
                </div>
            </div>
        </template>

        <!-- صندوق الكالندر الشهري التفاعلي لولي الأمر -->
        <div class="bg-white rounded-3xl p-6 md:p-8 border border-slate-100 shadow-sm space-y-6">
            
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="flex items-center bg-slate-100 rounded-2xl p-1 shadow-2xs">
                        <button type="button" @click="prevMonth()" class="p-2 hover:bg-white text-slate-700 rounded-xl transition shadow-2xs" title="الشهر السابق">
                            <i class="fa-solid fa-chevron-right text-xs"></i>
                        </button>
                        <button type="button" @click="goToToday()" class="px-3 py-1.5 hover:bg-white text-slate-800 text-xs font-bold rounded-xl transition shadow-2xs">
                            اليوم
                        </button>
                        <button type="button" @click="nextMonth()" class="p-2 hover:bg-white text-slate-700 rounded-xl transition shadow-2xs" title="الشهر القادم">
                            <i class="fa-solid fa-chevron-left text-xs"></i>
                        </button>
                    </div>

                    <h3 class="text-xl font-black text-slate-900 flex items-center gap-2">
                        <span x-text="monthNames[currentMonth]"></span>
                        <span class="font-mono text-teal-700" x-text="currentYear"></span>
                    </h3>
                </div>

                <div class="flex items-center bg-slate-100 rounded-2xl p-1 text-xs font-bold">
                    <button type="button" @click="viewMode = 'calendar'" :class="viewMode === 'calendar' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-900'" class="px-3.5 py-1.5 rounded-xl transition flex items-center gap-1.5">
                        <i class="fa-solid fa-table-cells"></i>
                        <span>عرض الكالندر</span>
                    </button>
                    <button type="button" @click="viewMode = 'list'" :class="viewMode === 'list' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-900'" class="px-3.5 py-1.5 rounded-xl transition flex items-center gap-1.5">
                        <i class="fa-solid fa-list-ul"></i>
                        <span>عرض القائمة</span>
                    </button>
                </div>
            </div>

            <!-- ==================== شبكة الكالندر الشهري لولي الأمر ==================== -->
            <div x-show="viewMode === 'calendar'" class="space-y-2">
                
                <div class="grid grid-cols-7 gap-2 text-center text-xs font-extrabold text-slate-400 py-2 border-b border-slate-100">
                    <template x-for="day in dayNames" :key="day">
                        <div x-text="day" class="py-1"></div>
                    </template>
                </div>

                <div class="grid grid-cols-7 gap-2">
                    
                    <template x-for="blank in blankDays" :key="'blank-'+blank">
                        <div class="min-h-[100px] sm:min-h-[120px] p-2 bg-slate-50/40 rounded-2xl border border-slate-100/60 opacity-40"></div>
                    </template>

                    <template x-for="day in daysInMonth" :key="'day-'+day">
                        <div @click="handleDayClick(day)" 
                             :class="{
                                'ring-2 ring-amber-400 bg-amber-50/30 border-amber-300': isToday(day),
                                'bg-white border-slate-200 hover:border-teal-400': !isToday(day)
                             }" 
                             class="min-h-[100px] sm:min-h-[120px] p-2 rounded-2xl border transition shadow-2xs flex flex-col justify-between cursor-pointer hover:shadow-md">
                            
                            <div class="flex items-center justify-between">
                                <span :class="isToday(day) ? 'bg-amber-500 text-white font-black' : 'text-slate-700 font-extrabold'" 
                                      class="w-7 h-7 rounded-xl flex items-center justify-center text-xs font-mono shadow-2xs" 
                                      x-text="day"></span>
                                
                                <span x-show="getSessionsForDay(day).length > 0" class="w-2.5 h-2.5 rounded-full bg-teal-500 animate-ping"></span>
                            </div>

                            <!-- الجلسات في هذا اليوم -->
                            <div class="space-y-1 my-1 overflow-y-auto max-h-[75px]">
                                <template x-for="sess in getSessionsForDay(day)" :key="sess.id">
                                    <div @click.stop="openSessionDetail(sess)" 
                                         :class="{
                                            'bg-orange-100 text-orange-900 border-orange-400 line-through opacity-80': sess.status === 'cancelled',
                                            'bg-amber-100 text-amber-900 border-amber-400': sess.status === 'rescheduled',
                                            'bg-emerald-100 text-emerald-900 border-emerald-300': sess.attendance_status === 'attended' && sess.status !== 'cancelled' && sess.status !== 'rescheduled',
                                            'bg-teal-50 text-teal-950 border-teal-200': sess.attendance_status !== 'attended' && sess.status === 'scheduled'
                                         }" 
                                         class="p-1.5 rounded-xl border text-[10px] font-black truncate shadow-2xs flex items-center gap-1 cursor-pointer hover:shadow-md transition">
                                        <i class="fa-solid fa-clock text-[9px]" :class="sess.attendance_status === 'attended' ? 'text-emerald-600' : (sess.status === 'rescheduled' ? 'text-amber-600' : 'text-teal-600')"></i>
                                        <span class="font-mono text-[9px]" x-text="sess.start_time.substring(0, 5)"></span>
                                        <span class="truncate" x-text="sess.status === 'cancelled' ? 'ملغاة / اعتذار' : (sess.status === 'rescheduled' ? 'مؤجلة (الرصيد محفوظ)' : sess.session_title)"></span>
                                        <i x-show="sess.attendance_status === 'attended'" class="fa-solid fa-check-circle text-[9px] text-emerald-600 mr-auto"></i>
                                    </div>
                                </template>
                            </div>

                            <div class="text-[9px] font-bold text-slate-400 text-left">
                                <span x-show="getSessionsForDay(day).length > 0" x-text="getSessionsForDay(day).length + ' موعد'" class="text-teal-700"></span>
                            </div>

                        </div>
                    </template>

                </div>

            </div>

            <!-- ==================== عرض القائمة لولي الأمر ==================== -->
            <div x-show="viewMode === 'list'" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <template x-for="sess in filteredMonthSessions" :key="sess.id">
                        <div class="p-5 rounded-3xl border border-slate-200 bg-white shadow-2xs space-y-3 hover:border-teal-400 transition">
                            <div class="flex items-center justify-between pb-2 border-b border-slate-100 text-xs">
                                <div class="flex items-center gap-2 font-bold text-slate-800">
                                    <span class="w-2 h-2 rounded-full bg-teal-500"></span>
                                    <span x-text="sess.day_name_arabic + ' (' + sess.session_date + ')'"></span>
                                </div>
                                <span class="font-mono font-bold text-teal-800" x-text="sess.formatted_time_range"></span>
                            </div>

                            <div>
                                <h5 class="font-black text-sm text-slate-900" x-text="sess.session_title"></h5>
                                <p class="text-[11px] text-slate-500 font-medium mt-0.5" x-text="'الأخصائي: ' + sess.specialist_name + ' • ' + sess.room_name"></p>
                            </div>

                            <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs font-bold">
                                <a :href="'https://wa.me/201012345678?text=' + encodeURIComponent('مرحباً، أستفسر عن موعد جلسة ابني يوم ' + sess.day_name_arabic + ' ' + sess.session_date)" target="_blank" class="text-emerald-700 hover:underline flex items-center gap-1">
                                    <i class="fa-brands fa-whatsapp text-emerald-600"></i>
                                    <span>استفسار واتساب</span>
                                </a>

                                <button type="button" @click="openSessionDetail(sess)" class="text-slate-600 hover:text-teal-700">
                                    تفاصيل الموعد &larr;
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
                
                <div x-show="filteredMonthSessions.length === 0" class="p-12 text-center text-slate-400 text-xs font-bold">
                    لا توجد جلسات مسجلة في هذا الشهر.
                </div>
            </div>

        </div>

    </div>

    <!-- ==================== مودال تفاصيل جلسة الطفل لولي الأمر ==================== -->
    <div x-show="detailModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 space-y-6 shadow-2xl border border-slate-100" @click.away="detailModalOpen = false">
            <template x-if="selectedSession">
                <div class="space-y-6">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-700 flex items-center justify-center text-xl shadow-xs">
                                <i class="fa-solid fa-calendar-day"></i>
                            </div>
                            <div>
                                <h3 class="font-black text-lg text-slate-900" x-text="selectedSession.session_title"></h3>
                                <p class="text-xs text-slate-500 font-mono font-bold" x-text="selectedSession.day_name_arabic + ' ' + selectedSession.session_date + ' • ' + selectedSession.formatted_time_range"></p>
                            </div>
                        </div>
                        <button type="button" @click="detailModalOpen = false" class="p-2 text-slate-400 hover:text-slate-700 rounded-xl">
                            <i class="fa-solid fa-xmark text-lg"></i>
                        </button>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs">
                        <p class="text-slate-800 font-bold flex items-center gap-2">
                            <i class="fa-solid fa-user-doctor text-blue-600"></i>
                            <span x-text="'الأخصائي المعالج: ' + selectedSession.specialist_name"></span>
                        </p>
                        <p class="text-slate-600 font-medium flex items-center gap-2">
                            <i class="fa-solid fa-door-open text-purple-600"></i>
                            <span x-text="'القاعة / الغرفة: ' + selectedSession.room_name"></span>
                        </p>
                        <p class="text-slate-600 font-medium flex items-center gap-2">
                            <i class="fa-solid fa-clipboard-check text-emerald-600"></i>
                            <span x-text="'حالة الجلسة: ' + (selectedSession.status === 'cancelled' ? 'ملغاة / اعتذار' : (selectedSession.status === 'rescheduled' ? 'مؤجلة (الرصيد محفوظ ليوم آخر)' : (selectedSession.attendance_status === 'attended' ? 'تم الحضور' : (selectedSession.attendance_status === 'absent' ? 'غياب' : (selectedSession.is_paid ? 'موعد مؤكد ومدفوع' : 'موعد مؤكد')))))"></span>
                        </p>
                    </div>

                    <div x-show="selectedSession.notes" class="p-3 bg-amber-50 rounded-2xl border border-amber-200 text-slate-700 text-xs italic">
                        <span class="font-bold text-slate-800">توجيهات وملاحظات:</span> <span x-text="selectedSession.notes"></span>
                    </div>

                    <div class="pt-2 flex flex-col gap-2">
                        <a :href="'https://wa.me/{{ \App\Http\Controllers\DashboardController::formatWaPhone($centerSettings['whatsapp'] ?? ($centerSettings['phone'] ?? '01012345678')) }}?text=' + encodeURIComponent('مرحباً، أستفسر عن موعد جلسة طفلي في تمام ' + selectedSession.formatted_time_range + ' يوم ' + selectedSession.session_date)" target="_blank" class="w-full py-3 px-4 rounded-2xl bg-emerald-600 text-white font-bold text-xs shadow-md hover:bg-emerald-700 transition flex items-center justify-center gap-2">
                            <i class="fa-brands fa-whatsapp text-base"></i>
                            <span>تواصل مع الاستقبال على واتساب</span>
                        </a>

                        <form x-show="selectedSession.status === 'scheduled' && selectedSession.attendance_status !== 'attended' && selectedSession.session_date >= new Date().toISOString().slice(0,10)" :action="'{{ route('parent.session.apologize', 'SESSION_ID') }}'.replace('SESSION_ID', selectedSession.id)" method="POST" onsubmit="return confirm('هل أنت متأكد من رغبتك في الاعتذار عن هذه الجلسة؟ سيتم إشعار المركز والأخصائي بذلك (وأي مبلغ مدفوع سيبقى محفوظاً في رصيدك).')">
                            @csrf
                            <button type="submit" class="w-full py-3 px-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 font-bold text-xs shadow-xs hover:bg-rose-100 hover:text-rose-800 transition flex items-center justify-center gap-2">
                                <i class="fa-solid fa-hand-paper text-base"></i>
                                <span>اعتذار عن هذه الجلسة</span>
                            </button>
                        </form>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- ==================== تبويب 1: فيديوهات الجلسات والتعليقات التفاعلية ==================== -->
    <div x-show="activeTab === 'videos'" class="space-y-6">
        <div>
            <h3 class="font-black text-lg text-slate-800">فيديوهات الجلسات التوثيقية والتعليقات</h3>
            <p class="text-xs text-slate-400 font-semibold mt-0.5">شاهد مقاطع تطور نطق وحركات طفلك في الجلسة واكتب تعليقك وسيرد عليك الأخصائي</p>
        </div>

        <div class="space-y-6">
            @forelse($sessions as $sess)
            <div class="bg-white rounded-3xl p-6 md:p-8 border border-slate-100 shadow-sm space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-700 flex items-center justify-center text-xl shadow-xs">
                            <i class="fa-solid fa-video"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h4 class="font-black text-base text-slate-800">{{ $sess->video_title ?? 'جلسة تدريب وتأهيل' }}</h4>
                                <span class="px-2 py-0.5 text-[10px] font-bold rounded-md bg-purple-100 text-purple-800">{{ $sess->video_duration ?? '0:45 دقيقة' }}</span>
                            </div>
                            <p class="text-xs text-slate-500 font-medium mt-0.5">
                                تاريخ: <span class="font-mono font-bold">{{ $sess->session_date ? $sess->session_date->format('Y-m-d') : 'اليوم' }}</span> • الأخصائي: <strong class="text-slate-700">{{ $sess->specialist_name }}</strong>
                            </p>
                        </div>
                    </div>
                </div>

                @if($sess->video_path && is_array($sess->video_path))
                    <div class="space-y-3">
                        @foreach($sess->video_path as $vPath)
                            <div class="rounded-3xl overflow-hidden bg-slate-900 border border-slate-800 shadow-md">
                                <video controls class="w-full max-h-[380px] bg-black">
                                    <source src="{{ asset('storage/' . $vPath) }}" type="video/mp4">
                                    متصفحك لا يدعم تشغيل الفيديو.
                                </video>
                            </div>
                        @endforeach
                    </div>
                @elseif($sess->video_path && is_string($sess->video_path))
                    <div class="rounded-3xl overflow-hidden bg-slate-900 border border-slate-800 shadow-md">
                        <video controls class="w-full max-h-[380px] bg-black">
                            <source src="{{ asset('storage/' . $sess->video_path) }}" type="video/mp4">
                            متصفحك لا يدعم تشغيل الفيديو.
                        </video>
                    </div>
                @endif

                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1 text-xs">
                    <span class="font-bold text-slate-800">ملاحظات الأخصائي عن أداء الطفل بالجلسة:</span>
                    <p class="text-slate-600 leading-relaxed font-medium">{{ $sess->clinical_notes }}</p>
                </div>

                <!-- تعليقات الفيديو التفاعلية -->
                <div class="space-y-3 pt-2">
                    <span class="text-xs font-bold text-slate-800 block">التعليقات والمحادثة حول هذا الفيديو:</span>
                    <div class="space-y-2">
                        @foreach($sess->comments as $cm)
                        <div class="p-3 rounded-2xl {{ $cm->sender_type === 'specialist' ? 'bg-blue-50 border border-blue-200 text-blue-950 mr-6' : 'bg-slate-100 border border-slate-200 ml-6' }} text-xs space-y-1">
                            <div class="flex items-center justify-between font-bold">
                                <span>{{ $cm->sender_name ?? $cm->parent_name }} ({{ $cm->sender_type === 'specialist' ? 'الأخصائي' : 'ولي الأمر' }})</span>
                                <span class="text-[10px] text-slate-400 font-mono">{{ $cm->created_at ? $cm->created_at->diffForHumans() : '' }}</span>
                            </div>
                            <p class="text-slate-700 font-medium">{{ $cm->comment }}</p>
                        </div>
                        @endforeach
                    </div>

                    <!-- نموذج إضافة تعليق من ولي الأمر -->
                    <form action="{{ route('parent.comment.store') }}" method="POST" class="flex gap-2 pt-2">
                        @csrf
                        <input type="hidden" name="therapy_session_id" value="{{ $sess->id }}">
                        <input type="hidden" name="child_id" value="{{ $child->id }}">
                        <input type="hidden" name="parent_name" value="{{ $child->parent_name }}">
                        
                        <input type="text" name="comment" required placeholder="اكتب تعليقك أو استفسارك للأخصائي حول هذا الفيديو..." class="flex-1 px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-2xl text-xs outline-none focus:bg-white focus:border-teal-500 font-medium">
                        <button type="submit" class="px-5 py-2.5 rounded-2xl text-white font-bold text-xs shadow-xs hover:opacity-95 transition" style="background-color: #0d9488;">
                            إرسال
                        </button>
                    </form>
                </div>
            </div>
            @empty
            <div class="p-12 text-center bg-white rounded-3xl border border-slate-100 text-slate-400 text-xs font-bold">
                لا توجد فيديوهات جلسات موثقة حتى الآن.
            </div>
            @endforelse
        </div>
    </div>

    <!-- ==================== تبويب 2: الأهداف وخطة طفلي ==================== -->
    <div x-show="activeTab === 'goals'" class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="font-black text-lg text-slate-800">الأهداف العلاجية المحددة لطفلك</h3>
                <p class="text-xs text-slate-400 font-semibold mt-0.5">تابع نسب إتقان طفلك للمهارات اللغوية والسلوكية والحركية</p>
            </div>
            @if($child)
            <button type="button" @click="$dispatch('open-suggest-goal-modal')" class="px-4 py-2.5 rounded-2xl bg-teal-50 text-teal-700 font-bold text-xs hover:bg-teal-600 hover:text-white border border-teal-100 transition shadow-xs flex items-center justify-center gap-2 shrink-0">
                <i class="fa-solid fa-plus-circle"></i>
                <span>اقتراح هدف جديد</span>
            </button>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($iepGoals as $g)
            <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-extrabold bg-slate-100 text-slate-700">
                            {{ $g['category'] }}
                        </span>
                        <h4 class="font-extrabold text-sm text-slate-800 mt-2">{{ $g['title'] }}</h4>
                    </div>

                    @if($g['status'] === 'achieved')
                        <span class="px-2.5 py-1 rounded-xl text-xs font-black bg-emerald-100 text-emerald-800 shrink-0">
                            <i class="fa-solid fa-check ml-1"></i> تم الإتقان
                        </span>
                    @else
                        <span class="px-2.5 py-1 rounded-xl text-xs font-black bg-purple-50 text-purple-700 shrink-0">
                            قيد التدريب
                        </span>
                    @endif
                </div>

                <div class="space-y-1.5">
                    <div class="flex justify-between text-xs font-bold">
                        <span class="text-slate-500">نسبة التقدم:</span>
                        <span class="text-teal-700 font-mono">{{ $g['progress'] }}%</span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden">
                        <div class="h-2.5 rounded-full bg-teal-600 transition-all duration-500" style="width: {{ $g['progress'] }}%"></div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <!-- ==================== تبويب 3: رسائل وملاحظات للأخصائي والمركز ==================== -->
    <div x-show="activeTab === 'messages'" class="space-y-6">
        <div class="bg-white rounded-3xl p-6 md:p-8 border border-slate-100 shadow-sm space-y-6">
            <h3 class="font-black text-lg text-slate-800">إرسال ملاحظة أو رسالة للأخصائي أو إدارة المركز</h3>
            
            <form action="{{ route('parent.message.store') }}" method="POST" class="space-y-4 text-xs font-medium" x-data="{ targetType: 'specialist' }">
                @csrf
                <input type="hidden" name="child_id" value="{{ $child->id }}">
                <input type="hidden" name="parent_name" value="{{ $child->parent_name }}">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">الجهة المستلمة:</label>
                        <select name="recipient_type" x-model="targetType" required class="w-full p-3 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:bg-white font-bold">
                            <option value="specialist">الأخصائي المعالج ({{ $child->main_specialist ?? 'اختر الأخصائي' }})</option>
                            <option value="center">إدارة المركز العامة والاستقبال</option>
                        </select>
                    </div>

                    <div x-show="targetType === 'specialist'" x-transition>
                        <label class="block font-bold text-slate-700 mb-1.5">اختيار الأخصائي:</label>
                        <select name="specialist_id" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:bg-white font-bold">
                            @foreach(($availableSpecialists ?? collect()) as $specOpt)
                                <option value="{{ $specOpt->id }}" {{ ($child->main_specialist && trim($child->main_specialist) === trim($specOpt->name)) ? 'selected' : '' }}>
                                    {{ $specOpt->name }}@if($specOpt->specialization) — {{ $specOpt->specialization }}@endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div :class="targetType === 'specialist' ? 'sm:col-span-2' : ''">
                        <label class="block font-bold text-slate-700 mb-1.5">عنوان الرسالة / الموضوع:</label>
                        <input type="text" name="subject" placeholder="مثال: ملاحظة على نطق حرف الراء بالمنزل..." class="w-full p-3 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:bg-white font-bold">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1.5">نص الرسالة أو الاستفسار:</label>
                        <textarea name="message" required rows="3" placeholder="اكتب ملاحظاتك أو أي سلوك لاحظته على طفلك بالمنزل..." class="w-full p-3 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:bg-white leading-relaxed"></textarea>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-7 py-3 rounded-2xl text-white font-black text-xs shadow-md hover:opacity-95 transition" style="background-color: #0d9488;">
                        إرسال الرسالة
                    </button>
                </div>
            </form>
        </div>

        <!-- سجل الرسائل السابقة (واجهة الشات) -->
        <div class="bg-slate-50/80 border border-slate-100 rounded-3xl p-4 sm:p-5 flex flex-col space-y-6 max-h-[600px] overflow-y-auto" style="background-image: url('data:image/svg+xml,%3Csvg width=\'20\' height=\'20\' viewBox=\'0 0 20 20\' xmlns=\'http://www.w3.org/2000/svg\'%3E%3Cg fill=\'%23000000\' fill-opacity=\'0.03\' fill-rule=\'evenodd\'%3E%3Ccircle cx=\'3\' cy=\'3\' r=\'3\'/%3E%3Ccircle cx=\'13\' cy=\'13\' r=\'3\'/%3E%3C/g%3E%3C/svg%3E');">
            @foreach($messages->sortBy('created_at') as $msg)
            @php
                $isSpecialistApology = str_contains($msg->subject, 'اعتذار طارئ للأخصائي');
                $isDayApology = str_contains($msg->subject, 'اعتذار طارئ عن يوم عمل');
                $isReplacement = str_contains($msg->subject, 'تحديث عاجل: استبدال أخصائي');
                $isApology = $isSpecialistApology || $isDayApology || $isReplacement;
            @endphp
            
            @if($isApology)
            <!-- System / Apology message -->
            <div class="flex justify-center my-2">
                <div class="bg-rose-100/90 text-rose-800 text-xs px-4 py-2 rounded-2xl shadow-sm max-w-[90%] text-center border border-rose-200">
                    <span class="font-black flex items-center justify-center gap-1.5 mb-1 text-[10px]">
                        <i class="fa-solid fa-triangle-exclamation text-rose-600"></i> إشعار عاجل ({{ $msg->subject }})
                    </span>
                    <p class="font-bold mb-1">{{ $msg->message }}</p>
                    <span class="text-[9px] text-rose-600 font-mono">{{ $msg->created_at ? $msg->created_at->format('h:i A - Y-m-d') : '' }}</span>
                    @if($msg->doctor_reply)
                    <div class="mt-2 pt-2 border-t border-rose-200/50 text-[11px] font-bold text-teal-800">
                        <span class="block text-[9px] text-teal-600 mb-0.5">تحديث من الإدارة:</span>
                        {{ $msg->doctor_reply }}
                    </div>
                    @endif
                </div>
            </div>
            @else
            <!-- Parent Message (Sent) -->
            <div class="flex flex-col items-end max-w-[85%] sm:max-w-[75%] self-end">
                <div class="flex items-end gap-2 mb-1 px-1 flex-row-reverse">
                    <span class="text-[10px] font-bold text-slate-500">أنت</span>
                    <span class="text-[9px] text-slate-400 font-mono">{{ $msg->created_at ? $msg->created_at->format('h:i A') : '' }}</span>
                </div>
                <div class="bg-teal-50 p-3 sm:p-4 rounded-2xl rounded-tl-none border border-teal-100 shadow-sm relative">
                    @if($msg->subject)
                    <h5 class="font-black text-[11px] text-teal-800 mb-1 border-b border-teal-100 pb-1">{{ $msg->subject }}</h5>
                    @endif
                    <p class="text-xs text-teal-900 leading-relaxed font-medium whitespace-pre-wrap">{{ $msg->message }}</p>
                </div>
            </div>

            <!-- Doctor Reply (Received) -->
            @if($msg->doctor_reply)
            <div class="flex flex-col items-start max-w-[85%] sm:max-w-[75%] self-start mt-2">
                <div class="flex items-end gap-2 mb-1 px-1">
                    <span class="text-[10px] font-bold text-blue-700">الأخصائي / المركز ({{ $msg->replied_by ?? 'الاستشاري' }})</span>
                    <span class="text-[9px] text-blue-500/70 font-mono">{{ $msg->replied_at ? $msg->replied_at->format('h:i A') : '' }}</span>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-2xl rounded-tr-none border border-slate-200 shadow-sm relative">
                    <p class="text-xs text-slate-700 leading-relaxed font-semibold whitespace-pre-wrap">{{ $msg->doctor_reply }}</p>
                </div>
            </div>
            @endif
            
            @endif
            @endforeach
            
            @if($messages->isEmpty())
                <div class="text-center text-slate-400 py-10">
                    <i class="fa-regular fa-comments text-4xl mb-2 opacity-50"></i>
                    <p class="font-bold text-sm">لا توجد رسائل سابقة</p>
                </div>
            @endif
        </div>
    </div>

    <!-- ==================== تبويب 4: تقييم خدمات المركز ==================== -->
    <div x-show="activeTab === 'rating'" class="space-y-6">
        <div class="bg-white rounded-3xl p-6 md:p-8 border border-slate-100 shadow-sm space-y-6 max-w-2xl">
            <div>
                <h3 class="font-black text-lg text-slate-800">تقييم خدمات المركز والأخصائي المتابع</h3>
                <p class="text-xs text-slate-400 font-semibold mt-0.5">رأيك يهمنا دائماً لتطوير الخدمة ورعاية أبطالنا</p>
            </div>

            <form action="{{ route('parent.rating.store') }}" method="POST" class="space-y-5 text-xs font-medium">
                @csrf
                <input type="hidden" name="child_id" value="{{ $child->id }}">
                <input type="hidden" name="parent_name" value="{{ $child->parent_name }}">
                <input type="hidden" name="specialist_name" value="{{ $child->main_specialist ?? 'غير محدد' }}">
                <input type="hidden" name="rating" :value="starRating">

                <!-- النجوم التفاعلية -->
                <div class="space-y-2">
                    <label class="block font-bold text-slate-700">تقييمك العام للتجربة والرعاية:</label>
                    <div class="flex items-center gap-2 text-2xl text-slate-300">
                        <template x-for="i in 5" :key="i">
                            <button type="button" @click="starRating = i" class="transition hover:scale-110">
                                <i :class="i <= starRating ? 'fa-solid fa-star text-amber-400' : 'fa-regular fa-star text-slate-300'"></i>
                            </button>
                        </template>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">رأيك وملاحظاتك التطويرية:</label>
                    <textarea name="feedback" rows="3" placeholder="اكتب تقييمك ورأيك في تقدم طفلك ومعاملة الفريق..." class="w-full p-3 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:bg-white leading-relaxed font-medium"></textarea>
                </div>

                <button type="submit" class="px-7 py-3 rounded-2xl text-white font-black text-xs shadow-md hover:opacity-95 transition" style="background-color: #0d9488;">
                    إرسال التقييم
                </button>
            </form>
        </div>
    </div>

    <!-- ==================== تبويب 5: التمارين والواجبات المنزلية ==================== -->
    <div x-show="activeTab === 'reports'" class="space-y-6">
        <div>
            <h3 class="font-black text-lg text-slate-800">التمارين والواجبات المنزلية الموصى بها</h3>
            <p class="text-xs text-slate-400 font-semibold mt-0.5">تدريبات يومية ينصح بها الأخصائي لتسريع نطق وتطور الطفل</p>
        </div>

        <div class="space-y-4">
            @forelse($sessions as $s)
            @if($s->home_exercise || $s->homework_file_path)
            <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm space-y-4 relative overflow-hidden">
                @if($s->is_homework_completed)
                <div class="absolute -right-12 top-6 bg-emerald-500 text-white text-[9px] font-black py-1 px-12 transform rotate-45 shadow-sm">
                    تم الإنجاز
                </div>
                @endif
                
                <div class="flex items-center justify-between text-xs pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2 font-bold text-slate-800">
                        <i class="fa-solid fa-house-chimney text-teal-600"></i>
                        <span>تمرين جلسة: {{ $s->session_date ? \Carbon\Carbon::parse($s->session_date)->format('Y-m-d') : '' }}</span>
                    </div>
                    <span class="text-slate-400 font-mono">{{ $s->specialist_name }}</span>
                </div>
                
                @if($s->home_exercise)
                <p class="text-xs text-slate-700 leading-relaxed font-medium">{{ $s->home_exercise }}</p>
                @endif

                @if($s->homework_file_path && is_array($s->homework_file_path))
                <div class="mt-3 flex flex-wrap gap-3">
                    @foreach($s->homework_file_path as $hwPath)
                    <div class="p-3 bg-slate-50 rounded-2xl border border-slate-200/60 inline-block">
                        @php
                            $ext = pathinfo($hwPath, PATHINFO_EXTENSION);
                            $isImage = in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'gif']);
                            $isVideo = in_array(strtolower($ext), ['mp4', 'mov', 'webm']);
                            $isAudio = in_array(strtolower($ext), ['mp3', 'wav', 'm4a']);
                            $fileUrl = asset('storage/' . $hwPath);
                        @endphp
                        
                        @if($isImage)
                            <a href="{{ $fileUrl }}" target="_blank">
                                <img src="{{ $fileUrl }}" class="w-full max-w-sm rounded-xl object-cover shadow-sm" alt="مرفق الواجب">
                            </a>
                        @elseif($isVideo)
                            <video controls class="w-full max-w-sm rounded-xl shadow-sm">
                                <source src="{{ $fileUrl }}" type="video/{{ $ext === 'mov' ? 'mp4' : $ext }}">
                                متصفحك لا يدعم تشغيل الفيديو.
                            </video>
                        @elseif($isAudio)
                            <audio controls class="w-full max-w-sm">
                                <source src="{{ $fileUrl }}" type="audio/{{ $ext === 'm4a' ? 'mp4' : $ext }}">
                                متصفحك لا يدعم تشغيل الصوت.
                            </audio>
                        @else
                            <a href="{{ $fileUrl }}" target="_blank" class="flex items-center gap-2 text-xs font-bold text-teal-600 hover:underline">
                                <i class="fa-solid fa-download"></i> تحميل المرفق
                            </a>
                        @endif
                    </div>
                    @endforeach
                </div>
                @elseif($s->homework_file_path && is_string($s->homework_file_path))
                <div class="mt-3 p-3 bg-slate-50 rounded-2xl border border-slate-200/60 inline-block">
                    @php
                        $ext = pathinfo($s->homework_file_path, PATHINFO_EXTENSION);
                        $isImage = in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'gif']);
                        $isVideo = in_array(strtolower($ext), ['mp4', 'mov', 'webm']);
                        $isAudio = in_array(strtolower($ext), ['mp3', 'wav', 'm4a']);
                        $fileUrl = asset('storage/' . $s->homework_file_path);
                    @endphp
                    
                    @if($isImage)
                        <a href="{{ $fileUrl }}" target="_blank">
                            <img src="{{ $fileUrl }}" class="w-full max-w-sm rounded-xl object-cover shadow-sm" alt="مرفق الواجب">
                        </a>
                    @elseif($isVideo)
                        <video controls class="w-full max-w-sm rounded-xl shadow-sm">
                            <source src="{{ $fileUrl }}" type="video/{{ $ext === 'mov' ? 'mp4' : $ext }}">
                            متصفحك لا يدعم تشغيل الفيديو.
                        </video>
                    @elseif($isAudio)
                        <audio controls class="w-full max-w-sm">
                            <source src="{{ $fileUrl }}" type="audio/{{ $ext === 'm4a' ? 'mp4' : $ext }}">
                            متصفحك لا يدعم تشغيل الصوت.
                        </audio>
                    @else
                        <a href="{{ $fileUrl }}" target="_blank" class="flex items-center gap-2 text-xs font-bold text-teal-600 hover:underline">
                            <i class="fa-solid fa-download"></i> تحميل مرفق الواجب المنزلي
                        </a>
                    @endif
                </div>
                @endif

                @if(!$s->is_homework_completed)
                <div class="pt-3">
                    <form action="{{ route('homework.complete', $s->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-5 py-2.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700 hover:bg-emerald-600 hover:text-white font-bold text-xs shadow-xs transition flex items-center justify-center gap-2 w-full sm:w-auto">
                            <i class="fa-solid fa-check-circle text-sm"></i>
                            <span>تم التدريب بالمنزل بنجاح ✅</span>
                        </button>
                    </form>
                </div>
                @else
                <div class="pt-3">
                    <div class="px-5 py-2.5 rounded-2xl bg-slate-50 text-slate-500 font-bold text-xs flex items-center justify-center gap-2 w-full sm:w-auto border border-slate-200">
                        <i class="fa-solid fa-check-double text-emerald-500"></i>
                        <span>تم توثيق إنجاز التدريب</span>
                    </div>
                </div>
                @endif
            </div>
            @endif
            @empty
            <div class="p-12 text-center bg-white rounded-3xl border border-slate-100 text-slate-400 text-xs font-bold">
                لا توجد واجبات منزلية مسجلة حتى الآن.
            </div>
            @endforelse
        </div>
    </div>

    <!-- ==================== تبويب 6: مكتبة الملفات والفيديوهات ==================== -->
    <div x-show="activeTab === 'media'" class="space-y-6">
        <div>
            <h3 class="font-black text-lg text-slate-800">مكتبة الملفات والفيديوهات</h3>
            <p class="text-xs text-slate-400 font-semibold mt-0.5">شاهد الملفات والفيديوهات التعليمية المرفوعة من الأخصائي وتفاعل معها</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
            @forelse($childMedia as $item)
            <div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden flex flex-col h-full" x-data="{ commentOpen: false }">
                
                <div class="h-48 bg-slate-900 relative flex items-center justify-center overflow-hidden">
                    @if($item->file_type === 'video')
                        <video src="{{ asset('storage/' . $item->file_path) }}" controls class="w-full h-full object-cover"></video>
                    @elseif($item->file_type === 'image')
                        <img src="{{ asset('storage/' . $item->file_path) }}" class="w-full h-full object-cover">
                    @else
                        <i class="fa-solid fa-file-pdf text-6xl text-slate-700"></i>
                    @endif
                    <div class="absolute top-3 left-3 bg-white/90 px-2 py-1 rounded-lg text-[10px] font-black text-slate-800 shadow-sm backdrop-blur-md">
                        {{ $item->file_size }}
                    </div>
                </div>

                <div class="p-5 flex-1 flex flex-col">
                    <h3 class="font-black text-sm text-slate-800 line-clamp-1">{{ $item->title }}</h3>
                    <div class="flex items-center gap-2 mt-1 text-[10px] text-slate-400 font-medium">
                        <i class="fa-solid fa-user-pen"></i>
                        <span>بواسطة: {{ $item->uploader->name ?? '' }}</span>
                        <span class="mx-1">•</span>
                        <span>{{ $item->created_at->diffForHumans() }}</span>
                    </div>

                    @if($item->description)
                    <p class="text-xs text-slate-600 font-medium mt-3 bg-slate-50 p-3 rounded-2xl line-clamp-2">
                        {{ $item->description }}
                    </p>
                    @endif

                    <div class="mt-auto pt-4 flex gap-2">
                        <button @click="commentOpen = !commentOpen" class="flex-1 px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-bold hover:bg-slate-200 transition flex items-center justify-center gap-2">
                            <i class="fa-regular fa-comment-dots"></i>
                            <span>التعليقات ({{ $item->comments->count() }})</span>
                        </button>
                        @if($item->file_type === 'document')
                        <a href="{{ asset('storage/' . $item->file_path) }}" target="_blank" class="px-4 py-2 bg-indigo-50 text-indigo-700 rounded-xl text-xs font-bold hover:bg-indigo-100 transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-download"></i>
                        </a>
                        @endif
                    </div>
                </div>

                <div x-show="commentOpen" x-collapse class="border-t border-slate-100 bg-slate-50">
                    <div class="p-5 space-y-4">
                        <div class="space-y-3 max-h-48 overflow-y-auto custom-scrollbar pr-1">
                            @forelse($item->comments as $comment)
                            <div class="bg-white p-3 rounded-2xl shadow-sm border border-slate-100">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-[10px] font-black {{ $comment->user->role === 'parent' ? 'text-purple-600' : 'text-blue-600' }}">
                                        {{ $comment->user->name }}
                                    </span>
                                    <span class="text-[9px] text-slate-400">{{ $comment->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="text-xs text-slate-700 font-medium leading-relaxed">{{ $comment->comment }}</p>
                            </div>
                            @empty
                            <p class="text-[11px] text-center text-slate-400 font-semibold py-2">لا توجد تعليقات بعد.</p>
                            @endforelse
                        </div>

                        <form action="{{ route('media.comment', $item->id) }}" method="POST" class="flex gap-2 relative">
                            @csrf
                            <input type="text" name="comment" required placeholder="اكتب تعليقاً..." class="w-full pl-10 pr-3 py-2 bg-white border border-slate-200 rounded-xl text-xs outline-none focus:border-purple-300">
                            <button type="submit" class="absolute left-1 top-1 bottom-1 w-8 bg-purple-100 text-purple-700 rounded-lg hover:bg-purple-200 transition flex items-center justify-center">
                                <i class="fa-solid fa-paper-plane text-xs"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            @empty
            <div class="col-span-full py-16 text-center bg-white rounded-3xl border border-dashed border-slate-200">
                <i class="fa-solid fa-photo-film text-4xl text-slate-300 mb-3"></i>
                <h3 class="font-bold text-slate-500">لا توجد ملفات أو فيديوهات مرفوعة حتى الآن</h3>
            </div>
            @endforelse
        </div>
    </div>

    <!-- تم حذف نافذة بطاقة الحضور القديمة -->

</div>

@php
    $todayCancelled = $calendarEvents->first(function($s) {
        return $s['session_date'] === date('Y-m-d') && $s['status'] === 'cancelled';
    });
@endphp

@push('scripts')
@if($todayCancelled)
<script>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            icon: 'info',
            title: 'تنبيه: اعتذار عن الجلسات لليوم',
            html: '<div style="font-size: 1.1em; color: #555;">نعتذر لإبلاغكم بأنه تم إلغاء الجلسات المجدولة لطفلكم لليوم نظرًا لظرف طارئ واعتذار الأخصائي.<br><br><small>سيتم التواصل معكم لاحقاً لتعويض الجلسة.</small></div>',
            confirmButtonText: 'حسناً، شكراً للتوضيح',
            confirmButtonColor: '#0d9488',
            backdrop: 'rgba(0,0,0,0.6)'
        });
    });
</script>
@endif

<script>
function parentPortalCalendarApp() {
    return {
        activeTab: '{{ request('tab', 'calendar') }}',
        starRating: 5,
        selectedChildId: '{{ $child->id }}',
        viewMode: 'calendar',
        currentYear: new Date().getFullYear(),
        currentMonth: new Date().getMonth(),
        monthNames: ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
        dayNames: ['السبت', 'الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة'],
        
        allSessions: {!! json_encode($calendarEvents) !!},
        prepaidSessionsCount: {{ (int) ($prepaidSessionsCount ?? 0) }},

        blankDays: [],
        daysInMonth: [],
        detailModalOpen: false,
        selectedSession: null,

        get nextUpcomingSession() {
            const d = new Date();
            const todayStr = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            const upcoming = this.allSessions
                .filter(s => s.attendance_status === 'pending' && s.status === 'scheduled' && s.session_date >= todayStr)
                .sort((a, b) => (a.session_date + ' ' + (a.start_time || '')).localeCompare(b.session_date + ' ' + (b.start_time || '')));
            return upcoming.length ? upcoming[0] : null;
        },

        init() {
            this.calculateCalendar();
            window.addEventListener('tk-live-sync', () => this.refreshLiveSessions());
        },

        async refreshLiveSessions() {
            try {
                const res = await fetch('/api/schedules/live?scope=parent&child_id=' + encodeURIComponent(this.selectedChildId || ''), {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store'
                });
                if (!res.ok) return;
                const data = await res.json();
                if (typeof data.prepaid_sessions === 'number') {
                    this.prepaidSessionsCount = data.prepaid_sessions;
                }
                if (Array.isArray(data.events)) {
                    const prevIds = new Set(this.allSessions.map(s => s.id));
                    const added = data.events.filter(s => !prevIds.has(s.id));
                    this.allSessions = data.events;
                    if (this.selectedSession) {
                        const fresh = this.allSessions.find(s => s.id === this.selectedSession.id);
                        if (fresh) this.selectedSession = fresh;
                    }
                    if (added.length > 0 && window.tkIslandToast) {
                        const newest = added[added.length - 1];
                        if (window.TkSoundEngine) window.TkSoundEngine.play('message');
                        window.tkIslandToast('sky', 'تم حجز موعد جلسة جديد لطفلك!', (newest.session_date || '') + ' • ' + (newest.formatted_time_range || ''));
                    }
                }
            } catch (e) {}
        },

        calculateCalendar() {
            let firstDay = new Date(this.currentYear, this.currentMonth, 1).getDay();
            let dayOffset = (firstDay + 1) % 7;
            this.blankDays = Array.from({length: dayOffset}, (_, i) => i + 1);

            let totalDays = new Date(this.currentYear, this.currentMonth + 1, 0).getDate();
            this.daysInMonth = Array.from({length: totalDays}, (_, i) => i + 1);
        },

        prevMonth() {
            if (this.currentMonth === 0) {
                this.currentMonth = 11;
                this.currentYear--;
            } else {
                this.currentMonth--;
            }
            this.calculateCalendar();
        },

        nextMonth() {
            if (this.currentMonth === 11) {
                this.currentMonth = 0;
                this.currentYear++;
            } else {
                this.currentMonth++;
            }
            this.calculateCalendar();
        },

        goToToday() {
            this.currentYear = new Date().getFullYear();
            this.currentMonth = new Date().getMonth();
            this.calculateCalendar();
        },

        formatDate(day) {
            let m = String(this.currentMonth + 1).padStart(2, '0');
            let d = String(day).padStart(2, '0');
            return `${this.currentYear}-${m}-${d}`;
        },

        isToday(day) {
            let today = new Date();
            return today.getFullYear() === this.currentYear &&
                   today.getMonth() === this.currentMonth &&
                   today.getDate() === day;
        },

        getSessionsForDay(day) {
            let dateStr = this.formatDate(day);
            return this.allSessions.filter(s => s.session_date === dateStr);
        },

        get filteredMonthSessions() {
            let mStr = String(this.currentMonth + 1).padStart(2, '0');
            let prefix = `${this.currentYear}-${mStr}`;
            return this.allSessions.filter(s => s.session_date.startsWith(prefix));
        },

        handleDayClick(day) {
            let sessions = this.getSessionsForDay(day);
            if (sessions.length > 0) {
                this.openSessionDetail(sessions[0]);
            }
        },

        openSessionDetail(sess) {
            this.selectedSession = sess;
            this.detailModalOpen = true;
        },

        switchChild(id) {
            window.location.href = '/parent-portal?child_id=' + id;
        }
    }
}
</script>

@if($child)
<form id="suggest-goal-form" action="{{ route('parent.message.store') }}" method="POST" class="hidden">
    @csrf
    <input type="hidden" name="child_id" value="{{ $child->id }}">
    <input type="hidden" name="recipient_type" value="specialist">
    <input type="hidden" name="parent_name" value="ولي أمر {{ $child->name }}">
    <input type="hidden" name="subject" value="اقتراح هدف علاجي جديد">
    <textarea id="suggest-goal-text" name="message"></textarea>
</form>

<script>
    document.addEventListener('open-suggest-goal-modal', function() {
        Swal.fire({
            title: 'اقتراح هدف علاجي جديد',
            text: 'اكتب الهدف الذي تود إضافته لخطة طفلك وسيقوم الأخصائي بمراجعته واعتماده وإبلاغك.',
            input: 'textarea',
            inputPlaceholder: 'مثال: أريد من طفلي أن يتعلم كيف يعبر عن جوعه بكلمات واضحة...',
            inputAttributes: {
                'aria-label': 'Type your message here'
            },
            showCancelButton: true,
            confirmButtonText: 'إرسال للأخصائي',
            cancelButtonText: 'إلغاء',
            confirmButtonColor: '#0d9488',
            showLoaderOnConfirm: true,
            customClass: {
                popup: 'rounded-3xl',
                title: 'text-lg font-black text-slate-800 font-cairo',
                htmlContainer: 'text-xs text-slate-500 font-medium font-cairo',
                input: 'font-cairo text-sm p-4 rounded-2xl bg-slate-50 border border-slate-200 focus:bg-white',
                confirmButton: 'rounded-xl px-6 py-2.5 font-bold text-xs',
                cancelButton: 'rounded-xl px-6 py-2.5 font-bold text-xs'
            },
            preConfirm: (text) => {
                if (!text) {
                    Swal.showValidationMessage('يرجى كتابة الهدف أولاً')
                }
                return text;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('suggest-goal-text').value = result.value;
                document.getElementById('suggest-goal-form').submit();
            }
        });
    });
</script>
@endif

@endpush
@endsection







