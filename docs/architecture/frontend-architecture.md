# Frontend architecture

Bootstrap 5, Blade, plain CSS and plain JavaScript, compiled by Vite.

- `resources/views/layouts/partials/shell.blade.php` is the signed-in layout. Each role layout passes it an area name and a navigation list. A navigation item with a permission is hidden from users without it. This is for convenience; the route enforces access.
- On a phone, an area with at most five pages and no headings (Cashier, Customer) shows them in a bar at the bottom. Other areas open the menu from a button. A Super Admin also gets a switch between System, Store and IT.
- `app.css` and `app.js` load on every page.
- Code for one page is its own Vite entry, added with `@push('styles')` or `@push('scripts')` and listed in `vite.config.js`.
- Large libraries load with a dynamic `import()` on the pages that use them.

## Adding an interactive page

1. Create `resources/js/{role}/{page}.js`.
2. Add it to `input` in `vite.config.js`.
3. Push it from the page: `@push('scripts') @vite('resources/js/{role}/{page}.js') @endpush`.
