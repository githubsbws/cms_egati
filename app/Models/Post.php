<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends Model
{
    use Audited;
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'cover_image',
        'status',
        'content_type',
        'published_at',
        'submitted_at',
        'approved_by',
        'approved_at',
        'reject_reason',
        'created_by',
        'updated_by',
    ];

    /** Main menu (admin_menus.id) whose groups can approve and publish news */
    public const APPROVE_MENU_ID = 16;

    public const STATUSES = ['draft', 'pending', 'published'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * Waiting for an approver. Only an approver can edit it until it is approved or sent back.
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * @return BelongsTo<Users, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Users::class, 'created_by');
    }

    /**
     * @param  Builder<Post>  $query
     * @return Builder<Post>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')->where('published_at', '<=', now());
    }

    /**
     * Only posts that have a translation in the given language (no translation, no page).
     *
     * @param  Builder<Post>  $query
     * @return Builder<Post>
     */
    public function scopeTranslatedIn(Builder $query, string $locale): Builder
    {
        return $query->whereHas('translations', fn (Builder $q) => $q->where('locale', $locale));
    }

    /**
     * @return HasMany<PostTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(PostTranslation::class);
    }

    /**
     * Event photos shown as a gallery under the article.
     *
     * @return HasMany<PostImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(PostImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function translation(string $locale): ?PostTranslation
    {
        return $this->translations->firstWhere('locale', $locale);
    }

    /**
     * Cover image URL, or the default news cover when none was uploaded.
     */
    /**
     * URL of the PDF that is the article, for a language (else the default language's PDF), or null when the article is written text.
     */
    public function pdfUrlFor(string $locale, ?string $defaultLocale = null): ?string
    {
        if ($this->content_type !== 'pdf') {
            return null;
        }
        $defaultLocale ??= Language::defaultCode();

        foreach (array_unique(array_filter([$locale, $defaultLocale])) as $code) {
            $path = $this->translation($code)?->pdf_path;
            if ($path) {
                return web_file_url($path);
            }
        }

        return null;
    }

    public function getCoverUrlAttribute(): string
    {
        return web_file_url($this->cover_image) ?? web_media('news.default_cover', 'presentation-poster.png');
    }

    public function auditMenu(): string
    {
        return 'news';
    }
}
