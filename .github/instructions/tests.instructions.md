---
applyTo: 'tests/**/*.php'
---

# Tests

- Write focused tests for observable behavior, especially authorization, ownership isolation, validation, and data integrity. Test accepted and rejected paths when changing security-sensitive behavior.
- Reuse existing factories, setup, test helpers, and PHPUnit conventions. Do not weaken assertions or change production behavior only to make a test pass.
- Tests use the database settings in `phpunit.xml` (in-memory SQLite). Do not point tests at the configured development database.
- Run the smallest relevant test class first, then the full suite for cross-cutting changes with `php artisan test`.
- Consult `markdown/code-reviews/rules/testing-reviews.md`.
