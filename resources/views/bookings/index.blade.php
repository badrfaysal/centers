@extends('layouts.app')

@section('title', 'طلبات الحجز والمواعيد')

@section('content')
<div class="space-y-5" x-data="{
    scheduleModalOpen: false,
    selectedBooking: null,
    scheduledDate: '',
    scheduledTime: '10:00',
    specialistName: '',
    roomName: 'غرفة التخاطب 1',
    sessionPrice: 250,
    paymentStatus: 'unpaid',
    adminNotes: '',
    openScheduleModal(b) {
        this.selectedBooking = b;
        this.scheduledDate = b.scheduled_at ? b.scheduled_at.substring(0, 10) : '{{ date('Y-m-d', strtotime('+1 day')) }}';
        this.scheduledTime = b.scheduled_at ? b.scheduled_at.substring(11, 16) : '10:00';
        this.specialistName = b.specialist_name || '{{ $specialists->first()->name ?? '' }}';
        this.roomName = b.room || 'غرفة التخاطب 1';
        this.sessionPrice = b.session_price || 250;
        this.paymentStatus = b.payment_status || 'unpaid';
        this.adminNotes = b.admin_notes || '';
        this.scheduleModalOpen = true;
    }
}">

    <!-- 1. الترويسة -->
    <div class="tk-head">
        <div>
            <h1>طلبات الحجز والمواعيد</h1>
            <p>مراجعة طلبات التقييم الأولي الواردة من الموقع العام، الموافقة وتحديد الموعد والأخصائي</p>
        </div>
        <a href="{{ route('website') }}#booking" target="_blank" class="tk-btn sun">
            <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
            <span>معاينة فورم الحجز بالموقع</span>
        </a>
    </div>

    @if(session('success'))
    <div class="bg-[#D5F7EA] text-[#075A41] px-5 py-3.5 rounded-2xl font-bold text-sm flex items-center gap-3">
        <i class="fa-solid fa-circle-check text-lg"></i>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    <!-- 2. كروت الإحصائيات -->
    <div class="tk-stats">
        <div class="tk-stat">بانتظار التأكيد<b>{{ $pendingCount }}</b></div>
        <div class="tk-stat">حجوزات مؤكدة<b>{{ $confirmedCount }}</b></div>
        <div class="tk-stat">مكتملة التقييم<b>{{ $completedCount }}</b></div>
        <div class="tk-stat">إجمالي الطلبات<b>{{ $totalCount }}</b></div>
    </div>

    <!-- 3. شريط الفلاتر والبحث -->
    <div class="tk-card">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('bookings.index') }}" class="tk-btn sm {{ !request()->has('status') ? '' : 'soft' }}">
                الكل ({{ $totalCount }})
            </a>
            <a href="{{ route('bookings.index', ['status' => 'pending']) }}" class="tk-btn sm {{ request('status') === 'pending' ? '' : 'sun' }}">
                بانتظار التأكيد ({{ $pendingCount }})
            </a>
            <a href="{{ route('bookings.index', ['status' => 'confirmed']) }}" class="tk-btn sm {{ request('status') === 'confirmed' ? 'green' : 'soft' }}">
                مواعيد مؤكدة ({{ $confirmedCount }})
            </a>
            <a href="{{ route('bookings.index', ['status' => 'completed']) }}" class="tk-btn sm {{ request('status') === 'completed' ? '' : 'soft' }}">
                مكتملة التقييم ({{ $completedCount }})
            </a>
        </div>

        <form action="{{ route('bookings.index') }}" method="GET" class="flex flex-wrap gap-2">
            <div class="relative flex-1 min-w-[220px]">
                <i class="fa-solid fa-magnifying-glass absolute right-4 top-1/2 -translate-y-1/2 text-[#55507A]"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="ابحث باسم الطفل، اسم ولي الأمر، كود الحجز (BK-2001)، أو رقم الهاتف..." class="tk-field w-full pr-10 rounded-full">
            </div>
            <button type="submit" class="tk-btn">بحث</button>
            @if(request()->hasAny(['search', 'status']))
            <a href="{{ route('bookings.index') }}" class="tk-btn soft px-4" title="إلغاء الفلترة">
                <i class="fa-solid fa-rotate-left"></i>
            </a>
            @endif
        </form>
    </div>

    <!-- 4. قائمة كروت طلبات الحجز -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse($bookings as $bk)
        <div class="tk-card justify-between" style="border: 2px solid {{ $bk->status === 'pending' ? '#FFD166' : '#EEE8FF' }};">
            <div class="space-y-3.5">
                <div class="flex items-start justify-between gap-3 pb-3 border-b border-[#F0EBFA]">
                    <div class="flex items-center gap-2.5">
                        <span class="tk-ava">{{ mb_substr($bk->child_name, 0, 1) }}</span>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="tk-tag font-mono text-xs">{{ $bk->booking_code }}</span>
                                <h4 class="font-extrabold text-[16px] text-[#221A45]">{{ $bk->child_name }}</h4>
                                <span class="text-xs font-bold text-[#55507A]">({{ $bk->child_age }})</span>
                            </div>
                            <p class="text-[13px] text-[#55507A] mt-0.5">
                                ولي الأمر: <strong class="text-[#221A45]">{{ $bk->parent_name }}</strong> • <span class="font-mono font-bold">{{ $bk->phone }}</span>
                            </p>
                        </div>
                    </div>

                    <div>
                        @if($bk->status === 'pending')
                            <span class="tk-tag warn">بانتظار التأكيد</span>
                        @elseif($bk->status === 'confirmed')
                            <span class="tk-tag ok">موعد مؤكد</span>
                        @elseif($bk->status === 'completed')
                            <span class="tk-tag">مكتمل التقييم</span>
                        @else
                            <span class="tk-tag bad">ملغي</span>
                        @endif
                    </div>
                </div>

                <div class="space-y-2 text-[13.5px]">
                    <div class="p-3 rounded-2xl bg-[#FFF6EA] space-y-1">
                        <div class="font-bold text-[#221A45]">
                            <i class="fa-solid fa-stethoscope text-[#6C43E0] ml-1"></i>
                            الخدمة المطلوبة: <strong>{{ $bk->service }}</strong>
                        </div>
                        @if($bk->notes)
                        <p class="text-[#55507A] text-[13px] pt-1 border-t border-[#E4D9FF]/60">"{{ $bk->notes }}"</p>
                        @endif
                    </div>

                    @if($bk->status === 'confirmed' && $bk->scheduled_at)
                    <div class="p-3.5 rounded-2xl bg-[#D5F7EA] text-[#075A41] space-y-1 text-[13px]">
                        <div class="font-extrabold">
                            <i class="fa-solid fa-calendar-day ml-1"></i>
                            الموعد المحدد: {{ $bk->scheduled_at->format('Y-m-d') }} — {{ $bk->scheduled_at->format('h:i A') }}
                        </div>
                        <p class="flex flex-wrap items-center gap-2 font-medium">
                            <span>الأخصائي: <strong>{{ $bk->specialist_name }}</strong></span> •
                            <span>القاعة: <strong>{{ $bk->room }}</strong></span> •
                            <span>السعر: <strong class="font-mono">{{ $bk->session_price }} ج.م</strong></span> •
                            <span class="tk-tag bg-white">{{ $bk->payment_status === 'paid' ? 'مدفوع' : 'دفع عند الحضور' }}</span>
                        </p>
                    </div>
                    @endif
                </div>
            </div>

            <div class="pt-3 border-t border-[#F0EBFA] flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="openScheduleModal({{ json_encode($bk) }})" class="tk-btn sm">
                        <i class="fa-solid fa-calendar-plus text-xs"></i>
                        <span>{{ $bk->status === 'confirmed' ? 'تعديل الموعد' : 'تحديد موعد الجلسة' }}</span>
                    </button>

                    @if($bk->status === 'pending')
                    <form action="{{ route('bookings.status', $bk) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من رفض هذا الطلب؟')" class="inline">
                        @csrf
                        <input type="hidden" name="status" value="cancelled">
                        <button type="submit" class="tk-btn red sm">رفض</button>
                    </form>
                    @endif

                    <a href="{{ $bk->whatsapp_confirmation_url }}" target="_blank" class="tk-btn green sm" title="إرسال تأكيد الموعد عبر واتساب">
                        <i class="fa-brands fa-whatsapp"></i>
                        <span>واتساب</span>
                    </a>
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ route('children.create', ['name' => $bk->child_name, 'phone' => $bk->phone, 'notes' => $bk->notes, 'main_specialist' => $bk->specialist_name]) }}" class="tk-btn soft sm">
                        + ملف طفل
                    </a>

                    <form action="{{ route('bookings.destroy', $bk) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من رغبتك في حذف هذا الطلب؟')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="tk-btn red sm px-3" title="حذف">
                            <i class="fa-regular fa-trash-can"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @empty
        <div class="col-span-full tk-card items-center py-12 text-center">
            <i class="fa-solid fa-calendar-xmark text-4xl text-[#C7B2FF]"></i>
            <p class="font-extrabold text-[16px] text-[#221A45]">لا توجد طلبات حجز مسجلة تطابق معايير البحث.</p>
            <p class="text-[13px] text-[#55507A]">أي طلب حجز يقدمه ولي الأمر عبر الموقع العام سيظهر هنا فوراً!</p>
        </div>
        @endforelse
    </div>

    @if($bookings->hasPages())
    <div class="tk-card">
        {{ $bookings->links() }}
    </div>
    @endif

    <!-- 5. مودال الموافقة وتحديد موعد الجلسة -->
    <div x-show="scheduleModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-[#221A45]/55 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-[28px] max-w-xl w-full overflow-hidden shadow-2xl" @click.away="scheduleModalOpen = false">
            <div class="tk-modal-head">
                <div>
                    <h3 class="text-[18px] font-extrabold m-0">الموافقة وتحديد موعد الجلسة</h3>
                    <p class="text-xs text-[#F0EBFF] mt-0.5" x-text="'للطفل: ' + (selectedBooking ? selectedBooking.child_name : '') + ' • ' + (selectedBooking ? selectedBooking.booking_code : '')"></p>
                </div>
                <button type="button" @click="scheduleModalOpen = false" class="tk-btn white sm">إغلاق</button>
            </div>

            <template x-if="selectedBooking">
                <form :action="'/bookings/' + selectedBooking.id + '/approve'" method="POST" class="p-6 space-y-4 text-sm">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-bold text-[#221A45] mb-1">تاريخ الموعد <span class="text-[#8F1F14]">*</span></label>
                            <input type="date" name="scheduled_date" x-model="scheduledDate" required class="tk-field w-full">
                        </div>

                        <div>
                            <label class="block font-bold text-[#221A45] mb-1">وقت الجلسة <span class="text-[#8F1F14]">*</span></label>
                            <input type="time" name="scheduled_time" x-model="scheduledTime" required class="tk-field w-full font-mono">
                        </div>

                        <input type="hidden" name="scheduled_at" :value="scheduledDate + ' ' + scheduledTime">

                        <div>
                            <label class="block font-bold text-[#221A45] mb-1">الأخصائي المعالج <span class="text-[#8F1F14]">*</span></label>
                            <select name="specialist_name" x-model="specialistName" required class="tk-field w-full">
                                @foreach($specialists as $sp)
                                <option value="{{ $sp->name }}">{{ $sp->name }} ({{ $sp->specialization }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-[#221A45] mb-1">القاعة / الغرفة <span class="text-[#8F1F14]">*</span></label>
                            <select name="room" x-model="roomName" required class="tk-field w-full">
                                @foreach($rooms as $rm)
                                <option value="{{ $rm }}">{{ $rm }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-[#221A45] mb-1">سعر الجلسة (ج.م) <span class="text-[#8F1F14]">*</span></label>
                            <input type="number" step="0.01" name="session_price" x-model="sessionPrice" required class="tk-field w-full font-mono">
                        </div>

                        <div>
                            <label class="block font-bold text-[#221A45] mb-1">حالة الدفع <span class="text-[#8F1F14]">*</span></label>
                            <select name="payment_status" x-model="paymentStatus" required class="tk-field w-full">
                                <option value="unpaid">دفع عند الحضور بالاستقبال</option>
                                <option value="paid">تم السداد مقدماً</option>
                                <option value="deposit">تم دفع عربون حجز</option>
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block font-bold text-[#221A45] mb-1">ملاحظات الإدارة:</label>
                            <textarea name="admin_notes" x-model="adminNotes" rows="2" placeholder="اكتب أي توجيهات للأخصائي أو الاستقبال..." class="tk-field w-full"></textarea>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-[#F0EBFA] flex items-center justify-end gap-2">
                        <button type="button" @click="scheduleModalOpen = false" class="tk-btn soft">إلغاء</button>
                        <button type="submit" class="tk-btn">تأكيد الموعد واعتماد الحجز</button>
                    </div>
                </form>
            </template>
        </div>
    </div>

</div>
@endsection
