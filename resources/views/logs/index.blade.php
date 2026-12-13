@extends('layouts.app')

@section('title', 'سجل الأنشطة والرقابة')

@section('content')
<div class="space-y-5" dir="rtl" x-data="{ showModal: false, selectedLog: null }">

    <!-- Header -->
    <div class="tk-head">
        <div>
            <h1>سجل الأنشطة والرقابة</h1>
            <p>متابعة منظمة للعمليات التشغيلية والحركات المالية بدون تكرار أو بيانات غير مفهومة</p>
        </div>

        <!-- Primary Tab Switcher -->
        <div class="flex items-center gap-2 bg-white/15 backdrop-blur-xs p-1.5 rounded-full border border-white/25">
            <a href="{{ route('logs.index', ['tab' => 'operations']) }}"
               class="px-4 py-2 rounded-full text-xs font-extrabold transition flex items-center gap-2 {{ $activeTab === 'operations' ? 'bg-white text-[var(--tk-deep)] shadow-sm' : 'text-white hover:bg-white/15' }}">
                <i class="fa-solid fa-clipboard-list"></i>
                <span>سجل العمليات</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black {{ $activeTab === 'operations' ? 'bg-[var(--tk-primary-soft)] text-[var(--tk-deep)]' : 'bg-white/20 text-white' }}">
                    {{ number_format($operationsCount) }}
                </span>
            </a>

            <a href="{{ route('logs.index', ['tab' => 'finances']) }}"
               class="px-4 py-2 rounded-full text-xs font-extrabold transition flex items-center gap-2 {{ $activeTab === 'finances' ? 'bg-white text-[var(--tk-deep)] shadow-sm' : 'text-white hover:bg-white/15' }}">
                <i class="fa-solid fa-coins"></i>
                <span>سجل الماليات</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black {{ $activeTab === 'finances' ? 'bg-[#D5F7EA] text-[#075A41]' : 'bg-white/20 text-white' }}">
                    {{ number_format($financesCount) }}
                </span>
            </a>
        </div>
    </div>

    <!-- Tab-Specific KPI Cards -->
    @if($activeTab === 'finances')
    <div class="tk-stats">
        <div class="tk-stat">إجمالي الحركات المالية<b>{{ number_format($stats['total']) }}</b></div>
        <div class="tk-stat">حركات مالية اليوم<b>{{ number_format($stats['today']) }}</b></div>
        <div class="tk-stat">الفواتير وتحصيل الديون<b>{{ number_format($stats['invoices']) }}</b></div>
        <div class="tk-stat">عمليات الاسترداد والمصروفات<b>{{ number_format($stats['refunds'] + $stats['expenses']) }}</b></div>
    </div>
    @else
    <div class="tk-stats">
        <div class="tk-stat">إجمالي العمليات<b>{{ number_format($stats['total']) }}</b></div>
        <div class="tk-stat">عمليات اليوم<b>{{ number_format($stats['today']) }}</b></div>
        <div class="tk-stat">حركات الجلسات والتقارير<b>{{ number_format($stats['schedules']) }}</b></div>
        <div class="tk-stat">التعديلات والإلغاءات<b>{{ number_format($stats['changes']) }}</b></div>
    </div>
    @endif

    <!-- Smart Filter Bar -->
    <div class="tk-card">
        <form action="{{ route('logs.index') }}" method="GET" class="space-y-3">
            <input type="hidden" name="tab" value="{{ $activeTab }}">

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <div class="lg:col-span-2">
                    <label class="block text-xs font-bold text-[#55507A] mb-1">بحث سريع</label>
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute right-3.5 top-1/2 -translate-y-1/2 text-[#55507A] text-xs"></i>
                        <input type="text" name="q" value="{{ request('q') }}"
                               placeholder="{{ $activeTab === 'finances' ? 'ابحث برقم الفاتورة، اسم الطفل، المصروف...' : 'ابحث باسم الطفل، الأخصائي، المستخدم...' }}"
                               class="tk-field w-full pr-9 text-xs">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#55507A] mb-1">المستخدم</label>
                    <select name="user_id" class="tk-field w-full text-xs">
                        <option value="">كل المستخدمين</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#55507A] mb-1">القسم</label>
                    <select name="entity" class="tk-field w-full text-xs">
                        <option value="">الكل</option>
                        @if($activeTab === 'finances')
                            <option value="invoice" {{ request('entity') === 'invoice' ? 'selected' : '' }}>الفواتير والدفعات</option>
                            <option value="expense" {{ request('entity') === 'expense' ? 'selected' : '' }}>المصروفات والمرتبات</option>
                            <option value="employee" {{ request('entity') === 'employee' ? 'selected' : '' }}>الموظفين</option>
                        @else
                            <option value="schedule" {{ request('entity') === 'schedule' ? 'selected' : '' }}>المواعيد والجلسات</option>
                            <option value="session" {{ request('entity') === 'session' ? 'selected' : '' }}>تقارير الجلسات</option>
                            <option value="child" {{ request('entity') === 'child' ? 'selected' : '' }}>ملفات الأطفال</option>
                            <option value="specialist" {{ request('entity') === 'specialist' ? 'selected' : '' }}>الأخصائيين</option>
                            <option value="user" {{ request('entity') === 'user' ? 'selected' : '' }}>مستخدمي النظام</option>
                        @endif
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#55507A] mb-1">نوع الإجراء</label>
                    <select name="action" class="tk-field w-full text-xs">
                        <option value="">الكل</option>
                        @if($activeTab === 'finances')
                            <option value="created" {{ request('action') === 'created' ? 'selected' : '' }}>إصدار فاتورة / مصروف</option>
                            <option value="payment" {{ request('action') === 'payment' ? 'selected' : '' }}>تسديد دين</option>
                            <option value="refund" {{ request('action') === 'refund' ? 'selected' : '' }}>استرداد مالي</option>
                            <option value="updated" {{ request('action') === 'updated' ? 'selected' : '' }}>تعديل</option>
                            <option value="deleted" {{ request('action') === 'deleted' ? 'selected' : '' }}>حذف</option>
                        @else
                            <option value="created" {{ request('action') === 'created' ? 'selected' : '' }}>إضافة / حجز</option>
                            <option value="updated" {{ request('action') === 'updated' ? 'selected' : '' }}>تعديل / تحديث حالة</option>
                            <option value="deleted" {{ request('action') === 'deleted' ? 'selected' : '' }}>حذف</option>
                            <option value="login" {{ request('action') === 'login' ? 'selected' : '' }}>تسجيل دخول</option>
                            <option value="logout" {{ request('action') === 'logout' ? 'selected' : '' }}>تسجيل خروج</option>
                        @endif
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#55507A] mb-1">التاريخ</label>
                    <input type="date" name="date" value="{{ request('date') }}" class="tk-field w-full text-xs">
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-[#F0EBFA]">
                <div>
                    @if($activeTab === 'operations')
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none text-xs font-bold text-[#55507A]">
                        <input type="checkbox" name="include_auth" value="1" {{ $includeAuth ? 'checked' : '' }} onchange="this.form.submit()" class="w-4 h-4 rounded accent-[var(--tk-primary)]">
                        <span>إظهار حركات الدخول والخروج ({{ number_format($stats['auth_cnt']) }})</span>
                    </label>
                    @else
                    <span class="text-xs font-bold text-[#55507A] flex items-center gap-1.5">
                        <i class="fa-solid fa-shield-check text-emerald-600"></i>
                        <span>يتم توثيق كل الفواتير، الدفعات، الاستردادات، المصروفات والمرتبات تلقائياً</span>
                    </span>
                    @endif
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="tk-btn sm">
                        <i class="fa-solid fa-filter text-xs"></i>
                        <span>تصفية</span>
                    </button>
                    @if(request()->anyFilled(['q', 'user_id', 'entity', 'action', 'date', 'include_auth']))
                    <a href="{{ route('logs.index', ['tab' => $activeTab]) }}" class="tk-btn soft sm">إعادة ضبط</a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- Clean Structured Table -->
    <div class="tk-card">
        <div class="overflow-x-auto">
            <table class="tk-table min-w-[780px]">
                <thead>
                    <tr>
                        <th class="w-36">التاريخ والوقت</th>
                        <th class="w-44">بواسطة</th>
                        <th class="w-36">الإجراء والقسم</th>
                        <th>ملخص الحركة</th>
                        @if($activeTab === 'finances')
                        <th class="w-36 text-center">القيمة المالية</th>
                        @endif
                        <th class="w-24 text-center">التفاصيل</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    @php
                        $badge = $log->getActionBadgeMeta();
                        $changes = $log->getHumanChanges();
                        $details = $log->getStructuredDetails();
                        $finAmt = $activeTab === 'finances' ? $log->getFinancialAmountInfo() : null;
                        $roleAr = match($log->user?->role) {
                            'admin' => 'مدير النظام',
                            'user' => 'استقبال',
                            'specialist' => 'أخصائي',
                            'parent' => 'ولي أمر',
                            default => 'النظام',
                        };
                    @endphp
                    <tr>
                        <td>
                            <div class="font-mono text-xs font-bold text-[#221A45]" dir="ltr">{{ $log->created_at->format('Y-m-d') }}</div>
                            <div class="text-[11px] text-[#55507A] font-semibold mt-0.5">
                                <span class="font-mono" dir="ltr">{{ $log->created_at->format('H:i') }}</span>
                                <span class="opacity-70">• {{ $log->created_at->diffForHumans() }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="flex items-center gap-2.5">
                                <span class="tk-ava w-8 h-8 text-xs shrink-0">{{ mb_substr($log->user ? $log->user->name : 'ن', 0, 1) }}</span>
                                <div class="min-w-0">
                                    <div class="font-bold text-xs text-[#221A45] truncate">{{ $log->user ? $log->user->name : 'النظام' }}</div>
                                    <div class="text-[10px] text-[#55507A]">{{ $roleAr }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="flex flex-col items-start gap-1">
                                <span class="tk-tag {{ $badge['class'] }} inline-flex items-center gap-1 text-[11px]">
                                    <i class="fa-solid {{ $badge['icon'] }} text-[10px]"></i>
                                    <span>{{ $badge['label'] }}</span>
                                </span>
                                <span class="text-[10px] font-bold text-[#55507A] pr-1">{{ $log->getModelNameArabic() }}</span>
                            </div>
                        </td>
                        <td class="leading-relaxed">
                            <div class="font-extrabold text-[#221A45] text-xs">{{ $log->getHumanActionSummary() }}</div>
                            @if(count($changes) > 0)
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    @foreach($changes as $change)
                                        <span class="inline-block bg-[#FFF6EA] border border-[#EEE8FF] text-[#55507A] text-[11px] px-2.5 py-0.5 rounded-lg">{!! $change !!}</span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        @if($activeTab === 'finances')
                        <td class="text-center">
                            @if($finAmt)
                                <span class="tk-tag {{ $finAmt['tone'] }} font-mono font-black text-xs" dir="ltr">{{ $finAmt['text'] }}</span>
                                <div class="text-[10px] font-bold text-[#55507A] mt-0.5">{{ $finAmt['label'] }}</div>
                            @else
                                <span class="text-xs text-[#55507A]">—</span>
                            @endif
                        </td>
                        @endif
                        <td class="text-center">
                            @if(count($details) > 0)
                                <button type="button"
                                    @click="selectedLog = @js([
                                        'action' => $log->action,
                                        'badge' => $badge['label'],
                                        'model' => $log->getModelNameArabic(),
                                        'summary' => $log->getHumanActionSummary(),
                                        'actor' => $log->user ? $log->user->name : 'النظام',
                                        'time' => $log->created_at->format('Y-m-d H:i'),
                                        'ip' => $log->ip_address,
                                        'rows' => $details,
                                    ]); showModal = true"
                                    class="tk-btn soft sm px-3">
                                    <i class="fa-regular fa-eye text-xs"></i>
                                </button>
                            @else
                                <span class="text-xs text-[#55507A] opacity-50">—</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ $activeTab === 'finances' ? 6 : 5 }}" class="py-12 text-center text-[#55507A]">
                            <i class="fa-solid {{ $activeTab === 'finances' ? 'fa-coins' : 'fa-clipboard-check' }} text-4xl text-[#C7B2FF] mb-3"></i>
                            <div class="font-extrabold text-[#221A45] text-sm">لا توجد سجلات مطابقة في {{ $activeTab === 'finances' ? 'سجل الماليات' : 'سجل العمليات' }}</div>
                            <p class="text-xs mt-1">جرّب تغيير الفلاتر أو البحث بكلمة أخرى.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
        <div class="pt-3 border-t border-[#F0EBFA]">
            {{ $logs->links() }}
        </div>
        @endif
    </div>

    <!-- Clean Arabic Comparison Modal (No Raw JSON!) -->
    <div x-show="showModal" x-cloak class="fixed inset-0 z-50 bg-[#221A45]/55 backdrop-blur-sm flex items-center justify-center p-4">
        <div @click.away="showModal = false" class="bg-white rounded-[28px] w-full max-w-2xl max-h-[88vh] flex flex-col overflow-hidden shadow-2xl">
            <div class="tk-modal-head shrink-0">
                <div>
                    <h3 class="font-extrabold text-white text-base m-0" x-text="selectedLog?.summary"></h3>
                    <p class="text-xs text-[#F0EBFF] mt-0.5">
                        <span x-text="selectedLog?.actor"></span>
                        • <span x-text="selectedLog?.badge"></span>
                        • <span class="font-mono" x-text="selectedLog?.time"></span>
                    </p>
                </div>
                <button type="button" @click="showModal = false" class="tk-btn white sm">إغلاق</button>
            </div>

            <div class="p-6 overflow-y-auto flex-1 space-y-4 text-xs">
                <div class="overflow-hidden rounded-2xl border border-[#EEE8FF]">
                    <table class="w-full text-right">
                        <thead class="bg-[#F6F2FF] text-[#3C1F94]">
                            <tr>
                                <th class="py-2.5 px-4 font-extrabold w-1/3">البيان / الحقل</th>
                                <th class="py-2.5 px-4 font-extrabold" x-show="selectedLog?.action !== 'created'">قبل</th>
                                <th class="py-2.5 px-4 font-extrabold" x-show="selectedLog?.action !== 'deleted'">بعد / القيمة المسجلة</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F0EBFA]">
                            <template x-for="(row, idx) in (selectedLog?.rows || [])" :key="idx">
                                <tr class="hover:bg-[#FFF6EA]/40">
                                    <td class="py-2.5 px-4 font-bold text-[#221A45]" x-text="row.label"></td>
                                    <td class="py-2.5 px-4 text-[#55507A]" x-show="selectedLog?.action !== 'created'" x-text="row.old"></td>
                                    <td class="py-2.5 px-4 font-bold text-[#075A41]" x-show="selectedLog?.action !== 'deleted'" x-text="row.new"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between text-[11px] text-[#55507A] pt-2 border-t border-[#F0EBFA]">
                    <span>القسم: <strong x-text="selectedLog?.model"></strong></span>
                    <span class="font-mono" dir="ltr" x-show="selectedLog?.ip" x-text="'IP: ' + selectedLog?.ip"></span>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
