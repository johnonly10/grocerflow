# Blade components

Components in `resources/views/components/shared` serve every role. Components for one role are in a folder with its name.

| Component | Purpose |
| --- | --- |
| `x-shared.page-header` | Page title, description, and buttons in the slot. It adds a "Back to" link by itself on pages below a list |
| `x-shared.quick-actions` | The most common tasks at the top of a home page. Hides tasks the user may not do |
| `x-customer.member-card` | Member card with its barcode |
| `x-shared.cards.panel` | White panel. `flush` removes padding for tables and lists |
| `x-shared.cards.stat` | One dashboard figure, with an optional icon and note. Place one or more in `<div class="card gf-stats">` |
| `x-shared.table` | Table with headers and a caption for screen readers. On a phone each row becomes a block with its column names; `:stack="false"` keeps a narrow table as it is |
| `x-shared.list` | Panel, table, empty message and page links together. Use it for list pages |
| `x-shared.decision-form` | Approve and Reject buttons, shown only to someone who may decide |
| `x-shared.line-items` | Product rows that can be added and removed |
| `x-shared.forms.errors` | All errors at the top of a form with many rows |
| `x-shared.search-form` | Search field. Extra filters go in the slot |
| `x-shared.empty-state` | Message for an empty list |
| `x-shared.badges.status` | Coloured status. Add new statuses to its `match` |
| `x-shared.forms.input`, `select`, `textarea`, `switch` | Label, old value, error and hint |
| `x-shared.charts.revenue` | Bar chart of money per day |
| `x-shared.health-checks` | List of service checks |
| `x-shared.flash` | Toast messages, already in every layout |
| `x-shared.error-page` | Layout of the error pages. It must not use the database |

```blade
<x-shared.forms.input name="email" label="Email" type="email" :value="$user->email" required />
```
