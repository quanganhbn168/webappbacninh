<?php

namespace App\Models;

use App\Domain\Media\Actions\BuildResponsiveImage;
use App\Domain\Media\Actions\ResizeContentImages;
use App\Domain\Pricing\Comparison;
use App\Enums\LandingTemplate;
use App\Support\Words;
use App\Traits\HasCoverImage;
use App\Traits\HasFaqs;
use App\Traits\HasSlug;
use App\Traits\ShownInMenus;
use Awcodes\Curator\Models\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Service extends Model
{
    use HasCoverImage, HasFaqs;
    use HasFactory;
    use HasSlug;
    use ShownInMenus;

    /** slug => name in public/images/objects; any other service gets the browser window. */
    private const OBJECTS = [
        'website-ban-hang' => 'gio-hang',
        'landing-page' => 'loa',
        'thiet-ke-lai-website' => 'con-lan',
        'phan-mem' => 'banh-rang',
        'crm-booking' => 'lich',
        'seo-quang-cao' => 'kinh-lup',
        'thue-website-tron-goi' => 'chia-khoa',
        'hosting-bao-tri-website' => 'khien',
        'quan-tri-dang-bai-website' => 'but-giay',
        'seo-website' => 'kinh-lup',
        'noi-dung-facebook' => 'bong-thoai',
        'nang-cap-tich-hop-website' => 'manh-ghep',
        'do-luong-bao-cao-website' => 'bieu-do',
        'landing-page-bat-dong-san' => 'loa',
        'landing-page-o-to' => 'loa',
        'landing-page-ban-san-pham' => 'gio-hang',
        'hosting' => 'may-chu',
        'vps' => 'may-chu',
        'email-doanh-nghiep' => 'hop-thu',
        'chung-chi-ssl' => 'khien',
        'sao-luu-du-lieu' => 'hop-dung-cu',
    ];

    /** The service whose page lets the visitor look a domain up. */
    private const DOMAINS = 'ten-mien';

    /** The address of a service depends on its landing page, wherever services are listed. */
    protected $with = ['landingPage'];

    protected $fillable = [
        'title',
        'slug',
        'is_landing',
        'service_group_id',
        'template_category_id',
        'noindex',
        'comparison',
        'quote_terms',
        'menu_key',
        'eyebrow',
        'highlight',
        'icon',
        'description',
        'content',
        'image_id',
        'secondary_image_id',
        'timeline',
        'cta',
        'need_value',
        'audiences',
        'problems',
        'pages',
        'features',
        'scope',
        'deliverables',
        'process',
        'faqs',
        'meta_title',
        'meta_description',
        'order',
        'is_active',
        'card_title',
        'card_text',
    ];

    protected $attributes = [
        'is_landing' => false,
    ];

    protected $casts = [
        'is_landing' => 'boolean',
        'is_active' => 'boolean',
        'noindex' => 'boolean',
        'comparison' => 'array',
        'quote_terms' => 'array',
        'audiences' => 'array',
        'problems' => 'array',
        'pages' => 'array',
        'features' => 'array',
        'scope' => 'array',
        'deliverables' => 'array',
        'process' => 'array',
        'faqs' => 'array',
    ];

    protected static function booted(): void
    {
        // The plans stay in the price table: other services may use them.
        static::deleted(fn (self $service) => $service->pricingPlans()->detach());
        static::deleted(fn (self $service) => $service->projects()->detach());

        static::creating(function (self $service): void {
            // The groups table is not there yet when an earlier migration runs the seeder.
            if (blank($service->service_group_id) && Schema::hasTable('service_groups')) {
                $service->service_group_id = ServiceGroup::defaultIdFor('thiet-ke-website');
            }
        });
    }

    /** A page made to sell this service, edited under Landing page; it takes the place of the plain service page. */
    public function landingPage(): HasOne
    {
        return $this->hasOne(LandingPage::class)->where('is_active', true)->where('template', LandingTemplate::Offer)->oldest('id');
    }

    /** The industry whose designs this service shows. */
    public function industry(): BelongsTo
    {
        return $this->belongsTo(TemplateCategory::class, 'template_category_id');
    }

    /** The category this service sits under. */
    public function group(): BelongsTo
    {
        return $this->belongsTo(ServiceGroup::class, 'service_group_id');
    }

    /** The projects marked in the admin as examples of this service. */
    public function projects(): MorphToMany
    {
        return $this->morphToMany(Project::class, 'projectable');
    }

    /**
     * Projects for the service page: its own ones, else those of its category, else the featured ones.
     * The title never claims more than that.
     *
     * @return array{title: string, projects: Collection<int, Project>}
     */
    public function showcase(int $limit = 3): array
    {
        $own = $this->projects()->forCatalog()->take($limit)->get();
        if ($own->isNotEmpty()) {
            return ['title' => 'Dự án đã làm cho dịch vụ này', 'projects' => $own];
        }

        $ofCategory = $this->group ? Project::query()->forCatalog()->inServiceGroup($this->group)->take($limit)->get() : new Collection;
        if ($ofCategory->isNotEmpty()) {
            return ['title' => 'Dự án '.Words::inSentence($this->group->name).' đã triển khai', 'projects' => $ofCategory];
        }

        return ['title' => 'Dự án chúng tôi đã triển khai', 'projects' => Project::query()->forCatalog()->where('is_featured', true)->take($limit)->get()];
    }

    /**
     * What goes with this service: hosting, domain and the like for a website, else its neighbours.
     *
     * @return Collection<int, Service>
     */
    public function related(): Collection
    {
        $group = $this->group?->shows_themes ? ServiceGroup::query()->where('slug', ServiceGroup::HOSTING)->value('id') : $this->service_group_id;

        return self::query()->active()->ordered()->with('plans')->where('service_group_id', $group)->whereKeyNot($this->getKey())->get();
    }

    /**
     * @param  array<int, string>  $slugs
     * @return Collection<int, PricingPlan> the plans of these services, service by service
     */
    public static function plansOf(array $slugs): Collection
    {
        $services = self::query()->active()->whereIn('slug', $slugs)->with('plans.service')->get()
            ->sortBy(fn (self $service): int|false => array_search($service->slug, $slugs, true));

        return new Collection($services->flatMap(fn (self $service) => $service->plans)->unique('id')->values()->all());
    }

    /** The plans that belong to this service. */
    public function ownPlans(): HasMany
    {
        return $this->hasMany(PricingPlan::class);
    }

    /**
     * What the price page lists: a service with plans of its own, or none at all ("Liên hệ báo giá").
     * One that only borrows plans, such as a website for one trade, would repeat them.
     */
    public function scopePriced(Builder $query): Builder
    {
        return $query->where(fn (Builder $any) => $any
            ->whereHas('ownPlans', fn (Builder $plans) => $plans->where('is_active', true))
            ->orWhereDoesntHave('plans'));
    }

    /** The plans this service shows: its own and those it borrows from another service. */
    public function pricingPlans(): MorphToMany
    {
        return $this->morphToMany(PricingPlan::class, 'priceable');
    }

    /** The plans shown on the service page, in price table order; the first one gives "Giá từ". */
    public function plans(): MorphToMany
    {
        return $this->pricingPlans()->where('pricing_plans.is_active', true)
            ->orderBy('pricing_plans.order')->orderBy('pricing_plans.id');
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    public function secondaryImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'secondary_image_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('order')->orderBy('id');
    }

    /** Every service page is /dich-vu/{slug}, unless a landing page sells the service. */
    protected function url(): Attribute
    {
        return Attribute::get(fn (): string => $this->landingPage?->url() ?? route('services.detail', $this->slug));
    }

    /** The plans on that page; its top when there are none. */
    protected function priceUrl(): Attribute
    {
        return Attribute::get(fn (): string => $this->url.($this->plans->isEmpty() ? '' : ($this->landingPage ? '#gia' : '#bang-gia')));
    }

    /** The PDF with the plans and the terms; null until both are there. */
    protected function quoteUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => blank($this->quote_terms) || $this->plans->isEmpty() ? null : route('services.quote', $this->slug));
    }

    /** The short name in lists, menus and prices. */
    protected function name(): Attribute
    {
        return Attribute::get(fn (): string => $this->card_title ?: $this->need_label);
    }

    /** "Bảng giá website du lịch", but "Bảng giá SEO website". */
    protected function priceHeading(): Attribute
    {
        return Attribute::get(fn (): string => 'Bảng giá '.Words::inSentence($this->name));
    }

    /** One line under that name. */
    protected function cardLine(): Attribute
    {
        return Attribute::get(fn (): string => Str::limit((string) ($this->card_text ?: $this->description), 100, preserveWords: true));
    }

    /**
     * The comparison of the plans on the page, null when nothing compares.
     *
     * @return array{plans: \Illuminate\Support\Collection<int, PricingPlan>, rows: array<int, array{label: string, cells: array<int, string|true|null>}>}|null
     */
    public function comparisonTable(): ?array
    {
        return Comparison::table($this->comparison, $this->plans);
    }

    /** The price of the first plan, "Từ …" when there are more; null while the service has no plan. */
    protected function startingPrice(): Attribute
    {
        return Attribute::get(function (): ?string {
            $first = $this->plans->first();
            $from = $this->plans->count() > 1 && blank($first->price_prefix) && preg_match('/\d/', $first->price) ? 'Từ ' : '';

            return $first ? $from.$first->priceText() : null;
        });
    }

    protected function checksDomains(): Attribute
    {
        return Attribute::get(fn (): bool => $this->slug === self::DOMAINS);
    }

    /** Sanitized body of the page. */
    protected function bodyHtml(): Attribute
    {
        return Attribute::get(fn (): string => app(ResizeContentImages::class)->execute((string) str((string) $this->content)->sanitizeHtml()));
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): string => $this->image?->url ?? asset('images/hero-home.webp'));
    }

    /** The second picture of the page in sizes for its frame; null when none is chosen. */
    protected function secondaryCover(): Attribute
    {
        return Attribute::get(fn (): ?array => $this->secondaryImage
            ? app(BuildResponsiveImage::class)->execute($this->secondaryImage, [480, 800, 1200])
            : null)->shouldCache();
    }

    /** The object that stands for the service when the admin has chosen no picture (public/images/objects). */
    protected function objectName(): Attribute
    {
        return Attribute::get(fn (): string => self::OBJECTS[$this->slug] ?? 'cua-so');
    }

    protected function eyebrowLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->eyebrow ?: mb_strtoupper((string) $this->title));
    }

    protected function iconClass(): Attribute
    {
        return Attribute::get(fn (): string => $this->icon ?: 'layers');
    }

    protected function priceLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->starting_price ?: 'Liên hệ báo giá');
    }

    protected function timelineLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->timeline ?: 'Liên hệ để tư vấn');
    }

    protected function ctaLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->cta ?: 'Nhận tư vấn');
    }

    protected function needLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->need_value ?: (string) $this->title);
    }
}
