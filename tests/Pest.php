<?php

use App\Enums\Role;
use App\Models\Inventory\InventoryStock;
use App\Models\Product\Product;
use App\Models\Sales\CashierShift;
use App\Models\Sales\Sale;
use App\Models\User;
use App\Services\Cashier\CheckoutService;
use App\Services\Cashier\ShiftService;
use Database\Seeders\LoyaltySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => $this->seed([RolePermissionSeeder::class, LoyaltySeeder::class]))
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function userWithRole(Role $role): User
{
    return User::factory()->role($role)->create();
}

/** An open cashier shift with an opening float. */
function openShift(User $cashier, string $openingCash = '1000'): CashierShift
{
    return app(ShiftService::class)->open($cashier, $openingCash);
}

/**
 * Record a cash sale through the real checkout.
 *
 * @param  array<int, int>  $quantities  Quantities keyed by product id.
 * @param  array<string, mixed>  $extra
 */
function sell(User $cashier, array $quantities, string $total, array $extra = []): Sale
{
    return app(CheckoutService::class)->checkout($cashier, [
        'request_key' => (string) Str::uuid(),
        'items' => array_map(fn ($id, $quantity) => ['product_id' => $id, 'quantity' => $quantity], array_keys($quantities), $quantities),
        'expected_total' => $total,
        'payment_method' => 'cash',
        'amount_tendered' => $total,
        ...$extra,
    ]);
}

function stockOf(Product $product): int
{
    return (int) InventoryStock::where('product_id', $product->id)->value('quantity_on_hand');
}
