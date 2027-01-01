<?php

use App\Enums\Role;
use App\Exceptions\BusinessRuleException;
use App\Models\Inventory\InventoryBatch;
use App\Models\Inventory\InventoryChecklist;
use App\Models\Inventory\InventoryIncident;
use App\Models\Inventory\InventoryMovement;
use App\Models\Product\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->admin = userWithRole(Role::Admin);
    $this->approver = userWithRole(Role::SuperAdmin);
    $this->cashier = userWithRole(Role::Cashier);
    $this->product = Product::factory()->withStock(20)->create();
});

function batch(Product $product, int $quantity, ?string $expiresAt): InventoryBatch
{
    return InventoryBatch::create(['product_id' => $product->id, 'quantity_received' => $quantity, 'quantity_remaining' => $quantity, 'unit_cost' => '9.00', 'expires_at' => $expiresAt]);
}

it('sells the batch that expires first and never an expired one', function () {
    $expired = batch($this->product, 5, today()->subDay()->toDateString());
    $late = batch($this->product, 5, today()->addYear()->toDateString());
    $soon = batch($this->product, 5, today()->addDay()->toDateString());
    openShift($this->cashier);

    sell($this->cashier, [$this->product->id => 7], '105.00');
    expect($soon->fresh()->quantity_remaining)->toBe(0)->and($late->fresh()->quantity_remaining)->toBe(3)->and($expired->fresh()->quantity_remaining)->toBe(5);
    expect(InventoryMovement::orderBy('id')->pluck('balance_after')->all())->toBe([15, 13]);

    // 13 on hand, of which 5 are expired.
    expect(Product::withAvailability()->find($this->product->id)->availableQuantity())->toBe(8);
    expect(fn () => sell($this->cashier, [$this->product->id => 9], '135.00'))->toThrow(BusinessRuleException::class);
    sell($this->cashier, [$this->product->id => 8], '120.00');
    expect(stockOf($this->product))->toBe(5);
});

it('can still sell a batch on its expiry date', function () {
    batch($this->product, 20, today()->toDateString());
    openShift($this->cashier);

    sell($this->cashier, [$this->product->id => 20], '300.00');

    expect(stockOf($this->product))->toBe(0);
});

it('counts expired units as missing in the low stock list', function () {
    expect(Product::lowStock()->count())->toBe(0);
    batch($this->product, 16, today()->subDay()->toDateString());

    expect(Product::lowStock()->pluck('id')->all())->toBe([$this->product->id]);
});

it('removes incident stock only after verification and approval by others', function () {
    Storage::fake('local');
    $this->actingAs($this->admin)->post(route('admin.incidents.store'), [
        'incident_type' => 'damage', 'description' => 'Fell off the shelf', 'occurred_at' => now()->subHour()->format('Y-m-d\TH:i'),
        'items' => [['product_id' => $this->product->id, 'quantity' => 3]], 'photos' => [UploadedFile::fake()->image('proof.jpg')],
    ])->assertSessionHasNoErrors();
    $incident = InventoryIncident::with('attachments')->sole();
    expect($incident->estimated_loss)->toBe('30.00');

    $this->patch(route('admin.incidents.verify', $incident))->assertSessionHas('error');
    $this->get(route('admin.incidents.attachment', [$incident, $incident->attachments->first()]))->assertOk();
    $this->get(route('admin.incidents.show', $incident))->assertOk();
    $this->actingAs($this->cashier)->get(route('admin.incidents.attachment', [$incident, $incident->attachments->first()]))->assertForbidden();

    $this->actingAs($this->approver)->withSession(['auth.password_confirmed_at' => time()]);
    $this->patch(route('admin.incidents.decide', $incident), ['decision' => 'approve'])->assertSessionHas('error');
    $this->patch(route('admin.incidents.verify', $incident))->assertSessionHas('success');
    expect(stockOf($this->product))->toBe(20);
    $this->patch(route('admin.incidents.decide', $incident), ['decision' => 'approve'])->assertSessionHas('success');
    expect(stockOf($this->product))->toBe(17)->and($incident->fresh()->status)->toBe('approved');
    $this->patch(route('admin.incidents.decide', $incident), ['decision' => 'approve'])->assertSessionHas('error');
    expect(stockOf($this->product))->toBe(17);
});

it('rejects an upload that is not an image', function () {
    $this->actingAs($this->admin)->post(route('admin.incidents.store'), [
        'incident_type' => 'damage', 'description' => 'x', 'occurred_at' => now()->format('Y-m-d\TH:i'),
        'items' => [['product_id' => $this->product->id, 'quantity' => 1]], 'photos' => [UploadedFile::fake()->create('shell.php', 5, 'application/x-php')],
    ])->assertSessionHasErrors('photos.0');
});

it('applies the counted difference, keeping sales made after the count', function () {
    $other = Product::factory()->withStock(4)->create();
    $this->actingAs($this->admin)->post(route('admin.counts.store'), ['counts' => [$this->product->id => 18, $other->id => 6]])->assertSessionHasNoErrors();
    $count = InventoryChecklist::sole();
    openShift($this->cashier);
    sell($this->cashier, [$this->product->id => 5], '75.00');

    $this->actingAs($this->approver)->withSession(['auth.password_confirmed_at' => time()])->patch(route('admin.counts.decide', $count), ['decision' => 'approve'])->assertSessionHas('success');

    expect(stockOf($this->product))->toBe(13)->and(stockOf($other))->toBe(6);
    $this->get(route('admin.counts.show', $count))->assertOk();
});

it('refuses an empty count and unknown products', function (array $counts) {
    $this->actingAs($this->admin)->post(route('admin.counts.store'), ['counts' => $counts])->assertSessionHasErrors('counts');
})->with([[[999999 => 5]], [[1 => null]]]);
