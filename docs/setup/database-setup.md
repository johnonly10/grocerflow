# Database setup

```sql
CREATE DATABASE grocerflow_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
php artisan migrate
php artisan db:seed
```

Seeding adds default permissions, membership tiers and the points rule. In the `local` environment it also adds sample accounts and products. Running it again does not duplicate or reset anything.

## The older `grocerflow` database

A database named `grocerflow` may exist from an earlier version. This version does not use it, and it may hold a half-finished migration.

`php artisan migrate:fresh` deletes every table in the configured database. Check `DB_DATABASE` first.
