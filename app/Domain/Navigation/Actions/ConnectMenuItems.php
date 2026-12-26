<?php

namespace App\Domain\Navigation\Actions;

use App\Domain\Navigation\MenuTargets;
use App\Models\MenuItem;
use App\Models\ServiceGroup;

/**
 * Ties items that only hold a typed link to what is at that address: a service, a category, an industry.
 * An item named like its target follows the target's name; any other name is kept as the editor's own.
 */
final class ConnectMenuItems
{
    public function __construct(private readonly MenuTargets $targets) {}

    public function execute(): void
    {
        $targets = $this->targets->all();
        $places = $this->places($targets);

        foreach (MenuItem::query()->whereNull('target_type')->get() as $item) {
            [$type, $id] = $places[$item->url] ?? [null, null];
            if ($type === null) {
                continue;
            }

            $item->update([
                'target_type' => $type,
                'target_id' => $id,
                'title' => $item->title === $targets[$type][$id]['title'] ? null : $item->title,
            ]);
        }
    }

    /**
     * @param  array<string, array<int, array{title: string, url: string, visible: bool}>>  $targets
     * @return array<string, array{0: string, 1: int}> address => kind, id
     */
    private function places(array $targets): array
    {
        $places = [];
        // A category of one service has the address of that service, so it is known by its own slug.
        foreach (ServiceGroup::query()->pluck('id', 'slug') as $slug => $id) {
            $places['/dich-vu/'.$slug] = [MenuTargets::CATEGORY, $id];
        }
        foreach ([MenuTargets::PRICE, MenuTargets::INDUSTRY, MenuTargets::ARTICLES, MenuTargets::SERVICE] as $type) {
            foreach ($targets[$type] as $id => $target) {
                $places[$target['url']] = [$type, $id];
            }
        }

        return $places;
    }
}
