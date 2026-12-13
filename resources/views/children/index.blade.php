@extends('layouts.app')

@section('title', 'ملفات الأطفال')

@section('content')
<div class="space-y-5" x-data="{
    selectedChild: null,
    selectedDiagnoses: [],
    showDetailsModal: false,
    openModal(child) {
        this.selectedChild = child;
        try {
            this.selectedDiagnoses = JSON.parse(child.initial_diagnosis);
            if (!Array.isArray(this.selectedDiagnoses)) {
                this.selectedDiagnoses = [child.initial_diagnosis];
            }
        } catch(e) {
            this.selectedDiagnoses = child.initial_diagnosis ? child.initial_diagnosis.split('\n') : [];
        }
        this.showDetailsModal = true;
    }
}">

    <!-- الترويسة -->
    <div class="tk-head">
        <div>
            <h1>ملفات الأطفال</h1>
            <p>البيانات والتشخيصات المستقلة ومتابعة الحضور والأدوية</p>
        </div>
        <a href="{{ route('children.create') }}" class="tk-btn sun">
            + تسجيل طفل جديد
        </a>
    </div>

    @if(session('success'))
    <div class="bg-[#D5F7EA] text-[#075A41] px-5 py-3.5 rounded-2xl text-sm font-bold flex items-center gap-3">
        <i class="fa-solid fa-circle-check text-lg"></i>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    <!-- بطاقات الإحصائيات -->
    <div class="tk-stats">
        <div class="tk-stat">إجمالي الأطفال<b>{{ $totalChildren }}</b></div>
        <div class="tk-stat">بالخطة النشطة<b>{{ $activeChildren }}</b></div>
        <div class="tk-stat">تذكيرات واتساب<b>{{ $activeChildren }}</b></div>
    </div>

    <!-- شريط البحث والفلترة -->
    <x-filter-bar
        search-placeholder="ابحث باسم الطفل، كود الطفل، أو هاتف ولي الأمر..."
        route="{{ route('children.index') }}"
        :filters="[
            'diagnosis_category' => [
                'label' => 'التصنيف',
                'options' => [
                    'speech' => 'تخاطب ونطق',
                    'autism' => 'طيف توحد (ASD)',
                    'adhd' => 'فرط حركة وتشتت (ADHD)',
                    'hearing' => 'ضعف سمعي وقوقعة'
                ]
            ],
            'status' => [
                'label' => 'الحالة',
                'options' => [
                    'active' => 'نشط',
                    'inactive' => 'غير نشط'
                ]
            ]
        ]"
        :sort-options="[
            'created_at' => 'تاريخ الإضافة',
            'name' => 'اسم الطفل',
            'birth_date' => 'تاريخ الميلاد'
        ]"
    />

    <!-- جدول قائمة الأطفال -->
    <div class="tk-card">
        <div class="overflow-x-auto">
            <table class="tk-table min-w-[820px]">
                <thead>
                    <tr>
                        <th>الطفل</th>
                        <th>العمر</th>
                        <th>ولي الأمر</th>
                        <th>التشخيص</th>
                        <th>الأخصائي</th>
                        <th class="text-center">الحضور</th>
                        <th>الحالة</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>
                <tbody class="font-medium">
                    @forelse($children as $child)
                    <tr>
                        <td>
                            <div class="flex items-center gap-2.5">
                                <span class="tk-ava">{{ mb_substr($child->name, 0, 1) }}</span>
                                <div>
                                    <a href="{{ route('children.show', $child) }}" class="font-extrabold text-[#221A45] hover:text-[#6C43E0] transition block">
                                        {{ $child->name }}
                                    </a>
                                    <span class="font-mono text-[12px] text-[#55507A]">{{ $child->code }}</span>
                                </div>
                            </div>
                        </td>

                        <td class="whitespace-nowrap text-xs">
                            <p class="font-bold text-[#221A45]">زمني: {{ $child->age_text }}</p>
                            @if($child->mental_age)
                            <p class="text-[11px] font-semibold text-[#6C43E0]">عقلي: {{ $child->mental_age }}</p>
                            @endif
                            <p class="text-[11px] text-[#55507A] mt-0.5">
                                @if($child->gender === 'female')
                                    <i class="fa-solid fa-venus text-[#FF9BC4] ml-1"></i> أنثى
                                @else
                                    <i class="fa-solid fa-mars text-[#7CD4FF] ml-1"></i> ذكر
                                @endif
                            </p>
                        </td>

                        <td class="whitespace-nowrap text-xs">
                            <p class="font-bold text-[#221A45]">{{ $child->parent_name }} <span class="text-[11px] text-[#55507A] font-normal">({{ $child->parent_relation }})</span></p>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                <span class="font-mono text-[#55507A] font-bold">{{ $child->phone }}</span>
                                <a href="https://wa.me/2{{ $child->phone }}" target="_blank" class="w-6 h-6 rounded-full bg-[#D5F7EA] text-[#075A41] hover:opacity-80 flex items-center justify-center text-[11px] transition" title="واتساب مباشر">
                                    <i class="fa-brands fa-whatsapp"></i>
                                </a>
                            </div>
                        </td>

                        <td class="text-xs max-w-xs">
                            <div class="flex flex-wrap gap-1">
                                @foreach($child->diagnoses_list as $diag)
                                <span class="tk-tag text-[11px]">{{ $diag }}</span>
                                @endforeach
                            </div>
                            @if($child->neurologist_name)
                            <p class="text-[11px] text-[#0A4A6E] font-medium mt-1 truncate">
                                <i class="fa-solid fa-user-doctor text-[10px]"></i> {{ $child->neurologist_name }}
                            </p>
                            @endif
                        </td>

                        <td class="text-xs font-bold text-[#221A45]">
                            {{ $child->main_specialist ?? 'غير محدد' }}
                        </td>

                        <td class="text-xs">
                            @php
                                $c_schedules = $child->sessionSchedules()->get();
                                $c_att = $c_schedules->where('attendance_status', 'attended')->count();
                                $c_exc = $c_schedules->filter(function($s) { return $s->status === 'cancelled' || str_contains($s->notes ?? '', 'اعتذار'); })->count();
                                $c_abs = max(0, $c_schedules->where('attendance_status', 'absent')->count() - $c_exc);
                                $c_tot = $c_att + $c_abs + $c_exc;
                                $c_att_pct = $c_tot > 0 ? round(($c_att / $c_tot) * 100) : 0;
                                $c_abs_pct = $c_tot > 0 ? round(($c_abs / $c_tot) * 100) : 0;
                            @endphp
                            @if($c_tot > 0)
                                <div class="flex flex-col gap-1 items-center">
                                    <div class="flex items-center gap-1.5 w-full max-w-[85px]" title="حضور">
                                        <div class="w-full bg-[#EEE8FF] rounded-full h-2">
                                            <div class="bg-[#12C2A0] h-2 rounded-full" style="width: {{ $c_att_pct }}%"></div>
                                        </div>
                                        <span class="font-bold text-[#075A41] text-[10px] w-8">{{ $c_att_pct }}%</span>
                                    </div>
                                    <div class="flex items-center gap-1.5 w-full max-w-[85px]" title="غياب">
                                        <div class="w-full bg-[#EEE8FF] rounded-full h-2">
                                            <div class="bg-[#FF6F61] h-2 rounded-full" style="width: {{ $c_abs_pct }}%"></div>
                                        </div>
                                        <span class="font-bold text-[#8F1F14] text-[10px] w-8">{{ $c_abs_pct }}%</span>
                                    </div>
                                </div>
                            @else
                                <div class="text-center">
                                    <span class="tk-tag text-[11px]">لا يوجد</span>
                                </div>
                            @endif
                        </td>

                        <td class="whitespace-nowrap">
                            @if($child->status === 'active')
                                <span class="tk-tag ok">نشط</span>
                            @elseif($child->status === 'on_hold')
                                <span class="tk-tag warn">معلق</span>
                            @else
                                <span class="tk-tag">منتهي</span>
                            @endif
                        </td>

                        <td class="whitespace-nowrap">
                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('children.show', $child) }}" class="tk-btn soft sm" title="عرض بروفايل الطفل الشامل">
                                    عرض الملف
                                </a>
                                <a href="{{ route('children.edit', $child) }}" class="tk-btn sun sm px-3" title="تعديل بيانات الطفل">
                                    <i class="fa-solid fa-pen-to-square text-xs"></i>
                                </a>
                                <button type="button" @click="openModal({{ json_encode($child) }})" class="tk-btn soft sm px-3" title="معاينة سريعة">
                                    <i class="fa-regular fa-eye text-xs"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center text-[#55507A]">
                            <i class="fa-solid fa-child-reaching text-3xl mb-2 text-[#C7B2FF]"></i>
                            <p class="font-bold">لا يوجد أطفال مسجلين حالياً تطابق معايير البحث.</p>
                            <a href="{{ route('children.create') }}" class="tk-btn mt-3 inline-flex">+ تسجيل طفل جديد الآن</a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($children->hasPages())
        <div class="pt-3 border-t border-[#F0EBFA]">
            {{ $children->links() }}
        </div>
        @endif
    </div>

    <!-- نافذة المعاينة الطبية السريعة -->
    <div x-show="showDetailsModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#221A45]/55 backdrop-blur-xs">
        <div @click.outside="showDetailsModal = false" class="bg-white rounded-[28px] shadow-2xl max-w-lg w-full overflow-hidden">
            <div class="tk-modal-head">
                <div>
                    <h4 class="font-extrabold text-[18px] text-white m-0" x-text="selectedChild ? selectedChild.name : ''"></h4>
                    <p class="text-xs font-mono text-[#FFD166] font-bold mt-0.5" x-text="selectedChild ? selectedChild.code : ''"></p>
                </div>
                <button type="button" @click="showDetailsModal = false" class="tk-btn white sm">إغلاق</button>
            </div>

            <div class="p-6 space-y-3.5 text-xs">
                <div class="grid grid-cols-2 gap-3 p-3.5 bg-[#FFF6EA] rounded-2xl">
                    <div>
                        <span class="text-[#55507A] font-bold block text-[11px]">تاريخ الميلاد (الزمني):</span>
                        <span class="font-extrabold text-[#221A45]" x-text="selectedChild ? selectedChild.birth_date : ''"></span>
                    </div>
                    <div>
                        <span class="text-[#55507A] font-bold block text-[11px]">العمر العقلي / اللغوي:</span>
                        <span class="font-extrabold text-[#6C43E0]" x-text="selectedChild && selectedChild.mental_age ? selectedChild.mental_age : 'غير مسجل'"></span>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <span class="text-[#55507A] font-bold block text-[11px]">قائمة التشخيصات الطبية المستقلة:</span>
                    <div class="space-y-1.5">
                        <template x-for="(dItem, dIdx) in selectedDiagnoses" :key="dIdx">
                            <div class="flex items-center gap-2 p-2.5 rounded-2xl bg-[#EEE8FF] text-[#3C1F94] font-bold">
                                <span class="w-5 h-5 rounded-full bg-white text-[#3C1F94] flex items-center justify-center text-[10px]" x-text="dIdx + 1"></span>
                                <span x-text="dItem"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="space-y-1">
                    <span class="text-[#55507A] font-bold block text-[11px]"><i class="fa-solid fa-user-doctor ml-1 text-[#6C43E0]"></i> طبيب المخ والأعصاب المتابع:</span>
                    <p class="p-3 rounded-2xl bg-[#E4F6FF] text-[#052F47] font-bold" x-text="selectedChild && selectedChild.neurologist_name ? selectedChild.neurologist_name : 'لا يوجد طبيب مخ وأعصاب مسجل'"></p>
                </div>

                <div class="space-y-1">
                    <span class="text-[#55507A] font-bold block text-[11px]"><i class="fa-solid fa-pills ml-1 text-[#FFB03A]"></i> الأدوية والعلاجات الحالية:</span>
                    <p class="p-3 rounded-2xl bg-[#FFF0C9] text-[#3A2500] font-semibold" x-text="selectedChild && selectedChild.current_medications ? selectedChild.current_medications : 'لا يتناول أدوية حالية'"></p>
                </div>

                <div class="space-y-1">
                    <span class="text-[#55507A] font-bold block text-[11px]"><i class="fa-solid fa-brain ml-1 text-[#6C43E0]"></i> اختبارات ومقاييس الذكاء السابقة:</span>
                    <p class="p-3 rounded-2xl bg-[#EEE8FF] text-[#3C1F94] font-semibold" x-text="selectedChild && selectedChild.iq_tests_history ? selectedChild.iq_tests_history : 'لم تسجل اختبارات ذكاء سابقة'"></p>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
