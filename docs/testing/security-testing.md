# Security testing

| Risk | How it is tested |
| --- | --- |
| Opening another role's pages | `AccessControlTest` |
| Gaining a role by editing a form | `RegisterControllerTest`, `CustomerPagesTest`, `PermissionControllerTest` |
| Reading another user's records | `CustomerPagesTest`, `PosControllerTest`, `SupportTicketTest` |
| Guessing passwords | `LoginControllerTest` |
| Script injection and SQL injection | `ProductControllerTest` |
| Changing prices or totals in the browser | `PosControllerTest` |
| Approving your own request | `ProcurementTest`, `InventoryControlTest` |
| Uploading a harmful file, or opening a private one | `InventoryControlTest`, `StoreOfficeTest` |
| Using a voucher twice or as another member | `VoucherTest` |
| Secrets in the audit log | `UserControllerTest` |

Laravel turns off CSRF checks during tests, so check those by hand: remove `_token` from a form in the browser and expect error 419.

Run `composer audit` and `npm audit` before each release.
