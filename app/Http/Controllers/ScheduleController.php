<?php

namespace App\Http\Controllers;

use App\Models\SessionSchedule;
use App\Models\Child;
use App\Models\Specialist;
use App\Models\Invoice;
use App\Models\Waitlist;
use App\Models\ParentMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class ScheduleController extends Controller
{
    /**
     * Resolve the logged-in specialist record safely (by user_id first, then name).
     */
    private function resolveCurrentSpecialist(): ?Specialist
    {
        $user = auth()->user();
        if (!$user || $user->role !== 'specialist') {
            return null;
        }
        return Specialist::where('user_id', $user->id)->first()
            ?? Specialist::where('name', $user->name)->first();
    }

    /**
     * Check if a room, specialist, or child has an overlapping non-cancelled session.
     */
    private function findConflicts(string $date, string $startTime, string $endTime, string $roomName, string $specialistName, int $childId, ?int $ignoreId = null): ?string
    {
        $base = function () use ($date, $startTime, $endTime, $ignoreId) {
            $q = SessionSchedule::whereDate('session_date', $date)
                ->where('status', '!=', 'cancelled')
                ->where(function ($t) use ($startTime, $endTime) {
                    $t->where('start_time', '<', $endTime)
                      ->whereRaw("COALESCE(end_time, ADDTIME(start_time, '00:45:00')) > ?", [$startTime]);
                });
            if ($ignoreId) {
                $q->where('id', '!=', $ignoreId);
            }
            return $q;
        };

        if ($base()->where('room_name', $roomName)->exists()) {
            return "الغرفة ({$roomName}) مشغولة في هذا الموعد بطفل آخر، برجاء اختيار غرفة أو قاعة أخرى.";
        }

        if ($base()->where('specialist_name', $specialistName)->exists()) {
            return "الأخصائي ({$specialistName}) لديه جلسة أخرى في نفس التوقيت، برجاء تعديل وقت الجلسة.";
        }

        if ($base()->where('child_id', $childId)->exists()) {
            return "هذا الطفل لديه جلسة أخرى محجوزة في نفس التوقيت، لا يمكن حجز جلستين متداخلتين لنفس الطفل.";
        }

        return null;
    }

    /**
     * Display the Master Multi-Specialist Timetable and Calendar.
     */
    public function index(Request $request)
    {
        $query = SessionSchedule::with(['child', 'specialist'])->latest('session_date');

        if ($request->filled('specialist') && $request->specialist !== 'all') {
            $query->where('specialist_name', $request->specialist);
        }

        if ($request->filled('room') && $request->room !== 'all') {
            $query->where('room_name', $request->room);
        }

        if ($request->filled('child_id')) {
            $query->where('child_id', $request->child_id);
        }

        if ($request->filled('date')) {
            $query->whereDate('session_date', $request->date);
        }

        $schedules = $query->paginate(15);

        $todayCount = SessionSchedule::whereDate('session_date', Carbon::today())->count();
        $thisWeekCount = SessionSchedule::whereBetween('session_date', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])->count();
        $totalScheduledCount = SessionSchedule::where('status', 'scheduled')->count();

        $specialists = Specialist::where('status', 'active')->orderBy('name')->get();
        $children = Child::where('status', 'active')->orderBy('name')->get();
        $rooms = $this->getRoomsList();

        $allCalendarSessions = SessionSchedule::with(['child', 'specialist', 'invoice'])->get();
        $reportedKeys = \App\Models\TherapySession::select('child_id', 'session_date')
            ->get()
            ->map(fn ($ts) => $ts->child_id . '_' . ($ts->session_date ? $ts->session_date->format('Y-m-d') : ''))
            ->flip();

        $calendarEvents = $allCalendarSessions->map(function ($s) use ($reportedKeys) {
            $dateStr = $s->session_date ? $s->session_date->format('Y-m-d') : '';
            $inv = $s->invoice;
            $isPaid = (bool) ($inv && $inv->payment_status !== 'refunded');
            return [
                'id'                   => $s->id,
                'child_id'             => $s->child_id,
                'specialist_id'        => $s->specialist_id,
                'invoice_id'           => $isPaid ? $inv->id : null,
                'invoice_number'       => $isPaid ? ($inv->invoice_number ?? '#' . $inv->id) : null,
                'invoice_paid_amount'  => $isPaid ? (float) $inv->paid_amount : 0,
                'invoice_session_price'=> $isPaid ? (float) $inv->session_price : 0,
                'is_paid'              => $isPaid,
                'invoice_consumed'     => (bool) $s->invoice_consumed,
                'has_report'           => isset($reportedKeys[$s->child_id . '_' . $dateStr]),
                'child_name'           => $s->child ? $s->child->name : 'طفل',
                'specialist_name'      => $s->specialist_name,
                'session_title'        => $s->session_title,
                'session_date'         => $dateStr,
                'start_time'           => $s->start_time,
                'end_time'             => $s->end_time,
                'formatted_time_range' => $s->formatted_time_range,
                'status'               => $s->status,
                'color'                => $s->calendar_color,
                'room_name'            => $s->room_name,
                'day_name_arabic'      => $s->day_name_arabic,
                'attendance_status'    => $s->attendance_status,
                'notes'                => $s->notes,
                'whatsapp_reminder_url'=> $s->whatsapp_reminder_url,
            ];
        })->values();

        $sessionTypes = SettingController::getDropdownList('session_types');

        return view('schedules.index', compact(
            'schedules',
            'calendarEvents',
            'todayCount',
            'thisWeekCount',
            'totalScheduledCount',
            'specialists',
            'children',
            'rooms',
            'sessionTypes'
        ));
    }

    /**
     * Display the Specialist's Personal Timetable in Doctor Portal.
     */
    public function specialistTimetable(Request $request)
    {
        $specialists = Specialist::where('status', 'active')->orderBy('name')->get();
        $currentSpec = $this->resolveCurrentSpecialist();

        if (auth()->user()->role === 'specialist') {
            $selectedSpecialistName = $currentSpec ? $currentSpec->name : auth()->user()->name;
            $selectedSpecialistId = $currentSpec?->id;
        } else {
            $selectedSpecialistName = $request->input('specialist') ?? ($specialists->first()->name ?? '');
            $selectedSpecialistId = $specialists->firstWhere('name', $selectedSpecialistName)?->id;
        }

        $filterSpec = function ($q) use ($selectedSpecialistId, $selectedSpecialistName) {
            $q->where(function ($sub) use ($selectedSpecialistId, $selectedSpecialistName) {
                if ($selectedSpecialistId) {
                    $sub->where('specialist_id', $selectedSpecialistId)
                        ->orWhere('specialist_name', $selectedSpecialistName);
                } else {
                    $sub->where('specialist_name', $selectedSpecialistName);
                }
            });
        };

        $todaySessions = SessionSchedule::with('child')
            ->tap($filterSpec)
            ->whereDate('session_date', Carbon::today())
            ->orderBy('start_time')
            ->get();

        $weekSessions = SessionSchedule::with(['child', 'invoice'])
            ->tap($filterSpec)
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->get();

        $assignedChildren = Child::where('main_specialist', 'like', "%{$selectedSpecialistName}%")->get();
        $allChildren = Child::where('status', 'active')->orderBy('name')->get();
        $rooms = $this->getRoomsList();

        $reportedKeys = \App\Models\TherapySession::select('child_id', 'session_date')
            ->get()
            ->map(fn ($ts) => $ts->child_id . '_' . ($ts->session_date ? $ts->session_date->format('Y-m-d') : ''))
            ->flip();

        $calendarEvents = $weekSessions->map(function ($s) use ($reportedKeys) {
            $dateStr = $s->session_date ? $s->session_date->format('Y-m-d') : '';
            $inv = $s->invoice;
            $isPaid = (bool) ($inv && $inv->payment_status !== 'refunded');
            return [
                'id'                   => $s->id,
                'child_id'             => $s->child_id,
                'specialist_id'        => $s->specialist_id,
                'invoice_id'           => $isPaid ? $inv->id : null,
                'invoice_number'       => $isPaid ? ($inv->invoice_number ?? '#' . $inv->id) : null,
                'is_paid'              => $isPaid,
                'invoice_consumed'     => (bool) $s->invoice_consumed,
                'has_report'           => isset($reportedKeys[$s->child_id . '_' . $dateStr]),
                'child_name'           => $s->child ? $s->child->name : 'طفل',
                'specialist_name'      => $s->specialist_name,
                'session_title'        => $s->session_title,
                'session_date'         => $dateStr,
                'start_time'           => $s->start_time,
                'end_time'             => $s->end_time,
                'formatted_time_range' => $s->formatted_time_range,
                'status'               => $s->status,
                'color'                => $s->calendar_color,
                'room_name'            => $s->room_name,
                'day_name_arabic'      => $s->day_name_arabic,
                'attendance_status'    => $s->attendance_status,
                'notes'                => $s->notes,
                'whatsapp_reminder_url'=> $s->whatsapp_reminder_url,
            ];
        })->values();

        $sessionTypes = SettingController::getDropdownList('session_types');

        return view('schedules.specialist_timetable', compact(
            'specialists',
            'selectedSpecialistName',
            'todaySessions',
            'weekSessions',
            'calendarEvents',
            'assignedChildren',
            'allChildren',
            'rooms',
            'sessionTypes'
        ));
    }

    /**
     * Apologize for a full day of sessions for a specialist.
     */
    public function apologizeDay(Request $request)
    {
        $validated = $request->validate([
            'specialist_name' => 'required|string',
            'session_date'    => 'required|date',
            'notes'           => 'nullable|string|max:500',
        ]);

        if (Carbon::parse($validated['session_date'])->isPast() && !Carbon::parse($validated['session_date'])->isToday()) {
            return back()->with('error', 'لا يمكن الاعتذار عن يوم مضى تاريخه.');
        }

        // Enforce ownership for specialist users
        $currentSpec = $this->resolveCurrentSpecialist();
        if (auth()->user()->role === 'specialist') {
            $ownName = $currentSpec ? $currentSpec->name : auth()->user()->name;
            $validated['specialist_name'] = $ownName;
        }

        $specialist = $currentSpec ?? Specialist::where('name', $validated['specialist_name'])->first();

        $sessions = SessionSchedule::with('child')
            ->where(function ($q) use ($specialist, $validated) {
                if ($specialist) {
                    $q->where('specialist_id', $specialist->id)
                      ->orWhere('specialist_name', $validated['specialist_name']);
                } else {
                    $q->where('specialist_name', $validated['specialist_name']);
                }
            })
            ->whereDate('session_date', $validated['session_date'])
            ->where('status', 'scheduled')
            ->get();

        if ($sessions->isEmpty()) {
            return back()->with('error', 'لا توجد جلسات مجدولة (غير مكتملة) في هذا اليوم للاعتذار عنها.');
        }

        $newNote = 'اعتذار الأخصائي عن اليوم لظروف طارئة' . (!empty($validated['notes']) ? ' - ' . $validated['notes'] : '');
        foreach ($sessions as $sessionSchedule) {
            $sessionSchedule->notes = $sessionSchedule->notes ? $sessionSchedule->notes . "\n" . $newNote : $newNote;
            $sessionSchedule->status = 'cancelled';
            $sessionSchedule->save();

            // Cancel today's waitlist entry if present
            if (Carbon::parse($sessionSchedule->session_date)->isToday()) {
                Waitlist::where('child_id', $sessionSchedule->child_id)
                    ->where('specialist_id', $sessionSchedule->specialist_id)
                    ->where('status', 'waiting')
                    ->update(['status' => 'cancelled']);
            }
        }

        $childrenIds = $sessions->pluck('child_id')->unique();

        foreach ($childrenIds as $childId) {
            $child = Child::find($childId);
            if (!$child) {
                continue;
            }
            $firstSess = $sessions->firstWhere('child_id', $childId);

            ParentMessage::create([
                'child_id'            => $childId,
                'specialist_id'       => $specialist?->id,
                'session_schedule_id' => $firstSess?->id,
                'parent_name'         => 'الأخصائي: ' . $validated['specialist_name'],
                'recipient_type'      => 'center',
                'sender_role'         => 'specialist',
                'status'              => 'new',
                'subject'             => 'اعتذار طارئ عن يوم عمل: ' . $validated['session_date'],
                'message'             => "نعتذر لكم، لقد اعتذر الأخصائي ({$validated['specialist_name']}) عن عمل يوم {$validated['session_date']} لظروف طارئة. يرجى العلم أنه جاري توفير أخصائي بديل لتغطية الجلسة في نفس الموعد.",
                'is_urgent'           => true,
            ]);
        }

        return back()->with('success', 'تم إرسال إشعار اعتذارك للإدارة ولأولياء الأمور بنجاح. سيتم توفير أخصائي بديل لتغطية الجلسات.');
    }

    /**
     * Apologize for a specific session for a specialist.
     */
    public function apologizeSession(Request $request, SessionSchedule $sessionSchedule)
    {
        $validated = $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        // Ownership check for specialist
        if (auth()->user()->role === 'specialist') {
            $currentSpec = $this->resolveCurrentSpecialist();
            $owns = ($currentSpec && (int) $sessionSchedule->specialist_id === (int) $currentSpec->id)
                || $sessionSchedule->specialist_name === ($currentSpec?->name ?? auth()->user()->name);
            if (!$owns) {
                abort(403, 'لا يمكنك الاعتذار عن جلسة تخص أخصائياً آخر.');
            }
        }

        if ($sessionSchedule->status === 'cancelled') {
            return back()->with('error', 'هذه الجلسة ملغاة بالفعل.');
        }

        if ($sessionSchedule->attendance_status === 'attended' || $sessionSchedule->status === 'completed') {
            return back()->with('error', 'لا يمكن الاعتذار عن جلسة تم حضورها بالفعل.');
        }

        if (Carbon::parse($sessionSchedule->session_date)->isPast() && !Carbon::parse($sessionSchedule->session_date)->isToday()) {
            return back()->with('error', 'لا يمكن الاعتذار عن جلسة مضى تاريخها.');
        }

        $newNote = 'اعتذار الأخصائي لظروف طارئة' . (!empty($validated['notes']) ? ' - ' . $validated['notes'] : '');
        $sessionSchedule->notes = $sessionSchedule->notes ? $sessionSchedule->notes . "\n" . $newNote : $newNote;
        $sessionSchedule->status = 'cancelled';
        $sessionSchedule->save();

        if (Carbon::parse($sessionSchedule->session_date)->isToday()) {
            Waitlist::where('child_id', $sessionSchedule->child_id)
                ->where('specialist_id', $sessionSchedule->specialist_id)
                ->where('status', 'waiting')
                ->update(['status' => 'cancelled']);
        }

        $child = $sessionSchedule->child;
        if ($child) {
            $dateStr = $sessionSchedule->session_date ? $sessionSchedule->session_date->format('Y-m-d') : '';
            ParentMessage::create([
                'child_id'            => $child->id,
                'specialist_id'       => $sessionSchedule->specialist_id,
                'session_schedule_id' => $sessionSchedule->id,
                'parent_name'         => 'الأخصائي: ' . $sessionSchedule->specialist_name,
                'recipient_type'      => 'center',
                'sender_role'         => 'specialist',
                'status'              => 'new',
                'subject'             => 'اعتذار طارئ للأخصائي عن الجلسة',
                'message'             => "نعتذر لكم، تم الاعتذار عن جلسة الأخصائي ({$sessionSchedule->specialist_name}) بتاريخ {$dateStr} الساعة {$sessionSchedule->formatted_time_range} لظروف طارئة. سيتم إشعاركم في حال تم استبدال الأخصائي بأخصائي آخر.",
                'is_urgent'           => true,
            ]);
        }

        return back()->with('success', 'تم تسجيل الاعتذار عن الجلسة بنجاح، وتم إشعار الإدارة وولي الأمر.');
    }

    /**
     * Store a newly created session schedule.
     */
    public function store(Request $request)
    {
        if ($request->filled('session_date') && Carbon::parse($request->session_date)->isPast() && !Carbon::parse($request->session_date)->isToday()) {
            return redirect()->back()->with('error', 'لا يمكن جدولة موعد في تاريخ مضى.');
        }

        $validated = $request->validate([
            'child_id'        => 'required|exists:children,id',
            'specialist_name' => 'required|string|max:100',
            'session_title'   => 'required|string|max:150',
            'session_date'    => 'required|date',
            'start_time'      => 'required',
            'end_time'        => 'nullable',
            'room_name'       => 'required|string|max:100',
            'is_recurring'    => 'nullable|boolean',
            'recurring_weeks' => 'nullable|integer|min:1|max:52',
            'notes'           => 'nullable|string|max:1000',
        ]);

        $validated['is_recurring'] = $request->boolean('is_recurring');

        $dateObj = Carbon::parse($validated['session_date']);
        $days = ['Saturday' => 'السبت', 'Sunday' => 'الأحد', 'Monday' => 'الإثنين', 'Tuesday' => 'الثلاثاء', 'Wednesday' => 'الأربعاء', 'Thursday' => 'الخميس', 'Friday' => 'الجمعة'];
        $validated['day_of_week'] = $days[$dateObj->format('l')] ?? $dateObj->format('l');

        $spec = Specialist::where('name', $validated['specialist_name'])->first();
        if ($spec) {
            $validated['specialist_id'] = $spec->id;
            $arabicDay = $validated['day_of_week'];
            if (is_array($spec->work_days) && !empty($spec->work_days) && !in_array($arabicDay, $spec->work_days, true)) {
                return redirect()->back()->with('error', "لا يمكن تسجيل الموعد. الأخصائي ({$spec->name}) لا يعمل في يوم {$arabicDay}.")->withInput();
            }
        }

        $settings = SettingController::getSettings();
        $defaultMins = max(15, (int) ($settings['default_session_min'] ?? 45));

        $st = Carbon::parse($validated['start_time']);
        $et = !empty($validated['end_time']) ? Carbon::parse($validated['end_time']) : $st->copy()->addMinutes($defaultMins);
        if ($et->lte($st)) {
            return redirect()->back()->with('error', 'وقت انتهاء الجلسة يجب أن يكون بعد وقت البدء.')->withInput();
        }

        $validated['start_time'] = $st->format('H:i:s');
        $validated['end_time'] = $et->format('H:i:s');

        $conflict = $this->findConflicts(
            $dateObj->toDateString(),
            $validated['start_time'],
            $validated['end_time'],
            $validated['room_name'],
            $validated['specialist_name'],
            (int) $validated['child_id']
        );
        if ($conflict) {
            return redirect()->back()->with('error', $conflict)->withInput();
        }

        SessionSchedule::create($validated);

        $skippedWeeks = 0;
        if ($validated['is_recurring']) {
            $weeks = (int) $request->input('recurring_weeks', 4);
            for ($i = 1; $i <= $weeks; $i++) {
                $nextDate = $dateObj->copy()->addWeeks($i)->toDateString();
                $recConflict = $this->findConflicts(
                    $nextDate,
                    $validated['start_time'],
                    $validated['end_time'],
                    $validated['room_name'],
                    $validated['specialist_name'],
                    (int) $validated['child_id']
                );
                if ($recConflict) {
                    $skippedWeeks++;
                    continue;
                }
                $recurringData = $validated;
                $recurringData['session_date'] = $nextDate;
                SessionSchedule::create($recurringData);
            }
        }

        $child = Child::find($validated['child_id']);
        $msg = "تم تحديد وجدولة موعد الجلسة للبطل ({$child->name}) بنجاح! ستظهر فوراً في جدول الأخصائي وكالندر ولي الأمر.";
        if ($skippedWeeks > 0) {
            $msg .= " (تم تخطي {$skippedWeeks} أسابيع مكررة لوجود تعارض في التوقيت أو الغرفة).";
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Update an existing schedule.
     */
    public function update(Request $request, SessionSchedule $schedule)
    {
        if (Carbon::parse($schedule->session_date)->isPast() && !Carbon::parse($schedule->session_date)->isToday()) {
            return redirect()->back()->with('error', 'لا يمكن تعديل جلسة مضى تاريخها.');
        }

        $validated = $request->validate([
            'child_id'        => 'required|exists:children,id',
            'specialist_name' => 'required|string',
            'session_title'   => 'required|string',
            'session_date'    => 'required|date',
            'start_time'      => 'required',
            'end_time'        => 'required',
            'room_name'       => 'required|string',
            'notes'           => 'nullable|string',
        ]);

        $dateObj = Carbon::parse($validated['session_date']);
        $days = ['Saturday' => 'السبت', 'Sunday' => 'الأحد', 'Monday' => 'الإثنين', 'Tuesday' => 'الثلاثاء', 'Wednesday' => 'الأربعاء', 'Thursday' => 'الخميس', 'Friday' => 'الجمعة'];
        $validated['day_of_week'] = $days[$dateObj->format('l')] ?? $dateObj->format('l');

        $spec = Specialist::where('name', $validated['specialist_name'])->first();
        if ($spec) {
            $validated['specialist_id'] = $spec->id;
            $arabicDay = $validated['day_of_week'];
            if (is_array($spec->work_days) && !empty($spec->work_days) && !in_array($arabicDay, $spec->work_days, true)) {
                return redirect()->back()->with('error', "لا يمكن تعديل الموعد. الأخصائي ({$spec->name}) لا يعمل في يوم {$arabicDay}.")->withInput();
            }
        }

        $st = Carbon::parse($validated['start_time']);
        $et = Carbon::parse($validated['end_time']);
        if ($et->lte($st)) {
            return redirect()->back()->with('error', 'وقت الانتهاء يجب أن يكون بعد وقت البدء.')->withInput();
        }
        $validated['start_time'] = $st->format('H:i:s');
        $validated['end_time'] = $et->format('H:i:s');

        $conflict = $this->findConflicts(
            $dateObj->toDateString(),
            $validated['start_time'],
            $validated['end_time'],
            $validated['room_name'],
            $validated['specialist_name'],
            (int) $validated['child_id'],
            $schedule->id
        );
        if ($conflict) {
            return redirect()->back()->with('error', $conflict)->withInput();
        }

        $validated['status'] = 'scheduled';
        $validated['attendance_status'] = 'pending';

        $oldSpecialist = $schedule->specialist_name;
        $schedule->update($validated);

        if ($oldSpecialist !== $validated['specialist_name']) {
            $child = $schedule->child;
            if ($child) {
                $dateStr = $dateObj->format('Y-m-d');
                ParentMessage::create([
                    'child_id'            => $child->id,
                    'specialist_id'       => $spec?->id,
                    'session_schedule_id' => $schedule->id,
                    'parent_name'         => 'إدارة المركز',
                    'recipient_type'      => 'center',
                    'sender_role'         => 'system',
                    'status'              => 'resolved',
                    'subject'             => 'تحديث عاجل: استبدال أخصائي الجلسة',
                    'message'             => "نحيطكم علماً بأنه تم تأكيد استبدال الأخصائي لجلسة طفلكم ({$child->name}) المجدولة بتاريخ {$dateStr}. سيقوم الأخصائي البديل ({$validated['specialist_name']}) بتقديم الجلسة بدلاً من الأخصائي ({$oldSpecialist}). شكراً لتفهمكم.",
                    'is_urgent'           => true,
                    'doctor_reply'        => 'تم تأكيد الموعد مع الأخصائي البديل.',
                    'acknowledged_at'     => now(),
                ]);
            }
        }

        return redirect()->back()->with('success', 'تم تعديل الموعد بنجاح!');
    }

    /**
     * Update attendance or status.
     * Note: Marking 'attended' is restricted to the Specialist (who actually conducts the session).
     */
    public function updateAttendance(Request $request, SessionSchedule $schedule)
    {
        if (Carbon::parse($schedule->session_date)->isPast() && !Carbon::parse($schedule->session_date)->isToday()) {
            return redirect()->back()->with('error', 'لا يمكن تعديل حضور جلسة مضى تاريخها.');
        }

        $validated = $request->validate([
            'attendance_status' => 'required|in:pending,attended,absent',
        ]);

        $user = auth()->user();

        if ($user && $user->role === 'specialist') {
            $currentSpec = $this->resolveCurrentSpecialist();
            $owns = ($currentSpec && (int) $schedule->specialist_id === (int) $currentSpec->id)
                || $schedule->specialist_name === ($currentSpec?->name ?? $user->name);
            if (!$owns) {
                abort(403, 'لا يمكنك تعديل حضور جلسة تخص أخصائياً آخر.');
            }
        } elseif ($validated['attendance_status'] === 'attended') {
            return redirect()->back()->with('error', 'تسجيل الحضور مقتصر على الأخصائي من بوابته؛ يمكنك تسجيل الدفع فقط من شاشة الإدارة.');
        }

        $update = [
            'attendance_status' => $validated['attendance_status'],
            'status'            => $validated['attendance_status'] === 'attended'
                ? 'completed'
                : ($validated['attendance_status'] === 'pending' ? 'scheduled' : $schedule->status),
        ];

        // Consume 1 prepaid/linked invoice session ONLY once when actually attended
        if ($validated['attendance_status'] === 'attended' && !$schedule->invoice_consumed) {
            $inv = $schedule->invoice_id ? Invoice::find($schedule->invoice_id) : null;
            if (!$inv || $inv->payment_status === 'refunded' || $inv->consumed_sessions >= $inv->sessions_count) {
                $inv = Invoice::where('child_id', $schedule->child_id)
                    ->where('payment_status', '!=', 'refunded')
                    ->whereRaw('consumed_sessions < sessions_count')
                    ->when($schedule->specialist_id, fn ($q) => $q->where('specialist_id', $schedule->specialist_id))
                    ->latest('id')
                    ->first();
            }
            if ($inv && $inv->consumed_sessions < $inv->sessions_count) {
                $inv->increment('consumed_sessions');
                $update['invoice_id'] = $inv->id;
                $update['invoice_consumed'] = true;
            }
        }

        $schedule->update($update);

        if ($validated['attendance_status'] === 'attended') {
            $this->triggerWaitlistCall($schedule);
        } elseif ($validated['attendance_status'] === 'absent' && Carbon::parse($schedule->session_date)->isToday()) {
            Waitlist::where('child_id', $schedule->child_id)
                ->where('specialist_id', $schedule->specialist_id)
                ->where('status', 'waiting')
                ->update(['status' => 'cancelled']);
        }

        return redirect()->back()->with('success', 'تم تحديث حالة الجلسة بنجاح.');
    }

    /**
     * Remove session schedule.
     */
    public function destroy(SessionSchedule $schedule)
    {
        if (Carbon::parse($schedule->session_date)->isPast() && !Carbon::parse($schedule->session_date)->isToday()) {
            return redirect()->back()->with('error', 'لا يمكن حذف جلسة مضى تاريخها.');
        }
        $schedule->delete();
        return redirect()->back()->with('success', 'تم حذف الموعد من الجدول بنجاح.');
    }

    /**
     * Reception Payment Recording ONLY (does NOT mark attendance or consume the session!).
     * Attendance & credit deduction happen exclusively when the Specialist conducts/logs the session.
     */
    public function storeAttendanceAndPayment(Request $request, SessionSchedule $schedule)
    {
        if (Carbon::parse($schedule->session_date)->isPast() && !Carbon::parse($schedule->session_date)->isToday()) {
            return redirect()->back()->with('error', 'لا يمكن تسجيل دفع لجلسة مضى تاريخها.');
        }

        if ($schedule->invoice_id && $schedule->invoice && $schedule->invoice->payment_status !== 'refunded') {
            return redirect()->back()->with('error', 'تم تسجيل الدفع لهذه الجلسة مسبقاً (فاتورة #' . ($schedule->invoice->invoice_number ?? $schedule->invoice_id) . ').');
        }

        $validated = $request->validate([
            'session_price'  => 'required|numeric|min:0',
            'sessions_count' => 'required|integer|min:1',
            'paid_amount'    => 'required|numeric|min:0',
            'payment_method' => 'required|in:cash,transfer,visa',
            'invoice_id'     => 'nullable|exists:invoices,id',
        ]);

        if ($request->filled('invoice_id')) {
            $invoice = Invoice::where('id', $request->invoice_id)
                ->where('payment_status', '!=', 'refunded')
                ->firstOrFail();

            $reservedElsewhere = SessionSchedule::where('invoice_id', $invoice->id)
                ->where('id', '!=', $schedule->id)
                ->where('invoice_consumed', false)
                ->where('status', 'scheduled')
                ->count();

            $available = $invoice->sessions_count - $invoice->consumed_sessions - $reservedElsewhere;
            if ($available > 0) {
                $schedule->update([
                    'invoice_id'       => $invoice->id,
                    'invoice_consumed' => false,
                ]);

                $this->triggerWaitlistCall($schedule);

                return redirect()->back()->with('success', 'تم تأكيد الدفع من الرصيد المدفوع مسبقاً! بانتظار تسجيل الحضور وبدء الجلسة من بوابة الأخصائي.');
            }
            return redirect()->back()->with('error', 'عذراً، رصيد الجلسات المتاح لهذه الفاتورة قد نفد أو محجوز لجلسات أخرى.');
        }

        $totalAmount = (float) $validated['session_price'] * (int) $validated['sessions_count'];
        $paidAmount = min((float) $validated['paid_amount'], $totalAmount);
        $remainingAmount = max(0, $totalAmount - $paidAmount);

        $paymentStatus = 'unpaid';
        if ($paidAmount > 0) {
            $paymentStatus = $remainingAmount <= 0 ? 'paid' : 'partial';
        }

        $child = $schedule->child;
        $specialist = $schedule->specialist;

        $invoice = Invoice::create([
            'invoice_number'      => Invoice::generateNextInvoiceNumber(),
            'child_id'            => $schedule->child_id,
            'specialist_id'       => $schedule->specialist_id,
            'child_name'          => $child->name,
            'specialist_name'     => $specialist ? $specialist->name : $schedule->specialist_name,
            'parent_name'         => $child->parent_name,
            'session_price'       => $validated['session_price'],
            'sessions_count'      => $validated['sessions_count'],
            'consumed_sessions'   => 0, // Deducted ONLY when Specialist records actual attendance!
            'total_amount'        => $totalAmount,
            'discount_amount'     => 0,
            'discount_percentage' => 0,
            'net_amount'          => $totalAmount,
            'paid_amount'         => $paidAmount,
            'remaining_amount'    => $remainingAmount,
            'payment_method'      => $validated['payment_method'],
            'payment_status'      => $paymentStatus,
            'invoice_date'        => now()->toDateString(),
        ]);

        // Link invoice ONLY — keep status 'scheduled' and attendance_status 'pending' for the Specialist!
        $schedule->update([
            'invoice_id'       => $invoice->id,
            'invoice_consumed' => false,
        ]);

        $this->triggerWaitlistCall($schedule);

        return redirect()->back()
            ->with('success', 'تم تسجيل الدفع وإصدار الفاتورة بنجاح! بانتظار تسجيل الحضور وبدء الجلسة من الأخصائي.')
            ->with('print_invoice_id', $invoice->id);
    }

    /**
     * Postpone a paid/scheduled session when parent leaves due to an emergency, keeping the paid credit intact.
     * Supports: (a) reschedule_now to a specific new date/time, OR (b) keep_open_credit for any future booking.
     */
    public function postponeWithCredit(Request $request, SessionSchedule $schedule)
    {
        if ($schedule->attendance_status === 'attended') {
            return redirect()->back()->with('error', 'لا يمكن تأجيل جلسة تم حضورها بالفعل.');
        }

        $validated = $request->validate([
            'mode'           => 'required|in:reschedule_now,keep_open_credit',
            'new_date'       => 'required_if:mode,reschedule_now|nullable|date',
            'new_start_time' => 'nullable',
            'new_end_time'   => 'nullable',
            'new_room'       => 'nullable|string|max:100',
            'reason'         => 'nullable|string|max:500',
        ]);

        $reasonText = trim((string) ($validated['reason'] ?? '')) ?: 'ظرف طارئ لولي الأمر';
        $child = $schedule->child;
        $oldDateStr = $schedule->session_date ? $schedule->session_date->format('Y-m-d') : '';
        $oldTimeRange = $schedule->formatted_time_range;

        if ($validated['mode'] === 'reschedule_now') {
            $newDateObj = Carbon::parse($validated['new_date']);
            if ($newDateObj->isPast() && !$newDateObj->isToday()) {
                return redirect()->back()->with('error', 'تاريخ الموعد البديل يجب أن يكون اليوم أو في المستقبل.');
            }

            $days = ['Saturday' => 'السبت', 'Sunday' => 'الأحد', 'Monday' => 'الإثنين', 'Tuesday' => 'الثلاثاء', 'Wednesday' => 'الأربعاء', 'Thursday' => 'الخميس', 'Friday' => 'الجمعة'];
            $arabicDay = $days[$newDateObj->format('l')] ?? $newDateObj->format('l');

            $spec = $schedule->specialist ?? Specialist::where('name', $schedule->specialist_name)->first();
            if ($spec && is_array($spec->work_days) && !empty($spec->work_days) && !in_array($arabicDay, $spec->work_days, true)) {
                return redirect()->back()->with('error', "الأخصائي ({$spec->name}) لا يعمل في يوم {$arabicDay}.");
            }

            $st = Carbon::parse($validated['new_start_time'] ?: $schedule->start_time);
            $et = !empty($validated['new_end_time'])
                ? Carbon::parse($validated['new_end_time'])
                : ($schedule->end_time ? Carbon::parse($schedule->end_time) : $st->copy()->addMinutes(45));
            if ($et->lte($st)) {
                $et = $st->copy()->addMinutes(45);
            }
            $newRoom = $validated['new_room'] ?: $schedule->room_name;

            $conflict = $this->findConflicts(
                $newDateObj->toDateString(),
                $st->format('H:i:s'),
                $et->format('H:i:s'),
                $newRoom,
                $schedule->specialist_name,
                (int) $schedule->child_id,
                $schedule->id
            );
            if ($conflict) {
                return redirect()->back()->with('error', $conflict);
            }

            // Free today's waitlist if moving away from today
            if ($oldDateStr === today()->toDateString() && !$newDateObj->isToday()) {
                Waitlist::where('child_id', $schedule->child_id)
                    ->where('specialist_id', $schedule->specialist_id)
                    ->where('status', 'waiting')
                    ->update(['status' => 'cancelled']);
            }

            $noteLine = "تم تأجيل الجلسة من {$oldDateStr} إلى {$newDateObj->toDateString()} مع حفظ الرصيد المدفوع ({$reasonText})";
            $schedule->update([
                'session_date'      => $newDateObj->toDateString(),
                'day_of_week'       => $arabicDay,
                'start_time'        => $st->format('H:i:s'),
                'end_time'          => $et->format('H:i:s'),
                'room_name'         => $newRoom,
                'status'            => 'scheduled',
                'attendance_status' => 'pending',
                'invoice_consumed'  => false,
                'notes'             => $schedule->notes ? $schedule->notes . "\n" . $noteLine : $noteLine,
            ]);

            if ($child) {
                // Notify Parent & Specialist (left unacknowledged so Specialist & Parent both get Dynamic Island alerts)
                ParentMessage::create([
                    'child_id'            => $child->id,
                    'specialist_id'       => $schedule->specialist_id,
                    'session_schedule_id' => $schedule->id,
                    'parent_name'         => 'إدارة المركز',
                    'recipient_type'      => 'specialist',
                    'sender_role'         => 'system',
                    'status'              => 'new',
                    'subject'             => 'تأجيل جلسة مع حفظ الرصيد المدفوع',
                    'message'             => "تم تأجيل جلسة البطل ({$child->name}) من يوم {$oldDateStr} ({$oldTimeRange}) إلى يوم {$newDateObj->toDateString()} الساعة {$schedule->formatted_time_range} مع الاحتفاظ بكامل الرصيد المدفوع. السبب: {$reasonText}.",
                    'is_urgent'           => true,
                ]);
            }

            return redirect()->back()->with('success', "تم نقل الجلسة إلى يوم {$newDateObj->toDateString()} مع الاحتفاظ الكامل بالرصيد المدفوع وإشعار الأخصائي وولي الأمر!");
        }

        // Mode B: keep_open_credit — free today's slot and keep paid credit open on the Invoice for any future date!
        if ($schedule->invoice_consumed && $schedule->invoice) {
            $schedule->invoice->decrement('consumed_sessions');
        }

        $noteLine = "تم إلغاء موعد اليوم وحفظ المبلغ كرصيد مدفوع مسبقاً ليوم آخر ({$reasonText})";
        $schedule->update([
            'status'            => 'rescheduled',
            'attendance_status' => 'pending',
            'invoice_id'        => null,
            'invoice_consumed'  => false,
            'notes'             => $schedule->notes ? $schedule->notes . "\n" . $noteLine : $noteLine,
        ]);

        Waitlist::where('child_id', $schedule->child_id)
            ->where('specialist_id', $schedule->specialist_id)
            ->where('status', 'waiting')
            ->update(['status' => 'cancelled']);

        if ($child) {
            ParentMessage::create([
                'child_id'            => $child->id,
                'specialist_id'       => $schedule->specialist_id,
                'session_schedule_id' => $schedule->id,
                'parent_name'         => 'إدارة المركز',
                'recipient_type'      => 'specialist',
                'sender_role'         => 'system',
                'status'              => 'new',
                'subject'             => 'حفظ رصيد الجلسة المدفوعة ليوم آخر',
                'message'             => "تم إلغاء جلسة اليوم ({$oldDateStr} - {$oldTimeRange}) للبطل ({$child->name}) بناءً على: {$reasonText}، وتم حفظ المبلغ المدفوع كرصيد متاح سيُخصم تلقائياً في موعد الجلسة القادم.",
                'is_urgent'           => true,
            ]);
        }

        return redirect()->back()->with('success', 'تم إخلاء الموعد وحفظ المبلغ كرصيد مدفوع مسبقاً للطفل — سيظهر تلقائياً في ملف الطفل وعند حجز الجلسة القادمة!');
    }

    public function transferSessions(Request $request)
    {
        $validated = $request->validate([
            'from_specialist_id' => 'required|exists:specialists,id',
            'to_specialist_id'   => 'required|exists:specialists,id|different:from_specialist_id',
            'transfer_date'      => 'required|date',
        ]);

        $fromSpecialist = Specialist::findOrFail($validated['from_specialist_id']);
        $toSpecialist = Specialist::findOrFail($validated['to_specialist_id']);

        $dateObj = Carbon::parse($validated['transfer_date']);
        $days = ['Saturday' => 'السبت', 'Sunday' => 'الأحد', 'Monday' => 'الإثنين', 'Tuesday' => 'الثلاثاء', 'Wednesday' => 'الأربعاء', 'Thursday' => 'الخميس', 'Friday' => 'الجمعة'];
        $arabicDay = $days[$dateObj->format('l')] ?? $dateObj->format('l');

        if (is_array($toSpecialist->work_days) && !empty($toSpecialist->work_days) && !in_array($arabicDay, $toSpecialist->work_days, true)) {
            return redirect()->back()->with('error', "الأخصائي البديل ({$toSpecialist->name}) لا يعمل في يوم {$arabicDay}.");
        }

        // Do NOT reopen sessions that were explicitly cancelled by a parent!
        $sessions = SessionSchedule::with('child')
            ->where(function ($q) use ($fromSpecialist) {
                $q->where('specialist_id', $fromSpecialist->id)
                  ->orWhere('specialist_name', $fromSpecialist->name);
            })
            ->whereDate('session_date', $validated['transfer_date'])
            ->where(function ($q) {
                $q->where('status', 'scheduled')
                  ->orWhere(function ($c) {
                      $c->where('status', 'cancelled')
                        ->where(function ($n) {
                            $n->whereNull('notes')
                              ->orWhere('notes', 'not like', '%ولي الأمر%');
                        });
                  });
            })
            ->get();

        $transferred = 0;
        $skipped = 0;

        foreach ($sessions as $session) {
            $st = $session->start_time;
            $et = $session->end_time ?: Carbon::parse($st)->addMinutes(45)->format('H:i:s');

            // Check if target specialist already has a conflicting session
            $specBusy = SessionSchedule::whereDate('session_date', $validated['transfer_date'])
                ->where('id', '!=', $session->id)
                ->where('status', '!=', 'cancelled')
                ->where(function ($q) use ($toSpecialist) {
                    $q->where('specialist_id', $toSpecialist->id)
                      ->orWhere('specialist_name', $toSpecialist->name);
                })
                ->where('start_time', '<', $et)
                ->whereRaw("COALESCE(end_time, ADDTIME(start_time, '00:45:00')) > ?", [$st])
                ->exists();

            if ($specBusy) {
                $skipped++;
                continue;
            }

            $session->update([
                'specialist_id'   => $toSpecialist->id,
                'specialist_name' => $toSpecialist->name,
                'status'          => 'scheduled',
            ]);
            $transferred++;

            if ($session->child) {
                ParentMessage::create([
                    'child_id'            => $session->child->id,
                    'specialist_id'       => $toSpecialist->id,
                    'session_schedule_id' => $session->id,
                    'parent_name'         => 'إدارة المركز',
                    'recipient_type'      => 'center',
                    'sender_role'         => 'system',
                    'status'              => 'resolved',
                    'subject'             => 'تحديث عاجل: استبدال أخصائي الجلسة',
                    'message'             => "نحيطكم علماً بأنه تم نقل جلسة طفلكم ({$session->child->name}) بتاريخ {$validated['transfer_date']} الساعة {$session->formatted_time_range} إلى الأخصائي البديل ({$toSpecialist->name}) بدلاً من ({$fromSpecialist->name}).",
                    'is_urgent'           => true,
                    'doctor_reply'        => 'تم تعيين الأخصائي البديل تلقائياً.',
                    'acknowledged_at'     => now(),
                ]);
            }
        }

        $msg = "تم نقل {$transferred} جلسات بنجاح من {$fromSpecialist->name} إلى {$toSpecialist->name} وإشعار أولياء الأمور.";
        if ($skipped > 0) {
            $msg .= " (تعذّر نقل {$skipped} جلسات لوجود تعارض في جدول الأخصائي البديل).";
        }

        return redirect()->back()->with('success', $msg);
    }

    public function checkPrepaid(Request $request)
    {
        $childId = $request->child_id;
        $specialistId = $request->specialist_id;

        if (!$childId || !$specialistId) {
            return response()->json(['has_prepaid' => false]);
        }

        $invoiceQuery = Invoice::where('child_id', $childId)
            ->where('payment_status', '!=', 'refunded')
            ->whereRaw('consumed_sessions < sessions_count');

        if (is_numeric($specialistId)) {
            $invoiceQuery->where('specialist_id', $specialistId);
        } else {
            $invoiceQuery->where('specialist_name', $specialistId);
        }

        $candidates = $invoiceQuery->latest('id')->get();
        foreach ($candidates as $invoice) {
            $reserved = SessionSchedule::where('invoice_id', $invoice->id)
                ->where('invoice_consumed', false)
                ->where('status', 'scheduled')
                ->count();
            $available = $invoice->sessions_count - $invoice->consumed_sessions - $reserved;
            if ($available > 0) {
                return response()->json([
                    'has_prepaid'        => true,
                    'invoice_id'         => $invoice->id,
                    'invoice_date'       => Carbon::parse($invoice->invoice_date)->format('Y-m-d'),
                    'remaining_sessions' => $available,
                ]);
            }
        }

        return response()->json(['has_prepaid' => false]);
    }

    private function triggerWaitlistCall(SessionSchedule $schedule): void
    {
        $waitlist = Waitlist::where('child_id', $schedule->child_id)
            ->where('specialist_id', $schedule->specialist_id)
            ->where('status', 'waiting')
            ->whereDate('created_at', today())
            ->first();

        if ($waitlist) {
            $waitlist->update(['status' => 'scheduled']);
            Cache::put('center_screen_notification', [
                'timestamp'       => time(),
                'type'            => 'call',
                'child_name'      => $waitlist->child->name ?? '',
                'specialist_name' => $waitlist->specialist->name ?? $schedule->specialist_name,
            ], now()->addMinutes(5));
        }
    }

    private function getRoomsList(): array
    {
        return SettingController::getDropdownList('rooms');
    }

    /**
     * AJAX 1-click quick reassignment of a session to an alternative specialist directly from the Full-Screen Apology Popup!
     */
    public function quickReassign(Request $request, SessionSchedule $schedule)
    {
        $validated = $request->validate([
            'specialist_id' => 'required|exists:specialists,id',
            'msg_id'        => 'nullable|integer',
        ]);

        $newSpec = Specialist::findOrFail($validated['specialist_id']);
        $oldSpecName = $schedule->specialist_name;
        $dateStr = $schedule->session_date ? $schedule->session_date->format('Y-m-d') : today()->toDateString();

        // Check work days
        $dateObj = Carbon::parse($dateStr);
        $days = ['Saturday' => 'السبت', 'Sunday' => 'الأحد', 'Monday' => 'الإثنين', 'Tuesday' => 'الثلاثاء', 'Wednesday' => 'الأربعاء', 'Thursday' => 'الخميس', 'Friday' => 'الجمعة'];
        $arabicDay = $days[$dateObj->format('l')] ?? $dateObj->format('l');

        if (is_array($newSpec->work_days) && !empty($newSpec->work_days) && !in_array($arabicDay, $newSpec->work_days, true)) {
            return response()->json([
                'ok'      => false,
                'message' => "الأخصائي البديل ({$newSpec->name}) لا يعمل يوم {$arabicDay}. يرجى اختيار أخصائي آخر.",
            ], 422);
        }

        // Check specialist time conflict
        $st = $schedule->start_time;
        $et = $schedule->end_time ?: Carbon::parse($st)->addMinutes(45)->format('H:i:s');
        $specBusy = SessionSchedule::whereDate('session_date', $dateStr)
            ->where('id', '!=', $schedule->id)
            ->whereNotIn('status', ['cancelled', 'rescheduled'])
            ->where(function ($q) use ($newSpec) {
                $q->where('specialist_id', $newSpec->id)
                  ->orWhere('specialist_name', $newSpec->name);
            })
            ->where('start_time', '<', $et)
            ->whereRaw("COALESCE(end_time, ADDTIME(start_time, '00:45:00')) > ?", [$st])
            ->exists();

        if ($specBusy) {
            return response()->json([
                'ok'      => false,
                'message' => "الأخصائي ({$newSpec->name}) لديه جلسة أخرى متعارضة في نفس التوقيت ({$schedule->formatted_time_range}). اختر أخصائياً آخر.",
            ], 422);
        }

        $transferNote = "تم نقل الجلسة فوراً من ({$oldSpecName}) إلى الأخصائي البديل ({$newSpec->name})";
        $schedule->update([
            'specialist_id'     => $newSpec->id,
            'specialist_name'   => $newSpec->name,
            'status'            => 'scheduled',
            'attendance_status' => 'pending',
            'notes'             => $transferNote . ($schedule->notes ? ' | ' . $schedule->notes : ''),
        ]);

        // Acknowledge the apology ParentMessage so the alarm clears across all admin tabs
        if (!empty($validated['msg_id'])) {
            ParentMessage::where('id', $validated['msg_id'])->update([
                'acknowledged_at' => now(),
                'status'          => 'resolved',
                'doctor_reply'    => $transferNote,
                'replied_by'      => auth()->user()?->name ?? 'الإدارة',
                'replied_at'      => now(),
            ]);
        }

        // Notify Parent AND New Specialist immediately (appears live in their portals!)
        $child = $schedule->child;
        if ($child) {
            ParentMessage::create([
                'child_id'            => $child->id,
                'specialist_id'       => $newSpec->id,
                'session_schedule_id' => $schedule->id,
                'parent_name'         => 'إدارة المركز',
                'recipient_type'      => 'specialist',
                'sender_role'         => 'system',
                'status'              => 'new',
                'subject'             => 'نقل موعد جلسة — تعيين أخصائي بديل',
                'message'             => "تم نقل جلسة البطل ({$child->name}) بتاريخ {$dateStr} الساعة {$schedule->formatted_time_range} إلى الأخصائي ({$newSpec->name}) بدلاً من ({$oldSpecName}).",
                'is_urgent'           => true,
            ]);
        }

        return response()->json([
            'ok'              => true,
            'message'         => "تم نقل الجلسة بنجاح إلى ({$newSpec->name}) وإشعار ولي الأمر والأخصائي البديل وتحديث جميع الجداول تلقائياً!",
            'new_specialist'  => $newSpec->name,
            'schedule_id'     => $schedule->id,
        ]);
    }

    /**
     * Real-time live calendar events JSON endpoint (role-scoped) for zero-refresh sync across all portals.
     */
    public function liveEvents(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['events' => []], 401);
        }

        $scope = $request->input('scope', $user->role);

        if ($user->role === 'parent' || $scope === 'parent') {
            $child = null;
            if ($user->role === 'parent') {
                $cleanPhone = preg_replace('/\D+/', '', (string) ($user->phone ?? ''));
                $owned = Child::where(function ($q) use ($user, $cleanPhone) {
                    $q->where('user_id', $user->id);
                    if ($user->username) {
                        $q->orWhere('national_id', $user->username);
                    }
                    if ($cleanPhone !== '') {
                        $q->orWhere('phone', $user->phone)->orWhere('phone', $cleanPhone);
                    }
                })->get();
                $child = $request->filled('child_id')
                    ? $owned->firstWhere('id', (int) $request->child_id)
                    : $owned->first();
            } else {
                $child = $request->filled('child_id') ? Child::find($request->child_id) : Child::first();
            }

            if (!$child) {
                return response()->json(['events' => [], 'prepaid_sessions' => 0]);
            }

            $schedules = $child->sessionSchedules()->orderBy('session_date')->orderBy('start_time')->get();
            $events = $schedules->map(fn ($s) => [
                'id'                   => $s->id,
                'child_id'             => $s->child_id,
                'specialist_name'      => $s->specialist_name,
                'session_title'        => $s->session_title,
                'session_date'         => $s->session_date ? $s->session_date->format('Y-m-d') : '',
                'start_time'           => $s->start_time,
                'end_time'             => $s->end_time,
                'formatted_time_range' => $s->formatted_time_range,
                'room_name'            => $s->room_name,
                'status'               => $s->status,
                'attendance_status'    => $s->attendance_status,
                'is_paid'              => (bool) $s->invoice_id,
                'notes'                => $s->notes,
                'day_name_arabic'      => $s->day_name_arabic,
            ])->values();

            $activeInv = Invoice::where('child_id', $child->id)->where('payment_status', '!=', 'refunded')->get();
            $prepaid = max(0, (int) $activeInv->sum('sessions_count') - (int) $activeInv->sum('consumed_sessions'));

            return response()->json([
                'sync_version'     => Cache::get('center_sync_version', '0'),
                'events'           => $events,
                'prepaid_sessions' => $prepaid,
            ]);
        }

        // Specialist or Admin calendar
        $query = SessionSchedule::with(['child', 'invoice'])->orderBy('session_date')->orderBy('start_time');

        if ($user->role === 'specialist' || $scope === 'specialist') {
            $currentSpec = $this->resolveCurrentSpecialist();
            $specName = ($user->role === 'specialist')
                ? ($currentSpec ? $currentSpec->name : $user->name)
                : $request->input('specialist');
            $specId = ($user->role === 'specialist')
                ? $currentSpec?->id
                : ($specName ? Specialist::where('name', $specName)->value('id') : null);

            if ($specName || $specId) {
                $query->where(function ($q) use ($specId, $specName) {
                    if ($specId) {
                        $q->where('specialist_id', $specId);
                    }
                    if ($specName) {
                        $q->orWhere('specialist_name', $specName);
                    }
                });
            }
        }

        $schedules = $query->get();
        $reportedKeys = \App\Models\TherapySession::select('child_id', 'session_date')
            ->get()
            ->mapWithKeys(fn ($ts) => [$ts->child_id . '|' . ($ts->session_date ? $ts->session_date->format('Y-m-d') : '') => true]);

        $events = $schedules->map(function ($s) use ($reportedKeys) {
            $dateStr = $s->session_date ? $s->session_date->format('Y-m-d') : '';
            return [
                'id'                    => $s->id,
                'child_id'              => $s->child_id,
                'child_name'            => $s->child ? $s->child->name : 'طفل غير معروف',
                'child_code'            => $s->child ? $s->child->code : '',
                'specialist_id'         => $s->specialist_id,
                'specialist_name'       => $s->specialist_name,
                'session_title'         => $s->session_title,
                'session_date'          => $dateStr,
                'start_time'            => $s->start_time,
                'end_time'              => $s->end_time,
                'formatted_time_range'  => $s->formatted_time_range,
                'room_name'             => $s->room_name,
                'status'                => $s->status,
                'attendance_status'     => $s->attendance_status,
                'invoice_id'            => $s->invoice_id,
                'invoice_number'        => $s->invoice?->invoice_number,
                'invoice_paid_amount'   => $s->invoice ? (float) $s->invoice->paid_amount : 0,
                'invoice_session_price' => $s->invoice ? (float) $s->invoice->session_price : 0,
                'is_paid'               => (bool) $s->invoice_id,
                'invoice_consumed'      => (bool) $s->invoice_consumed,
                'has_report'            => isset($reportedKeys[$s->child_id . '|' . $dateStr]),
                'notes'                 => $s->notes,
                'whatsapp_reminder_url' => $s->whatsapp_reminder_url,
                'day_name_arabic'       => $s->day_name_arabic,
            ];
        })->values();

        return response()->json([
            'sync_version' => Cache::get('center_sync_version', '0'),
            'events'       => $events,
        ]);
    }
}
