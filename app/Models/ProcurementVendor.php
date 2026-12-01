<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProcurementVendor extends Model
{
    protected $fillable = ['name', 'tax_id'];

    /**
     * @return HasMany<ProcurementRecord, $this>
     */
    public function records(): HasMany
    {
        return $this->hasMany(ProcurementRecord::class, 'vendor_id');
    }

    /**
     * Find the vendor with this name (compared without case and extra spaces), or create it.
     */
    public static function findOrCreateByName(string $name): self
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));

        return static::whereRaw('lower(name) = ?', [mb_strtolower($name)])->orderBy('id')->first() ?? static::create(['name' => $name]);
    }
}
