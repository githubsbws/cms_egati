<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Admin overrides of one home block (see config/home_content.php for the blocks and their default content).
 */
class HomeBlock extends Model
{
    use Audited;

    protected $primaryKey = 'code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['code', 'video_path', 'poster_path', 'plain', 'updated_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['plain' => 'array'];
    }

    /**
     * @return HasMany<HomeBlockText, $this>
     */
    public function texts(): HasMany
    {
        return $this->hasMany(HomeBlockText::class, 'block_code', 'code');
    }

    public function auditMenu(): string
    {
        return match (true) {
            str_starts_with($this->code, 'about_'), str_starts_with($this->code, 'gov_'), str_starts_with($this->code, 'csr_') => 'about',
            $this->code === 'contact' => 'contact',
            in_array($this->code, ['cookie', 'pdpa'], true), str_starts_with($this->code, 'seo') => 'settings',
            default => 'content',
        };
    }
}
