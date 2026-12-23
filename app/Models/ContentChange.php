<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One round of changes to the site's content, with the values before and after.
 * Written only by App\Domain\SiteContent\Actions; applied_at is empty until the owner agreed.
 *
 * @property array<int, array{type: string, key: string, title: string, before: array<string, mixed>, after: array<string, mixed>, added?: true}> $changes
 */
class ContentChange extends Model
{
    /** How long a shown change may wait for the owner's answer. */
    public const WAITS_HOURS = 24;

    protected $fillable = ['review_code', 'agent', 'changes', 'applied_at'];

    protected $casts = [
        'changes' => 'array',
        'applied_at' => 'datetime',
    ];

    public function scopeApplied(Builder $query): Builder
    {
        return $query->whereNotNull('applied_at')->latest('applied_at')->latest('id');
    }

    public function scopeForgotten(Builder $query): Builder
    {
        return $query->whereNull('applied_at')->where('created_at', '<', now()->subHours(self::WAITS_HOURS));
    }
}
