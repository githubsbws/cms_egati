<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One line of the back office audit log. Rows are only ever added (and pruned by age), never edited.
 */
class AuditLog extends Model
{
    public const ACTIONS = ['login', 'login_failed', 'logout', 'create', 'update', 'delete', 'export', 'view', 'reset'];

    public const MENUS = ['auth', 'news', 'procurement', 'documents', 'careers', 'business', 'organization', 'content', 'about', 'contact', 'settings', 'permission'];

    public $timestamps = false;

    protected $fillable = ['user_id', 'user_name', 'action', 'menu', 'subject_type', 'subject_id', 'subject_label', 'changes', 'ip', 'created_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    /**
     * @param  Builder<AuditLog>  $query
     * @return Builder<AuditLog>
     */
    public function scopeOlderThanDays(Builder $query, int $days): Builder
    {
        return $query->where('created_at', '<', now()->subDays($days));
    }
}
