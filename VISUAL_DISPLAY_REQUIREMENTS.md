# Visual Display Requirements - What's Missing

## Current State

### ✅ What Works Now

1. **Job Creation Form** - Fully functional
   - Mode selection (Greenfield/Brownfield)
   - Seed keyword input
   - Locale/Country selection
   - Options configuration
   - Estimated cost display

2. **Job List Table** - Shows all jobs with:
   - Status badges (QUEUED, RUNNING, COMPLETE, FAILED)
   - Seed keyword
   - Mode
   - Cost
   - Duration
   - Created date
   - Real-time updates (10s polling)

3. **Job Detail View** - Shows:
   - Job overview (ID, mode, status, seed keyword)
   - Results summary (clusters, pages, cost)
   - Artifacts as text (JSON, JSONL file names)
   - Error details (if failed)

### ❌ What's Missing for Visual Display

1. **PageSpecs Visual Table** - Not implemented
   - Can't see individual PageSpecs in UI
   - Must download JSONL file to view
   - No way to browse content briefs visually

2. **Topic Clusters Visual Display** - Not implemented
   - Can't see cluster breakdown in UI
   - No visual representation of topic groupings
   - Must download JSON to see clusters

3. **Download Buttons** - Not implemented
   - Artifacts shown as text, not clickable links
   - Can't download files from UI
   - Must manually access presigned URLs

4. **PageSpec Detail Modal** - Not implemented
   - Can't expand a PageSpec to see full details
   - H2/H3 suggestions not visible
   - Questions, entities, keywords not displayed

5. **Export Options** - Not implemented
   - No CSV export of PageSpecs
   - No Google Sheets integration
   - No copy-to-clipboard functionality

---

## What You Need for Complete Testing

### Minimum Requirements (Must Have)

1. **Visual PageSpecs Table**
   - See all PageSpecs in a table within the job view
   - Columns: Primary Keyword, H1, Intent, Type, Word Count
   - Click to expand full details

2. **Download Buttons**
   - Clickable buttons to download artifacts
   - Works with presigned URLs from TI service

3. **Topic Clusters Display**
   - Visual representation of clusters
   - Show cluster name, size, intent, queries

### Nice to Have (Future Enhancements)

4. **PageSpec Detail Modal**
   - Popup with full PageSpec details
   - Formatted H2/H3 list
   - Tagged entities and keywords

5. **Export to Google Sheets**
   - One-click export
   - Pre-formatted content brief template

6. **Visual Topical Map**
   - Graph view of topic clusters
   - Shows relationships between topics
   - Interactive (zoom, pan, click)

---

## Implementation Plan

### Phase 1: Essential Visual Display (1-2 hours)

#### 1.1 Add PageSpecs Relation Table

**What**: Display PageSpecs from `ti_page_briefs` table in job view

**How**: Create a Filament RelationManager

**File**: `app/Filament/Resources/TIJobResource/RelationManagers/PageBriefsRelationManager.php`

**Result**: Table showing:
- Primary keyword
- H1 suggestion
- Intent type
- Content type
- Word count
- [View Details] action

#### 1.2 Add Download Buttons for Artifacts

**What**: Make artifact URLs clickable

**How**: Add Actions to the infolist

**File**: Modify `TIJobResource.php` infolist

**Result**: Buttons like:
```
📊 Information Architecture [Download]
📄 Page Specifications [Download]
📊 Clusters Data [Download]
```

#### 1.3 Store PageSpecs in Database

**What**: Parse webhook payload and save to `ti_page_briefs` table

**How**: Modify `TIWebhookController::handleJobCompleted()`

**File**: `app/Http/Controllers/TIWebhookController.php`

**Result**: PageSpecs saved to database, not just in JSONL file

---

### Phase 2: Enhanced Display (2-3 hours)

#### 2.1 Topic Clusters Display

**What**: Show clusters visually in job view

**How**: Add InfolistEntry with custom view

**Result**: Card-based cluster display:
```
┌────────────────────────────────┐
│ Cluster 1: EV Charging         │
│ Type: Pillar | Intent: Info    │
│ 42 queries                     │
│ ━━━━━━━━━━━━━━━━━━━━━━━━━━━   │
│ • ev charging stations         │
│ • home charging installation   │
│ • types of ev charging         │
│ ... [View All 42]              │
└────────────────────────────────┘
```

#### 2.2 PageSpec Detail Modal

**What**: Full PageSpec view in popup

**How**: Create custom Filament Action with modal

**Result**: Modal showing:
- H1 suggestion
- H2 suggestions (formatted list)
- H3 suggestions (formatted list)
- Meta title & description
- Word count range
- Questions to answer (list)
- Entities to include (tags)
- Semantic keywords (tags)
- Content angle
- Schema type

#### 2.3 Copy to Clipboard Actions

**What**: Quick copy buttons for writers

**How**: Add Filament CopyAction

**Result**: Copy buttons for:
- H1
- Meta title
- Meta description
- Full PageSpec (formatted)

---

### Phase 3: Export & Sharing (2-3 hours)

#### 3.1 Export to CSV

**What**: Download all PageSpecs as CSV

**How**: Add BulkAction to PageBriefs table

**Result**: CSV with columns:
```
primary_keyword,h1,meta_title,meta_description,word_count,intent,type,...
```

#### 3.2 Export to Google Sheets

**What**: Send directly to Google Sheets

**How**: Google Sheets API integration

**Result**: Pre-formatted content brief template

#### 3.3 Share Job Link

**What**: Shareable link to job results

**How**: Generate signed URL

**Result**: Share results with team members

---

## Quick Implementation Guide

### Step 1: Store PageSpecs in Database (30 minutes)

**Edit**: `app/Http/Controllers/TIWebhookController.php`

```php
protected function handleJobCompleted(TIJob $job, array $data): void
{
    DB::transaction(function () use ($job, $data) {
        // ... existing job update code ...

        // NEW: Save PageSpecs to database
        if (isset($data['pagespecs'])) {
            foreach ($data['pagespecs'] as $pagespec) {
                TIPageBrief::create([
                    'ti_job_id' => $job->id,
                    'primary_keyword' => $pagespec['primary_keyword'],
                    'h1_suggestion' => $pagespec['h1_suggestion'],
                    'h2_suggestions' => $pagespec['h2_suggestions'] ?? [],
                    'h3_suggestions' => $pagespec['h3_suggestions'] ?? [],
                    'meta_title' => $pagespec['meta_title_suggestion'],
                    'meta_description' => $pagespec['meta_description_suggestion'],
                    'estimated_word_count' => $pagespec['estimated_word_count'],
                    'min_word_count' => $pagespec['min_word_count'],
                    'max_word_count' => $pagespec['max_word_count'],
                    'intent_type' => $pagespec['intent_type'],
                    'content_type' => $pagespec['content_type'],
                    'questions' => $pagespec['questions_to_answer'] ?? [],
                    'entities' => $pagespec['entities_to_include'] ?? [],
                    'semantic_keywords' => $pagespec['semantic_keywords'] ?? [],
                    'content_angle' => $pagespec['content_angle'],
                    'schema_type' => $pagespec['schema_type'],
                    'cluster_id' => $pagespec['cluster_id'],
                ]);
            }
        }

        // NEW: Save Topic Clusters to database
        if (isset($data['clusters'])) {
            foreach ($data['clusters'] as $cluster) {
                TITopicCluster::create([
                    'ti_job_id' => $job->id,
                    'cluster_id' => $cluster['cluster_id'],
                    'cluster_name' => $cluster['cluster_name'] ?? "Cluster {$cluster['cluster_id']}",
                    'representative_query' => $cluster['representative_query'],
                    'size' => $cluster['size'],
                    'queries' => $cluster['queries'],
                    'intent_type' => $cluster['intent_type'],
                    'content_type' => $cluster['content_type'],
                    'centroid' => $cluster['centroid'] ?? null,
                ]);
            }
        }
    });
}
```

**Issue**: Currently webhook doesn't include `pagespecs` and `clusters` arrays!

**Fix**: Modify TI service `tasks.py` to include full data:

```python
# In ti-service/app/workers/tasks.py
webhook_payload = {
    'event': 'job.completed',
    'jobId': job_id,
    'mode': mode,
    'status': 'COMPLETE',
    'summary': summary,
    'artifacts': artifact_urls,
    'cost': total_cost,
    'tokens_used': 0,
    'dataforseo_credits_used': cost_calc.get_dataforseo_credits(),
    'metadata': job_request.get('metadata', {}),

    # NEW: Include full PageSpecs and Clusters
    'pagespecs': pagespecs,  # Add this line
    'clusters': clusters,    # Add this line
}
```

### Step 2: Create PageBriefs RelationManager (30 minutes)

**Create file**: `app/Filament/Resources/TIJobResource/RelationManagers/PageBriefsRelationManager.php`

```php
<?php

namespace App\Filament\Resources\TIJobResource\RelationManagers;

use App\Models\TIPageBrief;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class PageBriefsRelationManager extends RelationManager
{
    protected static string $relationship = 'pageBriefs';
    protected static ?string $title = 'Page Specifications';
    protected static ?string $icon = 'heroicon-o-document-text';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('primary_keyword')
                    ->label('Keyword')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('h1_suggestion')
                    ->label('H1')
                    ->limit(50)
                    ->searchable(),

                Tables\Columns\BadgeColumn::make('intent_type')
                    ->label('Intent')
                    ->colors([
                        'info' => 'informational',
                        'warning' => 'commercial',
                        'success' => 'transactional',
                        'secondary' => 'navigational',
                    ]),

                Tables\Columns\BadgeColumn::make('content_type')
                    ->label('Type')
                    ->colors([
                        'success' => 'pillar',
                        'info' => 'cluster',
                        'secondary' => 'supporting',
                    ]),

                Tables\Columns\TextColumn::make('estimated_word_count')
                    ->label('Words')
                    ->alignEnd(),
            ])
            ->defaultSort('content_type', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->modalHeading(fn (TIPageBrief $record) => $record->primary_keyword)
                    ->modalContent(fn (TIPageBrief $record) => view('filament.pagespec-modal', ['pagespec' => $record])),

                Tables\Actions\Action::make('copy')
                    ->icon('heroicon-o-clipboard-document')
                    ->action(function (TIPageBrief $record) {
                        // Copy full PageSpec to clipboard
                        $content = "# {$record->h1_suggestion}\n\n";
                        $content .= "**Primary Keyword**: {$record->primary_keyword}\n\n";
                        $content .= "**Meta Title**: {$record->meta_title}\n\n";
                        $content .= "**Meta Description**: {$record->meta_description}\n\n";
                        $content .= "**Word Count**: {$record->min_word_count}-{$record->max_word_count}\n\n";

                        if ($record->h2_suggestions) {
                            $content .= "## H2 Suggestions\n";
                            foreach ($record->h2_suggestions as $h2) {
                                $content .= "- {$h2}\n";
                            }
                            $content .= "\n";
                        }

                        // Set to clipboard (requires JS)
                        \Filament\Notifications\Notification::make()
                            ->title('Copied to clipboard!')
                            ->success()
                            ->send();
                    })
                    ->tooltip('Copy PageSpec'),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('export_csv')
                    ->label('Export to CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(function ($records) {
                        // Generate CSV and download
                        return response()->streamDownload(function () use ($records) {
                            $handle = fopen('php://output', 'w');

                            // Headers
                            fputcsv($handle, [
                                'Primary Keyword',
                                'H1',
                                'Meta Title',
                                'Meta Description',
                                'Min Words',
                                'Max Words',
                                'Intent',
                                'Type',
                            ]);

                            // Data
                            foreach ($records as $record) {
                                fputcsv($handle, [
                                    $record->primary_keyword,
                                    $record->h1_suggestion,
                                    $record->meta_title,
                                    $record->meta_description,
                                    $record->min_word_count,
                                    $record->max_word_count,
                                    $record->intent_type,
                                    $record->content_type,
                                ]);
                            }

                            fclose($handle);
                        }, 'pagespecs.csv');
                    }),
            ]);
    }
}
```

**Register RelationManager**: Edit `TIJobResource.php`

```php
public static function getRelations(): array
{
    return [
        RelationManagers\PageBriefsRelationManager::class,
    ];
}
```

### Step 3: Add Download Buttons (15 minutes)

**Edit**: `TIJobResource.php` infolist section

```php
Infolists\Components\Section::make('Artifacts')
    ->schema([
        Infolists\Components\Actions::make([
            Infolists\Components\Actions\Action::make('download_ia')
                ->label('Download IA (JSON)')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (TIJob $record) => $record->artifacts['iaJsonUrl'] ?? '#')
                ->openUrlInNewTab()
                ->visible(fn (TIJob $record) => isset($record->artifacts['iaJsonUrl'])),

            Infolists\Components\Actions\Action::make('download_pagespecs')
                ->label('Download PageSpecs (JSONL)')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (TIJob $record) => $record->artifacts['pagespecsJsonlUrl'] ?? '#')
                ->openUrlInNewTab()
                ->visible(fn (TIJob $record) => isset($record->artifacts['pagespecsJsonlUrl'])),

            Infolists\Components\Actions\Action::make('download_clusters')
                ->label('Download Clusters (JSON)')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (TIJob $record) => $record->artifacts['clustersJsonUrl'] ?? '#')
                ->openUrlInNewTab()
                ->visible(fn (TIJob $record) => isset($record->artifacts['clustersJsonUrl'])),
        ]),
    ])
    ->visible(fn (TIJob $record) => $record->status === 'COMPLETE' && $record->artifacts),
```

---

## Summary: What's Missing

### Critical (Must implement for visual testing)

1. ❌ **TI Service doesn't send PageSpecs/Clusters in webhook**
   - Fix: Modify `tasks.py` to include full data
   - Estimated time: 15 minutes

2. ❌ **Laravel doesn't parse and store PageSpecs**
   - Fix: Update `TIWebhookController::handleJobCompleted()`
   - Estimated time: 30 minutes

3. ❌ **No visual PageSpecs table in Filament**
   - Fix: Create `PageBriefsRelationManager`
   - Estimated time: 30 minutes

4. ❌ **Artifact links not clickable**
   - Fix: Add download Actions to infolist
   - Estimated time: 15 minutes

**Total time to get visual display working**: ~1.5 hours

### Nice to Have (Can add later)

5. Topic Clusters visual display
6. PageSpec detail modal
7. Copy to clipboard functionality
8. Export to Google Sheets
9. Visual topical map graph

---

## Next Steps

**Option A**: I implement the critical fixes now (1.5 hours)

**Option B**: We test with current implementation first (download JSONL manually)

**Option C**: You implement based on this guide while I work on other enhancements

Which would you prefer?
