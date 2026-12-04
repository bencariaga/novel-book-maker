---
name: remediate-feature
description: Investigate and improve one feature slice with evidence and regression checks.
argument-hint: 'Feature path, defect, diagnostic, or behavior to investigate'
agent: agent
---

Investigate and remediate this feature: ${input:scope:Feature, defect, or diagnostic}

1. Inspect the worktree and preserve all existing changes.
2. Read the applicable path-scoped instructions and relevant project rules under `markdown/`.
3. Trace the behavior through its entry point, feature implementation, persistence, authorization, views, and existing tests as relevant.
4. Establish a focused baseline and verify the actual root cause. Group tightly related findings; distinguish defects from framework/analyzer limitations.
    - For security-sensitive changes, verify authentication state, environment branches, tenant ownership, parent-child scoping, mass assignment, and all accepted/rejected paths. Never treat `APP_ENV` or UI hiding as an authorization boundary.
5. Implement one coherent feature batch, including nearby improvements that share the same data flow or responsibility. Preserve unrelated behavior and avoid unnecessary abstractions.
6. Add or update focused regression tests for changed behavior. Never use development or production data for tests or migrations.
7. Run targeted syntax, test, static-analysis, and formatting checks; broaden verification when the change is cross-cutting.
8. Review the complete diff and report the root cause, files changed, actual check results, remaining risks, and Git state. Do not commit unless requested.
