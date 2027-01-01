<?php

namespace App\Models\Supplier;

use App\Models\Procurement\PurchaseOrder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'contact_person', 'email', 'phone', 'address', 'tax_number', 'status', 'notes'])]
class Supplier extends Model
{
    /** @return HasMany<PurchaseOrder, $this> */
    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }
}
