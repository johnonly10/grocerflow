<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity_on_hand')->default(0);
            $table->unsignedInteger('quantity_reserved')->default(0);
            $table->unsignedInteger('quantity_quarantined')->default(0);
            $table->unsignedInteger('reorder_level')->default(0);
            $table->timestamp('last_counted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('goods_receipt_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('batch_number', 100)->nullable();
            $table->date('manufactured_at')->nullable();
            $table->date('expires_at')->nullable()->index();
            $table->unsignedInteger('quantity_received')->default(0);
            $table->unsignedInteger('quantity_remaining')->default(0);
            $table->decimal('unit_cost', 14, 2)->default(0);
            $table->string('status', 30)->default('available')->index();
            $table->timestamps();
            $table->index(['product_id', 'expires_at']);
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('inventory_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('movement_type', 40)->index();
            $table->string('reference_type', 80)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->integer('quantity_change');
            $table->unsignedInteger('balance_after');
            $table->decimal('unit_cost', 14, 2)->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();
            $table->index(['reference_type', 'reference_id']);
            $table->index(['product_id', 'occurred_at']);
        });

        Schema::create('inventory_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('adjustment_number', 50)->unique();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('quantity_change');
            $table->unsignedInteger('quantity_before');
            $table->unsignedInteger('quantity_after')->nullable();
            $table->decimal('unit_cost', 14, 2)->default(0);
            $table->string('adjustment_type', 50);
            $table->string('status', 30)->default('pending')->index();
            $table->text('reason');
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_incidents', function (Blueprint $table) {
            $table->id();
            $table->string('incident_number', 50)->unique();
            $table->foreignId('reported_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('incident_type', 60)->index();
            $table->string('location', 160)->nullable();
            $table->text('description');
            $table->dateTime('occurred_at')->index();
            $table->string('status', 30)->default('pending')->index();
            $table->decimal('estimated_loss', 14, 2)->default(0);
            $table->text('review_notes')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_incident_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_incident_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('inventory_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity_affected');
            $table->decimal('unit_cost', 14, 2);
            $table->decimal('estimated_loss', 14, 2);
            $table->string('disposition', 40)->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_incident_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_incident_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_checklists', function (Blueprint $table) {
            $table->id();
            $table->string('checklist_number', 50)->unique();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30)->default('draft')->index();
            $table->dateTime('counted_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_checklist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('expected_quantity');
            $table->unsignedInteger('actual_quantity');
            $table->integer('variance')->storedAs('CAST(actual_quantity AS SIGNED) - CAST(expected_quantity AS SIGNED)');
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->unique(['inventory_checklist_id', 'product_id'], 'inventory_checklist_items_checklist_product_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_checklist_items');
        Schema::dropIfExists('inventory_checklists');
        Schema::dropIfExists('inventory_incident_attachments');
        Schema::dropIfExists('inventory_incident_items');
        Schema::dropIfExists('inventory_incidents');
        Schema::dropIfExists('inventory_adjustments');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_batches');
        Schema::dropIfExists('inventory_stocks');
    }
};
