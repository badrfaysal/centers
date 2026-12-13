<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Child;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\SessionSchedule;
use App\Models\Specialist;
use App\Models\TherapySession;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        AuditLog::primeLookupCaches();

        $activeTab = $request->input('tab') === 'finances' ? 'finances' : 'operations';
        $includeAuth = $request->boolean('include_auth')
            || in_array($request->input('action'), AuditLog::AUTH_ACTIONS, true);

        // Live badge counts for both tabs
        $operationsCount = AuditLog::operations(false)->count();
        $financesCount = AuditLog::financial()->count();

        // Build base query for active tab
        $query = AuditLog::with('user')->latest();
        if ($activeTab === 'finances') {
            $query->financial();
        } else {
            $query->operations($includeAuth);
        }

        // Common filters
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('entity')) {
            $entityMap = [
                'child'      => Child::class,
                'schedule'   => SessionSchedule::class,
                'session'    => TherapySession::class,
                'specialist' => Specialist::class,
                'user'       => User::class,
                'invoice'    => Invoice::class,
                'expense'    => Expense::class,
                'employee'   => Employee::class,
            ];
            if (isset($entityMap[$request->entity])) {
                $query->where('model_type', $entityMap[$request->entity]);
            }
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        if ($request->filled('q')) {
            $qText = trim($request->q);
            $matchingChildIds = Child::where('name', 'like', "%{$qText}%")->pluck('id')->all();
            $query->where(function ($sub) use ($qText, $matchingChildIds) {
                $sub->where('new_values', 'like', "%{$qText}%")
                    ->orWhere('old_values', 'like', "%{$qText}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$qText}%"));
                if (!empty($matchingChildIds)) {
                    foreach (array_slice($matchingChildIds, 0, 15) as $cid) {
                        $sub->orWhere('new_values', 'like', '%"child_id":' . $cid . '%');
                    }
                }
            });
        }

        $logs = $query->paginate(25)->withQueryString();
        $users = User::orderBy('name')->get();

        // Tab-specific compact KPI stats
        if ($activeTab === 'finances') {
            $stats = [
                'total'    => $financesCount,
                'today'    => AuditLog::financial()->whereDate('created_at', today())->count(),
                'invoices' => AuditLog::where('model_type', Invoice::class)->whereIn('action', ['created', 'payment'])->count(),
                'refunds'  => AuditLog::where('action', 'refund')->count(),
                'expenses' => AuditLog::where('model_type', Expense::class)->count(),
            ];
        } else {
            $stats = [
                'total'     => $operationsCount,
                'today'     => AuditLog::operations(false)->whereDate('created_at', today())->count(),
                'schedules' => AuditLog::whereIn('model_type', [SessionSchedule::class, TherapySession::class])->count(),
                'changes'   => AuditLog::operations(false)->whereIn('action', ['updated', 'deleted'])->count(),
                'auth_cnt'  => AuditLog::whereIn('action', AuditLog::AUTH_ACTIONS)->count(),
            ];
        }

        return view('logs.index', compact(
            'logs',
            'users',
            'activeTab',
            'includeAuth',
            'operationsCount',
            'financesCount',
            'stats'
        ));
    }
}
