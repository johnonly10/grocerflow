# Folder structure

Where to put a new file. Create a folder when its first file needs it, not before.

| You are adding | Put it in |
| --- | --- |
| A page for one role | `app/Http/Controllers/{Role}`, `resources/views/pages/{role}`, `routes/{role}.php` |
| A page for every signed-in role | `app/Http/Controllers/Shared`, `resources/views/pages/shared`, `routes/web.php` |
| A public page | `app/Http/Controllers/Public`, `resources/views/pages/public`, `routes/public.php` |
| Validation | `app/Http/Requests/{Role, Shared, Public or Auth}` |
| A business rule used by one role | `app/Services/{Role}` |
| A business rule used by several roles | `app/Services/Shared`, or its domain, such as `app/Services/Inventory` |
| A model | `app/Models/{Domain}`. `User` stays in `app/Models` |
| A fixed list of values | `app/Enums` |
| A policy for one record type | `app/Policies/{Model}Policy.php` |
| A component used in two or more places | `resources/views/components/shared` |
| A factory | `database/factories/{same path as the model}` |
| A test | `tests/Feature/{same area as the controller}` |

Role folders are `SuperAdmin`, `Admin`, `IT`, `Cashier` and `Customer` in PHP, and `super-admin`, `admin`, `it`, `cashier` and `customer` in routes and views.
