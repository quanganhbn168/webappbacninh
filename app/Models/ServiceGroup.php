<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * A heading of the services page with the services under it, of both kinds.
 * The slug is the anchor on that page and never changes after creation.
 */
class ServiceGroup extends Model
{
    protected $fillable = ['slug', 'name', 'description', 'shows_themes', 'with_hosting_card', 'order', 'is_active'];

    protected $casts = [
        'shows_themes' => 'boolean',
        'with_hosting_card' => 'boolean',
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $group): void {
            if (blank($group->slug)) {
                $base = Str::limit(Str::slug($group->name), 50, '') ?: 'nhom';
                $group->slug = $base;
                for ($number = 2; self::query()->where('slug', $group->slug)->exists(); $number++) {
                    $group->slug = $base.'-'.$number;
                }
            }
        });
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function operationServices(): HasMany
    {
        return $this->hasMany(OperationService::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('order')->orderBy('id');
    }

    /**
     * The cards of this group: both kinds of service together, by their "Thứ tự".
     *
     * @return Collection<int, Service|OperationService>
     */
    public function cards(): Collection
    {
        return collect($this->services)->concat($this->operationServices)->sortBy('order')->values();
    }

    /**
     * The group a new service lands in when none is chosen: the usual one, else the first.
     * Null while the table is not there yet (seeders run by earlier migrations).
     */
    public static function defaultIdFor(string $slug): ?int
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('service_groups')) {
            return null;
        }

        return self::query()->where('slug', $slug)->value('id') ?? self::query()->orderBy('order')->value('id');
    }
}
