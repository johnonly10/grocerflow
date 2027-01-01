# Access control

A request passes these checks in order:

1. `auth`: the user is signed in.
2. `EnsureAccountIsActive`: the account is active. A deactivated user is signed out on the next request.
3. `role`: the role may enter this area. Set per route file in `bootstrap/app.php`.
4. `can`: the role holds the permission. Set per route.
5. Policy or query: the record belongs to the user. Customer pages always filter by the signed-in user.
6. `password.confirm`: for user accounts, permissions, settings, downloading a backup, changing points, and approving stock changes, orders, refunds, voids and expenses.

## Adding a permission

1. Add a case to `App\Enums\Permission`, and to `assignableTo()` if a role may hold it.
2. Add `->can('the-permission')` to the route.
3. The seeder fills only an empty table. Grant it on the Permissions page, or in a migration as in `2027_01_01_000001`.
4. Add it to [the matrix](role-permission-matrix.md) and write a test for a refused role.

## Other protections

- Sign-in allows 5 attempts a minute per email and address, and 30 per address.
- Sign-in and password reset do not reveal whether an account exists.
- Changing a password signs out the user's other sessions.
- Sessions are encrypted in the database.
- `roletype` and `is_active` cannot be mass-assigned.
- Nobody can decide their own request, including a Super Admin. A store needs at least two people with approval rights to work.
- A receipt is visible to the cashier who made the sale. Another cashier can request a refund with the full sale number, but does not see the customer.
- Incident photos and backups are in private storage and go through a permission check.
- Voucher codes are derived from `APP_KEY`; the database holds only a hash. Changing `APP_KEY` makes claimed vouchers unusable.
- Failed sign-ins are recorded and shown to IT under Security events.
