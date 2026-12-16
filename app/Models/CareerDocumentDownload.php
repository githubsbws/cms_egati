<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One counted opening of a recruitment document on the website. Not audited: it is written by visitors, not by the back office.
 */
class CareerDocumentDownload extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['document_id', 'created_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<CareerJobDocument, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(CareerJobDocument::class, 'document_id');
    }
}
