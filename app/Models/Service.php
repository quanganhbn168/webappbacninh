<?php

namespace App\Models;

use App\Enums\ServiceSection;
use App\Traits\HasCoverImage;
use App\Traits\HasFaqs;
use App\Traits\HasServiceContent;
use App\Traits\HasSlug;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasCoverImage, HasFaqs;
    use HasFactory;
    use HasServiceContent;
    use HasSlug;

    protected $fillable = [
        'title',
        'slug',
        'is_landing',
        'section',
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
        'section' => 'website',
    ];

    protected $casts = [
        'is_landing' => 'boolean',
        'section' => ServiceSection::class,
        'is_active' => 'boolean',
        'audiences' => 'array',
        'problems' => 'array',
        'pages' => 'array',
        'features' => 'array',
        'faqs' => 'array',
    ];

    /** Every service page is /dich-vu/{slug}, landing or simple. */
    protected function url(): Attribute
    {
        return Attribute::get(fn (): string => route('services.detail', $this->slug));
    }

    protected function timelineLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->timeline ?: 'Liên hệ để tư vấn');
    }
}
