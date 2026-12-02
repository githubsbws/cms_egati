<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Text of a business in one language. "facts" is a list of label/value pairs shown under the overview.
 */
class BusinessTranslation extends Model
{
    use Audited;

    protected $fillable = ['business_id', 'locale', 'country', 'type', 'name', 'unit', 'copy', 'facts'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['facts' => 'array'];
    }

    /**
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function auditSubject(): ?Model
    {
        return Business::query()->withTrashed()->find($this->business_id);
    }
}
