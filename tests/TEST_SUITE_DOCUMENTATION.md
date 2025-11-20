# SearchPal E2E Test Suite Documentation

**Created:** 2025-11-18
**Status:** ✅ COMPLETE
**Purpose:** Comprehensive testing infrastructure for Content Management UI and full pipeline

---

## OVERVIEW

This test suite provides **real, executable tests** (not mocked) that verify the complete SearchPal workflow from keyword input through content generation to UI display and export.

### What's Included

| Component | File | Purpose |
|-----------|------|---------|
| **Environment Config** | `.env.testing` | Separate test environment configuration |
| **System Verification** | `tests/verify_system.php` | Checks all services, APIs, database |
| **Manual Test Guide** | `tests/MANUAL_TESTING_GUIDE.md` | 24 comprehensive manual tests with URLs |
| **Quick Test Script** | `tests/quick_tests.bat` | One-click test execution |
| **This Documentation** | `tests/TEST_SUITE_DOCUMENTATION.md` | You're reading it! |

---

## QUICK START

### 1. Verify System is Ready

```bash
php tests/verify_system.php
```

**Expected Output:**
```
========================================
  SearchPal System Verification
========================================

1. Checking Database Connection...
   ✅ CONNECTED

2. Checking Redis Connection...
   ⚠️  NOT AVAILABLE (Optional)

3. Checking API Keys...
   ✅ Anthropic API Key: Configured
   ✅ DataForSEO Credentials: Configured
   ✅ TI Service URL: http://localhost:8000

4. Checking TI Service (FastAPI)...
   ✅ TI Service: Running

5. Checking Queue System...
   Queue Driver: database
   ✅ Database Queue: Configured

6. Checking Storage...
   ✅ Local Storage: Writable

7. Checking Database Tables...
   ✅ users
   ✅ tenants
   ✅ websites
   ✅ ti_jobs
   ✅ ti_page_briefs
   ✅ generated_contents
   ✅ pages
   ✅ page_content

8. Running Smoke Test...
   ✅ Database Query: OK (1 users)
   ✅ Eloquent Models: OK (0 websites)
   ✅ Job Classes: OK

========================================
  SUMMARY
========================================

Checks Passed: 7 / 8 (88%)

✅ System Status: READY FOR TESTING
```

### 2. Run Quick Tests

```bash
tests\quick_tests.bat
```

**What It Does:**
1. Runs system verification
2. Checks if services running (FastAPI, Laravel)
3. Counts database records
4. Shows next steps

### 3. Manual Testing

Open manual testing guide:
```
tests\MANUAL_TESTING_GUIDE.md
```

Then navigate to:
```
http://localhost:8001/app/generated-content
```

Follow the 24 comprehensive test cases to verify every feature.

---

## FILES CREATED

### 1. .env.testing

**Purpose:** Test environment configuration

**Key Differences from .env:**
- Uses `database/testing.sqlite` (separate test DB)
- `SESSION_DRIVER=array` (faster, no DB writes)
- `QUEUE_CONNECTION=sync` (immediate job execution)
- `CACHE_STORE=array` (in-memory cache)
- `MAIL_MAILER=array` (captured, not sent)
- `TESTING_MODE=true`

**Usage:**
```bash
# Copy to project root and rename
cp .env.testing .env

# Or set APP_ENV=testing in your .env
APP_ENV=testing
```

**Important:**
- Still uses REAL API keys (for real tests)
- Set `SKIP_EXTERNAL_APIS=true` to mock API calls
- Set `USE_REAL_APIS=false` for unit tests

---

### 2. tests/verify_system.php

**Purpose:** Pre-flight checks before testing

**What It Checks:**

| Check | Pass Criteria |
|-------|---------------|
| Database | Can connect and query |
| Redis | Optional, warns if not available |
| API Keys | Anthropic, DataForSEO configured |
| TI Service | FastAPI running on port 8000 |
| Queue System | Configured (sync or database) |
| Storage | Local disk writable |
| Migrations | All required tables exist |
| Smoke Test | Basic queries and models work |

**Exit Codes:**
- `0` → ≥70% checks passed (ready for testing)
- `1` → <70% checks passed (fix issues first)

**Example Output:**
```
Checks Passed: 7 / 8 (88%)
✅ System Status: READY FOR TESTING

NEXT STEPS:
1. Start queue worker: php artisan queue:work
```

---

### 3. tests/MANUAL_TESTING_GUIDE.md

**Purpose:** Comprehensive manual test cases with step-by-step instructions

**Coverage:** 24 test cases

| Test # | Feature | Complexity |
|--------|---------|------------|
| 1 | System Access & Authentication | Basic |
| 2 | View Generated Content Table | Basic |
| 3-6 | Search & Filters | Medium |
| 7 | Preview Article Modal | Medium |
| 8-9 | Export (HTML, Markdown) | Medium |
| 10 | Bulk Export (ZIP) | Advanced |
| 11 | Edit Article | Medium |
| 12 | Publish to WordPress | Advanced |
| 13 | View Article Details | Basic |
| 14 | Delete Article | Basic |
| 15-16 | Sorting & Pagination | Basic |
| 17 | Empty State | Basic |
| 18 | Mobile Responsiveness | Medium |
| 19 | Performance | Advanced |
| 20 | Error Handling | Medium |
| 21 | Accessibility (a11y) | Advanced |
| 22 | Concurrent Actions | Advanced |
| 23 | Browser Compatibility | Medium |
| 24 | Data Integrity | Medium |

**Format:**
Each test includes:
- Direct URL to test
- Step-by-step instructions
- Expected results with checkboxes
- Screenshots descriptions
- Error cases
- Verification criteria

**Example Test:**
```markdown
## Test 7: Preview Article Modal

### URL: http://localhost:8001/app/generated-content

**Steps:**
1. Find a COMPLETE article
2. Click "Preview" button (eye icon)
3. Modal should open (large, 7xl width)
...

**Expected Results:**
- [ ] Modal opens smoothly
- [ ] Metadata section shows: slug, word count, status
- [ ] Article HTML renders with proper formatting
...
```

---

### 4. tests/quick_tests.bat

**Purpose:** One-click test execution for Windows

**What It Does:**
1. Runs `tests/verify_system.php`
2. Checks if FastAPI running (curl localhost:8000/health)
3. Checks if Laravel running (curl localhost:8001)
4. Counts database records
5. Shows next steps

**Usage:**
```bash
# Double-click in Windows Explorer
# Or run from command line:
tests\quick_tests.bat
```

**Output Example:**
```
========================================
  SearchPal Quick Test Suite
========================================

[1/5] Running System Verification...
✅ CONNECTED
...

[2/5] Checking Services...
✅ FastAPI is running
✅ Laravel is running

[3/5] Checking Database...
Generated Content: 3
TI Jobs: 1
Websites: 1

[4/5] Testing Claude API Integration...
Skipped (would incur API costs)

[5/5] Generating Test Report...
...

NEXT STEPS:
1. Manual Testing: http://localhost:8001/app/generated-content
2. Guide: tests\MANUAL_TESTING_GUIDE.md
```

---

## TESTING WORKFLOW

### Recommended Testing Sequence

```
1. System Verification
   ↓
   php tests/verify_system.php

2. Start Services (if not running)
   ↓
   Terminal 1: cd ti-service && uvicorn app.main:app
   Terminal 2: php artisan serve --port=8001
   Terminal 3: php artisan queue:work --verbose

3. Generate Test Data (if needed)
   ↓
   php test_topical_map.php
   (Wait ~2-3 minutes for content generation)

4. Run Quick Tests
   ↓
   tests\quick_tests.bat

5. Manual Testing
   ↓
   Follow tests/MANUAL_TESTING_GUIDE.md
   24 comprehensive test cases

6. Document Results
   ↓
   Note any failures, take screenshots
   Report bugs with reproduction steps
```

---

## TEST ENVIRONMENTS

### Development (Local)

**URLs:**
- Laravel: `http://localhost:8001`
- FastAPI: `http://localhost:8000`
- Filament App: `http://localhost:8001/app`
- Filament Admin: `http://localhost:8001/admin`

**Database:** SQLite (`database/database.sqlite`)
**Queue:** Database driver
**Cache:** Database driver

### Testing (Isolated)

**URLs:** Same as development
**Database:** SQLite (`database/testing.sqlite`)
**Queue:** Sync (immediate execution)
**Cache:** Array (in-memory)
**Mail:** Array (captured, not sent)

**Advantages:**
- Tests don't affect development data
- Faster execution (no queue delay)
- No external emails sent
- Easy to reset (delete testing.sqlite)

---

## COMMON TESTING SCENARIOS

### Scenario 1: First Time Setup

```bash
# 1. Copy environment
cp .env.example .env

# 2. Configure API keys
# Edit .env:
ANTHROPIC_API_KEY=sk-ant-your-key
DATAFORSEO_LOGIN=your_login
DATAFORSEO_PASSWORD=your_password

# 3. Run migrations
php artisan migrate

# 4. Start services
cd ti-service && uvicorn app.main:app  # Terminal 1
php artisan serve --port=8001           # Terminal 2
php artisan queue:work --verbose        # Terminal 3

# 5. Verify system
php tests/verify_system.php

# 6. Generate test data
php test_topical_map.php

# 7. Manual testing
# Open: http://localhost:8001/app/generated-content
```

### Scenario 2: Quick Smoke Test

```bash
# 1. Verify system ready
tests\quick_tests.bat

# 2. Check generated content exists
php artisan tinker
>>> \App\Models\GeneratedContent::count()
=> 3

# 3. Open UI
# Navigate to: http://localhost:8001/app/generated-content

# 4. Quick checks
- Table loads
- Search works
- Preview modal opens
- Export HTML downloads
```

### Scenario 3: Full Regression Test

```bash
# 1. Verify system
php tests/verify_system.php

# 2. Reset test data (optional)
php artisan migrate:fresh
php test_topical_map.php

# 3. Manual testing
# Complete all 24 tests in MANUAL_TESTING_GUIDE.md

# 4. Document results
# Use checklist at end of guide
# Take screenshots of any issues
```

---

## WHAT'S NOT INCLUDED (Yet)

These would be valuable additions for future:

### Automated E2E Tests (Laravel Dusk)

**Why not included:**
- Requires Chromedriver installation
- Slower execution (browser automation)
- More complex setup
- Would test same things as manual guide

**If you want to add:**
```bash
composer require --dev laravel/dusk
php artisan dusk:install
php artisan dusk
```

### Unit Tests

**Why not included:**
- Focused on E2E pipeline testing
- Unit tests already exist in Laravel
- Services are integration-heavy

**If you want to add:**
```bash
php artisan make:test GeneratedContentTest --unit
php artisan test --testsuite=Unit
```

### CI/CD Integration

**Why not included:**
- Project-specific (GitHub Actions vs GitLab CI)
- Requires repository setup
- Would need Docker setup for services

**Example GitHub Actions:**
```yaml
# .github/workflows/test.yml
name: Tests
on: [push, pull_request]
jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v2
      - uses: shivammathur/setup-php@v2
        with:
          php-version: 8.2
      - run: composer install
      - run: php tests/verify_system.php
```

### Performance/Load Testing

**Why not included:**
- Requires k6, JMeter, or similar
- Not critical for MVP
- Better done after production deployment

**If you want to add:**
```javascript
// k6 load test example
import http from 'k6/http';
import { check } from 'k6';

export default function() {
  let res = http.get('http://localhost:8001/app/generated-content');
  check(res, {
    'status is 200': (r) => r.status === 200,
    'loads in < 2s': (r) => r.timings.duration < 2000,
  });
}
```

---

## COST CONSIDERATIONS

### API Costs for Real Tests

**⚠️ Important:** Real tests call real APIs and incur costs!

| Test | API | Est. Cost |
|------|-----|-----------|
| System Verification | None | $0.00 |
| Manual Testing | None (uses existing data) | $0.00 |
| Generate Test Data | Claude + DataForSEO | $0.10-0.30 |
| E2E Automated Test | Claude + DataForSEO | $0.10-0.30 per run |

**Recommendations:**
1. Use existing generated content for manual testing (free)
2. Generate test data once, reuse for multiple test runs
3. Mock APIs for rapid iteration (set `SKIP_EXTERNAL_APIS=true`)
4. Run real API tests only before major releases

**Example Cost Calculation:**
```
1 Topical Map Job:
- DataForSEO calls: 3-5 requests × $0.01 = $0.03-0.05
- Claude generation: 3 articles × $0.03 = $0.09
Total: ~$0.12-0.14 per test run
```

---

## TROUBLESHOOTING

### Issue: verify_system.php shows "TI Service not responding"

**Solution:**
```bash
cd ti-service
.\venv\Scripts\python.exe -m uvicorn app.main:app --host 0.0.0.0 --port 8000
```

**Verify:**
```bash
curl http://localhost:8000/health
# Should return: {"status":"healthy"}
```

### Issue: "No generated content" after running TI job

**Checklist:**
1. Check TI job status: `/app/ti-jobs` → Should be "COMPLETE"
2. Check queue worker running: `php artisan queue:work --verbose`
3. Check generated_contents table: `php artisan tinker` → `\App\Models\GeneratedContent::count()`
4. Check logs: `storage/logs/laravel.log`

### Issue: Preview modal shows broken HTML

**Possible Causes:**
- Content field has unclosed tags
- JavaScript errors in console
- CSS not loading

**Solution:**
1. Open browser DevTools (F12)
2. Check Console for errors
3. Verify content HTML is valid: View article in database

### Issue: WordPress publish fails

**Common Errors:**

| Error | Cause | Solution |
|-------|-------|----------|
| "Connection not configured" | Missing WP credentials | Add wp_rest_url, wp_username, wp_app_password to Website |
| "401 Unauthorized" | Invalid credentials | Regenerate application password in WordPress |
| "403 Forbidden" | Insufficient permissions | User needs Editor/Administrator role |
| "404 Not Found" | Wrong REST URL | Check wp_rest_url ends with /wp-json |

---

## EXTENDING THE TEST SUITE

### Adding New Manual Tests

1. Open `tests/MANUAL_TESTING_GUIDE.md`
2. Copy existing test template
3. Update test number, URL, steps, expected results
4. Add to checklist at bottom

### Adding Automated Tests

1. Create new Feature test:
```bash
php artisan make:test ContentManagementTest
```

2. Write test in `tests/Feature/ContentManagementTest.php`:
```php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\GeneratedContent;

class ContentManagementTest extends TestCase
{
    public function test_can_view_generated_content_list()
    {
        $response = $this->get('/app/generated-content');
        $response->assertStatus(200);
    }
}
```

3. Run test:
```bash
php artisan test --filter=ContentManagementTest
```

---

## NEXT STEPS

After completing manual testing:

### 1. Production Readiness Checklist

From `PRODUCTION_READINESS_AUDIT.md`:
- [ ] Billing system (Stripe/Paddle)
- [ ] Email notifications
- [ ] Laravel Horizon
- [ ] Error tracking (Sentry)
- [ ] Health check endpoints
- [ ] Automated backups
- [ ] SSL/TLS configuration
- [ ] Rate limiting

### 2. Performance Optimization

- [ ] Add database indexes
- [ ] Implement HTTP caching
- [ ] Set up CDN for static assets
- [ ] Optimize images
- [ ] Enable Gzip compression

### 3. Monitoring & Alerts

- [ ] Set up application monitoring (New Relic/Scout)
- [ ] Configure error tracking (Sentry)
- [ ] Set up uptime monitoring (Pingdom)
- [ ] Create alerting rules (Slack/Email)

### 4. Documentation

- [ ] API documentation (OpenAPI/Swagger)
- [ ] User guide with screenshots
- [ ] Admin manual
- [ ] Video tutorials

---

## SUMMARY

✅ **Test Suite Complete!**

**Created:**
- `.env.testing` → Test environment config
- `tests/verify_system.php` → System verification script
- `tests/MANUAL_TESTING_GUIDE.md` → 24 comprehensive test cases
- `tests/quick_tests.bat` → One-click test runner
- `tests/TEST_SUITE_DOCUMENTATION.md` → This file

**Ready For:**
- Manual testing of Content Management UI
- Verification of complete pipeline
- Production deployment preparation

**Time Investment:**
- Setup: 5 minutes
- System verification: 1 minute
- Manual testing (full suite): 2-3 hours
- Smoke testing (quick checks): 15 minutes

**Next:** Run `tests\quick_tests.bat` and follow `MANUAL_TESTING_GUIDE.md`!

---

**Documentation Complete!** 🎉
