# SearchPal - Complete Database Schema

## Overview

SearchPal uses a multi-tenant architecture with separate databases for central management and tenant-specific data. This document provides the complete database schema with relationships, indexes, and implementation details.

---

## Database Architecture

### **Two-Database Approach**

```
┌─────────────────────────────────────────┐
│   Central Database                      │
│   (searchpal_central)                   │
│                                         │
│   - User Management                     │
│   - Tenant Management                   │
│   - Subscriptions & Billing             │
│   - Domains                             │
│   - System Configuration                │
└─────────────────────────────────────────┘
                    │
                    │ tenant_id
                    ▼
┌─────────────────────────────────────────┐
│   Tenant Databases                      │
│   (searchpal_tenant_{id})              │
│                                         │
│   - Websites                            │
│   - Pages & Content                     │
│   - Audits & Issues                     │
│   - Keywords & Rankings                 │
│   - Integrations                        │
│   - Reports                             │
└─────────────────────────────────────────┘
```

---

## Central Database Schema

### 1. Users Table

```sql
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    email_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL,
    locale VARCHAR(10) DEFAULT 'en',
    timezone VARCHAR(50) DEFAULT 'UTC',
    avatar_url VARCHAR(500) NULL,
    two_factor_secret TEXT NULL,
    two_factor_recovery_codes TEXT NULL,
    two_factor_confirmed_at TIMESTAMP NULL,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_email (email),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 2. Tenants Table

```sql
CREATE TABLE tenants (
    id VARCHAR(36) PRIMARY KEY, -- UUID
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    plan VARCHAR(50) DEFAULT 'trial',
    stripe_id VARCHAR(255) NULL,
    pm_type VARCHAR(50) NULL,
    pm_last_four VARCHAR(4) NULL,
    trial_ends_at TIMESTAMP NULL,
    subscription_status VARCHAR(50) DEFAULT 'trialing',
    subscription_ends_at TIMESTAMP NULL,
    white_label_enabled BOOLEAN DEFAULT FALSE,
    custom_domain VARCHAR(255) NULL,
    branding JSON NULL COMMENT 'Logo, colors, etc.',
    settings JSON NULL COMMENT 'Preferences, limits, etc.',
    data JSON NULL COMMENT 'Additional tenant data',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,

    INDEX idx_slug (slug),
    INDEX idx_plan (plan),
    INDEX idx_stripe_id (stripe_id),
    INDEX idx_subscription_status (subscription_status),
    INDEX idx_custom_domain (custom_domain),
    INDEX idx_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Branding JSON structure example:
-- {
--   "logo": "https://cdn.example.com/logo.png",
--   "primary_color": "#3B82F6",
--   "secondary_color": "#8B5CF6",
--   "font_family": "Inter"
-- }

-- Settings JSON structure example:
-- {
--   "language": "en",
--   "timezone": "UTC",
--   "api_budget_limit": 100,
--   "api_paused": false,
--   "email_notifications": true,
--   "weekly_reports": true
-- }
```

### 3. Domains Table

```sql
CREATE TABLE domains (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    domain VARCHAR(255) UNIQUE NOT NULL,
    tenant_id VARCHAR(36) NOT NULL,
    is_primary BOOLEAN DEFAULT FALSE,
    ssl_enabled BOOLEAN DEFAULT TRUE,
    ssl_verified_at TIMESTAMP NULL,
    dns_verified_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    INDEX idx_domain (domain),
    INDEX idx_tenant_id (tenant_id),
    INDEX idx_is_primary (is_primary)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 4. Tenant Users Pivot Table

```sql
CREATE TABLE tenant_users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id VARCHAR(36) NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    role VARCHAR(50) DEFAULT 'member',
    permissions JSON NULL,
    invited_by BIGINT UNSIGNED NULL,
    invited_at TIMESTAMP NULL,
    joined_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (invited_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_tenant_user (tenant_id, user_id),
    INDEX idx_user_id (user_id),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Roles: owner, admin, editor, viewer
```

### 5. Subscriptions Table (Cashier)

```sql
CREATE TABLE subscriptions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id VARCHAR(36) NOT NULL,
    type VARCHAR(255) NOT NULL, -- default, addon, etc.
    stripe_id VARCHAR(255) UNIQUE NOT NULL,
    stripe_status VARCHAR(255) NOT NULL,
    stripe_price VARCHAR(255) NULL,
    quantity INT NULL,
    trial_ends_at TIMESTAMP NULL,
    ends_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    INDEX idx_tenant_id (tenant_id),
    INDEX idx_stripe_id (stripe_id),
    INDEX idx_stripe_status (stripe_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 6. Subscription Items Table (Cashier)

```sql
CREATE TABLE subscription_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    subscription_id BIGINT UNSIGNED NOT NULL,
    stripe_id VARCHAR(255) UNIQUE NOT NULL,
    stripe_product VARCHAR(255) NOT NULL,
    stripe_price VARCHAR(255) NOT NULL,
    quantity INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE CASCADE,
    UNIQUE KEY unique_subscription_stripe (subscription_id, stripe_price)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 7. API Usage Logs Table

```sql
CREATE TABLE api_usage_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id VARCHAR(36) NULL,
    service VARCHAR(50) NOT NULL COMMENT 'dataforseo, openai, etc.',
    endpoint VARCHAR(255) NOT NULL,
    cost DECIMAL(10, 4) DEFAULT 0,
    request_data JSON NULL,
    response_data JSON NULL,
    status VARCHAR(50) DEFAULT 'completed',
    error_message TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE SET NULL,
    INDEX idx_tenant_id (tenant_id),
    INDEX idx_service (service),
    INDEX idx_created_at (created_at),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## Tenant Database Schema

Each tenant gets a separate database with the following tables:

### 1. Websites Table

```sql
CREATE TABLE websites (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL,
    url VARCHAR(500) NOT NULL,
    type ENUM('content', 'ecommerce') NOT NULL,
    sitemap_url VARCHAR(500) NULL,
    robots_txt_url VARCHAR(500) NULL,

    -- Integrations
    gsc_property_id VARCHAR(255) NULL,
    ga4_property_id VARCHAR(255) NULL,
    dataforseo_task_id VARCHAR(255) NULL,

    -- Language settings
    default_language VARCHAR(10) DEFAULT 'en',
    target_languages JSON NULL,

    -- Crawl settings
    crawl_frequency VARCHAR(20) DEFAULT 'daily',
    crawl_enabled BOOLEAN DEFAULT TRUE,
    max_pages_to_crawl INT DEFAULT 500,
    last_crawled_at TIMESTAMP NULL,
    next_crawl_at TIMESTAMP NULL,

    -- Metrics
    seo_health_score INT DEFAULT 0,
    total_pages INT DEFAULT 0,
    total_issues INT DEFAULT 0,

    -- Status
    status ENUM('active', 'paused', 'archived') DEFAULT 'active',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,

    INDEX idx_slug (slug),
    INDEX idx_url (url),
    INDEX idx_type (type),
    INDEX idx_status (status),
    INDEX idx_last_crawled_at (last_crawled_at),
    INDEX idx_seo_health_score (seo_health_score),
    INDEX idx_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 2. Pages Table

```sql
CREATE TABLE pages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    website_id BIGINT UNSIGNED NOT NULL,

    -- URL and identification
    url VARCHAR(1000) NOT NULL,
    url_hash VARCHAR(64) NOT NULL COMMENT 'MD5 hash for faster lookups',
    path VARCHAR(500) NULL,

    -- Basic SEO
    title VARCHAR(500) NULL,
    meta_description TEXT NULL,
    h1 VARCHAR(500) NULL,
    canonical_url VARCHAR(1000) NULL,

    -- Content
    word_count INT DEFAULT 0,
    content_hash VARCHAR(64) NULL COMMENT 'To detect changes',
    language VARCHAR(10) NULL,

    -- Classification
    page_type VARCHAR(50) DEFAULT 'other' COMMENT 'homepage, product, category, blog, etc.',

    -- HTTP
    status_code INT NULL,
    redirect_to VARCHAR(1000) NULL,

    -- Timestamps
    last_crawled_at TIMESTAMP NULL,
    last_modified_at TIMESTAMP NULL,
    content_changed_at TIMESTAMP NULL,

    -- Metrics
    seo_score INT DEFAULT 0,
    performance_score INT DEFAULT 0,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,

    FOREIGN KEY (website_id) REFERENCES websites(id) ON DELETE CASCADE,
    UNIQUE KEY unique_website_url_hash (website_id, url_hash),
    INDEX idx_url (url(191)),
    INDEX idx_url_hash (url_hash),
    INDEX idx_page_type (page_type),
    INDEX idx_status_code (status_code),
    INDEX idx_seo_score (seo_score),
    INDEX idx_last_crawled_at (last_crawled_at),
    INDEX idx_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 3. Page Content Table

```sql
CREATE TABLE page_content (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    page_id BIGINT UNSIGNED NOT NULL,

    -- Content
    raw_html LONGTEXT NULL,
    extracted_text LONGTEXT NULL,

    -- Structured data
    headings JSON NULL COMMENT 'H1-H6 tags',
    images JSON NULL COMMENT 'Image URLs, alt text, sizes',
    links JSON NULL COMMENT 'Internal/external links',
    schema_markup JSON NULL COMMENT 'Structured data',
    meta_tags JSON NULL COMMENT 'All meta tags',

    -- OpenGraph & Twitter
    og_data JSON NULL,
    twitter_data JSON NULL,

    -- Performance
    load_time_ms INT NULL,
    page_size_kb INT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE,
    UNIQUE KEY unique_page_content (page_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Headings JSON example:
-- {
--   "h1": ["Main Heading"],
--   "h2": ["Subheading 1", "Subheading 2"],
--   "h3": ["Section 1", "Section 2"]
-- }

-- Images JSON example:
-- [
--   {
--     "src": "https://example.com/image.jpg",
--     "alt": "Image description",
--     "width": 1920,
--     "height": 1080,
--     "has_alt": true
--   }
-- ]
```

### 4. Audits Table

```sql
CREATE TABLE audits (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    website_id BIGINT UNSIGNED NOT NULL,
    page_id BIGINT UNSIGNED NULL COMMENT 'NULL for site-wide audits',

    -- Audit details
    type ENUM('technical', 'content', 'performance', 'schema', 'full') NOT NULL,
    status ENUM('pending', 'processing', 'completed', 'failed') DEFAULT 'pending',

    -- Results
    score INT NULL,
    issues_found INT DEFAULT 0,
    warnings_found INT DEFAULT 0,
    opportunities_found INT DEFAULT 0,

    -- Timestamps
    started_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,

    -- Metadata
    audit_data JSON NULL COMMENT 'Full audit results',
    error_message TEXT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (website_id) REFERENCES websites(id) ON DELETE CASCADE,
    FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE,
    INDEX idx_website_id (website_id),
    INDEX idx_page_id (page_id),
    INDEX idx_type (type),
    INDEX idx_status (status),
    INDEX idx_completed_at (completed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 5. Audit Issues Table

```sql
CREATE TABLE audit_issues (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    audit_id BIGINT UNSIGNED NOT NULL,
    page_id BIGINT UNSIGNED NULL,

    -- Issue classification
    severity ENUM('critical', 'warning', 'info') NOT NULL,
    category VARCHAR(50) NOT NULL COMMENT 'meta, content, technical, schema, links, performance',
    issue_type VARCHAR(100) NOT NULL COMMENT 'missing_title, broken_link, etc.',

    -- Details
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    recommendation TEXT NOT NULL,

    -- Technical details
    element_selector VARCHAR(500) NULL,
    current_value TEXT NULL,
    suggested_value TEXT NULL,

    -- Status
    is_resolved BOOLEAN DEFAULT FALSE,
    resolved_at TIMESTAMP NULL,
    resolved_by VARCHAR(255) NULL,

    -- AI-generated
    ai_analysis TEXT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (audit_id) REFERENCES audits(id) ON DELETE CASCADE,
    FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE,
    INDEX idx_audit_id (audit_id),
    INDEX idx_page_id (page_id),
    INDEX idx_severity (severity),
    INDEX idx_category (category),
    INDEX idx_issue_type (issue_type),
    INDEX idx_is_resolved (is_resolved)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 6. Action Items Table

```sql
CREATE TABLE action_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    website_id BIGINT UNSIGNED NOT NULL,
    page_id BIGINT UNSIGNED NULL,
    issue_id BIGINT UNSIGNED NULL,

    -- Action details
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(50) NOT NULL COMMENT 'content, technical, schema, links',

    -- Priority and status
    priority ENUM('high', 'medium', 'low') DEFAULT 'medium',
    status ENUM('pending', 'in_progress', 'completed', 'dismissed') DEFAULT 'pending',

    -- Assignment
    assigned_to VARCHAR(255) NULL,

    -- Implementation details
    implementation_notes TEXT NULL,
    before_value TEXT NULL,
    after_value TEXT NULL,

    -- Dates
    due_date DATE NULL,
    completed_at TIMESTAMP NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (website_id) REFERENCES websites(id) ON DELETE CASCADE,
    FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE SET NULL,
    FOREIGN KEY (issue_id) REFERENCES audit_issues(id) ON DELETE SET NULL,
    INDEX idx_website_id (website_id),
    INDEX idx_page_id (page_id),
    INDEX idx_issue_id (issue_id),
    INDEX idx_priority (priority),
    INDEX idx_status (status),
    INDEX idx_due_date (due_date),
    INDEX idx_assigned_to (assigned_to)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 7. Keywords Table

```sql
CREATE TABLE keywords (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    website_id BIGINT UNSIGNED NOT NULL,

    -- Keyword data
    keyword VARCHAR(255) NOT NULL,
    language VARCHAR(10) DEFAULT 'en',
    location VARCHAR(100) DEFAULT 'United States',

    -- Metrics
    search_volume INT DEFAULT 0,
    difficulty INT NULL,
    cpc DECIMAL(10, 2) NULL,
    competition DECIMAL(3, 2) NULL COMMENT '0.00 to 1.00',

    -- Opportunity
    opportunity_score DECIMAL(10, 2) DEFAULT 0,

    -- Target page
    target_page_id BIGINT UNSIGNED NULL,

    -- Tracking
    track_ranking BOOLEAN DEFAULT FALSE,

    -- Metadata
    keyword_data JSON NULL COMMENT 'Additional data from DataForSEO',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (website_id) REFERENCES websites(id) ON DELETE CASCADE,
    FOREIGN KEY (target_page_id) REFERENCES pages(id) ON DELETE SET NULL,
    UNIQUE KEY unique_website_keyword_language (website_id, keyword, language),
    INDEX idx_keyword (keyword),
    INDEX idx_search_volume (search_volume),
    INDEX idx_opportunity_score (opportunity_score),
    INDEX idx_track_ranking (track_ranking)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 8. Keyword Rankings Table

```sql
CREATE TABLE keyword_rankings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    keyword_id BIGINT UNSIGNED NOT NULL,

    -- Ranking data
    position INT NULL,
    url VARCHAR(1000) NULL,

    -- Context
    search_engine VARCHAR(50) DEFAULT 'google',
    location VARCHAR(100) DEFAULT 'United States',
    device ENUM('desktop', 'mobile', 'tablet') DEFAULT 'desktop',

    -- SERP features
    has_featured_snippet BOOLEAN DEFAULT FALSE,
    has_local_pack BOOLEAN DEFAULT FALSE,
    serp_features JSON NULL,

    -- Timestamp
    checked_at TIMESTAMP NOT NULL,

    FOREIGN KEY (keyword_id) REFERENCES keywords(id) ON DELETE CASCADE,
    INDEX idx_keyword_id (keyword_id),
    INDEX idx_checked_at (checked_at),
    INDEX idx_position (position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 9. Integrations Table

```sql
CREATE TABLE integrations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    website_id BIGINT UNSIGNED NOT NULL,

    -- Service details
    service VARCHAR(50) NOT NULL COMMENT 'gsc, ga4, dataforseo',
    credentials TEXT NULL COMMENT 'Encrypted credentials',

    -- Status
    status ENUM('active', 'inactive', 'error') DEFAULT 'inactive',
    last_sync_at TIMESTAMP NULL,
    next_sync_at TIMESTAMP NULL,

    -- Error tracking
    error_count INT DEFAULT 0,
    last_error TEXT NULL,

    -- Metadata
    settings JSON NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (website_id) REFERENCES websites(id) ON DELETE CASCADE,
    UNIQUE KEY unique_website_service (website_id, service),
    INDEX idx_service (service),
    INDEX idx_status (status),
    INDEX idx_next_sync_at (next_sync_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 10. Sync Logs Table

```sql
CREATE TABLE sync_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    integration_id BIGINT UNSIGNED NOT NULL,

    -- Sync details
    type ENUM('import', 'export') DEFAULT 'import',
    status ENUM('pending', 'processing', 'success', 'failed') DEFAULT 'pending',

    -- Metrics
    records_processed INT DEFAULT 0,
    records_created INT DEFAULT 0,
    records_updated INT DEFAULT 0,
    records_failed INT DEFAULT 0,

    -- Error tracking
    error_message TEXT NULL,
    error_details JSON NULL,

    -- Timestamps
    started_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (integration_id) REFERENCES integrations(id) ON DELETE CASCADE,
    INDEX idx_integration_id (integration_id),
    INDEX idx_status (status),
    INDEX idx_started_at (started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 11. Content Suggestions Table

```sql
CREATE TABLE content_suggestions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    website_id BIGINT UNSIGNED NOT NULL,

    -- Suggestion details
    type ENUM('new_page', 'topic_cluster', 'content_update', 'content_expansion') NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,

    -- Keywords
    target_keywords JSON NULL,

    -- AI-generated
    ai_outline TEXT NULL,
    ai_brief TEXT NULL,
    suggested_word_count INT NULL,

    -- Scoring
    priority_score DECIMAL(10, 2) DEFAULT 0,
    estimated_traffic INT NULL,

    -- Status
    status ENUM('pending', 'accepted', 'rejected', 'published') DEFAULT 'pending',

    -- Implementation
    published_url VARCHAR(1000) NULL,
    published_at TIMESTAMP NULL,

    suggested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (website_id) REFERENCES websites(id) ON DELETE CASCADE,
    INDEX idx_website_id (website_id),
    INDEX idx_type (type),
    INDEX idx_status (status),
    INDEX idx_priority_score (priority_score)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 12. Reports Table

```sql
CREATE TABLE reports (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    website_id BIGINT UNSIGNED NOT NULL,

    -- Report details
    type VARCHAR(50) NOT NULL COMMENT 'weekly, monthly, custom, audit, etc.',
    title VARCHAR(255) NOT NULL,

    -- Period
    period_start DATE NOT NULL,
    period_end DATE NOT NULL,

    -- Report data
    data JSON NOT NULL,
    summary TEXT NULL,

    -- File
    file_path VARCHAR(500) NULL COMMENT 'PDF file path',
    file_size INT NULL,

    -- Timestamps
    generated_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (website_id) REFERENCES websites(id) ON DELETE CASCADE,
    INDEX idx_website_id (website_id),
    INDEX idx_type (type),
    INDEX idx_period_start (period_start),
    INDEX idx_generated_at (generated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 13. Backlinks Table

```sql
CREATE TABLE backlinks (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    website_id BIGINT UNSIGNED NOT NULL,
    page_id BIGINT UNSIGNED NULL,

    -- Link details
    url_from VARCHAR(1000) NOT NULL,
    url_to VARCHAR(1000) NOT NULL,
    domain_from VARCHAR(255) NOT NULL,

    -- Link attributes
    anchor_text VARCHAR(500) NULL,
    is_dofollow BOOLEAN DEFAULT TRUE,
    is_image BOOLEAN DEFAULT FALSE,

    -- Metrics
    domain_rank INT NULL,
    page_rank INT NULL,

    -- Status
    is_active BOOLEAN DEFAULT TRUE,
    is_lost BOOLEAN DEFAULT FALSE,

    -- Timestamps
    first_seen TIMESTAMP NULL,
    last_seen TIMESTAMP NULL,
    lost_at TIMESTAMP NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (website_id) REFERENCES websites(id) ON DELETE CASCADE,
    FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE SET NULL,
    INDEX idx_website_id (website_id),
    INDEX idx_page_id (page_id),
    INDEX idx_domain_from (domain_from),
    INDEX idx_is_active (is_active),
    INDEX idx_is_lost (is_lost)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 14. Activity Logs Table

```sql
CREATE TABLE activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    -- Actor
    user_email VARCHAR(255) NOT NULL,
    user_name VARCHAR(255) NULL,

    -- Subject
    subject_type VARCHAR(255) NULL,
    subject_id BIGINT UNSIGNED NULL,

    -- Event
    event VARCHAR(255) NOT NULL,
    description TEXT NULL,

    -- Properties
    properties JSON NULL,

    -- Context
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_user_email (user_email),
    INDEX idx_subject (subject_type, subject_id),
    INDEX idx_event (event),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## Relationships Diagram

```
CENTRAL DATABASE:
users ──┬─> tenant_users <─┬── tenants ──> domains
        │                   │
        │                   └── subscriptions ──> subscription_items
        │
        └── api_usage_logs

TENANT DATABASE:
websites ──┬──> pages ──┬──> page_content
           │            │
           │            ├──> audit_issues <── audits
           │            │
           │            └──> backlinks
           │
           ├──> keywords ──> keyword_rankings
           │
           ├──> action_items
           │
           ├──> content_suggestions
           │
           ├──> integrations ──> sync_logs
           │
           ├──> reports
           │
           └──> activity_logs
```

---

## Indexes Strategy

### High-Priority Indexes

1. **Foreign Keys:** All foreign keys have indexes
2. **Search Fields:** email, keyword, url (with length limit)
3. **Filter Fields:** status, type, severity, priority
4. **Date Fields:** created_at, last_crawled_at, checked_at
5. **Composite Indexes:** (website_id, url_hash), (tenant_id, user_id)

### Performance Optimization

```sql
-- Full-text search on pages
ALTER TABLE pages ADD FULLTEXT INDEX ft_title (title);
ALTER TABLE pages ADD FULLTEXT INDEX ft_meta_description (meta_description);

-- Composite indexes for common queries
CREATE INDEX idx_website_status_score ON websites(status, seo_health_score);
CREATE INDEX idx_page_type_score ON pages(page_type, seo_score);
CREATE INDEX idx_issue_severity_resolved ON audit_issues(severity, is_resolved);
CREATE INDEX idx_action_status_priority ON action_items(status, priority);
```

---

## Database Migrations Order

1. Central database migrations (users, tenants, domains)
2. Tenant database migrations (run for each tenant)
3. Pivot tables and relationships
4. Indexes and constraints
5. Full-text indexes
6. JSON column validations

---

## Summary

This schema provides:
- ✅ **Complete multi-tenancy** support
- ✅ **Scalable architecture** for growth
- ✅ **Comprehensive SEO data** storage
- ✅ **Efficient querying** with proper indexes
- ✅ **Audit trail** with activity logs
- ✅ **Flexible JSON** storage for dynamic data
- ✅ **Performance optimized** for real-world usage

Total tables:
- **Central Database:** 7 tables
- **Tenant Database:** 14 tables
- **Total:** 21 tables
