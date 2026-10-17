# Working on the BFIA Portal

## Branches

There is one developer, so the workflow stays simple:

* `main` is what runs on the live site. The host redeploys on every push to `main`.
* For anything larger than a small fix, work on a branch named after the change (`fix/receipt-print`, `feature/sms-reminders`). Merge it into `main` when the tests pass.

## Commit messages

Write what the commit changes, so the history explains itself (not "initial commit" or "update"):

```
<type>: <what changed, in the present tense>

<optional: why, and anything the next developer should know>
```

| Type | Use for |
|------|---------|
| `feat` | A new feature (`feat: add CSV import for farmers`) |
| `fix` | A bug fix (`fix: stop double approval creating two farmers`) |
| `docs` | Documentation only |
| `style` | CSS/layout changes with no behaviour change |
| `refactor` | Code change with no behaviour change |
| `test` | Tests only |
| `chore` | Dependencies, configuration, build (`chore: composer update`) |

Keep the first line under about 70 characters. One logical change per commit.

## Before every push

1. `php artisan test`: all tests pass (needs an empty `nia_test` database).
2. `composer audit`: no advisories.
3. Click through the pages you touched, on a phone-sized window too.
4. Never commit `.env`, backups or anything under `storage/`.

## Code style

* Follow the existing Laravel conventions in the project. Controllers go in `app/Http/Controllers/{Admin,Collector}` and shared logic goes in `app/Helpers` or `app/Services`.
* CSS and JavaScript stay readable (not minified) in `public/css` and `public/js`. Load assets with `@asset(...)` for cache-busting.
* Comments say what a piece connects to (which page, route or command uses it).
* Text colours need at least 4.5:1 contrast. Icon-only buttons need an `aria-label`.
