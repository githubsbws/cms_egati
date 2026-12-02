<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class CareerJobTranslation extends Model
{
    use Audited;

    protected $fillable = ['job_id', 'locale', 'title', 'department', 'qualifications'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['qualifications' => 'array'];
    }

    public function auditSubject(): ?Model
    {
        return CareerJob::query()->withTrashed()->find($this->job_id);
    }
}
