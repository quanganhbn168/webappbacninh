<?php

namespace App\Models;

use App\Support\FrontendMenuCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * A typed link, or an item standing for a service or category (target_type, target_id: see
 * MenuTargets). The latter takes its address from the target, and its name too while title is empty.
 */
class MenuItem extends Model
{
    protected $fillable = [
        'menu_id',
        'parent_id',
        'target_type',
        'target_id',
        'title',
        'description',
        'badge',
        'column_title',
        'is_mega',
        'url',
        'icon',
        'open_in_new_tab',
        'position',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_mega' => 'boolean',
            'open_in_new_tab' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('id');
    }

    protected static function booted(): void
    {
        static::saving(function (MenuItem $item): void {
            // Children always belong to their parent's menu.
            if ($item->parent_id && $item->parent) {
                $item->menu_id = $item->parent->menu_id;
            }
        });

        static::saved(function (MenuItem $item): void {
            $item->forgetMenuCache((int) $item->getOriginal('menu_id'));
            $item->forgetMenuCache((int) $item->menu_id);
        });

        static::deleted(fn (MenuItem $item) => $item->forgetMenuCache((int) $item->getOriginal('menu_id')));
    }

    private function forgetMenuCache(int $menuId): void
    {
        if ($menuId <= 0) {
            return;
        }

        $location = (string) DB::table('menus')->where('id', $menuId)->value('location');
        app(FrontendMenuCache::class)->forget($location);
    }
}
