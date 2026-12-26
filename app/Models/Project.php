<?php

namespace App\Models;

use App\Domain\Media\Actions\BuildResponsiveImage;
use App\Domain\Media\Actions\ResizeContentImages;
use App\Domain\Projects\Actions\GenerateProjectCode;
use App\Traits\HasCoverImage;
use App\Traits\HasCuratorGallery;
use Awcodes\Curator\Models\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Collection;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class Project extends Model
{
    use HasCoverImage;
    use HasCuratorGallery;
    use HasSlug;

    protected $fillable = [
        'project_category_id',
        'code',
        'title',
        'slug',
        'image_id',
        'gallery',
        'excerpt',
        'link',
        'year',
        'client',
        'duration',
        'cost',
        'challenge',
        'solution',
        'results',
        'deliverables',
        'meta_title',
        'meta_description',
        'is_featured',
        'is_active',
        'order',
    ];

    protected $casts = [
        'gallery' => 'array',
        'results' => 'array',
        'deliverables' => 'array',
        'year' => 'integer',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $project): void {
            if (blank($project->code)) {
                $project->code = app(GenerateProjectCode::class)->execute();
            }
        });
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('title')
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProjectCategory::class, 'project_category_id');
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    /** Industries are shared with the theme catalog. */
    public function industries(): BelongsToMany
    {
        return $this->belongsToMany(TemplateCategory::class, 'project_template_category')->orderBy('name');
    }

    public function technologies(): BelongsToMany
    {
        return $this->belongsToMany(Technology::class)->orderBy('order')->orderBy('name');
    }

    public function services(): MorphToMany
    {
        return $this->morphedByMany(Service::class, 'projectable')->orderBy('order');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForCatalog(Builder $query): Builder
    {
        return $query->active()->with(['category', 'image'])->orderByDesc('is_featured')->orderBy('order')->orderBy('id');
    }

    /** Marked for any service of this category. */
    public function scopeInServiceGroup(Builder $query, ServiceGroup $group): Builder
    {
        return $query->whereHas('services', fn (Builder $services) => $services->where('service_group_id', $group->id));
    }

    /**
     * Other active projects, same group first, then featured ones.
     *
     * @return Collection<int, self>
     */
    public function related(int $limit = 3): Collection
    {
        return self::query()->forCatalog()->whereKeyNot($this->getKey())->get()
            ->sortByDesc(fn (self $project): int => ($project->project_category_id === $this->project_category_id ? 2 : 0) + (int) $project->is_featured)
            ->take($limit)
            ->values();
    }

    protected function url(): Attribute
    {
        return Attribute::get(fn (): string => route('projects.show', $this->slug));
    }

    protected function challengeHtml(): Attribute
    {
        return Attribute::get(fn (): string => $this->richHtml($this->challenge));
    }

    protected function solutionHtml(): Attribute
    {
        return Attribute::get(fn (): string => $this->richHtml($this->solution));
    }

    /** Sanitized editor HTML; empty when the editor only holds blank paragraphs. */
    private function richHtml(?string $content): string
    {
        $html = app(ResizeContentImages::class)->execute((string) str($content ?? '')->sanitizeHtml());
        $text = html_entity_decode(strip_tags($html, ['img', 'hr', 'table']));

        return preg_replace('/[\s\x{00A0}]+/u', '', $text) === '' ? '' : $html;
    }

    /**
     * Detail page slides: the whole image for the main frame, a 3:2 crop for the thumbnail.
     *
     * @return array<int, array{src: string, srcset: string|null, thumb: string}>
     */
    protected function slides(): Attribute
    {
        return Attribute::get(function (): array {
            $images = app(BuildResponsiveImage::class);
            $media = $this->gallery_media->isNotEmpty() ? $this->gallery_media : collect([$this->image])->filter();

            if ($media->isEmpty()) {
                return [['src' => $this->image_url, 'srcset' => null, 'thumb' => $this->image_url]];
            }

            return $media->map(fn (Media $item): array => $images->execute($item, [640, 960, 1280, 1920])
                + ['thumb' => $images->execute($item, [240], 3 / 2)['src']])->all();
        })->shouldCache();
    }

    protected function categorySlug(): Attribute
    {
        return Attribute::get(fn (): string => $this->category?->slug ?? 'du-an');
    }

    protected function categoryLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->category?->name ?? 'Dự án');
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): string => $this->image?->url ?? asset('images/covers/cua-so.webp'));
    }
}
