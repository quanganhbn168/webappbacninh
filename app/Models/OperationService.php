<?php

namespace App\Models;

use App\Traits\HasCoverImage;
use App\Traits\HasFaqs;
use App\Traits\HasServiceContent;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class OperationService extends Model
{
    use HasCoverImage, HasFaqs;
    use HasServiceContent;

    protected $fillable = [
        'title',
        'slug',
        'service_group_id',
        'menu_key',
        'eyebrow',
        'highlight',
        'icon',
        'description',
        'image_id',
        'secondary_image_id',
        'cadence',
        'cta',
        'need_value',
        'audiences',
        'scope',
        'deliverables',
        'process',
        'faqs',
        'meta_title',
        'meta_description',
        'order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'audiences' => 'array',
        'scope' => 'array',
        'deliverables' => 'array',
        'process' => 'array',
        'faqs' => 'array',
    ];

    public function defaultGroupSlug(): string
    {
        return 'van-hanh-ha-tang';
    }

    protected function url(): Attribute
    {
        return Attribute::get(fn (): string => route('services.detail', $this->slug));
    }

    protected function cadenceLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->cadence ?: 'Theo gói hoặc theo tháng');
    }
}
