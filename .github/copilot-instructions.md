# GitHub Copilot instructions

Novel Book Maker is a Laravel 13 application with PHP 8.3+, Livewire 4, Blade, Alpine.js, Tailwind CSS 4, Vite 8, and MySQL. Check the manifests and lockfiles for the actual installed versions before relying on version-specific behavior.

Follow the repository-wide guidance in [AGENTS.md](../AGENTS.md). Use the scoped instructions in `.github/instructions/` for PHP/Laravel, database changes, Livewire and Blade, frontend assets, tests, security-sensitive code, and Markdown.

## Project conventions

- Entry points coordinate requests and UI state; feature-owned workflows belong in `app/Features/<Feature>/`. Preserve the existing Actions/Queries/Services/Data boundaries and do not couple one feature to another feature's private implementation.
- Keep authorization and ownership enforcement server-side. Scope nested-resource reads and writes to their authorized parent.
- Treat public routes, Livewire actions, environment flags, and client-supplied IDs as untrusted. Authentication shortcuts must never be available outside explicitly controlled local/test execution or weaken password and reset-token protections.
- Use the existing Atomic Design component groups and Livewire page/view locations.
- Consult `markdown/index-laravel.md` and the relevant architecture, security, Eloquent, validation, TALL Stack, and code-review indexes. Prefer project-specific decisions over generic tutorial advice. Some Markdown files contain dated tutorial transcripts; verify examples against this repository and its installed versions.

## Useful commands

- `php artisan test` — PHPUnit suite; `phpunit.xml` configures in-memory SQLite.
- `composer phpstan` — configured PHPStan/Larastan analysis.
- `composer format:test` — Pint check.
- `mago lint` and `mago analyze` — configured Mago checks.
- `npm run lint:js`, `npm run format:check`, `npm run format:blade`, `npm run build` — frontend checks/build.

Inspect the worktree before editing, preserve existing changes, and do not run destructive migrations against configured application data. Run relevant checks and report actual results. Copilot reads this file in supported VS Code/GitHub Copilot workflows; other agents and editors may use different instruction discovery mechanisms.
