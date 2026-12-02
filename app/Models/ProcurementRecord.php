<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProcurementRecord extends Model
{
    use Audited;
    use SoftDeletes;

    public const TYPES = ['plan', 'price', 'notice', 'winner_in', 'winner_out'];

    protected $fillable = [
        'type', 'fiscal_year', 'title', 'vendor_id', 'agency_id', 'work_type_id', 'method_id',
        'amount', 'published_on', 'reference_no', 'reason', 'status', 'legacy_id', 'created_by', 'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_on' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    /**
     * @param  Builder<ProcurementRecord>  $query
     * @return Builder<ProcurementRecord>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    /**
     * The administrator group (id 1) and superusers see everything. Anyone else sees the award notices of the
     * requesting units (winner_out) only when they created them; every other type is open to all.
     *
     * @param  Builder<ProcurementRecord>  $query
     * @return Builder<ProcurementRecord>
     */
    public function scopeVisibleTo(Builder $query, ?Authenticatable $user): Builder
    {
        if (self::userSeesAll($user)) {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q->where('type', '!=', 'winner_out')->orWhere('created_by', $user?->getAuthIdentifier()));
    }

    public static function userSeesAll(?Authenticatable $user): bool
    {
        return $user !== null && ((int) ($user->superuser ?? 0) === 1 || (int) ($user->group_id ?? 0) === 1);
    }

    public function isVisibleTo(?Authenticatable $user): bool
    {
        return self::userSeesAll($user) || $this->type !== 'winner_out' || ($user !== null && (int) $this->created_by === (int) $user->getAuthIdentifier());
    }

    /**
     * Which optional fields each type uses in the back office form.
     *
     * @var array<string, list<string>>
     */
    public const FIELDS = [
        'plan' => ['amount'],
        'price' => ['agency', 'method', 'date'],
        'notice' => ['agency', 'work_type', 'method', 'date'],
        'winner_in' => ['vendor', 'agency', 'method', 'amount', 'date', 'reference', 'reason'],
        'winner_out' => ['vendor', 'agency', 'method', 'amount', 'date', 'reference', 'reason'],
    ];

    /**
     * Document groups of each type (a group can hold several files, the newest is shown first).
     *
     * @var array<string, list<string>>
     */
    public const ATTACHMENT_KINDS = [
        'plan' => ['plan', 'amendment', 'cancellation'],
        'price' => ['price'],
        'notice' => ['focal', 'draft', 'announcement'],
        'winner_in' => ['general'],
        'winner_out' => ['general'],
    ];

    /**
     * Groups that take one file only: a new file or link replaces the old one.
     *
     * @var list<string>
     */
    public const SINGLE_FILE_KINDS = ['price'];

    /**
     * @return BelongsTo<ProcurementVendor, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(ProcurementVendor::class, 'vendor_id');
    }

    /**
     * @return BelongsTo<ProcurementAgency, $this>
     */
    public function agency(): BelongsTo
    {
        return $this->belongsTo(ProcurementAgency::class, 'agency_id');
    }

    /**
     * @return BelongsTo<ProcurementWorkType, $this>
     */
    public function workType(): BelongsTo
    {
        return $this->belongsTo(ProcurementWorkType::class, 'work_type_id');
    }

    /**
     * @return BelongsTo<ProcurementMethod, $this>
     */
    public function method(): BelongsTo
    {
        return $this->belongsTo(ProcurementMethod::class, 'method_id');
    }

    /**
     * @return HasMany<ProcurementAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(ProcurementAttachment::class, 'record_id')->orderByDesc('id');
    }

    public function auditMenu(): string
    {
        return 'procurement';
    }
}
