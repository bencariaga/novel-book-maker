# Phase 6 — Frontend Modernization

## Goal and constraints

Modernize the existing Laravel 13, Livewire 4, Blade, Alpine, and Tailwind 4 frontend without replacing its stack or changing existing product behavior, data ownership, or authorization. The current novel workspace remains the primary writing surface. Manuskript is a workflow reference only; do not copy its code, assets, or branding.

## Baseline

Captured before Phase 6 code changes. The worktree was clean at commit `aaf3524` (`Format roadmap markdown files`).

| Check                     | Baseline                                                                     |
| ------------------------- | ---------------------------------------------------------------------------- |
| Laravel / PHP / Livewire  | Laravel 13.39.0 / PHP 8.5.9 / Livewire 4.4.8                                 |
| `php artisan test`        | Passed: 48 tests, 199 assertions                                             |
| `vendor/bin/pint --test`  | Passed                                                                       |
| Composer validation       | Passed                                                                       |
| `composer audit --locked` | Passed: no advisories                                                        |
| Laravel boot and routes   | Passed: 30 routes                                                            |
| `npm run build`           | Passed; existing `/images/book-shelves.png` runtime-resolution warning       |
| Prettier Blade check      | Existing baseline: 35 files reported; do not reformat the codebase wholesale |
| `git diff --check`        | Passed                                                                       |

## Architecture and UX findings

- The authenticated layout provides a desktop sidebar, a mobile drawer, a topbar, theme switching, and a shared `main` region. Sidebar and topbar navigation currently use regular full-page links.
- The novel workspace is a single full-page Livewire component at `novels/{novel:slug}/write`. Its active tab is already URL-backed, and tab changes flush editor and premise state.
- The workspace has working editor, outline, corkboard, premise, character, storyline, worldbuilding, timeline, metadata, import, and export experiences. Preserve these interactions.
- The editor is a three-column layout at large breakpoints. At narrow widths, its chapter tree, editor, and inspector simply stack. Focus mode hides the workspace chrome and side panels but retains the application layout.
- Alpine state for collapsing the left structure and right inspector is declared but unused. The current mobile drawer has dialog semantics but no explicit accessible name, focus handling, or expanded state on its trigger.
- The workspace view is large, but its main performance concern is `Workspace::render()`: it queries chapters, deeply related characters, storylines/scenes, all worldbuilding categories, timelines/events, and word counts for every render. Live editor updates therefore repeat unrelated work.
- Font Awesome CSS is imported by both `resources/css/app.css` and `resources/js/app.js`, producing redundant asset inclusion.
- The global CSS already has a reduced-motion rule and theme tokens. Keep the existing visual language; avoid broad restyling or formatter churn.

## Reference review

Read the Manuskript README and inspected its main window, Markdown editor/importer, and import/export dialogs. Relevant workflow ideas are the persistent outline beside the writing surface, focus mode, reorganizable index-card/outline views, and previewable import/export actions. The project already implements many of these capabilities, so Phase 6 should improve their usability rather than reproduce the desktop application.

Reviewed project guidance indexes and their applicable Laravel, Livewire, Alpine, Tailwind, architecture, performance, security, authorization, testing, and version guidance. Also reviewed the stabilization report and Phase 5 import/export plan. Livewire 4 navigation and lazy/deferred loading documentation was consulted. No `AGENTS.md` was present at the repository root.

## Implementation phases

### 6A — Navigation and shared-shell polish

**Status:** Complete

- Add Livewire navigation to eligible internal GET links in the shared shell; keep forms, downloads, external links, and in-page anchors on their existing behavior.
- Add a skip link, semantic current-page/expanded states, Escape handling, and a focus-trapped mobile navigation drawer.
- Leave native forms and the dashboard's in-page `#novels` navigation unchanged.

**Result:** The authenticated navigation now uses `wire:navigate` for route links. Added a main-content skip link, `aria-current`, a named mobile dialog, focus trapping, Escape-to-close, and trigger expanded state. Existing routes and authorization are unchanged. Shared-layout feature coverage passes. Browser-driven history/title/theme checks were not available in this environment.

### 6B — Writing workspace usability and responsiveness

**Status:** Complete

- Implement the already-declared structure/inspector visibility controls with accessible names, expanded state, and responsive defaults (collapsed below 1024px).
- Keep focus mode, editor autosave, selection changes, and URL-backed workspace tabs intact.
- Make the writing canvas a single-column mobile layout and dynamically allocate desktop columns based on visible panels.
- Replace a nested `<main>` landmark in the editor with a `<section>`.

**Result:** The existing Alpine panel state now controls both sidebars; the controls expose `aria-expanded` and use `aria-controls`. Regression coverage confirms both controls and their targets render. Existing autosave/selection tests pass.

### 6C — Render and asset performance

**Status:** Complete

- Remove duplicate Font Awesome CSS inclusion.
- Scope render-time datasets and relationship loading to the active workspace area; supply safe empty collections/defaults for inactive areas and retain data required by open modals/actions.
- Limit the character-storyline matrix computation to its active tab and avoid deep character relationships outside the character inspector.
- Keep header word counts accurate while avoiding duplicate full chapter/scene hydration for the chapter selector.
- Apply only measured, low-risk responsive/performance refinements; add no frontend dependencies.

**Result:** A focused query-listener regression confirms worldbuilding categories and timeline data are not queried on the initial editor render and that worldbuilding data loads when its tab is opened. Existing matrix, worldbuilding, timeline, editor, import/export, and authorization tests pass. Removing the duplicate Font Awesome import reduced emitted CSS from two bundles totaling about 278 KB to one bundle of about 193 KB.

### 6D — Accessibility and regression verification

**Status:** Complete

- Add focused regressions for shared navigation semantics, workspace controls, and tab-specific data behavior.
- Check labels, status announcements, focus indicators, responsive behavior, reduced motion, and keyboard operability for touched UI.
- Run final targeted tests, Pint, formatting check for changed files where practical, Laravel route/boot checks, `git diff --check`, and Vite build.

**Result:** `php artisan test` passes (50 tests, 229 assertions); Pint, Laravel route listing, `git diff --check`, and the production Vite build pass. Vite retains the baseline `/images/book-shelves.png` runtime-resolution warning. Prettier continues to flag the five touched Blade templates, consistent with the documented existing Blade formatting baseline; no wholesale reformatting was applied. Browser-driven interaction and visual checks were unavailable.

## Risks and safeguards

- `wire:navigate` replaces page content and has specific lifecycle behavior. Apply it only to internal GET navigation, avoid duplicate global listeners, and validate browser history/title/theme behavior.
- The workspace has many conditional tabs and global modal states. Any render-query optimization must account for data used by the active tab and open modal, and must not weaken ownership checks or validation.
- Keep route-based authorization and all current Livewire authorization checks unchanged.
- Do not change project/archive import semantics, exports, schema, dependencies, or the pre-existing formatting baseline as part of this frontend work.

## Results

| Phase | Result                                                                                |
| ----- | ------------------------------------------------------------------------------------- |
| 6A    | Complete — shared navigation and shell accessibility                                  |
| 6B    | Complete — responsive, collapsible writing panels                                     |
| 6C    | Complete — tab-scoped data and duplicate asset removal                                |
| 6D    | Complete — 50 tests / 229 assertions; Pint, routes, diff check, and Vite build passed |
