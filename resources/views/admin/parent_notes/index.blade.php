@extends('layouts.app')

@section('title', 'ملاحظات وشكاوى ومقترحات أولياء الأمور')

@section('content')
<div class="space-y-5" x-data="{
    activeTab: '{{ request('tab', 'messages') }}',
    replyModalOpen: false,
    selectedMessage: null,
    openReply(msg) {
        this.selectedMessage = msg;
        this.replyModalOpen = true;
    }
}">

    <!-- الترويسة -->
    <div class="tk-head">
        <div>
            <h1>ملاحظات وشكاوى أولياء الأمور</h1>
            <p>متابعة الرسائل المباشرة، الشكاوى، استفسارات الأهالي، وتقييمات خدمات المركز</p>
        </div>
        <button type="button" @click="activeTab = activeTab === 'ratings' ? 'messages' : 'ratings'" class="tk-btn sun">
            <i class="fa-solid fa-star text-xs"></i>
            <span x-text="activeTab === 'ratings' ? 'عرض الرسائل والملاحظات' : 'تقييمات المركز ({{ $totalRatingsCount }})'"></span>
        </button>
    </div>

    @if(session('success'))
    <div class="bg-[#D5F7EA] text-[#075A41] px-5 py-3.5 rounded-2xl text-sm font-bold flex items-center gap-3">
        <i class="fa-solid fa-circle-check text-lg"></i>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    <!-- كروت الإحصائيات -->
    <div class="tk-stats">
        <div class="tk-stat">بانتظار الرد<b>{{ $newNotesCount }}</b></div>
        <div class="tk-stat">عاجلة<b>{{ $urgentNotesCount }}</b></div>
        <div class="tk-stat">تم الرد<b>{{ $resolvedNotesCount }}</b></div>
        <div class="tk-stat">تقييمات<b>{{ $totalRatingsCount }}</b></div>
    </div>

    <!-- شريط الفلاتر والبحث -->
    <div class="tk-card">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.parent-notes.index') }}" class="tk-btn sm {{ !request()->hasAny(['filter', 'recipient']) ? '' : 'soft' }}">
                    الكل ({{ $messages->total() }})
                </a>
                <a href="{{ route('admin.parent-notes.index', ['recipient' => 'center']) }}" class="tk-btn sm {{ request('recipient') === 'center' ? '' : 'soft' }}">
                    موجهة لإدارة المركز
                </a>
            </div>
        </div>

        <form action="{{ route('admin.parent-notes.index') }}" method="GET" class="flex flex-wrap gap-2">
            <div class="relative flex-1 min-w-[220px]">
                <i class="fa-solid fa-magnifying-glass absolute right-4 top-1/2 -translate-y-1/2 text-[#55507A]"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="ابحث باسم ولي الأمر، كود الطفل (CH-1001)، اسم الطفل، أو نص الملاحظة..." class="tk-field w-full pr-10 rounded-full">
            </div>
            <button type="submit" class="tk-btn">بحث</button>
            @if(request()->hasAny(['search', 'filter', 'recipient']))
            <a href="{{ route('admin.parent-notes.index') }}" class="tk-btn soft px-4" title="إلغاء الفلترة">
                <i class="fa-solid fa-rotate-left"></i>
            </a>
            @endif
        </form>
    </div>

    <!-- تبويب 1: قائمة رسائل وشكاوى أولياء الأمور -->
    <div x-show="activeTab === 'messages'" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($messages as $msg)
            <article class="tk-card justify-between" style="border: 2px solid {{ !$msg->doctor_reply ? '#FF8F82' : '#EEE8FF' }};">
                <div class="space-y-3">
                    <!-- رأس الكارت -->
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="tk-ava">{{ mb_substr($msg->parent_name, 0, 1) }}</span>
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <strong class="text-[15px] text-[#221A45]">{{ $msg->parent_name }}</strong>
                                    @if($msg->child)
                                    <span class="text-xs text-[#55507A]">(والد: <a href="{{ route('children.show', $msg->child) }}" class="font-bold text-[#6C43E0] hover:underline">{{ $msg->child->name }}</a>)</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 mt-0.5 text-[12px] text-[#55507A]">
                                    <span>{{ $msg->created_at ? $msg->created_at->diffForHumans() : '' }}</span>
                                    <span>•</span>
                                    <span class="tk-tag text-[11px] py-0.5 px-2.5">{{ $msg->recipient_type === 'center' ? 'إدارة المركز' : 'الأخصائي المعالج' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5">
                            @if($msg->is_urgent)
                                <span class="tk-tag warn">عاجل</span>
                            @endif
                            @if($msg->doctor_reply)
                                <span class="tk-tag ok">تم الرد</span>
                            @else
                                <span class="tk-tag bad">بانتظار الرد</span>
                            @endif
                        </div>
                    </div>

                    <!-- رسالة ولي الأمر والرد -->
                    <div class="flex flex-col gap-2.5">
                        <div class="tk-bubble">
                            @if($msg->subject)
                            <div class="font-extrabold text-[13px] text-[#6A4B0A] mb-1">{{ $msg->subject }}</div>
                            @endif
                            <p class="text-[14px] leading-relaxed whitespace-pre-wrap">{{ $msg->message }}</p>
                        </div>

                        @if($msg->doctor_reply)
                        <div class="tk-reply">
                            <div class="flex items-center justify-between text-[12px] font-bold text-[#0A4A6E] mb-1">
                                <span>{{ $msg->recipient_type === 'specialist' ? $msg->replied_by : 'الإدارة (' . $msg->replied_by . ')' }}</span>
                                <span class="font-mono">{{ $msg->replied_at ? $msg->replied_at->format('h:i A') : '' }}</span>
                            </div>
                            <p class="text-[14px] leading-relaxed whitespace-pre-wrap">{{ $msg->doctor_reply }}</p>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- نموذج الرد الفوري والإجراءات -->
                <div x-data="{ showEdit: {{ $msg->doctor_reply ? 'false' : 'true' }} }" class="space-y-2.5 pt-2 border-t border-[#F0EBFA]">
                    <form x-show="showEdit" x-transition action="{{ route('admin.parent-notes.reply', $msg) }}" method="POST" class="space-y-2">
                        @csrf
                        @if($msg->recipient_type === 'specialist')
                            <input type="hidden" name="replied_by" value="الأخصائي {{ $msg->child->main_specialist ?? 'المعالج' }}">
                        @else
                            <select name="replied_by" class="tk-field w-full text-xs py-1.5 min-h-[38px]">
                                <option value="إدارة المركز العامة">إدارة المركز العامة</option>
                                <option value="د. أحمد يسري (المشرف الطبي)">د. أحمد يسري (المشرف الطبي)</option>
                                <option value="خدمة العملاء ورعاية الأهالي">خدمة العملاء ورعاية الأهالي</option>
                            </select>
                        @endif

                        <div class="flex gap-2">
                            <input type="text" name="admin_reply" required value="{{ $msg->doctor_reply }}" placeholder="{{ $msg->doctor_reply ? 'قم بتعديل الرد هنا...' : 'اكتب ردك...' }}" class="tk-field flex-1 rounded-full">
                            <button type="submit" class="tk-btn shrink-0">
                                {{ $msg->doctor_reply ? 'تحديث' : 'إرسال' }}
                            </button>
                        </div>
                    </form>

                    <div class="flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2">
                            @if($msg->doctor_reply)
                            <button type="button" @click="showEdit = !showEdit" class="tk-btn soft sm">
                                تعديل الرد
                            </button>
                            @endif

                            @if($msg->child && $msg->child->phone)
                            <a href="https://wa.me/2{{ $msg->child->phone }}" target="_blank" class="tk-btn green sm">
                                <i class="fa-brands fa-whatsapp"></i>
                                <span>واتساب</span>
                            </a>
                            @endif
                        </div>

                        <form action="{{ route('admin.parent-notes.destroy', $msg) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من رغبتك في حذف هذه الملاحظة؟')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="tk-btn red sm px-3" title="حذف">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </article>
            @empty
            <div class="col-span-full tk-card items-center py-12 text-center">
                <i class="fa-solid fa-envelope-circle-check text-4xl text-[#C7B2FF]"></i>
                <p class="font-extrabold text-[16px] text-[#221A45]">لا توجد ملاحظات أو شكاوى مسجلة تطابق معايير البحث.</p>
            </div>
            @endforelse
        </div>

        @if($messages->hasPages())
        <div class="tk-card">
            {{ $messages->links() }}
        </div>
        @endif
    </div>

    <!-- تبويب 2: تقييمات ومقترحات المركز -->
    <div x-show="activeTab === 'ratings'" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($ratings as $rt)
            <div class="tk-card">
                <div class="flex items-center justify-between pb-2 border-b border-[#F0EBFA]">
                    <div class="flex items-center gap-2.5">
                        <span class="tk-ava">{{ mb_substr($rt->parent_name, 0, 1) }}</span>
                        <div>
                            <h4 class="font-extrabold text-[15px] text-[#221A45]">{{ $rt->parent_name }}</h4>
                            <p class="text-[12px] text-[#55507A]">والد الطفل: {{ $rt->child ? $rt->child->name : '' }}</p>
                        </div>
                    </div>

                    <div class="flex items-center text-[#FFB03A] text-sm">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="fa-solid fa-star {{ $i <= $rt->rating ? 'text-[#FFB03A]' : 'text-[#E4D9FF]' }}"></i>
                        @endfor
                    </div>
                </div>

                @if($rt->feedback)
                <p class="tk-bubble text-[14px]">"{{ $rt->feedback }}"</p>
                @endif

                <span class="text-[11px] text-[#55507A] font-mono">{{ $rt->created_at ? $rt->created_at->diffForHumans() : '' }}</span>
            </div>
            @empty
            <div class="col-span-full tk-card items-center py-12 text-center text-[#55507A] font-bold">
                لا توجد تقييمات مسجلة بعد.
            </div>
            @endforelse
        </div>
    </div>

</div>
@endsection
