# Backend testing

```bash
php artisan test --compact
php artisan test --compact tests/Feature/Cashier
```

Tests use SQLite in memory and never touch your development database.

Before a release, also run them on MySQL, because SQLite accepts some things MySQL refuses. Use an empty database: **the tests delete everything in it**.

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_DATABASE='grocerflow_testing'; php artisan test --compact
Remove-Item Env:DB_CONNECTION, Env:DB_DATABASE
```

`userWithRole(Role::Admin)` creates a user. `Product::factory()->withStock(10)` creates a product with stock. `openShift($cashier)` and `sell($cashier, [$productId => 2], "30.00")` make a real sale.
