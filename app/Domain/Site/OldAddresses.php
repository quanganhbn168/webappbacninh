<?php

namespace App\Domain\Site;

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Project;
use App\Models\Service;
use App\Models\Template;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Addresses the site used before December 2026. Google still lists them, so each one is sent
 * to the page that took its place. Asked only when nothing answers at the address: a page that
 * exists always wins, and an old address without a new page stays "not found".
 * Hidden projects, services and designs are sent to their list the same way.
 */
final class OldAddresses
{
    private const PAGES = [
        'blog' => '/kien-thuc',
        'giai-phap' => '/dich-vu',
        'san-pham' => '/dich-vu/phan-mem',
        'hosting-domain-email' => '/dich-vu/hosting',
        'dich-vu/hosting-domain-email' => '/dich-vu/hosting',
        'thiet-ke-website' => '/dich-vu/website-doanh-nghiep',
        'dich-vu-van-hanh' => '/dich-vu/hosting-bao-tri-website',
        'bang-gia/thiet-ke-website' => '/dich-vu/website-doanh-nghiep',
        'bang-gia/landing-cho-sale' => '/landing/cho-sale',
        'bang-gia/landing-cho-nhom' => '/landing/cho-nhom-sale',
        'bang-gia/phan-mem' => '/dich-vu/phan-mem',
        'bang-gia/hosting-ten-mien-email' => '/dich-vu/hosting',
        'bang-gia/bao-tri-website' => '/dich-vu/hosting-bao-tri-website',
        'bang-gia/ten-mien-email-ssl' => '/dich-vu/ten-mien',
    ];

    /** Article categories that were renamed since. */
    private const CATEGORIES = [
        'thiet-ke-website' => 'kinh-nghiem-thiet-ke-website',
        'thiet-ke-website-blog' => 'kinh-nghiem-thiet-ke-website',
        'noi-dung' => 'phan-mem-webapp',
    ];

    public function redirect(Request $request): ?RedirectResponse
    {
        $path = trim($request->path(), '/');
        if ($request->isMethodSafe() && $list = $this->listOfHidden($path)) {
            // Not for good: what is hidden may be shown again, and browsers remember a 301.
            return redirect($list, 302);
        }

        $target = $request->isMethodSafe() ? $this->target($path) : null;
        if ($target === null) {
            return null;
        }

        $query = $request->getQueryString();
        $response = redirect($target.($query === null ? '' : '?'.$query), 301);

        // /kien-thuc once redirected to /blog and browsers remember that, which would loop: have them drop it.
        return $target === '/kien-thuc'
            ? $response->withHeaders(['Cache-Control' => 'no-store', 'Clear-Site-Data' => '"cache"'])
            : $response;
    }

    /** Articles may still link to a project, service or design that was hidden: their readers get the list instead of an error. */
    private function listOfHidden(string $path): ?string
    {
        if (preg_match('#^(du-an|dich-vu|kho-giao-dien)/([a-z0-9-]+)$#', $path, $match) !== 1) {
            return null;
        }
        $known = match ($match[1]) {
            'du-an' => Project::query(),
            'dich-vu' => Service::query(),
            'kho-giao-dien' => Template::query(),
        };

        return $known->where('slug', $match[2])->where('is_active', false)->exists() ? '/'.$match[1] : null;
    }

    private function target(string $path): ?string
    {
        if (isset(self::PAGES[$path])) {
            return self::PAGES[$path];
        }

        return match (true) {
            preg_match('#^(?:thiet-ke-website|dich-vu-van-hanh)/([a-z0-9-]+)$#', $path, $match) === 1 => Service::query()->active()->where('slug', $match[1])->first()?->url,
            preg_match('#^kien-thuc/danh-muc/([a-z0-9-]+)$#', $path, $match) === 1 => $this->category($match[1]),
            preg_match('#^kien-thuc/([a-z0-9-]+)$#', $path, $match) === 1 => Post::query()->published()->where('slug', $match[1])->first()?->url,
            isset(self::CATEGORIES[$path]) => $this->category($path),
            default => null,
        };
    }

    private function category(string $slug): ?string
    {
        return PostCategory::query()->active()->where('slug', self::CATEGORIES[$slug] ?? $slug)->first()?->url;
    }
}
