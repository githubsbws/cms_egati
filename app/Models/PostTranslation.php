<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostTranslation extends Model
{
    use Audited;

    public $timestamps = false;

    protected $fillable = ['post_id', 'locale', 'title', 'slug', 'excerpt', 'content', 'pdf_path'];

    /**
     * @return BelongsTo<Post, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function auditSubject(): ?Model
    {
        return Post::query()->withTrashed()->find($this->post_id);
    }
}
