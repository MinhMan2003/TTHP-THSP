<?php

namespace App\Http\Controllers\Admin\Tuition;

use App\Http\Controllers\Admin\Concerns\AuthorizesInternalUserAbilities;
use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogsController extends Controller
{
    use AuthorizesInternalUserAbilities;

    public function index(Request $request)
    {
        $this->requireInternalUserAbility('canViewAuditLogs');

        $search = trim((string) $request->get('search', ''));
        $action = trim((string) $request->get('action', ''));
        $userId = trim((string) $request->get('user_id', ''));
        $subjectType = trim((string) $request->get('subject_type', ''));
        $dateFrom = trim((string) $request->get('date_from', ''));
        $dateTo = trim((string) $request->get('date_to', ''));

        $query = AdminAuditLog::query()
            ->with('user:id,name,email,role')
            ->when($search !== '', function ($builder) use ($search) {
                $builder->where(function ($searchQuery) use ($search) {
                    $searchQuery
                        ->where('action', 'like', "%{$search}%")
                        ->orWhere('subject_label', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->when($action !== '', fn ($builder) => $builder->where('action', $action))
            ->when($userId !== '', fn ($builder) => $builder->where('user_id', $userId))
            ->when($subjectType !== '', fn ($builder) => $builder->where('subject_type', $subjectType))
            ->when($dateFrom !== '', fn ($builder) => $builder->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($builder) => $builder->whereDate('created_at', '<=', $dateTo));

        $overview = [
            'total_logs' => (clone $query)->count(),
            'today_logs' => (clone $query)->whereDate('created_at', now()->toDateString())->count(),
            'actors_count' => (clone $query)
                ->whereNotNull('user_id')
                ->distinct()
                ->count('user_id'),
            'critical_actions' => (clone $query)
                ->whereIn('action', [
                    'student.deleted',
                    'fee_collection.deleted',
                    'student_fee.deleted',
                    'payment.deleted',
                    'transaction.deleted',
                    'transaction.status_updated',
                ])
                ->count(),
        ];

        $auditLogs = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $staffUsers = User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_ACCOUNTANT])
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);

        return view('admin.tuition.audit-logs.index', [
            'auditLogs' => $auditLogs,
            'staffUsers' => $staffUsers,
            'overview' => $overview,
            'search' => $search,
            'action' => $action,
            'userId' => $userId,
            'subjectType' => $subjectType,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'actionOptions' => AdminAuditLog::actionLabels(),
            'subjectTypeOptions' => AdminAuditLog::subjectTypeLabels(),
        ]);
    }
}
