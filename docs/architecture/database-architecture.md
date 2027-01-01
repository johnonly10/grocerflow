# Database architecture

Migrations are grouped by domain in `database/migrations`.

| Domain | Migration | Used by the application |
| --- | --- | --- |
| Users, employee profiles | `..000000`, `..000001` | Yes |
| Sessions, cache, queue, password resets | `0001_01_01_000002` | Yes |
| Products, categories, brands, images | `000002` | Yes |
| Suppliers and procurement | `000003` | Yes |
| Inventory | `000004` | Yes |
| Sales, payments, shifts | `000005` | Yes |
| Membership, loyalty, vouchers | `000006` | Yes |
| Support, website, settings, audit, notifications | `000007` | Yes |
| Supplier return items, expenses | `000008` | Yes |
| Role permissions | `000009` | Yes |
| Voucher discounts, permissions of the new modules | `2027_01_01_000001` | Yes |
| Senior citizen and PWD discounts | `2027_01_01_000002` | Yes |
| Smallest quantity for the wholesale price | `2027_01_01_000003` | Yes |
| Wholesale mark on sale items | `2027_01_01_000004` | Yes |
| Exact amount per refunded item | `2027_01_01_000005` | Yes |

## Corrections made to the original migrations

| Problem | Fix |
| --- | --- |
| Two unique index names were longer than MySQL's 64 characters, so migrating failed | Shorter explicit names |
| `inventory_checklist_items.variance` subtracted unsigned columns, which fails in MySQL when stock is short | Columns are cast to signed |
| Deleting a sale or shift deleted its items, payments or closing | Deletion is restricted |
| The database session, cache, queue and password reset drivers had no tables | Added `0001_01_01_000002` |

## How stock is stored

- `inventory_stocks` holds the total per product, and `inventory_batches` holds how much of it belongs to each delivery. Stock that is in no batch is stock from before batches, or found in a count.
- `inventory_movements` has one row per batch that changed. `sale_items.inventory_batch_id` stays empty, because one line can use several batches.
- Units past their expiry date stay on hand but cannot be sold. Remove them with an incident.

## Rules

- Money is `decimal(14, 2)`.
- Never delete or soft-delete financial or stock records. Correct them with a new record.
- Once a migration has run outside development, change the schema with a new migration.
