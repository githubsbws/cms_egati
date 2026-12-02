<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class HomeAgencyTranslation extends Model
{
    use Audited;

    protected $fillable = ['agency_id', 'locale', 'name'];

    public function auditSubject(): ?Model
    {
        return HomeAgency::query()->withTrashed()->find($this->agency_id);
    }
}
