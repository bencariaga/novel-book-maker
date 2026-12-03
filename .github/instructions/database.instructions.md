---
applyTo: 'database/**/*.php'
---

# Database changes

- Inspect the related Eloquent relationships, existing constraints, and migrations before changing schema or persistence behavior.
- Add foreign keys, indexes, nullability, and delete behavior to match verified ownership and lifecycle rules. Do not duplicate constraints already enforced by the schema.
- Never guess ownership or relationships for legacy records. Document required data mapping; make migrations safe for existing rows and test them against isolated databases.
- Never run migrations, resets, or seeders against development or production data without explicit authorization. Use the test connection configured by `phpunit.xml`.
- Consult `markdown/eloquent/` and `markdown/security/` for transaction, integrity, ownership, and authorization guidance.
