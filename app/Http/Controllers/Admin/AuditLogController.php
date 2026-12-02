<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Audit log (admin menu id 6): who did what and when. Read only.
 */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'user' => ['nullable', 'string', 'max:255'],
            'menu' => ['nullable', 'in:'.implode(',', AuditLog::MENUS)],
            'action' => ['nullable', 'in:'.implode(',', AuditLog::ACTIONS)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $zone = config('audit.timezone');

        $logs = AuditLog::query()
            ->when($filters['menu'] ?? null, fn ($query, $menu) => $query->where('menu', $menu))
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
            ->when($filters['user'] ?? null, fn ($query, $user) => $query->where('user_name', $user))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->where('created_at', '>=', Carbon::parse($from, $zone)->startOfDay()->utc()))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->where('created_at', '<=', Carbon::parse($to, $zone)->endOfDay()->utc()))
            ->when($filters['q'] ?? null, function ($query, string $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn ($q) => $q->where('subject_label', 'ilike', $like)->orWhere('user_name', 'ilike', $like)->orWhere('ip', 'ilike', $like));
            })
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'users' => AuditLog::query()->whereNotNull('user_name')->distinct()->orderBy('user_name')->pluck('user_name'),
            'zone' => $zone,
        ]);
    }

    public function show(AuditLog $log): View
    {
        return view('admin.audit.show', ['log' => $log, 'zone' => config('audit.timezone')]);
    }
}
