<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Website extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'url',
        'type',
        'platform',
        'sitemap_url',
        'robots_txt_url',
        'gsc_property_id',
        'ga4_property_id',
        'dataforseo_task_id',
        'default_language',
        'target_languages',
        'crawl_frequency',
        'crawl_enabled',
        'max_pages_to_crawl',
        'last_crawled_at',
        'next_crawl_at',
        'seo_health_score',
        'total_pages',
        'total_issues',
        'status',
        // Platform credentials
        'platform_credentials',
        'wp_rest_url',
        'wp_username',
        'wp_app_password',
        'wc_consumer_key',
        'wc_consumer_secret',
        'shopify_store_url',
        'shopify_access_token',
        // RAG Context
        'business_context',
        'brand_voice',
        'target_audience',
        'seo_goals',
        // Connection status
        'connection_verified',
        'last_connection_check',
        'connection_error',
        // Audit status
        'audit_status',
        'last_audit_started_at',
        'last_audit_completed_at',
        'total_pages_audited',
    ];

    protected $casts = [
        'target_languages' => 'array',
        'platform_credentials' => 'array',
        'crawl_enabled' => 'boolean',
        'max_pages_to_crawl' => 'integer',
        'last_crawled_at' => 'datetime',
        'next_crawl_at' => 'datetime',
        'seo_health_score' => 'integer',
        'total_pages' => 'integer',
        'total_issues' => 'integer',
        // Encrypt sensitive credentials
        'wp_app_password' => 'encrypted',
        'wc_consumer_key' => 'encrypted',
        'wc_consumer_secret' => 'encrypted',
        'shopify_access_token' => 'encrypted',
        // Connection status
        'connection_verified' => 'boolean',
        'last_connection_check' => 'datetime',
        // Audit status
        'last_audit_started_at' => 'datetime',
        'last_audit_completed_at' => 'datetime',
        'total_pages_audited' => 'integer',
    ];

    public function seoIssues(): HasMany
    {
        return $this->hasMany(SeoIssue::class);
    }

    public function seoRecommendations(): HasMany
    {
        return $this->hasMany(SeoRecommendation::class);
    }

    public function actionItems(): HasMany
    {
        return $this->hasMany(ActionItem::class);
    }
}
