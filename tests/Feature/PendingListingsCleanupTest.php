<?php

namespace Tests\Feature;

use App\Models\Listing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Correctif ponctuel du 11/12/2026 (voir migration
 * `2026_12_11_100000_fix_and_dedupe_pending_listings` et
 * TECHNICAL_DOCUMENTATION.md §104) : des fiches annuaire "en attente de
 * validation" migrées depuis l'ancien site s'affichaient à tort "payant"
 * (aucun paiement réel) et étaient en doublon (même titre+téléphone, legacy
 * jamais nettoyée). Même convention que
 * ListingPaymentTest::test_a_legacy_paid_listing_with_no_premium_until_is_repaired_by_the_backfill_migration() :
 * `(require database_path(...))->up()` plutôt qu'un vrai `php artisan migrate`,
 * pour tester cette migration de correction isolément.
 */
class PendingListingsCleanupTest extends TestCase
{
    use RefreshDatabase;

    protected function runMigration(): void
    {
        (require database_path('migrations/2026_12_11_100000_fix_and_dedupe_pending_listings.php'))->up();
    }

    protected function makeListing(array $overrides = []): Listing
    {
        return Listing::withoutEvents(fn () => Listing::create(array_merge([
            'title' => 'Boulangerie du quartier',
            'slug' => 'boulangerie-cleanup-'.uniqid(),
            'status' => 'pending',
            'tier' => 'free',
        ], $overrides)));
    }

    public function test_a_pending_listing_wrongly_marked_paid_is_reset_to_free(): void
    {
        $listing = $this->makeListing(['tier' => 'paid', 'paid_at' => now(), 'premium_until' => now()->addYear()]);

        $this->runMigration();

        $listing->refresh();
        $this->assertSame('free', $listing->tier);
        $this->assertNull($listing->paid_at);
        $this->assertNull($listing->premium_until);
    }

    public function test_a_published_paid_listing_is_left_untouched(): void
    {
        $listing = $this->makeListing([
            'status' => 'published', 'tier' => 'paid', 'paid_at' => now(), 'premium_until' => now()->addYear(),
        ]);

        $this->runMigration();

        $listing->refresh();
        $this->assertSame('paid', $listing->tier);
        $this->assertNotNull($listing->paid_at);
        $this->assertNotNull($listing->premium_until);
    }

    public function test_duplicate_pending_listings_are_deduplicated_keeping_the_most_complete_one(): void
    {
        $sparse1 = $this->makeListing(['title' => 'Chez Paul', 'phone' => '0600000000', 'legacy_id' => 10]);
        $complete = $this->makeListing([
            'title' => 'Chez Paul', 'phone' => '0600000000', 'legacy_id' => 11,
            'description' => 'Un bon petit resto', 'address' => '1 rue de Toulouse', 'email' => 'paul@example.test',
        ]);
        $sparse2 = $this->makeListing(['title' => 'Chez Paul', 'phone' => '0600000000', 'legacy_id' => 12]);

        $this->runMigration();

        $this->assertFalse($complete->fresh()->trashed());
        $this->assertTrue($sparse1->fresh()->trashed());
        $this->assertTrue($sparse2->fresh()->trashed());
    }

    public function test_duplicates_with_equal_completeness_keep_the_lowest_legacy_id(): void
    {
        $first = $this->makeListing(['title' => 'Chez Jean', 'phone' => '0611111111', 'legacy_id' => 5]);
        $second = $this->makeListing(['title' => 'Chez Jean', 'phone' => '0611111111', 'legacy_id' => 6]);

        $this->runMigration();

        $this->assertFalse($first->fresh()->trashed());
        $this->assertTrue($second->fresh()->trashed());
    }

    public function test_a_pending_listing_without_duplicates_is_untouched(): void
    {
        $listing = $this->makeListing(['title' => 'Unique Shop', 'phone' => '0699999999']);

        $this->runMigration();

        $this->assertNotNull($listing->fresh());
    }

    public function test_running_the_migration_twice_does_not_delete_the_kept_listing(): void
    {
        $this->makeListing(['title' => 'Chez Marie', 'phone' => '0622222222', 'legacy_id' => 1]);
        $kept = $this->makeListing(['title' => 'Chez Marie', 'phone' => '0622222222', 'legacy_id' => 2]);

        $this->runMigration();
        $this->runMigration();

        $this->assertNotNull($kept->fresh());
    }
}
