# SearchPal - Testing Guide (Two-Panel Architecture)

**Updated:** October 8, 2025
**Status:** Ready for Testing ✅

---

## 🎯 Two-Panel Architecture Overview

SearchPal now has **two separate admin panels**:

### 1. **Super Admin Panel** (`/admin`)
- **Purpose:** SaaS owner manages the entire platform
- **Access:** Super admins only
- **Database:** Central database (manages all tenants)
- **Features:**
  - Manage workspaces (tenants)
  - Manage users
  - View system-wide analytics (future)
  - Configure platform settings (future)

### 2. **Customer Panel** (`/app`)
- **Purpose:** Workspace members manage their websites and SEO
- **Access:** Workspace users
- **Database:** Tenant database (workspace-specific data)
- **Features:**
  - Workspace switcher (select which workspace to work in)
  - Manage websites
  - View SEO issues (future)
  - Manage recommendations and action items (future)

---

## 🔐 Testing the Super Admin Panel

### Access Credentials
- **URL:** http://127.0.0.1:8000/admin
- **Email:** admin@searchpal.test
- **Password:** password

### What You'll See
1. **Branding:** "SearchPal - Super Admin" (red theme)
2. **Sidebar Navigation:**
   - Dashboard
   - 🏢 Workspaces
   - 👥 Users

### Test Scenario 1: Create a New Workspace

1. Navigate to **Workspaces** in sidebar
2. Click **"New Workspace"** button
3. Fill in:
   - **Workspace ID:** `acme-corp` (lowercase, no spaces, alphanumeric + hyphens)
4. Click **"Create"**

**Expected Result:**
- New workspace created successfully
- Database `tenantacme-corp` created automatically by Stancl/Tenancy
- Workspace appears in the list
- Tenant migrations run automatically

### Test Scenario 2: Create Additional Users

1. Navigate to **Users** in sidebar
2. Click **"New User"** button
3. Fill in:
   - **Name:** Jane Doe
   - **Email:** jane@example.com
   - **Password:** password123
4. Click **"Create"**

**Expected Result:**
- User created in central database
- User can log in to either panel (if given access to workspace)

---

## 🏢 Testing the Customer Panel

### Access Credentials
- **URL:** http://127.0.0.1:8000/app
- **Email:** admin@searchpal.test (same user)
- **Password:** password

### What You'll See
1. **Branding:** "SearchPal" (blue theme)
2. **Workspace Switcher Widget** at the top:
   - Current workspace indicator
   - Dropdown to select workspace
   - Warning if no workspace selected
3. **Sidebar Navigation:**
   - Dashboard
   - 🌐 Websites

### Test Scenario 3: Select a Workspace

1. Look at the **Workspace Switcher** widget at the top of the dashboard
2. Click the dropdown menu
3. Select a workspace (e.g., `test-workspace` or `acme-corp`)
4. Page will refresh

**Expected Result:**
- Current workspace name displayed
- Session updated with `tenant_id`
- All subsequent queries scoped to this workspace's database

### Test Scenario 4: Create a Website (Tenant-Scoped)

**Prerequisites:** You must have a workspace selected first!

1. Ensure workspace is selected via the switcher
2. Navigate to **Websites** in sidebar
3. Click **"New Website"** button
4. Fill in:
   - **Name:** Acme Corporation Website
   - **Slug:** acme-website
   - **URL:** https://acme.com
   - **Type:** Content
   - **Status:** Active
5. Expand **SEO Settings** (optional):
   - **Sitemap URL:** https://acme.com/sitemap.xml
   - **Robots.txt URL:** https://acme.com/robots.txt
6. Expand **Crawl Settings** (optional):
   - **Crawl Enabled:** Toggle on
   - **Crawl Frequency:** Daily
   - **Max Pages to Crawl:** 500
7. Click **"Create"**

**Expected Result:**
- Website created in the **tenant database** (`tenantacme-corp` or whichever workspace is selected)
- Website appears in the list
- Data is isolated per workspace (switching workspaces shows different websites)

---

## 🧪 Comprehensive Test Workflow

### Full Multi-Tenant Workflow Test

1. **As Super Admin:**
   - Go to http://127.0.0.1:8000/admin
   - Create workspace `client-a`
   - Create workspace `client-b`

2. **As Customer (Workspace A):**
   - Go to http://127.0.0.1:8000/app
   - Select `client-a` from workspace switcher
   - Create website "Client A Site" with URL `https://client-a.com`
   - Verify it appears in the websites list

3. **Switch Workspace (Workspace B):**
   - In the same panel, select `client-b` from workspace switcher
   - Notice the websites list is now empty (data isolation working!)
   - Create website "Client B Site" with URL `https://client-b.com`

4. **Switch Back to Workspace A:**
   - Select `client-a` again
   - Verify you only see "Client A Site"
   - Verify "Client B Site" is NOT visible

**Expected Result:**
- Complete data isolation between workspaces ✅
- Each workspace has its own tenant database
- Switching workspaces changes the active database context

---

## 🔍 What's Working Right Now

✅ **Super Admin Panel:**
- ✅ Workspace (tenant) management
- ✅ User management
- ✅ Beautiful Filament UI with red theme
- ✅ Automatic tenant database creation

✅ **Customer Panel:**
- ✅ Workspace switcher widget
- ✅ Tenant context middleware
- ✅ Website management (fully functional!)
- ✅ Session-based tenant switching
- ✅ Beautiful Filament UI with blue theme

✅ **Infrastructure:**
- ✅ PostgreSQL connected
- ✅ Redis working (sessions, cache, queue)
- ✅ Multi-tenancy with database-per-tenant
- ✅ Automatic tenant migrations
- ✅ Data isolation per workspace

---

## ⚠️ Current Limitations

### 1. **No User-Workspace Association Yet**

**Current Behavior:** All users can see all workspaces in the switcher.

**Future Enhancement:** Add `tenant_users` table association so users only see workspaces they belong to.

**SQL to test manually:**
```sql
-- Connect to central database
INSERT INTO tenant_users (tenant_id, user_id, role, created_at, updated_at)
VALUES ('client-a', 1, 'owner', NOW(), NOW());
```

### 2. **No SEO Resources Yet**

**Missing Resources:**
- SEO Issues
- Recommendations
- Action Items

**Future Enhancement:** Create Filament resources for these models.

### 3. **No AI Integration Yet**

**Status:** AI abstraction layer is ready in `app/Contracts/AI/AIProvider.php`, but not yet used.

**Future Enhancement:** Integrate AI for SEO analysis and recommendations.

---

## 🛠️ Useful Commands

### Check Current Database Context
```bash
./php8.2 artisan tinker --execute="echo 'DB: ' . DB::connection()->getDatabaseName();"
```

### List All Workspaces
```bash
./php8.2 artisan tinker --execute="
use Stancl\Tenancy\Database\Models\Tenant;
foreach (Tenant::all() as \$t) {
    echo \$t->id . PHP_EOL;
}
"
```

### Manually Switch Tenant Context (via Tinker)
```bash
./php8.2 artisan tinker

use Stancl\Tenancy\Database\Models\Tenant;
$tenant = Tenant::find('client-a');
tenancy()->initialize($tenant);

echo "Current DB: " . DB::connection()->getDatabaseName() . PHP_EOL;

exit
```

### Create Test Website in Specific Workspace
```bash
./php8.2 artisan tinker

use Stancl\Tenancy\Database\Models\Tenant;
use App\Models\Website;

$tenant = Tenant::find('client-a');
tenancy()->initialize($tenant);

$website = Website::create([
    'name' => 'Test Website via Tinker',
    'slug' => 'test-tinker',
    'url' => 'https://test.com',
    'type' => 'content',
    'status' => 'active',
]);

echo "Website created! ID: " . $website->id . PHP_EOL;

exit
```

### Run Migrations for Specific Tenant
```bash
./php8.2 artisan tenants:migrate --tenants=client-a
```

### Run Migrations for All Tenants
```bash
./php8.2 artisan tenants:migrate
```

---

## 📊 Architecture Diagram

```
┌─────────────────────────────────────────────────────────────┐
│                     User Authentication                      │
│                  (admin@searchpal.test)                     │
└────────────────────┬────────────────────────────────────────┘
                     │
          ┌──────────┴──────────┐
          │                     │
┌─────────▼─────────┐  ┌────────▼────────┐
│  Super Admin Panel │  │  Customer Panel  │
│    /admin (Red)    │  │   /app (Blue)    │
│                    │  │                  │
│ • Manage Workspaces│  │ • Workspace      │
│ • Manage Users     │  │   Switcher       │
│ • System Config    │  │ • Manage Websites│
└─────────┬──────────┘  └────────┬─────────┘
          │                      │
          │                      │
┌─────────▼──────────┐  ┌────────▼─────────┐
│  Central Database   │  │  Tenant Database  │
│   (searchpal)       │  │ (tenantclient-a)  │
│                     │  │                   │
│ • users             │  │ • websites        │
│ • tenants           │  │ • seo_issues      │
│ • tenant_users      │  │ • recommendations │
│ • api_usage_logs    │  │ • action_items    │
└─────────────────────┘  └───────────────────┘
```

---

## 🚀 Next Development Steps

### Phase 1: User-Workspace Association (Priority)
1. Add workspace assignment when creating users
2. Filter workspace switcher based on user's assigned workspaces
3. Add workspace invitation system

### Phase 2: SEO Resources
1. Create SEO Issues resource
2. Create Recommendations resource
3. Create Action Items resource
4. Add relationships in Filament (website → issues → recommendations)

### Phase 3: AI Integration
1. Add OpenAI API key to .env
2. Create SEO analysis job
3. Trigger AI recommendations
4. Display AI-generated insights

### Phase 4: Crawling & Data Collection
1. Integrate Playwright for crawling
2. Schedule crawl jobs per website
3. Parse SEO data and store issues
4. Update SEO health scores

---

## ✅ Testing Checklist

- [ ] Log in to Super Admin panel (/admin)
- [ ] Create a new workspace
- [ ] Verify workspace appears in list
- [ ] Create a new user
- [ ] Log in to Customer panel (/app)
- [ ] Workspace switcher shows available workspaces
- [ ] Select a workspace from the switcher
- [ ] Create a website in the selected workspace
- [ ] Verify website appears in the list
- [ ] Switch to a different workspace
- [ ] Verify previous website is NOT visible (data isolation)
- [ ] Create a website in the second workspace
- [ ] Switch back to the first workspace
- [ ] Verify only the first website is visible

---

## 📞 Need Help?

If you encounter issues:

1. Check the server is running: `./php8.2 artisan serve`
2. Check database connection: `./php8.2 artisan tinker --execute="DB::connection()->getPdo();"`
3. Check tenant exists: `./php8.2 artisan tinker --execute="use Stancl\Tenancy\Database\Models\Tenant; Tenant::all();"`
4. Clear cache: `./php8.2 artisan cache:clear && ./php8.2 artisan config:clear`

---

**Happy Testing! 🚀**
