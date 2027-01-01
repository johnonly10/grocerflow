<?php

namespace App\Models\Inventory;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Change quantities only through InventoryService so that every change has a movement. */
#[Fillable(['product_id'])]
class InventoryStock extends Model
{
    public function available(): int
    {
        return (int) $this->quantity_on_hand - (int) $this->quantity_reserved - (int) $this->quantity_quarantined;
    }
}
