# Novel Book Maker

Novel Book Maker is a Laravel application for planning and writing novels. It includes a Livewire workspace for manuscript editing, chapters and scenes, characters, storylines, worldbuilding, timelines, and project/manuscript import and export.

## Technology

- PHP `^8.3` (developed with PHP 8.5)
- Laravel 13 (`laravel/framework` 13.43.0)
- Livewire 4 (4.4.9)
- Blade, Alpine.js, Tailwind CSS 4, and Vite 8
- MySQL for local/deployed application data; PHPUnit is configured to use in-memory SQLite

The dependency manifests and lockfiles are authoritative for installed versions.

## Getting started

1. Install PHP, Composer, Node.js, and npm.
2. Install PHP dependencies:

    ```sh
    composer install
    ```

3. Create a local environment file and application key:

    ```sh
    cp .env.example .env
    php artisan key:generate
    ```

    On Windows PowerShell, use `Copy-Item .env.example .env` instead of `cp`.

4. Configure a **local development** database in `.env`, then apply migrations to that database:

    ```sh
    php artisan migrate
    ```

    Never point setup or destructive migration commands at production or data that must be preserved.

5. Install frontend dependencies and start Vite:

    ```sh
    npm install
    npm run dev
    ```

6. In another terminal, serve the application:

    ```sh
    php artisan serve
    ```

## Development checks

Run the PHPUnit suite. `phpunit.xml` configures process-scoped in-memory SQLite for tests:

```sh
php artisan test
```

Other configured checks:

```sh
composer phpstan
composer format:test
npm run lint:js
npm run format:check
npm run format:blade
npm run build
```

Mago is configured in `mago.toml`:

```sh
mago lint
mago analyze
```

## Project structure

- `app/Http/` and `app/Livewire/` contain application entry points.
- `app/Features/<Feature>/` groups feature-owned Actions, Queries, Services, and Data builders.
- `app/Models/` and `app/Policies/` contain shared Eloquent models and authorization policies.
- `resources/views/components/` follows the project's Atomic Design groups: atoms, molecules, organisms, and templates.
- `resources/views/livewire/pages/` contains full-page Livewire views.
- `database/` contains migrations, factories, and seeders.
- `tests/Feature/` covers application workflows; `tests/Unit/` contains unit tests.
- `markdown/` is the project's Laravel, architecture, security, and engineering knowledge base.

## Engineering guidance

Read [AGENTS.md](AGENTS.md) for repository-wide contribution guidance and [Copilot instructions](.github/copilot-instructions.md) for Copilot-specific context. These files link to the relevant project conventions in `markdown/`; they do not replace those documents.
