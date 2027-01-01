<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const NEW_DEFAULTS = [
        'admin' => [
            'view-suppliers', 'manage-suppliers', 'create-purchase-request', 'manage-purchase-orders', 'receive-goods', 'manage-supplier-returns',
            'record-inventory-count', 'report-inventory-incident', 'verify-inventory-incident', 'manage-expenses', 'view-members', 'view-vouchers', 'manage-website-content',
        ],
        'cashier' => ['request-void', 'request-refund', 'redeem-vouchers'],
        'customer' => ['claim-vouchers'],
        'IT' => ['manage-backups', 'manage-maintenance', 'view-security-events'],
    ];

    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->string('discount_type', 20)->default('fixed');
            $table->decimal('discount_value', 14, 2)->default(0);
            $table->decimal('minimum_spend', 14, 2)->default(0);
        });

        // RolePermissionSeeder fills an empty table. A database already in use gets only the new defaults.
        if (DB::table('role_permissions')->exists()) {
            foreach (self::NEW_DEFAULTS as $role => $permissions) {
                DB::table('role_permissions')->insertOrIgnore(array_map(
                    fn (string $permission) => ['role' => $role, 'permission' => $permission, 'created_at' => now(), 'updated_at' => now()],
                    $permissions,
                ));
            }
        }
    }

    public function down(): void
    {
        Schema::table('vouchers', fn (Blueprint $table) => $table->dropColumn(['discount_type', 'discount_value', 'minimum_spend']));
        DB::table('role_permissions')->whereIn('permission', array_merge(...array_values(self::NEW_DEFAULTS)))->delete();
    }
};
