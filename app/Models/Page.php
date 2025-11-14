<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Page extends Model
{
    protected $fillable = [
        'website_id',
        'url',
        'title',
        'meta_description',
        'h1',
        'word_count',
        'language',
        'page_type',
        'last_crawled_at',
        'last_modified_at',
        'status_code',
        'seo_score',
        'content_hash',
    ];

    protected $casts = [
        'last_crawled_at' => 'datetime',
        'last_modified_at' => 'datetime',
        'word_count' => 'integer',
        'status_code' => 'integer',
        'seo_score' => 'integer',
    ];

    // Relationships
    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    public function content(): HasOne
    {
        return $this->hasOne(PageContent::class);
    }

    public function seoIssues(): HasMany
    {
        return $this->hasMany(SeoIssue::class);
    }
}
