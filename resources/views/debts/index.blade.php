@extends('layouts.app')

@section('title', 'ديون أولياء الأمور')

@section('content')
<div x-data="{
    showPayModal: false,
    payInvoiceId: null,
    payInvoiceNumber: '',
    payMaxAmount: 0,
    payAmount: 0,
    debtSearch: '',
    openModal(id, number, maxAmount) {
        this.payInvoiceId = id;
        this.payInvoiceNumber = number;
        this.payMaxAmount = maxAmount;
        this.payAmount = maxAmount;
        this.showPayModal = true;
    }
}" class="space-y-5">

    <!-- Header -->
    <div class="tk-head">
        <div>
            <h1>ديون أولياء الأمور</h1>
            <p>الديون المعلقة ومتابعة السداد والتحصيل</p>
        </div>
        <a href="{{ route('finances.index') }}" class="tk-btn white">
            <i class="fa-solid fa-file-invoice text-xs"></i>
            <span>الفواتير</span>
        </a>
    </div>

    @if(session('success'))
        <div class="bg-[#D5F7EA] text-[#075A41] px-5 py-3.5 rounded-2xl font-bold text-sm flex items-center gap-3">
            <i class="fa-solid fa-circle-check text-lg"></i>
            <p class="m-0">{{ session('success') }}</p>
        </div>
    @endif

    <!-- Stats -->
    <div class="tk-stats">
        <div class="tk-stat">إجمالي الديون<b>{{ number_format($totalDebts ?? 0, 2) }} <span class="text-lg">{{ $settings['currency'] ?? 'ج.م' }}</span></b></div>
        <div class="tk-stat">أولياء أمور مدينين<b>{{ $parentsCount ?? 0 }}</b></div>
    </div>

    <!-- Search Bar -->
    <div class="tk-card">
        <div class="relative">
            <i class="fa-solid fa-search absolute right-4 top-1/2 -translate-y-1/2 text-[#55507A]"></i>
            <input type="text" x-model="debtSearch" placeholder="ابحث باسم ولي الأمر أو الطفل أو رقم الفاتورة..." class="tk-field w-full pr-10 rounded-full">
        </div>
    </div>

    <!-- Main Content -->
    <div class="space-y-5">
        @forelse($debtsByParent ?? [] as $parentName => $invoices)
            @php
                $parentTotalDebt = $invoices->sum('remaining_amount');
                $searchBlob = mb_strtolower($parentName . ' ' . $invoices->pluck('child_name')->implode(' ') . ' ' . $invoices->pluck('invoice_number')->implode(' '));
            @endphp
            <div class="tk-card" x-show="!debtSearch.trim() || @js($searchBlob).includes(debtSearch.trim().toLowerCase())">
                <div class="flex flex-wrap justify-between items-center gap-3 pb-3 border-b border-[#F0EBFA]">
                    <div class="flex items-center gap-2.5">
                        <span class="tk-ava">{{ mb_substr($parentName, 0, 1) }}</span>
                        <h2 class="text-[20px] font-extrabold text-[#221A45] m-0">{{ $parentName }}</h2>
                    </div>
                    <span class="tk-tag bad text-sm px-4 py-1.5">
                        إجمالي الدين: {{ number_format($parentTotalDebt, 2) }} {{ $settings['currency'] ?? 'ج.م' }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="tk-table min-w-[740px]">
                        <thead>
                            <tr>
                                <th>رقم الفاتورة</th>
                                <th>الطفل</th>
                                <th>الأخصائي</th>
                                <th>الصافي</th>
                                <th>المدفوع</th>
                                <th>المتبقي</th>
                                <th>التاريخ</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($invoices as $invoice)
                                <tr>
                                    <td>
                                        <a href="{{ route('finances.show', $invoice->id) }}" class="text-[#6C43E0] font-extrabold hover:underline">
                                            #{{ $invoice->invoice_number }}
                                        </a>
                                    </td>
                                    <td class="font-bold">{{ $invoice->child_name }}</td>
                                    <td class="text-[#55507A]">{{ $invoice->specialist_name }}</td>
                                    <td class="font-semibold">{{ number_format($invoice->net_amount, 2) }}</td>
                                    <td><span class="tk-tag ok">{{ number_format($invoice->paid_amount, 2) }}</span></td>
                                    <td><span class="tk-tag bad">{{ number_format($invoice->remaining_amount, 2) }}</span></td>
                                    <td class="font-mono text-xs text-[#55507A]">{{ $invoice->invoice_date->format('Y-m-d') }}</td>
                                    <td>
                                        <button type="button"
                                            @click="openModal({{ $invoice->id }}, '{{ $invoice->invoice_number }}', {{ $invoice->remaining_amount }})"
                                            class="tk-btn green sm">
                                            <i class="fa-solid fa-money-bill-wave text-xs"></i>
                                            <span>تسديد</span>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="tk-card items-center py-12 text-center">
                <div class="w-20 h-20 bg-[#D5F7EA] text-[#075A41] rounded-full flex items-center justify-center mb-2 text-4xl">
                    <i class="fa-solid fa-check-double"></i>
                </div>
                <h3 class="text-xl font-extrabold text-[#221A45]">لا توجد ديون معلقة</h3>
                <p class="text-[#55507A] text-sm">جميع أولياء الأمور قاموا بتسديد التزاماتهم المالية، عمل رائع!</p>
            </div>
        @endforelse
    </div>

    <!-- Payment Modal -->
    <div x-show="showPayModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#221A45]/55 backdrop-blur-xs">
        <div @click.outside="showPayModal = false" class="bg-white rounded-[28px] shadow-2xl w-full max-w-md overflow-hidden">
            <div class="tk-modal-head">
                <h3 class="text-[18px] font-extrabold text-white m-0" x-text="'تسديد دين على فاتورة #' + payInvoiceNumber"></h3>
                <button type="button" @click="showPayModal = false" class="tk-btn white sm">إغلاق</button>
            </div>

            <form :action="'{{ url('debts') }}/' + payInvoiceId + '/pay'" method="POST" class="p-6 space-y-4">
                @csrf
                <div class="bg-[#FFE0DC] text-[#8F1F14] p-4 rounded-2xl flex justify-between items-center font-bold">
                    <span>المبلغ المتبقي:</span>
                    <div class="text-xl font-extrabold">
                        <span x-text="payMaxAmount"></span>
                        <span class="text-sm">{{ $settings['currency'] ?? 'ج.م' }}</span>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-[#221A45] mb-1.5">المبلغ المراد سداده ({{ $settings['currency'] ?? 'ج.م' }})</label>
                    <input type="number"
                           name="amount"
                           x-model="payAmount"
                           step="0.01"
                           min="0.01"
                           :max="payMaxAmount"
                           required
                           class="tk-field w-full font-extrabold">
                    <p class="text-xs text-[#55507A] mt-1.5">يمكنك دفع المبلغ جزئياً أو كلياً.</p>
                </div>

                <div class="pt-2 flex items-center gap-2">
                    <button type="submit" class="tk-btn green flex-1">تأكيد الدفع</button>
                    <button type="button" @click="showPayModal = false" class="tk-btn soft flex-1">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
