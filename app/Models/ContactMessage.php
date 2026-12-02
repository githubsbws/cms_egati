<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A message sent from the contact form of the website. Deleting is soft; read_at is set when an admin opens it.
 */
class ContactMessage extends Model
{
    use SoftDeletes;

    public const TOPICS = ['general', 'business', 'documents', 'other'];

    protected $fillable = ['name', 'email', 'phone', 'organization', 'topic', 'message', 'locale', 'read_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    /**
     * @param  Builder<ContactMessage>  $query
     * @return Builder<ContactMessage>
     */
    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }
}
