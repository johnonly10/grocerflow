@use(App\Enums\Permission)
@include('layouts.partials.shell', [
    'area' => 'Membership',
    'navigation' => [
        ['customer.dashboard', 'house', 'Home', null],
        ['customer.membership.index', 'person-vcard', 'My card', Permission::ViewOwnLoyalty],
        ['customer.vouchers.index', 'ticket-perforated', 'Vouchers', Permission::ViewOwnLoyalty],
        ['customer.profile.edit', 'person', 'Profile', null],
        ['support.index', 'life-preserver', 'Help', null],
    ],
])
