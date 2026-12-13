<?php

namespace App\Http\Controllers;

use App\Models\ConsultationBooking;
use App\Models\Specialist;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    /**
     * Display the Bookings & Consultations Hub.
     */
    public function index(Request $request)
    {
        $query = ConsultationBooking::latest();

        // بحث بالاسم أو الهاتف أو الكود
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('child_name', 'like', "%{$search}%")
                  ->orWhere('parent_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('booking_code', 'like', "%{$search}%");
            });
        }

        // فلترة بالحالة
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $bookings = $query->paginate(12);

        // إحصائيات
        $pendingCount = ConsultationBooking::where('status', 'pending')->count();
        $confirmedCount = ConsultationBooking::where('status', 'confirmed')->count();
        $completedCount = ConsultationBooking::where('status', 'completed')->count();
        $totalCount = ConsultationBooking::count();

        // قائمة الأخصائيين والغرف للمودال
        $specialists = Specialist::where('status', 'active')->orderBy('name')->get();
        $rooms = \App\Http\Controllers\SettingController::getDropdownList('rooms');

        return view('bookings.index', compact(
            'bookings',
            'pendingCount',
            'confirmedCount',
            'completedCount',
            'totalCount',
            'specialists',
            'rooms'
        ));
    }

    /**
     * Approve and schedule a booking appointment with price and room details.
     */
    public function approve(Request $request, ConsultationBooking $booking)
    {
        if (in_array($booking->status, ['confirmed', 'completed'], true)) {
            return redirect()->route('bookings.index')
                ->with('error', "طلب الحجز ({$booking->booking_code}) تم اعتماده مسبقاً.");
        }

        $validated = $request->validate([
            'scheduled_at'    => 'required|date',
            'specialist_name' => 'required|string|max:100',
            'room'            => 'required|string|max:100',
            'session_price'   => 'required|numeric|min:0',
            'payment_status'  => 'required|in:unpaid,paid,deposit',
            'admin_notes'     => 'nullable|string|max:1000',
        ]);

        $scheduledAt = \Carbon\Carbon::parse($validated['scheduled_at']);
        $dateStr = $scheduledAt->format('Y-m-d');
        $startStr = $scheduledAt->format('H:i:s');
        $endStr = $scheduledAt->copy()->addMinutes(45)->format('H:i:s');

        // Conflict checks for room and specialist
        $roomBusy = \App\Models\SessionSchedule::whereDate('session_date', $dateStr)
            ->where('status', '!=', 'cancelled')
            ->where('room_name', $validated['room'])
            ->where('start_time', '<', $endStr)
            ->whereRaw("COALESCE(end_time, ADDTIME(start_time, '00:45:00')) > ?", [$startStr])
            ->exists();

        if ($roomBusy) {
            return redirect()->back()->with('error', "الغرفة ({$validated['room']}) مشغولة في هذا الموعد، يرجى اختيار غرفة أو وقت آخر.")->withInput();
        }

        $specBusy = \App\Models\SessionSchedule::whereDate('session_date', $dateStr)
            ->where('status', '!=', 'cancelled')
            ->where('specialist_name', $validated['specialist_name'])
            ->where('start_time', '<', $endStr)
            ->whereRaw("COALESCE(end_time, ADDTIME(start_time, '00:45:00')) > ?", [$startStr])
            ->exists();

        if ($specBusy) {
            return redirect()->back()->with('error', "الأخصائي ({$validated['specialist_name']}) لديه جلسة أخرى في هذا التوقيت.")->withInput();
        }

        $booking->update([
            'scheduled_at'    => $validated['scheduled_at'],
            'specialist_name' => $validated['specialist_name'],
            'room'            => $validated['room'],
            'session_price'   => $validated['session_price'],
            'payment_status'  => $validated['payment_status'],
            'admin_notes'     => $validated['admin_notes'] ?? null,
            'status'          => 'confirmed',
            'confirmed_by'    => auth()->user()->name ?? 'إدارة المركز العامة',
            'confirmed_at'    => now(),
        ]);

        $child = $booking->child;
        if (!$child) {
            $estYears = 4;
            if (preg_match('/(\d+)/', (string) ($booking->child_age ?? ''), $m)) {
                $estYears = max(1, min(18, (int) $m[1]));
            }
            $child = \App\Models\Child::create([
                'name'              => $booking->child_name,
                'parent_name'       => $booking->parent_name,
                'phone'             => $booking->phone,
                'code'              => \App\Models\Child::generateNextCode(),
                'status'            => 'active',
                'main_specialist'   => $validated['specialist_name'],
                'birth_date'        => now()->subYears($estYears)->format('Y-m-d'),
                'diagnosis_category'=> $booking->service ?: 'تشخيص أو تقييم أولي آخر',
                'initial_diagnosis' => json_encode(['قيد التقييم (تلقائي من الحجز)'], JSON_UNESCAPED_UNICODE),
            ]);
            $booking->update(['child_id' => $child->id]);
        }

        $specialist = Specialist::where('name', $validated['specialist_name'])->first();
        $days = ['Saturday' => 'السبت', 'Sunday' => 'الأحد', 'Monday' => 'الإثنين', 'Tuesday' => 'الثلاثاء', 'Wednesday' => 'الأربعاء', 'Thursday' => 'الخميس', 'Friday' => 'الجمعة'];

        $invoiceId = null;
        if ($specialist && (float) $validated['session_price'] > 0 && in_array($validated['payment_status'], ['paid', 'deposit'], true)) {
            $price = (float) $validated['session_price'];
            $paid = $validated['payment_status'] === 'paid' ? $price : round($price / 2, 2);
            $rem = max(0, $price - $paid);
            $inv = \App\Models\Invoice::create([
                'invoice_number'      => \App\Models\Invoice::generateNextInvoiceNumber(),
                'child_id'            => $child->id,
                'specialist_id'       => $specialist->id,
                'child_name'          => $child->name,
                'specialist_name'     => $specialist->name,
                'parent_name'         => $child->parent_name,
                'session_price'       => $price,
                'sessions_count'      => 1,
                'consumed_sessions'   => 0,
                'total_amount'        => $price,
                'discount_amount'     => 0,
                'discount_percentage' => 0,
                'net_amount'          => $price,
                'paid_amount'         => $paid,
                'remaining_amount'    => $rem,
                'payment_method'      => 'cash',
                'payment_status'      => $rem <= 0 ? 'paid' : 'partial',
                'notes'               => "فاتورة حجز تقييم أولي ({$booking->booking_code})",
                'invoice_date'        => now()->toDateString(),
            ]);
            $invoiceId = $inv->id;
        }

        \App\Models\SessionSchedule::create([
            'child_id'        => $child->id,
            'specialist_id'   => $specialist ? $specialist->id : null,
            'invoice_id'      => $invoiceId,
            'specialist_name' => $validated['specialist_name'],
            'session_title'   => $booking->service ?? 'جلسة تقييم أولي',
            'session_date'    => $dateStr,
            'start_time'      => $startStr,
            'end_time'        => $endStr,
            'day_of_week'     => $days[$scheduledAt->format('l')] ?? $scheduledAt->format('l'),
            'room_name'       => $validated['room'],
            'status'          => 'scheduled',
            'notes'           => 'جلسة تقييم ناتجة عن طلب حجز إلكتروني.',
        ]);

        // Acknowledge booking alert automatically
        $acked = \Illuminate\Support\Facades\Cache::get('acked_booking_alerts', []);
        $acked[] = 'booking_' . $booking->id;
        \Illuminate\Support\Facades\Cache::put('acked_booking_alerts', array_slice(array_unique($acked), -200), now()->addHours(48));

        return redirect()->route('bookings.index')
            ->with('success', "تمت الموافقة على طلب الحجز للبطل ({$booking->child_name}) وتحديد الموعد بسعر ({$booking->session_price} ج.م) وتسجيله في الكالندر!");
    }

    /**
     * Update booking status (completed / cancelled / pending).
     */
    public function updateStatus(Request $request, ConsultationBooking $booking)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,confirmed,completed,cancelled',
        ]);

        $booking->update(['status' => $validated['status']]);

        return redirect()->back()->with('success', 'تم تحديث حالة طلب الحجز بنجاح.');
    }

    /**
     * Remove the specified booking.
     */
    public function destroy(ConsultationBooking $booking)
    {
        $booking->delete();
        return redirect()->route('bookings.index')->with('success', 'تم حذف طلب الحجز من السجل بنجاح.');
    }

    /**
     * API: Check for new pending bookings (for real-time notification polling).
     */
    public function checkNewBookings()
    {
        $newBookings = ConsultationBooking::where('status', 'pending')
            ->where('created_at', '>=', now()->subHours(24))
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get()
            ->map(function ($b) {
                return [
                    'id'         => $b->id,
                    'code'       => $b->booking_code,
                    'child_name' => $b->child_name,
                    'parent_name'=> $b->parent_name,
                    'phone'      => $b->phone,
                    'service'    => $b->service,
                    'created_at' => $b->created_at->diffForHumans(),
                ];
            });

        return response()->json([
            'count'    => $newBookings->count(),
            'bookings' => $newBookings,
        ]);
    }
}