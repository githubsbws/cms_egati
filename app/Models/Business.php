<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * An international business of EGATi (admin menu "Our business"): a card on /business and its own page.
 */
class Business extends Model
{
    use Audited;
    use SoftDeletes;

    /** Card colour theme, also the filter on the business page. */
    public const THEMES = ['water', 'sun', 'earth'];

    protected $fillable = ['slug', 'theme', 'code', 'short', 'value', 'image_path', 'source_url', 'sort_order', 'is_active', 'updated_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * @param  Builder<Business>  $query
     * @return Builder<Business>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @param  Builder<Business>  $query
     * @return Builder<Business>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @return HasMany<BusinessTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(BusinessTranslation::class);
    }

    public function translation(string $locale): ?BusinessTranslation
    {
        return $this->translations->firstWhere('locale', $locale);
    }

    /**
     * Text of a language, falling back to the default language, then to any language that has one.
     */
    public function translationFor(string $locale, ?string $defaultLocale = null): ?BusinessTranslation
    {
        return $this->translation($locale)
            ?? ($defaultLocale ? $this->translation($defaultLocale) : null)
            ?? $this->translations->first();
    }

    public function getImageUrlAttribute(): ?string
    {
        return web_file_url($this->image_path);
    }

    public function auditMenu(): string
    {
        return 'business';
    }
}
