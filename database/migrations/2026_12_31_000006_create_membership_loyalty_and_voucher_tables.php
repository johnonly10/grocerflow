<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->unsignedInteger('minimum_points')->default(0);
            $table->decimal('points_multiplier', 6, 2)->default(1);
            $table->string('benefits')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('customer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('member_number', 50)->unique();
            $table->date('birth_date')->nullable();
            $table->string('gender', 30)->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
        });

        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_profile_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('membership_tier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 30)->default('active')->index();
            $table->date('joined_at');
            $table->date('expires_at')->nullable();
            $table->string('qr_token_hash', 128)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('loyalty_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->decimal('spend_amount', 12, 2)->default(100);
            $table->unsignedInteger('points_awarded')->default(1);
            $table->boolean('is_active')->default(true);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('loyalty_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_profile_id')->unique()->constrained()->cascadeOnDelete();
            $table->bigInteger('points_balance')->default(0);
            $table->bigInteger('lifetime_points_earned')->default(0);
            $table->bigInteger('lifetime_points_redeemed')->default(0);
            $table->timestamps();
        });

        Schema::create('loyalty_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loyalty_account_id')->constrained()->restrictOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('voucher_claim_id')->nullable()->index();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('transaction_type', 40)->index();
            $table->bigInteger('points_change');
            $table->bigInteger('balance_after');
            $table->string('reference_number', 100)->nullable()->unique();
            $table->text('description')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->unsignedInteger('points_required')->default(0);
            $table->unsignedInteger('total_quantity')->nullable();
            $table->unsignedInteger('remaining_quantity')->nullable();
            $table->unsignedInteger('per_customer_limit')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('expires_at')->nullable()->index();
            $table->string('status', 30)->default('draft')->index();
            $table->json('terms')->nullable();
            $table->timestamps();
        });

        Schema::create('voucher_claims', function (Blueprint $table) {
            $table->id();
            $table->string('claim_number', 60)->unique();
            $table->foreignId('voucher_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('loyalty_transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->string('voucher_token_hash', 128)->unique();
            $table->string('status', 30)->default('claimed')->index();
            $table->timestamp('claimed_at');
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
            $table->index(['customer_profile_id', 'status']);
        });

        Schema::create('voucher_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_claim_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('redeemed_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
            $table->string('store_location', 120)->nullable();
            $table->timestamp('redeemed_at')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('loyalty_transactions', function (Blueprint $table) {
            $table->foreign('voucher_claim_id')->references('id')->on('voucher_claims')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('loyalty_transactions', function (Blueprint $table) {
            $table->dropForeign(['voucher_claim_id']);
        });
        Schema::dropIfExists('voucher_redemptions');
        Schema::dropIfExists('voucher_claims');
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('loyalty_transactions');
        Schema::dropIfExists('loyalty_accounts');
        Schema::dropIfExists('loyalty_rules');
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('customer_profiles');
        Schema::dropIfExists('membership_tiers');
    }
};
