<?php

namespace App\Models;

use App\Domain\Pricing\Comparison;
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
        'also_service_ids',
        'comparison_answers',
    ];

    /** @var array<int, int>|null set but not saved yet */
    private ?array $alsoServices = null;

    /** @var array<int, array{label: string, answer: string}>|null set but not saved yet */
    private ?array $answers = null;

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
            $plan->saveAlsoServices();
            $plan->saveAnswers();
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

    /** The other services that show this plan, as numbers; written when the plan is saved. */
    protected function alsoServiceIds(): Attribute
    {
        return Attribute::make(
            get: function (): array {
                $ids = $this->alsoServices ?? ($this->exists ? $this->services()->pluck('services.id')->all() : []);

                return collect($ids)->map(intval(...))->reject(fn (int $id): bool => $id === (int) $this->service_id)->unique()->sort()->values()->all();
            },
            set: function (?array $ids): array {
                $this->alsoServices = $ids ?? [];

                return [];
            },
        );
    }

    /** This plan's column in the comparison of its service, one answer a row; written when the plan is saved. */
    protected function comparisonAnswers(): Attribute
    {
        return Attribute::make(
            get: fn (): array => $this->answers ?? ($this->exists ? Comparison::column($this->service()->value('comparison'), $this->id) : []),
            set: function (?array $answers): array {
                $this->answers = array_values(array_map(
                    fn (array $row): array => ['label' => $row['label'], 'answer' => $row['answer']],
                    array_filter($answers ?? [], fn (array $row): bool => filled($row['answer'] ?? null)),
                ));

                return [];
            },
        );
    }

    private function saveAlsoServices(): void
    {
        if ($this->alsoServices === null) {
            return;
        }
        $this->services()->sync(array_filter([$this->service_id, ...$this->also_service_ids]));
        $this->alsoServices = null;
    }

    private function saveAnswers(): void
    {
        if ($this->answers === null) {
            return;
        }
        $service = $this->service()->lockForUpdate()->first();
        $service?->update(['comparison' => Comparison::withColumn($service->comparison, $this->id, $this->answers)]);
        $this->answers = null;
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
