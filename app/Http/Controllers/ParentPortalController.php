<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\TherapySession;
use App\Models\VideoComment;
use App\Models\ParentMessage;
use App\Models\SpecialistRating;
use App\Models\ConsultationBooking;
use App\Models\SessionSchedule;
use App\Models\Specialist;
use App\Models\Waitlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ParentPortalController extends Controller
{
    /**
     * Get all children owned by the logged-in parent user.
     */
    private function getParentOwnedChildren($user)
    {
        $cleanPhone = preg_replace('/\D+/', '', (string) ($user->phone ?? ''));
        return Child::where(function ($q) use ($user, $cleanPhone) {
            $q->where('user_id', $user->id);
            if ($user->username) {
                $q->orWhere('national_id', $user->username);
            }
            if ($cleanPhone !== '') {
                $q->orWhere('phone', $user->phone)->orWhere('phone', $cleanPhone);
            }
        })->orderBy('name')->get();
    }

    /**
     * Display the Parent Portal for viewing child therapy sessions, IEP goals, videos, and calendar.
     */
    public function index(Request $request, $code = null)
    {
        $child = null;
        $user = Auth::user();
        $withRelations = ['homeworks', 'therapySessions.comments', 'parentMessages', 'specialistRatings', 'sessionSchedules'];

        if ($user && $user->role === 'parent') {
            $ownedChildren = $this->getParentOwnedChildren($user);
            $children = $ownedChildren; // Strict privacy: only this parent's own children!

            $requestedCode = $code ?: $request->input('child_code');
            if ($requestedCode) {
                $match = $ownedChildren->firstWhere('code', $requestedCode);
                if (!$match) {
                    abort(403, 'غير مصرح لك بالوصول إلى ملف هذا الطفل.');
                }
                $child = Child::where('id', $match->id)->with($withRelations)->first();
            } elseif ($request->filled('child_id')) {
                $match = $ownedChildren->firstWhere('id', (int) $request->child_id);
                if (!$match) {
                    abort(403, 'غير مصرح لك بالوصول إلى ملف هذا الطفل.');
                }
                $child = Child::where('id', $match->id)->with($withRelations)->first();
            } elseif ($ownedChildren->isNotEmpty()) {
                $child = Child::where('id', $ownedChildren->first()->id)->with($withRelations)->first();
            }
        } else {
            // Admin / Reception preview mode
            $children = Child::select('id', 'name', 'code', 'photo_path', 'phone')->orderBy('name')->get();
            if ($code) {
                $child = Child::where('code', $code)->with($withRelations)->first();
            } elseif ($request->filled('child_code')) {
                $child = Child::where('code', $request->child_code)->with($withRelations)->first();
            } elseif ($request->filled('child_id')) {
                $child = Child::where('id', $request->child_id)->with($withRelations)->first();
            } else {
                $child = Child::with($withRelations)->first();
            }
        }

        $sessions = $child ? $child->therapySessions()->latest('session_date')->get() : collect();
        $messages = $child ? $child->parentMessages()->latest()->get() : collect();
        $ratings = $child ? $child->specialistRatings()->latest()->get() : collect();
        $schedules = $child
            ? $child->sessionSchedules()->orderBy('session_date')->orderBy('start_time')->get()
            : collect();

        $iepGoals = [];
        if ($child) {
            $latestSession = $child->therapySessions()->latest('session_date')->get()->first(function ($s) {
                return !empty($s->goals_evaluated) && is_array($s->goals_evaluated) && count($s->goals_evaluated) > 0;
            });

            if ($latestSession && is_array($latestSession->goals_evaluated)) {
                foreach ($latestSession->goals_evaluated as $goal) {
                    if (is_array($goal)) {
                        $pct = (int) ($goal['percentage'] ?? 0);
                        $iepGoals[] = [
                            'title'    => $goal['text'] ?? 'هدف علاجي',
                            'category' => 'مهارة مستهدفة',
                            'status'   => $pct >= 100 ? 'achieved' : 'in_progress',
                            'progress' => $pct,
                        ];
                    } elseif (is_string($goal)) {
                        $iepGoals[] = [
                            'title'    => $goal,
                            'category' => 'مهارة مستهدفة',
                            'status'   => 'in_progress',
                            'progress' => 0,
                        ];
                    }
                }
            }
        }

        $childMedia = $child
            ? \App\Models\ChildMedia::where('child_id', $child->id)->with(['uploader', 'comments.user'])->latest()->get()
            : collect();

        $calendarEvents = $schedules->map(function ($s) {
            return [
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
            ];
        })->values();

        $prepaidSessionsCount = 0;
        if ($child) {
            $activeInvoices = \App\Models\Invoice::where('child_id', $child->id)
                ->where('payment_status', '!=', 'refunded')
                ->get();
            $prepaidSessionsCount = max(0, (int) $activeInvoices->sum('sessions_count') - (int) $activeInvoices->sum('consumed_sessions'));
        }

        $availableSpecialists = Specialist::where('status', 'active')->orderBy('name')->get(['id', 'name', 'specialization']);

        return view('parent.portal', compact('child', 'children', 'sessions', 'messages', 'ratings', 'iepGoals', 'schedules', 'calendarEvents', 'childMedia', 'prepaidSessionsCount', 'availableSpecialists'));
    }

    /**
     * Parent Bookings & Account Tracker (متابعة حالة الحجز، الموعد المحدد، وسعر الجلسة).
     */
    public function trackBookings(Request $request)
    {
        $phone = $request->input('phone') ?? session('parent_phone');
        $bookings = collect();
        $linkedChildren = collect();

        if ($phone) {
            $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
            if ($cleanPhone !== '') {
                $bookings = ConsultationBooking::where('phone', 'like', "%{$cleanPhone}%")
                    ->latest()
                    ->get();

                $linkedChildren = Child::where('phone', 'like', "%{$cleanPhone}%")->get();
                session(['parent_phone' => $phone]);
            }
        }

        return view('parent.bookings_track', compact('bookings', 'phone', 'linkedChildren'));
    }

    /**
     * Store comment on a session video by parent.
     */
    public function storeComment(Request $request)
    {
        $validated = $request->validate([
            'therapy_session_id' => 'required|exists:therapy_sessions,id',
            'child_id'           => 'required|exists:children,id',
            'parent_name'        => 'required|string|max:100',
            'comment'            => 'required|string|max:1000',
        ]);

        $this->assertParentOwnsChild((int) $validated['child_id']);

        VideoComment::create([
            'therapy_session_id' => $validated['therapy_session_id'],
            'child_id'           => $validated['child_id'],
            'parent_name'        => $validated['parent_name'],
            'comment'            => $validated['comment'],
        ]);

        return redirect()->back()->with('success', 'تم إرسال تعليقك وملاحظتك للأخصائي بنجاح! سيتم الرد عليك قريباً.');
    }

    /**
     * Store direct message to doctor/center.
     */
    public function storeMessage(Request $request)
    {
        if ($request->recipient_type === 'doctor') {
            $request->merge(['recipient_type' => 'specialist']);
        }

        $validated = $request->validate([
            'child_id'       => 'required|exists:children,id',
            'recipient_type' => 'required|in:specialist,center',
            'specialist_id'  => 'nullable|exists:specialists,id',
            'parent_name'    => 'required|string|max:100',
            'subject'        => 'nullable|string|max:150',
            'message'        => 'required|string|max:2000',
        ]);

        $this->assertParentOwnsChild((int) $validated['child_id']);

        $specialistId = null;
        if ($validated['recipient_type'] === 'specialist') {
            if (!empty($validated['specialist_id'])) {
                $specialistId = (int) $validated['specialist_id'];
            } else {
                $child = Child::find($validated['child_id']);
                if ($child && $child->main_specialist) {
                    $specialist = Specialist::where('name', $child->main_specialist)->first();
                    if (!$specialist) {
                        $normalized = preg_replace('/\s+/', ' ', trim($child->main_specialist));
                        $specialist = Specialist::get(['id', 'name'])->first(function ($s) use ($normalized) {
                            return preg_replace('/\s+/', ' ', trim($s->name)) === $normalized;
                        });
                    }
                    $specialistId = $specialist?->id;
                }
            }
        }

        ParentMessage::create([
            'child_id'       => $validated['child_id'],
            'recipient_type' => $validated['recipient_type'],
            'specialist_id'  => $specialistId,
            'parent_name'    => $validated['parent_name'],
            'subject'        => $validated['subject'] ?? null,
            'message'        => $validated['message'],
            'sender_role'    => 'parent',
            'status'         => 'new',
        ]);

        return redirect()->back()->with('success', 'تم إرسال رسالتك بنجاح.');
    }

    /**
     * Store rating and review.
     */
    public function storeRating(Request $request)
    {
        $validated = $request->validate([
            'child_id'        => 'required|exists:children,id',
            'parent_name'     => 'required|string|max:100',
            'specialist_name' => 'nullable|string|max:100',
            'rating'          => 'required|integer|min:1|max:5',
            'feedback'        => 'nullable|string|max:2000',
        ]);

        $this->assertParentOwnsChild((int) $validated['child_id']);

        SpecialistRating::create($validated);

        return redirect()->back()->with('success', 'شكراً لتقييمك وملاحظاتك القيمة، نسعى دائماً لتقديم أفضل رعاية لطفلك.');
    }

    public function apologizeSession(Request $request, SessionSchedule $sessionSchedule)
    {
        $this->assertParentOwnsChild((int) $sessionSchedule->child_id);

        if ($sessionSchedule->status === 'cancelled') {
            return back()->with('error', 'تم الاعتذار عن هذه الجلسة بالفعل مسبقاً.');
        }

        if ($sessionSchedule->attendance_status === 'attended' || $sessionSchedule->status === 'completed') {
            return back()->with('error', 'لا يمكن الاعتذار عن جلسة تم حضورها بالفعل.');
        }

        if ($sessionSchedule->session_date && Carbon::parse($sessionSchedule->session_date)->isPast() && !Carbon::parse($sessionSchedule->session_date)->isToday()) {
            return back()->with('error', 'لا يمكن الاعتذار عن جلسة مضى تاريخها.');
        }

        // If session was already paid at reception (not yet consumed), release link so prepaid credit stays intact!
        $hadUnconsumedPayment = $sessionSchedule->invoice_id && !$sessionSchedule->invoice_consumed;
        $creditNote = $hadUnconsumedPayment ? ' (المبلغ المدفوع محفوظ كرصيد جلسة ليوم آخر)' : '';

        // Mark cancelled with attendance_status kept 'pending' (prevents double counting as unexcused absent!)
        $sessionSchedule->update([
            'status'            => 'cancelled',
            'attendance_status' => 'pending',
            'invoice_id'        => $hadUnconsumedPayment ? null : $sessionSchedule->invoice_id,
            'invoice_consumed'  => $hadUnconsumedPayment ? false : $sessionSchedule->invoice_consumed,
            'notes'             => 'تم الاعتذار عن الجلسة من قبل ولي الأمر.' . $creditNote . ($sessionSchedule->notes ? ' | ' . $sessionSchedule->notes : ''),
        ]);

        // Remove from today's waitlist if auto-imported
        if ($sessionSchedule->session_date && Carbon::parse($sessionSchedule->session_date)->isToday()) {
            Waitlist::where('child_id', $sessionSchedule->child_id)
                ->where('specialist_id', $sessionSchedule->specialist_id)
                ->where('status', 'waiting')
                ->update(['status' => 'cancelled']);
        }

        $specialist = $sessionSchedule->specialist_id
            ? Specialist::find($sessionSchedule->specialist_id)
            : Specialist::where('name', $sessionSchedule->specialist_name)->first();
        $child = Child::find($sessionSchedule->child_id);

        $dateFormatted = $sessionSchedule->session_date ? $sessionSchedule->session_date->format('Y-m-d') : '';
        ParentMessage::create([
            'child_id'            => $sessionSchedule->child_id,
            'specialist_id'       => $specialist?->id,
            'session_schedule_id' => $sessionSchedule->id,
            'parent_name'         => $child ? $child->parent_name : 'ولي الأمر',
            'recipient_type'      => 'center',
            'sender_role'         => 'parent',
            'status'              => 'new',
            'subject'             => 'اعتذار عاجل - الطفل: ' . ($child ? $child->name : ''),
            'message'             => 'يعتذر ولي أمر الطفل/ة (' . ($child ? $child->name : '') . ") عن حضور جلسة يوم {$dateFormatted} الساعة {$sessionSchedule->formatted_time_range} مع الأخصائي {$sessionSchedule->specialist_name}.",
            'is_urgent'           => true,
        ]);

        $flashMsg = $hadUnconsumedPayment
            ? 'تم إرسال الاعتذار بنجاح وإشعار المركز والأخصائي، وتم حفظ الجلسة المدفوعة في رصيدك لاستخدامها في موعد آخر.'
            : 'تم إرسال الاعتذار بنجاح، وتم إشعار المركز والأخصائي بذلك.';

        return back()->with('success', $flashMsg);
    }

    private function assertParentOwnsChild(int $childId): void
    {
        $user = Auth::user();
        if ($user && $user->role === 'parent') {
            $ownedIds = $this->getParentOwnedChildren($user)->pluck('id')->all();
            if (!in_array($childId, $ownedIds, true)) {
                abort(403, 'غير مصرح لك بتنفيذ هذا الإجراء على ملف طفل آخر.');
            }
        }
    }
}
