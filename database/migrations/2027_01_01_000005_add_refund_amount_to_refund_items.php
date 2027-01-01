<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The unit amount is rounded, so it cannot give back the exact amount of several units.
        Schema::table('refund_items', function (Blueprint $table) {
            $table->decimal('refund_amount', 14, 2)->default(0);
        });
        DB::table('refund_items')->update(['refund_amount' => DB::raw('quantity * refund_unit_amount')]);
    }

    public function down(): void
    {
        Schema::table('refund_items', fn (Blueprint $table) => $table->dropColumn('refund_amount'));
    }
};
