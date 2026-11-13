# Intermission Codebase Stabilization Report

**Project:** Novel Book Maker
**Date:** 2026-11-13
**Scope:** Stabilization only; no new application features or database migrations.

## 1. Executive summary

Fixed the Livewire character-page root-element exception, corrected the chapter/scene POV rendering path, and closed cross-user exposure in novel/franchise pages, the dashboard, and the shared sidebar. Removed global Eloquent mass-assignment unguarding and the hard-coded demo password. Updated the vulnerable Symfony lockfile packages to compatible security releases.

The final PHPUnit suite, Pint check, Composer validation/audit, PHP syntax checks, Laravel boot/route checks, and Vite production build pass. Prettier and Mago still report pre-existing/configuration-level findings; details are recorded below.

## 2. Baseline

- The working tree was clean before work began.
- `composer validate --no-check-publish`: passed.
- `composer diagnose`: exit 1. Composer 2.10.2 reported itself out of date and reported advisories for the Composer toolchain; this is separate from the application lockfile.
- `php artisan about`: booted successfully (Laravel 13.39.0, PHP 8.5.9).
- `php artisan route:list`: succeeded with 30 routes.
- PHPUnit baseline: 43 tests, 184 assertions, all passing.
- Pint baseline check passed.
- Vite baseline build passed with a warning that `/images/book-shelves.png` is left for runtime resolution; the file exists under `public/images`.
- Prettier baseline check reported 35 Blade files. The existing Blade formatting is not compatible with Pint's `Pint/laravel_blade` output.
- `composer audit --locked` initially reported six Symfony advisories across `http-foundation`, `http-kernel`, and `routing`.

## 3. Reported runtime exceptions

### Livewire multiple roots

The character component view had one content root, but `layouts/app.blade.php` placed the authenticated mobile drawer beside the page wrapper. Livewire treated the full-page output as multiple roots. The drawer now remains inside the single wrapper. A route regression test confirms the characters page renders successfully.

### `povCharacter` missing attribute

`Chapter` has a `scenes` relationship, while `povCharacter` belongs to `Scene`. The novel overview and legacy write view were iterating `Chapter::children` as though those records were scenes, then reading `povCharacter` from a `Chapter`. Both views now iterate actual scenes, and the controller eager-loads `scenes.povCharacter`. The regression test includes a nested chapter and a POV-assigned scene to guard the correct relationship path. No migration was needed; the scenes table already has the nullable foreign key.

## 4. Authorization and data exposure

- Added policy authorization to franchise detail and novel detail/legacy write actions; the existing policies allow owners and preserve authenticated access to standalone novels.
- Replaced the dashboard's global franchise list with the current user's franchises and restricted its franchise-linked novels accordingly.
- Restricted recent manuscripts in the shared sidebar to the current user's franchises (while preserving standalone novels, consistent with `NovelPolicy`).
- Regression tests confirm another user's franchise/novel is forbidden and their titles do not appear in the dashboard/sidebar; owner access remains available.

## 5. Eloquent strictness and mass assignment

- Kept `Model::shouldBeStrict(! app()->isProduction())` enabled outside production.
- Removed the redundant empty provider `register()` method and global `Model::unguard()`. A regression test verifies that `User`'s declared fillable attributes are enforced.
- Removed the literal demo password from the seeder. `DEMO_USER_PASSWORD` may be set for a configured demo credential; otherwise a cryptographically random password is generated for a new seeded account. Existing database records were not modified.
- **Remaining risk:** 56 application models still explicitly declare `protected $guarded = [];`. Current write paths generally map or validate fields, but a model-by-model `$fillable` conversion requires a broader call-site audit and was not attempted as a mass change.

## 6. Dependency security

The lockfile was updated within existing constraints: Symfony `http-foundation`, `http-kernel`, and `routing` from 8.1.10 to 8.1.11, plus their two updated contract dependencies. `composer.json` was not changed. The final `composer audit --locked` reports no advisories.

The Composer executable itself remains at 2.10.2; it was not upgraded because it is outside the project directory.

## 7. PHP, database, and architecture

- No schema or migration changes were necessary.
- No PHPStan/Larastan package or configuration is present. Mago is available, but its direct analysis cannot resolve Laravel/vendor definitions: it reports 1,851 issues (1,636 errors, 213 warnings, 2 help messages), including unknown Laravel classes and Eloquent relation types. This result is not a reliable Laravel-aware type check.
- Mago lint, when explicitly run over `app`, `routes`, `database`, and `tests`, reports 435 findings (57 errors, 171 warnings, 3 notes, 204 help messages). Findings include existing complexity thresholds, `empty()` usage, and strict-types warnings. These broad legacy findings were not suppressed or mechanically rewritten.
- PHP files were not given blanket `strict_types` declarations; compatibility impacts were not established file by file.
- No TypeScript source or `tsconfig.json` is present; no TypeScript migration/configuration was introduced.

## 8. Files changed

- `.env.example`
- `app/Http/Controllers/DashboardController.php`
- `app/Http/Controllers/FranchiseController.php`
- `app/Http/Controllers/NovelController.php`
- `app/Providers/AppServiceProvider.php`
- `composer.lock`
- `config/app.php`
- `database/seeders/DatabaseSeeder.php`
- `resources/views/components/organisms/sidebar.blade.php`
- `resources/views/layouts/app.blade.php`
- `resources/views/novels/show.blade.php`
- `resources/views/novels/write.blade.php`
- `tests/Feature/StabilizationRegressionTest.php`
- This report

No files were deleted. No existing database records, `.env`, or unrelated user changes were modified.

## 9. Final verification

| Check                                          | Result                                                                                                                                     |
| ---------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------ |
| `php artisan test`                             | Passed: 48 tests, 199 assertions                                                                                                           |
| `vendor/bin/pint --test`                       | Passed                                                                                                                                     |
| `php -l` on all modified PHP/config/test files | Passed                                                                                                                                     |
| `git diff --check`                             | Passed                                                                                                                                     |
| `composer validate --no-check-publish`         | Passed                                                                                                                                     |
| `composer audit --locked`                      | Passed: no advisories                                                                                                                      |
| `php artisan about`                            | Passed                                                                                                                                     |
| `php artisan route:list`                       | Passed: 30 routes                                                                                                                          |
| `npm run build`                                | Passed; runtime-resolution warning for the public background image remains                                                                 |
| Prettier check                                 | Not clean: 35 existing Blade formatting findings; the modified templates follow Pint's Blade formatter because the two formatters disagree |
| Mago lint/analyze                              | Findings and Laravel-resolution limitation documented above                                                                                |

No browser-level or visual interaction testing was run. HTTP/Livewire rendering and access behavior are covered by the feature tests.

## 10. Remaining findings and limitations

1. PHPStan/Larastan is not installed; Mago's analyzer cannot provide Laravel-aware results with the current configuration.
2. The 56 explicitly unguarded Eloquent models remain a future mass-assignment hardening task; no blanket model rewrite was made.
3. Prettier and Pint disagree on Blade formatting. Pint passes; Prettier continues to report 35 files, including the touched templates.
4. Mago's legacy lint findings remain; no broad exclusions or automated codebase-wide fixes were introduced.
5. Composer's installed executable has its own diagnostic warnings and remains unchanged outside the repository.
6. If a database was already seeded with the previous demo password, that existing account is untouched; set `DEMO_USER_PASSWORD` and rerun the seeder to rotate it.
7. Vite leaves `/images/book-shelves.png` for runtime resolution; that public asset exists in the repository.

## 11. Final working-tree status

Expected changed paths after report creation:

```text
 M .env.example
 M app/Http/Controllers/DashboardController.php
 M app/Http/Controllers/FranchiseController.php
 M app/Http/Controllers/NovelController.php
 M app/Providers/AppServiceProvider.php
 M composer.lock
 M config/app.php
 M database/seeders/DatabaseSeeder.php
 M resources/views/components/organisms/sidebar.blade.php
 M resources/views/layouts/app.blade.php
 M resources/views/novels/show.blade.php
 M resources/views/novels/write.blade.php
?? markdown/roadmaps/intermission-codebase-stabilization-report.md
?? tests/Feature/StabilizationRegressionTest.php
```
