<?php

namespace App\Models;

use App\Domain\Media\Actions\BuildResponsiveImage;
use App\Traits\HasCoverImage;
use App\Traits\HasFaqs;
use App\Traits\HasSlug;
use Awcodes\Curator\Models\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Facades\Schema;

class Service extends Model
{
    use HasCoverImage, HasFaqs;
    use HasFactory;
    use HasSlug;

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
    ];

    protected $fillable = [
        'title',
        'slug',
        'is_landing',
        'service_group_id',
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

    /** The heading of the services page this service sits under. */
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
     * Projects for the service page: its own ones, or the featured ones while none is marked.
     *
     * @return array{linked: bool, projects: Collection<int, Project>}
     */
    public function showcase(int $limit = 3): array
    {
        $own = $this->projects()->forCatalog()->take($limit)->get();

        return $own->isNotEmpty()
            ? ['linked' => true, 'projects' => $own]
            : ['linked' => false, 'projects' => Project::query()->forCatalog()->where('is_featured', true)->take($limit)->get()];
    }

    /** The plans of the price table this service picked. */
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

    /** Every service page is /dich-vu/{slug}, landing or simple. */
    protected function url(): Attribute
    {
        return Attribute::get(fn (): string => route('services.detail', $this->slug));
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
        return Attribute::get(fn (): string => $this->plans->first()?->priceText() ?: 'Liên hệ để tư vấn');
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
