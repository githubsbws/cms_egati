<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Language extends Model
{
    use Audited;

    protected $table = 'languages';

    protected $primaryKey = 'code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'code',
        'name',
        'native_name',
        'direction',
        'flag',
        'is_default',
        'is_active',
        'sort_order',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', 'y');
    }

    /**
     * Code of the default language, looked up once per request.
     */
    public static function defaultCode(): ?string
    {
        return once(fn (): ?string => static::active()->where('is_default', 'y')->value('code'));
    }

    public function getIsActiveBoolAttribute(): bool
    {
        return $this->is_active === 'y';
    }

    public function getIsDefaultBoolAttribute(): bool
    {
        return $this->is_default === 'y';
    }

    public function auditMenu(): string
    {
        return 'settings';
    }
}
