<?php

namespace App\Models;

use App\Traits\ShownInMenus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A category of services: a heading of the services page and of the price page, with a page of its
 * own at /dich-vu/{slug}. The slug never changes after creation and is never the one of a service.
 */
class ServiceGroup extends Model
{
    use ShownInMenus;

    /** Hosting, domain, email…: offered beside every website. */
    public const HOSTING = 'ha-tang';

    /** What a website needs once it is running: offered under every design. */
    public const CARE = 'cham-soc-website';

    protected $fillable = ['slug', 'name', 'description', 'shows_themes', 'order', 'is_active'];

    protected $casts = [
        'shows_themes' => 'boolean',
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $group): void {
            if (blank($group->slug)) {
                $base = Str::limit(Str::slug($group->name), 50, '') ?: 'nhom';
                $group->slug = $base;
                for ($number = 2; self::query()->where('slug', $group->slug)->exists() || Service::query()->where('slug', $group->slug)->exists(); $number++) {
                    $group->slug = $base.'-'.$number;
                }
            }
        });
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function activeServices(): HasMany
    {
        return $this->services()->where('is_active', true);
    }

    /** The category page; a category of a single service leads straight to it. */
    protected function url(): Attribute
    {
        return Attribute::get(function (): string {
            $services = $this->services->where('is_active', true);

            return $services->count() === 1 ? $services->first()->url : route('services.detail', $this->slug);
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('order')->orderBy('id');
    }

    /** The group a new service lands in when none is chosen: the usual one, else the first. */
    public static function defaultIdFor(string $slug): ?int
    {
        return self::query()->where('slug', $slug)->value('id') ?? self::query()->orderBy('order')->value('id');
    }
}
