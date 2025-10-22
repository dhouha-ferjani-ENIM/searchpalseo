# Platform Connections - WordPress, WooCommerce, Shopify

**Date:** October 8, 2025
**Status:** ✅ Ready for Testing

---

## 🎯 Overview

The website form has been completely redesigned to support real platform connections instead of manual data entry. You can now connect directly to:

- **WordPress** websites (content sites)
- **WooCommerce** stores (WordPress + e-commerce)
- **Shopify** stores (e-commerce)

---

## 🚀 What Changed

### ✅ Removed: Manual Slug Entry
**Before:** You had to manually enter a slug (technical field)
**Now:** Slug is auto-generated from the website name

**Example:**
- Website Name: `Acme Corporation`
- Auto-generated Slug: `acme-corporation`

### ✅ Updated: Platform Type
**Before:** Generic "Content" or "E-Commerce"
**Now:** Specific platforms:
- WordPress
- WooCommerce
- Shopify

### ✅ Added: Platform Connection Credentials
**New Section:** "Platform Connection" with dynamic fields based on platform type

The form now shows **only the relevant fields** for the selected platform:
- Select WordPress → See WordPress REST API fields
- Select WooCommerce → See WordPress + WooCommerce API fields
- Select Shopify → See Shopify OAuth fields

---

## 📝 How to Add a Website

### Step 1: Basic Information
1. Navigate to **Websites** in the customer panel (http://127.0.0.1:8000/app)
2. Click **"New Website"**
3. Fill in:
   - **Name:** Your website name (e.g., "Acme Store")
   - **URL:** Your website URL (e.g., "https://acme.com")
   - **Platform Type:** Select WordPress, WooCommerce, or Shopify
   - **Status:** Active/Paused/Archived

### Step 2: Platform Connection (Optional but Recommended)
Expand the **"Platform Connection"** section to connect your site.

---

## 🔌 Platform-Specific Setup

### WordPress Connection

**What You'll See:**
- WordPress REST API URL
- WordPress Username
- WordPress Application Password

**How to Get Credentials:**

1. **REST API URL:**
   - Format: `https://your-site.com/wp-json/wp/v2`
   - Test: Visit this URL in your browser - you should see JSON data

2. **Application Password:**
   - Log in to your WordPress admin
   - Go to **Users → Your Profile**
   - Scroll to **Application Passwords**
   - Enter a name (e.g., "SearchPal")
   - Click **Add New Application Password**
   - Copy the generated password (you won't see it again!)

3. **Username:**
   - Your WordPress username (the one you logged in with)

**Example:**
```
WordPress REST API URL: https://acme.com/wp-json/wp/v2
WordPress Username: admin
WordPress Application Password: xxxx xxxx xxxx xxxx xxxx xxxx
```

---

### WooCommerce Connection

**What You'll See:**
- All WordPress fields (above)
- WooCommerce Consumer Key
- WooCommerce Consumer Secret

**How to Get WooCommerce Credentials:**

1. **Follow WordPress setup above first**

2. **Generate WooCommerce API Keys:**
   - Log in to WordPress admin
   - Go to **WooCommerce → Settings → Advanced → REST API**
   - Click **Add Key**
   - Fill in:
     - **Description:** SearchPal
     - **User:** Select your admin user
     - **Permissions:** Read/Write
   - Click **Generate API Key**
   - **Copy Consumer Key and Consumer Secret** (you won't see them again!)

**Example:**
```
WooCommerce Consumer Key: ck_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
WooCommerce Consumer Secret: cs_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
```

---

### Shopify Connection

**What You'll See:**
- Shopify Store URL
- Shopify Admin API Access Token

**How to Get Shopify Credentials:**

1. **Store URL:**
   - Your Shopify admin URL (e.g., `https://your-store.myshopify.com`)

2. **Access Token:**
   - Log in to your Shopify admin
   - Go to **Settings → Apps and sales channels**
   - Click **Develop apps** (bottom of page)
   - Click **Allow custom app development** (if first time)
   - Click **Create an app**
   - App name: `SearchPal`
   - Click **Create app**
   - Go to **Configuration** tab
   - Under **Admin API integration**, click **Configure**
   - Select the following scopes:
     - `read_products`
     - `read_content`
     - `read_analytics`
   - Click **Save**
   - Go to **API credentials** tab
   - Click **Install app**
   - Copy the **Admin API access token** (shown once!)

**Example:**
```
Shopify Store URL: https://acme-store.myshopify.com
Shopify Access Token: shpat_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
```

---

## 🔒 Security

All sensitive credentials are **automatically encrypted** in the database:
- ✅ WordPress Application Passwords → Encrypted
- ✅ WooCommerce Consumer Key → Encrypted
- ✅ WooCommerce Consumer Secret → Encrypted
- ✅ Shopify Access Token → Encrypted

**Why this matters:**
- Even if someone gains database access, they cannot read the raw credentials
- Uses Laravel's encrypted casting (AES-256-CBC encryption)

---

## 🧪 Testing the New Form

### Test 1: Auto-Generated Slug

1. Create a new website
2. Enter name: `Test Website`
3. **Don't touch the slug field** (it's hidden now)
4. Click in the URL field (triggers blur event)
5. Save the website
6. ✅ Slug should be `test-website`

### Test 2: WordPress Fields

1. Create a new website
2. Select Platform: **WordPress**
3. Expand **Platform Connection** section
4. ✅ You should see:
   - WordPress REST API URL
   - WordPress Username
   - WordPress Application Password
5. ❌ You should NOT see WooCommerce or Shopify fields

### Test 3: WooCommerce Fields

1. Create a new website
2. Select Platform: **WooCommerce**
3. Expand **Platform Connection** section
4. ✅ You should see:
   - WordPress fields (REST API, Username, App Password)
   - WooCommerce Consumer Key
   - WooCommerce Consumer Secret
5. ❌ You should NOT see Shopify fields

### Test 4: Shopify Fields

1. Create a new website
2. Select Platform: **Shopify**
3. Expand **Platform Connection** section
4. ✅ You should see:
   - Shopify Store URL
   - Shopify Admin API Access Token
5. ❌ You should NOT see WordPress or WooCommerce fields

### Test 5: Field Switching

1. Create a new website
2. Select Platform: **WordPress** → Expand Platform Connection
3. Fill in WordPress credentials
4. Switch Platform to: **Shopify**
5. ✅ WordPress fields should disappear, Shopify fields should appear
6. Switch back to **WordPress**
7. ✅ Your previously entered data should be gone (expected behavior)

---

## 🎨 UI/UX Improvements

### Helper Text
Every field now has helpful text explaining what it's for:
- ✅ "Generate in WordPress: Users → Your Profile → Application Passwords"
- ✅ "Generate in WooCommerce → Settings → Advanced → REST API"
- ✅ "Usually {your-site}/wp-json/wp/v2"

### Revealable Passwords
All password/token fields have a **reveal icon**:
- Click the eye icon to show/hide the value
- Useful for verifying you copied correctly

### Conditional Visibility
Fields appear/disappear based on platform selection:
- No clutter from irrelevant fields
- Clean, focused form

---

## 📊 Database Changes

### New Migration
**File:** `database/migrations/tenant/2025_10_08_215407_add_platform_credentials_to_websites_table.php`

**New Columns:**
```php
wp_rest_url          VARCHAR(500) NULL
wp_username          VARCHAR(255) NULL
wp_app_password      TEXT NULL (encrypted)
wc_consumer_key      TEXT NULL (encrypted)
wc_consumer_secret   TEXT NULL (encrypted)
shopify_store_url    VARCHAR(500) NULL
shopify_access_token TEXT NULL (encrypted)
```

### Updated Model
**File:** `app/Models/Website.php`

**Added to fillable:**
- All 7 new credential fields

**Added encrypted casts:**
- `wp_app_password`
- `wc_consumer_key`
- `wc_consumer_secret`
- `shopify_access_token`

---

## 🚀 Next Steps: How This Will Be Used

### Phase 1: Connection Validation (Future)
When you save a website with credentials, SearchPal will:
1. Test the connection to your platform
2. Verify the credentials are valid
3. Show ✅ or ❌ in the website list

### Phase 2: Automatic Data Fetching (Future)
Once connected, SearchPal will automatically:
- **WordPress:**
  - Fetch all posts, pages, categories
  - Get metadata (title, description, featured images)
  - Analyze content structure

- **WooCommerce:**
  - All WordPress features above
  - Fetch products, categories, attributes
  - Analyze product SEO (titles, descriptions, images)

- **Shopify:**
  - Fetch products, collections, pages
  - Get metadata and images
  - Analyze store structure

### Phase 3: SEO Analysis (Future)
SearchPal will:
1. Crawl your site (using credentials for authenticated content)
2. Analyze SEO issues (missing meta, broken links, etc.)
3. Generate AI recommendations
4. Create action items

### Phase 4: Two-Way Sync (Future - Advanced)
SearchPal could potentially:
- Auto-fix SEO issues by updating content via API
- Bulk update meta descriptions
- Generate and upload optimized images
- (Requires user permission for each action)

---

## 📋 Files Modified

1. **`app/Filament/App/Resources/WebsiteResource.php`**
   - Removed manual slug field
   - Added auto-slug generation via Livewire
   - Changed type field to platform selector
   - Added conditional Platform Connection section

2. **`app/Models/Website.php`**
   - Added 7 new credential fields to fillable
   - Added encrypted casts for sensitive data

3. **`database/migrations/tenant/2025_10_08_215407_add_platform_credentials_to_websites_table.php`**
   - Created new migration for platform credentials

---

## ✅ Summary

**What You Asked For:**
> "Why do I need to add a slug? It doesn't make sense. I want to connect to WordPress, WooCommerce, or Shopify."

**What We Built:**
✅ Removed slug requirement (auto-generated)
✅ Added real platform types (WordPress, WooCommerce, Shopify)
✅ Added platform-specific connection fields
✅ Encrypted all sensitive credentials
✅ Created dynamic form that shows only relevant fields
✅ Added helpful instructions for each field
✅ Migrated database for all tenants

**Ready to Test:**
Visit http://127.0.0.1:8000/app → Create a website → See the new form!

---

**Next logical step:** Build the connection validation service to test credentials when a website is saved.
