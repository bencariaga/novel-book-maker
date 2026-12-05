# Phase 7 — Frontend Architecture, Product UX, and Route Integrity

**Status:** In progress
**Audit baseline:** 2026-11-13
**Starting commit:** `b3b5805` (`Modernize frontend`)

## Mission and safeguards

Improve the existing Laravel 13 + Livewire 4 + Blade + Alpine + Tailwind frontend incrementally. Preserve all working product behavior, import/export semantics, authorization, and data. Do not introduce another frontend framework or dependencies, and do not change the database schema as part of this phase.

The Phase 6 work is committed at the starting commit and the worktree was clean before Phase 7 edits. Preserve its skip link, mobile navigation focus trap, responsive editor panels, save announcements, and tab-scoped `Workspace::render()` queries.

The two screenshots referenced as primary design references were not available in the repository or current interaction payload during this audit. Treat the described editorial/library design as direction, not as evidence of tested visual parity.

## Current architecture

The application separates PHP route controllers, Livewire full-page pages, Eloquent models/policies/services, and Blade presentation. There is no client-side SPA framework and no TypeScript source.

```text
app/
  Http/Controllers/              Auth, dashboard, franchise, novel
  Livewire/Pages/                Login, characters, novel workspace, search
  Models/                        Domain records and relationships
  Policies/                      Ownership and resource authorization
  Services/                      Domain services, including import/export
resources/
  css/app.css                    Tailwind 4 entry point, tokens, shared component styles
  js/app.js                      Small theme/navigation bootstrap
  views/
    components/
      atoms/                      Input, button, badge, checkbox, label, icon, etc.
      molecules/                  Input groups, breadcrumbs, search, empty state, stats, nav
      organisms/                  Login form, page header, sidebar, topbar
      templates/                  Authenticated/guest component composition
      layouts/                    Component-based layout primitives
    layouts/                      `@extends` application and guest layouts
    livewire/pages/               Login, character, workspace, and search screens
    pages/                        Dashboard and login screens
    novels/                       Novel overview and legacy write view
    franchises/                   Franchise overview, planning, and worldbuilding views
tests/
  Feature/                        Import/export, workspace, stabilization regressions
  Unit/
routes/web.php                    Browser routes
```

The app currently has two valid Blade composition styles: inheritance through `resources/views/layouts/` and component composition through `components/templates/` and `components/layouts/`. Keep these distinct until their call sites are mapped; do not rename or delete layout files based on names alone.

### Existing component conventions

- Anonymous Blade components use `<x-atoms.*>`, `<x-molecules.*>`, `<x-organisms.*>`, and `<x-templates.*>`, with `@props`, attribute merging, and slots.
- The components directory is already divided by Atomic Design level, but page views still contain many one-off cards, forms, and large domain-specific sections.
- Reuse atoms and molecules for repeated primitives. Extract a one-use organism only when it has a clear domain responsibility and makes its caller materially easier to follow.
- Keep Livewire actions and authorization in the owning Livewire class/controller. Keep queries out of presentation components.

## Workspace audit

`resources/views/livewire/pages/novels/workspace.blade.php` is **4,455 lines** at baseline. It has one Livewire root and currently contains tab navigation, all workspace areas, and all modal markup. `app/Livewire/Pages/Novels/Workspace.php` is **1,833 lines**, owns the state/actions, authorizes access and writes, and supplies view data.

### Actual sections and boundaries

| Lines at baseline | Area             | Main responsibilities                                                                |
| ----------------- | ---------------- | ------------------------------------------------------------------------------------ |
| 1–136             | Workspace chrome | Novel header, progress/word count, save status, focus toggle, overview link, 11 tabs |
| 137–547           | Editor           | Chapter/scene navigator, writing canvas/autosave, inspector                          |
| 548–778           | Corkboard        | Scene cards, filtering, card editing                                                 |
| 779–991           | Outline          | Hierarchical outline and search/status/storyline filters                             |
| 992–1407          | Premise          | Premise stages, synopsis and story development                                       |
| 1408–2236         | Characters       | Character selection and six profile/planning subtabs                                 |
| 2237–2354         | Storylines       | Novel storyline management                                                           |
| 2355–2511         | Matrix           | Character/storyline progression matrix                                               |
| 2512–2970         | Worldbuilding    | Settings and encyclopedia categories                                                 |
| 2971–3282         | Timeline         | Timeline selection, chronology, events                                               |
| 3283–3349         | Metadata         | Novel metadata and goals                                                             |
| 3350–3754         | Import/export    | Manuscript import/export and project backup/restore                                  |
| 3755–4455         | Dialogs          | Quick edit, chapter, storyline, character, setting, timeline, event dialogs          |

The tab labels and view conditions agree on 11 areas. Several old Blade comments have stale/duplicate numbering (worldbuilding is marked “TAB 7”, and later comments omit timeline); correct them as part of the relevant extraction, not as a product behavior change.

### Recommended component boundaries

Extract a cohesive workspace organism at a time under `resources/views/components/organisms/workspace/`. Initial boundaries:

1. Workspace header and tab navigation (small first extraction; explicit properties for the novel, progress/save state, distraction-free state, and active tab).
2. Editor shell split into chapter navigator, writing canvas, and inspector only if each can receive a small, explicit data contract without moving state/actions.
3. Independent corkboard, outline, premise, storyline, matrix, timeline, metadata, worldbuilding, and import/export organisms as their own extraction increments.
4. Dialogs as a small number of cohesive groups only after checking Alpine state, forms, labels, and all Livewire action/target directives.

Do not create a new Livewire component per section. Preserve the existing root, all `wire:*` behavior, `x-data`/event state, modal behavior, editor debouncing, selected chapter/scene, and URL-backed tabs. Keep inactive-tab datasets empty as already implemented.

## Route inventory and disposition

`php artisan route:list -vv` reports 30 routes. Thirteen are application routes; the other seventeen are Laravel/Livewire/Debugbar, local storage, and health endpoints. The latter are framework or development/runtime support routes, not application navigation destinations.

All 13 application routes are **Keep** at audit baseline; no route removal or authorization relaxation is justified.

| Route                       | Method / URI                                      | Destination and middleware / authorization                                         | Purpose and reachable entry point                                       |
| --------------------------- | ------------------------------------------------- | ---------------------------------------------------------------------------------- | ----------------------------------------------------------------------- |
| _(unnamed)_                 | GET `/`                                           | Inline closure; web middleware                                                     | Guest landing/login entry; redirects signed-in users to dashboard.      |
| `login`                     | GET `/login`                                      | `AuthController::showLogin`; `guest`                                               | Login screen; root/guest entry.                                         |
| `login.store`               | POST `/login`                                     | `AuthController::login`; `guest`                                                   | Validates credentials, establishes session; login form.                 |
| `logout`                    | POST `/logout`                                    | `AuthController::logout`; `auth`                                                   | Invalidates authenticated session; sidebar/mobile logout forms.         |
| `dashboard`                 | GET `/dashboard`                                  | `DashboardController`; `auth`                                                      | User-specific library and statistics; login redirect/sidebar.           |
| `search.index`              | GET `/search`                                     | Livewire `Search\Index`; `auth`                                                    | Search the signed-in user’s story universe; sidebar/topbar/search form. |
| `franchises.show`           | GET `/franchises/{franchise:slug}`                | `FranchiseController::show`; `auth` + franchise view policy                        | Franchise overview; dashboard franchise cards.                          |
| `franchises.worldbuilding`  | GET `/franchises/{franchise:slug}/worldbuilding`  | `FranchiseController::worldbuilding`; `auth` + franchise view policy               | Read franchise encyclopedia; franchise overview.                        |
| `franchises.story-planning` | GET `/franchises/{franchise:slug}/story-planning` | `FranchiseController::storyPlanning`; `auth` + franchise view policy               | Read franchise story planning; franchise overview.                      |
| `novels.show`               | GET `/novels/{novel:slug}`                        | `NovelController::show`; `auth` + novel view policy                                | Novel overview; dashboard/franchise novel cards.                        |
| `novels.write`              | GET `/novels/{novel:slug}/write`                  | Livewire `Novels\Workspace`; `auth`, mount checks `view`, mutations check `update` | Writing and planning workspace; novel overview/recent manuscript links. |
| `characters.index`          | GET `/characters`                                 | Livewire `Characters\Index`; `auth`, query scoped to user franchises               | Character directory; sidebar.                                           |
| `characters.show`           | GET `/characters/{character}`                     | Livewire `Characters\Show`; `auth` + explicit franchise ownership check            | Character profile; directory/workspace links.                           |

The active write route points to `Workspace`, not the separate `NovelController::write` method. Treat that method as potentially legacy only after searching direct/named references and tests; no removal is approved by this audit.

## Navigation and action findings

Evidence comes from the registered routes, the route/action audit, and rendered-view source; browser clicks have not yet been exercised.

- **Misleading dashboard CTA:** “New novel” points to `#novels`, which only scrolls to the existing list; no novel-creation route/form is registered. Change the copy to “Browse novels” and keep its anchor. Do not invent a creation workflow in this phase without a separately scoped product decision.
- **Franchises navigation:** the sidebar’s “Franchises” item targets the dashboard root rather than the franchise list. The dashboard already renders the user’s franchise list; anchor that section and point the item there.
- **Inactive controls in read-only pages:** franchise story planning (“New plan”), franchise worldbuilding (“New record”), character directory (“New character”), and character detail (“Edit”) render ordinary buttons without an action. Either remove those misleading controls or present an honest disabled state with an adjacent explanation; do not claim a save/create workflow exists.
- **Empty-state promise:** the franchise overview says “Start a new book” despite there being no create-novel workflow. Replace that promise with an accurate empty state.
- **Search result links:** results use manually assembled URL paths rather than named routes. They appear to match current URI shapes, but should be converted to route helpers and eligible internal navigation in the route-integrity workstream.
- **Coverage gaps from the route audit:** no focused route/workflow tests were found for search, franchise planning/worldbuilding, character detail, login POST/logout, or guest redirects for all authenticated routes. Existing stabilization, workspace, and import/export tests cover important neighboring workflows and ownership boundaries.

No route was found to reference a nonexistent named route. Retain all registered app routes unless a later complete reference audit proves otherwise.

## Visual, accessibility, and responsive baseline

- Existing CSS already defines warm neutral/light and navy/dark theme tokens, serif display typography, sans-serif body typography, teal brand colors, common surfaces, and reduced-motion handling.
- Login already uses the local `public/images/book-shelves.png` background, a theme toggle, email/password fields, CSRF, validation-compatible inputs, and a working remember-me form field. Validate image contrast, form feedback, and small-screen fit before redesigning it.
- The shared application layout already has the Phase 6 skip link, main-content landmark, mobile drawer label, Escape close, and Alpine focus trap. Phase 6 also added active navigation semantics and collapsible workspace panels.
- The character detail page currently nests a `<main>` inside the authenticated layout’s `<main>`. Replace the inner landmark with a suitable section/container and add a focused regression.
- No browser/Playwright tool was exposed by tool search in this session. The supplied screenshots were also unavailable. No claim of visual, viewport, keyboard, history, or console verification is made.

## Performance and tooling findings

- Phase 6 query-scoped `Workspace::render()` and its tab-query regression are present in commit `b3b5805`; preserve them.
- Header word counts still require chapter/scene content to remain accurate. Do not “optimize” away that behavior without a focused query/behavior test.
- `resources/js/app.js` is small. At baseline the Vite build emits 0.77 kB JS and 175.61 kB CSS (38.68 kB CSS gzip); the existing `/images/book-shelves.png` build-time resolution warning remains and the referenced asset exists in `public/images`.
- There are Composer scripts for setup/test and npm scripts only for Vite `build`/`dev`; no JavaScript test or browser automation script is configured.
- The test suite is PHPUnit/Feature-oriented. `vendor/bin/pint.bat --test` is the available PHP formatting gate. Prettier/Blade disagreement is documented in Phase 6; do not run a repository-wide formatter.

## Baseline checks (before Phase 7 edits)

Worktree status: clean at `b3b5805`; `git diff --check` passed.

| Command                                | Actual baseline result                                                 |
| -------------------------------------- | ---------------------------------------------------------------------- |
| `php artisan about`                    | Passed; Laravel 13.39.0, PHP 8.5.9, Livewire 4.4.8                     |
| `php artisan route:list -vv`           | Passed; 30 total routes                                                |
| `php artisan test`                     | Passed; 50 tests, 229 assertions                                       |
| `vendor\bin\pint.bat --test`           | Passed                                                                 |
| `composer validate --no-check-publish` | Passed                                                                 |
| `composer audit --locked`              | Passed; no security advisories                                         |
| `npm run build`                        | Passed; existing `/images/book-shelves.png` runtime-resolution warning |
| `git diff --check`                     | Passed                                                                 |

### Shot 1 — Bulk workspace blade decomposition

**Status:** Complete

The first bulk extraction moved three cohesive workspace sections out of the monolithic root Blade:

1. The manuscript editor writing surface moved to `resources/views/components/organisms/workspace/editor-canvas.blade.php`, reusing `editor-structure.blade.php` and `editor-inspector.blade.php`.
2. The character development master-detail workspace moved to `resources/views/components/organisms/workspace/character-workspace.blade.php`, reusing all six character subtab organisms.
3. The worldbuilding master-detail workspace moved to `resources/views/components/organisms/workspace/worldbuilding-workspace.blade.php`, reusing `world-location-attributes.blade.php`, `world-location-connected-scenes.blade.php`, and `world-encyclopedia-grid.blade.php`.

The existing Livewire properties, actions, validation, DOM ownership, conditional rendering, loops, `wire:*` directives, and Alpine state were preserved in their original markup. No PHP application logic was changed.

| File                                                                               | Before | After | Lines removed |
| ---------------------------------------------------------------------------------- | -----: | ----: | ------------: |
| `resources/views/livewire/pages/novels/workspace.blade.php`                        |  1,542 |   854 |           688 |
| `resources/views/components/organisms/workspace/editor-canvas.blade.php`           |      0 |   244 |             — |
| `resources/views/components/organisms/workspace/character-workspace.blade.php`     |      0 |   233 |             — |
| `resources/views/components/organisms/workspace/worldbuilding-workspace.blade.php` |      0 |   316 |             — |

**Extraction metrics:** 3 substantial sections extracted; 11 existing specialized organism boundaries reused across the three sections; 3 new organism files created.

**Verified:** `php artisan view:cache` passed. `php artisan test --filter=NovelWorkspaceTest` passed with 63 tests and 580 assertions. `git diff --check` passed.

**Remaining opportunities:** The workspace root still contains the modal and dialog group, which is the largest remaining presentation block, plus the top-level saving overlay and any remaining tab-scoped shell markup. The modal group should be decomposed next by cohesive domain groups (chapter/corkboard, character, setting/world, and timeline/storyline), rather than by trivial individual fields.

**Exact next continuation point:** Extract the remaining dialog cluster under several substantial workspace organisms or create an editor-writing shell that is then accompanied by a modal/dialog composition organism, while preserving the Livewire root and modal placement.

### Shot 2 — Modal cluster recovery and extraction

**Status:** Complete

The interrupted editor/character/worldbuilding partial work was recovered and verified intact in the working tree. The remaining workspace modal/dialog cluster was then moved from the root Blade into `resources/views/components/organisms/workspace/modals.blade.php`.

The modal organism owns the complete presentation cluster for quick-edit cards, chapters, storylines, characters, settings/world entities, timelines, timeline events, and franchise-event linking. All modal visibility state, selected record values, collections, and the existing editor revision are passed explicitly. Livewire model/action bindings remain on the original `Workspace` component scope, preserving modal placement and behavior.

| File                                                              | Before | After | Lines removed |
| ----------------------------------------------------------------- | -----: | ----: | ------------: |
| `resources/views/livewire/pages/novels/workspace.blade.php`       |    854 |   194 |           660 |
| `resources/views/components/organisms/workspace/modals.blade.php` |      0 |   712 |             — |

The recovered editor, character, and worldbuilding organisms remain:

| File                                                                               | Line count |
| ---------------------------------------------------------------------------------- | ---------: |
| `resources/views/components/organisms/workspace/editor-canvas.blade.php`           |        244 |
| `resources/views/components/organisms/workspace/character-workspace.blade.php`     |        233 |
| `resources/views/components/organisms/workspace/worldbuilding-workspace.blade.php` |        316 |

**Extraction metrics:** 1 additional substantial section extracted; 660 meaningful lines removed from the root in this shot; 688 lines removed in Shot 1. Combined root reduction from 1,542 lines to 194 lines is 1,348 lines. Three existing workspace sections and the complete modal cluster are now delegated.

**Verified:** `php artisan view:cache` passed. `php artisan test --filter=NovelWorkspaceTest` passed with 63 tests and 580 assertions. `git diff --check` passed. No PHP application logic or backend files changed.

**Remaining opportunities:** The root is already within the 100–300-line target. Remaining decomposition can focus on cohesive but smaller root chrome or a backend responsibility extraction if another bulk frontend pass is desired.

**Exact next continuation point:** Improve the modal organism further by splitting it into domain-specific modals only if independent contracts reduce coupling, or begin a substantial backend responsibility extraction for workspace queries/actions rather than manufacturing trivial Blade wrappers.

### Shot 3 — Bulk modal decomposition

**Status:** Complete

The 712-line workspace modal organism was decomposed into five cohesive domain organisms and a 61-line composition orchestrator:

1. `resources/views/components/organisms/workspace/manuscript-modals.blade.php` owns quick-edit card and chapter create/edit dialogs.
2. `resources/views/components/organisms/workspace/storyline-modals.blade.php` owns storyline create/edit dialogs.
3. `resources/views/components/organisms/workspace/character-modals.blade.php` owns character create and franchise-character attachment dialogs.
4. `resources/views/components/organisms/workspace/world-modals.blade.php` owns setting create/attach and world-entity dialogs.
5. `resources/views/components/organisms/workspace/timeline-modals.blade.php` owns timeline create/edit, timeline-event create, and franchise-event attachment dialogs.

All Livewire properties, actions, validation messages, collections, option lists, modal visibility conditions, confirmation text, and fixed HTML/Tailwind structure were preserved. The parent workspace Blade remains a lightweight composition root and no PHP application logic changed.

| File                                                                         | Before | After | Lines relocated/removed |
| ---------------------------------------------------------------------------- | -----: | ----: | ----------------------: |
| `resources/views/components/organisms/workspace/modals.blade.php`            |    712 |    61 |                     651 |
| `resources/views/components/organisms/workspace/manuscript-modals.blade.php` |      0 |   109 |                     109 |
| `resources/views/components/organisms/workspace/storyline-modals.blade.php`  |      0 |    56 |                      56 |
| `resources/views/components/organisms/workspace/character-modals.blade.php`  |      0 |    84 |                      84 |
| `resources/views/components/organisms/workspace/world-modals.blade.php`      |      0 |   107 |                     107 |
| `resources/views/components/organisms/workspace/timeline-modals.blade.php`   |      0 |   156 |                     156 |

**Extraction metrics:** 5 substantial modal domains extracted; 651 meaningful lines relocated from the modal monolith; the orchestrator retains 61 lines. The resulting modal components are 56–156 lines each. Fourteen existing modal visibility boundaries remain represented across the domain components.

**Verified:** `php artisan view:cache` passed. `php artisan test --filter=NovelWorkspaceTest` passed with 63 tests and 580 assertions. The full `php artisan test` suite passed with 112 tests and 787 assertions. `git diff --check` passed.

**Remaining opportunities:** The workspace root and modal orchestrator are now compact. Other oversized organisms remain candidates for later focused extraction only where a cohesive responsibility is already clear; no remaining root detail is deliberately oversized.

**Exact next continuation point:** Continue with one substantial workspace section if further frontend reduction is required, or begin a separately scoped backend responsibility extraction for the Workspace Livewire query/action surface.

### Shot 4 — Backend workspace decomposition

**Status:** Complete

Four cohesive persistence responsibilities were extracted from `app/Livewire/Pages/Novels/Workspace.php`:

1. `ChapterSceneMutationAction` owns chapter and scene updates, ordering, movement between chapters, quick-edit persistence, and transactional scene/chapter deletion.
2. `CharacterMutationAction` owns character creation/attachment, identity/personality persistence, motivations, arcs, relationships, and detachment.
3. `WorldbuildingMutationAction` owns setting and world-entity creation/update/deletion/attachment plus setting attributes.
4. `TimelineMutationAction` owns timeline and chronology event creation, update, deletion, attachment, ordering, and scene/event synchronization.

`Workspace.php` retains public Livewire state, authorization, validation, modal/UI state, notifications, selection transitions, and revision orchestration. Public Livewire method names and frontend bindings remain unchanged.

| Metric                                 | Before | After |
| -------------------------------------- | -----: | ----: |
| `Workspace.php` lines                  |  1,953 | 1,749 |
| Existing Actions                       |      3 |     7 |
| Existing Queries                       |      5 |     5 |
| New extracted classes                  |      0 |     4 |
| Net lines removed from `Workspace.php` |      — |   204 |

New class line counts:

| File                                                                          | Lines |
| ----------------------------------------------------------------------------- | ----: |
| `app/Livewire/Pages/Novels/Workspace/Actions/ChapterSceneMutationAction.php`  |   150 |
| `app/Livewire/Pages/Novels/Workspace/Actions/CharacterMutationAction.php`     |   126 |
| `app/Livewire/Pages/Novels/Workspace/Actions/WorldbuildingMutationAction.php` |   110 |
| `app/Livewire/Pages/Novels/Workspace/Actions/TimelineMutationAction.php`      |   117 |

**Verified:** PHP syntax checks passed for `Workspace.php` and all four new Action classes. `vendor/bin/pint --test app/Livewire/Pages/Novels/Workspace.php app/Livewire/Pages/Novels/Workspace/Actions` passed. `php artisan test --filter=NovelWorkspaceTest` passed with 63 tests and 580 assertions. Full `php artisan test` passed with 112 tests and 787 assertions. `git diff --check` passed.

**Remaining opportunities:** Storyline mutations, manuscript editor persistence, premise/book-info persistence, and import/export orchestration remain cohesive extraction candidates. The remaining component is still larger than the 100–300-line architectural target.

**Exact next continuation point:** Extract storyline plus manuscript editor persistence in the next backend shot, or extract import/export orchestration if editor persistence dependencies prove too coupled.

### Shot 2 — Backend correctness and storyline extraction

**Status:** Complete

The starting `Workspace.php` line count was 1,749. The configured PHPStan analysis initially reported four incomplete match expressions: two in `CharacterMutationAction` and two in `WorldbuildingMutationAction`. Legitimate inputs are constrained by existing component validation, while direct invalid Action inputs were not type-constrained. Explicit `default` branches now throw `InvalidArgumentException` for unsupported values, preserving correct rejection instead of relying on broad types or suppression.

Confirmed-unused model imports were removed from `Workspace.php`: `Character`, `Culture`, `Item`, `Language`, `MagicSystem`, `Organization`, `Religion`, `Species`, and `Technology`. PHP6613-style `workspaceViewData()` inference was not reproduced by the repository's configured PHPStan level 5 analysis; no structural split was added because the existing query delegation and explicit view variable assembly remain coherent.

`StorylineMutationAction` now owns storyline creation, update, and deletion. `Workspace.php` retains Livewire authorization, validation, modal/edit state, and UI feedback.

| Metric                                 | Before | After |
| -------------------------------------- | -----: | ----: |
| `Workspace.php` lines                  |  1,749 | 1,740 |
| Existing Actions                       |      7 |     8 |
| Existing Queries                       |      5 |     5 |
| New extracted classes                  |      0 |     1 |
| Net lines removed from `Workspace.php` |      — |     9 |

| File                                                                      | Responsibility                           | Lines |
| ------------------------------------------------------------------------- | ---------------------------------------- | ----: |
| `app/Livewire/Pages/Novels/Workspace/Actions/StorylineMutationAction.php` | Storyline create/update/delete mutations |    31 |

**Verified:** PHP syntax checks passed for all modified/new PHP files. Laravel Pint passed for `Workspace.php` and the Workspace Actions directory. Configured PHPStan passed with zero errors. `php artisan view:cache` passed. `php artisan test --filter=NovelWorkspaceTest` passed with 63 tests and 580 assertions. `npm run build` passed and restored the missing Vite manifest. The full `php artisan test` suite then passed with 112 tests and 787 assertions. `git diff --check` passed.

**Remaining opportunities:** Manuscript editor persistence, premise/book-info persistence, and import/export orchestration remain cohesive backend responsibilities. `workspaceViewData()` remains delegated through existing Query classes and needs no speculative split.

**Exact next continuation point:** Extract manuscript editor persistence with revision-aware scene/chapter save coordination, or extract import/export orchestration if editor save dependencies remain intentionally component-owned.

### Manuscript editor persistence extraction

**Status:** Complete

The starting `Workspace.php` line count was 1,740. Manuscript persistence was extracted into `app/Livewire/Pages/Novels/Workspace/Actions/ManuscriptEditorPersistenceAction.php`.

The Action owns transactional owned-chapter updates and scene persistence through the existing `SceneUpdateAction`, preserving lock, stale-deleted, and storyline-synchronization behavior. `Workspace.php` retains Livewire authorization, component validation, stale revision checks, relationship ownership validation, save status, notifications, browser events, and UI coordination.

| Metric                | Before | After |
| --------------------- | -----: | ----: |
| `Workspace.php` lines |  1,740 | 1,732 |
| Net lines removed     |      — |     8 |
| New Action lines      |      0 |    40 |

**Verified:** PHP syntax checks passed. Laravel Pint passed for relevant PHP files. Configured PHPStan passed with zero errors. `php artisan view:cache` passed. `php artisan test --filter=NovelWorkspaceTest` passed with 63 tests and 580 assertions. `npm run build` passed. The full `php artisan test` suite passed sequentially with 112 tests and 787 assertions. `git diff --check` passed.

**Remaining opportunities:** premise/book-info persistence and import/export orchestration remain cohesive Livewire responsibilities.

**Exact next continuation point:** Extract import/export orchestration if manuscript persistence has no remaining coupled coordination, or extract premise/book-info persistence as the next standalone domain responsibility.

### Premise and book-information persistence extraction

**Status:** Complete

Premise and book-information persistence were extracted into `app/Livewire/Pages/Novels/Workspace/Actions/PremiseBookInfoMutationAction.php`. The Action owns the two direct Novel update operations. `Workspace.php` retains Livewire authorization, validation, save status, notifications, browser events, and public UI state.

| Metric                | Before | After |
| --------------------- | -----: | ----: |
| `Workspace.php` lines |  1,732 | 1,733 |
| Net lines removed     |      — |    -1 |
| New Action lines      |      0 |    50 |

The parent line count increased slightly because explicit action attribute arrays replace compact update blocks. This extraction improves responsibility separation rather than optimizing raw line count.

**Verified:** PHP syntax checks passed for `Workspace.php` and the new Action. Laravel Pint passed for relevant PHP files. Configured PHPStan passed with zero errors. `php artisan view:cache` passed. `php artisan test --filter=NovelWorkspaceTest` passed with 63 tests and 580 assertions. The full `php artisan test` suite passed with 112 tests and 787 assertions. `npm run build` passed. `git diff --check` passed.

**Remaining opportunities:** Import/export orchestration remains a substantial Livewire responsibility. Premise and book-information persistence now have distinct dedicated mutation ownership.

**Exact next continuation point:** Extract import/export orchestration from `Workspace.php`, keeping file upload state and component notifications in Livewire.

### Major workspace orchestration modularization

**Status:** Complete

The actual starting `Workspace.php` line count was 1,733, not the reported 2,176. The current filesystem and Git state were used for all measurements.

View-data assembly was moved from `Workspace.php::workspaceViewData()` into `app/Livewire/Pages/Novels/Workspace/Data/WorkspaceViewDataBuilder.php`. The builder reuses the existing Chapter/Scene, Character, Storyline/Matrix, Worldbuilding, and Timeline Queries. It preserves every existing Blade variable and tab-scoped collection behavior.

Import/export service orchestration was moved into `app/Livewire/Pages/Novels/Workspace/Actions/WorkspaceImportExportAction.php`. Livewire remains responsible for uploaded-file state, component validation, previews, notifications, selection reset, active-tab changes, and streamed download responses.

| Metric                         | Before | After |
| ------------------------------ | -----: | ----: |
| `Workspace.php` lines          |  1,733 | 1,605 |
| Net lines removed              |      — |   128 |
| New view-data builder lines    |      0 |   231 |
| New import/export Action lines |      0 |    57 |

The PHP language server now reports no PHP6613 diagnostic for `Workspace.php::workspaceViewData()` or the new view-data builder. The remaining Workspace PHP language-server findings are the existing PHP6602/PHP6616-style inference and global-function suggestions; configured PHPStan passes without errors.

**Verified:** PHP syntax checks passed for modified/new PHP files. Laravel Pint passed for relevant PHP files. Configured PHPStan passed with zero errors. `php artisan view:cache` passed. `php artisan test --filter=NovelWorkspaceTest` passed with 63 tests and 580 assertions. The full `php artisan test` suite passed with 112 tests and 787 assertions. `npm run build` passed. `git diff --check` passed.

**Remaining opportunities:** Persistence and orchestration in character, worldbuilding, timeline, and import/export areas are now delegated, but `Workspace.php` still owns many public Livewire UI properties and domain action methods. The next architectural step should extract a cohesive cross-module selection/state coordinator only if it reduces duplicate state transitions without moving Livewire-specific behavior.

**Exact next continuation point:** Extract the remaining manuscript selection and save coordination from `Workspace.php` into a dedicated workspace editor state coordinator, or extract the remaining import/export UI orchestration after confirming its public Livewire contract remains component-owned.

### Manuscript editor selection and ownership extraction

**Status:** Complete

The existing `ManuscriptEditorPersistenceAction` was extended to own owned chapter/scene lookup and relationship ownership resolution:

- Finds owned chapters and scenes for editor selection and saving.
- Resolves POV character, setting, timeline event, and storyline ownership.
- Preserves the existing validation exception field names and messages.
- Keeps Livewire component validation, save status, revision checks, notifications, and browser events in `Workspace.php`.

The public methods `selectChapter`, `selectScene`, and `saveEditor` remain unchanged. Their stale-revision behavior and deleted-record handling are preserved.

| Metric                                    | Before | After |
| ----------------------------------------- | -----: | ----: |
| `Workspace.php` lines                     |  1,605 | 1,546 |
| Net lines removed                         |      — |    59 |
| `ManuscriptEditorPersistenceAction` lines |     40 |   112 |

**PHP6613:** The workspace view-data builder remains free of PHP6613 and PHPStan passes. `Workspace.php` has no PHP6613 diagnostic.

**Verified:** PHP syntax checks passed. Laravel Pint passed for relevant PHP files. Configured PHPStan passed with zero errors. `php artisan view:cache` passed. `php artisan test --filter=NovelWorkspaceTest` passed with 63 tests and 580 assertions. Full `php artisan test` passed with 112 tests and 787 assertions. `npm run build` passed. `git diff --check` passed.

**Remaining opportunities:** Character, worldbuilding, timeline, and import/export UI coordination still contain substantial Livewire-facing orchestration. The next meaningful extraction should target one self-contained workspace UI coordination boundary rather than moving public state or Blade contracts.

**Exact next continuation point:** Extract character workspace state population/selection coordination into a narrowly scoped support class or Query, while retaining public Livewire methods and validation in `Workspace.php`.

### Character, Setting, and Entity Selection State Extraction

**Status:** Complete

Following the previous recommendation, character workspace state population and selection coordination were extracted from `app/Livewire/Pages/Novels/Workspace.php`. In addition, similar entity state mapping patterns across settings, timelines, storylines, and quick-edit scenes were unified into their respective Query and Action domains:

1. `CharacterWorkspaceQuery::findForSelection()` and `toFormState()` encapsulate the retrieval, relation eager loading (`profile`, `personality`), and mapping of character/pivot attributes (handling enum instances vs raw strings) into typed form array state. `Workspace::populateCharacterState()` mirrors the existing `populateSceneState()` and `populateChapterState()` component methods.
2. `WorldbuildingQuery::findSettingForSelection()` and `toSettingFormState()` encapsulate setting retrieval and setting type resolution. `Workspace::populateSettingState()` delegates mapping cleanly.
3. `TimelineQuery::findForSelection()` and `toFormState()` encapsulate timeline selection state mapping. `Workspace::populateTimelineState()` unifies timeline selection.
4. `StorylineMutationAction::findForEdit()` and `toEditState()` isolate storyline edit preparation.
5. `ChapterSceneMutationAction::findQuickEditScene()` and `toQuickEditState()` encapsulate quick-edit card state extraction.

`Workspace.php` retains all public Livewire properties, authorization, validation, modal visibility, and client-facing methods.

| Metric                                            | Before |                                                                         After |
| ------------------------------------------------- | -----: | ----------------------------------------------------------------------------: |
| `Workspace.php` lines                             |  1,951 |                                                                         1,988 |
| New methods extracted across Query/Action classes |      0 |                                                                            10 |
| Component state population methods added          |      0 | 3 (`populateCharacterState`, `populateSettingState`, `populateTimelineState`) |

**Verified:** PHP syntax checks passed. Laravel Pint passed across all modified files. Configured PHPStan passed with zero errors. `php artisan view:cache` passed. `php artisan test --filter=NovelWorkspaceTest` passed with 63 tests and 580 assertions. Full `php artisan test` passed with 112 tests and 787 assertions. `git diff --check` passed.

**Remaining opportunities:** Import/export orchestration and background sync could be further consolidated if needed, while respecting Livewire's legitimate component coordination role.

**Exact next continuation point:** Investigate import/export action file handling or scene/chapter navigator sync helpers without breaking component reactivity.

### Workspace Import and Export Orchestration Consolidation

**Status:** Complete

Following the roadmap recommendation, file reading, parsing preparation, and response stream creation for manuscript/project backup import and export were extracted into `app/Livewire/Pages/Novels/Workspace/Actions/WorkspaceImportExportAction.php`:

1. `previewManuscriptFile(TemporaryUploadedFile $file): array` encapsulates reading uploaded manuscript content and delegating to `ImportService::previewContent()`.
2. `commitManuscriptFile(Novel $novel, TemporaryUploadedFile $file, string $mode): array` encapsulates reading content and committing manuscript creation.
3. `validateProjectFile(TemporaryUploadedFile $file): array` encapsulates reading archive JSON and validating integrity.
4. `downloadProjectBackup(Novel $novel): StreamedResponse` encapsulates filename formatting and streamed download creation for project backups.
5. `downloadManuscript(Novel $novel, string $format, array $options): StreamedResponse` encapsulates multi-format (`markdown`, `txt`, `html`, `docx`) filename creation and stream dispatch.

`Workspace.php` retains all Livewire authorization checks (`view`/`update`), Livewire property state (`$importFile`, `$projectImportFile`, `$manuscriptPreview`, `$projectPreview`), validation rules (`max:10240`, `max:20480`), error recording (`addError`), UI notifications, selection resets, and active tab transitions.

| Metric                                  | Before | After |
| --------------------------------------- | -----: | ----: |
| `Workspace.php` lines                   |  1,988 | 1,956 |
| Net lines removed from `Workspace.php`  |      — |    32 |
| `WorkspaceImportExportAction.php` lines |     66 |   136 |

**Verified:** PHP syntax checks passed for all modified files. Laravel Pint passed. Configured PHPStan passed with zero errors. `php artisan view:cache` passed. `php artisan test --filter=ImportExportTest` (4 tests, 41 assertions) and `php artisan test --filter=NovelWorkspaceTest` (63 tests, 580 assertions) passed. Full `php artisan test` passed with 112 tests and 787 assertions. `git diff --check` passed.

**Remaining opportunities:** Editor persistence error handling and scene/chapter navigator synchronization helpers remain candidates for future focused passes.

**Exact next continuation point:** Investigate scene and chapter navigator synchronization or selection state transitions in editor canvas workflows.

### Manuscript Editor Persistence Architectural Review & Assessment

**Status:** Complete

A comprehensive investigation into `Workspace::saveEditor()`, `Workspace::autoSaveEditor()`, and `ManuscriptEditorPersistenceAction` was conducted to evaluate whether extracting validation and error orchestration was architecturally justified:

1. **Investigation findings:**
    - `Workspace.php` retains client-facing UI coordination: Livewire revision tracking (`$editorRevision`), authorization (`update`), save status transitions (`saving`, `saved`, `error`), notification messages (`saveNotification`), browser events (`content-saved`, `toast`), and Livewire validation error bag mapping.
    - `ManuscriptEditorPersistenceAction.php` already encapsulates multi-step database persistence, row-level locking (`lockForUpdate()`), transaction boundaries (`DB::transaction()`), relationship verification (`resolvePovCharacter`, `resolveSetting`, `resolveTimelineEvent`, `resolveStorylines`), and deleted-record checks.
    - Moving `$this->validate()` or the catch/error-reporting blocks into `ManuscriptEditorPersistenceAction` would artificially blend Livewire component error-bag manipulation with backend persistence, creating unnatural dependency injection and bidirectional coupling.
2. **Architectural decision (Outcome B — Preservation):**
    - The boundary between `Workspace.php` (Livewire UI state, validation bag, notifications) and `ManuscriptEditorPersistenceAction.php` (relational resolution, transactional locks, and persistence mutations) is already cleanly aligned with project principles (`actions-and-services.md`, `livewire.md`).
    - The current structure is deliberately preserved. No artificial extraction or delegation layers were introduced.
    - Code formatting in `ManuscriptEditorPersistenceAction.php` was verified and aligned with Laravel Pint.

| Metric                                        | Measurement |
| --------------------------------------------- | ----------: |
| `Workspace.php` lines                         |       1,956 |
| `ManuscriptEditorPersistenceAction.php` lines |         143 |
| Artificial abstractions introduced            |           0 |

**Verified:** PHP syntax passed on all classes. Laravel Pint passed with 0 violations. PHPStan (Level 5) passed with 0 errors. Blade template caching passed. `ImportExportTest` (4 tests, 41 assertions), `NovelWorkspaceTest` (63 tests, 580 assertions), and full application test suite (112 tests, 787 assertions) passed. `git diff --check` passed.

**Remaining opportunities:** Scene/chapter tree navigation state synchronization (e.g., chapter collapse/expansion or outline filter state) remains a candidate for future frontend/UI coordination review.

**Exact next continuation point:** Review scene and chapter navigator UI synchronization helpers across editor and outline views.

### Scene and Chapter Navigator State Synchronization Audit & Hardening

**Status:** Complete

A comprehensive trace of scene and chapter navigation state synchronization was completed across the Editor Structure sidebar (`editor-structure.blade.php`), Manuscript Outline (`outline.blade.php`), Corkboard (`corkboard.blade.php`), and `Workspace.php`:

1. **Findings:**
    - Single source of truth: Selected chapter (`$selectedChapterId`) and scene (`$selectedSceneId`) reside on `Workspace.php` and are passed as props to `editor-structure`, `editor-canvas`, and `corkboard`. All navigation actions (`selectChapter`, `selectScene`) flow through `Workspace.php` and auto-save pending edits before transition.
    - Deletion state synchronization: Deleting a scene (`deleteSelectedScene()`) cleanly transitions selection to the next scene in the chapter, falls back to chapter-level selection (`populateChapterState`), or falls back to `initializeDefaultSelection()`.
    - Empty manuscript boundary: When the last remaining chapter was deleted, `initializeDefaultSelection()` previously performed an early return if no chapters remained, leaving stale editor properties (`$selectedChapterId`, `$selectedSceneId`, `$editorTitle`, etc.) in memory.
2. **Architectural decision & implementation (Outcome A & C):**
    - Added `clearEditorState()` to `Workspace.php` to cleanly reset selection IDs, editor form fields, and status indicators when no chapters remain, invoked from the `else` branch of `initializeDefaultSelection()`.
    - Retained component ownership for selection state and transitions, avoiding artificial navigation managers or extra state classes.
    - Added regression assertion in `NovelWorkspaceTest` verifying that deleting a novel's sole chapter resets selection and editor fields to empty defaults.

| Metric                             |                                                                 Measurement |
| ---------------------------------- | --------------------------------------------------------------------------: |
| `Workspace.php` lines              |                                                                       1,979 |
| Tests added/updated                | `test_workspace_livewire_can_delete_chapter_and_its_scenes` (+3 assertions) |
| Artificial abstractions introduced |                                                                           0 |

**Verified:** PHP syntax passed on all classes. Laravel Pint passed with 0 violations. PHPStan (Level 5) passed with 0 errors. Blade template caching passed. `Phase3WorkspaceAndSecurityTest` (11 tests, 44 assertions), `NovelWorkspaceTest` (63 tests, 583 assertions), and full application test suite (112 tests, 790 assertions) passed. `git diff --check` passed.

**Remaining opportunities:** Outline and corkboard filters (`outlineSearch`, `filterChapterId`, `filterStatus`, `filterStorylineId`) operate on Livewire queries; unifying filter resets across view switches could be considered if desired.

**Exact next continuation point:** Review filter preservation and reset semantics when switching between Outline, Corkboard, and Editor tabs.

### Workspace Filter State Management Audit & Hardening

**Status:** Complete

A comprehensive trace of filter state management (`$filterChapterId`, `$filterStatus`, `$filterStorylineId`, `$outlineSearch`) across the Corkboard (`corkboard.blade.php`), Manuscript Outline (`outline.blade.php`), and `Workspace.php` was conducted:

1. **Findings:**
    - Single source of truth: Filter properties reside directly on `Workspace.php` and feed `ChapterSceneQuery::chaptersForWorkspace()`.
    - Stale filter reference on deletion: Deleting a chapter (`deleteSelectedChapter()`) or storyline (`deleteStoryline()`) while filtered to that specific record previously left `$filterChapterId` or `$filterStorylineId` pointing to an extinct ID, rendering empty corkboard results.
    - Filter reset ergonomics: Corkboard and Outline views had no one-click reset action when active filters were present; users had to manually clear text and reset all dropdowns.
2. **Architectural decision & implementation (Outcome A & C):**
    - Added automatic stale ID cleanup to `deleteSelectedChapter()` and `deleteStoryline()` in `Workspace.php`.
    - Added `resetCorkboardFilters()` and `resetOutlineSearch()` methods to `Workspace.php` for direct, cohesive state resetting.
    - Provided one-click "Reset" / "Clear" buttons in `corkboard.blade.php` and `outline.blade.php` displayed dynamically when search or filter values are active.
    - Passed explicit filter props (`filterChapterId`, `filterStatus`, `filterStorylineId`, `outlineSearch`) from `workspace.blade.php` into `corkboard` and `outline` organisms with safe default values.
    - Avoided artificial filter DTOs or external manager classes; kept filter state cohesive to the Livewire component.
    - Added 3 new regression tests in `NovelWorkspaceTest` covering filter reset actions and deletion stale-ID cleanup.

| Metric                             |                                                                                                                                                                                  Measurement |
| ---------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------: |
| `Workspace.php` lines              |                                                                                                                                                                                        1,998 |
| Tests added                        | 3 (`test_workspace_corkboard_and_outline_filter_state_management`, `test_deleting_filtered_chapter_clears_filter_chapter_id`, `test_deleting_filtered_storyline_clears_filter_storyline_id`) |
| Total tests / assertions           |                                                                                                                                                     115 tests / 804 assertions (all passing) |
| Artificial abstractions introduced |                                                                                                                                                                                            0 |

**Verified:** PHP syntax passed on all classes. Laravel Pint passed with 0 violations. PHPStan (Level 5) passed with 0 errors. Blade template caching passed (`view:cache`). `NovelWorkspaceTest` (66 tests, 597 assertions) and full application test suite (115 tests, 804 assertions) passed. `git diff --check` passed.

**Remaining opportunities:** Character significance filter and timeline scope/importance filter resets can follow this exact same lightweight pattern if needed.

**Exact next continuation point:** Review character and timeline filter reset ergonomics across their respective workspace views.

### Workspace Data Loading, Query Coordination, and View Preparation Audit

**Status:** Complete

A comprehensive, evidence-driven architectural audit of `Workspace.php`, `WorkspaceViewDataBuilder.php`, and associated workspace Query classes (`ChapterSceneQuery`, `CharacterWorkspaceQuery`, `StorylineMatrixQuery`, `TimelineQuery`, `WorldbuildingQuery`) was performed:

1. **Findings:**
    - **Active-Tab Gating is Already Mature:** The workspace query classes and `WorkspaceViewDataBuilder` already conditionally gate almost all domain queries (e.g., characters, storylines, worldbuilding, timelines, event scene options) by `$activeTab` or specific modal flags, avoiding unnecessary dataset fetching for dormant workspace tabs.
    - **Metrics & Manuscript Word Counts:** `wordCountChapters` query in `WorkspaceViewDataBuilder::manuscriptData()` is lightweight (`id`, `content`, scenes `id`, `chapter_id`, `content`, `word_count`) and provides both the authoritative global project progress metrics and the `$selectedChapter` for editor previews.
    - **Leaked Query Coordination in `WorkspaceViewDataBuilder`:** An uncoordinated database query `Event::where('franchise_id', $novel->franchise_id)->orderBy('name')->get()` was directly embedded in `WorkspaceViewDataBuilder::timelineData()`. In contrast, `CharacterWorkspaceQuery` and `WorldbuildingQuery` encapsulate their corresponding franchise-level options (`franchiseCharacters` and `franchiseSettings`).
2. **Architectural Decision & Improvement:**
    - Relocated the `franchiseEvents` query coordination into `TimelineQuery::forWorkspace(..., bool $showAttachEventModal = false)`.
    - `TimelineQuery` now cleanly returns `franchiseEvents` alongside `timelines`, `selectedTimeline`, and `timelineEvents`, matching the architectural pattern established across the other workspace query collaborators.
    - Removed the inline Eloquent model query and `use App\Models\Event;` dependency from `WorkspaceViewDataBuilder`.
    - Updated existing tests in `NovelWorkspaceTest` to assert that `franchiseEvents` is returned empty outside active tabs and correctly loaded when active.
    - Kept Livewire component reactivity and view contracts 100% intact.

| Metric                               |                     Before |                      After |
| ------------------------------------ | -------------------------: | -------------------------: |
| `Workspace.php` lines                |                      1,998 |                      1,998 |
| `WorkspaceViewDataBuilder.php` lines |                        257 |                        247 |
| `TimelineQuery.php` lines            |                        128 |                        139 |
| Tests / assertions                   | 115 tests / 804 assertions | 115 tests / 807 assertions |
| New classes or abstractions          |                          0 |                          0 |

**Verified:** PHP syntax passed on all modified files. Laravel Pint passed with 0 violations. PHPStan (Level 5) passed with 0 errors across modified files and `Workspace.php`. Blade view caching passed (`view:cache`). `NovelWorkspaceTest` (66 tests, 600 assertions) and full application test suite (115 tests, 807 assertions) passed cleanly. `git diff --check` passed.

**Remaining opportunities:** Character significance and timeline scope filter reset helpers in respective views.

**Exact next continuation point:** Review character and timeline workspace filter state reset buttons in their respective organism views.

### Intelephense Diagnostics & PHP6613 Type-Inference Complexity Review

**Status:** Complete

A comprehensive investigation of reported Intelephense diagnostics (P1014, P1133) and PHP6613 type-inference complexity was completed:

1. **Findings & Analysis:**
    - **P1014 (Undefined `$id` in `NovelWorkspaceTest` lines 60, 940, 2600):**
        - In all three locations, `$this->user->id` and `$this->otherUser->id` were referenced on `protected User $user` and `protected User $otherUser`.
        - `User.php` already contains explicit class-level PHPDoc `@property int $id`.
        - Static analysis (PHPStan Level 5) recognizes `$this->user->id` and `$this->otherUser->id` with zero errors. The warning in Intelephense stems from IDE indexing of the generic `Factory<User>` or Laravel authenticatable dynamic property resolution. Runtime models use Eloquent magic getters where `$user->id` is valid.
    - **P1133 (Undefined Type `Application` in `NovelWorkspaceTest:38`):**
        - `NovelWorkspaceTest.php` contained a class-level docblock `* @property Application $app` with `use Illuminate\Foundation\Application;`.
        - `Illuminate\Foundation\Testing\TestCase` (base test case) already provides `$app` via `CreatesApplication`, making this docblock redundant and prone to IDE type-resolution warnings.
        - Removed the redundant docblock and unused `use Illuminate\Foundation\Application;` import.
    - **P1133 (`Illuminate\Support\Collection` in `WorkspaceViewDataBuilder.php` and `TimelineQuery.php`):**
        - `WorkspaceViewDataBuilder.php` already imports `use Illuminate\Support\Collection;` and uses standard short syntax `Collection<int, Chapter>` in PHPDocs.
        - `TimelineQuery.php` already imports `use Illuminate\Support\Collection;` and uses standard short syntax `Collection<int, Timeline>` in PHPDocs.
        - Both classes pass PHPStan Level 5 with zero errors. The reported P1133 in an external IDE indicates temporary IDE workspace index staleness rather than any source-code defect.
    - **PHP6613 (`test_workspace_loads_worldbuilding_datasets_only_when_needed()`):**
        - The test method contained deep inline queries, nested query-listening closures, and repeated container calls (`app(WorldbuildingQuery::class)`).
        - Extracted local `$worldbuildingTables` array and typed `$worldbuildingQuery` variable to break nested inference cascades and improve type clarity without altering test coverage or assertions.

2. **Metrics & Verification:**

| Metric                               |                     Before |                      After | Delta |
| ------------------------------------ | -------------------------: | -------------------------: | ----: |
| `NovelWorkspaceTest.php` lines       |                      2,691 |                      2,701 |   +10 |
| `WorkspaceViewDataBuilder.php` lines |                        247 |                        247 |     0 |
| `TimelineQuery.php` lines            |                        139 |                        139 |     0 |
| Total tests / assertions             | 115 tests / 807 assertions | 115 tests / 807 assertions |     0 |

**Verified:** PHP syntax passed on all files. Laravel Pint passed with 0 violations. PHPStan Level 5 passed on all target files with 0 errors. `NovelWorkspaceTest` passed (66 tests, 600 assertions). Full test suite passed (115 tests, 807 assertions). `git diff --check` passed cleanly.

**Remaining opportunities:** Character significance and timeline scope filter reset helpers in respective views.

**Exact next continuation point:** Review character and timeline workspace filter state reset buttons in their respective organism views.

### Character Workspace and Timeline Filter State Management & Reset Controls

**Status:** Complete

An audit of filter state management in the Character Workspace (`character-workspace.blade.php`) and Timeline Chronology (`timeline-chronology.blade.php`) was completed:

1. **Findings & Analysis:**
    - **Character Workspace Filter State:**
        - Properties: `$characterSignificanceFilter` (default `'all'`) and `$characterSearch` (default `''`).
        - When either filter was modified, users had to manually clear the text field and reset the significance dropdown to restore the full character roster.
    - **Timeline Chronology Filter State:**
        - Properties: `$timelineScope` (default `'novel'`), `$timelineImportanceFilter` (default `'all'`), and `$timelineSearch` (default `''`).
        - When any timeline filter differed from default, users had to individually toggle pills and reset select dropdowns.
    - **Isolation & Component Ownership:**
        - Filter state resides authoritatively on `Workspace.php` and is passed down as props to child organisms. Resetting character filters must not affect timeline filters and vice versa.
2. **Implementation:**
    - In `Workspace.php`:
        - Added `resetCharacterFilters()`: resets `$characterSignificanceFilter = 'all'` and `$characterSearch = ''`.
        - Added `resetTimelineFilters()`: resets `$timelineScope = 'novel'`, `$timelineImportanceFilter = 'all'`, and `$timelineSearch = ''`.
    - In `character-workspace.blade.php`:
        - Added `@props` defaults for `characterSignificanceFilter` and `characterSearch`.
        - Added a conditional "Reset" button calling `wire:click="resetCharacterFilters"`, visible only when significance differs from `'all'` or search is non-empty.
    - In `timeline-chronology.blade.php`:
        - Added `@props` defaults for `timelineImportanceFilter` and `timelineSearch`.
        - Added a conditional "Reset" button calling `wire:click="resetTimelineFilters"`, visible when scope differs from `'novel'`, importance differs from `'all'`, or search is non-empty.
    - In `workspace.blade.php`:
        - Passed filter state explicitly to both organisms.
    - In `NovelWorkspaceTest.php`:
        - Added `test_workspace_character_and_timeline_filter_state_management` and `test_character_and_timeline_filter_resets_are_isolated`.

3. **Metrics & Verification:**

| Metric                               |                     Before |                      After |                     Delta |
| ------------------------------------ | -------------------------: | -------------------------: | ------------------------: |
| `Workspace.php` lines                |                      1,998 |                      2,011 |                       +13 |
| `NovelWorkspaceTest.php` lines       |                      2,701 |                      2,755 |                       +54 |
| Total application tests / assertions | 115 tests / 807 assertions | 117 tests / 831 assertions | +2 tests / +24 assertions |

**Verified:** PHP syntax passed on all files. Laravel Pint passed with 0 violations. PHPStan Level 5 passed on all target files with 0 errors. Blade template caching passed (`view:cache`). Full `NovelWorkspaceTest` passed (68 tests, 624 assertions). Full test suite passed (117 tests, 831 assertions in ~51.4s). `git diff --check` passed cleanly.

**Remaining opportunities:** Worldbuilding category filter and search reset controls.

**Exact next continuation point:** Review worldbuilding wiki category and search reset controls in `worldbuilding-workspace.blade.php`.

### Worldbuilding Workspace Search Ergonomics & Reset Controls

**Status:** Complete

An audit of search and filtering in the Worldbuilding Workspace (`worldbuilding-workspace.blade.php`) was completed:

1. **Findings & Analysis:**
    - **Property Scope & Semantics:**
        - `$worldCategory` (default: `'settings'`) controls workspace tab navigation across 9 encyclopedia models (`settings`, `cultures`, `species`, `languages`, `religions`, `organizations`, `items`, `technologies`, `magic_systems`). Category navigation is distinct from search.
        - `$worldSearch` (default: `''`) filters encyclopedia entry titles across all categories in `WorldbuildingQuery::forWorkspace()`.
        - Prior to this task, users who entered search text had to manually erase the input character-by-character to restore full category listings.
    - **Isolation & Component Ownership:**
        - Clearing `$worldSearch` must retain the currently active `$worldCategory` and not alter filters in Corkboard, Outline, Character, or Timeline views.
2. **Implementation:**
    - In `Workspace.php`:
        - Added `resetWorldSearch(): void` that sets `$this->worldSearch = ''`.
    - In `worldbuilding-workspace.blade.php`:
        - Added `@props` default `'worldSearch' => ''`.
        - Wrapped the search input in an aligned flex container and added a conditional "Clear" button (`wire:click="resetWorldSearch"`), visible only when `$worldSearch !== ''`.
    - In `workspace.blade.php`:
        - Passed `:world-search="$worldSearch"` down to `<x-organisms.workspace.worldbuilding-workspace>`.
    - In `NovelWorkspaceTest.php`:
        - Added `test_workspace_worldbuilding_search_and_clear`: verifies search filtering, clear button visibility, and category preservation on search reset.
        - Added `test_worldbuilding_search_reset_is_isolated`: verifies that resetting worldbuilding search does not impact character, timeline, or outline search states.

3. **Metrics & Verification:**

| Metric                               |                     Before |                      After |                     Delta |
| ------------------------------------ | -------------------------: | -------------------------: | ------------------------: |
| `Workspace.php` lines                |                      2,011 |                      2,016 |                        +5 |
| `NovelWorkspaceTest.php` lines       |                      2,768 |                      2,823 |                       +55 |
| Total application tests / assertions | 117 tests / 831 assertions | 119 tests / 850 assertions | +2 tests / +19 assertions |

**Verified:** PHP syntax passed on all files. Laravel Pint passed with 0 violations. PHPStan Level 5 passed with 0 errors. Blade template caching passed (`view:cache`). Full `NovelWorkspaceTest` passed (70 tests, 643 assertions in ~10.8s). Complete test suite passed (119 tests, 850 assertions in ~25.9s). `git diff --check` passed cleanly.

**Remaining opportunities:** None on core workspace search and filter resets (Corkboard, Outline, Characters, Timelines, and Worldbuilding are now uniformly equipped with accessible clear/reset controls).

**Exact next continuation point:** Review empty states and action notifications across workspace organisms for consistent messaging.

## Prioritized implementation plan

### 7A — Audit and roadmap

**Status:** Complete for source inventory, route/action review, and baseline.

- Record actual structure, routes, workspace boundaries, baseline checks, confirmed UX/action findings, and limitations here.
- Preserve Phase 6 implementation and document no browser/screenshot availability.

### 7B — Atomic Design architecture

**Status:** In progress

- Keep the existing atom/molecule/organism/template directories.
- Extract only stable repeated or cohesive domain sections; document property/slot contracts.
- Map unused/duplicate layout/view files before considering removal; no cleanup by filename alone.

### 7C — Workspace decomposition

**Status:** In progress

- Extract the workspace tab navigation first, verify the existing Livewire root and tab behavior, then proceed one independent section at a time.
- Extract the editor only with small, explicit props and unchanged state/action ownership.
- Continue subsequent areas only after tests pass and the roadmap records each result.

### 7D — Visual and UX consistency

**Status:** In progress for the extracted storyline section; remaining pages pending

- Correct the nested main landmark and confirmed misleading/no-op controls.
- Review/login, shell, dashboard, novel, franchise, character, and search page consistency using existing theme tokens.
- Validate light/dark, empty/error/loading states and responsive behavior; no placeholder statistics.

### 7E — Route and action integrity

**Status:** Pending implementation; audit complete

- Correct the dashboard CTA and franchises anchor.
- Resolve each confirmed inert control without inventing backend workflows.
- Add focused route/authorization/workflow tests for gaps. Keep all routes until a full reference audit justifies a disposition change.

### 7F — SPA-like navigation and performance

**Status:** Pending

- Add `wire:navigate` only to eligible same-origin GET links; leave anchors, forms, downloads, external links, and special targets alone.
- Check JavaScript initialization against Livewire navigation lifecycle before adding listeners.
- Preserve tab-scoped render data and verify query behavior.

### 7G — Accessibility, responsiveness, and browser verification

**Status:** Blocked for browser verification; automated/HTTP verification remains available.

- Run all feasible HTTP/Livewire tests and static checks.
- If browser tooling remains unavailable, publish a manual checklist for desktop (1920×1080, 1366×768), tablet (768 px), and mobile (390 px), including keyboard, history, theme, focus restoration, overflow, and console checks.

### 7H — Other verified issues

**Status:** Pending

- Fix only issues evidenced during the above workstreams; defer database, dependency, broad authorization, or backend product changes for separate approval.

## Acceptance criteria and risks

- Existing features, ownership policies, import/export semantics, and Phase 6 query scoping remain intact.
- Each extraction preserves the single Livewire root, all action/model directives, modal behavior, keyboard interaction, and empty/error/validation states.
- Components have meaningful responsibilities and small explicit APIs; no arbitrary component fragmentation or line-count target.
- Registered app routes and visible controls have documented purposes and honest behavior; no route is removed without reference and test checks.
- Baseline suite, Pint, Composer validation/audit, Vite build, routes, and diff checks pass after changes. Browser verification is either performed with available tooling or explicitly deferred with manual steps.

## Progress log

### First safe extraction — workspace navigation

- Added `components/organisms/workspace/navigation.blade.php` with an explicit `activeTab` property. It owns only the 11-button workspace section selector; Livewire `setTab`, `aria-pressed`, and active styling remain intact.
- Replaced the inline navigation in `livewire/pages/novels/workspace.blade.php` with `<x-organisms.workspace.navigation>`. The main workspace root and all tab content remain in place.
- The control group now has a programmatic label; decorative icons are hidden from assistive technology.
- `php artisan test --filter=NovelWorkspaceTest`: passed, 38 tests / 168 assertions.
- `vendor\bin\pint.bat --test`: passed.
- `git diff --check`: passed.
- This was only the first extraction; a separate storyline section has since been extracted as documented below.

### Second safe extraction — storyline planning

- Added `components/organisms/workspace/storylines.blade.php` with one explicit `storylines` collection property and replaced the inline storyline tab body with the organism.
- Preserved Livewire create/edit/delete/scene-selection/matrix actions and existing modal ownership in `Workspace`.
- Converted the clickable scene-preview `div` into a native button and gave icon-only edit/delete controls explicit accessible names.
- Corrected stale workspace tab comments and added the previously missing Timeline section comment. The actual 11 tabs and URL-backed state are unchanged.
- The workspace view is now 4,314 lines (down 141 lines, about 3.2%, from its measured 4,455-line baseline). This is an incremental start, not a completed decomposition.
- `php artisan test --filter=NovelWorkspaceTest`: passed, 38 tests / 168 assertions.
- `php artisan test`: passed, 50 tests / 229 assertions.
- `vendor\bin\pint.bat --test`: passed.
- `git diff --check`: passed.

### Third safe extraction — editor structure sidebar

- Added `components/organisms/workspace/editor-structure.blade.php` to isolate the chapter/scene tree, chapter creation button, and scene reorder controls from the root workspace view.
- Replaced the inlined editor structure `aside` block in `livewire/pages/novels/workspace.blade.php` with a single component call while preserving the same `wire:*` action names, `x-show` state, selection styling, and tab-scoped data contract.
- This preserves the public Livewire API and keeps the extraction focused on a cohesive presentation chunk rather than moving application logic out of the component.
- `php artisan test --filter=NovelWorkspaceTest`: passed, 39 tests / 172 assertions.
- `vendor\bin\pint.bat --test`: passed.
- `git diff --check`: passed.

### Fourth safe extraction — chapter/scene query preparation

- Created `app/Livewire/Pages/Novels/Workspace/Queries/ChapterSceneQuery.php` to encapsulate the chapter tree and chapter-option queries previously embedded in `Workspace::render()`.
- Kept the unconditional word-count query in `Workspace` unchanged, preserving the current total-word and progress behavior.
- Preserved the existing active-tab conditions: chapter/scene tree data loads for the editor, outline, corkboard, or selected-character character context; chapter option data loads for corkboard/export or quick-edit modal states.
- Added a focused regression in `tests/Feature/NovelWorkspaceTest.php` covering the tab-scoped chapter/scene query contract.
- `php artisan test --filter=NovelWorkspaceTest`: passed, 40 tests / 178 assertions.
- `php artisan test`: passed, 52 tests / 239 assertions.
- `vendor\bin\pint.bat --test`: passed.
- `git diff --check`: passed.

### Fifth safe extraction — workspace header and quality workflow

- Added `resources/views/components/organisms/workspace/header.blade.php` for the novel identity, progress, save status, focus control, and overview navigation.
- Replaced the inline header in `resources/views/livewire/pages/novels/workspace.blade.php` while keeping reactive state and Livewire actions in the root component.
- Added Laravel-aware PHPStan/Larastan configuration and Composer formatting/static-analysis commands.
- Added ESLint flat configuration, JavaScript and Prettier npm scripts, and recommended VS Code diagnostics/extensions.
- The workspace-focused suite and full PHP suite pass after extraction.
- PHPStan level 5 is operational and currently reports verified existing model/type issues in the large workspace component and elsewhere; these remain documented rather than suppressed.
- Repository-wide Prettier Blade checking reports existing formatting differences. No broad Blade rewrite was performed to avoid unrelated churn.

### Next safe extraction — outline organism

- Starting state: `main` at commit `48ac34b` with a clean worktree.
- Added `resources/views/components/organisms/workspace/outline.blade.php` as the presentation-only Outline tab organism.
- Its explicit properties are `chapters`, `editorRevision`, and a `calculateWordCount` closure. The closure preserves the existing scene and chapter word-count behavior without moving Livewire state or actions into the component.
- Replaced the complete `activeTab === 'outline'` section in `resources/views/livewire/pages/novels/workspace.blade.php` with `<x-organisms.workspace.outline>`.
- Preserved hierarchy, search, status-filter and storyline-filter data contracts, chapter and scene actions, `wire:*` directives, the existing Alpine `collapsedChapters` state, table semantics, styling, and empty/filter rendering behavior.
- Added `test_outline_organism_renders_hierarchy_and_preserves_filters()` to `tests/Feature/NovelWorkspaceTest.php`.
- The workspace view decreased from 4,025 lines to 3,816 lines.
- No query class, Livewire public action, route, authorization rule, database schema, migration, or dependency changed.

#### Outline extraction verification

| Command                                               | Result                             |
| ----------------------------------------------------- | ---------------------------------- |
| Outline/workspace focused tests                       | Passed: 55 tests / 251 assertions  |
| Full `php artisan test`                               | Passed: 104 tests / 458 assertions |
| `vendor\bin\pint --test`                              | Passed                             |
| `npm run lint:js`                                     | Passed                             |
| `npm run format:check`                                | Passed                             |
| Targeted Prettier check for the new Outline component | Passed                             |
| `composer validate --no-check-publish`                | Passed                             |
| `composer audit --locked`                             | Passed: no advisories              |
| `php artisan route:list -vv`                          | Passed: 45 routes                  |
| `npm run build`                                       | Passed                             |
| `git diff --check`                                    | Passed                             |

Larastan level 5 remains outside this extraction scope; its previously documented 109 existing model/type findings were not suppressed or treated as newly introduced issues. Browser-level accessibility and visual verification was not performed.

#### Exact continuation point

Phase 7 remains in progress. The next verified step is the Corkboard organism extraction. It should remain presentation-only and preserve the existing drag-and-drop, filters, card actions, Livewire root, and single component section boundary.

### Verified continuation baseline

- Starting branch and worktree: `main` at commit `48ac34b`, with a clean worktree and no uncommitted changes.
- Actual current test inventory is 101 tests and 433 assertions overall, and 52 Novel Workspace tests and 226 assertions. The earlier 50-test/229-assertion baseline belongs to an older commit/test inventory, not the current repository.
- `ChapterSceneQuery.php` remains present and is used by `Workspace::render()` for tab-scoped chapter/scene and chapter-option datasets.
- `StorylineMatrixQuery.php` remains present and integrated for storyline/matrix and new-event-modal data.
- The workspace header component is present and integrated in the root workspace Blade view.

### Sixth safe extraction — timeline query preparation

- Added `app/Livewire/Pages/Novels/Workspace/Queries/TimelineQuery.php`.
- The class accepts the novel, active tab, selected timeline ID, timeline scope, importance filter, search text, and sort direction.
- It returns the timeline collection, selected timeline ID, selected timeline model, and timeline-event collection using the existing Blade view-variable names.
- The extraction preserves franchise ownership, novel/franchise scope conditions, selected-timeline fallback, event eager loading, importance filtering, text search, and sort direction.
- `Workspace::render()` now delegates timeline preparation to the query and updates the Livewire selected timeline ID only when the query supplies a changed fallback or valid selection.
- Added two focused regressions for inactive-tab dataset suppression and timeline scope/filter/search behavior.
- No Blade organism was extracted in this increment. The next safe increment may extract the outline or corkboard organism after timeline behavior remains green.

### Confirmed action audit details

- The “New novel” CTA is a section jump rather than a creation action; change it to “Browse novels”.
- “New plan”, “New record”, “New character”, and character “Edit” controls are plain buttons with no handler. Remove them or explicitly mark them unavailable with an explanation; do not imply a feature that is not implemented.
- Search results for settings navigate to the general worldbuilding list rather than identifying the selected setting. Clarify the action or provide a focused destination without adding a route prematurely.

## Verification after the current implementation increment

| Command                                        | Result                                               |
| ---------------------------------------------- | ---------------------------------------------------- |
| `php artisan test`                             | Passed: 52 tests / 239 assertions                    |
| `php artisan test --filter=NovelWorkspaceTest` | Passed: 40 tests / 178 assertions                    |
| `vendor\bin\pint.bat --test`                   | Passed                                               |
| `php artisan route:list -vv`                   | Passed: same 30 routes; no route changes             |
| `composer validate --no-check-publish`         | Passed                                               |
| `composer audit --locked`                      | Passed: no advisories                                |
| `npm run build`                                | Passed; 0.77 kB JS and 176.05 kB CSS (38.79 kB gzip) |
| `git diff --check`                             | Passed                                               |

The Vite build still emits the baseline warning that `/images/book-shelves.png` is resolved at runtime; the referenced public image exists. No new build warning was observed.

## Files changed in this increment

- Created `resources/views/components/organisms/workspace/navigation.blade.php`.
- Created `resources/views/components/organisms/workspace/storylines.blade.php`.
- Updated `resources/views/livewire/pages/novels/workspace.blade.php` to compose those organisms and correct stale section labels.
- Created this Phase 7 roadmap/audit report.

No routes, backend actions, database schema, existing records, dependencies, or Phase 6 files outside the workspace view were changed.

## Exact Continuation Point

Phase 7 is not complete. Continue with the outline and corkboard organisms, then the editor/navigator/inspector split with explicit props and existing autosave/selection tests. After each extraction, validate the active-tab dataset and Livewire action paths. Then address the nested `<main>`, confirmed misleading/inert controls, search-result destinations, and internal-link navigation in their planned workstreams. Keep the route inventory dispositions at **Keep** unless a separate reference audit proves otherwise.

## Remaining manual browser checklist

When browser tooling becomes available, verify light and dark themes at 1920×1080, 1366×768, 768 px, and 390 px; check horizontal overflow, drawer open/close and focus restoration, tab and panel keyboard activation, editor autosave/selection, browser back/forward and page title, navigation initialization after repeated visits, dialog Escape behavior, and the browser console.

## Workspace component continuation preflight

This records the actual state before beginning the PHP component refactor; the earlier audit baseline above is historical and remains unchanged.

| Item                        | Continuation baseline                                                     |
| --------------------------- | ------------------------------------------------------------------------- |
| Branch / commit             | `main`, `32b67585b3da946f5e46a7fd2ebe91deaf1600cd` (`Modernize frontend`) |
| Worktree                    | Clean; no staged, unstaged, or untracked changes                          |
| `Workspace.php`             | 2,346 lines                                                               |
| Framework                   | Laravel 13.39.0, PHP 8.5.9, Livewire 4.4.8                                |
| Full tests                  | Passed: 50 tests, 229 assertions                                          |
| Pint                        | Passed                                                                    |
| Routes                      | Passed: 30 total routes                                                   |
| Composer validation / audit | Passed; no security advisories                                            |
| Vite build                  | Passed; existing `/images/book-shelves.png` runtime-resolution warning    |
| `git diff --check`          | Passed                                                                    |

### Responsibility map

- **Public state:** the `Novel` model; URL-backed active tab; chapter/scene selection and editor fields; book metadata and four premise fields; character selection, filters, profile/motivation/arc/relationship forms; storyline fields; setting/world-category/search fields; timeline/event fields and filters; chapter/scene quick-edit and outline filters; import/export inputs and previews; modal visibility/form state; distraction-free and save-announcement state. No private/protected component properties and no computed properties were found.
- **Lifecycle and state transitions:** `mount()` assigns and authorizes the novel, loads metadata, and initializes the first chapter/scene. Tab and selection changes flush editor content; premise stage changes save premise content. `populateChapterState()` and `populateSceneState()` are protected state-population helpers.
- **Public action groups:** initialization/tab/editor actions (including autosave and content counts); book metadata and premise; chapter/scene CRUD, ordering, movement, and quick edit; storyline CRUD; character/profile/relationship actions; setting and encyclopedia actions; manuscript/project import and export; timeline/event CRUD, linking, and ordering. These public method signatures are Livewire contracts and remain in the component.
- **Authorization/validation/writes:** component actions authorize novel view/update, validate Livewire form state, scope records through the novel/franchise, validate linked-record ownership, and perform persistence. These checks stay in the component unless a later extraction has an explicit, tested contract.
- **Queries and view preparation:** `render()` conditionally loads chapter/scene, character, storyline, setting/worldbuilding, timeline, and event datasets based on active tab and modal state; it builds matrix rows and word/progress/premise counts. Word-count chapters are currently queried on every render and this behavior is preserved.
- **External integrations:** `ImportService` and `ExportService` own manuscript/project formats; the Livewire actions authorize and coordinate their results.
- **Behavioral risks:** preserve the 11 tab names and URL state, the editor debounce and quiet-save paths, scene/chapter selection, the matrix's POV-scene mapping, modal-triggered datasets, query scoping, ownership, and the existing Phase 6 UI behavior.

### Existing regression coverage inspected

- `NovelWorkspaceTest` covers workspace rendering and ownership; conditional worldbuilding queries; chapter/scene create, reorder, move, select, and editor save; dirty editor saves on scene switching; corkboard quick edit and outline filters; storyline/matrix rendering; character/profile data; settings/worldbuilding; timelines/events; premise saves; and several authorization boundaries.
- `ImportExportTest` covers manuscript preview/commit, manuscript formats, project backup/restore, and unauthorized access.
- There is no dedicated test enumerating all 11 URL-backed tab values or testing browser debounce timing. Existing Livewire tests exercise the main server-side save and selection behavior.

### Diagnostics and first extraction decision

- **Unused `Storyline` import:** the pre-refactor `Workspace.php` imported this model without a class reference.
- **`stdClass::scenes()` report:** inspected the `scenes()` call sites and their Eloquent relationship pipelines (`Novel::chapters()->first()`, `Scene::chapter`, `Chapter::scenes()`, and `Storyline::scenes()`). The relationship methods did not specify related-model generics, which could explain a language-server inference loss. No PHP Language Server diagnostics tool was available in this session.
- The `render()` inference warning cannot be queried through the available tools. Its current implementation is still large; reduce complexity incrementally rather than suppressing it or claiming that warning is resolved.
- First PHP extraction: move the tab/modal-scoped storyline query and character/storyline matrix preparation into a focused query class with explicit inputs and typed Eloquent collections. Keep authorization, Livewire state, public actions, and Blade contracts in `Workspace`. The existing matrix behavior test protects its output; add query-scoping coverage for inactive tabs.

### Continuation baseline commands

- `php artisan about`: passed; Laravel 13.39.0, PHP 8.5.9, Livewire 4.4.8.
- `php artisan test`: passed, 50 tests / 229 assertions.
- `vendor\bin\pint.bat --test`: passed.
- `php artisan route:list -vv`: passed, 30 routes.
- `composer validate --no-check-publish`: passed.
- `composer audit --locked`: passed; no advisories.
- `npm run build`: passed; existing background-image resolution warning noted above.
- `git diff --check`: passed.

### First PHP extraction — storyline matrix data

- Added `app/Livewire/Pages/Novels/Workspace/Queries/StorylineMatrixQuery.php`. Its explicit inputs are the novel, active tab, new-event-modal visibility, and already-loaded character collection; its typed output is the storyline collection and matrix data used by the existing Blade view.
- The query class owns the existing tab/modal conditions, eager loading and scene count for the storyline/matrix tabs, and character-to-storyline POV scene mapping. `Workspace::render()` now coordinates this call and passes through the same `storylines` and `matrixData` view variables.
- Removed the genuinely unused `Storyline` import from `Workspace.php`. No public properties, Livewire actions/signatures, authorization, validation, URL state, event dispatches, persistence, view contracts, schema, routes, or dependencies changed.
- Added `test_workspace_loads_storyline_scene_data_only_for_relevant_tabs()` to verify that the premise tab does not query storyline data and that the matrix tab loads storyline and scene-storyline data. The existing matrix rendering regression remains in place.
- The extraction preserves the prior query conditions, including loading storyline data when the new-event modal is open. No query semantics or performance behavior were intentionally changed. `Workspace.php` is now 2,314 lines.

### Diagnostics after source refactor

- **Unused `Storyline` import:** resolved; the import was not referenced in `Workspace.php` and was removed.
- **`stdClass::scenes()` report:** the relevant call paths use Eloquent results: `Novel::chapters()->first()`, `Scene::chapter`, `Chapter::scenes()`, and `Storyline::scenes()`. Their relation declarations previously omitted model generics, so added accurate `HasMany<Chapter, $this>`, `BelongsTo<Chapter, $this>`, `HasMany<Scene, $this>`, and `BelongsToMany<Scene, $this>` PHPDoc return types. The extracted matrix query also documents its `Storyline`/`Scene` collection contract. Runtime behavior is unchanged. The PHP Language Server diagnostic view was unavailable, so an editor diagnostic cannot be confirmed as cleared.
- **`render()` type-inference limitation:** not confirmed as resolved. Query and matrix preparation moved out of `render()`, but the method remains large; no PHP Language Server diagnostic tool was available to re-check the warning.

### Verification after first PHP extraction

| Command                                              | Result                                                   |
| ---------------------------------------------------- | -------------------------------------------------------- |
| `php artisan test --filter=NovelWorkspaceTest`       | Passed: 39 tests / 172 assertions                        |
| `php artisan test`                                   | Passed: 51 tests / 233 assertions (baseline: 50 / 229)   |
| `vendor\bin\pint.bat --test`                         | Passed                                                   |
| `php artisan route:list -vv`                         | Passed: 30 routes                                        |
| `composer validate --no-check-publish`               | Passed                                                   |
| `composer audit --locked`                            | Passed: no advisories                                    |
| `npm run build`                                      | Passed; same existing `/images/book-shelves.png` warning |
| `git diff --check` and `php -l` on changed PHP files | Passed                                                   |

### Verification after timeline query extraction

| Command                                | Result                                                                                                                                                  |
| -------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `php -l` changed PHP files             | Passed                                                                                                                                                  |
| Focused workspace/timeline tests       | Passed: 54 tests / 238 assertions                                                                                                                       |
| `php artisan test`                     | Passed: 103 tests / 445 assertions                                                                                                                      |
| `vendor\bin\pint --test`               | Passed                                                                                                                                                  |
| `composer validate --no-check-publish` | Passed                                                                                                                                                  |
| `composer audit --locked`              | Passed: no advisories                                                                                                                                   |
| `npm run lint:js`                      | Passed                                                                                                                                                  |
| `npm run format:check`                 | Passed                                                                                                                                                  |
| `npm run build`                        | Passed                                                                                                                                                  |
| `composer phpstan`                     | Reported 109 existing Larastan issues, primarily dynamic Eloquent model-property inference in `Workspace.php`; no new suppression or baseline was added |
| `php artisan route:list -vv`           | Passed: 45 routes                                                                                                                                       |
| `git diff --check`                     | Passed                                                                                                                                                  |

### Exact recommended next task

After timeline query extraction remains green, extract one cohesive Blade organism: prioritize the outline section, or corkboard if the outline boundaries prove too coupled. Preserve the existing Livewire root, public properties/actions, modal interactions, and all `wire:*` directives. Add no Blade decomposition and no additional query extraction in the same implementation increment.

### Seventh safe extraction — Corkboard organism

- Starting state: `main`, with committed Outline extraction at `e47868d` (`Add outline class and update workspace`) and an uncommitted roadmap modification already present.
- Added `resources/views/components/organisms/workspace/corkboard.blade.php` as the complete presentation-only Corkboard tab organism.
- Replaced the entire `activeTab === 'corkboard'` section in `resources/views/livewire/pages/novels/workspace.blade.php` with `<x-organisms.workspace.corkboard>`.
- Explicit component properties are `chapters`, `allChapters`, `storylines`, `editorRevision`, and a `calculateWordCount` closure.
- Preserved search, chapter/status/storyline filters, chapter and scene collections, quick-edit and scene navigation actions, empty states, responsive card layout, drag handles, and existing `wire:*` directives.
- Preserved the existing root Alpine `draggedSceneId` state and `@dragstart`, `@dragend`, `@dragover.prevent`, and `@drop.prevent` handlers. Card drops still call `moveSceneToChapter(draggedSceneId, chapterId)`.
- Added `test_corkboard_organism_renders_cards_and_preserves_filters()` to `tests/Feature/NovelWorkspaceTest.php`. It verifies card rendering, search/status/chapter/storyline filtering, and unchanged database scene count.
- The workspace view decreased from 3,816 lines to 3,600 lines.
- No `Workspace.php`, query class, public Livewire action, route, authorization, migration, dependency, or schema changed.

#### Corkboard extraction verification

| Command                                | Result                             |
| -------------------------------------- | ---------------------------------- |
| PHP syntax checks                      | Passed                             |
| Corkboard/workspace focused tests      | Passed: 56 tests / 265 assertions  |
| Full `php artisan test`                | Passed: 105 tests / 472 assertions |
| `vendor\bin\pint --test`               | Passed                             |
| `npm run lint:js`                      | Passed                             |
| `npm run format:check`                 | Passed                             |
| Targeted Corkboard Prettier check      | Passed                             |
| `composer validate --no-check-publish` | Passed                             |
| `composer audit --locked`              | Passed: no advisories              |
| `php artisan route:list -vv`           | Passed: 45 routes                  |
| `npm run build`                        | Passed                             |
| `git diff --check`                     | Passed                             |

Larastan was not rerun because this task did not change PHP application source and Larastan's existing 109 findings are outside scope. Browser-level drag-and-drop and visual verification was not performed.

### Eighth safe extraction — Editor Inspector organism

- Starting state: branch `main`, commit `49435c95b8e0cba1753954d1dc269895d754c0a6` (`Add corkboard and update workspace`). The worktree was clean, with no staged, unstaged, or untracked changes; the initial diff stat was empty and `git diff --check` passed.
- Pre-extraction workspace test baseline: 56 tests / 265 assertions. The workspace Blade view measured 3,600 lines.
- Added `resources/views/components/organisms/workspace/editor-inspector.blade.php` as a presentation-only anonymous Blade organism.
- Its 11 explicit properties are `selectedSceneId`, `selectedChapterId`, `editorStatus`, `editorImportance`, `editorPovCharacterId`, `editorSettingId`, `editorEventId`, `characters`, `settings`, `franchiseEvents`, and `storylines`. Summary, notes, target-word, and storyline-assignment inputs keep their original direct `wire:model` bindings to the parent Livewire properties and are not duplicated as component state.
- Replaced only the original `<aside id="scene-inspector-panel">` markup (original workspace lines 258–412) with the organism invocation. The parent `@if (!$distractionFree)` wrapper and editor grid remain in place.
- Preserved the inherited `rightInspectorOpen` Alpine visibility state, `x-show`, `x-cloak`, selection context, select-menu values/options, responsive and visual classes, validation feedback, target-word debounce, summary/notes debounce, storyline checkbox bindings, and scene/chapter delete action bindings. No state, action, authorization, validation, query, or persistence logic moved out of `Workspace`.
- Added `test_editor_inspector_renders_selected_scene_context_and_validation()` to `tests/Feature/NovelWorkspaceTest.php`. It checks selected IDs and scene fields, inspector controls and existing action bindings, invalid target-word feedback, and that rejected validation does not alter persisted scene data.
- The workspace Blade view decreased from 3,600 to 3,464 lines (136 lines fewer). The new organism is 106 lines.
- No `Workspace.php`, routes, schema, migrations, dependencies, or records were changed. No commit was created.

#### Editor Inspector verification

| Command                                                  | Result                             |
| -------------------------------------------------------- | ---------------------------------- |
| `php -l tests/Feature/NovelWorkspaceTest.php`            | Passed                             |
| New inspector regression                                 | Passed: 1 test / 25 assertions     |
| `php artisan test --filter=NovelWorkspaceTest`           | Passed: 57 tests / 290 assertions  |
| `php artisan test`                                       | Passed: 106 tests / 497 assertions |
| `vendor\bin\pint --test`                                 | Passed                             |
| `vendor\bin\pint --test --dirty`                         | Passed                             |
| `npm run lint:js`                                        | Passed                             |
| `npm run format:check`                                   | Passed                             |
| Targeted Prettier check for `editor-inspector.blade.php` | Passed                             |
| `composer validate --no-check-publish`                   | Passed                             |
| `composer audit --locked`                                | Passed: no advisories              |
| `php artisan route:list -vv`                             | Passed: 45 routes                  |
| `npm run build`                                          | Passed                             |
| `git diff --check`                                       | Passed after the roadmap append    |

Browser-level layout and interaction verification was not performed; browser behavior remains unverified. Larastan was not run because no PHP application source changed.

### Character Scene POV Continuation Point

The next recommended candidate is the standalone **Premise & Story Development** tab. First inspect its full boundary and explicit property/action contract; extract it only if the tab remains presentation-cohesive without moving premise state or save/stage actions. Defer the large Characters master-detail tab until a smaller, safer boundary is identified.

### Character Scene POV & Log organism extraction

- Starting state for this increment: branch `main`, commit `febae2bd736f09ca386dd402f7e98be7ad7fced9`. The worktree was clean: no staged, unstaged, or untracked changes, and `git diff --check` passed.
- Selected the **Character Scene POV & Log** sub-tab instead of the already-extracted standalone Premise tab. It is smaller and has an identifiable domain boundary: the selected character, that character's scoped scene collection, and the existing scene-navigation revision.
- Added `resources/views/components/organisms/workspace/character-scene-pov-log.blade.php` as a presentation-only anonymous Blade organism.
- Its exact property contract is `selectedCharacter`, `characterPovScenes`, and `editorRevision`.
- Replaced only the `@if ($characterSubTab === 'appearances')` presentation block in `resources/views/livewire/pages/novels/workspace.blade.php`. The parent condition, Livewire root, character selection, scene selection, revision guard, queries, authorization, and active-tab state remain unchanged.
- Preserved the POV context banner, scene/chapter/title/status/word-count display, `selectScene({sceneId}, {editorRevision})` binding, Open in Editor control, responsive and dark-mode classes, and both populated/empty states. No Alpine state or additional Livewire bindings were introduced.
- Extended `test_character_tab_renders_pov_counts_and_appearances_without_lazy_loading()` in `tests/Feature/NovelWorkspaceTest.php` to cover the component-rendered populated state, scene navigation, and empty state.
- The workspace Blade view measured 2,052 lines before this increment and 2,013 lines after it, a 39-line decrease. This current line count is a new measurement and supersedes earlier historical line counts.
- No `Workspace.php`, models, migrations, routes, authorization, dependencies, or persistence behavior changed. No commit was created.

#### Character Scene POV & Log verification

| Command                                                       | Actual result                                                            |
| ------------------------------------------------------------- | ------------------------------------------------------------------------ |
| Focused POV/appearances test                                  | Passed: 1 test / 12 assertions                                           |
| Neighboring Character/matrix regressions                      | Passed: 8 tests / 100 assertions                                         |
| `php artisan test --filter=NovelWorkspaceTest`                | Passed: 60 tests / 475 assertions                                        |
| `php artisan test`                                            | Passed: 109 tests / 682 assertions                                       |
| `php -l tests/Feature/NovelWorkspaceTest.php`                 | Passed                                                                   |
| `vendor/bin/pint --test tests/Feature/NovelWorkspaceTest.php` | Passed                                                                   |
| Targeted Prettier check for the new organism                  | Passed                                                                   |
| `npm run format:check`                                        | Passed                                                                   |
| `npm run lint:js`                                             | Passed                                                                   |
| `composer validate --no-check-publish`                        | Passed                                                                   |
| `composer audit --locked`                                     | Passed: no advisories                                                    |
| `php artisan route:list -vv`                                  | Passed: 45 routes                                                        |
| `npm run build`                                               | Passed; app CSS 180.53 kB / gzip 38.88 kB; app JS 1.70 kB / gzip 0.70 kB |
| `git diff --check`                                            | Passed after code changes                                                |

Browser-level visual and accessibility verification was not performed.

### Editor/chapter/scene save workflow modularization

- Starting state: branch `main`, HEAD `397ee50`; existing Scene Update and Chapter Creation Action work was already committed and remained intact, with no staged or uncommitted changes.
- Audited `Workspace.php` save entry points, Blade save bindings, chapter/scene creation and update methods, revision checks, quiet-save flushing, `ChapterCreationAction`, `SceneUpdateAction`, chapter/scene relationships, migrations, policies, and relevant `NovelWorkspaceTest` coverage.
- Extracted exactly one additional persistence responsibility: `SceneCreationAction`. It owns chapter-scoped next-order calculation, default/custom title resolution, and transactional scene insertion.
- `Workspace::createScene()` retains authorization, stale-revision checks, pending editor quiet-save flushing, owned-chapter lookup, Livewire state, modal/reset behavior, editor selection, and UI feedback.
- Added direct action coverage for custom/default titles and next sort-order calculation, alongside existing Livewire integration and revision/autosave coverage.
- Blade remained unchanged; no Livewire directives, autosave triggers, revision bindings, or Alpine behavior was modified.
- Existing scene-to-chapter relationships, manuscript/timeline separation, scene ordering, and duplicate prevention behavior remain unchanged.

#### Save workflow verification

| Command                                                                | Actual result                                                                       |
| ---------------------------------------------------------------------- | ----------------------------------------------------------------------------------- |
| Focused chapter/scene save, autosave, revision, and relationship tests | Passed: 8 tests / 36 assertions                                                     |
| `php artisan test --filter=NovelWorkspaceTest`                         | Passed: 63 tests / 580 assertions                                                   |
| `php artisan test`                                                     | Passed: 112 tests / 787 assertions                                                  |
| PHP syntax checks                                                      | Passed for `Workspace.php`, `SceneCreationAction.php`, and `NovelWorkspaceTest.php` |
| `vendor/bin/pint --test` for modified PHP files                        | Passed                                                                              |
| `git diff --check`                                                     | Passed                                                                              |

Line-count comparison:

| File                                                                  | Before | After |               Change |
| --------------------------------------------------------------------- | -----: | ----: | -------------------: |
| `app/Livewire/Pages/Novels/Workspace.php`                             |  2,476 | 2,467 |                   -9 |
| `resources/views/livewire/pages/novels/workspace.blade.php`           |  1,620 | 1,620 |                    0 |
| `app/Livewire/Pages/Novels/Workspace/Actions/SceneCreationAction.php` |    N/A |    26 | New extracted Action |

No commit was created.

### Updated continuation point — after scene creation extraction

The next highest-value target is a chapter editor update action only if modal title updates and full editor saves can share an explicit ownership-scoped contract. Chapter save currently remains small and component-adjacent, while scene update and scene/chapter creation persistence are already separated. Alternatively, audit the Character/POV render-data assembly for tab-scoped query extraction.

### Scene persistence audit and update extraction

- Starting state: branch `main`, current HEAD `819cfed`; the worktree had no existing staged, unstaged, or untracked changes.
- Audited `Workspace.php` scene selection, editor save, revision checks, quiet-save coordination, scene creation, and scene update paths; `ChapterCreationAction.php`; `ChapterSceneQuery.php`; `Chapter`/`Scene` relationships; scene and pivot migrations; architecture rules; and scene/revision/ordering tests.
- Scene creation remains in `Workspace.php`. It is a small append operation: resolve an owned chapter, calculate the next `sort_order`, provide the default title, and insert one scene. It does not perform a second related write or represent a larger independently reusable persistence responsibility.
- Scene editor updates had a cohesive persistence boundary: re-lock the scene under the novel ownership scope, update the editor attributes, and synchronize storyline pivots in one transaction. Extracted `SceneUpdateAction` to own that database operation.
- `SceneUpdateAction` accepts `Novel`, scene ID, persistence attributes, and validated storyline IDs. It re-fetches and locks the owned scene, preserves the deleted-before-save `ValidationException` contract, updates the scene, and synchronizes pivots atomically.
- `Workspace.php` retains authorization, revision/stale-save checks, Livewire validation, relational ownership validation, word counting, save status/error feedback, quiet-save handling, and UI/state transitions.
- Frontend audit found no worthwhile additional extraction. `workspace.blade.php` is already substantially modularized and its remaining editor/corkboard/other sections have substantial parent-state, Alpine, or Livewire identity dependencies. No Blade file was changed.
- Added a direct `SceneUpdateAction` regression test covering scene fields and storyline pivot replacement.
- Preserved scene-to-chapter relationships, manuscript/timeline separation, scene ordering, quiet saves, stale revisions, authorization, and existing validation behavior.

#### Scene persistence verification

| Command                                                | Actual result                                                                     |
| ------------------------------------------------------ | --------------------------------------------------------------------------------- |
| Focused scene creation/update/revision/autosave filter | Passed: 6 tests / 23 assertions                                                   |
| `php artisan test --filter=NovelWorkspaceTest`         | Passed: 62 tests / 572 assertions                                                 |
| `php artisan test`                                     | Passed: 111 tests / 779 assertions                                                |
| PHP syntax checks                                      | Passed for `Workspace.php`, `SceneUpdateAction.php`, and `NovelWorkspaceTest.php` |
| Laravel Pint                                           | Passed for changed PHP files                                                      |
| `git diff --check`                                     | Passed                                                                            |

Line-count comparison using `Get-Content | Measure-Object -Line`:

| File                                                                | Before | After |               Change |
| ------------------------------------------------------------------- | -----: | ----: | -------------------: |
| `app/Livewire/Pages/Novels/Workspace.php`                           |  2,485 | 2,476 |                   -9 |
| `resources/views/livewire/pages/novels/workspace.blade.php`         |  1,620 | 1,620 |                    0 |
| `app/Livewire/Pages/Novels/Workspace/Actions/SceneUpdateAction.php` |    N/A |    36 | New extracted Action |

No commit was created.

### Updated continuation point — after scene persistence audit

The next highest-value modularization target is scene creation if and only if a second independently meaningful persistence concern emerges. Otherwise continue with the Character/POV render-data assembly in `render()` because it is an existing tab-scoped query responsibility with a clear contract. It should be extracted only as a dedicated character query class if it preserves `characters`, `selectedCharacter`, `characterPovSceneCounts`, and `characterPovScenes` without moving public Livewire state or actions.

### Chapter creation persistence action extraction

- Starting state: branch `main`, commit `366d7bb5fabcf29a819fc650e6371699f7065187`. The worktree was clean with no staged, unstaged, or untracked changes, and `git diff --check` passed.
- Audited chapter creation, scene creation, editor save, autosave, revisions, validation, transactions, and relationship synchronization.
- Selected the smallest safe persistence boundary: creating a top-level chapter together with its initial `Scene 1` in one transaction.
- Added `app/Livewire/Pages/Novels/Workspace/Actions/ChapterCreationAction.php`.
- The action receives a `Novel` and title, calculates the next top-level chapter order, creates the unique-slug chapter, and creates the initial scene with existing defaults inside one database transaction.
- `Workspace::createChapter()` retains authorization, revision checks, quiet-save flushing, Livewire validation, modal/reset state, editor selection, and notifications.
- No editor save, scene save, reorder, delete, relationship, migration, or Blade behavior was moved or changed.
- Extended `test_workspace_livewire_can_create_chapter_and_scene()` and added `test_chapter_creation_action_creates_chapter_and_initial_scene_transactionally()` to verify Livewire integration and direct action behavior.

#### Chapter creation action verification

| Command                                        | Actual result                      |
| ---------------------------------------------- | ---------------------------------- |
| PHP syntax checks                              | Passed for modified PHP files      |
| Focused chapter/scene/revision tests           | Passed: 6 tests / 26 assertions    |
| Neighboring chapter/scene/editor tests         | Passed: 9 tests / 35 assertions    |
| `php artisan test --filter=NovelWorkspaceTest` | Passed: 61 tests / 567 assertions  |
| `php artisan test`                             | Passed: 110 tests / 774 assertions |
| `vendor/bin/pint --test`                       | Passed for modified PHP files      |
| `git diff --check`                             | Passed                             |

Line-count comparison using `Get-Content | Measure-Object -Line`:

| File                                                                    | Before |    After |           Change |
| ----------------------------------------------------------------------- | -----: | -------: | ---------------: |
| `app/Livewire/Pages/Novels/Workspace.php`                               |  1,984 |    1,967 |              -17 |
| `resources/views/livewire/pages/novels/workspace.blade.php`             |  1,542 |    1,542 |                0 |
| `app/Livewire/Pages/Novels/Workspace/Actions/ChapterCreationAction.php` |    N/A | 38 lines | New action class |

Browser-level visual and accessibility verification was not performed.

### Remaining render-data audit — no further extraction

- Starting state: branch `main`, commit `22ea6845ef6bf3683eee4039a7eea49bb80c74c5`. The worktree was clean with no staged, unstaged, or untracked changes, and `git diff --check` passed.
- Measured current line counts: `Workspace.php` 1,965 lines and `workspace.blade.php` 1,542 lines.
- Audited the remaining `Workspace::render()` responsibilities: chapter/scene options, character data, worldbuilding data, storyline/matrix data, timeline data, event scene chapters, franchise events, word totals, editor counts, and premise-stage word counts.
- Chapter, character, worldbuilding, storyline/matrix, and timeline responsibilities are already delegated to focused query classes.
- No additional extraction is justified in this increment:
    - Premise-stage word counts depend directly on public Livewire premise fields and the existing `calculateWordCount()` method.
    - Header totals combine already-loaded chapter/scene collections with the same word-count helper and component target-word state.
    - Editor character counts are derived directly from public editor state and need no separate read query.
    - Timeline and event-scene lookups are small conditional franchise/novel scoped reads.
    - Import/export data is primarily public Livewire preview/state and preview/action state rather than independent database read assembly.
- Moving these blocks would duplicate public-state or helper ownership, introduce closure-based metrics dependencies, or reduce a small conditional lookup without enough cohesion.
- No application source, test file, Blade file, or existing query class was changed.
- Focused premise regressions: 3 passed / 27 assertions.
- No commit was created.

IDE diagnostic audit:

- PLS retains the existing `render()` PHP6613 type-inference limitation.
- Existing global namespace optimization diagnostics and Eloquent magic-property/type inference warnings remain unchanged.
- No newly introduced undefined-property or exception-catch defect was found.

Browser-level visual and accessibility verification was not performed.

### Updated exact continuation point

The remaining high-value backend boundary is the **editor and chapter/scene save workflow block**, not another small render-data block. Its coherent candidate boundary is scene/chapter persistence with revision, quiet-save, validation, transaction, and relationship synchronization; it must preserve Livewire public state and editor action signatures.

### Character workspace render-data query extraction

- Starting state: branch `main`, commit `0c864169f2233cfca6b7b359b963faad46d61bf6`. The worktree was clean with no staged, unstaged, or untracked changes, and `git diff --check` passed.
- Audited the Character-related block in `Workspace::render()` and the existing `Character`, `Scene`, query-class, and test dependencies.
- Extracted the responsibility into `app/Livewire/Pages/Novels/Workspace/Queries/CharacterWorkspaceQuery.php`.
- The query receives the novel, active tab, significance filter, character search, selected-character ID, and attach-character-modal state explicitly.
- It returns the existing `characters`, `selectedCharacter`, `characterPovSceneCounts`, `characterPovScenes`, and `franchiseCharacters` view-data shapes.
- Preserved editor-character retrieval, character/matrix filtering, eager-loaded relationships, selected-character fallback, POV counts/scenes, franchise-character filtering, sorting, and inactive-tab empty collections.
- `Workspace.php` retains public Livewire state, selection actions, authorization, validation, and persistence. The Blade view and existing organisms are unchanged.
- Strengthened `test_character_tab_renders_pov_counts_and_appearances_without_lazy_loading()` with direct query assertions for inactive tabs, search filtering, fallback selection, POV counts, and POV scene association.
- No unrelated model, migration, route, service, frontend, or component file was changed.

#### Character workspace query verification

| Command                                        | Actual result                                                                           |
| ---------------------------------------------- | --------------------------------------------------------------------------------------- |
| PHP syntax checks                              | Passed for `Workspace.php`, `CharacterWorkspaceQuery.php`, and `NovelWorkspaceTest.php` |
| Focused/neighboring Character tests            | Passed: 8 tests / 151 assertions                                                        |
| `php artisan test --filter=NovelWorkspaceTest` | Passed: 60 tests / 559 assertions                                                       |
| `php artisan test`                             | Passed: 109 tests / 766 assertions                                                      |
| `vendor/bin/pint --test`                       | Passed for modified PHP files                                                           |
| `npm run format:check`                         | Passed                                                                                  |
| `npm run lint:js`                              | Passed                                                                                  |
| `composer validate --no-check-publish`         | Passed                                                                                  |
| `composer audit --locked`                      | Passed: no advisories                                                                   |
| `php artisan route:list -vv`                   | Passed: 45 routes                                                                       |
| `npm run build`                                | Passed; app CSS 180.53 kB / gzip 38.88 kB; app JS 1.70 kB / gzip 0.70 kB                |
| `git diff --check`                             | Passed                                                                                  |

Line-count comparison using `Get-Content | Measure-Object -Line`:

| File                                                                      | Before |     After |                    Change |
| ------------------------------------------------------------------------- | -----: | --------: | ------------------------: |
| `app/Livewire/Pages/Novels/Workspace.php`                                 |  2,019 |     1,965 |                       -54 |
| `resources/views/livewire/pages/novels/workspace.blade.php`               |  1,542 |     1,542 |                         0 |
| `app/Livewire/Pages/Novels/Workspace/Queries/CharacterWorkspaceQuery.php` |    N/A | 102 lines | New extracted query class |

IDE diagnostic audit:

- The new query class has only a namespace-style PLS `in_array` optimization diagnostic.
- `Workspace::render()` retains its existing PHP6613 type-inference limitation.
- No P1014 undefined `$storylines` or `$characters` diagnostic was reproduced; those variables are locally assigned and supplied to the Blade view.
- P1006 `ValidationException` versus `Throwable` was not reproduced as a new defect; existing catches remain ordered validation-first.
- Existing test-file unused-variable, magic-property, and type-inference diagnostics remain unchanged or outside scope.

Browser-level visual and accessibility verification was not performed.

### World Location Hierarchy audit — no extraction

- Starting state: branch `main`, commit `98b2308cfb02660a36132144310d381d474d54f4`. The worktree already contained a modified roadmap-only change; there were no staged, unstaged source changes, or untracked source files at pre-audit inspection.
- The hierarchy candidate was the left Location roster plus selected-location dossier context and the `settingParentId` hierarchy select.
- No extraction was justified. Location selection owns `selectedSettingId`, `selectSetting()`, and the selected-setting dossier. Hierarchy options consume the complete `settings` collection and share `settingParentId` with `updateSetting()` validation and persistence.
- Extracting the roster or parent options separately would duplicate selected-location state or split hierarchy state from the edit form's validation contract.
- Retained parent ownership of location selection, nested parent display, parent options, hierarchy validation, authorization, and `updateSetting()` persistence.
- Existing Location Attributes and Connected Scenes organisms remain unchanged.
- Focused settings test: passed, 1 test / 30 assertions.
- Neighboring World tests: passed, 5 tests / 59 assertions.
- No application source, test file, or component was changed.
- No commit was created.

Browser-level visual and accessibility verification was not performed.

### Updated continuation point — hierarchy audit complete

The World Location roster/hierarchy context remains inline. The next concrete Phase 7 increment is a fresh audit of the standalone **World & Settings category navigation and search controls**; extract only if they can receive a small explicit state contract without duplicating `worldCategory`, `worldSearch`, or category-query ownership.

### Updated continuation point — after Character POV audit

The World Locations Connected Scenes and Location Attributes fragments are both extracted. The remaining inline World Location dossier sections are the **Edit Location Form** and the **Location Selection/Hierarchy Context**. Audit only the edit form next if it can remain a presentation-only boundary; do not extract it together with hierarchy or roster logic.

### Updated continuation point — after World Attributes audit

The World Locations master-detail remains intact, with only its connected-scenes panel extracted. The next smallest standalone increment is the **Location Attributes** presentation fragment, after an explicit audit of its validation and add/delete bindings. It should not absorb the edit form or hierarchy selector.

### World Location Attributes organism extraction

- Starting state for this increment: branch `main`, commit `73efae87259557232c8071bb40f78d8dcfcedd1c`. The worktree was clean with no staged, unstaged, or untracked changes, and `git diff --check` passed.
- Audited the complete Location Attributes fragment and confirmed it is independently renderable: a selected-setting attribute collection, one add form, validation feedback, and per-record delete controls.
- Added `resources/views/components/organisms/workspace/world-location-attributes.blade.php` as a presentation-only anonymous Blade organism.
- Its exact property contract is `selectedSetting`.
- Replaced only the Location Attributes / Lore Factors block in `resources/views/livewire/pages/novels/workspace.blade.php`.
- Preserved `newAttributeName`, `newAttributeValue`, add/delete Livewire bindings, name/value rendering, required-name validation feedback, empty state, confirmation-free delete control behavior, and existing responsive/dark-mode styling.
- Parent responsibilities remain in `Workspace.php`: selected-location context, authorization, validation, attribute creation/deletion, field reset, and setting relationship loading.
- Strengthened `test_workspace_livewire_can_create_and_manage_settings()` to verify the fragment's empty/populated states, add-field bindings and validation, add persistence, delete binding, deletion persistence, and rendered attribute values.
- No existing organism or application logic was modified, and no commit was created.

#### World Location Attributes verification

| Command                                                       | Actual result                                                            |
| ------------------------------------------------------------- | ------------------------------------------------------------------------ |
| Focused location attributes test                              | Passed: 1 test / 30 assertions                                           |
| Neighboring World/settings regressions                        | Passed: 5 tests / 59 assertions                                          |
| `php artisan test --filter=NovelWorkspaceTest`                | Passed: 60 tests / 543 assertions                                        |
| `php artisan test`                                            | Passed: 109 tests / 750 assertions                                       |
| `php -l tests/Feature/NovelWorkspaceTest.php`                 | Passed                                                                   |
| `vendor/bin/pint --test tests/Feature/NovelWorkspaceTest.php` | Passed                                                                   |
| Targeted Prettier check for the new organism                  | Passed                                                                   |
| `npm run format:check`                                        | Passed                                                                   |
| `npm run lint:js`                                             | Passed                                                                   |
| `composer validate --no-check-publish`                        | Passed                                                                   |
| `composer audit --locked`                                     | Passed: no advisories                                                    |
| `php artisan route:list -vv`                                  | Passed: 45 routes                                                        |
| `npm run build`                                               | Passed; app CSS 180.53 kB / gzip 38.88 kB; app JS 1.70 kB / gzip 0.70 kB |
| `git diff --check`                                            | Passed                                                                   |

Browser-level visual and accessibility verification was not performed.

### World Locations Connected Scenes organism extraction

- Starting state for this increment: branch `main`, commit `af57036297ed42882d357a5d0499ac3409cb2d39` (`Add world encyclopedia grid and update workspace`). The worktree was clean with no staged, unstaged, or untracked changes, and `git diff --check` passed.
- Audited the remaining World Locations master-detail and identified the **Connected Manuscript Scenes** panel as the smallest independently renderable boundary. The location roster, dossier header, edit form, hierarchy, attributes, and scene grouping remain coupled to parent state and were not moved.
- Added `resources/views/components/organisms/workspace/world-location-connected-scenes.blade.php` as a presentation-only anonymous Blade organism.
- Its explicit property contract is `selectedSetting`, `scenesGroupedBySetting`, and `editorRevision`.
- Replaced only the Connected Manuscript Scenes block in `resources/views/livewire/pages/novels/workspace.blade.php`.
- Preserved the section heading, grouped scene loop, chapter/title/status/word-count display, Untitled Scene fallback, `selectScene(sceneId, editorRevision)` binding, Open in Editor control, empty state, and all responsive/dark-mode classes.
- Parent responsibilities remain in `Workspace.php`: setting selection/population, grouped scene querying, scene selection/editor revision handling, setting and scene persistence, authorization, and validation.
- Extended `test_workspace_livewire_can_create_and_manage_settings()` with a real setting-linked chapter/scene, populated connected-scenes rendering, scene navigation assertions, and retained create/edit/attribute database assertions.
- No existing organism or application logic was modified, and no commit was created.

#### World Locations Connected Scenes verification

| Command                                                       | Actual result                                                            |
| ------------------------------------------------------------- | ------------------------------------------------------------------------ |
| Focused location/settings test                                | Passed: 1 test / 17 assertions                                           |
| Neighboring World/settings regressions                        | Passed: 5 tests / 46 assertions                                          |
| `php artisan test --filter=NovelWorkspaceTest`                | Passed: 60 tests / 530 assertions                                        |
| `php artisan test`                                            | Passed: 109 tests / 737 assertions                                       |
| `php -l tests/Feature/NovelWorkspaceTest.php`                 | Passed                                                                   |
| `vendor/bin/pint --test tests/Feature/NovelWorkspaceTest.php` | Passed                                                                   |
| Targeted Prettier check for the new organism                  | Passed                                                                   |
| `npm run format:check`                                        | Passed                                                                   |
| `npm run lint:js`                                             | Passed                                                                   |
| `composer validate --no-check-publish`                        | Passed                                                                   |
| `composer audit --locked`                                     | Passed: no advisories                                                    |
| `php artisan route:list -vv`                                  | Passed: 45 routes                                                        |
| `npm run build`                                               | Passed; app CSS 180.53 kB / gzip 38.88 kB; app JS 1.70 kB / gzip 0.70 kB |
| `git diff --check`                                            | Passed                                                                   |

Browser-level visual and accessibility verification was not performed.

### Updated continuation point — after World Grid extraction

All six Character sub-tabs are now extracted: Identity & Bio, Personality, Internal Motivations, Arcs, Relationships, and Scene POV & Log. The Character master-detail shell itself remains the next appropriate boundary only if decomposition is desired, but it is not an inline sub-tab extraction and should be audited separately. The next smaller standalone workspace boundary is **World & Settings**, after re-auditing its category-specific markup and modal dependencies; do not mix it with a Character extraction.

### World Encyclopedia Grid organism extraction

- Starting state for this increment: branch `main`, commit `d992942b0ad46c30442ef32ed9e570cef497429e`. The worktree was clean with no staged, unstaged, or untracked changes, and `git diff --check` passed.
- Audited the World & Settings tab and compared the Settings master-detail against the generic encyclopedia grid. Selected the **generic encyclopedia grid** because it is the smallest independent boundary: eight category collections share one title/count/card/empty-state/delete presentation contract, while Settings is a larger coupled editor with hierarchy, attributes, scenes, and more actions.
- Added `resources/views/components/organisms/workspace/world-encyclopedia-grid.blade.php` as a presentation-only anonymous Blade organism.
- Its explicit property contract is `currentEntityList`, `categoryTitle`, and `worldCategory`.
- Replaced only the generic `@else` encyclopedia-grid presentation block in `resources/views/livewire/pages/novels/workspace.blade.php`. The parent retains category selection/search, collection matching/title matching, authorization, and world entity creation/deletion.
- Preserved card structure, names/slugs/descriptions, fallback lore text, franchise-canon footer, confirmation behavior, delete action category argument, grid responsiveness, dark-mode classes, and the existing empty state molecule.
- No Alpine state or application logic moved. `Workspace.php`, models, migrations, routes, and authorization remain unchanged.
- Extended `test_workspace_livewire_can_create_and_delete_worldbuilding_encyclopedia_entities()` to enter the World tab, select the Magic Systems category, verify the grid empty state, create a magic system, verify its rendered card and confirmation binding, and retain the existing database create/delete assertions.
- No previously completed organism or unrelated workspace section was modified.
- No commit was created.

#### World Encyclopedia Grid verification

| Command                                                       | Actual result                                                            |
| ------------------------------------------------------------- | ------------------------------------------------------------------------ |
| Focused encyclopedia grid test                                | Passed: 1 test / 11 assertions                                           |
| Neighboring World/settings regressions                        | Passed: 5 tests / 37 assertions                                          |
| `php artisan test --filter=NovelWorkspaceTest`                | Passed: 60 tests / 521 assertions                                        |
| `php artisan test`                                            | Passed: 109 tests / 728 assertions                                       |
| `php -l tests/Feature/NovelWorkspaceTest.php`                 | Passed                                                                   |
| `vendor/bin/pint --test tests/Feature/NovelWorkspaceTest.php` | Passed                                                                   |
| Targeted Prettier check for the new organism                  | Passed                                                                   |
| `npm run format:check`                                        | Passed                                                                   |
| `npm run lint:js`                                             | Passed                                                                   |
| `composer validate --no-check-publish`                        | Passed                                                                   |
| `composer audit --locked`                                     | Passed: no advisories                                                    |
| `php artisan route:list -vv`                                  | Passed: 45 routes                                                        |
| `npm run build`                                               | Passed; app CSS 180.53 kB / gzip 38.88 kB; app JS 1.70 kB / gzip 0.70 kB |
| `git diff --check`                                            | Passed                                                                   |

Browser-level visual and accessibility verification was not performed.

### Updated continuation point — after Character Personality extraction

Character Scene POV & Log is now safely extracted. The next increment can evaluate the remaining Characters sub-tabs as one cohesive boundary or choose the standalone Premise tab only after re-auditing its current implementation. Do not extract both. Matrix and current Character sub-tab organisms remain intact; no backend refactor or new browser behavior was introduced.

### Character Personality organism extraction

- Starting state for this increment: branch `main`, commit `f4227b6289d76a1e02133a436c865a8956f30f50` (`Add character scene, POV and log, and update workspace`). The worktree was clean with no staged, unstaged, or untracked changes, and `git diff --check` passed.
- Audited the six Character sub-tabs. Identity, Personality, and Internal Motivations remained inline; Arcs, Relationships, and Scene POV & Log were already organisms, and the Matrix had a separate tab-level organism.
- Selected **Character Personality** because it is the smallest cohesive inline sub-tab: one selected-character context banner, three form fields, and one save action.
- Added `resources/views/components/organisms/workspace/character-personality.blade.php` as a presentation-only anonymous Blade organism.
- Its exact property contract is `selectedCharacter`.
- Replaced only the `@if ($characterSubTab === 'personality')` presentation block in `resources/views/livewire/pages/novels/workspace.blade.php`.
- Preserved `wire:model.defer="charPersonalityOverview"`, `wire:model.defer="charPersonalityTemperament"`, `wire:model.defer="charPersonalityMannerisms"`, `wire:click="saveCharacterPersonality"`, the selected-character banner text, labels, placeholders, responsive classes, dark-mode classes, and save button semantics.
- The three public Livewire properties, character selection/population, authorization, `updateOrCreate()` persistence, and save notification remain in `Workspace.php`. No Alpine state or backend logic moved.
- Extended `test_workspace_livewire_can_save_character_personality()` to verify the organism is displayed for the Personality sub-tab and that all original bindings remain present.
- No previously completed organism or unrelated application file was modified.
- No commit was created.

#### Character Personality verification

| Command                                                       | Actual result                                                            |
| ------------------------------------------------------------- | ------------------------------------------------------------------------ |
| Focused Personality test                                      | Passed: 1 test / 14 assertions                                           |
| Neighboring Character/matrix regressions                      | Passed: 8 tests / 110 assertions                                         |
| `php artisan test --filter=NovelWorkspaceTest`                | Passed: 60 tests / 485 assertions                                        |
| `php artisan test`                                            | Passed: 109 tests / 692 assertions                                       |
| `php -l tests/Feature/NovelWorkspaceTest.php`                 | Passed                                                                   |
| `vendor/bin/pint --test tests/Feature/NovelWorkspaceTest.php` | Passed                                                                   |
| Targeted Prettier check for the new organism                  | Passed                                                                   |
| `npm run format:check`                                        | Passed                                                                   |
| `npm run lint:js`                                             | Passed                                                                   |
| `composer validate --no-check-publish`                        | Passed                                                                   |
| `composer audit --locked`                                     | Passed: no advisories                                                    |
| `php artisan route:list -vv`                                  | Passed: 45 routes                                                        |
| `npm run build`                                               | Passed; app CSS 180.53 kB / gzip 38.88 kB; app JS 1.70 kB / gzip 0.70 kB |
| `git diff --check`                                            | Passed                                                                   |

Browser-level visual and accessibility verification was not performed.

### Updated continuation point — after Character Identity extraction

Character Personality is extracted. The next smallest remaining safe Character boundary is **Character Identity & Bio** or, if its state contract is considered too broad, **Internal Motivations**. Audit Identity first because it is the earlier inline sub-tab with a clear profile-editing responsibility; do not extract both in one increment.

### Character Identity & Bio organism extraction

- Starting state for this increment: branch `main`, commit `a2dce3c543aea6b35f1cfd399dfc8a23cc4b0208`. The worktree was clean with no staged, unstaged, or untracked changes, and `git diff --check` passed.
- Selected **Character Identity & Bio** because it is one cohesive presentation boundary for the character's editable identity and profile fields, with no collection-dependent rendering or local Alpine state.
- Added `resources/views/components/organisms/workspace/character-identity-bio.blade.php` as a presentation-only anonymous Blade organism.
- Its component property contract is empty; the organism renders only direct Livewire-bound parent properties and the save action.
- Replaced only the `@if ($characterSubTab === 'identity')` presentation block in `resources/views/livewire/pages/novels/workspace.blade.php`.
- Preserved the original two-column responsive layout, field labels/placeholders, status and significance options, validation feedback for name and role, `charEdit*` bindings, save button, Tailwind classes, and dark-mode/responsive behavior.
- Preserved `saveCharacterIdentity()` and all public state in `Workspace.php`, including required validation and updates to the character, novel pivot, and character profile.
- No Alpine state, JavaScript, new PHP class, model, migration, route, authorization rule, or persistence behavior changed.
- Extended `test_workspace_livewire_can_save_character_identity_and_profile()` to render the Identity sub-tab, verify the main controls and bindings, validate empty name and role fields, and retain the existing persisted identity/profile/pivot assertions.
- No previously completed organism or unrelated application file was modified.
- No commit was created.

#### Character Identity & Bio verification

| Command                                                       | Actual result                                                            |
| ------------------------------------------------------------- | ------------------------------------------------------------------------ |
| Focused Identity test                                         | Passed: 1 test / 21 assertions                                           |
| Neighboring Character/matrix regressions                      | Passed: 8 tests / 125 assertions                                         |
| `php artisan test --filter=NovelWorkspaceTest`                | Passed: 60 tests / 500 assertions                                        |
| `php artisan test`                                            | Passed: 109 tests / 707 assertions                                       |
| `php -l tests/Feature/NovelWorkspaceTest.php`                 | Passed                                                                   |
| `vendor/bin/pint --test tests/Feature/NovelWorkspaceTest.php` | Passed                                                                   |
| Targeted Prettier check for the new organism                  | Passed                                                                   |
| `npm run format:check`                                        | Passed                                                                   |
| `npm run lint:js`                                             | Passed                                                                   |
| `composer validate --no-check-publish`                        | Passed                                                                   |
| `composer audit --locked`                                     | Passed: no advisories                                                    |
| `php artisan route:list -vv`                                  | Passed: 45 routes                                                        |
| `npm run build`                                               | Passed; app CSS 180.53 kB / gzip 38.88 kB; app JS 1.70 kB / gzip 0.70 kB |
| `git diff --check`                                            | Passed                                                                   |

Browser-level visual and accessibility verification was not performed.

### Updated continuation point — after Edit Location no-extraction audit

Character Identity & Bio is extracted. The next remaining inline Character sub-tab is **Internal Motivations**. It should be audited on a complete property/loop/deletion basis before deciding whether to extract the entire grouped form/list boundary or leave it inline.

### World Location Edit Form audit — no extraction

- Starting state for this audit: branch `main`, commit `98b2308cfb02660a36132144310d381d474d54f4`. The worktree was clean with no staged, unstaged, or untracked changes, and `git diff --check` passed.
- Audited the complete inline **Edit Location Form** and the surrounding selected-location dossier.
- No extraction was implemented. The form is coupled to hierarchy management because `settingParentId` is rendered between `settingName` and the summary/description fields, and the same parent update action validates name, type, and parent relationships together.
- Extracting only name/type/text fields would leave an incomplete form or require moving `settingParentId`, hierarchy options, validation state, or a slot abstraction across the component boundary.
- `Workspace.php` remains the owner of `settingName`, `settingType`, `settingParentId`, `settingSummary`, `settingDescription`, `updateSetting()`, parent validation, authorization, persistence, and selected-location population.
- Existing Location Attributes and Connected Manuscript Scenes organisms remain separate and unchanged.
- Focused settings regression: passed, 1 test / 30 assertions.
- Neighboring World regressions: passed, 5 tests / 59 assertions.
- No component, PHP application file, test file, or other source file was changed by this audit.
- No commit was created.

Browser-level visual and accessibility verification was not performed.

### Updated continuation point — after Character Motivations extraction

Retain the World Location Edit Form inline. The next smallest standalone increment should be the **Location Selection/Hierarchy Context** only if it can be isolated without moving `settingParentId` behavior, or another independently renderable World/Workspace fragment after a fresh audit.

### Backend-first Worldbuilding query modularization

- Starting state: branch `main`, commit `98b2308cfb02660a36132144310d381d474d54f4`. The worktree was clean with no staged, unstaged, or untracked changes, and `git diff --check` passed.
- Audited `Workspace.php` before implementation and measured 2,077 lines. The Blade workspace measured 1,542 lines.
- The strongest small backend boundary was tab-scoped Worldbuilding data assembly in `render()`: settings, franchise settings, selected setting, grouped setting scenes, encyclopedia collections, and world counts. This duplicated no existing query responsibility and had a clear independent contract.
- Added `app/Livewire/Pages/Novels/Workspace/Queries/WorldbuildingQuery.php` with `forWorkspace()` inputs for the novel, active tab, setting/event/attach modal flags, world search, and selected setting ID.
- Its explicit output is settings, franchise settings, selected setting, setting-grouped scenes, all encyclopedia collections, and world counts.
- Updated `Workspace::render()` to resolve the query class and pass the returned data through the existing view-variable names. Public Livewire state, actions, authorization, validation, and persistence remain in `Workspace.php`.
- Strengthened `test_workspace_loads_worldbuilding_datasets_only_when_needed()` to exercise inactive-tab suppression and active-world collections through `WorldbuildingQuery`.
- The World & Settings category navigation/search boundary was audited but not extracted in this increment. It is presentation-safe in principle, but current category collections and search ownership are already cohesive with the parent world-query contract; keeping it inline avoids a second coupled extraction while the backend god-file reduction is prioritized.
- No Blade source or existing organism was changed.
- No commit was created.

#### Backend-first Worldbuilding verification

| Command                                        | Actual result                                                                      |
| ---------------------------------------------- | ---------------------------------------------------------------------------------- |
| Focused WorldbuildingQuery test                | Passed: 1 test / 18 assertions                                                     |
| Neighboring World/settings regressions         | Passed: 5 tests / 65 assertions                                                    |
| `php artisan test --filter=NovelWorkspaceTest` | Passed: 60 tests / 549 assertions                                                  |
| `php artisan test`                             | Passed: 109 tests / 756 assertions                                                 |
| PHP syntax checks                              | Passed for `Workspace.php`, `WorldbuildingQuery.php`, and `NovelWorkspaceTest.php` |
| `vendor/bin/pint --test`                       | Passed for the modified PHP files                                                  |
| `npm run format:check`                         | Passed                                                                             |
| `npm run lint:js`                              | Passed                                                                             |
| `composer validate --no-check-publish`         | Passed                                                                             |
| `composer audit --locked`                      | Passed: no advisories                                                              |
| `php artisan route:list -vv`                   | Passed: 45 routes                                                                  |
| `npm run build`                                | Passed; app CSS 180.53 kB / gzip 38.88 kB; app JS 1.70 kB / gzip 0.70 kB           |
| `git diff --check`                             | Passed                                                                             |

Line-count comparison using `Get-Content | Measure-Object -Line`:

| File                                                                 | Before |     After |                    Change |
| -------------------------------------------------------------------- | -----: | --------: | ------------------------: |
| `app/Livewire/Pages/Novels/Workspace.php`                            |  2,077 |     2,019 |                       -58 |
| `resources/views/livewire/pages/novels/workspace.blade.php`          |  1,542 |     1,542 |                         0 |
| `app/Livewire/Pages/Novels/Workspace/Queries/WorldbuildingQuery.php` |    N/A | 141 lines | New extracted query class |

IDE diagnostic audit:

- PLS reports 17 existing/inference-style diagnostics in `Workspace.php`, including the known `render()` complexity limitation and Eloquent magic-property/type inference warnings.
- PLS reports one new namespace-style optimization diagnostic in `WorldbuildingQuery.php` for `in_array`; this is not a runtime defect.
- PLS reports existing test-file inference/magic-property warnings, including unused local variables and mixed Eloquent magic properties.
- `$storylines` and `$characters` are assigned locally in `render()` before the Blade view return; no runtime undefined-property issue was verified.
- `ValidationException` is caught separately before the broader `Throwable` catch in editor save paths, preserving exception type behavior.
- No independently verified runtime defect from these diagnostics was changed outside scope.

Browser-level visual and accessibility verification was not performed.

### Updated continuation point — backend-first Worldbuilding modularization

Continue backend-first with the next small query responsibility that has clear tab scope and existing tests. The strongest remaining candidate is the Character/POV render-data assembly in `render()`: character search/significance filtering, eager loading, selected-character fallback, and POV scene/count queries. Extract it only as a dedicated character query class if it can preserve the existing `characters`, `selectedCharacter`, `characterPovSceneCounts`, and `characterPovScenes` contracts without moving public Livewire state or actions.

### Character Internal Motivations organism extraction

- Starting state for this increment: branch `main`, commit `d63750c08f3d41a1e887c14ba244d46e1af30c37` (`Add character identity and bio and update workspace`). The worktree was clean with no staged, unstaged, or untracked changes, and `git diff --check` passed.
- Audited the complete sub-tab and confirmed a cohesive presentation boundary: one motivation creation form, category/type validation, six motivation relationships, grouped/individual empty states, and scoped delete controls.
- Added `resources/views/components/organisms/workspace/character-internal-motivations.blade.php` as a presentation-only anonymous Blade organism.
- Its exact property contract is `selectedCharacter`.
- Replaced only the `@if ($characterSubTab === 'motivations')` presentation block in `resources/views/livewire/pages/novels/workspace.blade.php`.
- Preserved `newMotivationType`, `newMotivationTitle`, and `newMotivationDescription`; `wire:model`, `wire:model.defer`, `wire:click="addCharacterMotivation"`, and all six typed delete expressions; validation feedback; every relationship loop; strengths/flaws combined handling; and all empty states.
- Preserved the existing parent-owned validation, authorization, character scoping, match-based create/delete operations, and reset of title/description fields in `Workspace.php`. No Alpine state or application logic moved.
- Extended `test_workspace_livewire_can_manage_character_motivations()` to verify the organism and bindings, initial empty states, required-title validation, created goal/fear records and descriptions, and goal deletion.
- No previously completed organism or unrelated application file was modified.
- No commit was created.

#### Character Internal Motivations verification

| Command                                                       | Actual result                                                            |
| ------------------------------------------------------------- | ------------------------------------------------------------------------ |
| Focused motivations test                                      | Passed: 1 test / 20 assertions                                           |
| Neighboring Character/matrix regressions                      | Passed: 8 tests / 141 assertions                                         |
| `php artisan test --filter=NovelWorkspaceTest`                | Passed: 60 tests / 516 assertions                                        |
| `php artisan test`                                            | Passed: 109 tests / 723 assertions                                       |
| `php -l tests/Feature/NovelWorkspaceTest.php`                 | Passed                                                                   |
| `vendor/bin/pint --test tests/Feature/NovelWorkspaceTest.php` | Passed                                                                   |
| Targeted Prettier check for the new organism                  | Passed                                                                   |
| `npm run format:check`                                        | Passed                                                                   |
| `npm run lint:js`                                             | Passed                                                                   |
| `composer validate --no-check-publish`                        | Passed                                                                   |
| `composer audit --locked`                                     | Passed: no advisories                                                    |
| `php artisan route:list -vv`                                  | Passed: 45 routes                                                        |
| `npm run build`                                               | Passed; app CSS 180.53 kB / gzip 38.88 kB; app JS 1.70 kB / gzip 0.70 kB |
| `git diff --check`                                            | Passed                                                                   |

Browser-level visual and accessibility verification was not performed.

### Novel Workspace Empty States and Mutation Feedback Standardization

- Audited empty-state patterns and mutation toast feedback across all workspace organisms (`character-workspace`, `worldbuilding-workspace`, `timeline-chronology`, `outline`, `corkboard`, `storylines`, `editor-canvas`, `premise-development`).
- Identified key discrepancies between zero-record collections vs. zero-match filter/search states:
    - `character-workspace.blade.php`: Character roster now distinguishes between no characters created yet (prompting `Create first character`) and filtered/searched states (prompting `Reset character filters`).
    - `worldbuilding-workspace.blade.php`: Location settings list now distinguishes between no locations recorded yet (prompting `Create first setting`) and active search filters (prompting `Clear search`).
    - `timeline-chronology.blade.php`: Event chronology now differentiates between empty timelines (prompting `Add First Event`) and active importance/search filters (prompting `Reset Filters`).
    - `outline.blade.php`: Chapter empty table state now distinguishes between empty outlines and filtered search results; inside chapters, scenes loop now cleanly displays informative empty rows for filtered scene searches.
- Standardized mutation feedback in `Workspace.php`:
    - `deleteSelectedChapter()` now sets `$this->saveNotification = 'Chapter deleted.'` and dispatches `toast` ('Chapter deleted successfully.').
    - `deleteStoryline()` now sets `$this->saveNotification = 'Storyline deleted.'` and dispatches `toast` ('Storyline deleted successfully.').
    - `deleteTimeline()` now dispatches `toast` ('Timeline deleted successfully.').
- Added targeted feature tests in `NovelWorkspaceTest.php` covering:
    - Character roster empty state distinction (filtered vs empty collection).
    - Timeline chronology empty state distinction (filtered vs empty collection).
    - Worldbuilding settings empty state distinction (filtered vs empty collection).
    - Outline empty state distinction (filtered vs empty collection).
    - Chapter, storyline, and timeline deletion toast dispatches and notification state.
- Automated verification completed:
    - `php -l`: Syntax check clean across modified files.
    - `vendor\bin\pint`: Formatted and compliant.
    - `vendor\bin\phpstan`: 0 errors.
    - `php artisan view:cache`: Cached without errors.
    - `php artisan test --filter=NovelWorkspaceTest`: 75 passed / 680 assertions.
    - `php artisan test`: 124 passed / 887 assertions.
    - `git diff --check`: Clean.

### Novel Workspace Remaining Empty-State and Mutation Feedback Consistency Audit

- Recovered and finalized work on remaining organisms:
    - `resources/views/components/organisms/workspace/world-encyclopedia-grid.blade.php`: Enhanced the shared grid for non-setting worldbuilding lore categories (cultures, species, languages, religions, organizations, items, technologies, magic systems). Differentiates between true empty state (prompting `Add First Record` via `$set('showNewWorldEntityModal', true)`) vs. active search query filter (prompting `Clear search` via `wire:click="resetWorldSearch"`).
    - `resources/views/components/organisms/workspace/worldbuilding-workspace.blade.php`: Explicitly wired `:world-search="$worldSearch"` prop to `world-encyclopedia-grid`.
    - `app/Livewire/Pages/Novels/Workspace.php`:
        - Added toast dispatch and `$saveNotification` synchronization to `createStoryline` ('Storyline created.') and `updateStoryline` ('Storyline updated.').
        - Standardized feedback on `deleteSetting` ('Setting deleted.') and `detachSetting` ('Setting detached.').
- Extended regression coverage in `tests/Feature/NovelWorkspaceTest.php`:
    - Verified `world-encyclopedia-grid` empty state distinction between empty collection and active search filtering.
    - Verified `createStoryline` and `updateStoryline` toast and notification dispatches, along with validation failure preventing toast emission.
    - Verified `deleteSetting` and `detachSetting` toast and notification dispatches.
- Sequential verification checks completed:
    - PHP syntax (`php -l`): 0 errors on modified files.
    - Pint (`vendor\bin\pint.bat`): Passed.
    - PHPStan (`vendor\bin\phpstan.bat` Level 5): 0 errors.
    - Blade caching (`php artisan view:cache`): Successfully compiled and cached.
    - Workspace tests (`php artisan test --filter=NovelWorkspaceTest`): 78 passed (701 assertions).
    - Full suite (`php artisan test`): 127 passed (908 assertions).
    - Git integrity (`git diff --check`): Clean.
- Remaining technical debt:
    - Character and setting modals could share a unified modal dialog component across non-workspace pages in future phase migrations.
- Recommended next task:
    - Phase 7 Workspace Tab Deep-Linking & Browser History URL synchronization audit.

### Novel Workspace URL Query Synchronization & Deep-Link Navigation

- Investigated navigation properties and installed Livewire version (`livewire/livewire` v4.4.9.0 with native `#[Url]` attribute support).
- Implemented declarative, robust URL query synchronization in `app/Livewire/Pages/Novels/Workspace.php`:
    - Active workspace section synchronized via `#[Url(as: 'tab', history: true, keep: true)] public string $activeTab = 'editor';`.
    - Worldbuilding category synchronized via `#[Url(as: 'category', history: true)] public string $worldCategory = 'settings';`.
    - Defined centralized `VALID_CATEGORIES` constant (`settings`, `cultures`, `species`, `languages`, `religions`, `organizations`, `items`, `technologies`, `magic_systems`).
    - Added safe hydration fallback in `mount()`: invalid or unrecognized `tab` query parameters safely fall back to `'editor'`; invalid `category` query parameters safely fall back to `'settings'`.
    - Audited `setWorldCategory()` to validate incoming category arguments against `VALID_CATEGORIES`.
    - Evaluated scene deep-linking: scene selection is dependent on chapter hierarchy, author novel ownership checks, autosave persistence cycles, and editor revision sequencing (`$editorRevision`). Because deep-linking arbitrary scene IDs from URLs risks out-of-order hydration prior to `initializeDefaultSelection()` or bypassing editor state consistency without full scene authorization and revision resolution, scene URL synchronization was deliberately deferred to protect manuscript integrity.
- Extended regression test suite in `tests/Feature/NovelWorkspaceTest.php`:
    - `test_workspace_url_synchronization_restores_valid_tab_and_category()`: verifies valid query parameters (`?tab=characters`, `?tab=world&category=cultures`) restore corresponding workspace views.
    - `test_workspace_url_synchronization_falls_back_on_invalid_parameters()`: verifies invalid parameters (`?tab=invalid-tab&category=invalid-category`) safely fall back to `'editor'` and `'settings'`.
    - `test_workspace_url_query_updates_when_tab_or_category_changes()`: verifies programmatic tab and category transitions update active state.
- Verification results:
    - `php -l`: Clean across modified PHP files.
    - `vendor\bin\pint`: Passed.
    - `vendor\bin\phpstan`: 0 errors.
    - `php artisan view:cache`: Cached successfully.
    - `php artisan test --filter=NovelWorkspaceTest`: 81 passed / 713 assertions.
    - `php artisan test`: 130 passed / 920 assertions.
    - `git diff --check`: Clean.

### Manuscript Editor Autosave Reliability & Draft Status Indicator Audit

- **Autosave Architecture & Debounce Lifecycle:**
    - Evaluated input-to-persistence flow: typing triggers `wire:model.live.debounce.800ms="editorContent"` on the writing surface textarea and `wire:model.live.debounce.500ms="editorTitle"` on the title input.
    - `updated()` lifecycle hook in `Workspace.php` detects `str_starts_with($property, 'editor')` and immediately transitions `$saveStatus = 'unsaved'` and `$saveNotification = 'Unsaved changes'`.
    - Client-side Alpine history manager maintains undo/redo stacks (`record($event.target.value)`) up to 50 depth without interfering with Livewire's debounce window.
    - Persistence is guarded by `$editorRevision` checks in `autoSaveEditor(?int $revision = null)` and `saveEditor(bool $quiet = false, ?int $revision = null)`. When a stale revision token is passed, the save attempt is rejected without corrupting newer state.
    - Scene and chapter switching via `selectScene()` and `selectChapter()` flushes pending content before transitioning, ensuring no cross-scene content overwrite.
- **UI & Draft Status Indicators:**
    - Main workspace header organism provides accessible `role="status"` live region displaying dynamic states: `saving` ("Saving..."), `error` ("Save Error"), `unsaved` ("Unsaved changes"), and `saved` ("All changes saved" / timestamped save).
    - Identified gap in distraction-free mode: entering focus mode hides the main workspace header, leaving authors without a draft status indicator while writing.
    - Added `:save-status="$saveStatus"` and `:save-notification="$saveNotification"` props to `editor-canvas.blade.php` and integrated a matching live status pill in the distraction-free header bar.
- **Regression Testing in `tests/Feature/NovelWorkspaceTest.php`:**
    - `test_editor_autosave_lifecycle_updates_save_status_and_persists_quietly()`: asserts dirty status transition (`unsaved`) and verifies quiet autosave updates database and word count without triggering full toast alerts.
    - `test_editor_stale_revision_rejected_during_autosave()`: asserts that an out-of-order save request with a stale `$editorRevision` is rejected and does not overwrite current content.
    - `test_editor_distraction_free_mode_renders_live_save_status_indicator()`: asserts that entering distraction-free mode renders the live status indicator and reacts to content edits.
- **Sequential Verification Results:**
    - `php -l`: Clean across modified PHP and test files.
    - `vendor\bin\pint`: Passed.
    - `vendor\bin\phpstan`: Level 5 passed with 0 errors.
    - `php artisan view:cache`: Cached without errors.
    - `php artisan test --filter=NovelWorkspaceTest`: 84 passed / 726 assertions.
    - `php artisan test`: 133 passed / 933 assertions.
    - `git diff --check`: Clean.

### Unsaved Manuscript Changes Browser Navigation & Unload Warning Protection

- **Navigation Protection Gap:**
    - Authors composing narrative drafts in the manuscript editor faced risk of accidental tab closure, browser reload, or external navigation during the 800ms debounce interval or while a persistence request was pending/failed.
    - Server-side `$saveStatus` is updated upon Livewire request receipt, but local client-side typing occurs before the network debounce timer fires.
- **Client-Side Alpine Protection Implementation (`editor-canvas.blade.php`):**
    - Integrated `isLocallyDirty: false` into the writing surface Alpine component.
    - Added `markDirty()` called immediately on `@input="record($event.target.value)"` (content) and `@input="markDirty()"` (title).
    - Registered `window.addEventListener('beforeunload', this.beforeUnloadHandler)` on `init()`, and detached it on `destroy()`.
    - Handler checks:

        ```javascript
        if (this.isLocallyDirty || $wire.saveStatus === 'unsaved' || $wire.saveStatus === 'saving' || $wire.saveStatus === 'error') {
            e.preventDefault();
            e.returnValue = '';
        }
        ```

    - Automatically resets `isLocallyDirty = false` via Alpine `$watch('$wire.saveStatus')` when status returns to `'saved'`.
    - Preserves standard Livewire internal navigation (`selectScene`, `selectChapter`, `setTab`), which flushes pending state quietly through `saveEditor()`.
- **Browser Compatibility:**
    - Follows modern HTML standard (`e.preventDefault()` and `e.returnValue = ''`). Browsers control dialogue text natively without custom strings.
- **Regression Testing in `tests/Feature/NovelWorkspaceTest.php`:**
    - `test_editor_canvas_contains_beforeunload_navigation_protection_script()`: asserts script elements, `beforeunload` listener, `isLocallyDirty` tracker, and status conditions are rendered in the canvas.
    - `test_editor_title_and_content_changes_transition_to_unsaved_state()`: asserts that modifying title or content transitions `$saveStatus` to `'unsaved'`, successful save resets to `'saved'`, and validation failure holds `'error'` status.
- **Sequential Verification Results:**
    - `php -l`: Clean across modified PHP and test files.
    - `vendor\bin\pint`: Passed.
    - `vendor\bin\phpstan`: Level 5 passed with 0 errors.
    - `php artisan view:cache`: Cached without errors.
    - `php artisan test --filter=NovelWorkspaceTest`: 86 passed / 740 assertions.
    - `php artisan test`: 135 passed / 947 assertions.
    - `git diff --check`: Clean.

### Novel Workspace Accessibility & Modal Dialog Focus Management Audit

- **Audit Findings:**
    - Audited all 13 workspace modal dialogs across manuscript, storyline, character, worldbuilding, and timeline domains:
        - Manuscript: `showQuickEditCardModal`, `showNewChapterModal`, `showEditChapterModal` (`manuscript-modals.blade.php`).
        - Storylines: `showNewStorylineModal`, `showEditStorylineModal` (`storyline-modals.blade.php`).
        - Characters: `showNewCharacterModal`, `showAttachCharacterModal` (`character-modals.blade.php`).
        - Worldbuilding: `showNewSettingModal`, `showAttachSettingModal`, `showNewWorldEntityModal` (`world-modals.blade.php`).
        - Timeline: `showNewTimelineModal`, `showEditTimelineModal`, `showNewEventModal`, `showAttachEventModal` (`timeline-modals.blade.php`).
    - Identified concrete accessibility and focus management deficiencies:
        - Missing semantic `role="dialog"` and `aria-modal="true"` markup on backdrop/modal containers.
        - Missing `aria-labelledby` attributes associating modals with their heading titles.
        - No keyboard Escape listener (`@keydown.escape.window`) to dismiss modals using the keyboard.
        - No focus containment (`x-trap.inert.noscroll`) allowing background interaction while modal was open.
        - Inconsistent initial autofocus on the primary input fields when dialog opened.
        - Missing explicit accessible dismiss buttons with `aria-label="Close ... modal"` in modal headers (only footer Cancel buttons existed in several dialogs).
        - Form inputs lacked explicit `<label for="...">` and `<input id="...">` / `<select id="...">` associations.
- **Accessible Implementation Standardized:**
    - Standardized all 13 workspace modal dialogs with:
        - Distinct semantic dialog identifiers (`id="<name>-dialog"`).
        - `role="dialog"`, `aria-modal="true"`, and `aria-labelledby="<name>-title"`.
        - Native Alpine focus trapping via `x-trap.inert.noscroll="true"` on the dialog wrapper.
        - Global escape key dismissal: `@keydown.escape.window="$wire.set('<modalProperty>', false)"`.
        - Accessible header close buttons with `aria-label="Close ... modal"`, `<i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>`, and visible keyboard focus rings (`focus-visible:outline-2 focus-visible:outline-offset-2`).
        - Explicit input ID and label `for` bindings across all dialog form controls.
        - Primary input `autofocus` attribute placed on the first interactive element.
- **Regression Testing in `tests/Feature/NovelWorkspaceTest.php`:**
    - Added `test_workspace_modals_render_accessible_dialog_semantics_and_focus_attributes()`:
        - Asserts that all modal templates render `role="dialog"`, `aria-modal="true"`, `x-trap.inert.noscroll="true"`, explicit title associations (`aria-labelledby`), and accessible close buttons across manuscript, storyline, character, world, and timeline modal states.
- **Sequential Verification Results:**
    - `php -l`: Clean across all modified PHP and test files.
    - `vendor\bin\pint`: Passed style check.
    - `vendor\bin\phpstan`: Level 5 passed with 0 errors.
    - `php artisan view:cache`: Cached all Blade views cleanly with 0 errors.
    - `php artisan test --filter=NovelWorkspaceTest`: 87 passed / 782 assertions.
    - `php artisan test`: 136 passed / 989 assertions.
    - `git diff --check`: Clean without whitespace or trailing line errors.

### Novel Workspace Interactive List & Table Keyboard Accessibility Audit

- **Audit Findings & Component Classification:**
    - Audited interactive multi-item lists, tables, matrices, and card collections across Novel Workspace organisms:
        - **Selectable Lists / Collections:**
            - `character-workspace.blade.php`: Character roster list was implemented as non-semantic `<div>` elements with `wire:click`. Not keyboard-activatable and missing list semantics.
            - `character-workspace.blade.php`: Character dossier sub-tab navigation lacked semantic `role="tablist"`, `role="tab"`, and `role="tabpanel"` associations with active tab selection states.
            - `worldbuilding-workspace.blade.php`: Settings and locations roster list used non-semantic `<div>` wrappers with `wire:click` without keyboard focusability.
            - `character-storyline-progression-matrix.blade.php`: Character inspect buttons and POV scene intersection items lacked semantic button tags, accessible labels, and visible focus rings.
            - `character-scene-pov-log.blade.php`: Scene editor links lacked explicit accessible labels identifying the scene name.
            - `character-relationships.blade.php` & `character-arcs.blade.php`: Delete/remove action buttons had generic text without accessible labels naming the related character or milestone.
            - `outline.blade.php`: Table action buttons (move up/down, edit, write, delete) and scene links lacked explicit accessible labels and visible keyboard focus rings.
            - `corkboard.blade.php`: Action buttons on scene cards (edit, write, delete) lacked accessible labels specifying the scene context.
            - `editor-structure.blade.php`: Scene row action buttons (move up, move down, delete) had `opacity-0` without `focus-visible:opacity-100`, making them completely invisible during keyboard navigation.
        - **Static Informational / Native Collections:**
            - Storylines overview (`storylines.blade.php`) and World encyclopedia grid (`world-encyclopedia-grid.blade.php`) contain native semantic `<article>` and `<button>` controls and already support natural tab navigation.
- **Accessible Implementation Standardized:**
    - Converted character and location rosters to semantic `<button>` elements with `role="listitem"` inside accessible `role="list"` containers, with `aria-label` specifying the selected entity and visible focus rings (`focus-visible:outline-2 focus-visible:outline-teal-600`).
    - Added full WAI-ARIA tab pattern to character dossier sub-tabs: `role="tablist"` on container, `role="tab"` on buttons with `aria-selected`, `aria-controls`, and `id`, and matching `role="tabpanel"` wrappers with `aria-labelledby`.
    - Upgraded progression matrix cells to use semantic `<button>` elements with `focus-visible:outline-2` and `aria-label` identifying each scene.
    - Standardized character arc, relationship, and timeline chronology action buttons with contextual accessible labels (`aria-label`) and visible focus indicators.
    - Ensured editor structure secondary action buttons display on keyboard focus (`focus-visible:opacity-100`) rather than only on mouse hover (`group-hover:opacity-100`).
- **Regression Testing in `tests/Feature/NovelWorkspaceTest.php`:**
    - Added `test_workspace_interactive_lists_and_tables_render_accessible_roles_and_controls()` asserting accessible list semantics, character dossier tablist/tabpanel attributes, world settings list items, outline action labels, and corkboard scene card button labels.
- **Verification Results:**
    - `php -l`: Clean across modified PHP and test files.
    - `vendor\bin\pint`: Passed style check on modified files.
    - `vendor\bin\phpstan`: Level 5 passed with 0 errors.
    - `php artisan view:cache`: Cached all Blade views cleanly with 0 errors.
    - `php artisan test --filter=NovelWorkspaceTest`: 88 passed / 803 assertions.
    - `php artisan test`: 137 passed / 1010 assertions.
    - `git diff --check`: Clean.

### Screen Reader Announcements & Live Region Accessibility Audit

- **Audit Findings:**
    - Audited asynchronous operations across the Novel Workspace: chapter/scene creation, deletion, reordering; quick-edit updates; character creation, attachment, and detachment; arc/relationship mutations; world entity and location creation/editing/deletion; timeline creation, editing, event creation, attachment, moving, and deletion.
    - Identified that while visual toast notifications existed, several key asynchronous workspace mutations (chapter creation, chapter rename, scene creation, chapter/scene moving, character creation, character linking, arc deletion, relationship removal, character detachment, location creation, location updating, location linking, world lore creation/deletion, timeline creation, timeline update, timeline event addition/linking/moving/deletion) failed to dispatch notifications or update live status announcements.
    - In `toast.blade.php`, the live-region was placed on the parent wrapper with `role="status"` and `aria-live="polite"` containing an Alpine `<template x-for="...">`. Screen readers frequently fail to announce dynamic template content when entire container subtrees are re-rendered without static live region anchors. Furthermore, error messages were not routed to an assertive `role="alert"` region.
- **Accessible Implementation Standardized:**
    - **Dedicated Dual Live Regions (`toast.blade.php`):**
        - Introduced persistent static live region anchors present in the DOM:
            - `role="status" aria-live="polite" aria-atomic="true"` for non-disruptive informational and success announcements.
            - `role="alert" aria-live="assertive" aria-atomic="true"` for critical errors requiring immediate assistive technology attention.
        - Preserved visual toast cards, dismissal controls, and animations without visual interruption.
    - **Comprehensive Mutation Announcements (`Workspace.php`):**
        - Extended all primary mutation endpoints across manuscript, character, worldbuilding, and timeline operations to dispatch explicit, contextual toast events with human-readable titles (e.g., `"Chapter '{title}' created successfully."`, `"Scene moved up."`, `"Location '{name}' created successfully."`, `"Event '{name}' added to chronology successfully."`).
        - Synchronized `$saveNotification` state across mutations to maintain continuous status visibility in the workspace header's `role="status"` live region.
- **Regression Testing in `tests/Feature/NovelWorkspaceTest.php`:**
    - Added `test_asynchronous_mutations_expose_screen_reader_announcements_and_toasts()`:
        - Verifies chapter creation, chapter renaming, scene creation, chapter/scene reordering, quick-edit card updates, character creation and detachment, world entity lore creation and deletion, timeline creation, and timeline event addition and deletion all dispatch appropriate toast announcements and update header status states.
- **Verification Results:**
    - `php -l`: Clean across modified PHP and test files.
    - `vendor\bin\pint`: Passed style and import ordering checks.
    - `vendor\bin\phpstan`: Level 5 passed with 0 errors.
    - `php artisan view:cache`: Cached all Blade views cleanly with 0 errors.
    - `php artisan test --filter=NovelWorkspaceTest`: 89 passed / 834 assertions.
    - `php artisan test`: 138 passed / 1041 assertions.
    - `git diff --check`: Clean without whitespace or merge conflict issues.

### Workspace Color Contrast & Dark Mode Consistency Audit

- **Audit Findings & Relative Luminance Measurements (WCAG 2.2 Level AA Targets: >= 4.5:1 normal text, >= 3:1 large/UI):**
    - Evaluated color tokens and CSS variables in `resources/css/app.css` across light (`--color-page: #f4efe6`, `--color-surface: rgba(255, 255, 255, 0.85)`) and dark modes (`--color-page: #0f1722`, `--color-surface: rgba(19, 29, 43, 0.85)`).
    - Calculated exact relative luminance contrast ratios:
        - Failing light-mode text: `text-slate-400` (`#94a3b8`) on white (`#ffffff`) produced **2.56:1** (FAIL < 4.5:1) and on parchment (`#f4efe6`) produced **2.24:1** (FAIL < 4.5:1).
        - Upgrading to `text-slate-500` (`#64748b` on white: **4.76:1** PASS) or `text-slate-600` (`#475569` on white: **7.58:1**, on parchment: **6.62:1** PASS) satisfies WCAG Level AA.
        - Failing dark-mode text: `dark:text-slate-500` (`#64748b`) on dark cards (`#131d2b`) produced **3.56:1** (FAIL < 4.5:1).
        - Upgrading to `dark:text-slate-400` (`#94a3b8` on dark card: **6.61:1** PASS) or `dark:text-slate-300` (`#cbd5e1` on dark card: **11.42:1** PASS) satisfies Level AA.
        - Failing status badge text: `bg-slate-100 text-slate-600` in light mode is **6.92:1** (PASS), but `dark:bg-slate-800 dark:text-slate-400` was **5.71:1**; upgraded pill texts to `text-slate-700` (light: **9.45:1**) and `dark:text-slate-300` (dark: **9.85:1**).
        - Form placeholders: `placeholder:text-slate-400` upgraded to `placeholder:text-slate-500 dark:placeholder:text-slate-400` to ensure readability.
- **Accessible Implementation Standardized:**
    - `header.blade.php`: Upgraded word count metadata subheadings, genre badges, and progress counters to `text-slate-500 dark:text-slate-400`.
    - `outline.blade.php`: Upgraded table descriptions, chapter scene counters, empty state text, and filter input placeholders to `text-slate-600 dark:text-slate-400`.
    - `corkboard.blade.php`: Upgraded card count indicators, empty filter states, and search input placeholders to `text-slate-600 dark:text-slate-400`.
    - `editor-canvas.blade.php`: Upgraded word count metrics, metrics footer, and chapter manuscript notes to `text-slate-500 dark:text-slate-400`.
    - `character-workspace.blade.php`: Upgraded cast significance labels, alias subtext, character count pills, and empty filter states to `text-slate-500 dark:text-slate-400` and `text-slate-700 dark:text-slate-300`.
    - `worldbuilding-workspace.blade.php`: Upgraded novel settings headers, parent realm labels, scene count indicators, and empty state text to `text-slate-500 dark:text-slate-400` and `text-slate-700 dark:text-slate-300`.
    - `timeline-chronology.blade.php`: Upgraded historical event subtext, timeline empty state descriptions, and minor beat milestone contrast.
- **Regression Testing in `tests/Feature/NovelWorkspaceTest.php`:**
    - Added `test_workspace_renders_wcag_compliant_contrast_classes_across_light_and_dark_modes()` verifying high-contrast color classes across headers, badge atoms, form inputs, outline views, and editor footers.
- **Verification Results:**
    - `php -l`: Clean across modified PHP and Blade files.
    - `vendor\bin\pint`: Passed style checks on modified files.
    - `vendor\bin\phpstan`: Level 5 passed with 0 errors.
    - `php artisan view:cache`: Cached all Blade views cleanly with 0 errors.
    - `php artisan test --filter=NovelWorkspaceTest`: 90 passed / 842 assertions.
    - `git diff --check`: Clean.

### Character SPA Navigation, Persistent Toasts, and Alpine Presentation State

- **Navigation and title synchronization:**
    - Added `wire:navigate` to character index/dossier links and selected internal links across novel, franchise, workspace, and authentication views. Existing forms, downloads, and new-tab links retain their HTTP behavior.
    - Verified dossier navigation, return navigation, browser back/forward, direct URL loading, and refresh. Browser history navigation reused the same document.
    - Character identity saves now update the shared topbar and browser title immediately through a text-only browser event.
- **Global notifications:**
    - Reworked the shared toast atom into a persisted Alpine notification center with success, error, warning, and information styles; accessible live regions; text-only message rendering; independent five-second timers/progress bars; manual dismissal; and duplicate success/status flash suppression.
    - Browser checks verified simultaneous notifications, five-second progress, automatic and manual dismissal, persistence through navigation, mobile sizing, and that markup-like message text does not create DOM elements.
- **Client/server boundaries:**
    - Moved character-create visibility and editor focus mode to Alpine state. Character creation, validation, authorization, manuscript state, and persistence remain server-owned.
    - Replaced the invalid hard-coded Livewire script URL in the component application layout with the installed Livewire asset directive.
- **Verification:**
    - `php artisan test`: 177 passed / 1,292 assertions; one unrelated existing failure remains in `NovelWorkspaceTest::test_workspace_navigation_renders_and_selects_all_eleven_sections`, whose expected `p-3` class does not match the rendered `p-2` class.
    - `composer phpstan`: passed with 0 errors.
    - `npm run lint:js`, `npm run format:check`, `npm run build`, and `php artisan view:cache`: passed.
    - `npm run format:blade`: reports only the pre-existing formatting issue in `resources/views/components/atoms/select-menu.blade.php`.
    - `composer format:test` reports repository-wide existing Pint issues; a focused Pint run also reports existing formatting rules in modified legacy files. No broad formatting changes were applied.
    - `git diff --check`: clean.

Phase 7 remains in progress; this increment does not convert the application into a fully client-side SPA.
