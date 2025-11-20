<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageContent extends Model
{
    public $timestamps = false;

    protected $table = 'page_content';

    protected $fillable = [
        'page_id',
        'raw_html',
        'extracted_text',
        'headings',
        'images',
        'links',
        'schema_markup',
    ];

    protected $casts = [
        'headings' => 'array',
        'images' => 'array',
        'links' => 'array',
        'schema_markup' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Get the page that owns this content
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }
}
