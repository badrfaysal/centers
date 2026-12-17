<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SessionSchedule;
use App\Models\Child;
use App\Models\Specialist;
use App\Models\Invoice;
use App\Models\ParentMessage;
use App\Models\TherapySession;
use App\Models\ConsultationBooking;
use App\Models\Homework;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Format an Egyptian/international phone number for wa.me links safely.
     */
    public static function formatWaPhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '00')) {
            return substr($digits, 2);
        }
        if (str_starts_with($digits, '01') && strlen($digits) === 11) {
            return '2' . $digits;
        }
        return $digits;
    }

    /**
     * Display the main Speech & Rehabilitation Center Dashboard.
     */
    public function index()
    {
        $user = Auth::user();
        if ($user && $user->role === 'parent') {
            return redirect()->route('parent.portal');
        } elseif ($user && $user->role === 'specialist') {
            return redirect()->route('doctor.portal');
        } elseif ($user && $user->role === 'viewer') {
            return redirect()->route('reports.index');
        }

        $today = Carbon::today();
        $nowTime = Carbon::now()->format('H:i:s');

        // 1. إحصائيات ومؤشرات الأداء السريعة (بدون ازدواجية احتساب)
        $todaySchedules = SessionSchedule::with(['child', 'specialist'])->whereDate('session_date', $today)->get();

        $today_sessions_total = $todaySchedules->count();
        $today_sessions_done = $todaySchedules->filter(function ($s) {
            return $s->status === 'completed' || $s->attendance_status === 'attended';
        })->count();

        $today_sessions_active = $todaySchedules->filter(function ($s) use ($nowTime) {
            return $s->status === 'scheduled' && $s->attendance_status === 'pending' && $s->start_time <= $nowTime && ($s->end_time >= $nowTime || !$s->end_time);
        })->count();

        $today_sessions_pending = $todaySchedules->filter(function ($s) use ($nowTime) {
            return $s->status === 'scheduled' && $s->attendance_status === 'pending' && $s->start_time > $nowTime;
        })->count();

        $today_sessions_absent = $todaySchedules->filter(function ($s) {
            return $s->status === 'cancelled' || $s->attendance_status === 'absent';
        })->count();

        $active_children_count = Child::where('status', 'active')->count();
        $new_children_month = Child::whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->count();

        $active_specialists = $todaySchedules->where('status', '!=', 'cancelled')->pluck('specialist_id')->filter()->unique()->count();
        $total_specialists = Specialist::where('status', 'active')->count();

        $today_revenue = Invoice::whereDate('invoice_date', $today)->sum('paid_amount');
        $month_revenue = Invoice::whereMonth('invoice_date', Carbon::now()->month)
            ->whereYear('invoice_date', Carbon::now()->year)
            ->sum('paid_amount');

        $unread_parent_notes = ParentMessage::whereNull('doctor_reply')->count();

        $stats = [
            'today_sessions_total'   => $today_sessions_total,
            'today_sessions_done'    => $today_sessions_done,
            'today_sessions_active'  => $today_sessions_active,
            'today_sessions_pending' => $today_sessions_pending,
            'today_sessions_absent'  => $today_sessions_absent,
            'active_children_count'  => $active_children_count,
            'new_children_month'     => $new_children_month,
            'active_specialists'     => $active_specialists,
            'total_specialists'      => $total_specialists,
            'today_revenue'          => $today_revenue,
            'month_revenue'          => $month_revenue,
            'unread_parent_notes'    => $unread_parent_notes,
        ];

        // 2. حالة غرف المركز والجلسات الجارية الآن
        $rooms = [];
        $settingsRooms = SettingController::getDropdownList('rooms');
        $scheduleRooms = $todaySchedules->pluck('room_name')->filter()->toArray();
        $uniqueRooms = collect(array_merge($settingsRooms, $scheduleRooms))->unique();

        foreach ($uniqueRooms as $roomName) {
            $currentSession = $todaySchedules->filter(function ($s) use ($roomName, $nowTime) {
                return $s->room_name == $roomName && $s->status === 'scheduled' && $s->start_time <= $nowTime && ($s->end_time >= $nowTime || !$s->end_time);
            })->first();

            if ($currentSession) {
                $startTime = Carbon::parse($currentSession->start_time);
                $endTime = $currentSession->end_time ? Carbon::parse($currentSession->end_time) : Carbon::parse($currentSession->start_time)->addMinutes(45);
                $totalMinutes = $startTime->diffInMinutes($endTime);
                $elapsedMinutes = $startTime->diffInMinutes(Carbon::now());
                $remainingMinutes = max(0, $totalMinutes - $elapsedMinutes);
                $progressPercentage = $totalMinutes > 0 ? min(100, ($elapsedMinutes / $totalMinutes) * 100) : 0;

                $child = $currentSession->child;
                $childName = $child ? $child->name : 'غير معروف';
                $childCode = $child ? $child->code : '';
                $diagnosis = $child ? ($child->diagnosis_category ?: implode('، ', $child->diagnoses_list)) : '';
                $avatar = $child ? $child->avatar_url : '';

                $rooms[] = [
                    'id'                  => $currentSession->id,
                    'name'                => $roomName,
                    'category'            => $currentSession->session_title,
                    'status'              => 'busy',
                    'specialist'          => $currentSession->specialist_name,
                    'child'               => [
                        'name'      => $childName,
                        'code'      => $childCode,
                        'avatar'    => $avatar,
                        'diagnosis' => $diagnosis,
                    ],
                    'start_time'          => $startTime->format('h:i A'),
                    'end_time'            => $endTime->format('h:i A'),
                    'remaining_minutes'   => $remainingMinutes,
                    'progress_percentage' => $progressPercentage,
                ];
            } else {
                $nextSession = $todaySchedules->filter(function ($s) use ($roomName, $nowTime) {
                    return $s->room_name == $roomName && $s->status === 'scheduled' && $s->start_time > $nowTime;
                })->sortBy('start_time')->first();

                if ($nextSession) {
                    $nextTime = Carbon::parse($nextSession->start_time)->format('h:i A');
                    $nextSessionTitle = $nextSession->session_title;
                    $childName = $nextSession->child ? $nextSession->child->name : 'غير محدد';
                } else {
                    $nextTime = 'لا يوجد موعد قادم اليوم';
                    $nextSessionTitle = '';
                    $childName = '';
                }

                $rooms[] = [
                    'id'                 => uniqid(),
                    'name'               => $roomName,
                    'category'           => 'قاعة تأهيل',
                    'status'             => 'available',
                    'next_session_time'  => $nextTime,
                    'next_session_title' => $nextSessionTitle,
                    'specialist'         => $nextSession ? $nextSession->specialist_name : '',
                    'child_name'         => $childName,
                ];
            }
        }

        // Precompute real remaining prepaid sessions per child (excluding fully refunded invoices)
        $prepaidByChild = Invoice::where('payment_status', '!=', 'refunded')
            ->selectRaw('child_id, SUM(GREATEST(sessions_count - consumed_sessions, 0)) as rem, SUM(sessions_count) as tot')
            ->groupBy('child_id')
            ->get()
            ->keyBy('child_id');

        // 3. جدول جلسات اليوم التفاعلي
        $todaySessions = [];
        foreach ($todaySchedules as $session) {
            $child = $session->child;
            if (!$child) {
                continue;
            }

            $statusStr = 'scheduled';
            if ($session->status === 'completed' || $session->attendance_status === 'attended') {
                $statusStr = 'completed';
            } elseif ($session->status === 'cancelled' || $session->attendance_status === 'absent') {
                $statusStr = 'absent';
            } elseif ($session->start_time <= $nowTime && ($session->end_time >= $nowTime || !$session->end_time)) {
                $statusStr = 'in_progress';
            }

            $therapySession = TherapySession::where('child_id', $session->child_id)
                ->whereDate('session_date', $session->session_date)
                ->first();

            $hasReport = (bool) $therapySession;
            $hasVideo = (bool) ($therapySession && !empty($therapySession->video_path));

            $packageRemaining = (int) ($prepaidByChild[$child->id]->rem ?? 0);
            $specialistRole = $session->specialist ? ($session->specialist->specialization ?: 'أخصائي') : 'أخصائي';

            $endTimeParsed = $session->end_time ? Carbon::parse($session->end_time)->format('h:i A') : '';
            $timeSlot = Carbon::parse($session->start_time)->format('h:i A') . ($endTimeParsed ? ' - ' . $endTimeParsed : '');

            $todaySessions[] = [
                'id'                => $session->id,
                'child_id'          => $session->child_id,
                'child_name'        => $child->name,
                'child_code'        => $child->code,
                'child_age'         => $child->age_text,
                'diagnosis'         => $child->diagnosis_category ?: (implode('، ', $child->diagnoses_list) ?: 'غير محدد'),
                'specialist_name'   => $session->specialist_name,
                'specialist_role'   => $specialistRole,
                'session_type'      => $session->session_title,
                'room_name'         => $session->room_name,
                'time_slot'         => $timeSlot,
                'status'            => $statusStr,
                'has_report'        => $hasReport,
                'has_video'         => $hasVideo,
                'video_duration'    => $therapySession->video_duration ?? '',
                'package_remaining' => $packageRemaining,
                'notes_preview'     => $therapySession->clinical_notes ?? 'لا يوجد تقرير بعد',
                'parent_phone'      => $child->phone ?? '',
            ];
        }

        // 4. حائط الملاحظات الواردة من أولياء الأمور
        $parentNotes = [];
        $messages = ParentMessage::with(['child'])->latest()->take(5)->get();
        foreach ($messages as $msg) {
            $parentNotes[] = [
                'id'              => $msg->id,
                'parent_name'     => $msg->parent_name,
                'parent_type'     => $msg->sender_role === 'specialist' ? 'أخصائي' : 'ولي أمر',
                'child_name'      => $msg->child ? $msg->child->name : 'غير محدد',
                'specialist_name' => $msg->recipient_type === 'specialist' ? 'الأخصائي المتابع' : 'المركز',
                'note'            => $msg->message,
                'time_ago'        => $msg->created_at->diffForHumans(),
                'is_read'         => !is_null($msg->doctor_reply),
                'priority'        => $msg->is_urgent ? 'high' : 'normal',
            ];
        }

        // 5. باقات أوشكت على الانتهاء (حقيقية من الفواتير)
        $lowBalancePackages = [];
        $activeChildren = Child::where('status', 'active')->get();
        foreach ($activeChildren as $ch) {
            $invSummary = $prepaidByChild[$ch->id] ?? null;
            if ($invSummary && (int) $invSummary->tot > 0 && (int) $invSummary->rem <= 2) {
                $lowBalancePackages[] = [
                    'child_id'           => $ch->id,
                    'child_name'         => $ch->name,
                    'child_code'         => $ch->code,
                    'package_name'       => 'باقة الجلسات (' . ($ch->main_specialist ?: 'المركز') . ')',
                    'parent_phone'       => $ch->phone ?? '',
                    'phone'              => $ch->phone ?? '',
                    'remaining_sessions' => (int) $invSummary->rem,
                    'total_sessions'     => (int) $invSummary->tot,
                    'remaining'          => (int) $invSummary->rem,
                    'total'              => (int) $invSummary->tot,
                ];
            }
        }

        // 6. إحصائيات التواصل السريعة
        $whatsappStats = [
            'sent_reminders'      => TherapySession::whereDate('session_date', $today)->where('whatsapp_notified', true)->count(),
            'confirmed_by_parent' => $today_sessions_done,
            'rescheduled'         => $todaySchedules->where('status', 'rescheduled')->count(),
            'waiting_reply'       => $unread_parent_notes,
        ];

        return view('dashboard.index', compact(
            'stats',
            'rooms',
            'todaySessions',
            'parentNotes',
            'lowBalancePackages',
            'whatsappStats'
        ));
    }

    /**
     * Unified, role-scoped Dynamic Island notifications feed.
     */
    public function getLiveNotifications()
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['notifications' => []]);
        }

        $items = [];

        // ==================== ADMIN / RECEPTION ====================
        if (in_array($user->role, ['admin', 'user'], true)) {
            $activeSpecialists = Specialist::where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name', 'specialization'])
                ->map(fn ($sp) => [
                    'id'             => $sp->id,
                    'name'           => $sp->name,
                    'specialization' => $sp->specialization ?: 'أخصائي',
                ])->values()->all();

            // 1. Specialist Ready Alerts (kept alive 5 minutes unless acknowledged) — Full-Screen Takeover + Loud Looping Alarm!
            $readyAlerts = Cache::get('specialist_ready_alerts', []);
            $freshReady = [];
            foreach ($readyAlerts as $alert) {
                if (time() - ($alert['timestamp'] ?? 0) < 300) {
                    $freshReady[] = $alert;
                    $specName = $alert['specialist_name'] ?? 'أخصائي';
                    // Check next waiting/scheduled child for this specialist today
                    $nextSess = SessionSchedule::with('child:id,name')
                        ->whereDate('session_date', today())
                        ->where('status', 'scheduled')
                        ->where('attendance_status', 'pending')
                        ->where('specialist_name', $specName)
                        ->orderBy('start_time')
                        ->first();
                    $nextChildTxt = $nextSess && $nextSess->child
                        ? ($nextSess->child->name . ' (' . substr((string) $nextSess->start_time, 0, 5) . ' — ' . $nextSess->room_name . ')')
                        : 'توجيه الطفل التالي للقاعة';

                    $items[] = [
                        'id'          => $alert['id'],
                        'kind'        => 'specialist_ready',
                        'sound'       => 'ready',
                        'tone'        => 'mint',
                        'takeover'    => true,
                        'loop_sound'  => true,
                        'priority'    => 95,
                        'badge'       => 'جاهزية أخصائي — نداء عاجل',
                        'title'       => 'الأخصائي جاهز لاستقبال الطفل!',
                        'subtitle'    => $specName,
                        'body'        => "الأخصائي ({$specName}) أعلن جاهزيته الآن لاستقبال الطفل التالي في القاعة." . ($nextSess && $nextSess->child ? "\nالطفل التالي المجدول: {$nextChildTxt}" : ''),
                        'sender'      => $specName,
                        'child_name'  => $nextChildTxt,
                        'time'        => 'الآن',
                        'actions'     => [
                            ['label' => 'فتح قائمة الانتظار', 'url' => route('waitlists.index'), 'style' => 'primary'],
                            ['label' => 'فتح الكالندر', 'url' => route('calendar.index'), 'style' => 'amber'],
                        ],
                    ];
                }
            }
            if (count($freshReady) !== count($readyAlerts)) {
                Cache::put('specialist_ready_alerts', $freshReady, 600);
            }

            // 2. Security / Password Reset Requests
            $secAlerts = Cache::get('admin_security_alerts', []);
            $freshSec = [];
            foreach ($secAlerts as $sa) {
                if (time() - ($sa['timestamp'] ?? 0) < 3600) {
                    $freshSec[] = $sa;
                    $items[] = [
                        'id'         => $sa['id'],
                        'kind'       => 'security',
                        'sound'      => 'message',
                        'tone'       => 'sky',
                        'badge'      => 'طلب حساب',
                        'title'      => $sa['title'] ?? 'طلب استعادة كلمة مرور',
                        'subtitle'   => $sa['sender'] ?? '',
                        'body'       => $sa['body'] ?? '',
                        'sender'     => $sa['sender'] ?? '',
                        'child_name' => '',
                        'time'       => 'منذ قليل',
                        'actions'    => $user->role === 'admin'
                            ? [['label' => 'مستخدمي النظام', 'url' => route('users.index'), 'style' => 'primary']]
                            : [],
                    ];
                }
            }
            if (count($freshSec) !== count($secAlerts)) {
                Cache::put('admin_security_alerts', $freshSec, 3600);
            }

            // 3. New Pending Bookings (last 24h, not yet acknowledged)
            $ackedBookings = Cache::get('acked_booking_alerts', []);
            $pendingBookings = ConsultationBooking::where('status', 'pending')
                ->where('created_at', '>=', now()->subHours(24))
                ->latest()
                ->take(5)
                ->get();

            foreach ($pendingBookings as $b) {
                $bKey = 'booking_' . $b->id;
                if (in_array($bKey, $ackedBookings, true)) {
                    continue;
                }
                $waPhone = self::formatWaPhone($b->phone);
                $actions = [
                    ['label' => 'فتح طلبات الحجز', 'url' => route('bookings.index'), 'style' => 'primary'],
                ];
                if ($waPhone) {
                    $actions[] = ['label' => 'واتساب ولي الأمر', 'url' => "https://wa.me/{$waPhone}", 'external' => true, 'style' => 'green'];
                }
                $items[] = [
                    'id'         => $bKey,
                    'kind'       => 'new_booking',
                    'sound'      => 'booking',
                    'tone'       => 'purple',
                    'badge'      => 'حجز جديد',
                    'title'      => 'طلب حجز تقييم جديد: ' . $b->child_name,
                    'subtitle'   => $b->parent_name . ' · ' . ($b->service ?: 'تقييم أولي'),
                    'body'       => "كود الطلب: {$b->booking_code} | الهاتف: {$b->phone}",
                    'sender'     => $b->parent_name,
                    'child_name' => $b->child_name,
                    'time'       => $b->created_at->diffForHumans(),
                    'actions'    => $actions,
                ];
            }

            // 4. Urgent Unacknowledged ParentMessages (Apologies & Urgent Notes — exclude admin's own system notices)
            $urgentMsgs = ParentMessage::with(['child', 'sessionSchedule'])
                ->where('is_urgent', true)
                ->whereNull('doctor_reply')
                ->whereNull('acknowledged_at')
                ->whereIn('sender_role', ['parent', 'specialist'])
                ->latest()
                ->take(8)
                ->get();

            foreach ($urgentMsgs as $msg) {
                $items[] = $this->formatParentMessageNotification($msg, false, $activeSpecialists);
            }

            // Sort highest priority first (Apologies & Specialist Ready jump straight to the front!)
            usort($items, fn ($a, $b) => ($b['priority'] ?? 10) <=> ($a['priority'] ?? 10));
        }

        // ==================== SPECIALIST ====================
        elseif ($user->role === 'specialist') {
            $specialist = Specialist::where('user_id', $user->id)->first();
            $specId = $specialist?->id;
            $specName = $specialist?->name ?? $user->name;

            $urgentMsgs = ParentMessage::with(['child', 'sessionSchedule'])
                ->where('is_urgent', true)
                ->whereNull('doctor_reply')
                ->whereNull('acknowledged_at')
                ->whereIn('sender_role', ['parent', 'system'])
                ->where(function ($q) use ($specId, $specName) {
                    if ($specId) {
                        $q->where('specialist_id', $specId);
                    }
                    $q->orWhereHas('child', function ($qc) use ($specName) {
                        $qc->where('main_specialist', $specName);
                    });
                })
                ->latest()
                ->take(5)
                ->get();

            foreach ($urgentMsgs as $msg) {
                $items[] = $this->formatParentMessageNotification($msg, true);
            }

            // Unread parent homework submissions for THIS specialist
            $unreadHws = Homework::with('child')
                ->where('specialist_id', $user->id)
                ->whereHas('messages', function ($q) {
                    $q->where('sender_type', 'parent')->whereNull('read_at');
                })
                ->latest()
                ->take(4)
                ->get();

            foreach ($unreadHws as $hw) {
                $items[] = [
                    'id'         => 'hw_' . $hw->id,
                    'kind'       => 'homework',
                    'sound'      => 'message',
                    'tone'       => 'sky',
                    'badge'      => 'واجب منزلي',
                    'title'      => 'رد جديد على الواجب: ' . $hw->title,
                    'subtitle'   => $hw->child ? $hw->child->name : 'طفل',
                    'body'       => 'أرسل ولي الأمر تسجيلاً أو رسالة جديدة بانتظار مراجعتك.',
                    'sender'     => $hw->child ? $hw->child->parent_name : 'ولي الأمر',
                    'child_name' => $hw->child ? $hw->child->name : '',
                    'time'       => $hw->updated_at ? $hw->updated_at->diffForHumans() : 'الآن',
                    'actions'    => [
                        ['label' => 'فتح الواجب', 'url' => route('doctor.homeworks.show', $hw->id), 'style' => 'primary'],
                    ],
                ];
            }
        }

        // ==================== PARENT ====================
        elseif ($user->role === 'parent') {
            $childIds = Child::where('user_id', $user->id)
                ->orWhere(function ($q) use ($user) {
                    if ($user->username) {
                        $q->where('national_id', $user->username);
                    }
                })
                ->pluck('id');

            if ($childIds->isNotEmpty()) {
                // Only center/specialist notices to parent — NEVER parent's own sent apologies!
                $centerMsgs = ParentMessage::with('child')
                    ->whereIn('child_id', $childIds)
                    ->whereIn('sender_role', ['specialist', 'system'])
                    ->whereNull('read_at')
                    ->latest()
                    ->take(5)
                    ->get();

                foreach ($centerMsgs as $msg) {
                    $isApol = str_contains($msg->subject ?? '', 'اعتذار');
                    $items[] = [
                        'id'         => 'msg_' . $msg->id,
                        'kind'       => $isApol ? 'apology_spec_session' : 'center_notice',
                        'sound'      => $isApol ? 'apology' : 'message',
                        'tone'       => $isApol ? 'coral' : 'sky',
                        'takeover'   => $isApol,
                        'loop_sound' => $isApol,
                        'priority'   => $isApol ? 95 : 40,
                        'badge'      => $isApol ? 'تنبيه عاجل بخصوص الموعد' : 'إشعار المركز',
                        'title'      => $msg->subject ?: 'إشعار جديد من المركز',
                        'subtitle'   => $msg->child ? $msg->child->name : '',
                        'body'       => $msg->message,
                        'sender'     => $msg->parent_name ?: 'إدارة المركز',
                        'child_name' => $msg->child ? $msg->child->name : '',
                        'time'       => $msg->created_at->diffForHumans(),
                        'actions'    => [
                            ['label' => 'فتح الرسائل', 'url' => route('parent.portal') . '?tab=messages', 'style' => 'primary'],
                        ],
                    ];
                }

                // Unread specialist replies on homeworks
                $hwAlerts = Homework::with('child')
                    ->whereIn('child_id', $childIds)
                    ->whereHas('messages', function ($q) {
                        $q->where('sender_type', 'specialist')->whereNull('read_at');
                    })
                    ->latest()
                    ->take(4)
                    ->get();

                foreach ($hwAlerts as $hw) {
                    $code = $hw->child ? $hw->child->code : '';
                    $items[] = [
                        'id'         => 'hw_' . $hw->id,
                        'kind'       => 'homework',
                        'sound'      => 'message',
                        'tone'       => 'mint',
                        'badge'      => 'تمرين منزلي',
                        'title'      => 'رد الأخصائي على: ' . $hw->title,
                        'subtitle'   => $hw->child ? $hw->child->name : '',
                        'body'       => 'أضاف الأخصائي تعليقاً أو توجيهاً جديداً على تمرين طفلك.',
                        'sender'     => 'الأخصائي المعالج',
                        'child_name' => $hw->child ? $hw->child->name : '',
                        'time'       => $hw->updated_at ? $hw->updated_at->diffForHumans() : 'الآن',
                        'actions'    => $code
                            ? [['label' => 'عرض التمرين', 'url' => route('parent.homeworks.show', ['code' => $code, 'homework' => $hw->id]), 'style' => 'primary']]
                            : [],
                    ];
                }
            }
        }

        $liveFingerprint = Cache::get('center_sync_version', '0')
            . ':' . SessionSchedule::count()
            . ':' . ((string) SessionSchedule::max('updated_at'))
            . ':' . Invoice::count()
            . ':' . ((string) Invoice::max('updated_at'));

        return response()->json([
            'sync_version'  => $liveFingerprint,
            'notifications' => $items,
        ]);
    }

    /**
     * Format a ParentMessage into a structured Dynamic Island / Full-Screen Takeover item.
     */
    private function formatParentMessageNotification(ParentMessage $msg, bool $isSpecialistViewer, array $activeSpecialists = []): array
    {
        $subject = (string) ($msg->subject ?? '');
        $isDayApology = str_contains($subject, 'اعتذار طارئ عن يوم عمل');
        $isSpecSessionApology = str_contains($subject, 'اعتذار طارئ للأخصائي عن الجلسة');
        $isRefundNotice = str_contains($subject, 'استرداد مبلغ');
        $isPostponeNotice = str_contains($subject, 'تأجيل جلسة') || str_contains($subject, 'نقل موعد جلسة') || str_contains($subject, 'حفظ رصيد');
        $isParentApology = !$isDayApology && !$isSpecSessionApology && !$isRefundNotice && !$isPostponeNotice && str_contains($subject, 'اعتذار');

        $sched = $msg->sessionSchedule;
        $sessionId = $msg->session_schedule_id;
        if (!$sched && $sessionId) {
            $sched = SessionSchedule::find($sessionId);
        }
        if (!$sched && ($isSpecSessionApology || $isParentApology)) {
            $sched = SessionSchedule::where('child_id', $msg->child_id)
                ->where('status', 'cancelled')
                ->latest('updated_at')
                ->first();
            $sessionId = $sched?->id;
        }

        $actions = [];
        if (!$isSpecialistViewer) {
            if ($isDayApology) {
                $actions[] = ['label' => 'نقل الجلسات لبديل', 'url' => route('calendar.index') . '?open_transfer=true', 'style' => 'amber'];
            } elseif ($isSpecSessionApology && $sessionId) {
                $actions[] = ['label' => 'استبدال بأخصائي آخر', 'url' => route('calendar.index') . '?replace_session_id=' . $sessionId, 'style' => 'amber'];
            } elseif ($isParentApology) {
                $url = $sessionId ? route('calendar.index') . '?edit_session_id=' . $sessionId : route('calendar.index');
                $actions[] = ['label' => 'تسكين طفل آخر', 'url' => $url, 'style' => 'amber'];
            } else {
                $actions[] = ['label' => 'فتح الملاحظات', 'url' => route('admin.parent-notes.index'), 'style' => 'primary'];
            }

            // WhatsApp shortcut for parent of affected child
            if ($msg->child && $msg->child->phone) {
                $waPhone = self::formatWaPhone($msg->child->phone);
                if ($waPhone) {
                    $waMsg = $isSpecSessionApology || $isDayApology
                        ? "نعتذر لإبلاغكم بأنه تم إلغاء جلسة طفلكم ({$msg->child->name}) نظراً لظرف طارئ للأخصائي، وسيتم التواصل معكم لتعويض أو استبدال الموعد."
                        : "مرحباً {$msg->child->parent_name}، تم استلام رسالتكم بخصوص البطل ({$msg->child->name}).";
                    $actions[] = [
                        'label'    => 'واتساب الأهل',
                        'url'      => "https://wa.me/{$waPhone}?text=" . urlencode($waMsg),
                        'external' => true,
                        'style'    => 'green',
                    ];
                }
            }
        } else {
            $actions[] = ['label' => 'فتح الجدول', 'url' => route('doctor.timetable'), 'style' => 'primary'];
        }

        $kind = $isDayApology ? 'apology_spec_day'
            : ($isSpecSessionApology ? 'apology_spec_session'
            : ($isRefundNotice ? 'refund_notice'
            : ($isPostponeNotice ? 'postpone_notice'
            : ($isParentApology ? 'apology_parent' : 'parent_message'))));

        $isApology = $isDayApology || $isSpecSessionApology || $isParentApology || $isRefundNotice;

        $badge = $isDayApology ? 'اعتذار يوم كامل'
            : ($isSpecSessionApology ? 'اعتذار أخصائي'
            : ($isRefundNotice ? 'استرداد وإلغاء'
            : ($isPostponeNotice ? 'تأجيل / رصيد محفوظ'
            : ($isParentApology ? 'اعتذار ولي أمر' : 'ملاحظة عاجلة'))));

        $isTakeover = $isDayApology || $isSpecSessionApology || $isParentApology;
        $priority = $isSpecSessionApology ? 100
            : ($isDayApology ? 99
            : ($isParentApology ? 90
            : ($isRefundNotice ? 80 : 40)));

        $altSpecs = [];
        if (!$isSpecialistViewer && $isSpecSessionApology && $sessionId && !empty($activeSpecialists)) {
            $apologizingSpecName = $sched?->specialist_name ?? '';
            $apologizingSpecId = $sched?->specialist_id ?? $msg->specialist_id;
            $altSpecs = array_values(array_filter($activeSpecialists, function ($sp) use ($apologizingSpecId, $apologizingSpecName) {
                if ($apologizingSpecId && (int) $sp['id'] === (int) $apologizingSpecId) {
                    return false;
                }
                if ($apologizingSpecName && trim($sp['name']) === trim($apologizingSpecName)) {
                    return false;
                }
                return true;
            }));
        }

        return [
            'id'                      => 'msg_' . $msg->id,
            'msg_id'                  => $msg->id,
            'kind'                    => $kind,
            'sound'                   => $isApology ? 'apology' : 'message',
            'tone'                    => $isApology ? 'coral' : ($isPostponeNotice ? 'sky' : 'amber'),
            'takeover'                => $isTakeover,
            'loop_sound'              => $isTakeover,
            'priority'                => $priority,
            'badge'                   => $badge,
            'title'                   => $subject ?: 'ملاحظة عاجلة',
            'subtitle'                => $msg->child ? ('الطفل: ' . $msg->child->name) : ($msg->parent_name ?: ''),
            'body'                    => $msg->message,
            'sender'                  => $msg->parent_name,
            'child_name'              => $msg->child ? $msg->child->name : '',
            'session_id'              => $sessionId,
            'session_meta'            => $sched ? [
                'date'       => $sched->session_date ? $sched->session_date->format('Y-m-d') : '',
                'time'       => $sched->formatted_time_range,
                'room'       => $sched->room_name,
                'specialist' => $sched->specialist_name,
                'title'      => $sched->session_title,
            ] : null,
            'can_quick_reassign'      => !$isSpecialistViewer && $isSpecSessionApology && !empty($sessionId) && !empty($altSpecs),
            'alternative_specialists' => $altSpecs,
            'time'                    => $msg->created_at ? $msg->created_at->diffForHumans() : 'الآن',
            'actions'                 => $actions,
        ];
    }

    /**
     * Acknowledge/dismiss an alert persistently in DB or Cache so it never repeats across tabs.
     */
    public function acknowledgeNotification(Request $request)
    {
        $request->validate(['id' => 'required|string|max:120']);
        $id = $request->input('id');
        $user = Auth::user();

        if (str_starts_with($id, 'msg_')) {
            $msgId = (int) substr($id, 4);
            $msg = ParentMessage::find($msgId);
            if ($msg) {
                if ($user && $user->role === 'parent') {
                    $msg->update(['read_at' => now()]);
                } else {
                    $msg->update(['acknowledged_at' => now()]);
                }
            }
        } elseif (str_starts_with($id, 'ready_')) {
            $alerts = Cache::get('specialist_ready_alerts', []);
            $alerts = array_values(array_filter($alerts, fn ($a) => ($a['id'] ?? '') !== $id));
            Cache::put('specialist_ready_alerts', $alerts, 600);
        } elseif (str_starts_with($id, 'pwreset_')) {
            $alerts = Cache::get('admin_security_alerts', []);
            $alerts = array_values(array_filter($alerts, fn ($a) => ($a['id'] ?? '') !== $id));
            Cache::put('admin_security_alerts', $alerts, 3600);
        } elseif (str_starts_with($id, 'booking_')) {
            $acked = Cache::get('acked_booking_alerts', []);
            if (!in_array($id, $acked, true)) {
                $acked[] = $id;
            }
            Cache::put('acked_booking_alerts', array_slice($acked, -200), now()->addHours(48));
        } elseif (str_starts_with($id, 'hw_')) {
            $hwId = (int) substr($id, 3);
            $hw = Homework::find($hwId);
            if ($hw && $user) {
                $targetSender = $user->role === 'parent' ? 'specialist' : 'parent';
                $hw->messages()->where('sender_type', $targetSender)->whereNull('read_at')->update(['read_at' => now()]);
            }
        }

        return response()->json(['ok' => true, 'id' => $id]);
    }

    /**
     * Backwards-compatible alias for older endpoint callers.
     */
    public function getUrgentNotifications()
    {
        return $this->getLiveNotifications();
    }

    public function markSpecialistReady(Request $request)
    {
        $user = Auth::user();
        if ($user && $user->role === 'specialist') {
            $alerts = Cache::get('specialist_ready_alerts', []);
            $alerts[] = [
                'id'              => 'ready_' . $user->id . '_' . time(),
                'specialist_name' => $user->name,
                'timestamp'       => time(),
            ];
            Cache::put('specialist_ready_alerts', array_slice($alerts, -15), 600);
            Cache::put('center_sync_version', (string) round(microtime(true) * 1000), 86400);
            return response()->json(['status' => 'success']);
        }
        return response()->json(['status' => 'error'], 403);
    }
}
