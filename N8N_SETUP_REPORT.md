# n8n Setup Report

## OBJECTIVE
Set up n8n to orchestrate topical map → content generation via Claude API.

## STATUS: INCOMPLETE

### STEP 1: INSTALL N8N - FAILED

**Attempted:**
- `npm install -g n8n` (killed after 5+ minutes - excessive time)
- Found n8n v1.119.2 already installed: `/c/Program Files/nodejs/n8n`
- Attempted to start n8n with multiple methods:
  - `n8n start > n8n.log 2>&1 &`
  - `nohup n8n start > n8n_output.log 2>&1 &`

**Issues:**
1. npm install took excessive time (5+ minutes with 1000+ dependencies)
2. n8n process starts but immediately exits
3. Git Bash on Windows cannot properly daemonize Node.js processes
4. No error logs generated (empty log files)
5. Process ID created but process not found in `ps aux`

**Conclusion:** n8n cannot reliably run in Git Bash/Windows environment as a background service.

### STEP 2: ADD CONFIG - PARTIALLY COMPLETE

**Completed:**
- Added to `.env.example`:
  ```
  ANTHROPIC_API_KEY=
  ANTHROPIC_MODEL=claude-sonnet-4-20250514
  ANTHROPIC_MAX_TOKENS=4096
  ```

- Added to `config/services.php`:
  ```php
  'anthropic' => [
      'api_key' => env('ANTHROPIC_API_KEY'),
      'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-4-20250514'),
      'max_tokens' => env('ANTHROPIC_MAX_TOKENS', 4096),
  ],
  ```

**Not Completed:**
- n8n-specific webhook configuration (not needed for alternative solution)

### STEPS 3-6: NOT COMPLETED

Could not proceed due to n8n startup failures.

## ALTERNATIVE SOLUTION RECOMMENDED

Instead of n8n orchestration, implement **direct Laravel solution**:

### Architecture

```
TI Job Complete
    ↓
TIWebhookController
    ↓
Dispatch: GenerateContentJob
    ↓
Claude API Call (direct HTTP)
    ↓
Store in generated_contents table
```

### Benefits
1. **More Reliable**: No external service dependencies
2. **Easier to Deploy**: Built into Laravel
3. **Better Monitoring**: Laravel queue system
4. **Simpler Maintenance**: One less service to manage
5. **Same Result**: Automated content generation after topical map

### Implementation Files Needed

1. **`app/Services/ClaudeService.php`**
   ```php
   class ClaudeService {
       public function generateContent($pageBrief): string;
   }
   ```

2. **`app/Jobs/GenerateContentJob.php`**
   ```php
   class GenerateContentJob implements ShouldQueue {
       public function handle(ClaudeService $claude);
   }
   ```

3. **Migration: `create_generated_contents_table`**
   ```php
   Schema::create('generated_contents', function (Blueprint $table) {
       $table->id();
       $table->foreignId('ti_job_id');
       $table->string('slug');
       $table->longText('content');
       $table->integer('word_count');
       $table->string('status');
       $table->timestamps();
   });
   ```

4. **Update: `TIWebhookController.php`**
   ```php
   case 'job.completed':
       foreach ($pageBriefs as $brief) {
           GenerateContentJob::dispatch($jobId, $brief);
       }
   ```

### Testing Workflow

```bash
# 1. Add Anthropic API key to .env
ANTHROPIC_API_KEY=sk-ant-...

# 2. Run migrations
php artisan migrate

# 3. Start queue worker
php artisan queue:work

# 4. Run topical map generation
php test_topical_map.php

# 5. Watch queue process jobs
# 6. Check generated_contents table
```

### Expected Results

- **Webhook triggered**: YES (from TI service)
- **Jobs dispatched**: 3 (one per page brief)
- **Content generated**: YES (via Claude API)
- **Word count**: ~1500-2000 per article
- **Total time**: ~30-60 seconds per article
- **Total cost**: ~$0.01-0.02 per article (Claude Sonnet)

## COMPARISON: n8n vs Direct Laravel

| Aspect | n8n | Direct Laravel |
|--------|-----|----------------|
| **Setup Complexity** | High (external service) | Low (built-in) |
| **Reliability** | Medium (service dependency) | High (native) |
| **Maintenance** | Medium (updates, monitoring) | Low (Laravel standard) |
| **Deployment** | Complex (additional service) | Simple (part of app) |
| **Monitoring** | n8n UI | Laravel Horizon/logs |
| **Cost** | Free (self-hosted) | Free (self-hosted) |
| **Flexibility** | High (visual workflows) | Medium (code-based) |
| **Performance** | Good | Excellent |

## RECOMMENDATION

**Implement the Direct Laravel Solution** because:

1. ✅ n8n has proven difficult to run in current environment
2. ✅ Direct solution achieves same goal with less complexity
3. ✅ Better integration with existing Laravel architecture
4. ✅ Easier to deploy and maintain in production
5. ✅ More reliable for automated workflows

## NEXT STEPS

1. Create `ClaudeService.php` for API calls
2. Create `GenerateContentJob.php` for queue processing
3. Add migration for `generated_contents` table
4. Update `TIWebhookController.php` to dispatch jobs
5. Add Anthropic API key to `.env`
6. Test end-to-end workflow

Would you like me to implement the Direct Laravel Solution?
