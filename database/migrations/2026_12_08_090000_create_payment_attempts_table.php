<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historique des tentatives de paiement Stripe (demande client, 08/12/2026 :
 * "je voudrais un log si le paiement avait été bloqué ou pas") — voir
 * App\Models\PaymentAttempt et TECHNICAL_DOCUMENTATION.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->nullable()->constrained()->nullOnDelete();
            $table->string('origin')->nullable();
            $table->string('status');
            $table->string('listing_title')->nullable();
            $table->string('email')->nullable();
            $table->string('stripe_checkout_session_id')->nullable()->index();
            $table->unsignedInteger('amount_cents')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_attempts');
    }
};
