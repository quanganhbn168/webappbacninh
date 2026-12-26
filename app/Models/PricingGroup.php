<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * A group of plans (Website, Hosting…). The slug is what the pages ask for; everything else is
 * edited in the admin. A group with "is_tab" has its own price page, /bang-gia/{path}.
 */
class PricingGroup extends Model
{
    /** What an admin may type in a comparison cell to mean a tick or nothing. */
    private const YES = ['có', 'x', '✓'];

    private const NO = ['', '-', '—', 'không'];

    protected $fillable = ['slug', 'path', 'name', 'icon', 'summary', 'comparison', 'extra_group_id', 'is_tab', 'order', 'is_active'];

    protected $casts = [
        'comparison' => 'array',
        'is_tab' => 'boolean',
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $group): void {
            if (blank($group->path)) {
                $base = Str::slug($group->name) ?: 'nhom';
                $group->path = $base;
                for ($number = 2; self::query()->where('path', $group->path)->whereKeyNot($group->getKey())->exists(); $number++) {
                    $group->path = $base.'-'.$number;
                }
            }
        });
    }

    public function plans(): HasMany
    {
        return $this->hasMany(PricingPlan::class);
    }

    /** Smaller things sold beside the plans of this group. */
    public function extraGroup(): BelongsTo
    {
        return $this->belongsTo(self::class, 'extra_group_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('order')->orderBy('id');
    }

    /** Groups that have a price page: switched on, with at least one plan to show. */
    public function scopeWithPage(Builder $query): Builder
    {
        return $query->active()->where('is_tab', true)->whereHas('plans', fn (Builder $plans) => $plans->inTable());
    }

    /** The price of the first plan, "Từ …" when there are more. */
    public function startingPrice(): string
    {
        $first = $this->plans->first();
        $from = $this->plans->count() > 1 && blank($first->price_prefix) && preg_match('/\d/', $first->price) ? 'Từ ' : '';

        return $from.$first->priceText();
    }

    protected function url(): Attribute
    {
        return Attribute::get(fn (): string => route('pricing.group', $this->path));
    }

    protected function pageTitle(): Attribute
    {
        return Attribute::get(fn (): string => 'Bảng giá '.Str::lcfirst($this->name));
    }

    /** The key a plan's answers are stored under. Not a bare number: the admin form would reorder those. */
    public static function cellKey(int $planId): string
    {
        return 'p'.$planId;
    }

    /**
     * The comparison as it is shown: a plan without a single answer has no column, and there is
     * no table with fewer than two columns. A cell is true (a tick), null (a dash) or a text.
     *
     * @param  Collection<int, PricingPlan>  $plans
     * @return array{plans: Collection<int, PricingPlan>, rows: array<int, array{label: string, cells: array<int, string|true|null>}>}|null
     */
    public function comparisonTable(Collection $plans): ?array
    {
        $rows = array_values(array_filter($this->comparison ?? [], fn (array $row): bool => filled($row['label'] ?? null)));
        $cell = fn (array $row, PricingPlan $plan): string => trim((string) ($row['values'][self::cellKey($plan->id)] ?? ''));
        $columns = $plans->filter(fn (PricingPlan $plan): bool => collect($rows)->contains(fn (array $row): bool => $cell($row, $plan) !== ''))->values();

        if ($columns->count() < 2) {
            return null;
        }

        return ['plans' => $columns, 'rows' => array_map(fn (array $row): array => [
            'label' => $row['label'],
            'cells' => $columns->map(function (PricingPlan $plan) use ($cell, $row): string|true|null {
                $text = $cell($row, $plan);

                return match (true) {
                    in_array(Str::lower($text), self::YES, true) => true,
                    in_array(Str::lower($text), self::NO, true) => null,
                    default => $text,
                };
            })->all(),
        ], $rows)];
    }
}
