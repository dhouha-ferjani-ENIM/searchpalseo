/**
 * Direct DataForSEO API Test - Node.js Version
 * Tests the actual API response structure for related_searches
 */
import fs from 'fs';

// ===== CREDENTIALS - FROM .env =====
const DATAFORSEO_LOGIN = "admin@otospex.com";
const DATAFORSEO_PASSWORD = "a4837a8fce96df09";
// =====================================

const API_URL = "https://api.dataforseo.com";

class DataForSEOTester {
    constructor(login, password) {
        this.apiUrl = API_URL;
        const authToken = Buffer.from(`${login}:${password}`).toString('base64');
        this.headers = {
            'Authorization': `Basic ${authToken}`,
            'Content-Type': 'application/json'
        };
    }

    async testRelatedSearches(keyword = "camping tents") {
        console.log("\n" + "=".repeat(80));
        console.log(`TESTING RELATED SEARCHES FOR: '${keyword}'`);
        console.log("=".repeat(80) + "\n");

        // Prepare request
        const data = [{
            keyword: keyword,
            location_name: "United States",
            language_code: "en",
            depth: 10
        }];

        const url = `${this.apiUrl}/v3/serp/google/organic/live/advanced`;

        try {
            console.log(`Sending request to: ${url}`);

            const response = await fetch(url, {
                method: 'POST',
                headers: this.headers,
                body: JSON.stringify(data)
            });

            if (!response.ok) {
                throw new Error(`HTTP Error: ${response.status} ${response.statusText}`);
            }

            const result = await response.json();

            console.log(`\n✓ API call successful!`);
            console.log(`Status code: ${response.status}`);

            // Save full response to file
            fs.writeFileSync(
                'dataforseo_response_full.json',
                JSON.stringify(result, null, 2),
                'utf-8'
            );
            console.log(`✓ Full response saved to: dataforseo_response_full.json`);

            // Parse and analyze response
            this.analyzeResponse(result, keyword);

        } catch (error) {
            console.error(`✗ Error: ${error.message}`);
            if (error.stack) {
                console.error(error.stack);
            }
        }
    }

    analyzeResponse(result, keyword) {
        console.log(`\n${"=".repeat(80)}`);
        console.log(`ANALYZING RESPONSE STRUCTURE`);
        console.log(`${"=".repeat(80)}\n`);

        try {
            const tasks = result.tasks || [];
            if (tasks.length === 0) {
                console.log("✗ No tasks in response");
                return;
            }

            const task = tasks[0];
            console.log(`✓ Task status: ${task.status_code} - ${task.status_message}`);

            if (!task.result) {
                console.log("✗ No result in task");
                return;
            }

            const resultData = task.result[0];
            const items = resultData.items || [];
            console.log(`✓ Total SERP items: ${items.length}`);

            // Find related_searches item
            let relatedSearchesFound = false;

            for (let idx = 0; idx < items.length; idx++) {
                const item = items[idx];
                const itemType = item.type;

                if (itemType === 'related_searches') {
                    relatedSearchesFound = true;
                    console.log(`\n${"=".repeat(80)}`);
                    console.log(`RELATED SEARCHES ITEM FOUND!`);
                    console.log(`${"=".repeat(80)}\n`);

                    console.log(`Item index: ${idx}`);
                    console.log(`Item keys: ${Object.keys(item).join(', ')}`);
                    console.log(`Item type: ${item.type}`);

                    // Analyze the items array
                    const relatedItems = item.items || [];
                    console.log(`\nRelated items array:`);
                    console.log(`  - Type: ${Array.isArray(relatedItems) ? 'Array' : typeof relatedItems}`);
                    console.log(`  - Length: ${relatedItems.length}`);

                    // Analyze first few items in detail
                    console.log(`\n--- DETAILED ANALYSIS OF RELATED ITEMS ---`);
                    const maxItems = Math.min(5, relatedItems.length);

                    for (let i = 0; i < maxItems; i++) {
                        const related = relatedItems[i];
                        console.log(`\n  Item #${i}:`);
                        console.log(`    Type: ${typeof related}`);

                        if (typeof related === 'string') {
                            console.log(`    Value (STRING): '${related}'`);
                        } else if (typeof related === 'object' && related !== null) {
                            console.log(`    Keys: ${Object.keys(related).join(', ')}`);
                            console.log(`    Full data: ${JSON.stringify(related, null, 6)}`);

                            // Check for common fields
                            if (related.title) {
                                console.log(`    ✓ Has 'title': ${related.title}`);
                            }
                            if (related.url) {
                                console.log(`    ✓ Has 'url': ${related.url.substring(0, 50)}...`);
                            }
                            if (related.xpath) {
                                console.log(`    ✓ Has 'xpath': ${related.xpath}`);
                            }
                        } else {
                            console.log(`    UNEXPECTED TYPE: ${related}`);
                        }
                    }

                    if (relatedItems.length > maxItems) {
                        console.log(`\n  ... and ${relatedItems.length - maxItems} more items`);
                    }

                    // Save related_searches to separate file
                    fs.writeFileSync(
                        'dataforseo_related_searches.json',
                        JSON.stringify(item, null, 2),
                        'utf-8'
                    );
                    console.log(`\n✓ Related searches data saved to: dataforseo_related_searches.json`);
                }
            }

            if (!relatedSearchesFound) {
                console.log("\n✗ No related_searches item found in SERP results");
                console.log("\nAvailable item types:");
                items.forEach(item => {
                    console.log(`  - ${item.type}`);
                });
            }

        } catch (error) {
            console.error(`✗ Error analyzing response: ${error.message}`);
            if (error.stack) {
                console.error(error.stack);
            }
        }
    }
}

async function main() {
    console.log("\n" + "=".repeat(80));
    console.log("DataForSEO API Direct Test - Node.js Version");
    console.log("TESTING MULTIPLE KEYWORDS FOR CONSISTENCY");
    console.log("=".repeat(80) + "\n");

    const tester = new DataForSEOTester(DATAFORSEO_LOGIN, DATAFORSEO_PASSWORD);

    const keywords = ["ecomerce", "natural cosmetics"];
    const results = [];

    for (let i = 0; i < keywords.length; i++) {
        const keyword = keywords[i];
        console.log(`\n${"=".repeat(80)}`);
        console.log(`TEST ${i + 1} of ${keywords.length}: "${keyword}"`);
        console.log("=".repeat(80));

        await tester.testRelatedSearches(keyword);

        // Save results with keyword-specific filename
        const safeKeyword = keyword.replace(/\s+/g, '_');
        if (fs.existsSync('dataforseo_related_searches.json')) {
            const content = fs.readFileSync('dataforseo_related_searches.json', 'utf-8');
            fs.writeFileSync(`dataforseo_related_${safeKeyword}.json`, content, 'utf-8');

            const data = JSON.parse(content);
            const items = data.items || [];
            results.push({
                keyword: keyword,
                count: items.length,
                type: items.length > 0 ? typeof items[0] : 'N/A',
                sample: items.slice(0, 3)
            });
        }

        // Wait 2 seconds between requests to avoid rate limiting
        if (i < keywords.length - 1) {
            console.log("\n⏳ Waiting 2 seconds before next request...");
            await new Promise(resolve => setTimeout(resolve, 2000));
        }
    }

    console.log("\n" + "=".repeat(80));
    console.log("ALL TESTS COMPLETE - SUMMARY");
    console.log("=".repeat(80));

    console.log("\n📊 RESULTS COMPARISON:\n");
    results.forEach((result, idx) => {
        console.log(`${idx + 1}. "${result.keyword}"`);
        console.log(`   ├─ Related searches found: ${result.count}`);
        console.log(`   ├─ Data type: ${result.type}`);
        console.log(`   └─ Samples:`);
        result.sample.forEach((s, i) => {
            console.log(`      ${i + 1}. "${s}"`);
        });
        console.log();
    });

    console.log("\n" + "=".repeat(80));
    console.log("CONSISTENCY CHECK");
    console.log("=".repeat(80));

    const allStrings = results.every(r => r.type === 'string');
    const allHaveData = results.every(r => r.count > 0);

    if (allStrings && allHaveData) {
        console.log("\n✅ PASS: All keywords returned STRING arrays");
        console.log("✅ PASS: All keywords returned multiple related searches");
        console.log("\n🎯 CONCLUSION: DataForSEO API consistently returns plain STRINGS");
        console.log("              Current code (string handling) is CORRECT!");
    } else {
        console.log("\n⚠️  WARNING: Inconsistent results detected");
        if (!allStrings) console.log("   - Mixed data types found");
        if (!allHaveData) console.log("   - Some keywords returned no data");
    }

    console.log("\n📁 Files created:");
    console.log("  1. dataforseo_related_ecomerce.json");
    console.log("  2. dataforseo_related_natural_cosmetics.json");
}

main().catch(console.error);
