<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Template;
use App\Settings\ContactSettings;
use App\Settings\SeoSettings;
use App\Settings\SocialSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class FrontendSiteTest extends TestCase
{
    use DatabaseTransactions;

    public function test_the_default_images_exist(): void
    {
        $this->assertFileExists(public_path('images/hero-home.webp'));
        $this->assertFileExists(public_path('images/about-bacninh.webp'));
    }

    public function test_all_static_and_listing_pages_render(): void
    {
        foreach (['/', '/dich-vu', '/dich-vu/thiet-ke-website', '/dich-vu/hosting', '/gioi-thieu', '/lien-he', '/bang-gia', '/hop-tac-agency', '/kho-giao-dien', '/du-an', '/kien-thuc', '/cong-cu', '/chinh-sach-bao-mat', '/dieu-khoan-su-dung', '/chinh-sach-bao-hanh', '/quy-trinh-thanh-toan'] as $uri) {
            $this->get($uri)->assertOk()->assertSee(site_config('name'));
        }

        $this->get('/')
            ->assertSee('/images/showcase/hgtrip-800.webp', false)
            ->assertSee('/build/assets/site-', false)
            ->assertDontSee('/frontend/assets/css/', false)
            ->assertDontSee('fonts.googleapis.com', false)
            ->assertDontSee('fonts/filament/filament/inter', false)
            ->assertDontSee('src="public/assets/', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"WebSite"', false)
            ->assertSee('"@type":"ProfessionalService"', false);
    }

    public function test_optional_secondary_phone_is_rendered_in_desktop_contact_areas_and_schema(): void
    {
        $contact = app(ContactSettings::class);
        $originalPhone = $contact->phone_secondary;
        $originalPhoneHref = $contact->phone_secondary_href;

        try {
            $contact->phone_secondary = '0222 333 444';
            $contact->phone_secondary_href = '0222333444';
            $contact->save();
            site_settings(refresh: true);

            $home = $this->get('/')->assertOk();
            $home->assertSee('0222 333 444');
            $home->assertSee('"telephone":"0222333444"', false);
            $this->assertSame(1, substr_count($home->getContent(), 'tel:0222333444'));

            $contactPage = $this->get('/lien-he')->assertOk();
            $contactPage->assertSee('0222 333 444');
            $this->assertSame(1, substr_count($contactPage->getContent(), 'tel:0222333444'));
        } finally {
            $contact->phone_secondary = $originalPhone;
            $contact->phone_secondary_href = $originalPhoneHref;
            $contact->save();
            site_settings(refresh: true);
        }
    }

    public function test_social_channels_and_wechat_qr_follow_saved_settings(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('site/social/wechat/contact-qr.png', 'qr');

        $social = app(SocialSettings::class);
        $original = [
            'facebook' => $social->facebook,
            'messenger' => $social->messenger,
            'zalo' => $social->zalo,
            'telegram' => $social->telegram,
            'wechat_id' => $social->wechat_id,
            'wechat_qr' => $social->wechat_qr,
            'whatsapp' => $social->whatsapp,
            'youtube' => $social->youtube,
        ];

        try {
            $social->facebook = '';
            $social->messenger = '';
            $social->zalo = '#contact';
            $social->telegram = '';
            $social->wechat_id = 'webappbacninh';
            $social->wechat_qr = 'site/social/wechat/contact-qr.png';
            $social->whatsapp = 'https://wa.me/84986123168';
            $social->youtube = '';
            $social->save();

            $visible = $this->get('/')->assertOk();
            $visible->assertSee('floating-action--whatsapp', false);
            $visible->assertSee('https://wa.me/84986123168', false);
            $visible->assertSee('Mã QR WeChat', false);
            $visible->assertSee('/storage/site/social/wechat/contact-qr.png', false);
            $visible->assertSee('webappbacninh');
            $visible->assertDontSee('floating-action--zalo', false);

            $social->wechat_id = '';
            $social->wechat_qr = '';
            $social->whatsapp = '';
            $social->save();

            $hidden = $this->get('/')->assertOk();
            $hidden->assertDontSee('floating-action--whatsapp', false);
            $hidden->assertDontSee('Mã QR WeChat', false);
        } finally {
            foreach ($original as $field => $value) {
                $social->{$field} = $value;
            }

            $social->save();
        }
    }

    public function test_all_dynamic_pages_render(): void
    {
        foreach (Service::query()->active()->where('is_landing', true)->get() as $service) {
            $this->get($service->url)->assertOk();
        }
        foreach (Template::query()->active()->pluck('slug') as $slug) {
            $this->get('/kho-giao-dien/'.$slug)->assertOk();
        }
        foreach (Project::query()->active()->pluck('slug') as $slug) {
            $this->get('/du-an/'.$slug)->assertOk();
        }
        foreach (Post::query()->published()->pluck('slug') as $slug) {
            $this->get('/'.$slug)->assertOk();
        }
        foreach (Service::query()->active()->get() as $service) {
            $response = $this->get('/dich-vu/'.$service->slug);
            // A service sold by a landing page leads there; that page was opened above.
            $service->landingPage ? $response->assertRedirect($service->url) : $response->assertOk();
        }
        foreach (Page::query()->get() as $page) {
            $this->get($page->url)->assertOk();
        }

        $this->get(route('services.detail', 'website-doanh-nghiep'))
            ->assertSee('"@type":"Service"', false)
            ->assertSee('"@type":"FAQPage"', false);
    }

    public function test_home_page_names_the_website_for_search_engines(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('site/seo/chia-se.jpg', 'x');
        $settings = app(SeoSettings::class);
        $settings->default_og_image = 'site/seo/chia-se.jpg';
        $settings->save();
        app()->forgetInstance('site.settings');

        $response = $this->get('/')->assertOk()
            ->assertSee('property="og:image" content="'.asset('storage/site/seo/chia-se.jpg').'"', false);
        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $match);
        $graph = collect(json_decode($match[1], true)['@graph'])->keyBy('@type');

        $this->assertSame(site_config('name'), $graph['WebSite']['name']);
        $this->assertStringEndsWith('/', $graph['WebSite']['url']);
        $this->assertSame([Str::ascii(site_config('name'))], $graph['WebSite']['alternateName']);

        // One spelling of the home page address everywhere search engines read it.
        $home = url('/').'/';
        $response->assertSee('<link rel="canonical" href="'.$home.'">', false)
            ->assertSee('property="og:url" content="'.$home.'"', false);
        $this->assertSame($home, $graph['WebPage']['url']);
        $this->assertStringEndsWith('/', $graph['ProfessionalService']['url']);
        $this->get('/sitemap.xml')->assertSee('<loc>'.$home.'</loc>', false);
        $this->get('/lien-he')->assertSee('<link rel="canonical" href="'.url('/lien-he').'">', false);
        $this->assertFalse($graph->has('BreadcrumbList'));
        $this->assertSame(1, substr_count($response->getContent(), '<h1'));
    }

    public function test_service_cards_follow_the_services_in_the_admin(): void
    {
        $suffix = Str::lower(Str::random(10));
        $service = Service::create([
            'title' => 'Dịch vụ ERP '.$suffix, 'card_title' => 'Thẻ '.$suffix, 'slug' => 'erp-'.$suffix, 'icon' => 'code',
            'is_landing' => true, 'is_active' => true,
        ]);

        // The home page shows three fixed pillars; every active service has its card on the services page.
        $this->get('/')->assertOk()->assertDontSee('Thẻ '.$suffix);
        $this->get('/dich-vu')->assertOk()->assertSee('Thẻ '.$suffix)->assertSee('href="'.$service->url.'"', false);

        $service->update(['slug' => 'erp-moi-'.$suffix]);
        $this->get('/dich-vu')->assertSee('href="'.url('/dich-vu/erp-moi-'.$suffix).'"', false);

        $service->update(['is_active' => false]);
        $this->get('/dich-vu')->assertDontSee('Thẻ '.$suffix);
    }

    public function test_a_simple_service_without_a_category_sits_under_the_services_page(): void
    {
        $suffix = Str::lower(Str::random(10));
        $service = Service::create(['title' => 'Trang đơn '.$suffix, 'slug' => 'trang-don-'.$suffix, 'icon' => 'code', 'is_active' => true]);

        $this->get($service->url)->assertOk()->assertSee('<a href="'.route('services.overview').'">Dịch vụ</a>', false);
    }

    public function test_seo_titles_are_rendered_with_the_site_name(): void
    {
        $name = site_config('name');
        $service = Service::active()->where('is_landing', true)->firstOrFail();
        $service->update(['meta_title' => 'Tiêu đề riêng']);

        $this->get($service->url)->assertSee('<title>Tiêu đề riêng | '.$name.'</title>', false);

        Page::query()->where('key', 'home')->firstOrFail()->update(['meta_title' => 'Trang chủ kiểm thử']);
        $this->get('/')->assertSee('<title>Trang chủ kiểm thử | '.$name.'</title>', false);
    }

    public function test_unknown_dynamic_pages_return_404(): void
    {
        $this->get('/kho-giao-dien/khong-ton-tai')->assertNotFound();
        $this->get('/du-an/khong-ton-tai')->assertNotFound();
        $this->get('/bai-viet-khong-ton-tai')->assertNotFound();
    }

    public function test_navigation_connects_the_approved_pages(): void
    {
        $response = $this->get('/')->assertOk();
        foreach (['/dich-vu', '/kho-giao-dien', '/du-an', '/bang-gia', '/kien-thuc', '/lien-he', '/cong-cu'] as $path) {
            $response->assertSee('href="'.$path.'"', false);
        }
        $response->assertSee('aria-label="Mở danh sách dịch vụ"', false)
            ->assertDontSee('adminlte', false)
            ->assertDontSee('cdn.tailwindcss.com', false);
    }

    public function test_a_simple_service_is_served_under_dich_vu_and_holds_no_root_slug(): void
    {
        $suffix = Str::lower((string) Str::uuid());
        $service = Service::create([
            'title' => 'Dịch vụ kiểm thử '.$suffix,
            'slug' => 'dich-vu-kiem-thu-'.$suffix,
            'icon' => 'code',
            'description' => 'Dịch vụ không có landing chuyên biệt.',
            'content' => '<p>Nội dung dịch vụ kiểm thử.</p>',
            'is_active' => true,
        ]);

        $this->assertDatabaseMissing('slugs', ['key' => $service->slug, 'reference_type' => Service::class]);

        $this->get('/dich-vu/'.$service->slug)
            ->assertOk()
            ->assertSee($service->title)
            ->assertSee('Nội dung dịch vụ kiểm thử.', false);
        $this->get('/'.$service->slug)->assertNotFound();
    }

    public function test_known_service_landing_is_not_registered_as_a_root_slug(): void
    {
        $service = Service::firstOrCreate(
            ['slug' => 'website-doanh-nghiep'],
            [
                'title' => 'Website doanh nghiệp',
                'icon' => 'building-2',
                'description' => 'Landing page chuyên biệt.',
                'is_active' => true,
            ]
        );
        $service->save();

        $this->assertDatabaseMissing('slugs', [
            'key' => 'website-doanh-nghiep',
            'reference_type' => Service::class,
            'reference_id' => $service->id,
        ]);

        $this->get('/website-doanh-nghiep')
            ->assertNotFound();

        $this->get(route('services.detail', 'website-doanh-nghiep'))
            ->assertOk();
    }

    public function test_lead_form_stores_a_lead(): void
    {
        $this->postJson('/lien-he', [
            'name' => 'Khách kiểm thử',
            'phone' => '0986123168',
            'need' => 'Thiết kế website',
            'source' => '/kiem-thu',
        ])->assertCreated();

        $this->assertDatabaseHas('leads', ['phone' => '0986123168', 'status' => 'new']);
    }

    public function test_public_frontend_uses_content_from_the_admin_models(): void
    {
        $suffix = Str::lower((string) Str::uuid());

        $theme = Template::active()->firstOrFail();
        $theme->update(['name' => 'Giao diện quản trị '.$suffix]);
        $this->get('/kho-giao-dien')->assertOk()->assertSee($theme->name);

        $project = Project::query()->where('is_active', true)->firstOrFail();
        $project->update(['title' => 'Dự án quản trị '.$suffix]);
        $this->get('/du-an')->assertOk()->assertSee($project->title);

        $post = Post::published()->firstOrFail();
        $post->update(['title' => 'Bài viết quản trị '.$suffix]);
        $this->get('/kien-thuc')->assertOk()->assertSee($post->title);

        $care = Service::active()->where('slug', 'hosting-bao-tri-website')->firstOrFail();
        $care->update(['title' => 'Vận hành quản trị '.$suffix, 'card_title' => 'Tên ngắn '.$suffix]);
        $this->get('/dich-vu')->assertOk()->assertSee($care->card_title);
        $this->get('/dich-vu/'.$care->slug)->assertOk()->assertSee($care->title);

        $landing = Service::active()->firstOrFail();
        $landing->update(['title' => 'Dịch vụ quản trị '.$suffix]);
        $this->get('/dich-vu/'.$landing->slug)->assertOk()->assertSee($landing->title);
    }

    public function test_public_seo_endpoints_use_current_named_routes(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Sitemap: '.route('sitemap'), false);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<urlset', false)
            ->assertSee(route('articles.index'), false)
            ->assertSee(route('themes.index'), false)
            ->assertSee(route('services.detail', 'website-doanh-nghiep'), false)
            ->assertSee(route('services.detail', 'hosting-bao-tri-website'), false)
            ->assertDontSee('/templates', false);
    }
}
