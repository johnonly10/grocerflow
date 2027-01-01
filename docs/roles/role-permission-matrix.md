# Role and permission matrix

Defaults after seeding. Super Admin can change them on the Permissions page, and always passes every check.

| Permission | Role | On by default |
| --- | --- | --- |
| `view-products`, `create-products`, `update-products` | Admin | Yes |
| `archive-products`, `manage-prices` | Admin | No |
| `view-inventory`, `request-inventory-adjustment`, `record-inventory-count`, `report-inventory-incident`, `verify-inventory-incident` | Admin | Yes |
| `approve-inventory-adjustment` | Admin | No |
| `view-suppliers`, `manage-suppliers`, `create-purchase-request`, `manage-purchase-orders`, `receive-goods`, `manage-supplier-returns` | Admin | Yes |
| `review-purchase-request`, `approve-purchase-order` | Admin | No |
| `view-sales-reports` | Admin | Yes |
| `view-financial-reports`, `approve-refund`, `approve-void` | Admin | No |
| `manage-expenses` | Admin | Yes |
| `approve-expense` | Admin | No |
| `view-members`, `view-vouchers`, `manage-website-content` | Admin | Yes |
| `manage-vouchers`, `manage-loyalty-rules`, `adjust-loyalty-points` | Admin | No |
| `view-contact-inquiries`, `manage-contact-inquiries` | Admin | Yes |
| `use-pos`, `manage-cashier-shift`, `request-refund`, `request-void`, `redeem-vouchers` | Cashier | Yes |
| `view-own-loyalty`, `claim-vouchers` | Customer | Yes |
| `view-system-health`, `manage-support-tickets`, `manage-maintenance`, `manage-backups`, `view-security-events` | IT | Yes |
| `view-users`, `create-users`, `update-users`, `manage-permissions`, `manage-system-settings`, `view-audit-logs` | Super Admin only | Cannot be given to others |

An Admin sets prices when creating a product, but needs `manage-prices` to change them later or to set wholesale prices. Receiving a delivery sets the product cost to the price paid.

## Areas

| Role | Areas |
| --- | --- |
| Super Admin | System administration, store management, IT |
| Admin | Store management |
| IT | IT |
| Cashier | Checkout |
| Customer | Membership |

Everyone signed in can send support tickets and read their own.
