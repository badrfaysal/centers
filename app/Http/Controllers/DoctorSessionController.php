<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\TherapySession;
use App\Models\Specialist;
use App\Models\VideoComment;
use App\Models\ParentMessage;
use App\Models\SpecialistRating;
use App\Models\SessionSchedule;
use App\Models\Invoice;
use App\Models\Homework;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DoctorSessionController extends Controller
{
    /**
     * Resolve logged-in specialist safely by user_id first, then name.
     */
    private function currentSpecialist(): ?Specialist
    {
        $user = auth()->user();
        if (!$user || $user->role !== 'specialist') {
            return null;
        }
        return Specialist::where('user_id', $user->id)->first()
            ?? Specialist::where('name', $user->name)->first();
    }

    /**
     * Display the Specialist Portal with scoped Sessions, Comments, Messages, and Ratings.
     */
    public function index(Request $request)
    {
        $specialists = $this->getSpecialistsList();
        $isSpecialist = auth()->check() && auth()->user()->role === 'specialist';
        $currentSpec = $this->currentSpecialist();

        $specialistFilter = $request->specialist;
        if ($isSpecialist) {
            $specialistFilter = $currentSpec ? $currentSpec->name : auth()->user()->name;
        }

        // 1. سجل الجلسات السابقة مجمع بالطفل
        $childrenQuery = Child::whereHas('therapySessions', function ($q) use ($specialistFilter) {
            if ($specialistFilter && $specialistFilter !== 'all') {
                $q->where('specialist_name', $specialistFilter);
            }
        })->with(['therapySessions' => function ($q) use ($specialistFilter) {
            $q->latest('session_date');
            if ($specialistFilter && $specialistFilter !== 'all') {
                $q->where('specialist_name', $specialistFilter);
            }
            $q->with('comments');
        }]);

        if ($request->filled('search')) {
            $search = $request->search;
            $childrenQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }
        $groupedChildren = $childrenQuery->paginate(10);

        // 2. تعليقات أولياء الأمور على الفيديوهات (مفلترة بالأخصائي)
        $commentsQuery = VideoComment::with(['session', 'child'])->latest();
        if ($specialistFilter && $specialistFilter !== 'all') {
            $commentsQuery->whereHas('session', function ($q) use ($specialistFilter) {
                $q->where('specialist_name', $specialistFilter);
            });
        }
        $videoComments = $commentsQuery->get();

        // 3. رسائل واستفسارات أولياء الأمور الموجهة للأخصائي فقط (عزل تام لكل أخصائي)
        $messagesQuery = ParentMessage::with(['child', 'specialist'])
            ->where('recipient_type', 'specialist')
            ->where('sender_role', 'parent')
            ->latest();

        if ($specialistFilter && $specialistFilter !== 'all') {
            $specId = $currentSpec?->id ?? Specialist::where('name', $specialistFilter)->value('id');
            $messagesQuery->where(function ($q) use ($specId, $specialistFilter) {
                if ($specId) {
                    $q->where('specialist_id', $specId)
                      ->orWhere(function ($sub) use ($specialistFilter) {
                          $sub->whereNull('specialist_id')
                              ->whereHas('child', function ($qc) use ($specialistFilter) {
                                  $qc->where('main_specialist', $specialistFilter);
                              });
                      });
                } else {
                    $q->whereNull('specialist_id')
                      ->whereHas('child', function ($qc) use ($specialistFilter) {
                          $qc->where('main_specialist', $specialistFilter);
                      });
                }
            });
        }
        $parentMessages = $messagesQuery->get()->groupBy('child_id');

        // 4. تقييمات أولياء الأمور للأخصائيين (مفلترة بالأخصائي)
        $ratingsQuery = SpecialistRating::with('child')->latest();
        if ($specialistFilter && $specialistFilter !== 'all') {
            $ratingsQuery->where('specialist_name', $specialistFilter);
        }
        $ratings = $ratingsQuery->get();

        // إحصائيات سريعة للأخصائي
        $totalSessionsCount = ($specialistFilter && $specialistFilter !== 'all')
            ? TherapySession::where('specialist_name', $specialistFilter)->count()
            : TherapySession::count();

        $pendingMessagesCount = $parentMessages->flatten()->whereNull('doctor_reply')->count();
        $totalCommentsCount = $videoComments->where('sender_type', 'parent')->count();
        $avgRating = $ratings->avg('rating') ? number_format((float) $ratings->avg('rating'), 1) : '5.0';

        return view('doctor.index', compact(
            'groupedChildren',
            'videoComments',
            'parentMessages',
            'ratings',
            'totalSessionsCount',
            'pendingMessagesCount',
            'totalCommentsCount',
            'avgRating',
            'specialists'
        ));
    }

    /**
     * Show the session logger form with live child selector and IEP goals.
     */
    public function create(Request $request)
    {
        $selectedScheduleId = $request->query('schedule_id');
        $selectedSchedule = $selectedScheduleId ? SessionSchedule::find($selectedScheduleId) : null;

        $selectedChildId = $request->query('child_id') ?: $selectedSchedule?->child_id;
        $selectedChild = $selectedChildId ? Child::find($selectedChildId) : null;

        $children = Child::where('status', 'active')->orderBy('name')->get();
        $specialists = $this->getSpecialistsList();
        $rooms = $this->getRoomsList();
        $sessionTypes = $this->getSessionTypesList();

        return view('doctor.create', compact('children', 'selectedChild', 'selectedSchedule', 'specialists', 'rooms', 'sessionTypes'));
    }

    /**
     * Store a newly logged session in database and attach to child profile.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'schedule_id'        => 'nullable|integer|exists:session_schedules,id',
            'child_id'           => 'required|exists:children,id',
            'specialist_name'    => 'required|string|max:100',
            'session_date'       => 'required|date',
            'session_time'       => 'nullable|string|max:50',
            'room_name'          => 'required|string|max:50',
            'session_type'       => 'required|string|max:50',
            'child_mood'         => 'required|string|max:50',
            'clinical_notes'     => 'required|string|min:5',
            'home_exercise'      => 'nullable|string',
            'video'              => 'nullable|array',
            'video.*'            => 'file|mimes:mp4,mov,avi,m4v,webm,jpeg,jpg,png|max:51200',
            'video_title'        => 'nullable|string|max:150',
            'goals'              => 'nullable|array',
            'goals.*.text'       => 'nullable|string',
            'goals.*.percentage' => 'nullable|integer|min:0|max:100',
            'homework_file'      => 'nullable|array',
            'homework_file.*'    => 'file|mimes:mp4,mov,avi,webm,jpeg,jpg,png,m4a,mp3,wav|max:20480',
            'whatsapp_notify'    => 'nullable|boolean',
        ]);
        $scheduleIdInput = $validated['schedule_id'] ?? null;
        unset($validated['schedule_id']);

        $goalsEvaluated = [];
        if (!empty($validated['goals'])) {
            foreach ($validated['goals'] as $goal) {
                if (!empty($goal['text'])) {
                    $goalsEvaluated[] = [
                        'text'       => $goal['text'],
                        'percentage' => $goal['percentage'] ?? 0,
                    ];
                }
            }
        }
        $validated['goals_evaluated'] = $goalsEvaluated;

        if ($request->filled('youtube_link')) {
            $ytLink = $request->input('youtube_link');
            if (str_contains($ytLink, 'youtube.com') || str_contains($ytLink, 'youtu.be')) {
                $validated['video_path'] = [$ytLink];
                $validated['video_duration'] = 'يوتيوب';
            }
        } elseif ($request->hasFile('video')) {
            $paths = [];
            foreach ($request->file('video') as $file) {
                $paths[] = $file->store('session_videos', 'public');
            }
            $validated['video_path'] = $paths;
            $validated['video_duration'] = '0:45 دقيقة';
        }

        if ($request->hasFile('homework_file')) {
            $paths = [];
            foreach ($request->file('homework_file') as $file) {
                $paths[] = $file->store('homework_media', 'public');
            }
            $validated['homework_file_path'] = $paths;
        }

        $validated['whatsapp_notified'] = $request->boolean('whatsapp_notify');

        $currentSpec = $this->currentSpecialist();
        if (auth()->check() && auth()->user()->role === 'specialist') {
            $validated['specialist_name'] = $currentSpec ? $currentSpec->name : auth()->user()->name;
        }

        $session = TherapySession::create($validated);
        $child = Child::findOrFail($validated['child_id']);

        if (!empty($validated['home_exercise'])) {
            $specialistUserId = auth()->check() && auth()->user()->role === 'specialist' ? auth()->id() : null;
            Homework::create([
                'child_id'           => $validated['child_id'],
                'specialist_id'      => $specialistUserId,
                'therapy_session_id' => $session->id,
                'title'              => 'واجب منزلي: ' . ($validated['session_type'] ?? 'تخاطب'),
                'description'        => $validated['home_exercise'],
                'status'             => 'pending',
            ]);
        }

        // تحديث الجلسة المطابقة في الكالندر (الأولوية للـ schedule_id القادم من جدول الأخصائي)
        $specId = $currentSpec?->id ?? Specialist::where('name', $validated['specialist_name'])->value('id');

        DB::transaction(function () use ($scheduleIdInput, $child, $validated, $specId) {
            $schedule = null;
            if ($scheduleIdInput) {
                $schedule = SessionSchedule::lockForUpdate()
                    ->where('id', $scheduleIdInput)
                    ->where('child_id', $child->id)
                    ->whereNotIn('status', ['cancelled', 'rescheduled'])
                    ->first();
            }

            if (!$schedule) {
                $schedule = SessionSchedule::lockForUpdate()
                    ->where('child_id', $child->id)
                    ->whereDate('session_date', $validated['session_date'])
                    ->whereNotIn('status', ['cancelled', 'rescheduled'])
                    ->where(function ($q) use ($specId, $validated) {
                        if ($specId) {
                            $q->where('specialist_id', $specId)
                              ->orWhere('specialist_name', $validated['specialist_name']);
                        } else {
                            $q->where('specialist_name', $validated['specialist_name']);
                        }
                    })
                    ->first()
                    ?? SessionSchedule::lockForUpdate()
                        ->where('child_id', $child->id)
                        ->whereDate('session_date', $validated['session_date'])
                        ->whereNotIn('status', ['cancelled', 'rescheduled'])
                        ->first();
            }

            if ($schedule) {
                $updateData = [
                    'attendance_status' => 'attended',
                    'status'            => 'completed',
                ];

                // خصم جلسة واحدة فعلياً من الفاتورة المربوطة أو الرصيد المسبق (مرة واحدة فقط عند الحضور الفعلي)
                if (!$schedule->invoice_consumed) {
                    $invoiceToConsume = null;
                    if ($schedule->invoice_id) {
                        $linked = Invoice::lockForUpdate()->find($schedule->invoice_id);
                        if ($linked && $linked->payment_status !== 'refunded' && $linked->consumed_sessions < $linked->sessions_count) {
                            $invoiceToConsume = $linked;
                        }
                    }

                    if (!$invoiceToConsume) {
                        $invoiceToConsume = Invoice::lockForUpdate()
                            ->where('child_id', $child->id)
                            ->where('payment_status', '!=', 'refunded')
                            ->whereRaw('consumed_sessions < sessions_count')
                            ->when($schedule->specialist_id, fn ($q) => $q->where('specialist_id', $schedule->specialist_id))
                            ->latest('id')
                            ->first();
                    }

                    if ($invoiceToConsume) {
                        $invoiceToConsume->increment('consumed_sessions');
                        $updateData['invoice_id'] = $invoiceToConsume->id;
                        $updateData['invoice_consumed'] = true;
                    }
                }

                $schedule->update($updateData);
            }
        });

        // إشعار شاشة المركز بالهيكل الموحد الذي تفهمه شاشة النداء
        $currentTime = now()->format('H:i:s');
        $nextSession = SessionSchedule::with('child')
            ->where(function ($q) use ($specId, $validated) {
                if ($specId) {
                    $q->where('specialist_id', $specId)
                      ->orWhere('specialist_name', $validated['specialist_name']);
                } else {
                    $q->where('specialist_name', $validated['specialist_name']);
                }
            })
            ->whereDate('session_date', today())
            ->where('start_time', '>', $currentTime)
            ->where('status', 'scheduled')
            ->orderBy('start_time', 'asc')
            ->first();

        $nextChildName = $nextSession && $nextSession->child ? $nextSession->child->name : null;

        if ($nextChildName) {
            Cache::put('center_screen_notification', [
                'type'            => 'call',
                'child_name'      => $nextChildName,
                'specialist_name' => $validated['specialist_name'],
                'finished_child'  => $child->name,
                'timestamp'       => time(),
            ], now()->addMinutes(5));
        } else {
            Cache::put('center_screen_notification', [
                'type'            => 'session_finished',
                'child_name'      => $child->name,
                'specialist_name' => $validated['specialist_name'],
                'timestamp'       => time(),
            ], now()->addMinutes(3));
        }

        if ($session->whatsapp_notified) {
            $waUrl = $session->whatsapp_session_summary_url;
            return redirect()->route('children.show', $child)
                ->with('success', "تم تسجيل بيانات الجلسة للطفل ({$child->name}) بنجاح! ✅")
                ->with('whatsapp_url', $waUrl);
        }

        return redirect()->route('children.show', $child)
            ->with('success', "تم تسجيل بيانات الجلسة للطفل ({$child->name}) بنجاح! ✅");
    }

    /**
     * Doctor replies to a parent's comment on a video.
     */
    public function replyComment(Request $request)
    {
        $validated = $request->validate([
            'therapy_session_id' => 'required|exists:therapy_sessions,id',
            'child_id'           => 'required|exists:children,id',
            'sender_name'        => 'required|string|max:100',
            'comment'            => 'required|string|min:2|max:1000',
        ]);

        $validated['sender_type'] = 'specialist';
        VideoComment::create($validated);

        return redirect()->route('doctor.portal')
            ->with('success', 'تم إرسال ردك على تعليق ولي الأمر بنجاح وسيظهر له في تطبيقه فوراً!');
    }

    /**
     * Doctor replies to a direct parent message / note.
     */
    public function replyMessage(Request $request)
    {
        $validated = $request->validate([
            'message_id'   => 'required|exists:parent_messages,id',
            'doctor_reply' => 'required|string|min:2|max:2000',
            'replied_by'   => 'nullable|string|max:100',
        ]);

        $message = ParentMessage::with('child')->findOrFail($validated['message_id']);
        $user = auth()->user();
        $repliedBy = trim((string) ($validated['replied_by'] ?? '')) ?: ($user?->name ?? 'الأخصائي');
        $specialistIdToSave = $message->specialist_id;

        if ($user && $user->role === 'specialist') {
            $currentSpec = $this->currentSpecialist();
            $currentSpecName = $currentSpec ? $currentSpec->name : $user->name;

            $isForThisSpecialist = ($message->recipient_type === 'specialist')
                && ($message->sender_role === 'parent')
                && (
                    ($currentSpec && (int) $message->specialist_id === (int) $currentSpec->id)
                    || ($message->specialist_id === null && $message->child && $message->child->main_specialist === $currentSpecName)
                );

            if (!$isForThisSpecialist) {
                abort(403, 'غير مصرح لك بالرد على هذه الرسالة؛ يمكنك فقط الاطلاع والرد على الرسائل الموجهة إليك.');
            }

            $repliedBy = $currentSpecName;
            if (!$specialistIdToSave && $currentSpec) {
                $specialistIdToSave = $currentSpec->id;
            }
        }

        $message->update([
            'specialist_id'   => $specialistIdToSave,
            'doctor_reply'    => $validated['doctor_reply'],
            'replied_by'      => $repliedBy,
            'replied_at'      => now(),
            'status'          => 'resolved',
            'acknowledged_at' => now(),
        ]);

        return redirect()->route('doctor.portal')
            ->with('success', 'تم إرسال الرد على رسالة واستفسار ولي الأمر بنجاح!');
    }

    private function getSpecialistsList(): array
    {
        return Specialist::where('status', 'active')->orderBy('name')->pluck('name')->toArray();
    }

    private function getRoomsList(): array
    {
        return SettingController::getDropdownList('rooms');
    }

    private function getSessionTypesList(): array
    {
        return SettingController::getDropdownList('session_types');
    }

    public function completeHomework(TherapySession $session)
    {
        $user = auth()->user();
        if ($user && $user->role === 'parent') {
            $child = Child::find($session->child_id);
            $owns = $child && (
                ((int) $child->user_id === (int) $user->id)
                || ($child->national_id && $child->national_id === $user->username)
            );
            if (!$owns) {
                abort(403, 'غير مصرح لك بهذا الإجراء.');
            }
        }

        $session->update(['is_homework_completed' => true]);

        // Sync linked Homework record if any
        Homework::where('therapy_session_id', $session->id)
            ->where('status', 'pending')
            ->update(['status' => 'submitted']);

        return redirect()->back()->with('success', 'تم تسجيل إنجاز التدريب المنزلي بنجاح. شكراً لتعاونكم!');
    }
}
