# SearchPal Manual Testing Guide

**Version:** 1.0
**Date:** 2025-11-18
**Purpose:** Manual verification of Content Management UI and complete pipeline

---

## Prerequisites

Before testing, ensure:
- ✅ System verification passed: `php tests/verify_system.php`
- ✅ Queue worker running: `php artisan queue:work --verbose`
- ✅ FastAPI service running: `cd ti-service && uvicorn app.main:app`
- ✅ Generated content exists in database

---

## BASE URLs

| Environment | URL |
|-------------|-----|
| **Local Development** | http://localhost:8001 |
| **Filament Admin** | http://localhost:8001/admin |
| **Filament App (Tenant)** | http://localhost:8001/app |
| **API** | http://localhost:8001/api |
| **FastAPI** | http://localhost:8000 |

---

## Test 1: System Access & Authentication

### URL: `http://localhost:8001/app`

**Steps:**
1. Open browser and navigate to URL
2. If not logged in, you'll be redirected to login page
3. Login with test credentials (create if needed)
4. Should redirect to Filament dashboard

**Expected Results:**
- [ ] Login page loads
- [ ] Can successfully log in
- [ ] Dashboard displays correctly
- [ ] Navigation sidebar visible with menu items

**Screenshot Areas:**
- Login page
- Dashboard after login
- Navigation sidebar

---

## Test 2: View Generated Content Table

### URL: `http://localhost:8001/app/generated-content`

**Steps:**
1. Click "Generated Content" in sidebar (Content group)
2. Observe table layout
3. Check column headers
4. Verify data displays

**Expected Results:**
- [ ] Table shows with columns: Slug, Title, Primary Keyword, TI Job, Status, Words, Generated
- [ ] Status badges show with colors (green=COMPLETE, yellow=GENERATING, red=FAILED)
- [ ] Word count displays as formatted numbers (e.g., "1,547")
- [ ] Pagination works if >10 articles
- [ ] Search bar visible at top
- [ ] Filters button visible

**Screenshot Areas:**
- Full table view
- Status badge close-up
- Pagination controls

**Test Data Verification:**
```
Expected columns:
- Slug (truncated to 30 chars with tooltip)
- Title (truncated to 40 chars, bold weight)
- Primary Keyword (truncated to 25 chars)
- TI Job (shows seed_text from related job)
- Status (badge with icon)
- Word Count (right-aligned, formatted)
- Created At (datetime format)
```

---

## Test 3: Search Functionality

### URL: `http://localhost:8001/app/generated-content`

**Steps:**
1. Locate search bar at top of table
2. Enter keyword from an article title
3. Press Enter or wait for auto-search
4. Observe filtered results
5. Clear search and verify all results return

**Expected Results:**
- [ ] Search filters results in real-time
- [ ] Searches across: title, slug, primary_keyword fields
- [ ] Results update without page reload
- [ ] Clearing search shows all results again
- [ ] No results message if nothing matches

**Test Cases:**
| Search Term | Expected Matches |
|-------------|------------------|
| "marketing" | Articles with "marketing" in title/slug/keyword |
| "digital" | Articles with "digital" in title/slug/keyword |
| (empty) | All articles |

---

## Test 4: Filter by Status

### URL: `http://localhost:8001/app/generated-content`

**Steps:**
1. Click "Filters" button (funnel icon)
2. Select "Status" filter
3. Choose "COMPLETE"
4. Apply filter
5. Verify only COMPLETE articles shown
6. Clear filter
7. Test with other statuses

**Expected Results:**
- [ ] Filter dropdown opens
- [ ] Can select PENDING, GENERATING, COMPLETE, FAILED
- [ ] Table filters immediately
- [ ] Badge colors match filter selection
- [ ] Clear filter button visible when active

---

## Test 5: Filter by TI Job

### URL: `http://localhost:8001/app/generated-content`

**Steps:**
1. Click "Filters" button
2. Select "TI Job" filter
3. Choose a job from dropdown
4. Verify only articles from that job shown
5. Note the TI Job column should match filter

**Expected Results:**
- [ ] Dropdown shows all TI jobs with seed keywords
- [ ] Searchable dropdown (can type to filter)
- [ ] Filtering works correctly
- [ ] TI Job column shows selected job

---

## Test 6: Filter by Date Range

### URL: `http://localhost:8001/app/generated-content`

**Steps:**
1. Click "Filters" button
2. Select "Generated From" date
3. Select "Generated Until" date
4. Apply filter
5. Verify articles within date range shown

**Expected Results:**
- [ ] Date pickers appear
- [ ] Can select dates
- [ ] Filtering works correctly
- [ ] Articles outside range hidden

---

## Test 7: Preview Article Modal

### URL: `http://localhost:8001/app/generated-content` (action on row)

**Steps:**
1. Find a COMPLETE article
2. Click "Preview" button (eye icon)
3. Modal should open (large, 7xl width)
4. Scroll through content
5. Test "Copy HTML" button
6. Close modal with X or Close button

**Expected Results:**
- [ ] Modal opens smoothly
- [ ] Metadata section shows: slug, word count, status
- [ ] Meta title and description displayed
- [ ] Article HTML renders with proper formatting
- [ ] H1, H2, H3 headings styled correctly
- [ ] Paragraphs, lists, code blocks render properly
- [ ] "Copy HTML" button works
- [ ] Alert confirms "HTML content copied to clipboard!"
- [ ] Modal closes cleanly

**Visual Checks:**
- Typography is readable (not too small)
- Headings have hierarchy (H1 > H2 > H3)
- Proper spacing between elements
- No broken HTML tags visible

---

## Test 8: Export as HTML

### URL: `http://localhost:8001/app/generated-content` (action on row)

**Steps:**
1. Click "HTML" button on any COMPLETE article
2. Browser should trigger download
3. Save file to disk
4. Open HTML file in browser
5. Verify content displays correctly

**Expected Results:**
- [ ] Download starts immediately
- [ ] Filename format: `{slug}.html`
- [ ] File opens in browser
- [ ] Complete HTML5 document structure
- [ ] `<head>` contains: title, meta description, viewport, CSS
- [ ] Content renders with professional styling
- [ ] Responsive design (try resizing window)
- [ ] No JavaScript errors in console

**Check HTML Structure:**
```html
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Article Title</title>
    <meta name="description" content="...">
    <style>/* Professional CSS */</style>
</head>
<body>
    <!-- Article content -->
</body>
</html>
```

---

## Test 9: Export as Markdown

### URL: `http://localhost:8001/app/generated-content` (action on row)

**Steps:**
1. Click "Markdown" button on any COMPLETE article
2. Download should start
3. Save file to disk
4. Open in text editor or Markdown viewer
5. Verify YAML frontmatter and content

**Expected Results:**
- [ ] Download starts immediately
- [ ] Filename format: `{slug}.md`
- [ ] File opens in editor
- [ ] YAML frontmatter at top with --- delimiters
- [ ] Frontmatter contains: title, slug, meta_title, meta_description, primary_keyword, word_count
- [ ] HTML properly converted to Markdown
- [ ] H1 → `#`, H2 → `##`, H3 → `###`
- [ ] Lists preserved (numbered and bulleted)
- [ ] Links preserved as `[text](url)`

**Example Markdown:**
```markdown
---
title: Marketing Digital Tunisie
slug: marketing-digital-tunisie
meta_title: Guide Complet du Marketing Digital en Tunisie 2025
meta_description: Découvrez les meilleures stratégies...
primary_keyword: marketing digital tunisie
word_count: 1547
---

# Marketing Digital Tunisie: Complete Guide

Le marketing digital en Tunisie...
```

---

## Test 10: Bulk Export (ZIP)

### URL: `http://localhost:8001/app/generated-content`

**Steps:**
1. Select checkboxes for 2-3 COMPLETE articles
2. Click "Bulk actions" dropdown at top of table
3. Select "Export Selected"
4. Confirm action in dialog
5. Wait for ZIP download
6. Extract ZIP file
7. Verify contents

**Expected Results:**
- [ ] Can select multiple articles via checkboxes
- [ ] Bulk actions dropdown appears
- [ ] "Export Selected" option visible
- [ ] Confirmation dialog appears
- [ ] Success notification: "Bulk Export Complete - Exported X articles"
- [ ] ZIP file downloads
- [ ] Filename format: `generated-content-YYYY-MM-DD-HHMMSS.zip`
- [ ] ZIP contains one `.html` file per selected article
- [ ] Each HTML file is complete and valid

---

## Test 11: Edit Article

### URL: `http://localhost:8001/app/generated-content/{id}/edit`

**Steps:**
1. Click "Edit" button on any article
2. Edit form opens
3. Modify title in text input
4. Modify content in rich text editor
5. Click "Save"
6. Verify changes persisted

**Expected Results:**
- [ ] Edit form loads with current values
- [ ] Title field editable
- [ ] Content in rich text editor (TipTap)
- [ ] Editor toolbar visible with formatting options
- [ ] Can modify text, add bold, italic, lists
- [ ] "Save" button works
- [ ] Success notification appears
- [ ] Redirected to view page
- [ ] Changes visible in table view

**Rich Text Editor Features:**
- Bold, Italic, Underline, Strike
- Link insertion
- Headings (H2, H3)
- Bullet/Numbered lists
- Blockquote
- Code block
- Undo/Redo

---

## Test 12: Publish to WordPress

### URL: `http://localhost:8001/app/generated-content` (action on row)

**Prerequisites:**
- WordPress site configured in Website model
- Valid wp_rest_url, wp_username, wp_app_password

**Steps:**
1. Click "Publish to WP" button (globe icon)
2. Form modal opens
3. Select WordPress website from dropdown
4. Choose publish status (try "draft" first)
5. Optionally add category IDs (e.g., "1,5")
6. Optionally add tag IDs (e.g., "3,7")
7. Click "Submit"
8. Wait for notification
9. Click "View Post" link
10. Verify in WordPress admin

**Expected Results:**
- [ ] Modal form opens
- [ ] Website dropdown shows only WP-configured sites
- [ ] Publish status dropdown has 4 options
- [ ] Categories field accepts comma-separated IDs
- [ ] Tags field accepts comma-separated IDs
- [ ] Success notification appears: "Published to WordPress - Post ID: X"
- [ ] "View Post" button in notification
- [ ] Clicking opens WordPress editor in new tab
- [ ] Post title matches `meta_title`
- [ ] Post content matches generated HTML
- [ ] Post slug matches article slug
- [ ] Excerpt matches `meta_description`
- [ ] Status is "draft" (or selected status)
- [ ] Categories assigned correctly
- [ ] Tags assigned correctly

**Error Cases to Test:**
- [ ] Try publishing without WP configured → Clear error message
- [ ] Try with invalid credentials → "WordPress API Error: 401"
- [ ] Try with categories that don't exist → May fail or ignore

---

## Test 13: View Article Details

### URL: `http://localhost:8001/app/generated-content/{id}`

**Steps:**
1. Click "View" button (eye icon) on any article
2. Infolist page loads
3. Scroll through sections
4. Verify all data displays

**Expected Results:**
- [ ] Read-only view of article
- [ ] Section: Content Overview
  - Slug (copyable)
  - Status badge
  - Primary keyword
  - Title
  - Meta title
  - Meta description
- [ ] Section: Performance Metrics
  - Word count (formatted with commas)
  - Tokens used (formatted)
  - Generation time (seconds)
  - Estimated cost (calculated from tokens)
- [ ] Section: Related Job
  - TI Job seed keyword
  - Job status badge
  - Page brief H1 suggestion (if available)
- [ ] Section: Article Content (collapsed by default)
  - Full HTML content rendered
  - Collapsible section
- [ ] Section: Error Details (only if FAILED status)
  - Error message displayed in red

**Calculate Cost:**
```
Estimated Cost = (tokens_used / 1000) × $0.015
Example: 2000 tokens = $0.0300
```

---

## Test 14: Delete Article

### URL: `http://localhost:8001/app/generated-content/{id}/edit`

**Steps:**
1. Navigate to Edit page
2. Click "Delete" button in header
3. Confirm deletion in dialog
4. Verify redirect to list
5. Verify article no longer in table

**Expected Results:**
- [ ] Delete button visible in header (red)
- [ ] Confirmation dialog appears
- [ ] Dialog warns about permanent deletion
- [ ] Clicking "Delete" removes article
- [ ] Success notification appears
- [ ] Redirected to list page
- [ ] Article no longer visible in table
- [ ] Related data cleaned up (cascade delete)

**Warning:** This is permanent! Test with non-critical data.

---

## Test 15: Sorting Columns

### URL: `http://localhost:8001/app/generated-content`

**Steps:**
1. Click column header "Title"
2. Observe sort order (A-Z)
3. Click again for reverse sort (Z-A)
4. Try other sortable columns: Status, Word Count, Created At

**Expected Results:**
- [ ] Clicking header sorts column
- [ ] Arrow icon indicates sort direction (↑ ↓)
- [ ] Second click reverses order
- [ ] Table updates without page reload
- [ ] Default sort: Created At DESC (newest first)

---

## Test 16: Pagination

### URL: `http://localhost:8001/app/generated-content?page=2`

**Steps:**
1. Generate >10 articles (or check if they exist)
2. Observe pagination controls at bottom
3. Click "Next" button
4. Click page number "2"
5. Click "Previous" button

**Expected Results:**
- [ ] Pagination shows if >10 articles
- [ ] Shows: "Showing X to Y of Z results"
- [ ] Page numbers clickable
- [ ] Next/Previous buttons work
- [ ] URL updates with ?page=X
- [ ] Table content changes per page

---

## Test 17: Empty State

### URL: `http://localhost:8001/app/generated-content` (with no data)

**Steps:**
1. Clear all generated content (or use test tenant with none)
2. Navigate to Generated Content
3. Observe empty state

**Expected Results:**
- [ ] Empty state message displays
- [ ] "No generated content yet" or similar
- [ ] "Create" button visible
- [ ] No table headers/rows shown
- [ ] Friendly instructions

---

## Test 18: Mobile Responsiveness

### URL: `http://localhost:8001/app/generated-content`

**Steps:**
1. Open browser DevTools (F12)
2. Toggle device toolbar (mobile view)
3. Try iPhone SE (375px width)
4. Try iPad (768px width)
5. Test all interactions in mobile view

**Expected Results:**
- [ ] Table adapts to mobile (may stack or scroll)
- [ ] Navigation menu collapses to hamburger
- [ ] Buttons remain tappable (44px min size)
- [ ] Modal fits screen width
- [ ] Forms remain usable
- [ ] No horizontal overflow scrolling

---

## Test 19: Performance

### URL: `http://localhost:8001/app/generated-content`

**Steps:**
1. Open browser DevTools → Network tab
2. Hard refresh page (Ctrl+Shift+R)
3. Observe load time
4. Check for slow queries (Telescope if installed)

**Expected Results:**
- [ ] Page loads in < 2 seconds
- [ ] No >1s database queries
- [ ] Images optimized (if any)
- [ ] CSS/JS bundled and minified
- [ ] No 404 errors in console

**Lighthouse Scores (optional):**
- Performance: >80
- Accessibility: >90
- Best Practices: >90
- SEO: >90

---

## Test 20: Error Handling

### Test Invalid URL

**URL:** `http://localhost:8001/app/generated-content/99999`

**Expected Results:**
- [ ] 404 error page displays
- [ ] Friendly error message
- [ ] Link back to list page
- [ ] No stack trace visible (unless debug mode)

### Test Server Error (simulate)

**Steps:**
1. Temporarily break database connection
2. Try to load page
3. Observe error handling

**Expected Results:**
- [ ] 500 error page displays
- [ ] Generic error message (not exposing internals)
- [ ] Error logged to Laravel logs
- [ ] Sentry notification (if configured)

---

## Test 21: Accessibility (a11y)

### URL: `http://localhost:8001/app/generated-content`

**Steps:**
1. Use keyboard only (no mouse)
2. Tab through all elements
3. Test screen reader (optional: NVDA/JAWS)
4. Run axe DevTools extension

**Expected Results:**
- [ ] Can Tab to all interactive elements
- [ ] Focus indicators visible
- [ ] Enter/Space activates buttons
- [ ] Escape closes modals
- [ ] No keyboard traps
- [ ] ARIA labels present where needed
- [ ] Color contrast passes WCAG AA
- [ ] All images have alt text

---

## Test 22: Concurrent Actions

### URL: `http://localhost:8001/app/generated-content`

**Steps:**
1. Open two browser windows side-by-side
2. Login to same account in both
3. Edit same article in both windows
4. Save from Window 1
5. Save from Window 2
6. Observe result

**Expected Results:**
- [ ] Last save wins (no merge conflicts)
- [ ] No data corruption
- [ ] May show stale data warning (optional)

---

## Test 23: Browser Compatibility

Test in multiple browsers:
- [ ] Chrome/Edge (Chromium)
- [ ] Firefox
- [ ] Safari (Mac/iOS)

**Expected Results:**
- All features work consistently
- No JavaScript errors
- Layout identical or gracefully degraded

---

## Test 24: Data Integrity

### URL: `http://localhost:8001/app/generated-content`

**Steps:**
1. Note word count of an article
2. Edit article content (add/remove words)
3. Save
4. Verify word count DOES NOT auto-update
   (Word count set at generation time, not dynamic)

**Expected Results:**
- [ ] Word count field stores original generated value
- [ ] Editing content doesn't recalculate word count
- [ ] This is by design (shows original generation stats)

---

## QUICK REFERENCE: Test Checklist

Copy this checklist for quick manual testing sessions:

```
[ ] System verification passed
[ ] Queue worker running
[ ] FastAPI service running
[ ] Can login to /app
[ ] View generated content table
[ ] Search works
[ ] Status filter works
[ ] TI Job filter works
[ ] Date range filter works
[ ] Preview modal opens and displays correctly
[ ] Export as HTML downloads and renders
[ ] Export as Markdown downloads with frontmatter
[ ] Bulk export creates ZIP with multiple files
[ ] Edit article and save changes
[ ] Publish to WordPress (if WP configured)
[ ] View article details page
[ ] Delete article (confirm and verify)
[ ] Sorting columns works
[ ] Pagination works (if >10 articles)
[ ] Empty state displays (no data)
[ ] Mobile responsive design
[ ] Performance acceptable (<2s load)
[ ] Error pages display correctly
[ ] Keyboard navigation works
[ ] No console errors
```

---

## COMMON ISSUES & SOLUTIONS

### Issue: "No generated content" but I created a TI job

**Solution:**
- Check if job completed: `/app/ti-jobs`
- Check queue worker is running: `php artisan queue:work`
- Check `generated_contents` table: `php artisan tinker` → `\App\Models\GeneratedContent::count()`

### Issue: Preview modal shows broken HTML

**Solution:**
- Check `content` field has valid HTML
- Verify no unclosed tags
- Check browser console for errors

### Issue: WordPress publish fails with 401

**Solution:**
- Verify `wp_username` and `wp_app_password` in Website model
- Generate new application password in WordPress
- Test credentials with curl

### Issue: Export downloads empty file

**Solution:**
- Check article status is COMPLETE
- Verify `content` field not NULL
- Check storage permissions: `storage/app/exports/` writable

---

## REPORTING BUGS

When reporting issues, include:
1. **URL** where issue occurred
2. **Steps to reproduce**
3. **Expected result** vs **Actual result**
4. **Screenshots** if visual issue
5. **Browser** and version
6. **Console errors** (F12 → Console tab)
7. **Network errors** (F12 → Network tab)

---

**Testing Complete!** ✅

If all tests pass, the Content Management UI is production-ready!
