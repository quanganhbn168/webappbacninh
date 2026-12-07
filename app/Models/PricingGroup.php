<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A group of the shared price table (Website, Hosting…). The slug is what the pages
 * ask for; the name, order and tab flag are edited in the admin.
 */
class PricingGroup extends Model
{
    protected $fillable = ['slug', 'name', 'is_tab', 'order', 'is_active'];

    protected $casts = [
        'is_tab' => 'boolean',
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    public function plans(): HasMany
    {
        return $this->hasMany(PricingPlan::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('order')->orderBy('id');
    }

    /** Groups shown as tabs in the pricing table. */
    public function scopeTabs(Builder $query): Builder
    {
        return $query->active()->where('is_tab', true);
    }
}
