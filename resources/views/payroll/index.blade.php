@extends('layouts.app')

@section('title', 'إدارة المرتبات والموظفين')

@section('content')
<div class="space-y-5" x-data="{
    showAddModal: false,
    calculateNet(id) {
        let base = parseFloat(document.getElementById('base_' + id).value) || 0;
        let bonus = parseFloat(document.getElementById('bonus_' + id).value) || 0;
        let advance = parseFloat(document.getElementById('advance_' + id).value) || 0;
        let net = base + bonus - advance;
        document.getElementById('net_' + id).innerText = net.toFixed(2);

        let el = document.getElementById('net_' + id);
        if(net < 0) {
            el.classList.add('text-[#8F1F14]');
            el.classList.remove('text-[#075A41]');
        } else {
            el.classList.add('text-[#075A41]');
            el.classList.remove('text-[#8F1F14]');
        }

        this.calculateTotal();
    },
    calculateTotal() {
        let total = 0;
        document.querySelectorAll('.net-amount').forEach(function(el) {
            total += parseFloat(el.innerText) || 0;
        });
        document.getElementById('grand_total').innerText = total.toFixed(2);
    }
}">

    <!-- Header -->
    <div class="tk-head">
        <div>
            <h1>صرف المرتبات</h1>
            <p>كشف مرتبات شهر {{ $currentMonth }} لسنة {{ $currentYear }}</p>
        </div>
        <button @click="showAddModal = true" type="button" class="tk-btn sun">
            + إضافة موظف
        </button>
    </div>

    @if(session('success'))
        <div class="bg-[#D5F7EA] text-[#075A41] px-5 py-3.5 rounded-2xl font-bold text-sm flex items-center gap-3">
            <i class="fa-solid fa-circle-check text-lg"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Hidden delete forms for employees (avoid nested forms) -->
    @foreach($employees as $employee)
        <form id="delete-emp-{{ $employee->id }}" action="{{ route('employees.destroy', $employee->id) }}" method="POST" class="hidden">
            @csrf @method('DELETE')
        </form>
    @endforeach

    <!-- Main Card -->
    <div class="tk-card">
        <form action="{{ route('payroll.payAll') }}" method="POST" id="payrollForm" class="space-y-4">
            @csrf

            <div class="overflow-x-auto">
                <table class="tk-table min-w-[760px]">
                    <thead>
                        <tr>
                            <th>الموظف / الأخصائي</th>
                            <th>نوع الراتب</th>
                            <th>الأساسي</th>
                            <th>المكافأة (+)</th>
                            <th>الخصم / السلفة (-)</th>
                            <th class="text-center">الصافي</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Specialists -->
                        @forelse($specialists as $specialist)
                        <tr>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <span class="tk-ava">{{ mb_substr($specialist->name, 0, 1) }}</span>
                                    <div>
                                        <strong class="text-[#221A45] block">{{ $specialist->name }}</strong>
                                        <span class="text-xs text-[#55507A]">أخصائي - {{ $specialist->phone }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="tk-tag {{ $specialist->salary_type === 'per_session' ? 'warn' : '' }}">
                                    {{ $specialist->salary_type === 'per_session' ? 'بالجلسة' : 'شهري ثابت' }}
                                </span>
                                @if($specialist->notes)
                                <p class="text-xs text-[#55507A] mt-1">{{ $specialist->notes }}</p>
                                @endif
                            </td>
                            <td>
                                <input type="number"
                                       name="payroll[{{ $specialist->id }}][base_salary]"
                                       id="base_s_{{ $specialist->id }}"
                                       value="{{ $specialist->calculated_salary }}"
                                       min="0" step="0.01"
                                       @input="calculateNet('s_' + {{ $specialist->id }})"
                                       class="tk-field w-28 font-bold">
                            </td>
                            <td>
                                <input type="number"
                                       name="payroll[{{ $specialist->id }}][bonus]"
                                       id="bonus_s_{{ $specialist->id }}"
                                       value="0"
                                       min="0" step="0.01"
                                       @input="calculateNet('s_' + {{ $specialist->id }})"
                                       class="tk-field w-24 font-bold text-[#075A41]" style="border-color: #5EE0B5;">
                            </td>
                            <td>
                                <input type="number"
                                       name="payroll[{{ $specialist->id }}][advance]"
                                       id="advance_s_{{ $specialist->id }}"
                                       value="0"
                                       min="0" step="0.01"
                                       @input="calculateNet('s_' + {{ $specialist->id }})"
                                       class="tk-field w-24 font-bold text-[#8F1F14]" style="border-color: #FF8F82;">
                            </td>
                            <td class="text-center">
                                <span class="text-lg font-extrabold text-[#075A41] net-amount" id="net_s_{{ $specialist->id }}">{{ number_format($specialist->calculated_salary, 2, '.', '') }}</span>
                                <span class="text-xs text-[#55507A]">{{ $settings['currency'] }}</span>
                            </td>
                        </tr>
                        @empty
                        @endforelse

                        <!-- Employees -->
                        @forelse($employees as $employee)
                        <tr>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <span class="tk-ava" style="background: #7CD4FF; color: #052F47;">{{ mb_substr($employee->name, 0, 1) }}</span>
                                    <div>
                                        <strong class="text-[#221A45] block">{{ $employee->name }}</strong>
                                        <span class="text-xs text-[#55507A]">{{ $employee->job_title }} - {{ $employee->phone }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <span class="tk-tag">شهري ثابت</span>
                                    <button type="submit" form="delete-emp-{{ $employee->id }}" onclick="return confirm('هل أنت متأكد من حذف هذا الموظف؟')" class="text-[#8F1F14] hover:opacity-75 text-xs" title="حذف الموظف">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                                @if($employee->notes)
                                <p class="text-xs text-[#55507A] mt-1">{{ $employee->notes }}</p>
                                @endif
                            </td>
                            <td>
                                <input type="number"
                                       name="employees_payroll[{{ $employee->id }}][base_salary]"
                                       id="base_e_{{ $employee->id }}"
                                       value="{{ $employee->calculated_salary }}"
                                       min="0" step="0.01"
                                       @input="calculateNet('e_' + {{ $employee->id }})"
                                       class="tk-field w-28 font-bold">
                            </td>
                            <td>
                                <input type="number"
                                       name="employees_payroll[{{ $employee->id }}][bonus]"
                                       id="bonus_e_{{ $employee->id }}"
                                       value="0"
                                       min="0" step="0.01"
                                       @input="calculateNet('e_' + {{ $employee->id }})"
                                       class="tk-field w-24 font-bold text-[#075A41]" style="border-color: #5EE0B5;">
                            </td>
                            <td>
                                <input type="number"
                                       name="employees_payroll[{{ $employee->id }}][advance]"
                                       id="advance_e_{{ $employee->id }}"
                                       value="0"
                                       min="0" step="0.01"
                                       @input="calculateNet('e_' + {{ $employee->id }})"
                                       class="tk-field w-24 font-bold text-[#8F1F14]" style="border-color: #FF8F82;">
                            </td>
                            <td class="text-center">
                                <span class="text-lg font-extrabold text-[#075A41] net-amount" id="net_e_{{ $employee->id }}">{{ number_format($employee->calculated_salary, 2, '.', '') }}</span>
                                <span class="text-xs text-[#55507A]">{{ $settings['currency'] }}</span>
                            </td>
                        </tr>
                        @empty
                        @endforelse

                        @if($specialists->count() == 0 && $employees->count() == 0)
                        <tr>
                            <td colspan="6" class="py-12 text-center text-[#55507A]">
                                <i class="fa-solid fa-users text-4xl text-[#C7B2FF] mb-2"></i>
                                <p class="font-bold">لا يوجد موظفين مسجلين حالياً</p>
                            </td>
                        </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            @if($specialists->count() > 0 || $employees->count() > 0)
            <div class="pt-3 border-t border-[#F0EBFA] flex flex-wrap justify-between items-center gap-4">
                <div class="flex items-center gap-2 text-lg font-extrabold text-[#221A45]">
                    <span>الإجمالي:</span>
                    <span class="text-2xl text-[#0F7A58]" id="grand_total">0.00</span>
                    <span class="text-sm text-[#55507A]">{{ $settings['currency'] }}</span>
                </div>

                <button type="submit" onclick="return confirm('هل أنت متأكد من صرف جميع المرتبات للموظفين أعلاه وإدراجها في المصروفات؟')" class="tk-btn green px-8">
                    <i class="fa-solid fa-check-double text-xs"></i>
                    <span>صرف كل المرتبات</span>
                </button>
            </div>
            @endif
        </form>
    </div>

    <!-- Add Employee Modal -->
    <div x-show="showAddModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#221A45]/55 backdrop-blur-sm">
        <div @click.away="showAddModal = false" class="bg-white rounded-[28px] shadow-2xl w-full max-w-md overflow-hidden">
            <div class="tk-modal-head">
                <h3 class="text-[18px] font-extrabold text-white m-0">إضافة موظف للمرتبات</h3>
                <button type="button" @click="showAddModal = false" class="tk-btn white sm">إغلاق</button>
            </div>
            <form action="{{ route('employees.store') }}" method="POST" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="block font-bold text-sm text-[#221A45] mb-1">اسم الموظف <span class="text-[#8F1F14]">*</span></label>
                    <input type="text" name="name" required class="tk-field w-full">
                </div>
                <div>
                    <label class="block font-bold text-sm text-[#221A45] mb-1">المسمى الوظيفي <span class="text-[#8F1F14]">*</span></label>
                    <input type="text" name="job_title" required placeholder="مثال: عامل نظافة، موظف استقبال..." class="tk-field w-full">
                </div>
                <div>
                    <label class="block font-bold text-sm text-[#221A45] mb-1">الراتب الشهري ({{ $settings['currency'] }}) <span class="text-[#8F1F14]">*</span></label>
                    <input type="number" name="salary" min="0" step="0.01" required class="tk-field w-full">
                </div>
                <div>
                    <label class="block font-bold text-sm text-[#221A45] mb-1">رقم الهاتف</label>
                    <input type="text" name="phone" class="tk-field w-full">
                </div>
                <button type="submit" class="tk-btn green w-full">إضافة الموظف</button>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        let total = 0;
        document.querySelectorAll('.net-amount').forEach(function(el) {
            total += parseFloat(el.innerText) || 0;
        });
        const gt = document.getElementById('grand_total');
        if (gt) gt.innerText = total.toFixed(2);
    });
</script>
@endpush
@endsection
