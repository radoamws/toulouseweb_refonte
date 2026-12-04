<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Alerte email sur la recherche unifiée — voir migration
 * `create_search_alerts_table` et App\Services\Search\UnifiedSearchService.
 * Même principe qu'App\Models\NewsletterSubscriber (pas de compte, un
 * unsubscribe_token suffit).
 */
class SearchAlert extends Model
{
    protected $fillable = ['email', 'query', 'status', 'unsubscribe_token', 'last_checked_at'];

    protected $casts = [
        'last_checked_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $alert) {
            if (! $alert->unsubscribe_token) {
                $alert->unsubscribe_token = Str::random(48);
            }
            if (! $alert->status) {
                $alert->status = 'active';
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function unsubscribe(): void
    {
        $this->update(['status' => 'unsubscribed']);
    }
}
