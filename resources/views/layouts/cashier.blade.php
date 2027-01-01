@use(App\Enums\Permission)
@include('layouts.partials.shell', [
    'area' => 'Checkout',
    'navigation' => [
        ['cashier.dashboard', 'house', 'Home', null],
        ['cashier.pos.index', 'upc-scan', 'Sell', Permission::UsePos],
        ['cashier.transactions.index', 'receipt', 'Past sales', Permission::UsePos],
        ['support.index', 'life-preserver', 'Help', null],
    ],
])
