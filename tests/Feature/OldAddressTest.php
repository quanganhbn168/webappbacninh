<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Service;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Google still lists the addresses the site had before December 2026. */
class OldAddressTest extends TestCase
{
    use DatabaseTransactions;

    #[DataProvider('moved')]
    public function test_an_old_address_leads_to_a_page_that_exists(string $old, string $new): void
    {
        $response = $this->get($old);

        $response->assertStatus(301);
        $this->assertSame(url($new), $response->headers->get('Location'));
        $this->get($new)->assertOk();
    }

    public static function moved(): array
    {
        return [
            'article list' => ['/blog', '/kien-thuc'],
            'solutions' => ['/giai-phap', '/dich-vu'],
            'products' => ['/san-pham', '/dich-vu/phan-mem'],
            'hosting' => ['/hosting-domain-email', '/dich-vu/hosting'],
            'hosting under services' => ['/dich-vu/hosting-domain-email', '/dich-vu/hosting'],
            'prices of websites' => ['/bang-gia/thiet-ke-website', '/dich-vu/website-doanh-nghiep'],
            'prices for a seller' => ['/bang-gia/landing-cho-sale', '/landing/cho-sale'],
            'prices for a team' => ['/bang-gia/landing-cho-nhom', '/landing/cho-nhom-sale'],
            'prices of software' => ['/bang-gia/phan-mem', '/dich-vu/phan-mem'],
            'prices of hosting' => ['/bang-gia/hosting-ten-mien-email', '/dich-vu/hosting'],
            'prices of care' => ['/bang-gia/bao-tri-website', '/dich-vu/hosting-bao-tri-website'],
            'prices of domains' => ['/bang-gia/ten-mien-email-ssl', '/dich-vu/ten-mien'],
            'website design' => ['/thiet-ke-website', '/dich-vu/website-doanh-nghiep'],
            'operations' => ['/dich-vu-van-hanh', '/dich-vu/hosting-bao-tri-website'],
            'a design service' => ['/thiet-ke-website/landing-page', '/dich-vu/landing-page'],
            'an operation service' => ['/dich-vu-van-hanh/nang-cap-tich-hop-website', '/dich-vu/nang-cap-tich-hop-website'],
            'a category' => ['/kien-thuc/danh-muc/seo', '/seo'],
            'a renamed category' => ['/kien-thuc/danh-muc/thiet-ke-website', '/kinh-nghiem-thiet-ke-website'],
            'a renamed category at the root' => ['/thiet-ke-website-blog', '/kinh-nghiem-thiet-ke-website'],
            'a category renamed later' => ['/noi-dung', '/phan-mem-webapp'],
            'with what followed the question mark' => ['/san-pham?page=2&utm_source=zalo', '/dich-vu/phan-mem?page=2&utm_source=zalo'],
        ];
    }

    public function test_an_old_article_address_leads_to_the_article_while_it_is_public(): void
    {
        $post = Post::query()->published()->firstOrFail();
        $this->get('/kien-thuc/'.$post->slug)->assertStatus(301)->assertHeader('Location', $post->url);

        $post->update(['is_published' => false]);
        $this->get('/kien-thuc/'.$post->slug)->assertNotFound();
    }

    public function test_an_old_address_without_a_new_page_stays_not_found(): void
    {
        foreach (['/kien-thuc/khong-co-bai-nay', '/kien-thuc/danh-muc/khong-co', '/thiet-ke-website/khong-co', '/dich-vu-van-hanh/khong-co', '/blog/khong-co', '/san-pham/khong-co'] as $address) {
            $this->get($address)->assertNotFound();
        }

        Service::query()->where('slug', 'landing-page')->firstOrFail()->update(['is_active' => false]);
        $this->get('/thiet-ke-website/landing-page')->assertNotFound();
        PostCategory::query()->where('slug', 'seo')->firstOrFail()->update(['is_active' => false]);
        $this->get('/kien-thuc/danh-muc/seo')->assertNotFound();
    }

    public function test_a_page_that_exists_wins_over_the_redirect(): void
    {
        $post = Post::query()->published()->firstOrFail();
        $post->update(['slug' => 'giai-phap']);

        $this->get('/giai-phap')->assertOk()->assertSee($post->title);
    }

    /** Browsers remember that /kien-thuc once redirected to /blog: without this they would go round in circles. */
    public function test_the_article_list_makes_browsers_forget_the_older_redirect(): void
    {
        $response = $this->get('/blog')->assertHeader('Clear-Site-Data', '"cache"');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->get('/san-pham')->assertHeaderMissing('Clear-Site-Data');
    }

    public function test_only_reading_is_redirected(): void
    {
        $this->head('/san-pham')->assertStatus(301);
        $this->post('/thiet-ke-website/landing-page')->assertNotFound();
    }

    public function test_the_home_heading_names_the_place_unless_it_was_edited(): void
    {
        $migration = require database_path('migrations/2026_12_24_000001_name_bac_ninh_in_the_home_heading.php');
        $home = Page::query()->where('key', 'home')->firstOrFail();

        $home->update(['banner_title' => 'Tiêu đề chủ dự án tự sửa']);
        $migration->up();
        $this->get('/')->assertSee('<h1>Tiêu đề chủ dự án tự sửa</h1>', false);

        $home->update(['banner_title' => 'Thiết kế Website Doanh nghiệp & Vận hành Hạ tầng Trọn gói']);
        $this->get('/')->assertSee('Hạ tầng Trọn gói</h1>', false);
        $migration->up();
        $this->get('/')->assertSee('<h1>Thiết kế website tại Bắc Ninh cho doanh nghiệp, vận hành trọn gói</h1>', false);
    }
}
