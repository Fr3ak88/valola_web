<?php

namespace App\Traits;

use App\Models\Document\Document;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait InteractsWithDocuments
{
    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }
}
