# Naming conventions

| Item | Convention | Example |
| --- | --- | --- |
| Controller | Singular noun | `ProductController` |
| Form Request | What it validates | `CheckoutRequest` |
| Service | Domain and `Service` | `InventoryService` |
| Route name | `area.resource.action` | `admin.products.index` |
| View | `pages/{role}/{resource}/{action}` | `pages/admin/products/index` |
| Permission | `verb-noun` | `view-products` |
| Audit action | `noun.past-verb` | `product.updated` |
| Document number | `PREFIX-date-code` | `SALE-20270101-7KQ2ZD` |
| CSS class | `gf-` prefix | `gf-sidebar` |
| Test file | Class under test and `Test` | `ProductControllerTest` |
