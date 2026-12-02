<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class OrgGroupTranslation extends Model
{
    use Audited;

    public $timestamps = false;

    protected $fillable = ['group_id', 'locale', 'name'];

    public function auditSubject(): ?Model
    {
        return OrgGroup::query()->find($this->group_id);
    }
}
