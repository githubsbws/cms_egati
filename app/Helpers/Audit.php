<?php

namespace App\Helpers;

use App\Models\AuditLog;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Writes the back office audit log. Model changes come from the Audited trait, sign-in events from AppServiceProvider,
 * and exports / opened messages from their controllers.
 *
 * Only actions of a signed-in user inside /admin are logged. Auditing never breaks a request: a failure is reported and ignored.
 */
class Audit
{
    /**
     * A model was created, updated or deleted.
     */
    public static function model(Model $model, string $action): void
    {
        if (! self::inAdmin()) {
            return;
        }

        try {
            $subject = $model->auditSubject() ?? $model;
            $changes = $model->auditChanges($action);

            if ($subject !== $model && $action !== 'update') {
                // A part of another record (translation, attachment, permission row): the record itself counts as updated
                $changes = [($action === 'create' ? '+' : '-').class_basename($model) => null] + ($changes ?? []);
                $action = 'update';
            }
            if ($action === 'update' && $changes === []) {
                return;
            }

            self::write($action, $subject->auditMenu(), $subject, $changes ?: null);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * An action that is not a model change: export, view.
     */
    public static function log(string $action, string $menu, ?string $label = null, ?Model $subject = null): void
    {
        if (! self::inAdmin()) {
            return;
        }

        try {
            self::write($action, $menu, $subject, null, $label);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Sign in, failed sign in, sign out. A failed attempt keeps the e-mail that was typed, never the password.
     */
    public static function auth(string $action, ?Authenticatable $user = null, ?string $typed = null): void
    {
        try {
            AuditLog::create([
                'user_id' => $user?->getAuthIdentifier(),
                'user_name' => $user ? self::userName($user) : null,
                'action' => $action,
                'menu' => 'auth',
                'subject_label' => $typed !== null ? mb_substr($typed, 0, 255) : null,
                'ip' => request()->ip(),
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Changed fields of a model as [old, new] for short values and null (name only) for long text, passwords and tokens.
     *
     * @param  list<string>  $ignore  fields that are not worth logging
     * @return array<string, array{0: mixed, 1: mixed}|null>
     */
    public static function diff(Model $model, array $ignore = [], string $prefix = ''): array
    {
        $changes = [];
        foreach ($model->getChanges() as $field => $new) {
            if (in_array($field, ['created_at', 'updated_at', ...$ignore], true)) {
                continue;
            }
            $old = $model->getOriginal($field);
            $changes[$prefix.$field] = self::pair($field, $old, $new);
        }

        return $changes;
    }

    /**
     * [old, new] of one field, or null (the field name only) for long text, structures, passwords and tokens.
     *
     * @return array{0: mixed, 1: mixed}|null
     */
    public static function pair(string $field, mixed $old, mixed $new): ?array
    {
        if (preg_match('/password|token|secret/i', $field)) {
            return null;
        }
        $max = (int) config('audit.max_value_length', 120);
        foreach ([$old, $new] as $value) {
            if ($value !== null && (! is_scalar($value) || mb_strlen((string) $value) > $max)) {
                return null;
            }
        }

        return [$old, $new];
    }

    /**
     * @param  array<string, array{0: mixed, 1: mixed}|null>|null  $changes
     */
    protected static function write(string $action, ?string $menu, ?Model $subject, ?array $changes, ?string $label = null): void
    {
        $user = Auth::user();
        $key = $subject ? class_basename($subject).'|'.$subject->getKey() : null;
        $written = request()->attributes->get('audit.rows', []);

        // Several saves of the same record in one request (the record, then its translations) become one line
        if ($action === 'update' && $key && isset($written[$key]) && ($row = AuditLog::find($written[$key]))) {
            $row->update(['changes' => self::merge((array) $row->changes, (array) $changes) ?: null]);

            return;
        }

        $row = AuditLog::create([
            'user_id' => $user?->getAuthIdentifier(),
            'user_name' => $user ? self::userName($user) : null,
            'action' => $action,
            'menu' => $menu,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject ? (string) $subject->getKey() : null,
            'subject_label' => mb_substr($label ?? ($subject ? $subject->auditLabel() : ''), 0, 255) ?: null,
            'changes' => $changes,
            'ip' => request()->ip(),
            'created_at' => now(),
        ]);

        if ($key && in_array($action, ['create', 'update'], true)) {
            $written[$key] = $row->id;
            request()->attributes->set('audit.rows', $written);
        }
    }

    /**
     * @param  array<string, mixed>  $first
     * @param  array<string, mixed>  $later
     * @return array<string, mixed>
     */
    protected static function merge(array $first, array $later): array
    {
        foreach ($later as $field => $change) {
            if (is_array($change) && is_array($first[$field] ?? null)) {
                $change = [$first[$field][0], $change[1]]; // keep the first old value, take the last new one
            }
            $first[$field] = $change;
        }

        return $first;
    }

    protected static function inAdmin(): bool
    {
        return Auth::check() && request()->is('admin', 'admin/*');
    }

    protected static function userName(Authenticatable $user): string
    {
        return (string) ($user->username ?? $user->email ?? $user->getAuthIdentifier());
    }
}
