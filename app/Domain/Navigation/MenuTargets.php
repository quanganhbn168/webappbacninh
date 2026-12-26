<?php

namespace App\Domain\Navigation;

use App\Models\Service;
use App\Models\ServiceGroup;
use App\Support\Words;

/**
 * What a menu item can stand for instead of a typed link: its name, address and visibility are read
 * here, so a service or category renamed or switched off in the admin changes in every menu.
 */
final class MenuTargets
{
    public const SERVICE = 'service';

    public const CATEGORY = 'category';

    /** The part of the price page for a category. */
    public const PRICE = 'price';

    /**
     * @return array<string, array<int, array{title: string, url: string, visible: bool}>> kind => id => target, in display order
     */
    public function all(): array
    {
        $prices = $this->path(route('pricing'));
        $services = Service::query()->ordered()->get();
        $groups = ServiceGroup::query()->with('services')->orderBy('order')->orderBy('id')->get();
        $shown = fn (ServiceGroup $group): bool => $group->is_active && $group->services->contains('is_active', true);

        return [
            self::SERVICE => $services->mapWithKeys(fn (Service $service): array => [$service->id => [
                'title' => $service->name, 'url' => $this->path($service->url), 'visible' => $service->is_active,
            ]])->all(),
            self::CATEGORY => $groups->mapWithKeys(fn (ServiceGroup $group): array => [$group->id => [
                'title' => $group->name, 'url' => $this->path($group->url), 'visible' => $shown($group),
            ]])->all(),
            self::PRICE => $groups->mapWithKeys(fn (ServiceGroup $group): array => [$group->id => [
                'title' => 'Giá '.Words::inSentence($group->name), 'url' => $prices.'#'.$group->slug, 'visible' => $shown($group),
            ]])->all(),
        ];
    }

    private function path(string $url): string
    {
        return parse_url($url, PHP_URL_PATH) ?: '/';
    }
}
