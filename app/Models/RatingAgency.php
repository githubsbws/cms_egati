<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A credit rating company. Its documents keep its name in publications.agency.
 */
class RatingAgency extends Model
{
    use Audited;

    protected $fillable = ['name', 'is_international', 'sort_order'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_international' => 'boolean'];
    }

    /**
     * @param  Builder<RatingAgency>  $query
     * @return Builder<RatingAgency>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Company name => international (true) or domestic (false), in display order.
     *
     * @return array<string, bool>
     */
    public static function flags(): array
    {
        return static::query()->ordered()->pluck('is_international', 'name')->map(fn ($flag): bool => (bool) $flag)->all();
    }

    /**
     * @return HasMany<Publication, $this>
     */
    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class, 'agency', 'name')->where('type', 'credit');
    }

    public function auditMenu(): string
    {
        return 'documents';
    }
}
