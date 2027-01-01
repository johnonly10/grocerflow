<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Finance\ExpenseCategory;
use App\Models\Product\Product;
use App\Models\Product\ProductCategory;
use App\Models\Supplier\Supplier;
use App\Models\User;
use App\Models\Voucher\Voucher;
use App\Services\Customer\LoyaltyService;
use App\Services\Inventory\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Sample accounts and catalogue for local development. Every password is "password". */
class DemoSeeder extends Seeder
{
    public function run(InventoryService $inventory, LoyaltyService $loyalty): void
    {
        if (User::exists()) {
            return;
        }

        $users = collect(Role::cases())->mapWithKeys(fn (Role $role) => [$role->value => User::factory()->role($role)->create([
            'first_name' => 'Demo',
            'last_name' => $role->label(),
            'email' => $role->area().'@grocerflow.test',
        ])]);
        $loyalty->enroll($users[Role::Customer->value]);

        $catalogue = [
            'Rice and grains' => [['Dinorado rice', '5 kg', 255, 310, 40], ['Rolled oats', '500 g', 72, 95, 24]],
            'Fruit and vegetables' => [['Lakatan banana', 'kg', 62, 90, 35], ['Red onion', 'kg', 95, 140, 18], ['Calamansi', '250 g', 18, 30, 4]],
            'Dairy and eggs' => [['Fresh milk', '1 L', 82, 105, 30], ['Large eggs', 'dozen', 98, 126, 22]],
            'Canned goods' => [['Sardines in tomato sauce', '155 g', 19.5, 26, 120], ['Corned beef', '150 g', 34, 44.5, 75]],
            'Drinks' => [['Purified water', '1 L', 14, 22, 90], ['Ground coffee', '250 g', 128, 165, 3]],
            'Household' => [['Dishwashing liquid', '500 ml', 58, 79, 28], ['Laundry powder', '1 kg', 96, 129, 16]],
        ];
        $number = 0;

        foreach ($catalogue as $categoryName => $items) {
            $category = ProductCategory::create(['name' => $categoryName, 'slug' => Str::slug($categoryName), 'sort_order' => $number]);

            foreach ($items as [$name, $unit, $cost, $price, $quantity]) {
                $product = Product::create([
                    'category_id' => $category->id,
                    'sku' => sprintf('GF-%04d', ++$number),
                    'barcode' => sprintf('20000000%05d', $number),
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'unit_of_measure' => $unit,
                    'cost_price' => $cost,
                    'selling_price' => $price,
                    'minimum_stock' => 10,
                    'is_basic_good' => ! in_array($name, ['Rolled oats', 'Dishwashing liquid'], true),
                    'is_active' => true,
                    'is_featured' => $number % 2 === 1,
                ]);
                // Goes through the real workflow, so demo stock also has its movements.
                $adjustment = $inventory->requestAdjustment($users[Role::Admin->value], [
                    'product_id' => $product->id, 'adjustment_type' => 'opening_stock', 'quantity_change' => $quantity, 'reason' => 'Opening stock',
                ]);
                $inventory->decideAdjustment($adjustment, $users[Role::SuperAdmin->value], true);
            }
        }

        Voucher::create(['code' => 'SAVE50', 'name' => '₱50 off groceries', 'description' => 'For one purchase at the store.', 'discount_type' => 'fixed', 'discount_value' => 50, 'minimum_spend' => 200, 'points_required' => 50, 'total_quantity' => 100, 'remaining_quantity' => 100, 'expires_at' => now()->addMonths(3), 'status' => 'active']);
        DB::table('notifications')->delete(); // The sample stock above is not news for anyone.
        Supplier::create(['code' => 'FARM', 'name' => 'Sample Farm Supply', 'contact_person' => 'Sample Contact', 'status' => 'active']);
        ExpenseCategory::create(['name' => 'Utilities']);
    }
}
