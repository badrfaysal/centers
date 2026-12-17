<?php

namespace App\Http\Controllers;

use App\Models\ParentMessage;
use App\Models\Specialist;
use App\Models\SpecialistRating;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminParentNoteController extends Controller
{
    /**
     * Scope for automated apologies & system operational notices
     * (separated from direct parent complaints & specialist conversations).
     */
    private function applyApologyOrSystemScope($query)
    {
        return $query->where(function ($q) {
            $q->whereIn('sender_role', ['specialist', 'system'])
              ->orWhere('subject', 'like', 'اعتذار عاجل - الطفل:%');
        });
    }

    /**
     * Scope for real parent-authored messages (complaints to center OR chats with specialists).
     */
    private function applyRealParentScope($query)
    {
        return $query->where('sender_role', 'parent')
            ->where(function ($q) {
                $q->whereNull('subject')
                  ->orWhere('subject', 'not like', 'اعتذار عاجل - الطفل:%');
            });
    }

    /**
     * Display the organized Center Management Parent Notes & Complaints Dashboard.
     */
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'all');
        if (!in_array($tab, ['all', 'center', 'specialists', 'apologies', 'ratings'], true)) {
            $tab = 'all';
        }

        $specialists = Specialist::orderBy('name')->get(['id', 'name', 'specialization']);

        // --- Accurate Tab & KPI Counters ---
        $centerBase = $this->applyRealParentScope(ParentMessage::query())
            ->where('recipient_type', 'center');
        $specialistsBase = $this->applyRealParentScope(ParentMessage::query())
            ->where('recipient_type', 'specialist');
        $allParentsBase = $this->applyRealParentScope(ParentMessage::query());
        $apologiesBase = $this->applyApologyOrSystemScope(ParentMessage::query());

        $allParentsCount = (clone $allParentsBase)->count();
        $allParentsPendingCount = (clone $allParentsBase)->whereNull('doctor_reply')->count();

        $centerCount = (clone $centerBase)->count();
        $centerPendingCount = (clone $centerBase)->whereNull('doctor_reply')->count();

        $specialistsCount = (clone $specialistsBase)->count();
        $specialistsPendingCount = (clone $specialistsBase)->whereNull('doctor_reply')->count();

        $apologiesCount = (clone $apologiesBase)->count();
        $apologiesPendingCount = (clone $apologiesBase)->whereNull('doctor_reply')->where('status', '!=', 'resolved')->count();

        $totalRatingsCount = SpecialistRating::count();
        $avgRating = $totalRatingsCount > 0
            ? number_format((float) SpecialistRating::avg('rating'), 1)
            : '0.0';

        // Top KPI summary cards (focused on real parent messages)
        $newNotesCount = $allParentsPendingCount;
        $urgentNotesCount = (clone $allParentsBase)->where('is_urgent', true)->count();
        $resolvedNotesCount = (clone $allParentsBase)->whereNotNull('doctor_reply')->count();

        // --- Active Tab Query ---
        $messages = null;
        $ratings = collect();

        if ($tab === 'ratings') {
            $ratingsQuery = SpecialistRating::with('child')->latest();

            if ($request->filled('search')) {
                $search = trim($request->search);
                $ratingsQuery->where(function ($q) use ($search) {
                    $q->where('parent_name', 'like', "%{$search}%")
                      ->orWhere('specialist_name', 'like', "%{$search}%")
                      ->orWhere('feedback', 'like', "%{$search}%")
                      ->orWhereHas('child', function ($qc) use ($search) {
                          $qc->where('name', 'like', "%{$search}%")
                             ->orWhere('code', 'like', "%{$search}%");
                      });
                });
            }

            if ($request->filled('specialist_id')) {
                $specName = Specialist::where('id', $request->specialist_id)->value('name');
                if ($specName) {
                    $ratingsQuery->where('specialist_name', $specName);
                }
            }

            $ratings = $ratingsQuery->paginate(12)->withQueryString();
        } else {
            $query = ParentMessage::with(['child', 'specialist', 'sessionSchedule'])->latest();

            if ($tab === 'center') {
                $this->applyRealParentScope($query)->where('recipient_type', 'center');
            } elseif ($tab === 'specialists') {
                $this->applyRealParentScope($query)->where('recipient_type', 'specialist');
            } elseif ($tab === 'apologies') {
                $this->applyApologyOrSystemScope($query);
            } else {
                // 'all': All real parent messages (Center + Specialists)
                $this->applyRealParentScope($query);
            }

            // Search by child name, code, parent name, subject, message, or specialist name
            if ($request->filled('search')) {
                $search = trim($request->search);
                $query->where(function ($q) use ($search) {
                    $q->where('parent_name', 'like', "%{$search}%")
                      ->orWhere('subject', 'like', "%{$search}%")
                      ->orWhere('message', 'like', "%{$search}%")
                      ->orWhere('replied_by', 'like', "%{$search}%")
                      ->orWhereHas('child', function ($qc) use ($search) {
                          $qc->where('name', 'like', "%{$search}%")
                             ->orWhere('code', 'like', "%{$search}%")
                             ->orWhere('main_specialist', 'like', "%{$search}%");
                      })
                      ->orWhereHas('specialist', function ($qs) use ($search) {
                          $qs->where('name', 'like', "%{$search}%");
                      });
                });
            }

            // Specialist filter (available on 'all', 'specialists', and 'apologies')
            if ($request->filled('specialist_id')) {
                $specId = (int) $request->specialist_id;
                $specName = Specialist::where('id', $specId)->value('name');
                $query->where(function ($q) use ($specId, $specName) {
                    $q->where('specialist_id', $specId);
                    if ($specName) {
                        $q->orWhere(function ($sub) use ($specName) {
                            $sub->whereNull('specialist_id')
                                ->whereHas('child', fn($qc) => $qc->where('main_specialist', $specName));
                        });
                    }
                });
            }

            // Status filter
            $filter = $request->get('filter', '');
            if ($filter === 'new') {
                $query->whereNull('doctor_reply');
            } elseif ($filter === 'urgent') {
                $query->where('is_urgent', true);
            } elseif ($filter === 'resolved') {
                $query->whereNotNull('doctor_reply');
            }

            $messages = $query->paginate(12)->withQueryString();
        }

        return view('admin.parent_notes.index', compact(
            'tab',
            'messages',
            'ratings',
            'specialists',
            'allParentsCount',
            'allParentsPendingCount',
            'centerCount',
            'centerPendingCount',
            'specialistsCount',
            'specialistsPendingCount',
            'apologiesCount',
            'apologiesPendingCount',
            'newNotesCount',
            'urgentNotesCount',
            'resolvedNotesCount',
            'totalRatingsCount',
            'avgRating'
        ));
    }

    /**
     * Center Administration replies to a parent's note / complaint or adds internal supervision note.
     */
    public function reply(Request $request, ParentMessage $message)
    {
        $validated = $request->validate([
            'admin_reply' => 'nullable|string|max:3000',
            'replied_by'  => 'nullable|string|max:100',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $replyText = trim((string) ($validated['admin_reply'] ?? ''));
        $internalNote = trim((string) ($validated['admin_notes'] ?? ''));

        if ($replyText === '' && $internalNote === '') {
            return redirect()->back()->withErrors(['admin_reply' => 'يرجى كتابة رد لولي الأمر أو ملاحظة إدارية داخلية.']);
        }

        $updateData = [
            'acknowledged_at' => now(),
        ];

        if ($internalNote !== '' || $request->has('admin_notes')) {
            $updateData['admin_notes'] = $internalNote !== '' ? $internalNote : null;
        }

        if ($replyText !== '') {
            $defaultAuthor = 'إدارة المركز (' . (Auth::user()?->name ?? 'المدير') . ')';
            $repliedBy = trim((string) ($validated['replied_by'] ?? '')) ?: $defaultAuthor;
            $updateData['doctor_reply'] = $replyText;
            $updateData['replied_by'] = $repliedBy;
            $updateData['replied_at'] = now();
            $updateData['status'] = 'resolved';
        }

        $message->update($updateData);

        $flash = $replyText !== ''
            ? 'تم إرسال رد إدارة المركز لولي الأمر بنجاح وسيظهر له فوراً في بوابته.'
            : 'تم حفظ الملاحظة الإدارية الداخلية بنجاح (تظهر للإدارة فقط).';

        return redirect()->back()->with('success', $flash);
    }

    /**
     * Toggle urgent flag on a parent note.
     */
    public function toggleUrgent(ParentMessage $message)
    {
        $message->update([
            'is_urgent' => !$message->is_urgent,
        ]);

        $statusText = $message->is_urgent
            ? 'تم تصنيف الرسالة كـ عاجلة وهامة.'
            : 'تم إلغاء تصنيف العاجل عن الرسالة.';

        return redirect()->back()->with('success', $statusText);
    }

    /**
     * Delete/Archive a parent message.
     */
    public function destroy(ParentMessage $message)
    {
        $message->delete();
        return redirect()->back()->with('success', 'تم حذف الرسالة من السجل بنجاح.');
    }
}
