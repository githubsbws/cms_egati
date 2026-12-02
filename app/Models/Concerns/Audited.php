<?php

namespace App\Models\Concerns;

use App\Helpers\Audit;
use Illuminate\Database\Eloquent\Model;

/**
 * Logs create / update / delete of a model made in the back office to the audit log.
 *
 * A model sets its menu with auditMenu(). A part of another record (a translation, an attachment) returns that record
 * from auditSubject(), so its changes are logged as an update of the record. Override auditChanges() for special cases.
 *
 * @mixin Model
 */
trait Audited
{
    public static function bootAudited(): void
    {
        static::created(fn (Model $model) => Audit::model($model, 'create'));
        static::updated(fn (Model $model) => Audit::model($model, 'update'));
        static::deleted(fn (Model $model) => Audit::model($model, 'delete'));
    }

    /**
     * The record this model belongs to, when it is only a part of it.
     */
    public function auditSubject(): ?Model
    {
        return null;
    }

    /**
     * Menu key of the audit log (see AuditLog::MENUS).
     */
    public function auditMenu(): string
    {
        return $this->auditSubject()?->auditMenu() ?? 'content';
    }

    /**
     * Name of the record in the log: its title or name, else its id.
     */
    public function auditLabel(): string
    {
        foreach (['title', 'name', 'group_name', 'username', 'slug', 'code', 'short', 'email'] as $field) {
            $value = trim((string) $this->getAttribute($field));
            if ($value !== '') {
                return $value;
            }
        }
        $title = $this->relationLoaded('translations') ? $this->translations->first() : null;
        foreach (['title', 'name'] as $field) {
            if ($title && trim((string) $title->getAttribute($field)) !== '') {
                return trim((string) $title->getAttribute($field));
            }
        }

        return '#'.$this->getKey();
    }

    /**
     * Fields to leave out of the log (for example the session token written at every sign in).
     *
     * @return list<string>
     */
    public function auditIgnore(): array
    {
        return [];
    }

    /**
     * What changed. Only an update has details: short values as [old, new], long text by field name.
     * A part of another record prefixes the field with its language.
     *
     * @return array<string, array{0: mixed, 1: mixed}|null>|null
     */
    public function auditChanges(string $action): ?array
    {
        if ($action !== 'update') {
            return null;
        }

        $prefix = $this->auditSubject() && $this->getAttribute('locale') ? $this->getAttribute('locale').'.' : '';

        return Audit::diff($this, $this->auditIgnore(), $prefix);
    }
}
