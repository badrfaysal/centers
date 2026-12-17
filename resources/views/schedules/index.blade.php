@extends('layouts.app')

@section('title', 'جدول وكالندر الجلسات العام')

@section('content')
<div class="space-y-5" x-data="masterCalendarApp()">

    <!-- ==================== 1. الترويسة وأزرار التحكم ==================== -->
    <div class="tk-head">
        <div>
            <h1>الكالندر والجلسات</h1>
            <p>تقويم شهري وتوزيع الأخصائيين والغرف — اضغط على أي يوم لحجز جلسة</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('doctor.timetable') }}" class="tk-btn white">
                <i class="fa-solid fa-user-doctor text-xs"></i>
                <span>جدول الأخصائي</span>
            </a>

            <button type="button" @click="transferModalOpen = true" class="tk-btn soft">
                <i class="fa-solid fa-right-left text-xs"></i>
                <span>نقل الجلسات</span>
            </button>

            <button type="button" @click="openAddModal('{{ date('Y-m-d') }}')" class="tk-btn sun">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>+ جدولة جلسة جديدة</span>
            </button>
        </div>
    </div>

    <!-- رسائل النجاح إن وجدت -->
    @if(session('success'))
    <div class="bg-[#D5F7EA] text-[#075A41] px-5 py-3.5 rounded-2xl text-sm font-bold flex items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <i class="fa-solid fa-circle-check text-lg"></i>
            <span>{{ session('success') }}</span>
        </div>
        @if(session('print_invoice_id'))
        <a href="{{ route('invoices.print', session('print_invoice_id')) }}" target="_blank" class="tk-btn green sm">
            <i class="fa-solid fa-print"></i>
            <span>طباعة الفاتورة</span>
        </a>
        @endif
    </div>
    @endif

    <!-- رسائل الخطأ تظهر كـ Popup أنيق -->
    @if(session('error'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'error',
                title: 'عفواً، لا يمكن إتمام الإجراء!',
                text: '{{ session('error') }}',
                confirmButtonColor: '#f43f5e',
                confirmButtonText: '<i class="fa-solid fa-check"></i> حسناً، فهمت',
                customClass: {
                    popup: 'rounded-3xl',
                    confirmButton: 'rounded-2xl px-6 py-2.5 font-bold shadow-md'
                }
            });
        });
    </script>
    @endif

    @if($errors->any())
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let errorHtml = '<ul style="text-align: right; list-style: none; padding: 0; margin: 0; color: #9f1239; font-size: 0.9em; font-weight: 600;">';
            @foreach($errors->all() as $error)
                errorHtml += '<li style="margin-bottom: 8px;"><i class="fa-solid fa-triangle-exclamation" style="margin-left: 6px;"></i>{{ $error }}</li>';
            @endforeach
            errorHtml += '</ul>';

            Swal.fire({
                icon: 'warning',
                title: 'توجد أخطاء في البيانات!',
                html: errorHtml,
                confirmButtonColor: '#f43f5e',
                confirmButtonText: '<i class="fa-solid fa-check"></i> حسناً',
                customClass: {
                    popup: 'rounded-3xl',
                    confirmButton: 'rounded-2xl px-6 py-2.5 font-bold shadow-md'
                }
            });
        });
    </script>
    @endif

    <!-- ==================== 2. كروت إحصائيات الجلسات والمواعيد ==================== -->
    <div class="tk-stats">
        <div class="tk-stat">جلسات اليوم<b>{{ $todayCount }}</b><span class="text-xs opacity-80">{{ date('Y-m-d') }}</span></div>
        <div class="tk-stat">جلسات هذا الأسبوع<b>{{ $thisWeekCount }}</b><span class="text-xs opacity-80">مواعيد مؤكدة</span></div>
        <div class="tk-stat">إجمالي الجلسات المجدولة<b>{{ $totalScheduledCount }}</b><span class="text-xs opacity-80">قيد المتابعة</span></div>
    </div>

    <!-- ==================== 3. الكالندر الشهري التفاعلي العام للمركز ==================== -->
    <div class="tk-card md:p-7 space-y-5">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-[#F0EBFA]">
            <div class="flex items-center gap-3">
                <div class="flex items-center gap-1.5">
                    <button type="button" @click="prevMonth()" class="tk-btn soft sm px-3" title="الشهر السابق">
                        <i class="fa-solid fa-chevron-right text-xs"></i>
                    </button>
                    <button type="button" @click="goToToday()" class="tk-btn sun sm">
                        اليوم
                    </button>
                    <button type="button" @click="nextMonth()" class="tk-btn soft sm px-3" title="الشهر القادم">
                        <i class="fa-solid fa-chevron-left text-xs"></i>
                    </button>
                </div>

                <h3 class="text-xl font-extrabold text-[#221A45] flex items-center gap-2">
                    <span x-text="monthNames[currentMonth]"></span>
                    <span class="font-mono text-[#6C43E0]" x-text="currentYear"></span>
                </h3>
            </div>

            <!-- أزرار التبديل والفلاتر -->
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative w-48">
                    <input type="text" x-model="searchQuery" placeholder="بحث بالطفل أو الأخصائي..." class="tk-field w-full pl-8 pr-3.5 text-xs rounded-full">
                    <i class="fa-solid fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-[#55507A] text-xs"></i>
                </div>

                <select x-model="filterSpecialist" class="tk-field text-xs font-bold rounded-full">
                    <option value="all">كل الأخصائيين</option>
                    @foreach($specialists as $sp)
                    <option value="{{ $sp->name }}">{{ $sp->name }}</option>
                    @endforeach
                </select>

                <div class="flex items-center gap-1.5">
                    <button type="button" @click="viewMode = 'calendar'" :class="viewMode === 'calendar' ? '' : 'soft'" class="tk-btn sm">
                        <i class="fa-solid fa-table-cells text-xs"></i>
                        <span>الكالندر</span>
                    </button>
                    <button type="button" @click="viewMode = 'list'" :class="viewMode === 'list' ? '' : 'soft'" class="tk-btn sm">
                        <i class="fa-solid fa-list-ul text-xs"></i>
                        <span>القائمة</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ==================== شبكة الكالندر الشهري العام (Month Grid) ==================== -->
        <div x-show="viewMode === 'calendar'" class="overflow-x-auto">
            <div class="min-w-[680px] space-y-2">
                <div class="grid grid-cols-7 gap-2 text-center text-[13.5px] font-bold">
                    <template x-for="day in dayNames" :key="day">
                        <div x-text="day" class="bg-[#EEE8FF] text-[#3C1F94] rounded-xl py-1.5"></div>
                    </template>
                </div>

                <div class="grid grid-cols-7 gap-2">
                    <template x-for="blank in blankDays" :key="'blank-'+blank">
                        <div class="min-h-[108px] sm:min-h-[124px] p-2 bg-[#FFF6EA]/50 rounded-[18px] border-2 border-[#EEE8FF]/50 opacity-50"></div>
                    </template>

                    <template x-for="day in daysInMonth" :key="'day-'+day">
                        <div @click="handleDayClick(day)"
                             :class="{
                                'bg-[#FFF0C9] border-[#E8A317]': isToday(day),
                                'bg-white border-[#EEE8FF] opacity-65 hover:opacity-100': isPast(day) && !isToday(day),
                                'bg-white border-[#EEE8FF] hover:border-[#6C43E0]': !isToday(day) && !isPast(day)
                             }"
                             class="min-h-[108px] sm:min-h-[124px] p-2 rounded-[18px] border-2 transition flex flex-col justify-between group cursor-pointer">

                            <div class="flex items-center justify-between">
                                <span :class="isToday(day) ? 'bg-[#6C43E0] text-white font-extrabold' : (isPast(day) ? 'text-[#55507A]/70 font-bold' : 'text-[#221A45] font-extrabold')"
                                      class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-mono"
                                      x-text="day"></span>

                                <button type="button" x-show="!isPast(day)" @click.stop="openAddModalForDay(day)" class="opacity-0 group-hover:opacity-100 w-6 h-6 rounded-full bg-[#EEE8FF] text-[#3C1F94] hover:bg-[#6C43E0] hover:text-white transition flex items-center justify-center text-[10px]" title="إضافة موعد">
                                    <i class="fa-solid fa-plus"></i>
                                </button>
                            </div>

                            <div class="space-y-1 my-1 overflow-y-auto max-h-[82px]">
                                <template x-for="sess in getSessionsForDay(day)" :key="sess.id">
                                    <div @click.stop="openSessionDetail(sess)"
                                         :class="{
                                            'bg-[#FFE9B0] text-[#4A3000] line-through opacity-90': sess.status === 'cancelled',
                                            'bg-[#FDE68A] text-[#78350F]': sess.status === 'rescheduled',
                                            'bg-[#D5F7EA] text-[#075A41]': sess.attendance_status === 'attended' && sess.status !== 'cancelled' && sess.status !== 'rescheduled',
                                            'bg-[#FFE0DC] text-[#8F1F14]': sess.attendance_status === 'absent' && sess.status !== 'cancelled' && sess.status !== 'rescheduled',
                                            'bg-[#CCFBF1] text-[#0F766E]': sess.attendance_status === 'pending' && sess.is_paid && sess.status === 'scheduled',
                                            'bg-[#EEE8FF] text-[#3C1F94]': sess.attendance_status === 'pending' && !sess.is_paid && sess.status === 'scheduled'
                                         }"
                                         class="px-2 py-1 rounded-full text-[11px] font-bold truncate transition hover:opacity-85 flex items-center gap-1">
                                        <span class="font-mono text-[10px] shrink-0" x-text="sess.start_time.substring(0, 5)"></span>
                                        <span class="truncate" x-text="sess.status === 'cancelled' ? 'اعتذار: ' + sess.child_name : (sess.status === 'rescheduled' ? 'مؤجلة: ' + sess.child_name : sess.child_name)"></span>
                                        <i x-show="sess.is_paid && sess.attendance_status === 'pending' && sess.status === 'scheduled'" class="fa-solid fa-credit-card text-[9px] mr-auto" title="مدفوع بانتظار حضور الأخصائي"></i>
                                    </div>
                                </template>
                            </div>

                            <div class="text-[10px] font-bold text-[#6C43E0] text-left">
                                <span x-show="getSessionsForDay(day).length > 0" x-text="getSessionsForDay(day).length + ' جلسات'"></span>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- ==================== عرض القائمة العام ==================== -->
        <div x-show="viewMode === 'list'" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <template x-for="sess in filteredMonthSessions" :key="sess.id">
                    <div class="p-4 rounded-[22px] border-2 border-[#EEE8FF] bg-[#FFF6EA]/40 space-y-3 hover:border-[#6C43E0] transition">
                        <div class="flex items-center justify-between pb-2 border-b border-[#EEE8FF] text-xs">
                            <div class="flex items-center gap-2 font-bold text-[#221A45]">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#12C2A0]"></span>
                                <span x-text="sess.day_name_arabic + ' (' + sess.session_date + ')'"></span>
                            </div>
                            <span class="tk-tag font-mono text-xs" x-text="sess.formatted_time_range"></span>
                        </div>

                        <div>
                            <h5 class="font-extrabold text-[15px] text-[#221A45]" x-text="sess.child_name"></h5>
                            <p class="text-[12px] text-[#55507A] font-medium mt-0.5" x-text="'الأخصائي: ' + sess.specialist_name + ' • ' + sess.room_name"></p>
                        </div>

                        <div class="pt-2 border-t border-[#EEE8FF] flex items-center justify-between text-xs font-bold">
                            <a :href="sess.whatsapp_reminder_url" target="_blank" class="text-[#075A41] hover:underline flex items-center gap-1">
                                <i class="fa-brands fa-whatsapp"></i>
                                <span>تذكير واتساب</span>
                            </a>

                            <button type="button" @click="openSessionDetail(sess)" class="text-[#5B34C9] hover:underline">
                                تفاصيل الجلسة &larr;
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <div x-show="filteredMonthSessions.length === 0" class="p-12 text-center text-[#55507A] text-sm font-bold">
                لا توجد جلسات مسجلة في هذا الشهر.
            </div>
        </div>

    </div>

    <!-- ==================== مودال تفاصيل الجلسة ==================== -->
    <div x-show="detailModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-[#221A45]/55 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-[28px] max-w-lg w-full overflow-hidden shadow-2xl" @click.away="detailModalOpen = false">
            <template x-if="selectedSession">
                <div>
                    <div class="tk-modal-head">
                        <div>
                            <h3 class="font-extrabold text-lg text-white m-0" x-text="selectedSession.status === 'cancelled' ? 'اعتذار: ' + selectedSession.child_name : 'جلسة: ' + selectedSession.child_name"></h3>
                            <p class="text-xs text-[#F0EBFF] font-mono font-bold mt-0.5" x-text="selectedSession.session_date + ' | ' + selectedSession.formatted_time_range"></p>
                        </div>
                        <div class="flex items-center gap-2" x-show="!isSessionPast(selectedSession)">
                            <button type="button" @click="openEditModal(selectedSession)" class="tk-btn sun sm px-3" title="تعديل الموعد">
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            <form :action="'/schedules/' + selectedSession.id" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا الموعد لإتاحة المكان لطفل آخر؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="tk-btn red sm px-3" title="حذف الموعد">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </form>
                            <button type="button" @click="detailModalOpen = false" class="tk-btn white sm">إغلاق</button>
                        </div>
                        <div class="flex items-center gap-2" x-show="isSessionPast(selectedSession)">
                            <span class="tk-tag text-xs">جلسة ماضية</span>
                            <button type="button" @click="detailModalOpen = false" class="tk-btn white sm">إغلاق</button>
                        </div>
                    </div>

                    <div class="p-6 space-y-5">
                        <div class="p-4 rounded-2xl bg-[#FFF6EA] border-2 border-[#EEE8FF] space-y-2 text-xs">
                            <p class="text-[#221A45] font-bold flex items-center gap-2">
                                <i class="fa-solid fa-stethoscope text-[#6C43E0]"></i>
                                <span x-text="'نوع الجلسة: ' + selectedSession.session_title"></span>
                            </p>
                            <p class="text-[#55507A] font-medium flex items-center gap-2">
                                <i class="fa-solid fa-user-doctor text-[#3C1F94]"></i>
                                <span x-text="'الأخصائي المعالج: ' + selectedSession.specialist_name"></span>
                            </p>
                            <p class="text-[#55507A] font-medium flex items-center gap-2">
                                <i class="fa-solid fa-door-open text-[#12C2A0]"></i>
                                <span x-text="'القاعة / الغرفة: ' + selectedSession.room_name"></span>
                            </p>
                        </div>

                    <div class="pt-2 space-y-3" x-show="selectedSession.status !== 'cancelled'">
                        <!-- إذا كانت الجلسة مؤجلة مع حفظ الرصيد -->
                        <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 font-bold text-xs flex items-center gap-2" x-show="selectedSession.status === 'rescheduled'">
                            <i class="fa-solid fa-piggy-bank text-amber-600 text-base"></i>
                            <span>تم إخلاء هذا الموعد وحفظ المبلغ المدفوع كرصيد مسبق للطفل ليوم آخر.</span>
                        </div>

                        <!-- حالة الجلسة قيد الانتظار (اليوم أو قادمة) -->
                        <div class="flex flex-col gap-3" x-show="selectedSession.status === 'scheduled' && selectedSession.attendance_status === 'pending' && !isSessionPast(selectedSession)">

                            <!-- 1) إذا تم الدفع بالفعل — بانتظار تسجيل الحضور من الأخصائي + خيارات الطوارئ (تأجيل برصيد / استرداد) -->
                            <template x-if="selectedSession.is_paid">
                                <div class="space-y-3">
                                    <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs font-bold flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                                            <div>
                                                <div x-text="'تم تسجيل الدفع (فاتورة #' + (selectedSession.invoice_number || selectedSession.invoice_id) + ')'"></div>
                                                <div class="text-[11px] font-semibold text-emerald-700 mt-0.5">بانتظار تسجيل الحضور الفعلي من بوابة الأخصائي عند بدء الجلسة</div>
                                            </div>
                                        </div>
                                        <a :href="'/finances/' + selectedSession.invoice_id" target="_blank" class="px-2.5 py-1.5 rounded-xl bg-white border border-emerald-200 text-emerald-700 hover:bg-emerald-100 text-[11px] shrink-0">
                                            الفاتورة
                                        </a>
                                    </div>

                                    <!-- أزرار إدارة الظروف الطارئة (تأجيل برصيد / استرداد) -->
                                    <div class="grid grid-cols-2 gap-2">
                                        <button type="button" @click="postponeMode = !postponeMode; refundMode = false; preparePostponeForm()"
                                                :class="postponeMode ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border-indigo-200'"
                                                class="py-2.5 px-3 rounded-2xl border font-bold text-xs transition flex items-center justify-center gap-1.5">
                                            <i class="fa-solid fa-calendar-days"></i>
                                            <span>تأجيل وحفظ الرصيد</span>
                                        </button>

                                        <button type="button" @click="refundMode = !refundMode; postponeMode = false; prepareRefundForm()"
                                                :class="refundMode ? 'bg-rose-600 text-white border-rose-600' : 'bg-rose-50 text-rose-700 hover:bg-rose-100 border-rose-200'"
                                                class="py-2.5 px-3 rounded-2xl border font-bold text-xs transition flex items-center justify-center gap-1.5">
                                            <i class="fa-solid fa-rotate-left"></i>
                                            <span>استرداد المبلغ</span>
                                        </button>
                                    </div>

                                    <!-- نموذج التأجيل وحفظ الرصيد -->
                                    <div x-show="postponeMode" class="p-4 rounded-2xl border border-indigo-200 bg-indigo-50/40 space-y-3 text-xs">
                                        <div class="flex items-center justify-between">
                                            <h4 class="font-extrabold text-indigo-900 flex items-center gap-1.5">
                                                <i class="fa-solid fa-calendar-check"></i> تأجيل الجلسة مع حفظ المبلغ المدفوع
                                            </h4>
                                            <button type="button" @click="postponeMode = false" class="text-slate-400 hover:text-rose-500"><i class="fa-solid fa-xmark"></i></button>
                                        </div>

                                        <form :action="'/schedules/' + selectedSession.id + '/postpone-credit'" method="POST" class="space-y-3">
                                            @csrf
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                <label class="cursor-pointer">
                                                    <input type="radio" name="mode" value="keep_open_credit" x-model="postponeOption" class="peer hidden">
                                                    <div class="p-2.5 rounded-xl border border-slate-200 bg-white peer-checked:border-indigo-600 peer-checked:bg-indigo-50 transition">
                                                        <div class="font-extrabold text-slate-800">حفظ كرصيد مفتوح</div>
                                                        <div class="text-[10px] text-slate-500 mt-0.5">إخلاء موعد اليوم وبقاء الجلسة في رصيد الطفل لأي يوم آخر</div>
                                                    </div>
                                                </label>
                                                <label class="cursor-pointer">
                                                    <input type="radio" name="mode" value="reschedule_now" x-model="postponeOption" class="peer hidden">
                                                    <div class="p-2.5 rounded-xl border border-slate-200 bg-white peer-checked:border-indigo-600 peer-checked:bg-indigo-50 transition">
                                                        <div class="font-extrabold text-slate-800">نقل لموعد جديد الآن</div>
                                                        <div class="text-[10px] text-slate-500 mt-0.5">تحديد يوم وساعة جديدة مباشرة مع الاحتفاظ بالدفع</div>
                                                    </div>
                                                </label>
                                            </div>

                                            <div x-show="postponeOption === 'reschedule_now'" class="grid grid-cols-2 gap-2.5 pt-1">
                                                <div class="col-span-2">
                                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">التاريخ الجديد <span class="text-rose-500">*</span></label>
                                                    <input type="date" name="new_date" x-model="postponeDate" :required="postponeOption === 'reschedule_now'" class="w-full p-2 bg-white border border-slate-200 rounded-xl text-xs font-bold">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">وقت البدء</label>
                                                    <input type="time" name="new_start_time" x-model="postponeStartTime" class="w-full p-2 bg-white border border-slate-200 rounded-xl text-xs font-mono font-bold">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">وقت الانتهاء</label>
                                                    <input type="time" name="new_end_time" x-model="postponeEndTime" class="w-full p-2 bg-white border border-slate-200 rounded-xl text-xs font-mono font-bold">
                                                </div>
                                            </div>

                                            <div>
                                                <label class="block text-[11px] font-bold text-slate-700 mb-1">سبب التأجيل / الملاحظة</label>
                                                <input type="text" name="reason" x-model="postponeReason" placeholder="مثال: ظرف طارئ لولي الأمر وسيحضر الأسبوع القادم" class="w-full p-2 bg-white border border-slate-200 rounded-xl text-xs">
                                            </div>

                                            <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 text-white font-black text-xs hover:bg-indigo-700 transition flex items-center justify-center gap-1.5">
                                                <i class="fa-solid fa-check"></i>
                                                <span x-text="postponeOption === 'keep_open_credit' ? 'تأكيد إخلاء الموعد وحفظ الرصيد' : 'تأكيد نقل الموعد وحفظ الدفع'"></span>
                                            </button>
                                        </form>
                                    </div>

                                    <!-- نموذج الاسترداد المالي (Refund) -->
                                    <div x-show="refundMode" class="p-4 rounded-2xl border border-rose-200 bg-rose-50/50 space-y-3 text-xs">
                                        <div class="flex items-center justify-between">
                                            <h4 class="font-extrabold text-rose-900 flex items-center gap-1.5">
                                                <i class="fa-solid fa-money-bill-transfer"></i> استرداد المبلغ لولي الأمر وإلغاء الجلسة
                                            </h4>
                                            <button type="button" @click="refundMode = false" class="text-slate-400 hover:text-rose-600"><i class="fa-solid fa-xmark"></i></button>
                                        </div>

                                        <form :action="'/finances/' + selectedSession.invoice_id + '/refund'" method="POST" class="space-y-3" onsubmit="return confirm('تأكيد استرداد المبلغ وإلغاء هذه الجلسة؟ سيتم توثيق العملية في الفاتورة وسجل الأنشطة وإشعار الأخصائي وولي الأمر.')">
                                            @csrf
                                            <input type="hidden" name="schedule_id" :value="selectedSession.id">
                                            <input type="hidden" name="cancel_sessions" value="1">
                                            <div class="grid grid-cols-2 gap-2.5">
                                                <div>
                                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">المبلغ المسترد <span class="text-rose-500">*</span></label>
                                                    <input type="number" step="0.01" min="0.01" :max="selectedSession.invoice_paid_amount" name="refund_amount" x-model.number="refundAmount" required class="w-full p-2 bg-white border border-rose-200 rounded-xl text-xs font-black text-rose-700">
                                                </div>
                                                <div>
                                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">المدفوع بالفاتورة</label>
                                                    <div class="p-2 bg-white/70 border border-slate-200 rounded-xl text-xs font-extrabold text-slate-700" x-text="(selectedSession.invoice_paid_amount || 0) + ' ج.م'"></div>
                                                </div>
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-bold text-slate-700 mb-1">سبب الاسترداد (إلزامي للتوثيق) <span class="text-rose-500">*</span></label>
                                                <input type="text" name="refund_reason" x-model="refundReason" required minlength="3" placeholder="مثال: تعذر حضور الطفل لظرف طارئ وطلب ولي الأمر استرداد المبلغ" class="w-full p-2 bg-white border border-rose-200 rounded-xl text-xs">
                                            </div>
                                            <button type="submit" class="w-full py-2.5 rounded-xl bg-rose-600 text-white font-black text-xs hover:bg-rose-700 transition flex items-center justify-center gap-1.5">
                                                <i class="fa-solid fa-rotate-left"></i>
                                                <span>تأكيد الاسترداد وإلغاء الجلسة</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </template>

                            <!-- 2) إذا لم يتم تسجيل الدفع بعد -->
                            <template x-if="!selectedSession.is_paid">
                                <div class="space-y-2">
                                    <div class="flex items-center gap-2" x-show="!paymentMode">
                                        <!-- ربط رصيد مدفوع مسبقاً -->
                                        <template x-if="hasPrepaid && !isCheckingPrepaid">
                                            <form :action="'/schedule/' + selectedSession.id + '/attend-pay'" method="POST" class="flex-1">
                                                @csrf
                                                <input type="hidden" name="invoice_id" :value="prepaidInfo.invoice_id">
                                                <input type="hidden" name="session_price" value="0">
                                                <input type="hidden" name="sessions_count" value="1">
                                                <input type="hidden" name="paid_amount" value="0">
                                                <input type="hidden" name="payment_method" value="cash">
                                                <button type="submit" class="w-full py-2.5 px-3 rounded-2xl bg-emerald-600 text-white font-bold text-xs shadow-xs hover:bg-emerald-700 transition flex items-center justify-center gap-1.5" title="ربط الجلسة برصيد الطفل المدفوع مسبقاً (يُخصم عند حضور الأخصائي)">
                                                    <i class="fa-solid fa-link"></i>
                                                    <span>ربط بالرصيد المدفوع مسبقاً</span>
                                                </button>
                                            </form>
                                        </template>

                                        <!-- تسجيل الدفع فقط (بدون تسجيل حضور) -->
                                        <template x-if="!hasPrepaid && !isCheckingPrepaid">
                                            <button type="button" @click="paymentMode = true" class="flex-1 py-2.5 px-3 rounded-2xl bg-teal-600 text-white font-bold text-xs shadow-xs hover:bg-teal-700 transition flex items-center justify-center gap-1.5">
                                                <i class="fa-solid fa-money-bill-wave"></i>
                                                <span>تسجيل الدفع / فاتورة</span>
                                            </button>
                                        </template>

                                        <!-- Loading state -->
                                        <template x-if="isCheckingPrepaid">
                                            <button type="button" disabled class="flex-1 py-2.5 px-3 rounded-2xl bg-slate-400 text-white font-bold text-xs shadow-xs flex items-center justify-center gap-1.5 opacity-70">
                                                <i class="fa-solid fa-spinner fa-spin"></i>
                                                <span>جاري فحص الرصيد...</span>
                                            </button>
                                        </template>

                                        <!-- Absent Button (Today only) -->
                                        <form x-show="isSessionToday(selectedSession)" :action="'/schedules/' + selectedSession.id + '/attendance'" method="POST" class="shrink-0">
                                            @csrf
                                            <input type="hidden" name="attendance_status" value="absent">
                                            <button type="submit" class="py-2.5 px-4 rounded-2xl bg-rose-50 text-rose-700 hover:bg-rose-600 hover:text-white border border-rose-200 font-bold text-xs transition flex items-center justify-center gap-1.5">
                                                <i class="fa-solid fa-xmark"></i>
                                                <span>غياب</span>
                                            </button>
                                        </form>

                                        <!-- WhatsApp Button -->
                                        <a :href="selectedSession.whatsapp_reminder_url" target="_blank" class="p-2.5 rounded-2xl bg-emerald-50 text-emerald-700 hover:bg-emerald-600 hover:text-white border border-emerald-200 transition" title="إرسال تذكير واتساب">
                                            <i class="fa-brands fa-whatsapp text-lg"></i>
                                        </a>
                                    </div>

                                    <!-- Prepaid Info Note -->
                                    <p x-show="hasPrepaid && !paymentMode" class="text-[11px] text-teal-700 font-bold text-center bg-teal-50 py-1.5 px-2 rounded-xl border border-teal-100">
                                        <i class="fa-solid fa-circle-info"></i> هذا الطفل لديه <span x-text="prepaidInfo.remaining_sessions"></span> جلسة متاحة في رصيده المدفوع (فاتورة <span x-text="prepaidInfo.invoice_date"></span>). الحضور يُسجّل من بوابة الأخصائي.
                                    </p>

                                    <p x-show="!hasPrepaid && !paymentMode && !isCheckingPrepaid" class="text-[10.5px] text-slate-500 font-semibold text-center">
                                        <i class="fa-solid fa-shield-halved text-teal-600"></i> تسجيل الدفع هنا لا يُسجّل الحضور — الأخصائي هو من يُسجّل الحضور عند بدء الجلسة.
                                    </p>
                                </div>
                            </template>

                            <!-- Payment Form Modal Content -->
                            <div x-show="paymentMode" class="mt-2 p-4 rounded-2xl border border-teal-200 bg-teal-50/40 animate-fade-in-up">
                                <div class="flex items-center justify-between mb-3">
                                    <h4 class="font-bold text-teal-800 flex items-center gap-2"><i class="fa-solid fa-cash-register"></i> بيانات الدفع وإصدار الفاتورة</h4>
                                    <button type="button" @click="paymentMode = false" class="text-slate-400 hover:text-rose-500 transition text-xs font-bold"><i class="fa-solid fa-times"></i> إلغاء</button>
                                </div>
                                
                                <form :action="'/schedule/' + selectedSession.id + '/attend-pay'" method="POST" class="space-y-4">
                                    @csrf
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 mb-1">سعر الجلسة الواحدة</label>
                                            <input type="number" name="session_price" x-model.number="sessionPrice" required class="w-full p-2 bg-white border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 outline-none transition">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 mb-1">عدد الجلسات المدفوعة</label>
                                            <input type="number" name="sessions_count" x-model.number="sessionsCount" required min="1" class="w-full p-2 bg-white border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 outline-none transition" title="اكتب 4 لدفع 4 جلسات مقدمة مثلاً">
                                        </div>
                                    </div>

                                    <div class="p-3 bg-slate-100 rounded-xl flex items-center justify-between">
                                        <span class="text-[11px] font-bold text-slate-600">الإجمالي المطلوب:</span>
                                        <span class="font-black text-lg text-slate-800"><span x-text="calculateTotal()"></span> ج.م</span>
                                    </div>

                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 mb-1">المبلغ المدفوع الآن</label>
                                            <input type="number" name="paid_amount" x-model.number="paidAmount" required min="0" class="w-full p-2 bg-white border border-teal-200 rounded-xl text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 outline-none transition text-teal-700 font-bold">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 mb-1">الباقي (دين)</label>
                                            <div class="w-full p-2 bg-slate-50 border border-slate-100 rounded-xl text-sm text-rose-600 font-bold" x-text="calculateRemaining() + ' ج.م'"></div>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">طريقة الدفع</label>
                                        <div class="flex gap-2">
                                            <label class="flex-1 cursor-pointer">
                                                <input type="radio" name="payment_method" value="cash" x-model="paymentMethod" class="peer hidden">
                                                <div class="py-2 text-center rounded-xl border border-slate-200 bg-white text-xs font-bold peer-checked:border-teal-500 peer-checked:bg-teal-50 peer-checked:text-teal-700 transition">
                                                    <i class="fa-solid fa-money-bill"></i> كاش
                                                </div>
                                            </label>
                                            <label class="flex-1 cursor-pointer">
                                                <input type="radio" name="payment_method" value="visa" x-model="paymentMethod" class="peer hidden">
                                                <div class="py-2 text-center rounded-xl border border-slate-200 bg-white text-xs font-bold peer-checked:border-teal-500 peer-checked:bg-teal-50 peer-checked:text-teal-700 transition">
                                                    <i class="fa-solid fa-credit-card"></i> فيزا
                                                </div>
                                            </label>
                                            <label class="flex-1 cursor-pointer">
                                                <input type="radio" name="payment_method" value="transfer" x-model="paymentMethod" class="peer hidden">
                                                <div class="py-2 text-center rounded-xl border border-slate-200 bg-white text-xs font-bold peer-checked:border-teal-500 peer-checked:bg-teal-50 peer-checked:text-teal-700 transition">
                                                    <i class="fa-solid fa-building-columns"></i> تحويل
                                                </div>
                                            </label>
                                        </div>
                                    </div>

                                    <button type="submit" class="w-full py-3 mt-2 bg-teal-600 text-white rounded-xl font-black text-sm shadow-lg shadow-teal-500/30 hover:bg-teal-700 hover:shadow-teal-500/40 transition flex items-center justify-center gap-2">
                                        <i class="fa-solid fa-receipt"></i>
                                        <span>تأكيد الدفع وإصدار الفاتورة</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                        
                        <div class="flex items-center gap-2" x-show="selectedSession.status === 'scheduled' && selectedSession.attendance_status === 'pending' && isSessionPast(selectedSession)">
                            <div class="flex-1 py-2.5 px-3 rounded-2xl bg-slate-100 border border-slate-200 text-slate-500 font-bold text-xs flex items-center justify-center gap-2">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                                <span>انتهى وقت الجلسة دون تسجيل حضور</span>
                            </div>
                        </div>

                        <!-- If attended -->
                        <div class="flex items-center gap-2" x-show="selectedSession.attendance_status === 'attended' && selectedSession.status !== 'rescheduled'">
                            <div class="flex-1 py-2.5 px-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold text-xs flex items-center justify-center gap-2">
                                <i class="fa-solid fa-check-circle"></i>
                                <span>تم تسجيل الحضور بواسطة الأخصائي</span>
                            </div>
                            <a :href="selectedSession.whatsapp_reminder_url" target="_blank" class="p-2.5 rounded-2xl bg-emerald-50 text-emerald-700 hover:bg-emerald-600 hover:text-white border border-emerald-200 transition" title="إرسال تذكير واتساب" x-show="!isSessionPast(selectedSession)">
                                <i class="fa-brands fa-whatsapp text-lg"></i>
                            </a>
                        </div>

                        <!-- If absent -->
                        <div class="flex items-center gap-2" x-show="selectedSession.attendance_status === 'absent' && selectedSession.status !== 'rescheduled'">
                            <div class="flex-1 py-2.5 px-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 font-bold text-xs flex items-center justify-center gap-2">
                                <i class="fa-solid fa-times-circle"></i>
                                <span>تم تسجيل الغياب</span>
                            </div>
                            <a :href="selectedSession.whatsapp_reminder_url" target="_blank" class="p-2.5 rounded-2xl bg-emerald-50 text-emerald-700 hover:bg-emerald-600 hover:text-white border border-emerald-200 transition" title="إرسال تذكير واتساب" x-show="!isSessionPast(selectedSession)">
                                <i class="fa-brands fa-whatsapp text-lg"></i>
                            </a>
                        </div>
                    </div>

                    <div class="text-center pt-2 border-t border-[#F0EBFA]" x-show="!isSessionPast(selectedSession)">
                        <form :action="'/schedules/' + selectedSession.id" method="POST" onsubmit="return confirm('هل أنت متأكد من رغبتك في حذف هذا الموعد من الجدول؟')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-[#8F1F14] hover:underline text-xs font-bold">
                                <i class="fa-regular fa-trash-can ml-1"></i> حذف هذا الموعد
                            </button>
                        </form>
                    </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- ==================== مودال جدولة موعد جلسة جديدة ==================== -->
    <div x-show="addModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-[#221A45]/55 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-[28px] max-w-xl w-full overflow-hidden shadow-2xl" @click.away="addModalOpen = false">

            <div class="tk-modal-head">
                <div>
                    <h3 class="font-extrabold text-lg text-white m-0" x-text="isReplaceSpecialistMode ? 'استبدال الأخصائي المعالج' : (isEditMode ? 'تعديل موعد الجلسة' : 'حجز موعد جلسة')"></h3>
                    <p class="text-xs text-[#F0EBFF] font-semibold mt-0.5" x-text="isReplaceSpecialistMode ? 'تغيير الأخصائي المعتذر بأخصائي آخر مع الاحتفاظ بنفس الموعد.' : 'تحديد الطفل، الأخصائي، التاريخ، والوقت والقاعة'"></p>
                </div>

                <button type="button" @click="addModalOpen = false" class="tk-btn white sm">إغلاق</button>
            </div>

            <form :action="isEditMode ? '/schedules/' + editSessionId : '{{ route('schedules.store') }}'" method="POST" class="p-6 space-y-4 text-xs font-medium"><template x-if="isEditMode"><input type="hidden" name="_method" value="PUT"></template>
                @csrf
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2" x-show="!isReplaceSpecialistMode">
                        <label class="block font-bold text-slate-700 mb-1.5">اختر الطفل <span class="text-rose-500">*</span></label>
                        <select name="child_id" x-model="childId" x-init="let ts = new TomSelect($el, {create: false, onChange: (val) => childId = val}); $watch('childId', val => ts.setValue(val));" :required="!isReplaceSpecialistMode" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:bg-white font-bold" dir="rtl">
                            <option value="">-- اختر الطفل من القائمة --</option>
                            @foreach($children as $ch)
                            <option value="{{ $ch->id }}">{{ $ch->name }} (كود: {{ $ch->code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1.5">الأخصائي المعالج <span class="text-rose-500">*</span></label>
                        <select name="specialist_name" x-model="specialistName" x-init="tsSpecialist = new TomSelect($el, {create: false, onChange: (val) => specialistName = val}); $watch('specialistName', val => tsSpecialist.setValue(val));" required class="w-full p-3 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:bg-white font-bold" dir="rtl">
                            <option value="">-- اختر الأخصائي --</option>
                            @foreach($specialists as $sp)
                            <option value="{{ $sp->name }}">{{ $sp->name }} ({{ $sp->specialization }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="!isReplaceSpecialistMode">
                        <label class="block font-bold text-slate-700 mb-1.5">نوع وعنوان الجلسة <span class="text-rose-500">*</span></label>
                        <select name="session_title" x-model="sessionTitle" x-init="let ts = new TomSelect($el, {create: true, onChange: (val) => sessionTitle = val}); $watch('sessionTitle', val => ts.setValue(val));" :required="!isReplaceSpecialistMode" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:bg-white font-bold" dir="rtl">
                            <option value="">-- اختر عنوان الجلسة --</option>
                            @foreach($sessionTypes as $st)
                            <option value="{{ $st }}">{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="!isReplaceSpecialistMode">
                        <label class="block font-bold text-slate-700 mb-1.5">تاريخ الجلسة <span class="text-rose-500">*</span></label>
                        <input type="date" name="session_date" x-model="sessionDate" :required="!isReplaceSpecialistMode" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:bg-white font-bold">
                    </div>

                    <div x-show="!isReplaceSpecialistMode">
                        <label class="block font-bold text-slate-700 mb-1.5">القاعة / الغرفة <span class="text-rose-500">*</span></label>
                        <select name="room_name" x-model="roomName" x-init="let ts = new TomSelect($el, {create: true, onChange: (val) => roomName = val}); $watch('roomName', val => ts.setValue(val));" :required="!isReplaceSpecialistMode" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:bg-white font-bold" dir="rtl">
                            <option value="">-- اختر القاعة --</option>
                            @foreach($rooms as $rm)
                            <option value="{{ $rm }}">{{ $rm }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="!isReplaceSpecialistMode">
                        <label class="block font-bold text-slate-700 mb-1.5">وقت بدء الجلسة <span class="text-rose-500">*</span></label>
                        <input type="time" name="start_time" x-model="startTime" :required="!isReplaceSpecialistMode" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:bg-white font-bold font-mono">
                    </div>

                    <div x-show="!isReplaceSpecialistMode">
                        <label class="block font-bold text-slate-700 mb-1.5">وقت انتهاء الجلسة</label>
                        <input type="time" name="end_time" x-model="endTime" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:bg-white font-bold font-mono">
                    </div>

                    <div class="sm:col-span-2 p-4 rounded-2xl bg-slate-50 border border-slate-200 flex flex-col gap-3" x-show="!isReplaceSpecialistMode && !isEditMode">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="font-bold text-slate-800 block">تكرار الموعد (Recurring Weekly)</span>
                                <span class="text-[11px] text-slate-400">سيتم إنشاء نفس الموعد تلقائياً للأسابيع القادمة</span>
                            </div>
                            <input type="checkbox" name="is_recurring" value="1" x-model="isRecurring" class="w-5 h-5 rounded accent-teal-600">
                        </div>
                        
                        <!-- Select number of weeks to repeat -->
                        <div x-show="isRecurring" class="pt-3 border-t border-slate-200 flex items-center justify-between gap-4" x-cloak>
                            <label class="font-bold text-slate-700 text-xs">تكرار لمدة:</label>
                            <select name="recurring_weeks" class="p-2 border border-slate-200 rounded-xl outline-none focus:ring-2 focus:ring-teal-500/20 w-48 font-bold text-slate-800 bg-white">
                                <option value="1">أسبوع إضافي (جلسة)</option>
                                <option value="2">أسبوعين (جلستين)</option>
                                <option value="3">3 أسابيع (3 جلسات)</option>
                                <option value="4" selected>4 أسابيع (شهر)</option>
                                <option value="8">8 أسابيع (شهرين)</option>
                                <option value="12">12 أسبوع (3 شهور)</option>
                            </select>
                        </div>
                    </div>

                    <div class="sm:col-span-2" x-show="!isReplaceSpecialistMode">
                        <label class="block font-bold text-slate-700 mb-1.5">ملاحظات إضافية للجلسة (اختياري):</label>
                        <textarea name="notes" x-model="notes" rows="2" placeholder="اكتب أي تعليمات للأهل أو تجهيزات للقاعة..." class="w-full p-3 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:bg-white leading-relaxed"></textarea>
                    </div>
                </div>

                <div class="pt-4 border-t border-[#F0EBFA] flex items-center justify-end gap-3">
                    <button type="button" @click="addModalOpen = false; isReplaceSpecialistMode = false;" class="tk-btn soft sm">
                        إلغاء
                    </button>
                    <button type="submit" class="tk-btn">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span x-text="isReplaceSpecialistMode ? 'تأكيد استبدال الأخصائي' : 'حفظ الموعد'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <!-- نافذة عرض جميع جلسات اليوم -->
    <div x-show="dayModalOpen" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-[#221A45]/55 backdrop-blur-sm p-4">
        <div @click.away="dayModalOpen = false" class="bg-white rounded-[28px] w-full max-w-2xl shadow-2xl overflow-hidden flex flex-col max-h-[85vh]">

            <div class="tk-modal-head shrink-0">
                <div>
                    <h3 class="font-extrabold text-lg text-white m-0">جلسات يوم <span x-text="selectedDayStr"></span></h3>
                    <p class="text-xs text-[#F0EBFF] font-semibold mt-0.5">
                        يوجد <span class="font-bold text-[#FFD166]" x-text="daySessions.length"></span> جلسات مجدولة في هذا اليوم.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="dayModalOpen = false; openAddModal(selectedDayStr)" class="tk-btn sun sm">
                        <i class="fa-solid fa-plus"></i> إضافة جلسة
                    </button>
                    <button type="button" @click="dayModalOpen = false" class="tk-btn white sm">إغلاق</button>
                </div>
            </div>
            
            <div class="p-6 overflow-y-auto space-y-3 bg-slate-50/50 flex-1">
                <template x-for="sess in daySessions" :key="sess.id">
                    <div @click="dayModalOpen = false; openSessionDetail(sess)" 
                         class="p-4 bg-white border border-slate-200 rounded-2xl shadow-sm hover:border-teal-400 hover:shadow-md transition cursor-pointer flex flex-col sm:flex-row sm:items-center justify-between gap-4 group">
                        
                        <div class="flex items-center gap-4">
                            <div :class="{
                                'bg-orange-100 text-orange-700': sess.status === 'cancelled',
                                'bg-emerald-100 text-emerald-700': sess.attendance_status === 'attended' && sess.status !== 'cancelled',
                                'bg-rose-100 text-rose-700': sess.attendance_status === 'absent' && sess.status !== 'cancelled',
                                'bg-blue-100 text-blue-700': sess.attendance_status === 'pending' && sess.status !== 'cancelled'
                            }" class="w-14 h-14 rounded-2xl flex flex-col items-center justify-center shrink-0 shadow-sm border border-white/50">
                                <span class="font-mono font-black text-sm" x-text="sess.start_time.substring(0, 5)"></span>
                                <span class="text-[9px] font-bold opacity-80" x-text="sess.end_time ? sess.end_time.substring(0, 5) : ''"></span>
                            </div>
                            
                            <div>
                                <h4 class="font-black text-sm text-slate-800" x-text="sess.child_name"></h4>
                                <div class="text-xs text-slate-500 font-semibold mt-1 flex items-center gap-3">
                                    <span class="flex items-center gap-1"><i class="fa-solid fa-user-doctor text-slate-400"></i> <span x-text="sess.specialist_name"></span></span>
                                    <span class="flex items-center gap-1"><i class="fa-solid fa-door-open text-slate-400"></i> <span x-text="sess.room_name"></span></span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 shrink-0">
                            <span x-show="sess.status === 'cancelled'" class="px-2.5 py-1 rounded-lg bg-orange-50 text-orange-700 border border-orange-100 text-[10px] font-black">
                                <i class="fa-solid fa-ban ml-0.5"></i> ملغاة / اعتذار
                            </span>
                            <span x-show="sess.status === 'rescheduled'" class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-black">
                                <i class="fa-solid fa-piggy-bank ml-0.5"></i> مؤجلة (رصيد محفوظ)
                            </span>
                            <span x-show="sess.attendance_status === 'attended' && sess.status !== 'cancelled' && sess.status !== 'rescheduled'" class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-100 text-[10px] font-black">
                                <i class="fa-solid fa-check ml-0.5"></i> تم الحضور
                            </span>
                            <span x-show="sess.attendance_status === 'absent' && sess.status !== 'cancelled' && sess.status !== 'rescheduled'" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 border border-rose-100 text-[10px] font-black">
                                <i class="fa-solid fa-xmark ml-0.5"></i> غياب
                            </span>
                            <span x-show="sess.attendance_status === 'pending' && sess.is_paid && sess.status === 'scheduled'" class="px-2.5 py-1 rounded-lg bg-teal-50 text-teal-700 border border-teal-200 text-[10px] font-black">
                                <i class="fa-solid fa-credit-card ml-0.5"></i> مدفوع — بانتظار الأخصائي
                            </span>
                            <span x-show="sess.attendance_status === 'pending' && !sess.is_paid && sess.status === 'scheduled'" class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 border border-blue-100 text-[10px] font-black">
                                <i class="fa-regular fa-clock ml-0.5"></i> بانتظار الدفع
                            </span>
                            
                            <div class="w-8 h-8 rounded-full bg-slate-50 text-slate-400 flex items-center justify-center group-hover:bg-teal-50 group-hover:text-teal-600 transition">
                                <i class="fa-solid fa-chevron-left text-xs"></i>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- نافذة نقل الجلسات (اعتذار أخصائي) -->
    <div x-show="transferModalOpen" style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-[#221A45]/55 backdrop-blur-sm p-4">
        <div @click.away="transferModalOpen = false" class="bg-white rounded-[28px] w-full max-w-lg shadow-2xl overflow-hidden">
            <div class="tk-modal-head">
                <div>
                    <h3 class="text-lg font-extrabold text-white m-0 flex items-center gap-2">
                        <i class="fa-solid fa-right-left"></i>
                        نقل الجلسات (تغطية غياب)
                    </h3>
                    <p class="text-xs text-[#F0EBFF] mt-0.5">نقل جميع جلسات أخصائي في يوم معين لأخصائي بديل.</p>
                </div>
                <button type="button" @click="transferModalOpen = false" class="tk-btn white sm">إغلاق</button>
            </div>
            
            <form action="{{ route('schedules.transfer') }}" method="POST" class="p-6 space-y-5">
                @csrf
                
                <div>
                    <label class="block text-xs font-black text-slate-700 mb-2">اختر اليوم <span class="text-red-500">*</span></label>
                    <input type="date" name="transfer_date" required x-model="sessionDate" class="w-full px-4 py-3 rounded-2xl bg-slate-50 border border-slate-200 text-sm focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition">
                </div>

                <div>
                    <label class="block text-xs font-black text-slate-700 mb-2">الأخصائي المعتذر (من) <span class="text-red-500">*</span></label>
                    <select name="from_specialist_id" required class="w-full px-4 py-3 rounded-2xl bg-slate-50 border border-slate-200 text-sm focus:ring-2 focus:ring-teal-500 transition">
                        <option value="" disabled selected>اختر الأخصائي الغائب...</option>
                        @foreach($specialists as $sp)
                        <option value="{{ $sp->id }}">{{ $sp->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-black text-slate-700 mb-2">الأخصائي البديل (إلى) <span class="text-red-500">*</span></label>
                    <select name="to_specialist_id" required class="w-full px-4 py-3 rounded-2xl bg-slate-50 border border-slate-200 text-sm focus:ring-2 focus:ring-teal-500 transition">
                        <option value="" disabled selected>اختر الأخصائي البديل...</option>
                        @foreach($specialists as $sp)
                        <option value="{{ $sp->id }}">{{ $sp->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button type="button" @click="transferModalOpen = false" class="px-5 py-2.5 rounded-2xl text-slate-500 font-bold hover:bg-slate-100 text-xs">
                        إلغاء
                    </button>
                    <button type="submit" class="px-8 py-3 rounded-2xl bg-amber-500 text-white font-black text-xs shadow-lg hover:bg-amber-600 transition flex items-center gap-2">
                        <i class="fa-solid fa-shuffle"></i>
                        <span>نقل الجلسات</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

@push('scripts')
<script>
function masterCalendarApp() {
    return {
        viewMode: 'calendar',
        filterSpecialist: 'all',
        searchQuery: '',
        currentYear: new Date().getFullYear(),
        currentMonth: new Date().getMonth(),
        monthNames: ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
        dayNames: ['السبت', 'الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة'],
        
        allSessions: {!! json_encode($calendarEvents) !!},

        blankDays: [],
        daysInMonth: [],
        transferModalOpen: false,
        detailModalOpen: false,
        selectedSession: null,
        dayModalOpen: false,
        daySessions: [],
        selectedDayStr: '',
        addModalOpen: false,
        isEditMode: false,
        editSessionId: null,
        childId: '',
        specialistName: '{{ $specialists->first()->name ?? '' }}',
        sessionTitle: 'جلسة تخاطب ونطق فردي',
        sessionDate: '{{ date('Y-m-d') }}',
        startTime: '10:00',
        endTime: '10:45',
        roomName: 'غرفة التخاطب 1',
        isRecurring: false,
        notes: '',

        paymentMode: false,
        postponeMode: false,
        postponeOption: 'keep_open_credit',
        postponeDate: '{{ date('Y-m-d', strtotime('+1 day')) }}',
        postponeStartTime: '10:00',
        postponeEndTime: '10:45',
        postponeReason: '',
        refundMode: false,
        refundAmount: 0,
        refundReason: '',
        hasPrepaid: false,
        prepaidInfo: null,
        isCheckingPrepaid: false,
        sessionPrice: 150,
        sessionsCount: 1,
        paidAmount: 150,
        paymentMethod: 'cash',

        isReplaceSpecialistMode: false,
        originalSpecialistName: null,
        tsSpecialist: null,
        
        init() {
            this.calculateCalendar();
            window.addEventListener('tk-live-sync', () => this.refreshLiveSessions());
            
            const urlParams = new URLSearchParams(window.location.search);
            const replaceSessionId = urlParams.get('replace_session_id');
            const editSessionId = urlParams.get('edit_session_id');
            const openTransfer = urlParams.get('open_transfer');

            if (openTransfer) {
                this.transferModalOpen = true;
                urlParams.delete('open_transfer');
                const newUrl = window.location.pathname + (urlParams.toString() ? '?' + urlParams.toString() : '');
                window.history.replaceState({}, '', newUrl);
            }

            if (replaceSessionId) {
                const sess = this.allSessions.find(s => s.id == replaceSessionId);
                if (sess) {
                    this.openEditModal(sess);
                    this.isReplaceSpecialistMode = true;
                    this.originalSpecialistName = sess.specialist_name;
                    this.specialistName = '';
                    
                    this.$nextTick(() => {
                        if (this.tsSpecialist) {
                            this.tsSpecialist.disableOption(this.originalSpecialistName);
                            let opt = this.tsSpecialist.getOption(this.originalSpecialistName);
                            if (opt) {
                                opt.style.opacity = '0.4';
                                opt.style.pointerEvents = 'none';
                                opt.style.backgroundColor = '#f1f5f9';
                            }
                            this.tsSpecialist.setValue('');
                        }
                    });
                }
                
                urlParams.delete('replace_session_id');
                const newUrl = window.location.pathname + (urlParams.toString() ? '?' + urlParams.toString() : '');
                window.history.replaceState({}, '', newUrl);
                
            } else if (editSessionId) {
                const sess = this.allSessions.find(s => s.id == editSessionId);
                if (sess) {
                    this.openEditModal(sess);
                }
                
                urlParams.delete('edit_session_id');
                const newUrl = window.location.pathname + (urlParams.toString() ? '?' + urlParams.toString() : '');
                window.history.replaceState({}, '', newUrl);
            }
        },

        async refreshLiveSessions() {
            try {
                const res = await fetch('/api/schedules/live?scope=admin', {
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store'
                });
                if (!res.ok) return;
                const data = await res.json();
                if (!Array.isArray(data.events)) return;
                this.allSessions = data.events;
                if (this.selectedSession) {
                    const fresh = this.allSessions.find(s => s.id === this.selectedSession.id);
                    if (fresh) this.selectedSession = fresh;
                }
                if (this.dayModalOpen && this.selectedDayStr) {
                    this.daySessions = this.allSessions.filter(s => s.session_date === this.selectedDayStr);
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

        isPast(day) {
            let date = new Date(this.currentYear, this.currentMonth, day);
            let today = new Date();
            today.setHours(0,0,0,0);
            return date < today;
        },

        getTodayString() {
            let today = new Date();
            let y = today.getFullYear();
            let m = String(today.getMonth() + 1).padStart(2, '0');
            let d = String(today.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        },

        isSessionPast(sess) {
            return sess.session_date < this.getTodayString();
        },

        isSessionFuture(sess) {
            return sess.session_date > this.getTodayString();
        },

        isSessionToday(sess) {
            return sess.session_date === this.getTodayString();
        },

        getSessionsForDay(day) {
            let dateStr = this.formatDate(day);
            return this.allSessions.filter(s => {
                let matchDate = s.session_date === dateStr;
                let matchSpec = this.filterSpecialist === 'all' || s.specialist_name === this.filterSpecialist;
                let matchSearch = true;
                if (this.searchQuery.trim() !== '') {
                    let q = this.searchQuery.trim().toLowerCase();
                    matchSearch = (s.child_name && s.child_name.toLowerCase().includes(q)) || 
                                  (s.specialist_name && s.specialist_name.toLowerCase().includes(q)) ||
                                  (s.session_title && s.session_title.toLowerCase().includes(q));
                }
                return matchDate && matchSpec && matchSearch;
            });
        },

        get filteredMonthSessions() {
            let mStr = String(this.currentMonth + 1).padStart(2, '0');
            let prefix = `${this.currentYear}-${mStr}`;
            return this.allSessions.filter(s => {
                let matchMonth = s.session_date.startsWith(prefix);
                let matchSpec = this.filterSpecialist === 'all' || s.specialist_name === this.filterSpecialist;
                let matchSearch = true;
                if (this.searchQuery.trim() !== '') {
                    let q = this.searchQuery.trim().toLowerCase();
                    matchSearch = (s.child_name && s.child_name.toLowerCase().includes(q)) || 
                                  (s.specialist_name && s.specialist_name.toLowerCase().includes(q)) ||
                                  (s.session_title && s.session_title.toLowerCase().includes(q));
                }
                return matchMonth && matchSpec && matchSearch;
            });
        },

        handleDayClick(day) {
            let sessions = this.getSessionsForDay(day);
            if (sessions.length > 0) {
                this.daySessions = sessions;
                this.selectedDayStr = this.formatDate(day);
                this.dayModalOpen = true;
            } else {
                if (!this.isPast(day)) {
                    this.openAddModalForDay(day);
                }
            }
        },

        openAddModalForDay(day) {
            this.isReplaceSpecialistMode = false;
            this.isEditMode = false;
            this.sessionDate = this.formatDate(day);
            this.addModalOpen = true;
        },

        openAddModal(dateStr) {
            this.isReplaceSpecialistMode = false;
            this.isEditMode = false;
            this.sessionDate = dateStr || '{{ date('Y-m-d') }}';
            this.addModalOpen = true;
        },

        openEditModal(sess) {
            this.isReplaceSpecialistMode = false;
            this.isEditMode = true;
            this.editSessionId = sess.id;
            this.childId = sess.child_id;
            this.specialistName = sess.specialist_name;
            this.sessionTitle = sess.session_title;
            this.sessionDate = sess.session_date;
            this.startTime = sess.start_time.substring(0, 5);
            this.endTime = sess.end_time ? sess.end_time.substring(0, 5) : '';
            this.roomName = sess.room_name;
            this.notes = sess.notes || '';
            this.detailModalOpen = false;
            this.addModalOpen = true;
        },

        async openSessionDetail(sess) {
            this.selectedSession = sess;
            this.paymentMode = false;
            this.postponeMode = false;
            this.refundMode = false;
            this.postponeOption = 'keep_open_credit';
            this.postponeReason = '';
            this.refundReason = '';
            this.hasPrepaid = false;
            this.prepaidInfo = null;
            this.isCheckingPrepaid = !sess.is_paid;
            this.detailModalOpen = true;

            if (sess.is_paid) {
                return;
            }

            try {
                const response = await fetch(`/api/check-prepaid?child_id=${sess.child_id}&specialist_id=${sess.specialist_id || sess.specialist_name}`);
                const data = await response.json();
                if (data.has_prepaid) {
                    this.hasPrepaid = true;
                    this.prepaidInfo = data;
                }
            } catch (e) {
                console.error(e);
            } finally {
                this.isCheckingPrepaid = false;
            }
        },

        preparePostponeForm() {
            if (!this.selectedSession) return;
            this.postponeStartTime = (this.selectedSession.start_time || '10:00').substring(0, 5);
            this.postponeEndTime = (this.selectedSession.end_time || '10:45').substring(0, 5);
            const nextDay = new Date();
            nextDay.setDate(nextDay.getDate() + 1);
            this.postponeDate = nextDay.toISOString().slice(0, 10);
        },

        prepareRefundForm() {
            if (!this.selectedSession) return;
            const sessionPrice = parseFloat(this.selectedSession.invoice_session_price || 0);
            const paid = parseFloat(this.selectedSession.invoice_paid_amount || 0);
            this.refundAmount = sessionPrice > 0 ? Math.min(sessionPrice, paid) : paid;
        },

        calculateTotal() {
            return this.sessionPrice * this.sessionsCount;
        },

        calculateRemaining() {
            return this.calculateTotal() - this.paidAmount;
        }
    }
}
</script>
@endpush
@endsection









