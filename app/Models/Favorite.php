<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Favori d'un compte éditeur sur un contenu public (Listing/Event/News/
 * Classified) — voir migration `create_favorites_table`.
 */
class Favorite extends Model
{
    protected $fillable = ['editor_id', 'favoritable_type', 'favoritable_id'];

    public function editor(): BelongsTo
    {
        return $this->belongsTo(Editor::class);
    }

    public function favoritable(): MorphTo
    {
        return $this->morphTo();
    }
}
