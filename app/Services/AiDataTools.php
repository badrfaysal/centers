<?php

namespace App\Services;

use App\Http\Controllers\SettingController;
use App\Models\Child;
use App\Models\ConsultationBooking;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\ParentMessage;
use App\Models\SessionSchedule;
use App\Models\Specialist;
use App\Models\TherapySession;
use App\Models\Waitlist;
use Carbon\Carbon;

class AiDataTools
{
    /**
     * Tool declarations in Gemini Interactions API format for Admin Copilot.
     */
    public static function adminToolDeclarations(): array
    {
        return [
            [
                'type'        => 'function',
                'name'        => 'get_sessions_and_apologies',
                'description' => 'يجلب الجلسات والمواعيد وحالات الحضور والغياب والاعتذارات والتأجيلات في يوم معين أو فترة زمنية. استخدمه لأسئلة مثل: مين اعتذر النهارده؟ في كام جلسة اليوم أو بكرة؟ كم حالة اعتذار هذا الأسبوع أو الشهر؟',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'date_from'       => ['type' => 'string', 'description' => 'تاريخ البداية بصيغة YYYY-MM-DD (الافتراضي اليوم)'],
                        'date_to'         => ['type' => 'string', 'description' => 'تاريخ النهاية بصيغة YYYY-MM-DD (الافتراضي نفس تاريخ البداية)'],
                        'filter'          => ['type' => 'string', 'enum' => ['all', 'apologies', 'attended', 'absent', 'pending', 'rescheduled'], 'description' => 'فلتر نوع الحالات المطلوبة'],
                        'specialist_name' => ['type' => 'string', 'description' => 'اسم الأخصائي (اختياري للبحث الجزئي)'],
                        'room_name'       => ['type' => 'string', 'description' => 'اسم القاعة/الغرفة (اختياري)'],
                        'child_name'      => ['type' => 'string', 'description' => 'اسم الطفل (اختياري)'],
                    ],
                ],
            ],
            [
                'type'        => 'function',
                'name'        => 'get_room_availability',
                'description' => 'يفحص مواعيد القاعات والغرف المحجوزة والأوقات الفاضية المتاحة بدقة في يوم معين. استخدمه لأسئلة مثل: قاعة A1 أو غرفة التخاطب 1 فاضية امتى النهارده؟ إيه القاعات الفاضية بكرة؟',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'date'      => ['type' => 'string', 'description' => 'التاريخ بصيغة YYYY-MM-DD (الافتراضي اليوم)'],
                        'room_name' => ['type' => 'string', 'description' => 'اسم القاعة أو جزء منها (اختياري — لو فارغ يعرض كل القاعات)'],
                    ],
                ],
            ],
            [
                'type'        => 'function',
                'name'        => 'get_children_analytics',
                'description' => 'يجلب إحصائيات الأطفال: عدد الأطفال الجدد في فترة معينة (أسبوع/شهر/سنة)، أكتر طفل ملتزم بالحضور، أكتر طفل غائب أو معتذر، والأطفال الذين أوشك رصيد جلساتهم على الانتهاء.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'date_from' => ['type' => 'string', 'description' => 'تاريخ البداية YYYY-MM-DD لحساب الأطفال الجدد والالتزام والغياب (الافتراضي بداية الشهر الحالي)'],
                        'date_to'   => ['type' => 'string', 'description' => 'تاريخ النهاية YYYY-MM-DD (الافتراضي اليوم)'],
                    ],
                ],
            ],
            [
                'type'        => 'function',
                'name'        => 'get_specialists_workload',
                'description' => 'يجلب قائمة الأخصائيين مع عدد الأطفال المختلفين لكل أخصائي، عدد الجلسات المجدولة والمنفذة والملغاة، ومجموع التحصيل لكل أخصائي لمعرفة أكتر أخصائي شغال وعنده أطفال.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'date_from' => ['type' => 'string', 'description' => 'تاريخ البداية YYYY-MM-DD (اختياري — لو فارغ يحسب كل الفترة)'],
                        'date_to'   => ['type' => 'string', 'description' => 'تاريخ النهاية YYYY-MM-DD (اختياري)'],
                    ],
                ],
            ],
            [
                'type'        => 'function',
                'name'        => 'get_financial_overview',
                'description' => 'يجلب ملخص الماليات في فترة محددة: الإيرادات، المحصّل، الديون المتبقية وأكبر المدينين، الاستردادات المالية وأسبابها، المصروفات، وصافي الربح.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'date_from' => ['type' => 'string', 'description' => 'تاريخ البداية YYYY-MM-DD (الافتراضي بداية الشهر الحالي)'],
                        'date_to'   => ['type' => 'string', 'description' => 'تاريخ النهاية YYYY-MM-DD (الافتراضي اليوم)'],
                    ],
                ],
            ],
            [
                'type'        => 'function',
                'name'        => 'search_child_details',
                'description' => 'يبحث عن طفل محدد بالاسم أو الكود أو الهاتف ويعرض بياناته: الأخصائي الرئيسي، التشخيص، رصيد الجلسات المدفوعة المتبقي، الديون، مواعيده القادمة، وآخر جلسة.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'اسم الطفل أو الكود أو رقم الهاتف'],
                    ],
                    'required'   => ['query'],
                ],
            ],
            [
                'type'        => 'function',
                'name'        => 'get_waitlist_and_bookings',
                'description' => 'يجلب قائمة الانتظار الحالية لليوم وطلبات الحجز المعلقة من الموقع الإلكتروني والرسائل العاجلة غير المقروءة من أولياء الأمور.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'date' => ['type' => 'string', 'description' => 'التاريخ بصيغة YYYY-MM-DD (الافتراضي اليوم)'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Execute a read-only DB tool safely for Admin Copilot.
     */
    public static function executeAdminTool(string $name, array $args): array
    {
        return match ($name) {
            'get_sessions_and_apologies' => self::getSessionsAndApologies($args),
            'get_room_availability'      => self::getRoomAvailability($args),
            'get_children_analytics'     => self::getChildrenAnalytics($args),
            'get_specialists_workload'   => self::getSpecialistsWorkload($args),
            'get_financial_overview'     => self::getFinancialOverview($args),
            'search_child_details'       => self::searchChildDetails($args),
            'get_waitlist_and_bookings'  => self::getWaitlistAndBookings($args),
            default                      => ['error' => "الأداة ({$name}) غير معروفة."],
        };
    }

    private static function getSessionsAndApologies(array $args): array
    {
        $from = !empty($args['date_from']) ? $args['date_from'] : today()->toDateString();
        $to = !empty($args['date_to']) ? $args['date_to'] : $from;
        $filter = $args['filter'] ?? 'all';

        $q = SessionSchedule::with(['child:id,name,code,phone', 'invoice:id,invoice_number'])
            ->whereDate('session_date', '>=', $from)
            ->whereDate('session_date', '<=', $to)
            ->orderBy('session_date')
            ->orderBy('start_time');

        if (!empty($args['specialist_name'])) {
            $q->where('specialist_name', 'like', '%' . trim($args['specialist_name']) . '%');
        }
        if (!empty($args['room_name'])) {
            $q->where('room_name', 'like', '%' . trim($args['room_name']) . '%');
        }
        if (!empty($args['child_name'])) {
            $cn = trim($args['child_name']);
            $q->whereHas('child', fn ($c) => $c->where('name', 'like', "%{$cn}%"));
        }

        $all = $q->get();

        $summary = [
            'period'          => $from === $to ? $from : "{$from} إلى {$to}",
            'total_sessions'  => $all->count(),
            'attended'        => $all->where('attendance_status', 'attended')->where('status', '!=', 'cancelled')->count(),
            'pending_paid'    => $all->where('status', 'scheduled')->where('attendance_status', 'pending')->whereNotNull('invoice_id')->count(),
            'pending_unpaid'  => $all->where('status', 'scheduled')->where('attendance_status', 'pending')->whereNull('invoice_id')->count(),
            'absent'          => $all->where('attendance_status', 'absent')->where('status', '!=', 'cancelled')->count(),
            'apologies_cancelled' => $all->filter(fn ($s) => $s->status === 'cancelled' || str_contains($s->notes ?? '', 'اعتذار'))->count(),
            'rescheduled_credit'  => $all->where('status', 'rescheduled')->count(),
        ];

        $filtered = match ($filter) {
            'apologies'   => $all->filter(fn ($s) => $s->status === 'cancelled' || str_contains($s->notes ?? '', 'اعتذار')),
            'attended'    => $all->where('attendance_status', 'attended'),
            'absent'      => $all->where('attendance_status', 'absent')->where('status', '!=', 'cancelled'),
            'pending'     => $all->where('status', 'scheduled')->where('attendance_status', 'pending'),
            'rescheduled' => $all->where('status', 'rescheduled'),
            default       => $all,
        };

        $items = $filtered->take(40)->map(function ($s) {
            return [
                'date'              => $s->session_date ? $s->session_date->format('Y-m-d') : '',
                'time'              => substr((string) $s->start_time, 0, 5) . ($s->end_time ? ' - ' . substr((string) $s->end_time, 0, 5) : ''),
                'child'             => $s->child?->name ?? 'غير محدد',
                'specialist'        => $s->specialist_name,
                'room'              => $s->room_name,
                'type'              => $s->session_title,
                'status'            => $s->status,
                'attendance_status' => $s->attendance_status,
                'is_paid'           => (bool) $s->invoice_id,
                'notes'             => $s->notes ? mb_substr($s->notes, 0, 140) : null,
            ];
        })->values()->all();

        // Also check parent apology messages in that period
        $apologyMessages = ParentMessage::with('child:id,name')
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->where('subject', 'like', '%اعتذار%')
            ->latest()
            ->take(20)
            ->get()
            ->map(fn ($m) => [
                'child'   => $m->child?->name ?? '',
                'sender'  => $m->parent_name,
                'role'    => $m->sender_role,
                'subject' => $m->subject,
                'message' => mb_substr((string) $m->message, 0, 160),
                'time'    => $m->created_at?->format('Y-m-d H:i'),
            ])->values()->all();

        return [
            'summary'          => $summary,
            'sessions'         => $items,
            'apology_messages' => $apologyMessages,
        ];
    }

    private static function getRoomAvailability(array $args): array
    {
        $date = !empty($args['date']) ? $args['date'] : today()->toDateString();
        $roomFilter = trim((string) ($args['room_name'] ?? ''));

        $configuredRooms = SettingController::getDropdownList('rooms');
        $dbRooms = SessionSchedule::distinct()->pluck('room_name')->filter()->all();
        $allRooms = array_values(array_unique(array_merge($configuredRooms, $dbRooms)));

        $matchedRooms = $allRooms;
        if ($roomFilter !== '') {
            $needle = mb_strtolower($roomFilter);
            $matched = array_values(array_filter($allRooms, function ($r) use ($needle) {
                return str_contains(mb_strtolower($r), $needle);
            }));
            if (!empty($matched)) {
                $matchedRooms = $matched;
            } else {
                // Return info saying requested room name isn't in configured rooms + list actual rooms!
                return [
                    'date'            => $date,
                    'requested_room'  => $roomFilter,
                    'exact_match'     => false,
                    'available_rooms' => $allRooms,
                    'note'            => "لا توجد قاعة باسم ({$roomFilter}) في النظام. القاعات المسجلة فعلياً هي: " . implode('، ', $allRooms),
                ];
            }
        }

        $daySchedules = SessionSchedule::with('child:id,name')
            ->whereDate('session_date', $date)
            ->whereNotIn('status', ['cancelled', 'rescheduled'])
            ->orderBy('start_time')
            ->get();

        $workStart = Carbon::parse($date . ' 09:00:00');
        $workEnd = Carbon::parse($date . ' 21:00:00');
        $result = [];

        foreach ($matchedRooms as $room) {
            $booked = $daySchedules->where('room_name', $room)->sortBy('start_time')->values();
            $bookedSlots = [];
            $freeSlots = [];
            $cursor = $workStart->copy();

            foreach ($booked as $s) {
                $st = Carbon::parse($date . ' ' . $s->start_time);
                $et = $s->end_time ? Carbon::parse($date . ' ' . $s->end_time) : $st->copy()->addMinutes(45);

                if ($st->gt($cursor)) {
                    $freeSlots[] = $cursor->format('H:i') . ' - ' . $st->format('H:i');
                }
                if ($et->gt($cursor)) {
                    $cursor = $et->copy();
                }

                $bookedSlots[] = [
                    'time'       => $st->format('H:i') . ' - ' . $et->format('H:i'),
                    'child'      => $s->child?->name ?? '',
                    'specialist' => $s->specialist_name,
                ];
            }

            if ($cursor->lt($workEnd)) {
                $freeSlots[] = $cursor->format('H:i') . ' - ' . $workEnd->format('H:i');
            }

            $result[] = [
                'room'         => $room,
                'booked_count' => count($bookedSlots),
                'booked_slots' => $bookedSlots,
                'free_slots'   => $freeSlots,
            ];
        }

        return [
            'date'          => $date,
            'working_hours' => '09:00 - 21:00',
            'rooms'         => $result,
        ];
    }

    private static function getChildrenAnalytics(array $args): array
    {
        $from = !empty($args['date_from']) ? $args['date_from'] : now()->startOfMonth()->toDateString();
        $to = !empty($args['date_to']) ? $args['date_to'] : today()->toDateString();

        $totalChildren = Child::count();
        $activeChildren = Child::where('status', 'active')->count();
        $newChildren = Child::whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->get(['id', 'name', 'code', 'main_specialist', 'created_at']);

        // Attendance & absence stats across period (and all-time fallback if period empty)
        $schedules = SessionSchedule::with('child:id,name')
            ->whereDate('session_date', '>=', $from)
            ->whereDate('session_date', '<=', $to)
            ->get();

        $allTimeUsed = false;
        if ($schedules->isEmpty()) {
            $schedules = SessionSchedule::with('child:id,name')->get();
            $allTimeUsed = true;
        }

        $byChild = [];
        foreach ($schedules as $s) {
            $cid = $s->child_id;
            if (!isset($byChild[$cid])) {
                $byChild[$cid] = [
                    'child_id'  => $cid,
                    'name'      => $s->child?->name ?? ('طفل #' . $cid),
                    'total'     => 0,
                    'attended'  => 0,
                    'absent'    => 0,
                    'apologies' => 0,
                ];
            }
            $byChild[$cid]['total']++;
            if ($s->status === 'cancelled' || str_contains($s->notes ?? '', 'اعتذار')) {
                $byChild[$cid]['apologies']++;
            } elseif ($s->attendance_status === 'attended') {
                $byChild[$cid]['attended']++;
            } elseif ($s->attendance_status === 'absent') {
                $byChild[$cid]['absent']++;
            }
        }

        $list = array_values($byChild);
        foreach ($list as &$row) {
            $denom = $row['attended'] + $row['absent'] + $row['apologies'];
            $row['attendance_rate_pct'] = $denom > 0 ? round(($row['attended'] / $denom) * 100) : 0;
        }
        unset($row);

        $mostCommitted = $list;
        usort($mostCommitted, fn ($a, $b) => [$b['attended'], $b['attendance_rate_pct']] <=> [$a['attended'], $a['attendance_rate_pct']]);

        $mostAbsent = array_values(array_filter($list, fn ($r) => ($r['absent'] + $r['apologies']) > 0));
        usort($mostAbsent, fn ($a, $b) => [$b['absent'] + $b['apologies'], $b['absent']] <=> [$a['absent'] + $a['apologies'], $a['absent']]);

        // Distinct children who actually visited in period
        $uniqueVisitedChildren = $schedules->where('attendance_status', 'attended')->pluck('child_id')->unique()->count();

        // Low balance children
        $lowBalance = Invoice::where('payment_status', '!=', 'refunded')
            ->selectRaw('child_id, child_name, SUM(GREATEST(sessions_count - consumed_sessions, 0)) as remaining')
            ->groupBy('child_id', 'child_name')
            ->havingRaw('SUM(GREATEST(sessions_count - consumed_sessions, 0)) <= 2 AND SUM(sessions_count) > 0')
            ->take(10)
            ->get()
            ->map(fn ($r) => ['child' => $r->child_name, 'remaining_sessions' => (int) $r->remaining])
            ->all();

        return [
            'period'                    => "{$from} إلى {$to}",
            'stats_scope'               => $allTimeUsed ? 'كل الفترات (لعدم وجود جلسات في الفترة المحددة)' : 'الفترة المحددة',
            'total_registered_children' => $totalChildren,
            'active_children'           => $activeChildren,
            'new_children_in_period'    => $newChildren->count(),
            'new_children_names'        => $newChildren->pluck('name')->take(15)->all(),
            'unique_children_attended'  => $uniqueVisitedChildren,
            'most_committed_children'   => array_slice($mostCommitted, 0, 5),
            'most_absent_or_apologizing'=> array_slice($mostAbsent, 0, 5),
            'low_balance_children'      => $lowBalance,
        ];
    }

    private static function getSpecialistsWorkload(array $args): array
    {
        $from = $args['date_from'] ?? null;
        $to = $args['date_to'] ?? null;

        $specialists = Specialist::where('status', 'active')->get();
        $schedQuery = SessionSchedule::query();
        if ($from) {
            $schedQuery->whereDate('session_date', '>=', $from);
        }
        if ($to) {
            $schedQuery->whereDate('session_date', '<=', $to);
        }
        $schedules = $schedQuery->get();

        $invQuery = Invoice::where('payment_status', '!=', 'refunded');
        if ($from) {
            $invQuery->whereDate('invoice_date', '>=', $from);
        }
        if ($to) {
            $invQuery->whereDate('invoice_date', '<=', $to);
        }
        $invoices = $invQuery->get();

        $rows = [];
        foreach ($specialists as $sp) {
            $spScheds = $schedules->filter(fn ($s) => (int) $s->specialist_id === (int) $sp->id || $s->specialist_name === $sp->name);
            $assignedMainCount = Child::where('status', 'active')->where('main_specialist', $sp->name)->count();
            $uniqueChildrenInSessions = $spScheds->pluck('child_id')->unique()->count();
            $spRevenue = (float) $invoices->filter(fn ($i) => (int) $i->specialist_id === (int) $sp->id || $i->specialist_name === $sp->name)->sum('paid_amount');

            $rows[] = [
                'name'                     => $sp->name,
                'specialization'           => $sp->specialization,
                'main_assigned_children'   => $assignedMainCount,
                'active_children_sessions' => $uniqueChildrenInSessions,
                'total_sessions'           => $spScheds->count(),
                'attended_sessions'        => $spScheds->where('attendance_status', 'attended')->count(),
                'scheduled_upcoming'       => $spScheds->where('status', 'scheduled')->where('attendance_status', 'pending')->count(),
                'cancelled_apologies'      => $spScheds->where('status', 'cancelled')->count(),
                'collected_revenue'        => round($spRevenue, 2),
            ];
        }

        usort($rows, fn ($a, $b) => [$b['active_children_sessions'], $b['total_sessions'], $b['main_assigned_children']] <=> [$a['active_children_sessions'], $a['total_sessions'], $a['main_assigned_children']]);

        return [
            'period'      => $from ? ($from . ' إلى ' . ($to ?: today()->toDateString())) : 'كل الفترات',
            'specialists' => $rows,
        ];
    }

    private static function getFinancialOverview(array $args): array
    {
        $from = !empty($args['date_from']) ? $args['date_from'] : now()->startOfMonth()->toDateString();
        $to = !empty($args['date_to']) ? $args['date_to'] : today()->toDateString();
        $currency = SettingController::getSettings()['currency'] ?? 'ج.م';

        $invoices = Invoice::whereDate('invoice_date', '>=', $from)
            ->whereDate('invoice_date', '<=', $to)
            ->get();

        $expenses = Expense::whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to)
            ->get();

        $netBilled = (float) $invoices->where('payment_status', '!=', 'refunded')->sum('net_amount');
        $collected = (float) $invoices->sum('paid_amount');
        $refunded = (float) $invoices->sum('refunded_amount');
        $totalExpenses = (float) $expenses->sum('amount');

        // All outstanding debts across the center
        $debts = Invoice::where('payment_status', '!=', 'refunded')
            ->where('remaining_amount', '>', 0)
            ->orderByDesc('remaining_amount')
            ->get();

        $refundList = $invoices->filter(fn ($i) => (float) $i->refunded_amount > 0)
            ->map(fn ($i) => [
                'invoice' => $i->invoice_number,
                'child'   => $i->child_name,
                'amount'  => (float) $i->refunded_amount,
                'reason'  => $i->refund_reason,
                'by'      => $i->refunded_by,
            ])->values()->all();

        return [
            'period'               => "{$from} إلى {$to}",
            'currency'             => $currency,
            'invoices_count'       => $invoices->count(),
            'net_billed'           => round($netBilled, 2),
            'total_collected'      => round($collected, 2),
            'total_refunded'       => round($refunded, 2),
            'total_expenses'       => round($totalExpenses, 2),
            'net_profit_collected' => round($collected - $totalExpenses, 2),
            'total_center_debts'   => round((float) $debts->sum('remaining_amount'), 2),
            'top_debtors'          => $debts->take(8)->map(fn ($d) => [
                'child'     => $d->child_name,
                'parent'    => $d->parent_name,
                'invoice'   => $d->invoice_number,
                'remaining' => (float) $d->remaining_amount,
            ])->values()->all(),
            'refunds'              => $refundList,
        ];
    }

    private static function searchChildDetails(array $args): array
    {
        $q = trim((string) ($args['query'] ?? ''));
        $children = Child::where('name', 'like', "%{$q}%")
            ->orWhere('code', 'like', "%{$q}%")
            ->orWhere('phone', 'like', "%{$q}%")
            ->take(5)
            ->get();

        if ($children->isEmpty()) {
            return ['found' => false, 'message' => "لم يتم العثور على طفل مطابق لـ ({$q})."];
        }

        $items = [];
        foreach ($children as $ch) {
            $activeInv = Invoice::where('child_id', $ch->id)->where('payment_status', '!=', 'refunded')->get();
            $remSessions = max(0, (int) $activeInv->sum('sessions_count') - (int) $activeInv->sum('consumed_sessions'));
            $debt = (float) $activeInv->sum('remaining_amount');

            $upcoming = SessionSchedule::where('child_id', $ch->id)
                ->where('status', 'scheduled')
                ->whereDate('session_date', '>=', today())
                ->orderBy('session_date')
                ->orderBy('start_time')
                ->take(3)
                ->get()
                ->map(fn ($s) => $s->session_date->format('Y-m-d') . ' ' . substr((string) $s->start_time, 0, 5) . " ({$s->specialist_name} - {$s->room_name})")
                ->all();

            $lastTherapy = TherapySession::where('child_id', $ch->id)->latest('session_date')->first();

            $items[] = [
                'name'                => $ch->name,
                'code'                => $ch->code,
                'age'                 => $ch->age_text,
                'status'              => $ch->status,
                'parent_name'         => $ch->parent_name,
                'phone'               => $ch->phone,
                'main_specialist'     => $ch->main_specialist,
                'diagnoses'           => $ch->diagnoses_list,
                'remaining_sessions'  => $remSessions,
                'outstanding_debt'    => round($debt, 2),
                'upcoming_sessions'   => $upcoming,
                'last_session_date'   => $lastTherapy?->session_date?->format('Y-m-d'),
                'last_session_notes'  => $lastTherapy ? mb_substr((string) $lastTherapy->clinical_notes, 0, 220) : null,
            ];
        }

        return ['found' => true, 'children' => $items];
    }

    private static function getWaitlistAndBookings(array $args): array
    {
        $date = !empty($args['date']) ? $args['date'] : today()->toDateString();

        $waitlist = Waitlist::with(['child:id,name', 'specialist:id,name'])
            ->whereDate('created_at', $date)
            ->orderBy('created_at')
            ->get()
            ->map(fn ($w) => [
                'child'      => $w->child?->name ?? '',
                'specialist' => $w->specialist?->name ?? '',
                'status'     => $w->status,
            ])->all();

        $pendingBookings = ConsultationBooking::where('status', 'pending')
            ->latest()
            ->take(10)
            ->get()
            ->map(fn ($b) => [
                'code'    => $b->booking_code,
                'child'   => $b->child_name,
                'parent'  => $b->parent_name,
                'phone'   => $b->phone,
                'service' => $b->service,
                'date'    => $b->created_at?->format('Y-m-d H:i'),
            ])->all();

        $urgentNotes = ParentMessage::with('child:id,name')
            ->where('is_urgent', true)
            ->whereNull('doctor_reply')
            ->whereNull('acknowledged_at')
            ->latest()
            ->take(10)
            ->get()
            ->map(fn ($m) => [
                'child'   => $m->child?->name ?? '',
                'subject' => $m->subject,
                'message' => mb_substr((string) $m->message, 0, 140),
                'time'    => $m->created_at?->format('Y-m-d H:i'),
            ])->all();

        return [
            'date'                    => $date,
            'waitlist_count'          => count($waitlist),
            'waitlist'                => $waitlist,
            'pending_bookings_count'  => count($pendingBookings),
            'pending_bookings'        => $pendingBookings,
            'urgent_unreplied_notes'  => $urgentNotes,
        ];
    }
}
