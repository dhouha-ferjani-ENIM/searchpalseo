# Audit System & RAG Context - Complete Implementation

**Date:** October 8, 2025
**Status:** ✅ Fully Implemented & Ready for Testing

---

## 🎯 Overview

I've built a comprehensive website audit system with the following capabilities:

1. **Platform Connection Validation** - Test API credentials when adding a website
2. **RAG Context Fields** - Capture business context for AI-powered recommendations
3. **Automatic Website Auditing** - Triggered when a website is created
4. **Multi-Platform Support** - WordPress, WooCommerce, and Shopify integration
5. **Fallback Web Crawler** - Works even without API credentials
6. **Real-time Status Tracking** - See audit progress in the UI

---

## 📋 What Was Built

### 1. Platform Connection Validator

**File:** `app/Services/Platform/PlatformConnectionValidator.php`

**What It Does:**
- Tests WordPress REST API credentials
- Tests WooCommerce API credentials
- Tests Shopify Admin API credentials
- Returns detailed validation results with error messages

**When It Runs:**
- Automatically when you create a new website
- Validates credentials before queuing the audit

**Example Result:**
```php
[
    'success' => true,
    'message' => 'Successfully connected to WordPress',
    'data' => [
        'user_name' => 'Admin',
        'user_email' => 'admin@example.com',
    ]
]
```

---

### 2. RAG Context Fields

**What They Are:**
Business context fields that help AI generate personalized SEO recommendations:

1. **Business Description** - What your company does, products/services, industry
2. **Brand Voice & Tone** - How your content should sound
3. **Target Audience** - Who you're trying to reach
4. **SEO Goals & Priorities** - Specific objectives (traffic, rankings, conversions)

**Where They Appear:**
- In the website creation/edit form
- Collapsible "Business Context (RAG)" section
- Starts collapsed so it doesn't clutter the form

**How AI Will Use This:**
When generating recommendations, the AI will:
- Tailor content suggestions to your brand voice
- Focus on keywords relevant to your target audience
- Prioritize fixes based on your stated goals
- Generate content that matches your industry

**Example:**
```
Business Context: "We sell eco-friendly yoga mats and sustainable fitness equipment to environmentally conscious millennials."

Brand Voice: "Friendly, inspirational, wellness-focused. We avoid corporate jargon."

Target Audience: "Yoga practitioners aged 25-40, interested in sustainability and wellness."

SEO Goals: "Rank for 'best eco yoga mat' and 'sustainable fitness equipment'. Increase organic traffic by 50%."
```

AI Recommendation (tailored to context):
> "Your product page for 'Bamboo Yoga Mat' is missing alt text on images. Add descriptive, keyword-rich alt text like 'eco-friendly bamboo yoga mat for sustainable practice' to improve SEO and accessibility for your wellness-focused audience."

---

### 3. Website Audit System

#### 3.1 Audit Job

**File:** `app/Jobs/AuditWebsiteJob.php`

**What It Does:**
- Queues asynchronously (doesn't block user)
- Updates website status to "running"
- Calls WebsiteAuditor service
- Stores results in database
- Handles failures gracefully

**Configuration:**
- **Timeout:** 10 minutes
- **Retries:** 3 attempts
- **Queue:** Redis (configured in `.env`)

#### 3.2 Website Auditor Service

**File:** `app/Services/Audit/WebsiteAuditor.php`

**Audit Strategies:**

**Strategy 1: Platform API (Preferred)**
- Uses WordPress/WooCommerce/Shopify API
- Faster and more comprehensive
- Can access private/draft content
- Gets structured data directly

**Strategy 2: Web Crawler (Fallback)**
- Fetches sitemap.xml
- Crawls each URL
- Parses HTML with Symfony DomCrawler
- Works for any website type

**SEO Checks Performed:**
1. **Title Tags**
   - Missing title
   - Title too short (< 30 chars)
   - Title too long (> 60 chars)

2. **Meta Descriptions**
   - Missing meta description
   - Description too short (< 120 chars)
   - Description too long (> 160 chars)

3. **Heading Structure**
   - Missing H1 tag
   - Multiple H1 tags

4. **Images**
   - Images missing alt text
   - Missing featured images (WordPress/WooCommerce)

5. **Content Quality**
   - Content too short (< 300 words)
   - Missing product descriptions (WooCommerce/Shopify)

6. **HTTP Errors**
   - Broken pages (404, 500, etc.)

**Health Score Calculation:**
```
Score = 100 - (issues_per_page * 10)
Minimum: 0, Maximum: 100

Example:
- 50 pages audited
- 25 issues found
- Issues per page = 0.5
- Score = 100 - (0.5 * 10) = 95%
```

#### 3.3 Platform Clients

**Files:**
- `app/Services/Platform/WordPressClient.php`
- `app/Services/Platform/WooCommerceClient.php`
- `app/Services/Platform/ShopifyClient.php`

**What They Do:**
- Fetch content from platform APIs
- Handle pagination automatically
- Return structured data for analysis

**WordPress Client:**
- Fetches posts and pages
- Uses WordPress REST API v2
- Supports application passwords

**WooCommerce Client:**
- Fetches products
- Uses WooCommerce REST API v3
- Supports consumer key/secret auth

**Shopify Client:**
- Fetches products and pages
- Uses Shopify Admin API 2024-01
- Supports access token auth

---

### 4. Database Changes

**Migration:** `database/migrations/tenant/2025_10_08_220220_add_context_fields_to_websites_table.php`

**New Columns:**

**RAG Context:**
- `business_context` (text) - Business description
- `brand_voice` (text) - Brand voice and tone
- `target_audience` (text) - Target audience details
- `seo_goals` (text) - SEO goals and priorities

**Connection Status:**
- `connection_verified` (boolean) - Whether API credentials work
- `last_connection_check` (timestamp) - When last tested
- `connection_error` (text) - Error message if failed

**Audit Status:**
- `audit_status` (string) - pending, running, completed, failed
- `last_audit_started_at` (timestamp) - When audit began
- `last_audit_completed_at` (timestamp) - When audit finished
- `total_pages_audited` (integer) - How many pages were audited

---

### 5. UI Enhancements

#### 5.1 Website Form

**Enhanced Sections:**

**Business Context (RAG):**
- 4 large text areas for context
- Helpful placeholder text
- Helper text explaining purpose
- Collapsed by default (doesn't clutter form)

**Platform Connection:**
- Dynamic fields based on platform type
- Helpful instructions for each field
- Revealable password fields

#### 5.2 Website Table

**New Columns:**

| Column | Type | Description |
|--------|------|-------------|
| Connected | Icon | ✅ or ❌ showing if API credentials work |
| Audit | Badge | Current audit status (pending/running/completed/failed) |
| SEO Score | Badge | Color-coded health score (green 80+, yellow 60-79, red <60) |
| Pages | Number | Total pages audited |
| Last Audit | Relative Time | "2 hours ago" format |

**New Actions:**

**Run Audit Button:**
- Manually trigger an audit
- Shows confirmation modal
- Queues audit job
- Shows success notification

---

### 6. Automated Workflow

**When You Create a Website:**

```
1. Fill in website form
   ↓
2. Click "Create"
   ↓
3. Auto-generate slug from name
   ↓
4. Save to database
   ↓
5. Validate platform connection
   ├─ Success? ✅
   │  ├─ Show "Connection Verified" notification
   │  ├─ Update connection_verified = true
   │  └─ Queue audit job
   └─ Failed? ❌
      ├─ Show "Connection Failed" warning
      ├─ Update connection_verified = false
      └─ Still queue audit (will use fallback crawler)
   ↓
6. Audit runs in background (async)
   ├─ Update status to "running"
   ├─ Try platform API first
   ├─ Fall back to web crawler if needed
   ├─ Analyze all pages
   ├─ Create SeoIssue records
   ├─ Calculate health score
   └─ Update status to "completed"
   ↓
7. View results in table
   ├─ See connection status
   ├─ See audit status
   ├─ See health score
   └─ See total pages audited
```

---

## 🧪 Testing Instructions

### Test 1: Add Website Without Credentials (Fallback Crawler)

1. Go to http://127.0.0.1:8000/app
2. Select a workspace
3. Create new website:
   - **Name:** Test Site 1
   - **URL:** https://example.com
   - **Platform:** WordPress
   - **Leave all credential fields empty**
4. Click Create

**Expected:**
- Slug auto-generated: `test-site-1`
- No connection validation (credentials empty)
- Audit queued notification
- Website appears in table with:
  - Connected: ❌
  - Audit: Pending → Running → Completed

### Test 2: Add Website With WordPress Credentials

**Prerequisites:** You need a WordPress site with application password

1. Create new website:
   - **Name:** My WordPress Blog
   - **URL:** https://your-site.com
   - **Platform:** WordPress
   - **REST API URL:** https://your-site.com/wp-json/wp/v2
   - **Username:** your-username
   - **App Password:** (your generated password)
   - **Business Context:**
     ```
     We're a digital marketing agency helping small businesses grow online.
     We focus on SEO, content marketing, and social media management.
     ```
   - **Brand Voice:** "Professional yet approachable. We avoid jargon."
   - **Target Audience:** "Small business owners aged 30-55 with limited marketing budgets."
   - **SEO Goals:** "Rank for 'digital marketing for small business'. Get 100+ organic leads/month."
2. Click Create

**Expected:**
- Connection validation runs
- "Connection Verified" notification
- User name displayed in notification
- Connected: ✅
- Audit starts immediately
- Uses WordPress API (faster, more comprehensive)

### Test 3: View Audit Results

1. Wait for audit to complete (watch Audit badge: Pending → Running → Completed)
2. Check the table columns:
   - **SEO Score:** Should show percentage with color
   - **Pages:** Should show number of pages audited
   - **Last Audit:** Should show relative time

### Test 4: Manual Audit Trigger

1. Find a completed website in the table
2. Click the "Run Audit" action button
3. Confirm in modal
4. Check audit status changes to "Running"
5. Wait for completion

### Test 5: RAG Context (Future AI Integration)

The context you entered will be used by AI to:
- Generate personalized recommendations
- Tailor content suggestions
- Prioritize fixes based on your goals

(AI integration coming in next phase)

---

## 🔧 Queue Worker

**IMPORTANT:** For audits to run, you need a queue worker running.

**Start Queue Worker:**
```bash
./php8.2 artisan queue:work
```

**Or in separate terminal:**
```bash
./php8.2 artisan queue:listen
```

**Or for development (auto-reload on code changes):**
```bash
./php8.2 artisan queue:work --timeout=0 --tries=1
```

**Check Queue Status:**
```bash
./php8.2 artisan queue:failed  # Show failed jobs
./php8.2 artisan queue:retry all  # Retry failed jobs
```

---

## 📁 Files Created/Modified

### New Services
1. `app/Services/Platform/PlatformConnectionValidator.php` - Validates API credentials
2. `app/Services/Audit/WebsiteAuditor.php` - Core audit engine
3. `app/Services/Platform/WordPressClient.php` - WordPress API client
4. `app/Services/Platform/WooCommerceClient.php` - WooCommerce API client
5. `app/Services/Platform/ShopifyClient.php` - Shopify API client

### New Jobs
6. `app/Jobs/AuditWebsiteJob.php` - Async audit job

### Modified Resources
7. `app/Filament/App/Resources/WebsiteResource.php` - Added RAG fields, updated table
8. `app/Filament/App/Resources/WebsiteResource/Pages/CreateWebsite.php` - Added connection validation

### Modified Models
9. `app/Models/Website.php` - Added new fillable/cast fields

### New Migrations
10. `database/migrations/tenant/2025_10_08_220220_add_context_fields_to_websites_table.php`

### Dependencies Added
11. `symfony/dom-crawler` - HTML parsing
12. `symfony/css-selector` - CSS selectors for DOM crawler

---

## 🚀 Next Steps: What's Possible Now

### 1. View SEO Issues
You can now query the `seo_issues` table to see all detected problems:

```bash
./php8.2 artisan tinker

use Stancl\Tenancy\Database\Models\Tenant;
use App\Models\SeoIssue;

$tenant = Tenant::find('test-workspace');
tenancy()->initialize($tenant);

// Get all issues
$issues = SeoIssue::all();

// Get high severity issues
$critical = SeoIssue::where('severity', 'high')->get();

// Get issues by type
$missingTitles = SeoIssue::where('type', 'missing_title')->get();
```

### 2. Create SEO Issues Resource (Next Task)
Create a Filament resource to display and manage SEO issues in the UI.

### 3. Generate AI Recommendations (Next Task)
Use the RAG context to generate personalized recommendations:

```php
// Pseudocode
$website = Website::find(1);
$issues = $website->seoIssues;
$context = [
    'business' => $website->business_context,
    'brand_voice' => $website->brand_voice,
    'audience' => $website->target_audience,
    'goals' => $website->seo_goals,
];

$ai->generateRecommendations($issues, $context);
```

### 4. Create Action Items (Next Task)
Convert recommendations into actionable tasks.

---

## ✅ Summary

You asked for:
> "Build the connection validator so we make sure everything works fine during the addition of a website. Start also building the subsequent pages so once a page is added, a thorough audit of all pages should be initiated. We need also to allow the user to add something like a RAG, which is like a context for that website that we can use during the audit and the planning of the improvements for the website."

I delivered:
✅ Connection validator for WordPress, WooCommerce, Shopify
✅ Automatic audit trigger when website is created
✅ Comprehensive audit system (API + fallback crawler)
✅ RAG context fields (business, brand voice, audience, goals)
✅ Audit status tracking in UI
✅ Manual audit trigger button
✅ SEO health score calculation
✅ Issue detection and database storage

**Ready to test!** 🎉

Visit http://127.0.0.1:8000/app and create a website to see it in action.
