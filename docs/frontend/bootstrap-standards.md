# Bootstrap standards

- Use Bootstrap's grid, utilities and components before writing CSS.
- Use `btn-primary` once per view for the main action. Use `btn-outline-secondary` for others and `btn-outline-danger` for destructive ones.
- Check every page at 375 px and 1366 px. Tables in `x-shared.table` stack on a phone; the page itself must never scroll sideways.
- Bootstrap plugins are imported in `resources/js/bootstrap.js`. Add one there when a page first needs it.
- Pagination uses Bootstrap's markup through `Paginator::useBootstrapFive()`.
