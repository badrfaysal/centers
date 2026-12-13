@extends('layouts.app')

@section('title', 'فريق الأخصائيين والتأهيل')

@section('content')
<div class="space-y-5">

    <!-- Header -->
    <div class="tk-head">
        <div>
            <h1>فريق الأخصائيين والتأهيل</h1>
            <p>إدارة بيانات الأطباء والأخصائيين وتوزيع الغرف وأيام العمل</p>
        </div>
        <a href="{{ route('specialists.create') }}" class="tk-btn sun">
            + إضافة أخصائي جديد
        </a>
    </div>

    @if(session('success'))
    <div class="bg-[#D5F7EA] text-[#075A41] px-5 py-3.5 rounded-2xl text-sm font-bold flex items-center gap-3">
        <i class="fa-solid fa-circle-check text-lg"></i>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    <!-- Stats -->
    <div class="tk-stats">
        <div class="tk-stat">إجمالي الأخصائيين<b>{{ $totalCount }}</b></div>
        <div class="tk-stat">أخصائيين نشطين<b>{{ $activeCount }}</b></div>
        <div class="tk-stat">التخصصات المتاحة<b>{{ count($specializations) }}</b></div>
    </div>

    <!-- Filters -->
    @php
        $filters = [
            'specialization' => [
                'label' => 'التخصص',
                'options' => $specializations
            ],
            'status' => [
                'label' => 'الحالة',
                'options' => [
                    'active' => 'نشط',
                    'inactive' => 'غير نشط'
                ]
            ]
        ];
    @endphp

    <x-filter-bar
        search-placeholder="ابحث باسم الأخصائي، أو الكود..."
        route="{{ route('specialists.index') }}"
        :filters="$filters"
        :sort-options="[
            'created_at' => 'تاريخ الإضافة',
            'name' => 'اسم الأخصائي',
            'children_count' => 'عدد الأطفال',
            'therapy_sessions_count' => 'عدد الجلسات'
        ]"
    />

    <!-- قائمة الأخصائيين -->
    <div class="tk-card">
        <div class="overflow-x-auto">
            <table class="tk-table min-w-[780px]">
                <thead>
                    <tr>
                        <th>الأخصائي</th>
                        <th>التخصص / المسمى</th>
                        <th>الغرفة / الخبرة</th>
                        <th>أيام العمل</th>
                        <th>الحالة</th>
                        <th class="text-center">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($specialists as $sp)
                    <tr>
                        <td>
                            <div class="flex items-center gap-2.5">
                                <span class="tk-ava">{{ mb_substr($sp->name, 0, 1) }}</span>
                                <div>
                                    <a href="{{ route('specialists.show', $sp) }}" class="font-extrabold text-[#221A45] hover:text-[#6C43E0] block">{{ $sp->name }}</a>
                                    <span class="text-[12px] text-[#55507A]">{{ $sp->code }} | <a href="https://wa.me/2{{ $sp->phone }}" target="_blank" class="text-[#075A41] font-bold hover:underline"><i class="fa-brands fa-whatsapp"></i> {{ $sp->phone }}</a></span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="tk-tag mb-1">{{ $sp->specialization }}</span>
                            <p class="text-[12px] font-bold text-[#55507A]">{{ $sp->job_title }}</p>
                        </td>
                        <td class="text-[12.5px] font-medium text-[#55507A]">
                            <p><i class="fa-solid fa-door-open text-[#6C43E0] w-4"></i> {{ $sp->default_room ?? 'غير محددة' }}</p>
                            <p><i class="fa-solid fa-briefcase text-[#FFB03A] w-4"></i> {{ $sp->experience_years }} سنوات خبرة</p>
                        </td>
                        <td>
                            @if(!empty($sp->work_days) && is_array($sp->work_days))
                            <div class="flex flex-wrap gap-1 max-w-[160px]">
                                @foreach($sp->work_days as $d)
                                <span class="tk-tag text-[11px] py-0.5 px-2.5">{{ $d }}</span>
                                @endforeach
                            </div>
                            @else
                            <span class="text-xs text-[#55507A]">-</span>
                            @endif
                        </td>
                        <td>
                            @if($sp->status === 'active')
                                <span class="tk-tag ok">نشط</span>
                            @elseif($sp->status === 'on_leave')
                                <span class="tk-tag warn">إجازة</span>
                            @else
                                <span class="tk-tag bad">موقوف</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="flex justify-center items-center gap-2">
                                <a href="{{ route('specialists.show', $sp) }}" class="tk-btn soft sm">عرض الملف</a>
                                <a href="{{ route('specialists.edit', $sp) }}" class="tk-btn sun sm px-3" title="تعديل">
                                    <i class="fa-solid fa-pen text-xs"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-[#55507A]">
                            <i class="fa-solid fa-user-doctor text-4xl mb-3 text-[#C7B2FF]"></i>
                            <p class="font-bold text-sm">لا يوجد أخصائيين يطابقون بحثك.</p>
                            <a href="{{ route('specialists.create') }}" class="tk-btn mt-4">+ إضافة أخصائي جديد</a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($specialists->hasPages())
        <div class="pt-3 border-t border-[#F0EBFA]">
            {{ $specialists->links() }}
        </div>
        @endif
    </div>

</div>
@endsection
