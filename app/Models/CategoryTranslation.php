<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CategoryTranslation extends Model
{
    use Audited;

    public $timestamps = false;

    protected $fillable = ['category_id', 'locale', 'name'];

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function auditSubject(): ?Model
    {
        return Category::query()->find($this->category_id);
    }
}
