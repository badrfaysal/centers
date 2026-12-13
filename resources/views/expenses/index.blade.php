@extends('layouts.app')

@section('title', 'المصروفات')

@section('content')
<div x-data="{ showAddModal: false }" class="space-y-5">

    <!-- Header -->
    <div class="tk-head">
        <div>
            <h1>المصروفات</h1>
            <p>تسجيل ومتابعة مصروفات المركز</p>
        </div>
        <button type="button" @click="showAddModal = true" class="tk-btn sun">
            + إضافة مصروف
        </button>
    </div>

    @if(session('success'))
        <div class="bg-[#D5F7EA] text-[#075A41] px-5 py-3.5 rounded-2xl font-bold text-sm flex items-center gap-3">
            <i class="fa-solid fa-circle-check text-lg"></i>
            <p class="m-0">{{ session('success') }}</p>
        </div>
    @endif

    @if($errors->any())
        <div class="bg-[#FFE0DC] text-[#8F1F14] px-5 py-3.5 rounded-2xl text-sm">
            <div class="flex items-center gap-2 mb-1 font-bold">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span>يرجى تصحيح الأخطاء التالية:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 pr-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Stats -->
    <div class="tk-stats">
        <div class="tk-stat">مصروفات الشهر الحالي<b>{{ number_format($thisMonthExpenses, 2) }} <span class="text-lg">{{ $settings['currency'] }}</span></b></div>
        <div class="tk-stat">إجمالي المصروفات<b>{{ number_format($totalExpenses, 2) }} <span class="text-lg">{{ $settings['currency'] }}</span></b></div>
    </div>

    <!-- Chart Row -->
    @if($expensesChartData->count() > 0)
    <div class="tk-card">
        <h2 class="text-[18px] font-extrabold text-[#221A45] m-0">توزيع المصروفات (أعلى الفئات)</h2>
        <div class="relative h-48 w-full max-w-4xl mx-auto">
            <canvas id="expensesChart"></canvas>
        </div>
    </div>
    @endif

    <!-- Filter & Table -->
    <div class="tk-card">
        <form action="{{ route('expenses.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
            <div class="relative flex-1 min-w-[220px]">
                <i class="fa-solid fa-search absolute right-4 top-1/2 -translate-y-1/2 text-[#55507A]"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="ابحث في بيان المصروف..." class="tk-field w-full pr-10 rounded-full">
            </div>
            <button type="submit" class="tk-btn">تصفية</button>
            @if(request('search'))
                <a href="{{ route('expenses.index') }}" class="tk-btn soft">إلغاء</a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="tk-table min-w-[680px]">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>التاريخ</th>
                        <th>البيان</th>
                        <th>المبلغ</th>
                        <th>ملاحظات</th>
                        <th class="text-center">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expenses as $index => $expense)
                    <tr>
                        <td class="text-[#55507A] font-bold">{{ $index + 1 }}</td>
                        <td class="font-mono text-[#55507A] whitespace-nowrap">{{ $expense->expense_date->format('Y-m-d') }}</td>
                        <td class="font-extrabold text-[#221A45]">{{ $expense->statement }}</td>
                        <td>
                            <span class="tk-tag bad whitespace-nowrap">
                                {{ number_format($expense->amount, 2) }} {{ $settings['currency'] }}
                            </span>
                        </td>
                        <td class="text-[#55507A] text-xs">{{ $expense->notes ?? '---' }}</td>
                        <td class="text-center">
                            <form action="{{ route('expenses.destroy', $expense->id) }}" method="POST" class="inline-block" onsubmit="return confirm('هل أنت متأكد من حذف هذا المصروف؟');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="tk-btn red sm px-3" title="حذف المصروف">
                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-[#55507A]">
                            <i class="fa-solid fa-money-bill-transfer text-4xl text-[#C7B2FF] mb-2"></i>
                            <p class="font-bold">لسه مفيش مصروفات مسجلة</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($expenses->hasPages())
        <div class="pt-3 border-t border-[#F0EBFA]">
            {{ $expenses->appends(request()->query())->links() }}
        </div>
        @endif
    </div>

    <!-- Add Expense Modal -->
    <div x-show="showAddModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#221A45]/55 backdrop-blur-xs">
        <div @click.outside="showAddModal = false" class="bg-white rounded-[28px] shadow-2xl w-full max-w-lg overflow-hidden">
            <div class="tk-modal-head">
                <h3 class="text-[18px] font-extrabold text-white m-0">إضافة مصروف</h3>
                <button type="button" @click="showAddModal = false" class="tk-btn white sm">إغلاق</button>
            </div>

            <form action="{{ route('expenses.store') }}" method="POST" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-bold text-[#221A45] mb-1">بيان المصروف (التصنيف) <span class="text-[#8F1F14]">*</span></label>
                    <input type="text" name="statement" list="expense-categories" value="{{ old('statement') }}" required placeholder="اختر تصنيفاً أو اكتب تصنيفاً جديداً..." class="tk-field w-full">
                    <datalist id="expense-categories">
                        @foreach(\App\Http\Controllers\SettingController::getDropdownList('expense_categories') as $cat)
                            <option value="{{ $cat }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-[#221A45] mb-1">المبلغ ({{ $settings['currency'] }}) <span class="text-[#8F1F14]">*</span></label>
                        <input type="number" name="amount" value="{{ old('amount') }}" required min="0.01" step="0.01" class="tk-field w-full font-bold">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-[#221A45] mb-1">التاريخ <span class="text-[#8F1F14]">*</span></label>
                        <input type="date" name="expense_date" value="{{ old('expense_date', date('Y-m-d')) }}" required class="tk-field w-full">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-[#221A45] mb-1">ملاحظات (اختياري)</label>
                    <textarea name="notes" rows="3" class="tk-field w-full resize-none">{{ old('notes') }}</textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" @click="showAddModal = false" class="tk-btn soft">إلغاء</button>
                    <button type="submit" class="tk-btn">حفظ المصروف</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('expensesChart');
        if (ctx) {
            const chartData = @json($expensesChartData);
            const labels = chartData.map(item => item.statement);
            const data = chartData.map(item => item.total);
            const bgColors = ['#6C43E0', '#FFD166', '#FF8F82', '#7CD4FF', '#5EE0B5', '#FF9BC4', '#FFB03A'];

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'المبلغ ({{ $settings["currency"] }})',
                        data: data,
                        backgroundColor: bgColors,
                        borderRadius: 12,
                        barPercentage: 0.6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            titleFont: { family: "'Baloo Bhaijaan 2', sans-serif" },
                            bodyFont: { family: "'Baloo Bhaijaan 2', sans-serif" }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(108, 67, 224, 0.08)' },
                            ticks: { font: { family: "'Baloo Bhaijaan 2', sans-serif" } }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { family: "'Baloo Bhaijaan 2', sans-serif", weight: 'bold' } }
                        }
                    }
                }
            });
        }
    });
</script>
@endpush
@endsection
