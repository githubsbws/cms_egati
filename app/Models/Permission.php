<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    use Audited;

    protected $table = 'permission';

    protected $fillable = [
        'admin_menu_id',
        'group_id',
        'active',
    ];

    protected $casts = [
        'active' => 'string',
    ];

    public function auditSubject(): ?Model
    {
        return AdminGroup::query()->find($this->group_id);
    }

    /**
     * The menu rights of a group: which menu was switched on or off.
     *
     * @return array<string, array{0: mixed, 1: mixed}|null>|null
     */
    public function auditChanges(string $action): ?array
    {
        return match ($action) {
            'create' => ['menu '.$this->admin_menu_id => [null, $this->active]],
            'update' => ['menu '.$this->admin_menu_id => [$this->getOriginal('active'), $this->active]],
            default => null,
        };
    }
}
