<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\HasMetaTag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class Page extends Model
{
    use HasMetaTag;

    public const TYPE_PAGE = 'page';

    public const TYPE_POLICY = 'policy';

    public const FOOTER_GROUP_QUICK_LINKS = 'quick_links';

    public const FOOTER_GROUP_SUPPORT_POLICY = 'support_policy';

    protected $fillable = [
        'title',
        'slug',
        'content',
        'excerpt',
        'type',
        'footer_group',
        'show_in_footer',
        'is_system',
        'sort_order',
        'status',
        'published_at',
    ];

    protected $casts = [
        'status' => 'boolean',
        'show_in_footer' => 'boolean',
        'is_system' => 'boolean',
        'sort_order' => 'integer',
        'published_at' => 'datetime',
    ];

    protected $appends = ['seo'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', true);
    }

    public function scopeForFooter(Builder $query): Builder
    {
        return $query
            ->published()
            ->where('show_in_footer', true)
            ->orderBy('sort_order')
            ->orderBy('title');
    }

    public function getMetaDescription(): ?string
    {
        return $this->meta?->meta_description ?? $this->excerpt ?? null;
    }

    public function getSeoCanonicalUrl(): string
    {
        return url('/'.ltrim($this->slug, '/'));
    }

    /**
     * Normalized lightweight array for footer / navigation lists.
     *
     * @return array<string, mixed>
     */
    public function toSummaryArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => ltrim($this->slug, '/'),
            'type' => $this->type,
            'footer_group' => $this->footer_group,
            'sort_order' => $this->sort_order,
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Full payload for rendering a single CMS page or policy.
     *
     * @return array<string, mixed>
     */
    public function toDetailArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => ltrim($this->slug, '/'),
            'type' => $this->type,
            'excerpt' => $this->excerpt,
            'content' => $this->content,
            'footer_group' => $this->footer_group,
            'is_system' => $this->is_system,
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'seo' => $this->seo,
        ];
    }
}
