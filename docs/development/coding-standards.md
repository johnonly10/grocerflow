# Coding standards

- Run `vendor/bin/pint --dirty` before finishing PHP work.
- Declare parameter and return types. Use constructor promotion.
- Keep controllers to reading the request and choosing the response.
- Do not query the database in Blade. `Model::shouldBeStrict()` raises an error on lazy loading outside production.
- Comment why, not what.
- A deliberate simplification is marked `shortcut:` with its limit. List them with `grep -rn "shortcut:" app`.
