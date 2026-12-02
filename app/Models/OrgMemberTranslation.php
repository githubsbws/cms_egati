<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class OrgMemberTranslation extends Model
{
    use Audited;

    public $timestamps = false;

    protected $fillable = ['member_id', 'locale', 'name', 'role'];

    public function auditSubject(): ?Model
    {
        return OrgMember::query()->withTrashed()->find($this->member_id);
    }
}
