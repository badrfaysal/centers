<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\ParentMessage;
use App\Models\SessionSchedule;
use App\Models\Specialist;
use App\Models\TherapySession;
use App\Models\Waitlist;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $settings = SettingController::getSettings();
        $today = Carbon::today();
        $currentYear = $today->year;

        // 1. Therapists (Specialists)
        $therapists = Specialist::all()->map(function ($sp) {
            $isPerSession = $sp->salary_type === 'per_session';
            return [
                'name'         => $sp->name,
                'salary_type'  => $sp->salary_type ?? 'fixed',
                'salary'       => $isPerSession ? 0.0 : (float) ($sp->monthly_salary ?? $sp->session_rate ?? 0),
                'session_rate' => $isPerSession ? (float) ($sp->payout_rate ?? $sp->session_rate ?? 0) : 0.0,
            ];
        })->values()->all();

        $employeesMonthlySalary = (float) Employee::where('status', 'active')->sum('salary');

        // 2. Last attended date per child (from SessionSchedule & TherapySession)
        $lastAttendedByChild = [];
        SessionSchedule::where('attendance_status', 'attended')
            ->whereDate('session_date', '<=', $today)
            ->selectRaw('child_id, MAX(session_date) as last_date')
            ->groupBy('child_id')
            ->get()
            ->each(function ($row) use (&$lastAttendedByChild) {
                $lastAttendedByChild[$row->child_id] = Carbon::parse($row->last_date)->format('Y-m-d');
            });

        TherapySession::selectRaw('child_id, MAX(session_date) as last_date')
            ->groupBy('child_id')
            ->get()
            ->each(function ($row) use (&$lastAttendedByChild) {
                $d = Carbon::parse($row->last_date)->format('Y-m-d');
                if (!isset($lastAttendedByChild[$row->child_id]) || $d > $lastAttendedByChild[$row->child_id]) {
                    $lastAttendedByChild[$row->child_id] = $d;
                }
            });

        // 3. Children
        $children = Child::all()->map(function ($c) use ($lastAttendedByChild, $currentYear) {
            $dxList = $c->diagnoses_list;
            $dx = !empty($dxList) ? $dxList[0] : ($c->diagnosis_category ?: 'لم يتم التشخيص بعد');
            $age = null;
            if ($c->birth_date) {
                $calcAge = Carbon::parse($c->birth_date)->age;
                if ($calcAge >= 0 && $calcAge <= 30) {
                    $age = (int) $calcAge;
                }
            }

            return [
                'name'       => $c->name,
                'dx'         => $dx,
                'gender'     => $c->gender === 'female' ? 'أنثى' : 'ذكر',
                'age'        => $age,
                'joined'     => ($c->created_at && $c->created_at->year == $currentYear) ? ($c->created_at->month - 1) : null,
                'joinedDate' => $c->created_at ? $c->created_at->format('Y-m-d') : null,
                'th'         => $c->main_specialist ?: '',
                'lastSeen'   => $lastAttendedByChild[$c->id] ?? null,
            ];
        })->values()->all();

        // 4. Sessions (SessionSchedule + any extra TherapySession not in schedule)
        $sessions = [];
        $scheduledKeys = [];

        $schedules = SessionSchedule::with('child')->get();
        foreach ($schedules as $s) {
            if (!$s->session_date) {
                continue;
            }
            $dateStr = $s->session_date->format('Y-m-d');
            $notesStr = $s->notes ?? '';

            if ($s->status === 'cancelled') {
                $status = (str_contains($notesStr, 'الأخصائي') || str_contains($notesStr, 'أخصائي'))
                    ? 'اعتذار الأخصائي'
                    : 'اعتذار الأهل';
            } elseif ($s->attendance_status === 'attended' || $s->status === 'completed') {
                $status = 'حضور';
            } elseif ($s->attendance_status === 'absent') {
                $status = 'غياب';
            } else {
                // Skip unrecorded future scheduled sessions from historical attendance stats
                if ($dateStr > $today->format('Y-m-d')) {
                    continue;
                }
                $status = 'غياب';
            }

            $hour = 10;
            if ($s->start_time) {
                try {
                    $hour = (int) Carbon::parse($s->start_time)->format('G');
                } catch (\Throwable $e) {
                    $hour = 10;
                }
            }

            $childName = $s->child ? $s->child->name : 'غير محدد';
            $scheduledKeys[$s->child_id . '|' . $dateStr] = true;

            $sessions[] = [
                'date'   => $dateStr,
                'child'  => $childName,
                'th'     => $s->specialist_name ?: 'غير محدد',
                'status' => $status,
                'type'   => $s->session_title ?: 'تخاطب',
                'room'   => $s->room_name ?: 'غير محدد',
                'hour'   => $hour,
            ];
        }

        // Include documented TherapySessions that weren't in SessionSchedule
        $therapySessions = TherapySession::with('child')->get();
        foreach ($therapySessions as $ts) {
            if (!$ts->session_date) {
                continue;
            }
            $dateStr = Carbon::parse($ts->session_date)->format('Y-m-d');
            $key = $ts->child_id . '|' . $dateStr;
            if (isset($scheduledKeys[$key])) {
                continue;
            }
            $sessions[] = [
                'date'   => $dateStr,
                'child'  => $ts->child ? $ts->child->name : 'غير محدد',
                'th'     => $ts->specialist_name ?: 'غير محدد',
                'status' => 'حضور',
                'type'   => $ts->session_type ?: 'تخاطب',
                'room'   => 'غير محدد',
                'hour'   => 12,
            ];
        }

        // 5. Invoices
        $invoices = Invoice::with(['child', 'specialist'])->get()->map(function ($inv) {
            $date = $inv->invoice_date
                ? $inv->invoice_date->format('Y-m-d')
                : ($inv->created_at ? $inv->created_at->format('Y-m-d') : date('Y-m-d'));

            $total = (float) ($inv->net_amount > 0 ? $inv->net_amount : $inv->total_amount);

            return [
                'date'   => $date,
                'child'  => $inv->child_name ?: ($inv->child?->name ?? 'غير محدد'),
                'parent' => $inv->parent_name ?: ($inv->child?->parent_name ?? 'غير محدد'),
                'th'     => $inv->specialist_name ?: ($inv->specialist?->name ?? 'غير محدد'),
                'total'  => $total,
                'paid'   => (float) ($inv->paid_amount ?? 0),
            ];
        })->values()->all();

        // 6. Expenses
        $expenses = Expense::all()->map(function ($e) {
            $date = $e->expense_date
                ? $e->expense_date->format('Y-m-d')
                : ($e->created_at ? $e->created_at->format('Y-m-d') : date('Y-m-d'));

            return [
                'date'   => $date,
                'cat'    => $e->statement ?: 'مصروفات أخرى',
                'amount' => (float) ($e->amount ?? 0),
            ];
        })->values()->all();

        // 7. Parent Messages (Notes) & Waitlist
        $notes = [
            'total'   => ParentMessage::count(),
            'pending' => ParentMessage::whereNull('doctor_reply')->count(),
            'urgent'  => ParentMessage::where('is_urgent', true)->count(),
            'replied' => ParentMessage::whereNotNull('doctor_reply')->count(),
        ];

        $waiting = Waitlist::where('status', 'waiting')->count();

        $reportData = [
            'today'                  => $today->format('Y-m-d'),
            'year'                   => $currentYear,
            'currency'               => $settings['currency'] ?? 'ج.م',
            'therapists'             => $therapists,
            'employeesMonthlySalary' => $employeesMonthlySalary,
            'children'               => $children,
            'sessions'               => $sessions,
            'invoices'               => $invoices,
            'expenses'               => $expenses,
            'notes'                  => $notes,
            'waiting'                => $waiting,
        ];

        return view('reports.index', compact('settings', 'reportData'));
    }
}
