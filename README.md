# Filament v5.12.5+: halted action refreshes the record

Minimal reproduction for a Filament issue: since v5.12.5, `discardUnsavedRecordChanges()` calls `$record->refresh()`
after an action is halted, cancelled or fails validation, even when nothing was changed on the record or written.
The refresh re-runs the record query and every loaded relationship.

Fresh Laravel 13 app + Filament 5.12.6. The only additions:

- `app/Models/Post.php` (belongs to a `User`), its migration and factory
- `app/Filament/Resources/Posts/PostResource.php`: a table that eager loads `user`, with a row `DeleteAction` that halts in `before()`
- `tests/Feature/HaltedActionRefreshTest.php`: calls that action and counts the queries

## Run it

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan test --filter=HaltedActionRefreshTest
```

| Filament | Record refreshes after the halt | `users` eager loads |
|---|---|---|
| v5.12.4 | 0 | 4 |
| v5.12.5 / v5.12.6 | 1 | 5 |

The test fails on v5.12.6. To compare with v5.12.4:

```bash
composer require filament/filament:5.12.4 -W
php artisan test --filter=HaltedActionRefreshTest
```

In the browser: `php artisan make:filament-user`, `php artisan serve`, open `/admin/posts` and press Delete on a row.
