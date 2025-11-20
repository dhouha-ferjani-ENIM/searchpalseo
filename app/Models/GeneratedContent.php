<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeneratedContent extends Model
{
    protected $fillable = [
        'ti_job_id',
        'page_brief_id',
        'slug',
        'title',
        'meta_title',
        'meta_description',
        'primary_keyword',
        'content',
        'word_count',
        'tokens_used',
        'generation_time',
        'status',
        'error_message',
    ];

    protected $casts = [
        'word_count' => 'integer',
        'tokens_used' => 'integer',
        'generation_time' => 'decimal:2',
    ];

    /**
     * Default attribute values
     */
    protected $attributes = [
        'status' => 'PENDING',
        'word_count' => 0,
        'tokens_used' => 0,
        'generation_time' => 0,
    ];

    /**
     * Get the page brief that this content was generated from
     */
    public function pageBrief(): BelongsTo
    {
        return $this->belongsTo(TIPageBrief::class, 'page_brief_id', 'id');
    }

    /**
     * Get the TI job this content belongs to
     */
    public function tiJob(): BelongsTo
    {
        return $this->belongsTo(TIJob::class, 'ti_job_id', 'id');
    }
}
