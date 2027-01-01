<?php

use App\Enums\Role;
use App\Models\Finance\Expense;
use App\Models\Finance\ExpenseCategory;
use App\Models\Loyalty\LoyaltyRule;
use App\Models\Loyalty\MembershipTier;
use App\Models\Product\Product;
use App\Models\Product\ProductCategory;
use App\Models\Website\WebsiteBanner;
use App\Services\Customer\LoyaltyService;
use App\Services\Shared\SalesReportService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->admin = userWithRole(Role::Admin);
    $this->owner = userWithRole(Role::SuperAdmin);
    Storage::fake('public');
});

it('counts only approved expenses in the profit', function () {
    $category = ExpenseCategory::create(['name' => 'Power']);
    $product = Product::factory()->withStock(10)->create();
    openShift($cashier = userWithRole(Role::Cashier));
    sell($cashier, [$product->id => 4], '60.00');

    foreach (['7.50', '100'] as $amount) {
        $this->actingAs($this->admin)->post(route('admin.expenses.store'), ['expense_category_id' => $category->id, 'description' => 'Bill', 'amount' => $amount, 'expense_date' => today()->toDateString()])->assertSessionHasNoErrors();
    }
    $this->actingAs($this->owner)->withSession(['auth.password_confirmed_at' => time()]);
    [$first, $second] = Expense::orderBy('id')->get();
    $this->patch(route('admin.expenses.decide', $first), ['decision' => 'approve']);
    $this->patch(route('admin.expenses.decide', $second), ['decision' => 'reject']);

    expect(app(SalesReportService::class)->profit(today(), today()))->toMatchArray(['revenue' => '60.00', 'cost_of_goods' => '40.00', 'profit' => '12.50']);
    $this->get(route('super-admin.reports.index'))->assertOk()->assertSee('Profit');
    $this->actingAs($this->admin)->get(route('admin.reports.index'))->assertOk()->assertDontSee('Cost of goods');
});

it('adjusts points with a reason but not below zero', function () {
    $member = app(LoyaltyService::class)->enroll(userWithRole(Role::Customer));
    $this->actingAs($this->admin)->post(route('admin.members.adjust', $member), ['points' => 50, 'reason' => 'x'])->assertForbidden();
    $this->actingAs($this->owner)->withSession(['auth.password_confirmed_at' => time()]);

    $this->post(route('admin.members.adjust', $member), ['points' => 50, 'reason' => 'Goodwill'])->assertSessionHas('success');
    $this->post(route('admin.members.adjust', $member), ['points' => -51, 'reason' => 'x'])->assertSessionHas('error');

    expect($member->loyaltyAccount()->first()->only(['points_balance', 'lifetime_points_earned']))->toBe(['points_balance' => 50, 'lifetime_points_earned' => 0]);
    $this->get(route('admin.members.show', $member))->assertOk()->assertSee('Goodwill');
});

it('starts a new earning rule when it changes', function () {
    $tiers = MembershipTier::all()->mapWithKeys(fn ($tier) => [$tier->id => $tier->only(['name', 'minimum_points', 'points_multiplier', 'benefits'])])->all();
    $this->actingAs($this->owner)->put(route('admin.loyalty.update'), ['spend_amount' => '50', 'points_awarded' => 2, 'tiers' => $tiers])->assertSessionHasNoErrors();

    expect(LoyaltyRule::current()->points_awarded)->toBe(2)->and(LoyaltyRule::count())->toBe(2);
});

it('manages product images, and only for their own product', function () {
    [$product, $other] = Product::factory()->count(2)->create();
    $this->actingAs($this->admin);
    foreach (['a.png', 'b.png'] as $name) {
        $this->post(route('admin.products.images.store', $product), ['image' => UploadedFile::fake()->image($name)])->assertSessionHasNoErrors();
    }
    $this->post(route('admin.products.images.store', $product), ['image' => UploadedFile::fake()->create('a.svg', 1, 'image/svg+xml')])->assertSessionHasErrors('image');
    [$first, $second] = $product->images()->orderBy('id')->get()->sortBy('id')->values();
    expect($first->is_primary)->toBeTrue();

    $this->delete(route('admin.products.images.destroy', [$other, $first]))->assertNotFound();
    $this->delete(route('admin.products.images.destroy', [$product, $first]))->assertSessionHas('success');
    Storage::disk('public')->assertMissing($first->path);
    expect($second->fresh()->is_primary)->toBeTrue();
    $this->get(route('admin.products.edit', $product))->assertOk();
});

it('adds and hides a category', function () {
    $this->actingAs($this->admin)->post(route('admin.catalogue.store', 'categories'), ['name' => 'Frozen', 'is_active' => 1]);
    $category = ProductCategory::where('name', 'Frozen')->sole();
    $this->put(route('admin.catalogue.update', ['categories', $category->id]), ['name' => 'Frozen', 'is_active' => 0])->assertSessionHasNoErrors();

    expect($category->fresh()->is_active)->toBeFalsy();
});

it('shows banners and page text on the website and refuses script links', function () {
    $this->actingAs($this->admin);
    $banner = ['title' => 'Summer sale', 'is_active' => 1, 'image' => UploadedFile::fake()->image('b.jpg')];
    $this->post(route('admin.website.store', 'banners'), [...$banner, 'link_url' => 'javascript:alert(1)'])->assertSessionHasErrors('link_url');
    $this->post(route('admin.website.store', 'banners'), $banner)->assertSessionHasNoErrors();
    $this->post(route('admin.website.store', 'promotions'), ['title' => 'Old promo', 'is_active' => 1, 'ends_at' => '2020-01-01'])->assertSessionHasNoErrors();
    $this->put(route('admin.website.sections'), ['sections' => ['hero' => ['title' => '<b>Hi</b>', 'content' => '']]])->assertSessionHasNoErrors();

    $this->get(route('public.home'))->assertOk()->assertSee('Summer sale')->assertDontSee('Old promo')->assertSee('&lt;b&gt;Hi&lt;/b&gt;', false);
    $this->get(route('admin.website.edit', ['banners', WebsiteBanner::sole()->id]))->assertOk();
    $this->delete(route('admin.website.destroy', ['banners', WebsiteBanner::sole()->id]));
    expect(WebsiteBanner::count())->toBe(0);
});
