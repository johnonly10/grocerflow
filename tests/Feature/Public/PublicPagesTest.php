<?php

use App\Enums\Role;
use App\Models\Product\Product;
use App\Models\Shared\ContactInquiry;

it('opens every public page', function (string $page) {
    $this->get(route($page))->assertOk();
})->with(['public.home', 'public.grocery', 'public.about', 'public.contact', 'login', 'register', 'password.request']);

it('lists only products that are for sale', function () {
    Product::factory()->create(['name' => 'Visible rice']);
    Product::factory()->create(['name' => 'Hidden rice', 'is_active' => false]);

    $this->get(route('public.grocery', ['search' => 'rice']))->assertSee('Visible rice')->assertDontSee('Hidden rice');
});

it('delivers a contact message to the admin inbox', function () {
    $this->post(route('public.contact.store'), ['name' => 'Ana', 'email' => 'ana@example.com', 'message' => 'Do you have tofu?', 'status' => 'resolved'])->assertRedirect(route('public.contact'));
    expect(ContactInquiry::sole()->fresh()->status)->toBe('pending');

    $this->actingAs(userWithRole(Role::Admin))->get(route('admin.inquiries.index'))->assertSee('Do you have tofu?');
    $this->patch(route('admin.inquiries.resolve', ContactInquiry::sole()))->assertRedirect();
    expect(ContactInquiry::sole()->status)->toBe('resolved');
});

it('rejects an empty contact message', function () {
    $this->post(route('public.contact.store'), [])->assertSessionHasErrors(['name', 'email', 'message']);
});

it('shows the not found page', function () {
    $this->get('/missing')->assertNotFound()->assertSee('Page not found');
});
