@extends('layouts.app')

@section('title', 'قائمة الدور (الانتظار)')

@section('content')
<div x-data="{ showAddModal: false }" class="space-y-5">

    <!-- Header -->
    <div class="tk-head">
        <div>
            <h1>قائمة الانتظار</h1>
            <p>ترتيب دخول الأطفال للجلسات عند الأخصائيين</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <form action="{{ route('waitlists.index') }}" method="GET">
                <select name="specialist_id" class="tk-field min-w-[180px] rounded-full font-bold" onchange="this.form.submit()">
                    <option value="all">كل الأخصائيين</option>
                    @foreach($specialists as $specialist)
                        <option value="{{ $specialist->id }}" {{ request('specialist_id') == $specialist->id ? 'selected' : '' }}>{{ $specialist->name }}</option>
                    @endforeach
                </select>
            </form>
            <button type="button" @click="showAddModal = true" class="tk-btn sun">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>+ إضافة للقائمة</span>
            </button>
        </div>
    </div>

    <!-- Alerts -->
    @if(session('success'))
        <div class="bg-[#D5F7EA] text-[#075A41] px-5 py-3.5 rounded-2xl font-bold text-sm flex items-center gap-3">
            <i class="fa-solid fa-circle-check text-lg"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="bg-[#FFE0DC] text-[#8F1F14] px-5 py-3.5 rounded-2xl font-bold text-sm flex items-center gap-3">
            <i class="fa-solid fa-triangle-exclamation text-lg"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <!-- Queue Card -->
    <div class="tk-card">
        @php $turnNum = 0; @endphp
        @forelse($waitlists as $index => $item)
            @if(request()->filled('specialist_id') && request('specialist_id') !== 'all' && request('specialist_id') != $item->specialist_id)
                @continue
            @endif
            @php $turnNum++; @endphp

            <div class="flex flex-wrap items-center justify-between gap-3 p-4 rounded-2xl bg-[#FFF6EA] border-2 border-[#EEE8FF]">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="tk-tag warn">الدور {{ $turnNum }}</span>
                    <span class="tk-ava">{{ mb_substr($item->child->name, 0, 1) }}</span>
                    <div>
                        <strong class="text-[16px] text-[#221A45] block">{{ $item->child->name }}</strong>
                        <div class="flex flex-wrap items-center gap-2 text-[13px] text-[#55507A]">
                            <span>الأخصائي: <strong class="text-[#3C1F94]">{{ $item->specialist->name }}</strong></span>
                            <span>•</span>
                            <span>منذ {{ $item->created_at->diffForHumans() }}</span>
                        </div>
                        @if($item->notes)
                            <p class="text-[12.5px] text-[#55507A] mt-1 bg-white px-3 py-1 rounded-xl inline-block">{{ $item->notes }}</p>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <form action="{{ route('waitlists.updateStatus', $item->id) }}" method="POST">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="scheduled">
                        <button type="submit" class="tk-btn green">
                            <i class="fa-solid fa-door-open text-xs"></i>
                            <span>دخل الجلسة</span>
                        </button>
                    </form>

                    <form action="{{ route('waitlists.updateStatus', $item->id) }}" method="POST">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="cancelled">
                        <button type="submit" onclick="return confirm('هل أنت متأكد من الإلغاء؟')" class="tk-btn red">
                            <i class="fa-solid fa-xmark text-xs"></i>
                            <span>إلغاء</span>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="py-12 text-center space-y-2">
                <div class="w-16 h-16 rounded-full bg-[#EEE8FF] text-[#6C43E0] flex items-center justify-center mx-auto text-2xl">
                    <i class="fa-solid fa-mug-hot"></i>
                </div>
                <h3 class="text-[18px] font-extrabold text-[#221A45]">لا يوجد أحد في قائمة الانتظار</h3>
                <p class="text-[14px] text-[#55507A]">يمكن للأخصائيين أخذ استراحة الآن أو إضافة طفل جديد للقائمة.</p>
            </div>
        @endforelse
    </div>

    <!-- Add Modal -->
    <div x-show="showAddModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#221A45]/55 backdrop-blur-xs">
        <div @click.outside="showAddModal = false" class="bg-white rounded-[28px] w-full max-w-md overflow-hidden shadow-2xl">
            <div class="tk-modal-head">
                <h3 class="text-[18px] font-extrabold m-0">إضافة لقائمة الدور</h3>
                <button type="button" @click="showAddModal = false" class="tk-btn white sm">إغلاق</button>
            </div>

            <form action="{{ route('waitlists.store') }}" method="POST" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-bold text-[#221A45] mb-1.5">اسم الطفل <span class="text-[#8F1F14]">*</span></label>
                    <select name="child_id" required class="tk-field w-full">
                        <option value="">-- اختر الطفل --</option>
                        @foreach($children as $child)
                            <option value="{{ $child->id }}">{{ $child->name }} ({{ $child->code }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-bold text-[#221A45] mb-1.5">الأخصائي المطلوب <span class="text-[#8F1F14]">*</span></label>
                    <select name="specialist_id" required class="tk-field w-full">
                        <option value="">-- اختر الأخصائي --</option>
                        @foreach($specialists as $specialist)
                            <option value="{{ $specialist->id }}">{{ $specialist->name }} ({{ $specialist->specialization }})</option>
                        @endforeach
                    </select>
                </div>

                <input type="hidden" name="priority" value="normal">

                <div>
                    <label class="block text-sm font-bold text-[#221A45] mb-1.5">ملاحظات (اختياري)</label>
                    <textarea name="notes" rows="2" placeholder="مثال: يرجى الانتباه أن الطفل منزعج قليلاً..." class="tk-field w-full resize-none"></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" @click="showAddModal = false" class="tk-btn soft">إلغاء</button>
                    <button type="submit" class="tk-btn">تأكيد وإضافة</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
