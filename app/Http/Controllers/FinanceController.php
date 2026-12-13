<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Child;
use App\Models\Specialist;
use App\Models\SessionSchedule;
use App\Models\Waitlist;
use App\Models\ParentMessage;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class FinanceController extends Controller
{
    /**
     * عرض كل الفواتير مع إحصائيات وفلاتر.
     */
    public function index(Request $request)
    {
        $query = Invoice::with(['child', 'specialist'])->latest('invoice_date');

        // بحث
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhere('child_name', 'like', "%{$search}%")
                  ->orWhere('parent_name', 'like', "%{$search}%")
                  ->orWhere('specialist_name', 'like', "%{$search}%");
            });
        }

        // فلتر حالة الدفع
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('payment_status', $request->status);
        }

        $invoices = $query->paginate(15);

        // إحصائيات (تستبعد الفواتير المستردة بالكامل من صافي الإيرادات والديون وتُظهر إجمالي المستردات)
        $totalRevenue     = Invoice::where('payment_status', '!=', 'refunded')->sum('net_amount');
        $totalPaid        = Invoice::sum('paid_amount');
        $totalDebts       = Invoice::where('payment_status', '!=', 'refunded')->where('remaining_amount', '>', 0)->sum('remaining_amount');
        $totalRefunded    = Invoice::sum('refunded_amount');
        $invoicesCount    = Invoice::count();

        $settings = \App\Http\Controllers\SettingController::getSettings();

        return view('finances.index', compact(
            'invoices', 'totalRevenue', 'totalPaid', 'totalDebts', 'totalRefunded', 'invoicesCount', 'settings'
        ));
    }

    /**
     * نموذج إنشاء فاتورة جديدة.
     */
    public function create()
    {
        $children    = Child::orderBy('name')->get();
        $specialists = Specialist::where('status', 'active')->orderBy('name')->get();
        $nextNumber  = Invoice::generateNextInvoiceNumber();
        $settings    = \App\Http\Controllers\SettingController::getSettings();

        return view('finances.create', compact('children', 'specialists', 'nextNumber', 'settings'));
    }

    /**
     * حفظ فاتورة جديدة.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'child_id'            => 'required|exists:children,id',
            'specialist_id'       => 'required|exists:specialists,id',
            'session_price'       => 'required|numeric|min:0',
            'sessions_count'      => 'required|integer|min:1',
            'discount_type'       => 'nullable|in:percentage,fixed',
            'discount_value'      => 'nullable|numeric|min:0',
            'paid_amount'         => 'required|numeric|min:0',
            'payment_method'      => 'required|in:cash,transfer,visa',
            'invoice_date'        => 'required|date',
            'notes'               => 'nullable|string|max:1000',
        ]);

        $child      = Child::findOrFail($validated['child_id']);
        $specialist = Specialist::findOrFail($validated['specialist_id']);

        $sessionPrice   = $validated['session_price'];
        $sessionsCount  = $validated['sessions_count'];
        $totalAmount    = $sessionPrice * $sessionsCount;

        // حساب الخصم
        $discountAmount     = 0;
        $discountPercentage = 0;

        if ($request->filled('discount_value') && $request->discount_value > 0) {
            if ($request->discount_type === 'percentage') {
                $discountPercentage = min($request->discount_value, 100);
                $discountAmount = ($totalAmount * $discountPercentage) / 100;
            } else {
                $discountAmount = min($request->discount_value, $totalAmount);
                $discountPercentage = $totalAmount > 0 ? ($discountAmount / $totalAmount) * 100 : 0;
            }
        }

        $netAmount       = $totalAmount - $discountAmount;
        $paidAmount      = min($validated['paid_amount'], $netAmount);
        $remainingAmount = $netAmount - $paidAmount;

        // تحديد حالة الدفع
        if ($paidAmount >= $netAmount) {
            $paymentStatus = 'paid';
        } elseif ($paidAmount > 0) {
            $paymentStatus = 'partial';
        } else {
            $paymentStatus = 'unpaid';
        }

        $invoice = Invoice::create([
            'invoice_number'      => Invoice::generateNextInvoiceNumber(),
            'child_id'            => $child->id,
            'specialist_id'       => $specialist->id,
            'child_name'          => $child->name,
            'specialist_name'     => $specialist->name,
            'parent_name'         => $child->parent_name,
            'session_price'       => $sessionPrice,
            'sessions_count'      => $sessionsCount,
            'total_amount'        => $totalAmount,
            'discount_amount'     => $discountAmount,
            'discount_percentage' => $discountPercentage,
            'net_amount'          => $netAmount,
            'paid_amount'         => $paidAmount,
            'remaining_amount'    => $remainingAmount,
            'payment_method'      => $validated['payment_method'],
            'payment_status'      => $paymentStatus,
            'notes'               => $validated['notes'] ?? null,
            'invoice_date'        => $validated['invoice_date'],
        ]);

        return redirect()->route('finances.index')
            ->with('success', "تم إنشاء الفاتورة ({$invoice->invoice_number}) بنجاح!");
    }

    /**
     * عرض الفاتورة للطباعة.
     */
    public function show(Invoice $invoice)
    {
        $settings = \App\Http\Controllers\SettingController::getSettings();
        return view('finances.invoice', compact('invoice', 'settings'));
    }

    public function print(Invoice $invoice)
    {
        $settings = \App\Http\Controllers\SettingController::getSettings();
        return view('finances.print', compact('invoice', 'settings'));
    }

    /**
     * استرداد مبلغ الفاتورة (كلي أو جزئي) في حال تعذر حضور الطفل وطلب ولي الأمر استرداد المبلغ.
     * يُسجّل الاسترداد بالكامل في الفاتورة وسجل الأنشطة، ويلغي الجلسة غير المنفذة ويُشعر الأخصائي وولي الأمر.
     */
    public function refund(Request $request, Invoice $invoice)
    {
        $validated = $request->validate([
            'refund_amount'   => 'required|numeric|min:0.01',
            'refund_reason'   => 'required|string|min:3|max:500',
            'schedule_id'     => 'nullable|integer|exists:session_schedules,id',
            'cancel_sessions' => 'nullable|boolean',
        ], [
            'refund_amount.required' => 'يرجى إدخال المبلغ المطلوب استرداده.',
            'refund_amount.min'      => 'يجب أن يكون مبلغ الاسترداد أكبر من صفر.',
            'refund_reason.required' => 'يرجى كتابة سبب الاسترداد لتوثيقه في السجل المالي.',
        ]);

        $refundAmount = round((float) $validated['refund_amount'], 2);
        $reason = trim($validated['refund_reason']);
        $scheduleId = $validated['schedule_id'] ?? null;
        $cancelSessions = $request->has('cancel_sessions') ? $request->boolean('cancel_sessions') : true;
        $currency = SettingController::getSettings()['currency'] ?? 'ج.م';

        $errorMessage = null;
        $cancelledCount = 0;

        DB::transaction(function () use ($invoice, $refundAmount, $reason, $scheduleId, $cancelSessions, $currency, $request, &$errorMessage, &$cancelledCount) {
            $inv = Invoice::lockForUpdate()->findOrFail($invoice->id);

            if ($inv->payment_status === 'refunded' || (float) $inv->paid_amount <= 0) {
                $errorMessage = 'لا يوجد مبلغ مدفوع قابل للاسترداد في هذه الفاتورة.';
                return;
            }

            if ($refundAmount > (float) $inv->paid_amount + 0.001) {
                $errorMessage = 'مبلغ الاسترداد أكبر من المبلغ المدفوع فعلياً في الفاتورة (' . number_format((float) $inv->paid_amount, 2) . ' ' . $currency . ').';
                return;
            }

            $oldValues = $inv->only([
                'net_amount', 'paid_amount', 'remaining_amount', 'refunded_amount',
                'sessions_count', 'consumed_sessions', 'payment_status',
            ]);

            $newRefundedTotal = round((float) $inv->refunded_amount + $refundAmount, 2);
            $newPaid = round(max(0, (float) $inv->paid_amount - $refundAmount), 2);
            $newNet = round(max(0, (float) $inv->net_amount - $refundAmount), 2);
            $newRemaining = round(max(0, $newNet - $newPaid), 2);

            $refundedSessions = ((float) $inv->session_price > 0)
                ? (int) floor(($refundAmount + 0.01) / (float) $inv->session_price)
                : 0;
            $newSessionsCount = max((int) $inv->consumed_sessions, (int) $inv->sessions_count - $refundedSessions);

            if ($newPaid <= 0 && (int) $inv->consumed_sessions === 0) {
                $newStatus = 'refunded';
                $newNet = 0;
                $newRemaining = 0;
                $newSessionsCount = 0;
            } elseif ($newNet <= 0 && $newPaid <= 0) {
                $newStatus = 'refunded';
                $newRemaining = 0;
            } elseif ($newPaid >= $newNet && $newNet > 0) {
                $newStatus = 'paid';
                $newRemaining = 0;
            } elseif ($newPaid > 0) {
                $newStatus = 'partial';
            } else {
                $newStatus = 'unpaid';
            }

            $actorName = auth()->user()?->name ?? 'الإدارة';
            $auditLine = '[استرداد ' . now()->format('Y-m-d H:i') . "]: مبلغ {$refundAmount} {$currency} بواسطة {$actorName} — السبب: {$reason}";

            Invoice::withoutActivityLogging(function () use ($inv, $newNet, $newPaid, $newRemaining, $newRefundedTotal, $reason, $actorName, $newSessionsCount, $newStatus, $auditLine) {
                $inv->update([
                    'net_amount'       => $newNet,
                    'paid_amount'      => $newPaid,
                    'remaining_amount' => $newRemaining,
                    'refunded_amount'  => $newRefundedTotal,
                    'refund_reason'    => $reason,
                    'refunded_at'      => now(),
                    'refunded_by'      => $actorName,
                    'sessions_count'   => $newSessionsCount,
                    'payment_status'   => $newStatus,
                    'notes'            => trim(($inv->notes ? $inv->notes . "\n" : '') . $auditLine),
                ]);
            });

            // إلغاء الجلسات غير المنفذة المربوطة بهذه الفاتورة وإتاحة وقت الأخصائي
            $affectedSchedules = collect();
            if ($cancelSessions || $newStatus === 'refunded') {
                $schedQuery = SessionSchedule::lockForUpdate()
                    ->where('invoice_id', $inv->id)
                    ->where('attendance_status', '!=', 'attended')
                    ->where('status', 'scheduled');

                if ($scheduleId && $newStatus !== 'refunded') {
                    $schedQuery->where('id', $scheduleId);
                }

                $affectedSchedules = $schedQuery->get();
                foreach ($affectedSchedules as $sched) {
                    $sched->update([
                        'status'            => 'cancelled',
                        'attendance_status' => 'pending',
                        'invoice_id'        => null,
                        'invoice_consumed'  => false,
                        'notes'             => "تم إلغاء الجلسة واسترداد المبلغ ({$refundAmount} {$currency}) — السبب: {$reason}" . ($sched->notes ? ' | ' . $sched->notes : ''),
                    ]);
                    $cancelledCount++;

                    if ($sched->session_date && Carbon::parse($sched->session_date)->isToday()) {
                        Waitlist::where('child_id', $sched->child_id)
                            ->where('specialist_id', $sched->specialist_id)
                            ->where('status', 'waiting')
                            ->update(['status' => 'cancelled']);
                    }
                }
            }

            // إشعار فوري للأخصائي وولي الأمر متزامن في كل البوابات
            $firstSched = $affectedSchedules->first();
            $specId = $firstSched?->specialist_id ?? $inv->specialist_id;
            $schedDateTxt = ($firstSched && $firstSched->session_date)
                ? (' وإلغاء جلسة يوم ' . $firstSched->session_date->format('Y-m-d') . ' الساعة ' . $firstSched->formatted_time_range)
                : '';

            ParentMessage::create([
                'child_id'            => $inv->child_id,
                'specialist_id'       => $specId,
                'session_schedule_id' => $firstSched?->id,
                'parent_name'         => $actorName,
                'recipient_type'      => $specId ? 'specialist' : 'center',
                'sender_role'         => 'system',
                'status'              => 'new',
                'subject'             => 'استرداد مبلغ وإلغاء جلسة - ' . $inv->child_name,
                'message'             => "تم استرداد مبلغ {$refundAmount} {$currency} من الفاتورة #{$inv->invoice_number} للطفل ({$inv->child_name}){$schedDateTxt}. السبب: {$reason}.",
                'is_urgent'           => true,
            ]);

            // توثيق كامل في سجل الأنشطة (AuditLog)
            AuditLog::create([
                'user_id'    => auth()->id(),
                'action'     => 'refund',
                'model_type' => Invoice::class,
                'model_id'   => $inv->id,
                'old_values' => $oldValues,
                'new_values' => [
                    'invoice_number'    => $inv->invoice_number,
                    'child_name'        => $inv->child_name,
                    'refund_amount'     => $refundAmount,
                    'refund_reason'     => $reason,
                    'refunded_total'    => $newRefundedTotal,
                    'paid_amount'       => $newPaid,
                    'net_amount'        => $newNet,
                    'sessions_count'    => $newSessionsCount,
                    'payment_status'    => $newStatus,
                    'cancelled_sessions'=> $cancelledCount,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        if ($errorMessage) {
            return redirect()->back()->with('error', $errorMessage);
        }

        $extra = $cancelledCount > 0 ? " وإلغاء {$cancelledCount} جلسة غير منفذة وإشعار الأخصائي وولي الأمر." : ' وتحديث الفاتورة وإشعار ولي الأمر.';
        return redirect()->back()->with('success', "تم استرداد مبلغ {$refundAmount} {$currency} وتوثيقه في سجل الأنشطة بنجاح{$extra}");
    }

    /**
     * API: إرجاع سعر جلسة أخصائي محدد.
     */
    public function getSpecialistPrice(Specialist $specialist)
    {
        return response()->json([
            'session_rate' => $specialist->session_rate,
            'name'         => $specialist->name,
        ]);
    }
}
