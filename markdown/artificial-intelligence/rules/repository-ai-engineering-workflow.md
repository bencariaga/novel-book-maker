# Repository AI Engineering Workflow

This document records how this repository's instructions and knowledge base fit together. It distinguishes verified project facts from standards and from tool-specific instruction discovery.

## Sources of truth

| Information                                               | Authoritative source                                                                                                                 |
| --------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| Current dependency constraints and installed versions     | `composer.json`/`composer.lock` and `package.json`/`package-lock.json`; verify installed packages when exact runtime versions matter |
| Current application structure and behavior                | Application code, routes, migrations, and focused tests; tests demonstrate behavior but do not by themselves prove product intent    |
| Established project architecture and security conventions | The relevant project-specific rules linked from `markdown/index-laravel.md`                                                          |
| Proposed work and historical rationale                    | The applicable roadmap or explicit project decision; distinguish planned behavior from shipped behavior                              |
| Agent operating workflow                                  | Root `AGENTS.md`; Copilot-specific context and file-scoped rules are in `.github/`                                                   |

The knowledge base contains tutorial transcripts and examples from different Laravel versions. Treat them as reference material, not automatically binding standards. Prefer explicit project decisions and rules over generic examples; verify version-sensitive advice against the installed framework. If evidence leaves a consequential behavior ambiguous, clarify the requirement rather than silently changing it.

## Instruction files and tool support

- `AGENTS.md` provides repository-wide guidance for tools that discover that convention; support varies between editors and agents.
- `.github/copilot-instructions.md` provides repository context for supported GitHub Copilot workflows.
- `.github/instructions/*.instructions.md` use `applyTo` globs to scope rules to matching paths.
- `.github/prompts/*.prompt.md` provides reusable prompts in hosts that support prompt files.

These files link to the knowledge base instead of copying its detailed architecture and security rules. Do not assume every tool loads every file type.

## Safe remediation cycle

1. Inspect Git status and diffs; preserve staged, unstaged, and untracked work.
2. Read only the applicable instructions and knowledge-base rules.
3. Trace the relevant entry point, dependencies, persistence, authorization, and tests. Establish a focused diagnostic baseline before changing code.
4. Verify a root cause and group only findings that share a meaningful feature boundary or data flow.
5. Make one coherent, reviewable change. Add regression coverage when behavior changes.
6. Use the configured checks, beginning with focused tests and diagnostics; explain failures accurately and distinguish tool limitations from code defects.
7. Review the final diff, confirm unrelated work is unchanged, and report actual verification and remaining limitations.

Use the PHPUnit database configuration in `phpunit.xml` for tests. Never run destructive database commands or migrations against development/production data without explicit authorization. Do not modify `.env`, dependency manifests, or lockfiles without a verified requirement.

## Keeping guidance accurate

When implementation or workflow changes:

1. Update the narrowest authoritative architecture, security, or operational rule that is now inaccurate.
2. Update its index and check local Markdown links.
3. Update `README.md` for onboarding or user-facing development workflows; update Copilot instructions only when shared agent context has changed.
4. Confirm version statements against lockfiles and actual configuration. Record roadmap items as planned, not current facts.
5. Avoid copying detailed policy into multiple instruction files. Keep root guidance brief and link specialized rules.

## Verified project snapshot

The manifests currently target PHP `^8.3`, Laravel `^13.17`, Livewire `^4.4`, and Tailwind CSS `^4.0`. At the latest verified installation, the locked versions were Laravel 13.43.0, Livewire 4.4.9, PHPUnit 12.5.45, Larastan 3.15.0, Pint 1.32.3, Tailwind CSS 4.3.5, and Vite 8.3.8. Treat lockfiles, not this snapshot, as the ongoing version source of truth.

Project checks include `php artisan test` (PHPUnit uses in-memory SQLite), `composer phpstan`, `composer format:test`, `mago lint`, `mago analyze`, `npm run lint:js`, `npm run format:check`, `npm run format:blade`, and `npm run build`.
