<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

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

    /**
     * Every table with a "locale" column that points at languages.code. A language that has rows here holds content
     * and cannot be deleted (only switched off). A test checks this list against the foreign keys in the database,
     * so a new translation table cannot be forgotten.
     *
     * @var list<string>
     */
    public const TRANSLATION_TABLES = [
        'category_translations',
        'post_translations',
        'org_group_translations',
        'org_member_translations',
        'org_charts',
        'home_block_texts',
        'home_agency_translations',
        'career_job_translations',
        'business_translations',
    ];

    /**
     * How many translated rows (news, categories, people, business, home texts ...) exist in this language.
     */
    public function contentCount(): int
    {
        return (int) collect(self::TRANSLATION_TABLES)->sum(fn (string $table): int => DB::table($table)->where('locale', $this->code)->count());
    }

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
