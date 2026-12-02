<?php

namespace App\Models;

use App\Helpers\Audit;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;

class HomeBlockText extends Model
{
    use Audited;

    protected $fillable = ['block_code', 'locale', 'fields'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['fields' => 'array'];
    }

    public function auditSubject(): ?Model
    {
        return HomeBlock::query()->find($this->block_code);
    }

    /**
     * Which texts of the language changed, by name ("th.message").
     *
     * @return array<string, array{0: mixed, 1: mixed}|null>|null
     */
    public function auditChanges(string $action): ?array
    {
        $old = $action === 'update' ? (array) $this->getOriginal('fields') : [];
        $new = (array) $this->fields;
        $changes = [];
        foreach (array_unique([...array_keys($old), ...array_keys($new)]) as $field) {
            if (($old[$field] ?? null) !== ($new[$field] ?? null) && $action !== 'delete') {
                $changes[$this->locale.'.'.$field] = Audit::pair($field, $old[$field] ?? null, $new[$field] ?? null);
            }
        }

        return $changes;
    }
}
