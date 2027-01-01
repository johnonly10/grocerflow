<?php

namespace App\Services\Admin;

use App\Models\Product\Product;
use App\Services\Shared\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductService
{
    private const AUDITED = ['sku', 'barcode', 'name', 'cost_price', 'selling_price', 'wholesale_price', 'wholesale_min_quantity', 'is_basic_good', 'is_active'];

    public function __construct(private AuditLogger $audit) {}

    /** @param array<string, mixed> $data */
    public function create(array $data): Product
    {
        return DB::transaction(function () use ($data) {
            $product = Product::create(['is_basic_good' => false, ...$data, 'slug' => Str::slug(Str::limit($data['name'], 150, '')).'-'.Str::lower(Str::random(6))]);
            $this->audit->record('product.created', 'products', $product, null, $product->only(self::AUDITED));

            return $product;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Product $product, array $data): void
    {
        DB::transaction(function () use ($product, $data) {
            $old = $product->only(self::AUDITED);
            $product->update($data);
            $this->audit->record('product.updated', 'products', $product, $old, $product->only(self::AUDITED));
        });
    }

    public function archive(Product $product): void
    {
        DB::transaction(function () use ($product) {
            $product->delete();
            $this->audit->record('product.archived', 'products', $product);
        });
    }
}
