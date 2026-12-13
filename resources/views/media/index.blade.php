@extends('layouts.app')
@section('title', 'مكتبة الملفات والفيديوهات')
@section('content')
<div class="space-y-5" x-data="{ uploadModal: false }">

    <!-- Header -->
    <div class="tk-head">
        <div>
            <h1>مكتبة الملفات والفيديوهات</h1>
            <p>مساحة لرفع الفيديوهات التعليمية، التمارين، والملفات الخاصة بكل طفل</p>
        </div>

        <button type="button" @click="uploadModal = true" class="tk-btn sun">
            + رفع ملف جديد
        </button>
    </div>

    @if(session('success'))
    <div class="bg-[#D5F7EA] text-[#075A41] px-5 py-3.5 rounded-2xl text-sm font-bold flex items-center gap-2">
        <i class="fa-solid fa-check-circle"></i>
        <span>{{ session('success') }}</span>
    </div>
    @endif
    @if($errors->any())
    <div class="bg-[#FFE0DC] text-[#8F1F14] px-5 py-3.5 rounded-2xl text-sm font-bold">
        <ul>
            @foreach($errors->all() as $error)
                <li>- {{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Media Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @forelse($media as $item)
        <div class="bg-white rounded-[26px] overflow-hidden flex flex-col h-full" x-data="{ commentOpen: false }">

            <!-- Media Preview -->
            <div class="h-48 bg-[#221A45] relative flex items-center justify-center overflow-hidden">
                @if($item->file_type === 'video')
                    <video src="{{ asset('storage/' . $item->file_path) }}" controls class="w-full h-full object-cover"></video>
                @elseif($item->file_type === 'image')
                    <img src="{{ asset('storage/' . $item->file_path) }}" class="w-full h-full object-cover">
                @else
                    <i class="fa-solid fa-file-pdf text-6xl text-[#C7B2FF]"></i>
                @endif

                <div class="absolute top-3 left-3 bg-white px-2.5 py-1 rounded-full text-[11px] font-extrabold text-[#221A45]">
                    {{ $item->file_size }}
                </div>

                @if(Auth::id() === $item->uploaded_by || Auth::user()->role === 'admin')
                <form action="{{ route('media.destroy', $item->id) }}" method="POST" class="absolute top-3 right-3" onsubmit="return confirm('هل أنت متأكد من الحذف؟');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-8 h-8 bg-[#FF6F61] text-[#231455] rounded-full flex items-center justify-center hover:opacity-90 transition">
                        <i class="fa-solid fa-trash text-xs"></i>
                    </button>
                </form>
                @endif
            </div>

            <!-- Details -->
            <div class="p-5 flex-1 flex flex-col gap-2">
                <h3 class="font-extrabold text-[16px] text-[#221A45] line-clamp-1">{{ $item->title }}</h3>
                <div class="flex items-center gap-2 text-xs text-[#55507A] font-medium">
                    <span class="tk-tag">الطفل: {{ $item->child->name ?? 'غير محدد' }}</span>
                </div>
                <div class="text-[11px] text-[#55507A]">
                    بواسطة: {{ $item->uploader->name ?? '' }} • {{ $item->created_at->diffForHumans() }}
                </div>

                @if($item->description)
                <p class="text-xs text-[#221A45] bg-[#FFF6EA] p-3 rounded-2xl line-clamp-2">
                    {{ $item->description }}
                </p>
                @endif

                <div class="mt-auto pt-3 flex gap-2">
                    <button type="button" @click="commentOpen = !commentOpen" class="tk-btn soft sm flex-1">
                        <i class="fa-regular fa-comment-dots"></i>
                        <span>التعليقات ({{ $item->comments->count() }})</span>
                    </button>
                    @if($item->file_type === 'document')
                    <a href="{{ asset('storage/' . $item->file_path) }}" target="_blank" class="tk-btn sm px-3.5">
                        <i class="fa-solid fa-download text-xs"></i>
                    </a>
                    @endif
                </div>
            </div>

            <!-- Comments Section -->
            <div x-show="commentOpen" x-collapse class="border-t border-[#F0EBFA] bg-[#FFF6EA]/60">
                <div class="p-5 space-y-3">
                    <div class="space-y-2.5 max-h-48 overflow-y-auto pr-1">
                        @forelse($item->comments as $comment)
                        <div class="bg-white p-3 rounded-2xl">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[11px] font-extrabold text-[#3C1F94]">
                                    {{ $comment->user->name }}
                                </span>
                                <span class="text-[10px] text-[#55507A]">{{ $comment->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-xs text-[#221A45] leading-relaxed">{{ $comment->comment }}</p>
                        </div>
                        @empty
                        <p class="text-xs text-center text-[#55507A] py-2">لا توجد تعليقات بعد.</p>
                        @endforelse
                    </div>

                    <form action="{{ route('media.comment', $item->id) }}" method="POST" class="flex gap-2">
                        @csrf
                        <input type="text" name="comment" required placeholder="اكتب تعليقاً..." class="tk-field flex-1 rounded-full">
                        <button type="submit" class="tk-btn sm">إرسال</button>
                    </form>
                </div>
            </div>

        </div>
        @empty
        <div class="col-span-full tk-card items-center py-12 text-center">
            <i class="fa-solid fa-photo-film text-4xl text-[#C7B2FF]"></i>
            <h3 class="font-bold text-[#55507A]">لا توجد ملفات أو فيديوهات مرفوعة حتى الآن</h3>
        </div>
        @endforelse
    </div>

    <!-- Upload Modal -->
    <div x-show="uploadModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#221A45]/55 backdrop-blur-sm">
        <div @click.away="uploadModal = false" class="relative w-full max-w-lg bg-white rounded-[28px] shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="tk-modal-head shrink-0">
                <h3 class="font-extrabold text-white text-base m-0">رفع ملف / فيديو جديد</h3>
                <button type="button" @click="uploadModal = false" class="tk-btn white sm">إغلاق</button>
            </div>

            <div class="p-6 overflow-y-auto">
                <form action="{{ route('media.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-bold text-[#221A45] mb-1.5">اختر الطفل المخصص له الملف</label>
                        <select name="child_id" required class="tk-field w-full">
                            <option value="">-- اختر الطفل --</option>
                            <option value="all" class="font-bold text-[#6C43E0]">-- كل الأطفال (عام) --</option>
                            @foreach($children as $child)
                                <option value="{{ $child->id }}">{{ $child->name }} ({{ $child->code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-[#221A45] mb-1.5">عنوان الملف / الفيديو</label>
                        <input type="text" name="title" required placeholder="مثال: التدريب على نطق حرف السين" class="tk-field w-full">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-[#221A45] mb-1.5">الملف المرفق (فيديو، صورة، مستند)</label>
                        <div class="border-2 border-dashed border-[#C7B2FF] rounded-2xl p-6 text-center bg-[#EEE8FF]/40 hover:bg-[#EEE8FF] transition relative">
                            <input type="file" name="file" required class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                            <i class="fa-solid fa-upload text-3xl text-[#6C43E0] mb-2"></i>
                            <p class="text-xs font-bold text-[#221A45]">اضغط أو اسحب الملف هنا</p>
                            <p class="text-[11px] text-[#55507A] mt-1">الحد الأقصى 20 ميجابايت (MP4, JPG, PDF)</p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-[#221A45] mb-1.5">وصف تفصيلي (اختياري)</label>
                        <textarea name="description" rows="3" placeholder="اكتب تعليمات أو ملاحظات لولي الأمر..." class="tk-field w-full"></textarea>
                    </div>

                    <div class="pt-3 border-t border-[#F0EBFA] flex justify-end gap-2">
                        <button type="button" @click="uploadModal = false" class="tk-btn soft">إلغاء</button>
                        <button type="submit" class="tk-btn">رفع وحفظ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
