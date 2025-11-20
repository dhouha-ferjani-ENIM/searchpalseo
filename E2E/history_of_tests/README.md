# E2E Test History

This directory contains historical records of all End-to-End tests performed on the SearchPal WordPress integration.

## Directory Structure

```
history_of_tests/
├── README.md (this file)
├── [site]_[date]_[time]/
│   ├── TEST_REPORT.md          # Detailed test report
│   ├── test_config.json        # Test configuration
│   ├── pages_saved.json        # Pages fetched and saved
│   ├── seo_issues.json         # SEO issues detected
│   ├── issues_summary.json     # Summary of issues
│   └── database_snapshot.json  # Complete database state
```

## Naming Convention

Test directories follow this pattern:
```
[website-domain]_[YYYY-MM-DD]_[HHMMSS]/
```

**Example:** `ma.tt_2025-11-14_134800`
- Website: https://ma.tt
- Date: November 14, 2025
- Time: 13:48:00 UTC

## File Descriptions

### TEST_REPORT.md
Comprehensive markdown report containing:
- Test metadata and configuration
- Step-by-step execution details
- Performance metrics
- Results summary
- Recommendations

### test_config.json
Test configuration including:
```json
{
  "test_id": "ma.tt_2025-11-14_134800",
  "tenant_id": "matt-test",
  "website_url": "https://ma.tt",
  "test_timestamp": "2025-11-14T13:48:00Z",
  "posts_fetched": 10,
  "issues_found": 108
}
```

### pages_saved.json
Array of pages fetched from WordPress:
```json
[
  {
    "id": 1,
    "url": "https://example.com/post",
    "title": "Post Title",
    "word_count": 500,
    "seo_score": 85
  }
]
```

### seo_issues.json
Array of SEO issues detected:
```json
[
  {
    "id": 1,
    "issue_type": "meta_description_length",
    "severity": "warning",
    "title": "Meta description too long",
    "page_url": "https://example.com/page"
  }
]
```

### issues_summary.json
Aggregated statistics:
```json
{
  "total": 108,
  "by_severity": {
    "critical": 43,
    "warning": 60,
    "info": 5
  },
  "by_type": {
    "meta_description_length": 41,
    "thin_content": 34
  }
}
```

### database_snapshot.json
Complete database state including:
- Website metadata
- Statistics (pages, issues, content)
- Sample records

## Test Index

| Test ID | Date | Website/Integration | Status | Records | Duration |
|---------|------|---------------------|--------|---------|----------|
| ma.tt_2025-11-14_134800 | 2025-11-14 13:48 | WordPress: https://ma.tt | ✅ PASSED | 10 pages, 108 issues | 7.16s |
| gsc_integration_2025-11-14_145257 | 2025-11-14 14:52 | GSC: https://example.com | ✅ PASSED | 10 keywords, 20 rankings | 0.82s |

## Usage

### Running Tests
```bash
php E2E/test_techcrunch_e2e.php
```

### Exporting Data
```bash
php E2E/export_test_data.php [tenant-id] [output-directory]
```

### Example
```bash
php E2E/export_test_data.php matt-test E2E/history_of_tests/ma.tt_2025-11-14_134800
```

## Analysis

### Viewing Test Reports
Open any `TEST_REPORT.md` file in a markdown viewer or editor.

### Analyzing JSON Data
Use any JSON viewer/processor:
```bash
# View pages
cat ma.tt_2025-11-14_134800/pages_saved.json | jq '.'

# Count issues by severity
cat ma.tt_2025-11-14_134800/issues_summary.json | jq '.by_severity'

# Get high-severity issues
cat ma.tt_2025-11-14_134800/seo_issues.json | jq '[.[] | select(.severity == "critical")]'
```

## Retention Policy

- Keep all test results for 90 days
- Archive monthly summaries
- Critical tests (before major releases) kept indefinitely

## Notes

- All tests are run in isolated tenant databases
- Tenant databases can be cleaned up after export
- JSON files are formatted with pretty-print for readability
- All timestamps in ISO 8601 format (UTC)

## Contact

For questions about test data or analysis:
- Review `PROJECT_PLAN.md` for testing strategy
- Check `documentation/` for architecture details
