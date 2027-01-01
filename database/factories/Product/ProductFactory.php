<?php

namespace Database\Factories\Product;

use App\Models\Inventory\InventoryStock;
use App\Models\Product\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'sku' => fake()->unique()->bothify('SKU-#####'),
            'barcode' => fake()->unique()->ean13(),
            'name' => ucfirst(fake()->words(2, true)),
            'slug' => fake()->unique()->slug(3).'-'.fake()->unique()->numberBetween(1, 999999),
            'unit_of_measure' => 'piece',
            'cost_price' => '10.00',
            'selling_price' => '15.00',
            'minimum_stock' => 5,
            'is_active' => true,
            'is_featured' => false,
        ];
    }

    public function withStock(int $quantity): static
    {
        return $this->afterCreating(function (Product $product) use ($quantity) {
            (new InventoryStock)->forceFill(['product_id' => $product->id, 'quantity_on_hand' => $quantity])->save();
        });
    }
}
