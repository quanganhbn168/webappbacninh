<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/**
 * A plan of a service, the only place a price is typed. It belongs to one service, where its
 * details are read, and other services may show it too.
 */
class PricingPlan extends Model
{
    protected $fillable = [
        'service_id',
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
        'order' => 'integer',
    ];

    protected static function booted(): void
    {
        // The service a plan belongs to always shows it; moving the plan takes it off the old one.
        static::saved(function (self $plan): void {
            if (! $plan->wasRecentlyCreated && ! $plan->wasChanged('service_id')) {
                return;
            }
            if ($before = $plan->getPrevious()['service_id'] ?? null) {
                $plan->services()->detach($before);
            }
            if ($plan->service_id) {
                $plan->services()->syncWithoutDetaching([$plan->service_id]);
            }
        });
    }

    /** The service this is a plan of. */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** Every service that shows this plan, its own one included. */
    public function services(): MorphToMany
    {
        return $this->morphedByMany(Service::class, 'priceable');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('order')->orderBy('id');
    }

    /** What visitors can buy: plans that belong to a service on the site. */
    public function scopeOnSale(Builder $query): Builder
    {
        return $query->active()->whereHas('service', fn (Builder $service) => $service->where('is_active', true));
    }

    /** The plan's card on the page of its service; null while that service is hidden. */
    protected function detailUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->service?->is_active ? $this->service->url.'#goi-'.$this->id : null);
    }

    public function priceText(): string
    {
        // "/năm" follows the number directly, a word such as "năm đầu" does not.
        $suffix = filled($this->price_suffix) && ! str_starts_with($this->price_suffix, '/') ? ' '.$this->price_suffix : $this->price_suffix;

        return trim(implode(' ', array_filter([$this->price_prefix, $this->price.$suffix])));
    }
}
