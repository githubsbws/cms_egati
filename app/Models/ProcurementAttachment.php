<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcurementAttachment extends Model
{
    use Audited;

    protected $fillable = ['record_id', 'kind', 'file_path', 'external_url', 'original_name', 'sort_order'];

    /**
     * @return BelongsTo<ProcurementRecord, $this>
     */
    public function record(): BelongsTo
    {
        return $this->belongsTo(ProcurementRecord::class, 'record_id');
    }

    /**
     * Where to open the file: an uploaded file first, else the old website address.
     */
    public function getUrlAttribute(): ?string
    {
        return web_file_url($this->file_path) ?? $this->external_url;
    }

    /**
     * Name shown to people: the uploaded file name, else the last part of the address.
     */
    public function getDisplayNameAttribute(): string
    {
        if (filled($this->original_name)) {
            return $this->original_name;
        }
        $source = (string) ($this->file_path ?: $this->external_url);

        return rawurldecode(basename((string) (parse_url($source, PHP_URL_PATH) ?: $source)));
    }

    public function auditSubject(): ?Model
    {
        return ProcurementRecord::query()->withTrashed()->find($this->record_id);
    }
}
