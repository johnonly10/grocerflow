# Testing strategy

Most tests are feature tests: they send a request and check the response and the stored data.

| Test | Covers |
| --- | --- |
| `AccessControlTest` | Every role against every area. New pages without route parameters are included automatically |
| `Auth` | Sign-in, limits, registration, password reset, deactivation |
| `Cashier` | Checkout, retries, stock limits, payments, shifts, refunds, voids |
| `Admin` | Products, prices, purchasing, batches, incidents, counts, expenses, members, website |
| `Customer` | Data isolation, points, tiers, vouchers |
| `SuperAdmin` | Accounts, permissions, settings, notifications, reports |
| `Shared`, `IT`, `Public` | Tickets, health checks, maintenance, backups, security events, public pages |

A feature is finished when it has tests for a successful request, a refused role, invalid input, and each business rule.
