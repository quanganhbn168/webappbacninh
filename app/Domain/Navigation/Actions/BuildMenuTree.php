<?php

namespace App\Domain\Navigation\Actions;

use App\Domain\Navigation\MenuTargets;
use App\Domain\Pages\SitePages;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Support\FrontendMenuCache;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * The active items of a menu location as a nested array, cached until the
 * menu, one of its items or a service or category changes. The current page is marked by the view.
 */
final class BuildMenuTree
{
    public function __construct(private readonly FrontendMenuCache $cache, private readonly MenuTargets $targets) {}

    /**
     * @return array<int, array{title: string, description: ?string, badge: ?string, column: string, mega: bool, url: string, icon: ?string, new_tab: bool, children: array<int, mixed>}>
     */
    public function execute(string $location): array
    {
        return $this->load($location)['items'];
    }

    /**
     * The menu name, used as the heading of footer columns.
     */
    public function name(string $location): string
    {
        return $this->load($location)['name'];
    }

    /**
     * @return array{name: string, items: array<int, array<string, mixed>>}
     */
    private function load(string $location): array
    {
        return Cache::rememberForever($this->cache->key($location), function () use ($location): array {
            $menu = Menu::query()->where('location', $location)->where('is_active', true)->first();

            if (! $menu) {
                return ['name' => '', 'items' => []];
            }

            $items = $menu->allItems()->where('is_active', true)->orderBy('position')->orderBy('id')->get()->groupBy('parent_id');

            return ['name' => $menu->name, 'items' => $this->branch($items, $this->targets->all(), null)];
        });
    }

    /**
     * Whether an item (or one of its children) points at the current page.
     *
     * @param  array{url: string, children: array<int, mixed>}  $item
     */
    public static function isActive(array $item, ?string $currentPath = null): bool
    {
        $currentPath ??= '/'.trim(request()->path(), '/');
        $path = parse_url($item['url'], PHP_URL_PATH);
        $host = parse_url($item['url'], PHP_URL_HOST);

        if (($host === null || $host === request()->getHost()) && is_string($path) && '/'.trim($path, '/') === $currentPath && ! str_contains($item['url'], '#')) {
            return true;
        }

        foreach ($item['children'] as $child) {
            if (self::isActive($child, $currentPath)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The one top level item to highlight, even when several menus link to the current page:
     * the item for the page itself, else the section the page sits under, else the first one.
     *
     * @param  array<int, array{url: string, children: array<int, mixed>}>  $items
     */
    public static function activeIndex(array $items, ?string $currentPath = null): ?int
    {
        $currentPath ??= '/'.trim(request()->path(), '/');
        $best = null;
        $bestScore = 0;
        // "Liên hệ" is a page of its own: a list that happens to link to it is not its section.
        $standsAlone = collect(array_keys(SitePages::PAGES))
            ->contains(fn (string $key): bool => '/'.trim((string) parse_url((string) SitePages::url($key), PHP_URL_PATH), '/') === $currentPath);

        foreach ($items as $index => $item) {
            // A page under the section counts even when no menu item links to it (a project, an article).
            $path = '/'.trim((string) parse_url($item['url'], PHP_URL_PATH), '/');
            $score = match (true) {
                self::isActive(['url' => $item['url'], 'children' => []], $currentPath) => 3,
                parse_url($item['url'], PHP_URL_HOST) === null && str_starts_with($currentPath, $path.'/') => 2,
                ! $standsAlone && self::isActive($item, $currentPath) => 1,
                default => 0,
            };

            if ($score > $bestScore) {
                [$best, $bestScore] = [$index, $score];
            }
        }

        return $best;
    }

    /**
     * An item whose service or category is switched off or gone is left out, with its sub-items.
     *
     * @param  Collection<int|string, Collection<int, MenuItem>>  $items
     * @param  array<string, array<int, array{title: string, url: string, visible: bool}>>  $targets
     */
    private function branch($items, array $targets, ?int $parentId): array
    {
        return $items->get($parentId ?? '', collect())
            ->filter(fn (MenuItem $item): bool => ! $item->target_type || ($targets[$item->target_type][$item->target_id]['visible'] ?? false))
            ->map(function (MenuItem $item) use ($items, $targets): array {
                $target = $targets[$item->target_type][$item->target_id] ?? null;

                return [
                    'title' => $item->title ?? (string) ($target['title'] ?? ''),
                    'description' => $item->description,
                    'badge' => $item->badge,
                    'column' => (string) $item->column_title,
                    'mega' => $item->is_mega,
                    'url' => (string) ($target['url'] ?? $item->url),
                    'icon' => $item->icon,
                    'new_tab' => $item->open_in_new_tab,
                    'children' => $this->branch($items, $targets, $item->id),
                ];
            })->values()->all();
    }
}
