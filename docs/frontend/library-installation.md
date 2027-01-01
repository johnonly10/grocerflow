# Installing a library

1. Name the feature that needs it.
2. Check Bootstrap, then the browser, then libraries already installed.
3. Check its size, licence, last release and dependencies.
4. Run `npm install --save-dev <package>`. Install scripts are disabled in `.npmrc`; keep it that way.
5. Set it up in one file in `resources/js/libraries`.
6. Load it only where needed, then compare the sizes printed by `npm run build`.
7. Run `npm audit`.
8. Add it to [the inventory](frontend-library-inventory.md).
