# Repository guidance

## Project structure and conventions

- This repository is a PHP 8.3+ Laravel 13 application using Livewire 4, Blade, Alpine.js, Tailwind CSS 4, and Vite. Treat `composer.json`, `composer.lock`, `package.json`, and `package-lock.json` as the source of exact versions.
- HTTP controllers and full-page Livewire components are entry points. Feature-owned application workflows belong in `app/Features/<Feature>/`; keep cohesive Actions, Queries, Services, and Data builders near their feature. Features must not depend on private implementation details of unrelated features.
- Shared models and policies live in `app/Models/` and `app/Policies/`. Blade components use the existing Atomic Design directories under `resources/views/components/`; page views follow the existing Livewire view structure.
- The `markdown/` knowledge base contains project-specific architecture and security references. Read its index and only the rules relevant to the change. Treat tutorial transcripts and illustrative examples as reference material, not automatic project requirements.

## Change safety

- Inspect `git status`, staged and unstaged diffs, and untracked files before editing. Preserve all existing work; never reset, discard, overwrite, or silently reformat it.
- Verify assumptions against callers, tests, schemas, policies, and runtime configuration. Fix root causes with focused changes; avoid speculative refactors and unnecessary layers.
- Keep authorization and ownership checks at trusted server boundaries. Validate untrusted input before using it or changing data.
- Do not modify `.env`, dependency lockfiles, or database contents without a verified need. Do not run destructive migrations, database resets, or seeders against development or production data without explicit authorization. Use the test database configured in `phpunit.xml`.
- Update directly relevant tests and documentation when behavior or contracts change. Do not weaken tests or suppress legitimate diagnostics to obtain a pass.

## Verification and reporting

- Run the smallest relevant checks first, then broader tests when behavior is cross-cutting. Available checks include `php artisan test`, `composer phpstan`, `composer format:test`, `mago lint`, `mago analyze`, `npm run lint:js`, `npm run format:check`, `npm run format:blade`, and `npm run build`.
- Report commands and results accurately. Distinguish source findings from framework/tool limitations and pre-existing diagnostics; a tool failure is not a successful check.
- Review the final diff and run `git diff --check`. Report changed files, tests, known limitations, and the final Git state. Do not commit unless explicitly requested.

## Instruction precedence

This file is repository-wide agent guidance; tool support for `AGENTS.md` varies. Copilot-specific context is in `.github/copilot-instructions.md`, with path-scoped details in `.github/instructions/`. Follow the most specific applicable guidance, use the relevant `markdown/` rules for established conventions, and resolve conflicts by checking the current code, tests, manifests, and explicit project decisions. Do not infer a new standard from a copied tutorial snippet.
