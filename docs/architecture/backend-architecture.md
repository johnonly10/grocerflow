# Backend architecture

Request, middleware, Form Request, controller, service, model. Each layer has one job:

- **Middleware** decides whether the user may enter the area (`role`) and use the feature (`can`). It is set in the route files.
- **Form Requests** validate. Very small forms validate in the controller.
- **Controllers** read the request, call a service or a query, and return a view, redirect or JSON.
- **Services** hold anything that changes more than one record, or that has rules. They open the transaction.
- **Models** hold relationships, casts and query scopes.

## Rules that must not be broken

1. Only `InventoryService` changes stock and batches, with `add()` and `remove()`. Sales use the batch that expires first. Each change writes an `inventory_movements` row in the same transaction.
2. Only `LoyaltyService` changes points. Each change writes a `loyalty_transactions` row in the same transaction.
3. `CheckoutService` takes prices from the database. The browser's total is only compared, never stored. `Product::unitPrice()` decides between the selling and the wholesale price. Vouchers cover only goods at the selling price.
4. Money is calculated with `bcmath` on strings, never with floats.
5. Lock rows with `lockForUpdate()` before reading a value you are about to change. Lock in this order: shift, sale, special discount card, voucher or request, stock in product id order, points.
6. Record sensitive actions with `AuditLogger` inside the transaction. Never pass it a password or a token.

## Approvals

Purchases, stock corrections, refunds, voids and expenses start as `pending`. `ApprovalGuard::check()` runs on the locked record and refuses a second decision and a decision by the requester. Only the approval changes stock, money or points. Show the buttons with `x-shared.decision-form`, and tell people with `Notifier`.

| Request | States |
| --- | --- |
| Purchase request | pending, approved or rejected, ordered |
| Purchase order | pending, approved or rejected, partially_received, received. Or cancelled, or closed when only part arrived |
| Incident | pending, verified, approved or rejected |
| Stock count, expense | pending, approved or rejected |
| Refund, void | pending, approved or rejected |

## Refunds and voids

- A void cancels a whole sale while its shift is open. It restores stock, points and the voucher.
- A refund works at any time. The cashier who asks for it pays it from their own open shift. It returns what was paid after the discount, and takes back points in proportion. The voucher is not returned.
- Reports count a sale on its own day and a refund on the day it was paid.

## Errors

Throw `BusinessRuleException` when a valid request breaks a business rule. It returns to the form with the message, or responds 422 to JavaScript. Let every other exception reach Laravel's handler.

## Decisions

| Decision | Reason |
| --- | --- |
| One role per user, in `users.roletype` | This is how the existing schema models the five roles |
| Permissions as an enum plus a `role_permissions` table, no package | One role per user needs about 60 lines. A package would add tables and caching for features not used here |
| No events, jobs or resources until a feature needs them | Empty layers are harder to follow than missing ones |
| Checkout sends a `request_key` | A payment retried after a network failure returns the first sale instead of creating a second |
