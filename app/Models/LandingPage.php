<?php

namespace App\Models;

use App\Enums\LandingTemplate;
use App\Traits\ShownInMenus;
use Awcodes\Curator\Models\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class LandingPage extends Model
{
    use ShownInMenus;

    protected $fillable = [
        'slug',
        'template',
        'service_id',
        'name',
        'is_active',
        'noindex',
        'head_code',
        'meta_title',
        'meta_description',
        'price',
        'compare_price',
        'content',
    ];

    protected $casts = [
        'template' => LandingTemplate::class,
        'content' => 'array',
        'is_active' => 'boolean',
        'noindex' => 'boolean',
        'price' => 'integer',
        'compare_price' => 'integer',
    ];

    /** Set on the demo of a catalog design: it measures nothing and sends nothing. */
    public bool $isDemo = false;

    /** The address of a page that is not served under /landing, such as a demo. */
    public ?string $publicUrl = null;

    /** @var Collection<int, Media>|null */
    private ?Collection $media = null;

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** The service this page sells: its plans are the prices shown, and /dich-vu/{slug} leads here. */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function url(): string
    {
        return $this->publicUrl ?? route('landing.show', $this->slug);
    }

    /** Contact requests sent from this page. */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    /**
     * The stored content laid over the template defaults, so a field added to a
     * template later still has a value on landing pages saved before it existed.
     * A product layout falls back to its sample for a field left blank; on a page
     * selling our own services blank means blank.
     *
     * @return array<string, mixed>
     */
    public function data(): array
    {
        $stored = $this->content ?? [];
        if ($this->template->isProduct()) {
            $stored = array_filter($stored, fn (mixed $value): bool => $value !== null && $value !== '');
        }

        return array_merge($this->template->defaults(), $stored);
    }

    /** Curator image chosen for `$key` (for example `hero_image`), or the bundled sample file. */
    public function image(string $key, string $fallback): string
    {
        $id = $this->data()[$key] ?? null;

        if (! $id) {
            return asset($fallback);
        }

        $this->media ??= Media::query()
            ->whereIn('id', collect($this->data())->filter(fn (mixed $value, string $name): bool => str_ends_with($name, '_image') && is_numeric($value))->values())
            ->get()
            ->keyBy('id');

        return $this->media->get((int) $id)?->url ?? asset($fallback);
    }

    /** 3.990.000 — the digits only, so a template can place the currency mark itself. */
    public function money(?int $amount = null): string
    {
        return number_format($amount ?? $this->price, 0, ',', '.');
    }

    /** Percent saved against the compare-at price, or null when there is no discount to show. */
    public function discountPercent(): ?int
    {
        if (! $this->compare_price || $this->compare_price <= $this->price) {
            return null;
        }

        return (int) round((1 - $this->price / $this->compare_price) * 100);
    }
}
