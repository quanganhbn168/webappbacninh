<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/**
 * Every price of the site's services. A plan shows in the shared table (/bang-gia,
 * home…), on the pages of the services that picked it, or both.
 */
class PricingPlan extends Model
{
    protected $fillable = [
        'pricing_group_id',
        'detail_group_id',
        'show_in_table',
        'name',
        'icon',
        'price_prefix',
        'price',
        'price_suffix',
        'summary',
        'features',
        'is_featured',
        'badge',
        'cta_label',
        'order',
        'is_active',
    ];

    protected $casts = [
        'features' => 'array',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'show_in_table' => 'boolean',
        'order' => 'integer',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(PricingGroup::class, 'pricing_group_id');
    }

    /** The group whose price page tells more about this plan; empty when that page is switched off. */
    public function detailGroup(): BelongsTo
    {
        return $this->belongsTo(PricingGroup::class, 'detail_group_id')->withPage();
    }

    public function services(): MorphToMany
    {
        return $this->morphedByMany(Service::class, 'priceable');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('order')->orderBy('id');
    }

    /** Plans of the shared price table. */
    public function scopeInTable(Builder $query): Builder
    {
        return $query->active()->where('show_in_table', true)
            ->whereHas('group', fn (Builder $group) => $group->where('is_active', true));
    }

    /** Plans of one group, by the group's slug. */
    public function scopeInGroup(Builder $query, string $slug): Builder
    {
        return $query->inTable()->whereHas('group', fn (Builder $group) => $group->where('slug', $slug));
    }

    /** Plans listed as rows, with what their link and price are read from. */
    public function scopeAsRows(Builder $query): Builder
    {
        return $query->with(['group', 'detailGroup.plans' => fn ($plans) => $plans->inTable()]);
    }

    /** Where a row leads: the page it points to, else its own card on the price page of its group. */
    public function rowUrl(): ?string
    {
        return $this->detailGroup?->url ?? ($this->group?->is_tab ? $this->group->url.'#goi-'.$this->id : null);
    }

    /** A row that points to another price page shows the price of that page, never a second copy of it. */
    public function rowPrice(): string
    {
        return $this->detailGroup?->startingPrice() ?? $this->priceText();
    }

    public function priceText(): string
    {
        // "/năm" follows the number directly, a word such as "năm đầu" does not.
        $suffix = filled($this->price_suffix) && ! str_starts_with($this->price_suffix, '/') ? ' '.$this->price_suffix : $this->price_suffix;

        return trim(implode(' ', array_filter([$this->price_prefix, $this->price.$suffix])));
    }
}
