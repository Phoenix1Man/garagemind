<?php

namespace App\Models;

use App\Enums\DocumentCategory;
use Database\Factories\TechnicalDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'uploaded_by', 'title', 'category', 'make', 'model',
    'year_from', 'year_to', 'content',
])]
class TechnicalDocument extends Model
{
    /** @use HasFactory<TechnicalDocumentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'category' => DocumentCategory::class,
            'year_from' => 'integer',
            'year_to' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
