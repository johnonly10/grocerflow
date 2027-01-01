# Installation

You need Laravel Herd with PHP 8.3 or later (with `bcmath`), MySQL 8 and Node.js 22.

1. Put the project in Herd's folder. Herd serves it at `http://grocerflow.test`.
2. Install: `composer install`, then `npm install`.
3. Copy `.env.example` to `.env` and run `php artisan key:generate`.
4. [Set up the database](database-setup.md).
5. Run `php artisan storage:link`, so uploaded images show.
6. Run `npm run build`, or `npm run dev` while you work on the frontend.

## Sample accounts

Created only when `APP_ENV=local`. Every password is `password`.

| Role | Email |
| --- | --- |
| Super Admin | `super-admin@grocerflow.test` |
| Admin | `admin@grocerflow.test` |
| IT | `it@grocerflow.test` |
| Cashier | `cashier@grocerflow.test` |
| Customer | `customer@grocerflow.test` |

## Production

- Set `APP_ENV=production`, `APP_DEBUG=false`, an `https` `APP_URL` and `SESSION_SECURE_COOKIE=true`.
- Run `composer install --no-dev`, `npm ci`, `npm run build`, `php artisan migrate --force`, `php artisan db:seed --force`, `php artisan storage:link` and `php artisan optimize`.
- Set up the [scheduled work](environment-configuration.md#scheduled-work).
- Delete `public/hot` if it exists. It points pages at a development server.
- Create the first Super Admin with `php artisan tinker`:

```php
$user = new App\Models\User(['first_name' => '...', 'last_name' => '...', 'email' => '...', 'password' => '...']);
$user->roletype = App\Enums\Role::SuperAdmin;
$user->save();
```
