# Reusable services

| Service | Use it to |
| --- | --- |
| `Shared\AuditLogger` | Record who changed what |
| `Shared\DocumentNumber` | Create numbers for sales, orders, requests and so on |
| `Shared\SalesReportService` | Read totals, wholesale and regular sales, daily revenue, top products, and profit for each kind of sale |
| `Shared\ApprovalGuard` | Check that a request can be decided by this person |
| `Shared\Notifier` | Notify one person, or everyone with a permission |
| `Shared\SettingService` | Read and save store settings |
| `Shared\Money` | Take a share of an amount, rounded to centavos |
| `Shared\SupportTicketService` | Open and update tickets |
| `Inventory\InventoryService` | Change stock, and request or decide adjustments |
| `Inventory\IncidentService`, `StockCountService` | Record and decide incidents and counts |
| `Procurement\ProcurementService` | Requests, orders, deliveries and returns |
| `Sales\SaleCorrectionService` | Request and decide refunds and voids |
| `Customer\LoyaltyService` | Enroll members, and earn, spend, take back or adjust points |
| `Cashier\SpecialDiscountService` | Work out and record senior citizen and PWD discounts. See [the rules](special-discounts.md) |
| `Customer\VoucherService` | Save, claim, check and redeem vouchers |
| `Customer\CustomerAccountService` | Register customers and update profiles |
| `Cashier\ShiftService` | Open, close and lock shifts |
| `Cashier\CheckoutService` | Complete a sale |
| `Admin\ProductService` | Create, update and archive products |
| `Admin\ExpenseService` | Record and decide expenses |
| `IT\BackupService` | Back up the database |
| `IT\SystemHealthService` | Check the database, cache, storage and queue |
| `SuperAdmin\UserManagementService`, `PermissionService` | Manage accounts and permissions |

`InventoryService::add()` and `remove()`, `LoyaltyService::earnFromSale()`, `reverseFromSale()` and `spendOnVoucher()`, and `VoucherService::redeem()` must run inside the caller's transaction.