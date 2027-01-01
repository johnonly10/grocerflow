<?php

namespace App\Models\Product;

use App\Models\Inventory\InventoryBatch;
use App\Models\Inventory\InventoryStock;
use Database\Factories\Product\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

#[Fillable(['category_id', 'brand_id', 'sku', 'barcode', 'name', 'slug', 'description', 'unit_of_measure', 'cost_price', 'selling_price', 'wholesale_price', 'wholesale_min_quantity', 'minimum_stock', 'track_expiration', 'is_basic_good', 'is_active', 'is_featured'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'wholesale_price' => 'decimal:2',
            'wholesale_min_quantity' => 'integer',
            'track_expiration' => 'boolean',
            'is_basic_good' => 'boolean',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    /** @return BelongsTo<ProductCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class);
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return HasOne<InventoryStock, $this> */
    public function stock(): HasOne
    {
        return $this->hasOne(InventoryStock::class)->withDefault(['quantity_on_hand' => 0, 'quantity_reserved' => 0, 'quantity_quarantined' => 0]);
    }

    /** @return HasMany<InventoryBatch, $this> */
    public function batches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class);
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderByDesc('is_primary')->orderBy('id');
    }

    /** @return HasOne<ProductImage, $this> */
    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    /** Units that can be sold now: not reserved, quarantined or expired. Load the product with withAvailability(). */
    public function availableQuantity(): int
    {
        return max(0, $this->stock->available() - (int) $this->expired_quantity);
    }

    /** False as well when the selling price was later lowered to the wholesale price or less. */
    public function hasWholesalePrice(): bool
    {
        return $this->wholesale_price !== null && $this->wholesale_min_quantity !== null && bccomp($this->wholesale_price, $this->selling_price, 2) < 0;
    }

    public function isWholesale(int $quantity): bool
    {
        return $this->hasWholesalePrice() && $quantity >= $this->wholesale_min_quantity;
    }

    /** The price of each unit when this many are bought together. */
    public function unitPrice(int $quantity): string
    {
        return $this->isWholesale($quantity) ? $this->wholesale_price : $this->selling_price;
    }

    /** @return Collection<int, string> Names with SKU keyed by id, for select fields. */
    public static function options(): Collection
    {
        return self::orderBy('name')->orderBy('id')->get(['id', 'name', 'sku'])->mapWithKeys(fn (self $product) => [$product->id => "{$product->name} ({$product->sku})"]);
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function withAvailability(Builder $query): void
    {
        $query->with('stock')->withSum(['batches as expired_quantity' => fn (Builder $q) => $q->whereDate('expires_at', '<', today())], 'quantity_remaining');
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $query->when($term, fn (Builder $q) => $q->where(fn (Builder $q) => $q
            ->whereLike('name', "%{$term}%")
            ->orWhereLike('sku', "%{$term}%")
            ->orWhere('barcode', $term)));
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function lowStock(Builder $query): void
    {
        $query->whereRaw('minimum_stock >= COALESCE((SELECT quantity_on_hand - quantity_reserved - quantity_quarantined FROM inventory_stocks WHERE inventory_stocks.product_id = products.id), 0)
            - COALESCE((SELECT SUM(quantity_remaining) FROM inventory_batches WHERE inventory_batches.product_id = products.id AND expires_at < ?), 0)', [today()->toDateString()]);
    }
}
