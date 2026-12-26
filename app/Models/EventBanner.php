<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The full-screen announcement shown on the home page (admin: Homepage > Event banner). One row: a background image
 * (fills the screen), an image in the middle of the screen, and the time it is shown from and until. The banner needs
 * at least one of the two images. Times are typed in Thai time and stored in UTC like every other timestamp.
 */
class EventBanner extends Model
{
    use Audited;

    public const TIMEZONE = 'Asia/Bangkok';

    protected $fillable = ['image_path', 'center_image_path', 'show_from', 'show_until', 'updated_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['show_from' => 'datetime', 'show_until' => 'datetime'];
    }

    /**
     * @param  Builder<EventBanner>  $query
     * @return Builder<EventBanner>
     */
    public function scopeShowing(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->whereNotNull('image_path')->orWhereNotNull('center_image_path'))
            ->where(fn (Builder $q) => $q->whereNull('show_from')->orWhere('show_from', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('show_until')->orWhere('show_until', '>', now()));
    }

    /**
     * The banner to show now, or null.
     */
    public static function current(): ?self
    {
        return self::query()->showing()->latest('id')->first();
    }

    /**
     * Where the banner stands now: none (no image), upcoming, showing or ended.
     */
    public function status(): string
    {
        return match (true) {
            $this->image_path === null && $this->center_image_path === null => 'none',
            $this->show_from !== null && $this->show_from->isFuture() => 'upcoming',
            $this->show_until !== null && ! $this->show_until->isFuture() => 'ended',
            default => 'showing',
        };
    }

    /** The background image, which fills the screen. */
    public function getImageUrlAttribute(): ?string
    {
        return web_file_url($this->image_path);
    }

    /** The image in the middle of the screen. */
    public function getCenterImageUrlAttribute(): ?string
    {
        return web_file_url($this->center_image_path);
    }

    /**
     * Time typed in a form (Thai time, "Y-m-d\TH:i") as a UTC time, or null.
     */
    public static function fromInput(?string $value): ?Carbon
    {
        return $value ? Carbon::parse($value, self::TIMEZONE)->utc() : null;
    }

    /**
     * Stored time in the format of a datetime-local input, in Thai time.
     */
    public static function toInput(?Carbon $time): string
    {
        return $time ? $time->copy()->setTimezone(self::TIMEZONE)->format('Y-m-d\TH:i') : '';
    }

    public function auditMenu(): string
    {
        return 'content';
    }
}
