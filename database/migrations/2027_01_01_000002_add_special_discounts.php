<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_basic_good')->default(false);
        });

        // One row per ID, so a sale can lock it while it checks the weekly limit.
        Schema::create('special_discount_cards', function (Blueprint $table) {
            $table->id();
            $table->string('discount_type', 20);
            $table->string('id_number', 50);
            $table->timestamps();
            $table->unique(['discount_type', 'id_number']);
        });

        Schema::create('sale_special_discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('special_discount_card_id')->constrained()->restrictOnDelete();
            $table->string('holder_name', 150);
            $table->decimal('rate', 5, 2);
            $table->decimal('eligible_amount', 14, 2);
            $table->decimal('used_elsewhere', 14, 2)->default(0);
            $table->decimal('discount_amount', 14, 2);
            $table->timestamps();
            $table->index(['special_discount_card_id', 'created_at'], 'special_discounts_card_week_index');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_special_discounts');
        Schema::dropIfExists('special_discount_cards');
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('is_basic_good'));
    }
};
