@extends('layouts.app')
@section('title', 'الماليات والفواتير')

@section('content')
<div class="space-y-5" dir="rtl" x-data="{
    refundModalOpen: false,
    refundInvoiceId: null,
    refundInvoiceNumber: '',
    refundChildName: '',
    refundMaxAmount: 0,
    refundAmount: 0,
    refundReason: '',
    openRefundModal(id, number, childName, maxAmt, sessionPrice) {
        this.refundInvoiceId = id;
        this.refundInvoiceNumber = number;
        this.refundChildName = childName;
        this.refundMaxAmount = parseFloat(maxAmt) || 0;
        const sp = parseFloat(sessionPrice) || 0;
        this.refundAmount = (sp > 0 && sp < this.refundMaxAmount) ? sp : this.refundMaxAmount;
        this.refundReason = '';
        this.refundModalOpen = true;
    }
}">
    <!-- Header -->
    <div class="tk-head">
        <div>
            <h1>الماليات والفواتير</h1>
            <p>فواتير وإيرادات المركز ومتابعة التحصيل والاستردادات المالية</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('debts.index') }}" class="tk-btn white">
                <i class="fa-solid fa-hand-holding-dollar text-xs"></i>
                <span>ديون أولياء الأمور</span>
            </a>
            <a href="{{ route('finances.create') }}" class="tk-btn sun">
                + فاتورة جديدة
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-[#D5F7EA] text-[#075A41] px-5 py-3.5 rounded-2xl text-sm font-bold flex items-center gap-3">
            <i class="fa-solid fa-circle-check text-lg"></i>
            <p class="m-0">{{ session('success') }}</p>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-[#FFE0DC] text-[#8F1F14] px-5 py-3.5 rounded-2xl text-sm font-bold flex items-center gap-3">
            <i class="fa-solid fa-triangle-exclamation text-lg"></i>
            <p class="m-0">{{ session('error') }}</p>
        </div>
    @endif

    <!-- Stats Cards -->
    <div class="tk-stats">
        <div class="tk-stat">إجمالي الإيرادات<b>{{ number_format($totalRevenue ?? 0, 2) }} <span class="text-lg">{{ $settings['currency'] ?? 'ج.م' }}</span></b></div>
        <div class="tk-stat">المبلغ المحصّل<b>{{ number_format($totalPaid ?? 0, 2) }} <span class="text-lg">{{ $settings['currency'] ?? 'ج.م' }}</span></b></div>
        <div class="tk-stat">إجمالي الديون<b>{{ number_format($totalDebts ?? 0, 2) }} <span class="text-lg">{{ $settings['currency'] ?? 'ج.م' }}</span></b></div>
        <div class="tk-stat">إجمالي المستردات<b>{{ number_format($totalRefunded ?? 0, 2) }} <span class="text-lg">{{ $settings['currency'] ?? 'ج.م' }}</span></b></div>
    </div>

    <!-- Filters & Actions -->
    <div class="tk-card">
        <form action="{{ route('finances.index') }}" method="GET" class="flex flex-wrap gap-3 items-center justify-between">
            <div class="flex flex-wrap gap-3 flex-1">
                <div class="relative flex-1 min-w-[220px]">
                    <i class="fa-solid fa-magnifying-glass absolute right-4 top-1/2 -translate-y-1/2 text-[#55507A]"></i>
                    <input type="text" name="search" value="{{ request('search') }}"
                        class="tk-field w-full pr-10 rounded-full"
                        placeholder="ابحث برقم الفاتورة، اسم الطفل، ولي الأمر...">
                </div>

                <select name="status" class="tk-field min-w-[180px] rounded-full">
                    <option value="">جميع الحالات</option>
                    <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>مدفوعة بالكامل</option>
                    <option value="partial" {{ request('status') == 'partial' ? 'selected' : '' }}>مدفوعة جزئياً</option>
                    <option value="unpaid" {{ request('status') == 'unpaid' ? 'selected' : '' }}>غير مدفوعة</option>
                    <option value="refunded" {{ request('status') == 'refunded' ? 'selected' : '' }}>مستردة (ملغاة)</option>
                </select>

                <button type="submit" class="tk-btn">تصفية</button>
                @if(request()->anyFilled(['search', 'status']))
                    <a href="{{ route('finances.index') }}" class="tk-btn red">إلغاء</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="tk-card">
        <div class="overflow-x-auto">
            <table class="tk-table min-w-[920px]">
                <thead>
                    <tr>
                        <th>رقم الفاتورة</th>
                        <th>الطفل</th>
                        <th>الأخصائي</th>
                        <th>الجلسات (المُستهلك/الإجمالي)</th>
                        <th>الصافي</th>
                        <th>المدفوع</th>
                        <th>الباقي</th>
                        <th>الحالة / الاسترداد</th>
                        <th class="text-center">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices as $invoice)
                    <tr class="{{ $invoice->payment_status === 'refunded' ? 'opacity-75' : '' }}">
                        <td>
                            <a href="{{ route('finances.show', $invoice->id) }}" class="font-extrabold text-[#6C43E0] hover:underline flex items-center gap-1.5">
                                #{{ $invoice->invoice_number ?? $invoice->id }}
                            </a>
                            <span class="text-[11px] text-[#55507A] block">{{ $invoice->invoice_date ? $invoice->invoice_date->format('Y-m-d') : '' }}</span>
                        </td>
                        <td>
                            <div class="flex items-center gap-2">
                                <span class="tk-ava w-9 h-9 text-sm">{{ mb_substr($invoice->child->name ?? $invoice->child_name ?? 'ط', 0, 1) }}</span>
                                <div>
                                    <span class="font-bold text-[#221A45] block">{{ $invoice->child->name ?? $invoice->child_name ?? '---' }}</span>
                                    <span class="text-[11px] text-[#55507A]">{{ $invoice->child->parent_name ?? $invoice->parent_name ?? '---' }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="text-[#55507A]">{{ $invoice->specialist->name ?? $invoice->specialist_name ?? '---' }}</td>
                        <td>
                            <span class="tk-tag font-mono text-xs">{{ (int) $invoice->consumed_sessions }} / {{ (int) $invoice->sessions_count }}</span>
                        </td>
                        <td class="font-extrabold text-[#221A45]">{{ number_format($invoice->net_amount, 2) }}</td>
                        <td><span class="tk-tag ok">{{ number_format($invoice->paid_amount, 2) }}</span></td>
                        <td>
                            @if($invoice->remaining_amount > 0)
                                <span class="tk-tag bad">{{ number_format($invoice->remaining_amount, 2) }}</span>
                            @else
                                <span class="tk-tag">0.00</span>
                            @endif
                        </td>
                        <td>
                            @if($invoice->payment_status === 'refunded')
                                <span class="tk-tag bad">مستردة بالكامل</span>
                            @elseif($invoice->payment_status === 'paid')
                                <span class="tk-tag ok">مدفوعة</span>
                            @elseif($invoice->payment_status === 'partial')
                                <span class="tk-tag warn">جزئية</span>
                            @else
                                <span class="tk-tag">غير مدفوعة</span>
                            @endif

                            @if((float) $invoice->refunded_amount > 0)
                                <div class="text-[11px] font-bold text-rose-600 mt-1" title="{{ $invoice->refund_reason }}">
                                    <i class="fa-solid fa-rotate-left"></i>
                                    مسترد: {{ number_format($invoice->refunded_amount, 2) }}
                                    @if($invoice->refund_reason)
                                        <span class="block text-[10px] text-[#55507A] font-medium truncate max-w-[170px]">{{ $invoice->refund_reason }}</span>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="{{ route('finances.show', $invoice->id) }}" class="tk-btn soft sm px-3" title="عرض التفاصيل والطباعة">
                                    <i class="fa-solid fa-eye text-xs"></i>
                                </a>
                                @if(!in_array($invoice->payment_status, ['paid', 'refunded'], true))
                                <a href="{{ route('debts.index', ['search' => $invoice->parent_name]) }}" class="tk-btn sun sm px-3" title="إضافة دفعة / تسديد">
                                    <i class="fa-solid fa-money-bill-wave text-xs"></i>
                                </a>
                                @endif
                                @if((float) $invoice->paid_amount > 0 && $invoice->payment_status !== 'refunded')
                                <button type="button"
                                    @click="openRefundModal({{ $invoice->id }}, @js($invoice->invoice_number ?? $invoice->id), @js($invoice->child->name ?? $invoice->child_name ?? ''), {{ (float) $invoice->paid_amount }}, {{ (float) $invoice->session_price }})"
                                    class="tk-btn red sm px-3" title="استرداد المبلغ (كلي أو جزئي)">
                                    <i class="fa-solid fa-rotate-left text-xs"></i>
                                    <span>استرداد</span>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="py-12 text-center text-[#55507A]">
                            <i class="fa-solid fa-file-invoice-dollar text-4xl text-[#C7B2FF] mb-3"></i>
                            <h3 class="text-lg font-extrabold text-[#221A45] mb-1">لا توجد فواتير</h3>
                            <p class="text-sm">لم يتم العثور على أي فواتير مطابقة لبحثك أو لم يتم إضافة فواتير بعد.</p>
                            <a href="{{ route('finances.create') }}" class="tk-btn mt-4">+ إنشاء أول فاتورة</a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(isset($invoices) && $invoices->hasPages())
        <div class="pt-3 border-t border-[#F0EBFA]">
            {{ $invoices->appends(request()->query())->links() }}
        </div>
        @endif
    </div>

    <!-- مودال استرداد المبلغ وتوثيقه -->
    <div x-show="refundModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-[#221A45]/55 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-[28px] max-w-md w-full overflow-hidden shadow-2xl" @click.away="refundModalOpen = false">
            <div class="tk-modal-head">
                <div>
                    <h3 class="font-extrabold text-lg text-white m-0 flex items-center gap-2">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span>استرداد مبلغ الفاتورة #<span x-text="refundInvoiceNumber"></span></span>
                    </h3>
                    <p class="text-xs text-[#F0EBFF] mt-0.5" x-text="'الطفل: ' + refundChildName"></p>
                </div>
                <button type="button" @click="refundModalOpen = false" class="tk-btn white sm">إغلاق</button>
            </div>

            <form :action="'/finances/' + refundInvoiceId + '/refund'" method="POST" class="p-6 space-y-4 text-xs">
                @csrf
                <div class="p-3.5 rounded-2xl bg-[#FFF6EA] border border-[#EEE8FF] flex items-center justify-between">
                    <span class="font-bold text-[#55507A]">أقصى مبلغ قابل للاسترداد (المدفوع):</span>
                    <span class="font-black text-base text-[#221A45]"><span x-text="refundMaxAmount.toFixed(2)"></span> {{ $settings['currency'] ?? 'ج.م' }}</span>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">المبلغ المطلوب استرداده <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" min="0.01" :max="refundMaxAmount" name="refund_amount" x-model.number="refundAmount" required class="tk-field w-full font-black text-rose-700">
                    <p class="text-[11px] text-slate-500 mt-1">يمكنك استرداد كامل المبلغ أو مبلغ جلسة واحدة فقط مع إبقاء باقي الباقة.</p>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">سبب الاسترداد (يُسجّل في الفاتورة وسجل الأنشطة) <span class="text-rose-500">*</span></label>
                    <textarea name="refund_reason" x-model="refundReason" required minlength="3" rows="2" placeholder="مثال: حصل ظرف طارئ لولي الأمر قبل دخول الجلسة وطلب استرداد المبلغ" class="tk-field w-full"></textarea>
                </div>

                <label class="flex items-center gap-2.5 p-3 rounded-2xl bg-slate-50 border border-slate-200 cursor-pointer">
                    <input type="checkbox" name="cancel_sessions" value="1" checked class="w-4 h-4 accent-rose-600">
                    <span class="font-bold text-slate-700">إلغاء أي جلسات مجدولة غير منفذة مربوطة بهذه الفاتورة وإشعار الأخصائي</span>
                </label>

                <div class="pt-2 border-t border-[#F0EBFA] flex items-center justify-end gap-2">
                    <button type="button" @click="refundModalOpen = false" class="tk-btn soft sm">إلغاء</button>
                    <button type="submit" class="tk-btn red">
                        <i class="fa-solid fa-check"></i>
                        <span>تأكيد الاسترداد وتوثيقه</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
