<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class AdminGroup extends Model
{
    use Audited;

    protected $table = 'admin_group';

    protected $fillable = [
        'group_name',
        'active',
        'is_superuser',
    ];

    protected $casts = [
        'active' => 'string',
    ];

    public function auditMenu(): string
    {
        return 'permission';
    }
}
