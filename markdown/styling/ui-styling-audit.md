# Comparative UI Styling Audit

## Objective and scope

This audit records the visible UI styling authored in `amping-mamans` and
`htcgsc-gorms` as a reference for future design decisions in
`novel-book-maker`. It is an evidence-based source review, not a redesign.
Neither source application was run, changed, or repaired.

The audit covers Vanilla CSS (including inline CSS), Bootstrap, and Tailwind
CSS in the two named projects. It inventories 42 distinct component families;
same-purpose variants are grouped where their treatment is materially alike,
and visibly different variants are called out separately. This second pass
independently recounted the 42 families and the comparison-table rows:
Vanilla CSS 19, Bootstrap 18, and Tailwind CSS 27. Table entries overlap when
one component combines technologies, so their sum is not a distinct-component
count. Generated or duplicated framework assets and empty/unreferenced
component stubs are not counted as independent implementations.

## Project and technology overview

- **amping-mamans:** Laravel 12.36.1 and Livewire 3.6.4 in the lockfile;
  Bootstrap 5.3.8 is declared/locked, while the rendered layouts load Bootstrap
  5.3.7 from jsDelivr. The Blade views use Bootstrap classes together with
  hand-authored CSS under `public/css/`. Reusable Blade fragments are under
  `resources/views/components/`; Livewire views and page views sit alongside
  them. The Vite input is JavaScript-only, imports the npm Bootstrap JavaScript
  package through `resources/js/bootstrap.js`, and is not referenced by the
  inspected layouts. The rendered layouts instead reference Bootstrap 5.3.7
  CSS and bundle JavaScript from jsDelivr. Font Awesome 6.7.2 is referenced
  from cdnjs; the local Bootstrap and Font Awesome CSS files are not those
  layouts' stylesheet links.
  ([composer.lock](../../../amping-mamans/composer.lock),
  [package-lock.json](../../../amping-mamans/package-lock.json),
  [home layout:57–92](../../../amping-mamans/resources/views/layouts/home.blade.php),
  [personal layout:60–230](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php),
  [app entry](../../../amping-mamans/resources/js/app.js),
  [Bootstrap JS entry](../../../amping-mamans/resources/js/bootstrap.js),
  [Vite config](../../../amping-mamans/vite.config.js))
- **htcgsc-gorms:** Laravel 13.0.0 and Livewire 3.8.0 in the lockfile; Tailwind
  CSS and `@tailwindcss/vite` resolve to 4.3.0. Rendered layouts load an
  unversioned `https://cdn.tailwindcss.com` script; the personal-page layout
  also loads `public/js/tailwind-config.js` after that script, while
  authentication and error layouts do not. Reusable Blade components follow
  `resources/views/components/{atoms,molecules,organisms,...}`, with full-page
  Livewire views under `resources/views/livewire/`; custom page CSS is under
  `public/css/`. `vite.config.js` declares
  `resources/css/app.css`, but no `@vite` directive was found in the inspected
  views, and no generated Vite manifest was present during inspection. Thus,
  the templates' Tailwind utility classes and CDN script references are
  verified; which runtime stylesheet actually supplies them was not verified.
  The CDN runtime version cannot be inferred from the package lockfile.
  Inter and Font Awesome are linked in the page layouts.
  ([composer.lock](../../../htcgsc-gorms/composer.lock),
  [package-lock.json](../../../htcgsc-gorms/package-lock.json),
  [personal layout:11–20](../../../htcgsc-gorms/resources/views/layouts/personal-pages.blade.php),
  [authentication layout:10–17](../../../htcgsc-gorms/resources/views/layouts/authentication-pages.blade.php),
  [error layout:11–16](../../../htcgsc-gorms/resources/views/errors/errors.blade.php),
  [Vite config](../../../htcgsc-gorms/vite.config.js),
  [Tailwind Vite entry](../../../htcgsc-gorms/resources/css/app.css))

## Methodology and attribution

Directory structures, manifests, lockfiles, Vite/Tailwind configuration,
rendered Blade layouts, component templates, and stylesheet references were
read statically. Styles were treated as active only when a rendered layout,
view, or included component referenced them. Framework classes are identified
as framework styling, not as independently authored CSS. Where custom CSS
overrides Bootstrap, the override and the underlying Bootstrap class are both
identified. Tailwind utility classes are recorded as written; framework
defaults are not described as deliberate customization.

The second pass traced stylesheet and script references from the layouts,
checked both Vite input configurations, package manifests/lockfiles, relevant
CSS imports, component-level links, and available local public assets. It
searched for `@vite`, generated Vite manifests, reduced-motion rules, focus
styles, ARIA labels/live regions, and dialog/focus-management hooks. This is
static evidence only: network loading, browser parsing, computed cascade,
assistive-technology behavior, and runtime output were not tested.

JavaScript-generated UI was also checked. AMPING JavaScript populates the
Bootstrap date menus, creates Bootstrap tab panes and tariff rows, inserts
custom affiliate-partner alert/confirmation modals, and adds date guidance
alerts. GORMS injects a short anti-flash style for `[x-cloak]` and the
collapsed sidebar. Generated elements retain the classes/styles of their
corresponding component families; no extra framework or independent style
system was inferred from the JavaScript alone.
([date.js:13–124](../../../amping-mamans/public/js/components/utility/date.js),
[affiliate-partners.js:31–188](../../../amping-mamans/public/js/components/overlays/modals/affiliate-partners.js),
[tariff-list-view.js:14–18, 415–458](../../../amping-mamans/public/js/pages/tariff-list/tariff-list-view.js),
[tariff-list-create.js:67–78](../../../amping-mamans/public/js/pages/tariff-list/tariff-list-create.js),
[theme-init.js:1–16](../../../htcgsc-gorms/public/js/theme-init.js))

Line references below point to the source file and the relevant declaration or
markup. A cited stylesheet can have additional page-specific overrides; the
audit describes the shared patterns and the verified differences rather than
reproducing every page rule.

## GUI component inventory

The following inventory consolidates repeated instances and separates
materially distinct component families:

1. Marketing/login page shell and image-backed hero
   ([home layout](../../../amping-mamans/resources/views/layouts/home.blade.php),
   [home.css:5–210](../../../amping-mamans/public/css/layouts/home.css);
   [authentication layout:19–27](../../../htcgsc-gorms/resources/views/layouts/authentication-pages.blade.php)).
2. Authentication card and credential form
   ([login view](../../../amping-mamans/resources/views/pages/authentication/login.blade.php),
   [auth-card CSS:5–53](../../../htcgsc-gorms/public/css/authentication-pages.css),
   [auth form](../../../htcgsc-gorms/resources/views/components/molecules/forms/auth-form.blade.php)).
3. Authenticated application shell
   ([personal layout](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php),
   [personal layout](../../../htcgsc-gorms/resources/views/layouts/personal-pages.blade.php)).
4. Sidebar, active navigation items, collapsible submenus, and collapsed-sidebar labels/tooltips
   ([AMPING CSS:135–182, 321–452](../../../amping-mamans/public/css/layouts/personal-pages.css),
   [GORMS sidebar](../../../htcgsc-gorms/resources/views/components/organisms/layouts/sidebar.blade.php),
   [page button group](../../../htcgsc-gorms/resources/views/components/atoms/buttons/button-groups/page-button-group.blade.php)).
5. Top headers/toolbars and footer action bars
   ([AMPING layout](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php),
   [GORMS header](../../../htcgsc-gorms/resources/views/components/organisms/layouts/header.blade.php),
   [AMPING footer actions](../../../amping-mamans/resources/views/components/layouts/footer/profile-buttons-1.blade.php)).
6. Breadcrumbs and text links
   ([tariff view](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-view.blade.php),
   [authentication footer](../../../htcgsc-gorms/resources/views/components/molecules/forms/form-footer.blade.php)).
7. Navigation and contextual action buttons, including primary, secondary, destructive, success, and icon actions
   ([AMPING Bootstrap examples](../../../amping-mamans/resources/views/livewire/modal/modal-services.blade.php),
   [GORMS action buttons](../../../htcgsc-gorms/resources/views/components/atoms/buttons/action-buttons/appointment-group.blade.php)).
8. Theme toggles and light/dark theme states
   ([AMPING toggle CSS](../../../amping-mamans/public/css/components/buttons/theme-toggler/theme-toggler-home.css),
   [GORMS theme toggle](../../../htcgsc-gorms/resources/views/components/atoms/buttons/theme-toggler.blade.php)).
9. Dropdown menus, including date and suffix selectors
   ([AMPING date dropdown](../../../amping-mamans/resources/views/components/utility/date.blade.php),
   [GORMS auth input](../../../htcgsc-gorms/resources/views/components/atoms/inputs/auth-input.blade.php)).
10. Tabs and collapsible navigation
    ([AMPING tariff tabs](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-view.blade.php),
    [AMPING personal layout](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php)).
11. Search fields, filter groups, sort selectors, and rows-per-page controls
    ([AMPING filter controls](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-filter-controls.blade.php),
    [GORMS search](../../../htcgsc-gorms/resources/views/components/organisms/navigation/search.blade.php),
    [GORMS filter group](../../../htcgsc-gorms/resources/views/components/molecules/sidebars/template-sidebar.blade.php)).
12. Pagination
    ([AMPING tariff filter](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-filter-controls.blade.php),
    [GORMS pagination](../../../htcgsc-gorms/resources/views/components/organisms/navigation/pagination.blade.php)).
13. Text, email, password, number, and date inputs
    ([AMPING registration](../../../amping-mamans/resources/views/pages/sidebar/profiles/register/applicant.blade.php),
    [GORMS auth input](../../../htcgsc-gorms/resources/views/components/atoms/inputs/auth-input.blade.php)).
14. Textareas, select controls, and custom suffix dropdowns
    ([AMPING management modal](../../../amping-mamans/resources/views/components/overlays/modals/sponsors.blade.php),
    [GORMS auth input](../../../htcgsc-gorms/resources/views/components/atoms/inputs/auth-input.blade.php)).
15. Checkbox and radio controls
    ([AMPING management modal](../../../amping-mamans/resources/views/components/overlays/modals/sponsors.blade.php),
    [GORMS Google form preview](../../../htcgsc-gorms/resources/views/components/google-forms/base.blade.php)).
16. OTP one-character input group
    ([GORMS auth form](../../../htcgsc-gorms/resources/views/components/molecules/forms/auth-form.blade.php)).
17. File inputs and profile-photo editing
    ([GORMS form header](../../../htcgsc-gorms/resources/views/components/molecules/forms/form-header.blade.php),
    [GORMS photo editor](../../../htcgsc-gorms/resources/views/components/molecules/forms/profile-photo-editor.blade.php)).
18. Form labels, required markers, validation and error messages
    ([AMPING feedback alerts](../../../amping-mamans/resources/views/components/feedback/alert.blade.php),
    [GORMS field label](../../../htcgsc-gorms/resources/views/components/atoms/forms/field-label.blade.php),
    [GORMS validation](../../../htcgsc-gorms/resources/views/components/atoms/feedback/validation-error.blade.php)).
19. Alert/notification messages and toast notifications
    ([AMPING alert](../../../amping-mamans/resources/views/components/feedback/alert.blade.php),
    [GORMS toast template](../../../htcgsc-gorms/resources/views/components/molecules/toast-notifications/template-tn.blade.php)).
20. Modal dialogs: management, confirmation, password, and rescheduling variants
    ([AMPING management modal](../../../amping-mamans/resources/views/components/overlays/modals/sponsors.blade.php),
    [GORMS confirmation modal](../../../htcgsc-gorms/resources/views/components/molecules/modals/confirmation-modal.blade.php),
    [GORMS reschedule modal](../../../htcgsc-gorms/resources/views/components/molecules/modals/reschedule-appointment-modal.blade.php)).
21. Content cards and bordered content panels
    ([AMPING tool card](../../../amping-mamans/resources/views/components/data-display/card.blade.php),
    [GORMS statistics card](../../../htcgsc-gorms/resources/views/components/molecules/data-display/statistics-card.blade.php)).
22. Budget cards, statistics cards, dashboard actions, and dashboard sections
    ([AMPING dashboard](../../../amping-mamans/resources/views/dashboard.blade.php),
    [dashboard.css:67–408](../../../amping-mamans/public/css/layouts/dashboard.css),
    [GORMS dashboard](../../../htcgsc-gorms/resources/views/livewire/pages/dashboard.blade.php)).
23. Data tables, table headers/rows, and tariff tables
    ([AMPING tariff table CSS:146–180](../../../amping-mamans/public/css/pages/dashboard/landing/tariff-list-view.css),
    [GORMS table](../../../htcgsc-gorms/resources/views/components/organisms/tables/table.blade.php)).
24. Status badges and status dots
    ([AMPING tariff status](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-view.blade.php),
    [GORMS status badge](../../../htcgsc-gorms/resources/views/components/atoms/utility/status-badge.blade.php),
    [GORMS status dot](../../../htcgsc-gorms/resources/views/components/atoms/utility/status-dot.blade.php)).
25. Avatars and profile images
    ([AMPING personal layout](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php),
    [GORMS avatar](../../../htcgsc-gorms/resources/views/components/atoms/images/user-avatar.blade.php)).
26. Empty states
    ([GORMS empty state](../../../htcgsc-gorms/resources/views/components/organisms/tables/empty-state.blade.php)).
27. Loading overlays and spinner indicators
    ([GORMS loading screen](../../../htcgsc-gorms/resources/views/components/molecules/loading-screens/template-ls.blade.php),
    [GORMS spinner](../../../htcgsc-gorms/resources/views/components/atoms/utility/spinner.blade.php)).
28. Toast time/progress strip
    ([GORMS toast template:38–45](../../../htcgsc-gorms/resources/views/components/molecules/toast-notifications/template-tn.blade.php)).
29. Line charts
    ([GORMS line chart](../../../htcgsc-gorms/resources/views/components/molecules/data-display/line-chart.blade.php)).
30. Google-Forms-style submission preview panels
    ([GORMS preview](../../../htcgsc-gorms/resources/views/components/google-forms/base.blade.php)).
31. Calendar/date and digital-clock widgets
    ([AMPING date widget](../../../amping-mamans/resources/views/components/utility/date.blade.php),
    [GORMS digital clock](../../../htcgsc-gorms/resources/views/components/atoms/utility/digital-clock.blade.php)).
32. Iconography
    ([AMPING layout Font Awesome link](../../../amping-mamans/resources/views/layouts/home.blade.php),
    [GORMS layout Font Awesome link](../../../htcgsc-gorms/resources/views/layouts/personal-pages.blade.php)).
33. Responsive containers and grid/flex layouts
    ([AMPING home layout CSS:93–210](../../../amping-mamans/public/css/layouts/home.css),
    [AMPING dashboard breakpoints:417–495](../../../amping-mamans/public/css/layouts/dashboard.css),
    [GORMS form layout](../../../htcgsc-gorms/resources/views/components/molecules/forms/auth-form.blade.php)).
34. Scrollbar treatment
    ([AMPING personal CSS:109–129](../../../amping-mamans/public/css/layouts/personal-pages.css),
    [GORMS personal CSS:28–35](../../../htcgsc-gorms/public/css/personal-pages.css)).
35. Role/profile panels and profile forms
    ([AMPING applicant profile CSS:72–114](../../../amping-mamans/public/css/pages/sidebar/profiles/register/applicant.css),
    [GORMS user profile form](../../../htcgsc-gorms/resources/views/components/molecules/forms/user-profile-form.blade.php)).
36. Multi-step and registration form sections
    ([AMPING applicant registration](../../../amping-mamans/resources/views/pages/sidebar/profiles/register/applicant.blade.php),
    [GORMS authentication form](../../../htcgsc-gorms/resources/views/components/molecules/forms/auth-form.blade.php)).
37. Table filtering and selected/disabled control states
    ([AMPING applicant-list CSS:60–127](../../../amping-mamans/public/css/pages/sidebar/profiles/list/applicant-list.css),
    [GORMS pagination](../../../htcgsc-gorms/resources/views/components/organisms/navigation/pagination.blade.php)).
38. Application-specific tariff/service editing panels
    ([AMPING tariff view](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-view.blade.php),
    [tariff CSS:146–185](../../../amping-mamans/public/css/pages/dashboard/landing/tariff-list-view.css)).
39. Service and management list panels inside dialogs
    ([AMPING management modal](../../../amping-mamans/resources/views/components/overlays/modals/sponsors.blade.php),
    [GORMS confirmation modal](../../../htcgsc-gorms/resources/views/components/molecules/modals/confirmation-modal.blade.php)).
40. Table loading/infinite-scroll affordances
    ([GORMS loader component](../../../htcgsc-gorms/resources/views/components/organisms/tables/infinite-scroll-loader.blade.php)).
41. Report forms and report data displays
    ([AMPING report view](../../../amping-mamans/resources/views/pages/reports/show.blade.php),
    [GORMS report form](../../../htcgsc-gorms/resources/views/components/molecules/forms/report-form.blade.php)).
42. SMS template editor, preview, and character counter
    ([AMPING text-message editor](../../../amping-mamans/resources/views/pages/dashboard/templates/text-messages/create.blade.php),
    [AMPING preview script](../../../amping-mamans/public/js/pages/dashboard/templates/text-messages.js),
    [AMPING editor CSS](../../../amping-mamans/public/css/pages/dashboard/templates/text-messages.css)).

Files named for tooltips, popovers, carousel/media, and several other generic
catalog components were not counted as implementations when their relevant
template/style was empty, contained no GUI markup, or had no observed rendered
reference. This avoids turning filenames alone into evidence.

### Table 1: Vanilla CSS

Only authored selectors and explicit inline CSS are included here. Bootstrap
defaults and Tailwind utilities are not attributed to Vanilla CSS.

| GUI Component                        | amping-mamans                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                          | htcgsc-gorms                                                                                                                                                                                                                                                                                                                                                                                                               |
| ------------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Global theme and body                | `:root` / `[data-theme="dark"]` tokens; light `#f5f7f9`, text `#333`, primary `#0000bb`; dark `#222`/white and blue `#4a76d0`; body Roboto. [personal-pages.css:5–77](../../../amping-mamans/public/css/layouts/personal-pages.css)                                                                                                                                                                                                                                                                                                                                                                                    | Custom `personal-pages.css` sets Inter and RGB theme variables (light `255 255 255` / `249 250 251` / `17 24 39`; dark `17 24 39` / `31 41 55` / `243 244 246`). The Tailwind `resources/css/app.css` repeats a different palette but is not linked by inspected Blade views. [personal-pages.css:12–25](../../../htcgsc-gorms/public/css/personal-pages.css), [app.css:9–28](../../../htcgsc-gorms/resources/css/app.css) |
| Page background and auth surface     | Full-screen cover image; container `max-width:1200px`, `15px` radius, `0 10px 30px` shadow, and declared 5px backdrop blur. Its `--card-bg` alpha is written as `2`, so a translucent/glass appearance is not asserted from source alone. Responsive flex column at 992px. [home.css:5–120, 209–213](../../../amping-mamans/public/css/layouts/home.css)                                                                                                                                                                                                                                                               | Authentication body has inline fixed cover image and dark gradient overlay; `.auth-card` white, `1rem` radius, `28px` padding, full width, `0 25px 50px -12px rgba(0,0,0,.5)` shadow. [authentication layout:19–27](../../../htcgsc-gorms/resources/views/layouts/authentication-pages.blade.php), [authentication-pages.css:9–15](../../../htcgsc-gorms/public/css/authentication-pages.css)                              |
| Auth typography and gradient text    | Roboto is declared for the page; display title separately declares `MS UI Gothic`, `MS Gothic`, `Yu Gothic`; no matching Roboto font download was found in the page layout. [home.css:79, 132–139](../../../amping-mamans/public/css/layouts/home.css)                                                                                                                                                                                                                                                                                                                                                                 | Inter is explicitly loaded; `.gradient-text` uses left-to-right `#6a11cb` → `#2575fc` with transparent clipped text. [authentication-pages.css:5–6, 34–40](../../../htcgsc-gorms/public/css/authentication-pages.css), [authentication layout:17](../../../htcgsc-gorms/resources/views/layouts/authentication-pages.blade.php)                                                                                            |
| Primary/destructive buttons          | Home `.btn-primary`/`.btn-outline-primary` override: primary token background, white 1.5rem bold text, 0.5px letter spacing; hover blue, translateY(-3px), shadow. Custom modal `.btn` variants provide blue, gray, red, green. [home.css:171–198](../../../amping-mamans/public/css/layouts/home.css), [modals.css:145–212](../../../amping-mamans/public/css/components/overlays/modals.css)                                                                                                                                                                                                                         | `.btn-primary-gradient` purple-blue; `.btn-danger-gradient` red; both white, bold 600, `.75rem` radius, 300ms transition. Hover raises 2px and adds shadow. [authentication-pages.css:17–31, 41–45](../../../htcgsc-gorms/public/css/authentication-pages.css)                                                                                                                                                             |
| Theme-toggle buttons                 | Home: 50px circle, primary fill, 3px/10px shadow, 300ms; hover scale 1.1 + rotate 15°. Personal-page variant: 50px circle, blue gradient and larger hover shadow/scale. [home toggle CSS:1–26](../../../amping-mamans/public/css/components/buttons/theme-toggler/theme-toggler-home.css), [personal toggle CSS:1–27](../../../amping-mamans/public/css/components/buttons/theme-toggler/theme-toggler-personal-pages.css)                                                                                                                                                                                             | N/A — theme control is styled with Tailwind utilities in its component.                                                                                                                                                                                                                                                                                                                                                    |
| Auth form placeholders               | N/A — the inspected authentication form styling uses Bootstrap and page CSS, but no matching authored placeholder rule was found.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      | Global `input`/`textarea::placeholder` override sets black at `0.6` opacity with `!important`; this is a narrow override, not the form's full control styling. [authentication-pages.css:47–50](../../../htcgsc-gorms/public/css/authentication-pages.css)                                                                                                                                                                 |
| General form controls                | `.form-control` custom background `#eee`, text/border tokens, `12px 15px` padding, `8px` radius, hover/focus background white; focus changes border. Custom modal text fields separately use 12px padding and `.375rem` radius with border/shadow focus. [home.css:141–165](../../../amping-mamans/public/css/layouts/home.css), [modals.css:118–142](../../../amping-mamans/public/css/components/overlays/modals.css)                                                                                                                                                                                                | N/A for the control canvas: auth inputs use Tailwind utility classes; only placeholder text has an authored Vanilla override (above).                                                                                                                                                                                                                                                                                      |
| Sidebar and navigation               | Blue/navy gradient sidebar; 280px base width, 200px at 992px, 70px at 768px; white text, 6px nav-item radius, translucent hover, blue active background and shadow. [personal-pages.css:5–38, 135–182, 321–349, 689–768](../../../amping-mamans/public/css/layouts/personal-pages.css)                                                                                                                                                                                                                                                                                                                                 | N/A — sidebar and navigation appearance is utility-class driven.                                                                                                                                                                                                                                                                                                                                                           |
| Header and footer bars               | Dark navy header/footer token; top header gradient from `#1a4f8e` to `#2c3e50`, white title with text shadow; footer action buttons use blue gradient. [personal-pages.css:27–38, 474–519](../../../amping-mamans/public/css/layouts/personal-pages.css)                                                                                                                                                                                                                                                                                                                                                               | N/A — utility classes style the header and footer.                                                                                                                                                                                                                                                                                                                                                                         |
| Cards and dashboard metrics          | `.card` uses token surface, no border, 8px radius, subtle shadow; blue card header. Budget cards use 2px border, 12px radius, padding 20px/16px and lift 2px on hover; stats cards use 12px radius and 24px padding. [personal-pages.css:592–678](../../../amping-mamans/public/css/layouts/personal-pages.css), [dashboard.css:181–247](../../../amping-mamans/public/css/layouts/dashboard.css)                                                                                                                                                                                                                      | N/A — statistics cards use Tailwind classes; auth card is documented above.                                                                                                                                                                                                                                                                                                                                                |
| Toast-style alerts                   | Fixed top-right stack (max-width 420px), 12px gap, 64px minimum, 10px radius, 6px semantic left border, shadow; 450ms slide + 350ms opacity; success/info/warning/danger each have explicit pale backgrounds and corresponding text/accent colors. At ≤576px, inset 12px. Markup also uses Bootstrap `.alert` classes. [alert.css:1–174](../../../amping-mamans/public/css/components/feedback/alert.css), [alert Blade](../../../amping-mamans/resources/views/components/feedback/alert.blade.php)                                                                                                                   | N/A — toast uses Tailwind utility classes and Alpine transitions.                                                                                                                                                                                                                                                                                                                                                          |
| Management modal overlay             | Fixed full-screen black overlay at 70% opacity, flex-centered; 90% width, max 800px, max-height 90vh; modal uses themed surface, 12px radius and 10px/25px shadow. [modals.css:1–31](../../../amping-mamans/public/css/components/overlays/modals.css)                                                                                                                                                                                                                                                                                                                                                                 | N/A — application modals use Tailwind utilities.                                                                                                                                                                                                                                                                                                                                                                           |
| Modal fields and actions             | Modal form groups, text inputs, focus ring, checkbox checklist, error message, and Bootstrap-like `.btn-*` classes are explicitly styled in custom CSS. [modals.css:78–212, 279–313](../../../amping-mamans/public/css/components/overlays/modals.css)                                                                                                                                                                                                                                                                                                                                                                 | N/A — modal component styling is utility-class based.                                                                                                                                                                                                                                                                                                                                                                      |
| Dashboard actions and tables         | Blue gradient action tiles; metric cards; service table uses blue header, 13px header text, padded rows, token borders and card surface; responsive 3/2/1-column sections at 1200/992/576px. [dashboard.css:67–128, 181–247, 357–395, 417–495](../../../amping-mamans/public/css/layouts/dashboard.css)                                                                                                                                                                                                                                                                                                                | N/A — table and dashboard elements use Tailwind classes.                                                                                                                                                                                                                                                                                                                                                                   |
| Profile panels and filters           | Profile form panel: max 1200px, 1rem radius, 32px padding, border and shadow. List filters define light/dark variables, 40px search height and 90/160px dropdown widths. [applicant.css:1–90](../../../amping-mamans/public/css/pages/sidebar/profiles/register/applicant.css), [applicant-list.css:1–127](../../../amping-mamans/public/css/pages/sidebar/profiles/list/applicant-list.css)                                                                                                                                                                                                                           | N/A — profile forms and filters are utility-class based.                                                                                                                                                                                                                                                                                                                                                                   |
| Tariff data table                    | Explicit fixed-layout table, collapsed borders, shadow, rounded top corners, themed header/row colors; even rows use a separate surface. This is a page-specific CSS layer over Bootstrap table-responsive markup. [tariff-list-view.css:1–35, 146–185](../../../amping-mamans/public/css/pages/dashboard/landing/tariff-list-view.css), [view markup:140–185](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-view.blade.php)                                                                                                                                                                    | N/A — table styling is Tailwind utility based.                                                                                                                                                                                                                                                                                                                                                                             |
| SMS template editor and live preview | Cards and form layout use Bootstrap `.card`/`.card-header`; authored CSS adds 3-line clamping, preview whitespace preservation, muted/disabled treatment, two-column editor layout, and a character counter. Preview HTML is updated dynamically by JavaScript. [text-message view:30–35, 125–147](../../../amping-mamans/resources/views/pages/dashboard/templates/text-messages/create.blade.php), [text-messages.css:1–120](../../../amping-mamans/public/css/pages/dashboard/templates/text-messages.css), [text-messages.js:214–259](../../../amping-mamans/public/js/pages/dashboard/templates/text-messages.js) | N/A — no equivalent SMS editor implementation was identified.                                                                                                                                                                                                                                                                                                                                                              |
| Scrollbars and Livewire error layer  | Custom thin page/sidebar scrollbars; page CSS also has modal-specific rules and dark-theme overrides. [personal-pages.css:109–129, 150–182](../../../amping-mamans/public/css/layouts/personal-pages.css)                                                                                                                                                                                                                                                                                                                                                                                                              | Thin/hidden scrollbar rules, `body` Inter, and a full-width Livewire error-modal override. [personal-pages.css:24–47](../../../htcgsc-gorms/public/css/personal-pages.css)                                                                                                                                                                                                                                                 |
| Google-form preview                  | N/A                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    | Inline page CSS sets preview font to Roboto; surrounding cards and input treatment are Tailwind classes, not Vanilla CSS. [base.blade.php:1–20](../../../htcgsc-gorms/resources/views/components/google-forms/base.blade.php)                                                                                                                                                                                              |

### Table 2: Bootstrap

This table records Bootstrap class usage in `amping-mamans`. Framework defaults
are distinguished from local overrides. The `htcgsc-gorms` column is `N/A` as
Bootstrap is outside that project's requested scope.

| GUI Component                             | amping-mamans                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                  | htcgsc-gorms |
| ----------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------ |
| Buttons and action variants               | Uses `.btn`, `.btn-primary`, `.btn-secondary`, `.btn-success`, `.btn-info`, `.btn-danger`, `.btn-sm`, `.btn-outline-secondary`; home and custom modal styles override selected button defaults. [modal-services.blade.php:35, 64–104](../../../amping-mamans/resources/views/livewire/modal/modal-services.blade.php), [home.css:171–198](../../../amping-mamans/public/css/layouts/home.css)                                                                                                                                                                                                                                                                                  | N/A          |
| Inputs and form controls                  | `.form-control`, `.form-select`, `.form-check`, `.form-check-input`; common Bootstrap control defaults are customized by home, modal, and page-specific CSS. [sponsors.blade.php:14–79](../../../amping-mamans/resources/views/components/overlays/modals/sponsors.blade.php), [tariff view:126–185](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-view.blade.php)                                                                                                                                                                                                                                                                                      | N/A          |
| Form labels, rows, and responsive columns | Bootstrap `.row`, `.col-md-*`, `.form-group`, `.fw-bold`, spacing utilities; two/three-column fields stack according to Bootstrap grid breakpoints. [sponsors.blade.php:12–73](../../../amping-mamans/resources/views/components/overlays/modals/sponsors.blade.php)                                                                                                                                                                                                                                                                                                                                                                                                           | N/A          |
| Dropdowns                                 | `.dropdown`, `.dropdown-toggle`, `.dropdown-menu`, `.dropdown-item`; date and tariff filters use Bootstrap dropdown behavior, with custom colors/dimensions in page CSS. Date menu entries are generated in JavaScript and selected entries get `.active`. [date Blade:10–24](../../../amping-mamans/resources/views/components/utility/date.blade.php), [date.js:13–124](../../../amping-mamans/public/js/components/utility/date.js), [filter controls:14–46](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-filter-controls.blade.php), [applicant-list.css:79–127](../../../amping-mamans/public/css/pages/sidebar/profiles/list/applicant-list.css) | N/A          |
| Navigation and sidebar                    | `.nav-link`, `.nav-item`, `.nav-tabs`; Bootstrap provides layout/interaction classes while personal-page CSS overrides sidebar nav link geometry and active/hover colors. [personal layout:89–155](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php), [personal-pages.css:321–452](../../../amping-mamans/public/css/layouts/personal-pages.css)                                                                                                                                                                                                                                                                                                        | N/A          |
| Header, footer, and layout utilities      | `.d-flex`, `.flex-column`, `.justify-content-*`, `.align-items-*`, `.gap-*`, `.container`, `.row`, `.col-*`; custom CSS supplies the app-specific bars and grid. [personal layout:65–220](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php), [dashboard.css:128–180](../../../amping-mamans/public/css/layouts/dashboard.css)                                                                                                                                                                                                                                                                                                                           | N/A          |
| Collapse/submenu                          | Bootstrap `.collapse` and `data-bs-toggle="collapse"` power the management submenu; its appearance is overridden by local sidebar rules. [personal layout:111–144](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php), [personal-pages.css:393–468](../../../amping-mamans/public/css/layouts/personal-pages.css)                                                                                                                                                                                                                                                                                                                                        | N/A          |
| Breadcrumbs and links                     | Text uses Bootstrap text/color utilities and `.text-decoration-none`; component-specific CSS or markup sets contextual colors. [tariff view:15–17](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-view.blade.php)                                                                                                                                                                                                                                                                                                                                                                                                                                        | N/A          |
| Tabs                                      | `.nav.nav-tabs`, `.nav-item`, `.nav-link.active`, `data-bs-toggle="tab"` for tariff service panes. JavaScript also creates tab controls and matching `.tab-pane` content dynamically. [tariff view:101–126](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-view.blade.php), [tariff-list-view.js:415–458](../../../amping-mamans/public/js/pages/tariff-list/tariff-list-view.js), [edit-services.js:214–285](../../../amping-mamans/public/js/pages/tariff-list/tariff-list-edit-services.js)                                                                                                                                                           | N/A          |
| Pagination                                | Previous/next links use `.btn`, `.btn-outline-secondary`, `.active`, and `.disabled`; there is no separate custom pagination stylesheet. [filter controls:57–62](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-filter-controls.blade.php)                                                                                                                                                                                                                                                                                                                                                                                                               | N/A          |
| Alerts                                    | The notification markup combines Bootstrap `.alert`, `.alert-success`, `.alert-danger`, `.alert-warning`, `.alert-info` with a separate custom toast-like visual system; Bootstrap alone does not define the observed slide animation. [alert Blade](../../../amping-mamans/resources/views/components/feedback/alert.blade.php), [alert.css:14–174](../../../amping-mamans/public/css/components/feedback/alert.css)                                                                                                                                                                                                                                                          | N/A          |
| Dialogs                                   | Tariff creation uses Bootstrap `.modal`, `.modal-dialog`, `.modal-content`, `.modal-header`, `.modal-body`, `.modal-footer`; separate management overlays and JavaScript-created alert/confirmation dialogs use custom `.modal-*` selectors while borrowing Bootstrap button/form classes. [tariff create:1–57](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-create.blade.php), [modal CSS:1–212](../../../amping-mamans/public/css/components/overlays/modals.css), [affiliate-partners.js:31–100](../../../amping-mamans/public/js/components/overlays/modals/affiliate-partners.js)                                                                 | N/A          |
| Cards                                     | `.card`, `.card-header`, `.card-body`, `.card-footer` appear with explicit custom light/dark overrides in the authenticated stylesheet; card semantic color variants receive custom gradients. [personal-pages.css:592–643](../../../amping-mamans/public/css/layouts/personal-pages.css)                                                                                                                                                                                                                                                                                                                                                                                      | N/A          |
| Data tables and responsive wrappers       | `.table-responsive`, Bootstrap text/alignment utilities, and custom `expense-table` styles for tariff data; other service/dashboard tables have their own CSS. [tariff view:140–185](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-view.blade.php), [tariff CSS:146–185](../../../amping-mamans/public/css/pages/dashboard/landing/tariff-list-view.css)                                                                                                                                                                                                                                                                                                | N/A          |
| Badges and status labels                  | `.badge`, `.rounded-pill`, `.bg-*`, `.text-*`, `.px-*`, `.py-*` render status labels; dynamic colors are selected by page data, not a bespoke badge stylesheet. [tariff view:88](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-view.blade.php), [version table:124–130](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-version-table.blade.php)                                                                                                                                                                                                                                                                                   | N/A          |
| Modal form checklists                     | Bootstrap grid, text fields, dropdowns, checkboxes, and action buttons are combined with custom overlay and checklist styles. [sponsors modal](../../../amping-mamans/resources/views/components/overlays/modals/sponsors.blade.php), [modal CSS:78–313](../../../amping-mamans/public/css/components/overlays/modals.css)                                                                                                                                                                                                                                                                                                                                                     | N/A          |
| Login and public page forms               | `.form-control`, `.btn`, `.btn-primary`, width/spacing utilities; `home.css` explicitly changes Bootstrap control and button appearance on these pages. [login view:41–51](../../../amping-mamans/resources/views/pages/authentication/login.blade.php), [home.css:141–198](../../../amping-mamans/public/css/layouts/home.css)                                                                                                                                                                                                                                                                                                                                                | N/A          |
| SMS editor and preview cards              | Bootstrap `.card`, `.card-header`, `.card-body`, `.row`, and form controls; custom page CSS adjusts the card stack and preview rather than replacing Bootstrap's layout utilities. [text-message view:30–35, 125–147](../../../amping-mamans/resources/views/pages/dashboard/templates/text-messages/create.blade.php), [text-messages.css:64–120](../../../amping-mamans/public/css/pages/dashboard/templates/text-messages.css)                                                                                                                                                                                                                                              | N/A          |

### Table 3: Tailwind CSS

The classes below are directly present in `htcgsc-gorms` Blade/enum source.
Colors and dimensions in square-bracket utilities are explicit; ordinary
palette utilities remain framework palette values. The `amping-mamans` column
is `N/A` because Tailwind is outside that project's requested scope.

| GUI Component                            | amping-mamans | htcgsc-gorms                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| ---------------------------------------- | ------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| App shell and surfaces                   | N/A           | `bg-slate-50 dark:bg-slate-900`, `text-slate-800 dark:text-slate-100`, `bg-slate-100`, `overflow-hidden`, `duration-300`; classes set light/dark shell surfaces. [personal layout:25–37](../../../htcgsc-gorms/resources/views/layouts/personal-pages.blade.php)                                                                                                                                                                                                                                                                                                                                                                         |
| Sidebar and navigation                   | N/A           | Sidebar `bg-[#006134] text-white`, `w-72`/`w-20`, flex column, `shadow-xl`, 300ms ease; nav items use translucent active/hover states, emerald/yellow accents, and a collapsed-state tooltip (`bg-emerald-700`, `rounded-md`, opacity on group hover). [sidebar:1–29](../../../htcgsc-gorms/resources/views/components/organisms/layouts/sidebar.blade.php), [page button group:1–23](../../../htcgsc-gorms/resources/views/components/atoms/buttons/button-groups/page-button-group.blade.php)                                                                                                                                          |
| Header and toolbar                       | N/A           | `h-20`, white/slate dark surface, 2px border, flex alignment and `shadow-sm`; toolbar actions have fixed 140px widths, `rounded-xl`, icon scaling and transition utilities. [header:3–31](../../../htcgsc-gorms/resources/views/components/organisms/layouts/header.blade.php)                                                                                                                                                                                                                                                                                                                                                           |
| Primary, secondary, destructive buttons  | N/A           | Most app actions are text-color actions (`text-blue-600`, `text-emerald-600`, `text-red-600`) with pale hover backgrounds, `rounded-xl`, bold text and transitions; disabled states lower opacity and disable cursor. Authentication primary/destructive classes are separate Vanilla CSS gradients. [confirmation modal:27–34](../../../htcgsc-gorms/resources/views/components/molecules/modals/confirmation-modal.blade.php), [appointment actions](../../../htcgsc-gorms/resources/views/components/atoms/buttons/action-buttons/appointment-group.blade.php), [auth CSS](../../../htcgsc-gorms/public/css/authentication-pages.css) |
| Theme toggle                             | N/A           | `text-lg`, `w-[160px]`, flex layout, `px-4 py-2`, `rounded-xl`; hover uses blue text/background, dark slate variant, icon scaling. [theme toggle:1](../../../htcgsc-gorms/resources/views/components/atoms/buttons/theme-toggler.blade.php)                                                                                                                                                                                                                                                                                                                                                                                              |
| Text links                               | N/A           | Auth links use `text-[#00b]`, semibold, underline/blue hover; contextual links use blue/indigo and hover color changes. [form footer:2–14](../../../htcgsc-gorms/resources/views/components/molecules/forms/form-footer.blade.php), [Google form:25–28](../../../htcgsc-gorms/resources/views/components/google-forms/base.blade.php)                                                                                                                                                                                                                                                                                                    |
| Authentication fields                    | N/A           | Enum classes: `w-full h-[3.5rem] pl-12 py-3 border-2 border-gray-400 rounded-xl bg-gray-200/80`, focus emerald border/white background, `transition-all`; error border red, icons positioned at left. [AuthenticationStyling:12–18](../../../htcgsc-gorms/app/Enums/NonDB/AuthenticationStyling.php), [auth input:12–39](../../../htcgsc-gorms/resources/views/components/atoms/inputs/auth-input.blade.php)                                                                                                                                                                                                                             |
| OTP fields and form grid                 | N/A           | OTP fields use `w-12 h-14`, gray fill, 2px border, `rounded-xl`, centered 2xl bold text, blue focus border; forms use responsive `grid-cols-1` plus `md:grid-cols-*`, `gap-x-6 gap-y-4`. [auth form:3–19](../../../htcgsc-gorms/resources/views/components/molecules/forms/auth-form.blade.php), [AuthenticationStyling:34–68](../../../htcgsc-gorms/app/Enums/NonDB/AuthenticationStyling.php)                                                                                                                                                                                                                                          |
| Labels and validation                    | N/A           | Labels `text-base font-semibold text-slate-700 dark:text-slate-200`; required asterisk red. Errors use `text-red-500 text-base font-semibold` and fade/timeout behavior. [field-label:1](../../../htcgsc-gorms/resources/views/components/atoms/forms/field-label.blade.php), [validation-error:1–5](../../../htcgsc-gorms/resources/views/components/atoms/feedback/validation-error.blade.php), [AuthenticationStyling:17–18](../../../htcgsc-gorms/app/Enums/NonDB/AuthenticationStyling.php)                                                                                                                                         |
| Suffix dropdown                          | N/A           | Absolute `z-50` menu, gray border/fill, `rounded-xl shadow-xl`, two-column grid; selected option is bold emerald on emerald-100, unselected options hover gray. [auth input:14–29](../../../htcgsc-gorms/resources/views/components/atoms/inputs/auth-input.blade.php)                                                                                                                                                                                                                                                                                                                                                                   |
| Profile-photo editor                     | N/A           | 8rem square, 2px gray border, `rounded-2xl`, shadow; floating 8×8 blue edit or red delete button, rounded corners and hover scale. [form header:9–28](../../../htcgsc-gorms/resources/views/components/molecules/forms/form-header.blade.php)                                                                                                                                                                                                                                                                                                                                                                                            |
| Radio controls                           | N/A           | `h-5 w-5 appearance-none rounded-full border-2 border-gray-400`; a 2.5-unit indigo dot fades in with `peer-checked:opacity-100`. This explicit radio treatment is present in the Google-form preview; a custom checkbox treatment was not identified in the inspected GORMS views. [Google form:46–47, 75–76](../../../htcgsc-gorms/resources/views/components/molecules/forms/google-form.blade.php)                                                                                                                                                                                                                                    |
| Profile avatars                          | N/A           | `rounded-full bg-emerald-600`, centered white bold initials or `object-cover` image, 1px gray border and `shadow-md`; size is passed by caller. [user-avatar:1–8](../../../htcgsc-gorms/resources/views/components/atoms/images/user-avatar.blade.php), [user table row](../../../htcgsc-gorms/resources/views/components/organisms/tables/rows/user.blade.php)                                                                                                                                                                                                                                                                          |
| Toast notifications                      | N/A           | Fixed bottom-right, 25rem minimum width, white/slate card, `p-4 rounded-lg shadow-2xl`; emerald/red/orange/blue semantic border and icon; 300ms enter/leave translation and a 5s gradient progress strip. [toast template:1–45](../../../htcgsc-gorms/resources/views/components/molecules/toast-notifications/template-tn.blade.php)                                                                                                                                                                                                                                                                                                    |
| Confirmation/password/reschedule modals  | N/A           | Fixed dark `bg-slate-900/60 backdrop-blur-sm` scrim; white/slate surface, `shadow-xl`, border, `rounded-2xl`; action footers use flex and colored hover backgrounds. Reschedule dialog max-width 2xl, max-height 90vh. [confirmation modal:1–36](../../../htcgsc-gorms/resources/views/components/molecules/modals/confirmation-modal.blade.php), [reschedule modal:17–81](../../../htcgsc-gorms/resources/views/components/molecules/modals/reschedule-appointment-modal.blade.php), [password modal:1–49](../../../htcgsc-gorms/resources/views/components/molecules/modals/user-password-modal.blade.php)                             |
| Search field                             | N/A           | `h-[2.5rem]`, `pl-12 pr-4`, gray fill/white focus, dark slate fill, 2px gray/dark border, `rounded-lg`, small text; search icon is absolutely positioned. [search:1–6](../../../htcgsc-gorms/resources/views/components/organisms/navigation/search.blade.php)                                                                                                                                                                                                                                                                                                                                                                           |
| Filter, sort, and rows-per-page controls | N/A           | Selected filter: blue fill, white text, 2px blue border; unselected: white/dark gray fill, gray border, hover gray. Sort and rows-per-page menus use fixed widths, rounded bordered panels, shadow, and selected emerald options. [template sidebar](../../../htcgsc-gorms/resources/views/components/molecules/sidebars/template-sidebar.blade.php), [sort](../../../htcgsc-gorms/resources/views/components/organisms/navigation/sort.blade.php), [rows-per-page](../../../htcgsc-gorms/resources/views/components/organisms/navigation/rows-per-page.blade.php)                                                                       |
| Pagination                               | N/A           | Buttons 2.5rem square, white/dark fill, 2px border, `rounded-lg`, emerald hover and shadow; active page emerald fill/white bold/shadow-md; disabled opacity 50%. [pagination:5–30](../../../htcgsc-gorms/resources/views/components/organisms/navigation/pagination.blade.php)                                                                                                                                                                                                                                                                                                                                                           |
| Table header and rows                    | N/A           | Header slate translucent light/dark, uppercase 14px, `font-black tracking-widest`, 2px border; rows use 2px dividers, alternating slate surfaces and emerald hover. [table-column:1–5](../../../htcgsc-gorms/resources/views/components/organisms/tables/table-column.blade.php), [table:1–14](../../../htcgsc-gorms/resources/views/components/organisms/tables/table.blade.php), [user row:1–22](../../../htcgsc-gorms/resources/views/components/organisms/tables/rows/user.blade.php)                                                                                                                                                |
| Status badges and dots                   | N/A           | Badge base `px-2 py-1 rounded-md text-xs font-bold uppercase border`; semantic colors are supplied per status. Status dots use `h-3 w-3 rounded-full`. [status badge:1–3](../../../htcgsc-gorms/resources/views/components/atoms/utility/status-badge.blade.php), [status dot:1–5](../../../htcgsc-gorms/resources/views/components/atoms/utility/status-dot.blade.php)                                                                                                                                                                                                                                                                  |
| Statistics cards and dashboard panels    | N/A           | White/slate cards, `rounded-2xl shadow-md border-2 p-6`, hover shadow; metric `text-3xl font-extrabold`; icon tile has `rounded-xl` and hover scale. Dashboard grid changes 1→3 columns at `md`. [statistics card:1–20](../../../htcgsc-gorms/resources/views/components/molecules/data-display/statistics-card.blade.php), [dashboard:1–16](../../../htcgsc-gorms/resources/views/livewire/pages/dashboard.blade.php)                                                                                                                                                                                                                   |
| Charts                                   | N/A           | Line chart uses slate labels/grid, indigo `#6366f1` stroke and `#4f46e5` point fill in SVG; responsive flex width and 300px minimum component height. [line chart:1–31](../../../htcgsc-gorms/resources/views/components/molecules/data-display/line-chart.blade.php)                                                                                                                                                                                                                                                                                                                                                                    |
| Empty state                              | N/A           | Centered white/slate panel, 5rem circular icon field, muted icon/text; refresh link indigo with hover darkening/underline. [empty state:1–12](../../../htcgsc-gorms/resources/views/components/organisms/tables/empty-state.blade.php)                                                                                                                                                                                                                                                                                                                                                                                                   |
| Loading overlay and spinner              | N/A           | Full-screen translucent white/dark backdrop with blur; spinner uses layered 4px blue border, `animate-spin` and `animate-pulse`; message chip indigo with rounded-xl. [loading screen](../../../htcgsc-gorms/resources/views/components/molecules/loading-screens/template-ls.blade.php), [spinner:1–5](../../../htcgsc-gorms/resources/views/components/atoms/utility/spinner.blade.php)                                                                                                                                                                                                                                                |
| Date and appointment-slot controls       | N/A           | Date control is 50px high, 2px slate border, `rounded-xl`, light/dark color scheme; slot buttons distinguish selected (emerald border/fill/ring), available (blue hover border), and unavailable (gray fill/border, disabled cursor/opacity). [reschedule modal:37–80](../../../htcgsc-gorms/resources/views/components/molecules/modals/reschedule-appointment-modal.blade.php)                                                                                                                                                                                                                                                         |
| Google Form preview cards and controls   | N/A           | Centered 42.5rem form column on pale yellow background; white rounded cards and top 10px olive border; form controls use 5px radios with peer-checked indigo fill, Tailwind spacing and slate text. [Google form base:1–31](../../../htcgsc-gorms/resources/views/components/google-forms/base.blade.php)                                                                                                                                                                                                                                                                                                                                |
| Responsive form and page grids           | N/A           | `grid-cols-1 md:grid-cols-2/3`, `lg:grid-cols-2`, `gap-*`, flex and width utilities; no custom breakpoint extension was found in the Tailwind configuration. [auth form:3–10](../../../htcgsc-gorms/resources/views/components/molecules/forms/auth-form.blade.php), [Google form base](../../../htcgsc-gorms/resources/views/components/google-forms/base.blade.php), [tailwind config](../../../htcgsc-gorms/tailwind.config.js)                                                                                                                                                                                                       |

## Styling tendencies and comparison

### A. Visual design preferences

- **Colors — strongly supported:** Both projects repeatedly use neutral
  surfaces and high-contrast text, with saturated blue/blue-green accents and
  red/green semantic feedback. AMPING explicitly repeats deep blue
  (`#0000bb`, `#1a4f8e`) and dark navy (`#1b2430`) in its CSS tokens and
  dashboard; GORMS uses slate neutrals, institution green (`#006134`), emerald
  actions, and blue accents. These are authored overrides/utilities, not
  Bootstrap/Tailwind defaults alone. See Tables 1–3 and
  [AMPING theme tokens](../../../amping-mamans/public/css/layouts/personal-pages.css),
  [AMPING dashboard](../../../amping-mamans/public/css/layouts/dashboard.css),
  [GORMS sidebar](../../../htcgsc-gorms/resources/views/components/organisms/layouts/sidebar.blade.php),
  [GORMS auth styling](../../../htcgsc-gorms/public/css/authentication-pages.css).
- **Theme — strongly supported:** Both projects explicitly implement light
  and dark modes. AMPING uses `data-theme` tokens and a stored/system-aware
  toggle; GORMS uses a `.dark` class and dark variants, with a persisted
  personal-page state. The particular palette is project-specific.
- **Typography — moderately supported:** AMPING declares Roboto for general
  views and uses a separate Gothic family for its home title. GORMS loads
  Inter for application/auth pages and uses Roboto in its Google-form preview.
  There is no single cross-project font preference; explicit font choices are
  evident but split by application context.
- **Corners — strongly supported:** Rounded corners recur: AMPING custom cards
  use 8–15px, alerts 10px, and action pills up to 2rem. GORMS uses `rounded-lg`,
  `rounded-xl`, and `rounded-2xl`. Sharp corners are not the dominant treatment.
- **Shadows/borders/gradients — strongly supported:** Both use card shadows,
  borders around forms and panels, and gradients on selected high-emphasis
  actions. AMPING applies gradients to navigation/dashboard CTAs and has
  heavier surface shadows; GORMS reserves custom gradients for authentication
  and keeps many application actions flat/text-led. Flat, structured table
  surfaces coexist with the elevated cards.
- **Hierarchy — strongly supported:** Large/bold page or metric headings,
  section labels, uppercase/tracked status labels, grouped cards, and
  color-coded actions distinguish levels. AMPING's dashboard emphasizes
  budget figures and table sections; GORMS emphasizes a green institutional
  sidebar, metric numbers, and dense operational tables.

### B. Component styling preferences

- **Buttons — strongly supported:** AMPING uses Bootstrap semantic buttons
  (`primary`, `secondary`, `success`, `info`, `danger`) and customizes its
  public primary CTA with a lift/shadow hover. GORMS typically uses text-color
  actions with pale hover surfaces and rounded corners, while login uses a
  separate filled gradient CTA. This indicates repeated semantic action
  distinction, not a single universal button appearance.
- **Action distinction — strongly supported:** Destructive actions use red;
  success/confirm actions use green/emerald; navigation/cancel actions use
  blue. Framework defaults contribute in some places; repeated custom uses
  in modal, toast, and action-group markup reinforce the semantic mapping.
- **Forms — strongly supported:** Labels are explicit and bold, required
  markers are red, controls are generously padded and rounded, and focus/error
  colors change visibly. AMPING customizes Bootstrap controls and modal
  checklists; GORMS spells out field utility classes and error borders/text.
- **Notifications — strongly supported:** Both use transient feedback with
  strong semantic color. AMPING's alert is a top-right slide-in message with
  a colored left bar; GORMS uses bottom-right toasts, semantic icon/border
  colors, and a timed progress strip. These are distinct patterns rather than
  one identical component.
- **Cards, tables, navigation — strongly supported:** Cards group dashboard
  metrics and form content, while tables retain compact aligned rows, headers,
  status badges, and filtering. Navigation is fixed/strongly colored in
  AMPING and collapsible/resizable in GORMS. Bootstrap/Tailwind provide much
  of the base markup behavior; custom layers determine the observed brand
  treatments.
- **Interaction states — moderately to strongly supported:** Hover is visible
  via color/surface changes, small translation/scale, or shadow increase.
  Focus is declared on forms and a sidebar focus-within rule in AMPING; GORMS
  defines emerald/blue field focus plus selected and disabled states. Not
  every button has a separately declared keyboard-focus treatment, so a
  universal focus preference is not inferred.

### C. Layout and interaction preferences

- **Layout — strongly supported:** Flexbox appears throughout both projects;
  Grid is also used for multi-column dashboards and form layouts. AMPING has
  custom CSS grids plus Bootstrap's responsive row/column system. GORMS
  primarily expresses layout with Tailwind flex/grid utilities. Traditional
  positioning is used for overlays, fixed nav and icon placement, but is not
  the primary page composition method.
- **Spacing — strongly supported:** Reusable increments recur around 8/12/16/
  20/24/32px, via Bootstrap spacing, authored CSS, and Tailwind spacing
  utilities. Components are aligned with explicit flex/grid alignment, rather
  than relying on uncontrolled inline flow.
- **Responsive behavior — strongly supported:** AMPING uses breakpoints at
  1200, 992, 768, and 576px, plus Bootstrap's grid and `clamp()`. GORMS uses
  `md:` and `lg:` utility variants; no custom Tailwind breakpoint changes
  were found. Both collapse multi-column information into narrower layouts.
- **Animation — moderately supported:** Transitions are short and purposeful
  (typically 200–300ms; AMPING alerts also use 350–450ms): hover lift/scale,
  sidebar resize, alert/toast entry, and spinner rotation. There is little
  evidence of large decorative motion.
- **Density — strongly supported:** Both are data-oriented administrative
  interfaces. They balance dense forms/tables with card groupings, section
  headings, badges, and dashboard summaries; they do not favor spacious
  editorial layouts throughout.

### D. Cross-project consistency

- **Shared patterns — strongly supported:** Rounded surfaces, visible but
  restrained shadows/borders, neutral backgrounds, blue-family action cues,
  red destructive feedback, light/dark modes, responsive flex/grid, and brief
  state transitions appear in both projects (Tables 1–3).
- **Project-specific patterns:** AMPING has a blue/navy gradient sidebar,
  Bootstrap-heavy admin forms/tables, a photographic frosted-glass landing
  panel, and top-right slide notifications. GORMS has an institutional green
  collapsible sidebar, Inter-first typography, Tailwind-first component
  markup, indigo/emerald status patterns, and bottom-right toast notifications.
- **Likely framework conventions:** AMPING's `.btn-*`, `.form-control`,
  `.nav-tabs`, grid, and modal structure often begin with Bootstrap defaults;
  custom CSS overrides only some of them. GORMS's standard slate, gray,
  emerald, border, spacing, and rounded utility classes use Tailwind palette
  conventions. Those default class values are not by themselves evidence of a
  personal preference.
- **More credible personal conventions:** Repeated authored theme tokens,
  explicit project-level dark-mode handling, semantically colored states,
  card/table grouping, gradients on selected high-emphasis actions, and
  deliberate responsive breakpoints recur beyond a single default class.
  Support is strong for the pattern, moderate for any claim that a particular
  exact color or type scale is intended to transfer across projects.
- **Reusable candidates:** Semantic action colors, well-spaced labeled forms
  with visible validation, surface/border/shadow tiers, explicit dark-mode
  tokens, compact data-table headers/rows, small hover transitions, and
  mobile collapse rules could inform `novel-book-maker`. The source projects'
  unrelated brand colors, font choices, and notification placement should not
  be copied without a separate product decision.

### E. Overall styling profile

**Evidence-based profile:** The observed interfaces favor practical,
information-dense administration UI with a clear neutral surface/text base,
rounded cards and controls, modest-to-medium elevation, responsive flex/grid,
and explicit light/dark treatment. Primary and destructive actions are
semantically color-coded; hover/focus/disabled states are usually visible but
brief. The stronger authored signature is the repeated use of blue-family
actions, dark/navy or slate structure, and selective gradients—not one
consistent cross-project brand palette. This profile is **strongly supported**
for layout, semantics, theme handling and shape; **moderately supported** for
type and exact color preference because the projects deliberately use
different branding and their frameworks supply many base styles.

Evidence: Tables 1–3; [AMPING shared tokens and navigation](../../../amping-mamans/public/css/layouts/personal-pages.css),
[AMPING dashboard rules](../../../amping-mamans/public/css/layouts/dashboard.css),
[GORMS auth CSS](../../../htcgsc-gorms/public/css/authentication-pages.css),
[GORMS reusable table](../../../htcgsc-gorms/resources/views/components/organisms/tables/table-column.blade.php),
and [GORMS toast](../../../htcgsc-gorms/resources/views/components/molecules/toast-notifications/template-tn.blade.php).

## Recommendations for novel-book-maker

These are reference recommendations only. No application styles or components
were changed.

### A. Strong candidates for preservation

- Keep action and feedback colors semantic, with a clear primary action and
  differentiated destructive/success states.
- Keep both theme modes intentional and testable, rather than relying on
  accidental framework defaults.
- Preserve the established use of rounded cards/controls, subtle borders,
  restrained elevation, and short state transitions where they improve
  feedback.
- Use responsive flex/grid for composed pages and allow dense content to
  collapse cleanly.

### B. Candidates for adaptation

- Express any chosen shared palette as explicit project-owned tokens; do not
  mix AMPING's deep blue and GORMS's green/emerald without deciding on a
  coherent product palette.
- Prefer one documented control, card, action, and notification scale over
  the separate Bootstrap overrides and multiple utility patterns present in
  the audited projects.
- Carry forward visible focus, selected, disabled, and validation states as
  deliberate reusable conventions, including keyboard focus treatment.
- Adopt concise, consistent breakpoints and spacing tokens after checking the
  existing Tailwind 4 architecture and styles in `novel-book-maker`.

### C. Framework-specific patterns

- Bootstrap `.btn-*`, `.form-control`, `.card`, and `.nav-*` defaults are not
  personal styling preferences unless the custom overrides demonstrate one.
- Tailwind palette utilities such as `slate-*`, `emerald-*`, or `blue-*` are
  framework values unless repeatedly customized or used as brand accents.
- The previous projects' exact fonts, brand colors, fixed sidebar widths,
  gradient treatments, or toast positions are not automatically right for a
  novel-writing product.
- The unpinned Tailwind CDN runtime in GORMS should not be treated as proof
  that the Vite-compiled Tailwind 4 stylesheet is currently served.

### D. Unverified patterns

- The final cascade, external CDN/font availability, and visual differences
  between locked and CDN versions require browser/network verification.
- GORMS utility availability, the effect of its post-CDN configuration script,
  and whether its Vite-generated CSS is served remain unverified.
- Keyboard operation, modal focus behavior, screen-reader announcements, and
  reduced-motion behavior were not tested with browsers or assistive
  technology.

### E. Potential design tokens

Candidates to evaluate, not adopted values:

- **Neutrals:** light white/near-white and dark slate/navy surfaces; text
  contrast from AMPING's `#333`/white and GORMS's slate values.
- **Accents:** legacy deep blue (`#0000bb`, `#1a4f8e`) and green/emerald
  (`#006134`, Tailwind `emerald-*`) as alternatives requiring product choice;
  red for destructive/error and green for success.
- **Typography:** Inter (explicitly loaded by GORMS) and Roboto (declared by
  AMPING and used in its preview) are evidence-based candidates; choose one
  principal interface family rather than assuming either is universal.
- **Spacing and radii:** 4px-aligned increments; common legacy radii 8–16px,
  with pill shapes reserved for compact/high-emphasis controls.
- **Elevation:** low card shadow for routine content, stronger shadow for
  overlays and prominent dashboard/auth cards; keep borders for separation
  where elevation alone is insufficient.

### F. Potential component conventions

- Button variants and icon/action groups with explicit hover, focus, loading,
  and disabled states.
- Labeled form field with prefix icon, required marker, inline validation, and
  password visibility variant.
- Card/surface primitives for metrics, form sections, and content panels.
- Data table with responsive wrapper, sortable/filterable controls, status
  badge, pagination, and empty/loading states.
- Accessible modal shell with overlay, header/body/footer, and semantic
  confirm/cancel/destructive actions.
- Semantic alert/toast pattern with timeout/progress and reduced-motion-aware
  entry/exit behavior.
- Theme-aware navigation and compact responsive dashboard grid.

## Styling Architecture and Loading Verification

This section separates declarations and references from assets actually
confirmed in a browser. Neither reference application was browser-tested;
the target application's separate third-pass runtime observations are
documented below. For the reference projects, “referenced” means present in a
rendered-layout or rendered-component source path, not proof that a remote
request succeeds or that the browser applies a rule.

### amping-mamans

- **Home/public layout order:** the head references Bootstrap 5.3.7 CSS,
  Font Awesome 6.7.2 CSS, then `public/css/layouts/home.css`, followed by the
  child `@yield('styles')`. The Bootstrap 5.3.7 bundle is referenced at the
  end of the body. Theme initialization and the background image have inline
  declarations. ([home layout:1–14, 54–68, 92](../../../amping-mamans/resources/views/layouts/home.blade.php))
- **Personal layout order:** Font Awesome 6.7.2, Bootstrap 5.3.7, the custom
  shared modal stylesheet, `personal-pages.css`, `@stack('styles')`, and
  Livewire styles occur in that order. The Bootstrap bundle and local modal /
  layout scripts are referenced at the end of the body. Page styles pushed
  onto the stack are therefore emitted after those shared head styles.
  ([personal layout:60–65, 230–234](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php))
- **Conditional/component styling:** home child views may supply `@section`
  styles; authenticated child views may push to the stack. Date-widget CSS is
  pushed only when that component renders. The personal layout includes alert,
  theme-toggle, and several management-modal fragments, whose own direct
  stylesheet links are emitted with the fragments. Other page views link
  page-specific CSS directly. These are source-level render conditions, not
  browser network observations. ([date component:1–6](../../../amping-mamans/resources/views/components/utility/date.blade.php),
  [alert component:1–4](../../../amping-mamans/resources/views/components/feedback/alert.blade.php),
  [personal layout:204–232](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php))
- **Page stylesheet selection:** observed per-view links cover dashboard,
  tariff, profile/list/register, contribution, assistance, and SMS-template
  pages. They are emitted by the selected view/component rather than imported
  as one application CSS bundle. Separate `welcome` and `about` views also
  link their own stylesheet. ([dashboard view:5–10](../../../amping-mamans/resources/views/dashboard.blade.php),
  [tariff view:5–11](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-view.blade.php),
  [profile registration:5–11](../../../amping-mamans/resources/views/pages/sidebar/profiles/register/applicant.blade.php),
  [SMS editor:5–16](../../../amping-mamans/resources/views/pages/dashboard/templates/text-messages/create.blade.php),
  [welcome view:1–8](../../../amping-mamans/resources/views/welcome.blade.php),
  [about view:1–8](../../../amping-mamans/resources/views/about.blade.php))
- **Bootstrap dependency versus runtime reference:** `package.json` declares
  `bootstrap` as `^5.3.8`; `package-lock.json` resolves it to 5.3.8. The local
  `public/css/bootstrap.min.css` exists, but neither inspected main layout
  links it. `resources/js/bootstrap.js` imports the npm Bootstrap JavaScript
  package and is imported by `resources/js/app.js`; Vite's only input is that
  JS entry. No `@vite` reference or `public/build/manifest.json` was found in
  this inspection, so the bundled local Bootstrap JavaScript is not
  established as loaded by these layouts. Both main layouts instead reference
  Bootstrap 5.3.7 CSS and `bootstrap.bundle.min.js` from jsDelivr, keeping
  their declared CDN CSS/JS versions aligned. ([package.json](../../../amping-mamans/package.json),
  [package-lock.json:836–845](../../../amping-mamans/package-lock.json),
  [Vite config:1–12](../../../amping-mamans/vite.config.js),
  [app entry:1](../../../amping-mamans/resources/js/app.js),
  [Bootstrap JS entry:1](../../../amping-mamans/resources/js/bootstrap.js),
  [home layout:57–59, 92](../../../amping-mamans/resources/views/layouts/home.blade.php),
  [personal layout:60–63, 230](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php))
- **Bootstrap components evidenced in markup:** `.btn-*`, `.form-control`,
  `.form-select`, `.form-check`, `.card-*`, `.table-responsive`, `.badge`,
  dropdown, collapse, tab, and modal classes/data attributes are used. The
  authenticated stylesheet overrides common `.card`, `.card-header`,
  `.dropdown-*`, and navigation selectors; `home.css` overrides
  `.form-control` and primary buttons. Custom management overlays use
  `.modal-overlay` rather than Bootstrap's modal root, although they also use
  Bootstrap controls. The tariff creation view is the separate Bootstrap
  modal implementation. ([personal layout:111–144](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php),
  [sponsor controls:14–79](../../../amping-mamans/resources/views/components/overlays/modals/sponsors.blade.php),
  [tariff create:1–57](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-create.blade.php),
  [personal CSS:592–643](../../../amping-mamans/public/css/layouts/personal-pages.css),
  [home CSS:141–198](../../../amping-mamans/public/css/layouts/home.css))
- **Asset availability:** local `bootstrap.min.css` and `all.min.css` files
  exist but are not the links used by these layouts. Of 93 CSS files found
  under `public/css`, 55 were empty at inspection; empty files are not treated
  as component implementations. The local public CSS sheets that are linked
  are direct static-asset references, not verified Vite output.

### htcgsc-gorms

- **Personal/workspace layout:** the head loads `theme-init.js`, the
  unversioned Tailwind Play CDN script, local global/list scripts, local
  `public/css/personal-pages.css`, Font Awesome 6.5.1, Google Fonts Inter, then
  `public/js/tailwind-config.js`, followed by Livewire styles. The Tailwind
  configuration script is loaded after the CDN script and only in this
  layout. ([personal layout:1–22](../../../htcgsc-gorms/resources/views/layouts/personal-pages.blade.php))
- **Authentication and error layouts:** both independently include the
  unversioned Tailwind CDN and local `authentication-pages.css`; both use
  Font Awesome 7.0.0. The authentication layout also links Inter and defines
  an inline body background rule. The error layout defines a later inline
  style and does not load `tailwind-config.js`. These are alternative layout
  paths; they do not prove three CDN instances on one page.
  ([authentication layout:8–30](../../../htcgsc-gorms/resources/views/layouts/authentication-pages.blade.php),
  [error layout:8–28](../../../htcgsc-gorms/resources/views/errors/errors.blade.php))
- **Local Tailwind build path:** `package.json` declares Tailwind and
  `@tailwindcss/vite` in the 4.x range; the lockfile resolves both to 4.3.0.
  `vite.config.js` includes the Tailwind Vite plugin and lists
  `resources/css/app.css` as an input. That stylesheet imports `tailwindcss`,
  declares v4 `@source` paths, and defines `@theme`/base layers. However, no
  `@vite` reference was found in project Blade views and no generated
  `public/build/manifest.json` was present at inspection. The local Vite
  stylesheet is configured to build, but its inclusion in rendered pages is
  not evidenced. ([package.json](../../../htcgsc-gorms/package.json),
  [package-lock.json:8–20, 1188–1208](../../../htcgsc-gorms/package-lock.json),
  [Vite config:1–17](../../../htcgsc-gorms/vite.config.js),
  [app.css:1–28](../../../htcgsc-gorms/resources/css/app.css))
- **Tailwind v3/v4 configuration distinction:** root `tailwind.config.js`
  uses the JavaScript `content`, `darkMode`, and `theme.extend` configuration
  shape associated with Tailwind v3. Tailwind v4 does not automatically load
  that legacy config; its compatibility mechanism requires an explicit
  `@config` directive, which is absent from `resources/css/app.css`. The v4
  entry instead uses `@source` and `@theme`. Separately,
  `public/js/tailwind-config.js` assigns a v3-style `tailwind.config` object;
  it is referenced only by the personal layout and occurs after the
  unversioned CDN script. That script URL is the legacy Play CDN endpoint,
  not a version pin. The config shape and the templates' standard, dark, and
  arbitrary-value utilities are compatible in principle with the classic
  v3-style Play CDN; the post-CDN configuration order may affect whether the
  custom settings apply. Exact CDN version, config application, and generated
  utilities were not browser-verified. ([tailwind.config.js:1–18](../../../htcgsc-gorms/tailwind.config.js),
  [app.css:1–28](../../../htcgsc-gorms/resources/css/app.css),
  [runtime config:1–12](../../../htcgsc-gorms/public/js/tailwind-config.js),
  [personal layout:10–20](../../../htcgsc-gorms/resources/views/layouts/personal-pages.blade.php),
  [auth layout:10–17](../../../htcgsc-gorms/resources/views/layouts/authentication-pages.blade.php))
- **Coexistence and duplicate loading:** the source declares a local Tailwind
  4 build path and CDN Tailwind references, but it does not establish that
  both are loaded by the same rendered page. `public/css/personal-pages.css`
  and `authentication-pages.css` are direct local links; layout choice keeps
  the two stylesheets separate. Personal pages link Font Awesome 6.5.1 while
  auth/error pages link 7.0.0. This is version inconsistency across layout
  families, not evidence that both versions load together.
- No local font files were found in the inspected `public`/`resources` asset
  paths. Both GORMS public CSS files are non-empty, direct-linked local
  stylesheets. Other observed page-specific CSS is inline in Blade, rather
  than a separately linked page stylesheet (the report base's Inter link is
  an external font exception).

## Design Token Inventory

Values below are source declarations or literal utility classes, not a
proposed unified token system. Tailwind palette utilities are named rather
than converted to hex because the CDN runtime is unpinned and the local
Tailwind 4 output is not confirmed as served. Where the source uses one
purpose inconsistently, the alternatives are retained rather than averaged.

### Color inventory

| Purpose                     | amping-mamans                                                                                                                                                                           | htcgsc-gorms                                                                                                                                                                                      | Attribution and confidence                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       |
| --------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Primary/action blue         | Home and authenticated tokens use `#0000bb` (light) and `#4a76d0` (dark). Hover differs by context: home `#0b5ed7`/`#3a66c0`; authenticated `#2980b9`.                                  | Explicit brand green `#006134` sidebar; application actions commonly use Tailwind `blue-*`/`indigo-*`; authentication gradient `#6a11cb` → `#2575fc`.                                             | AMPING values are authored CSS variables; GORMS green and auth gradient are explicit customization, while palette utilities are framework values. ([home.css:20–50](../../../amping-mamans/public/css/layouts/home.css), [personal CSS:5–66](../../../amping-mamans/public/css/layouts/personal-pages.css), [sidebar:1–14](../../../htcgsc-gorms/resources/views/components/organisms/layouts/sidebar.blade.php), [auth CSS:17–40](../../../htcgsc-gorms/public/css/authentication-pages.css))                   |
| Secondary/link accents      | Personal light link `#1a4f8e`, dark link `#1abc9c`; modal secondary button `#6c757d`.                                                                                                   | Links/actions use `blue-*`, `indigo-*`, and `emerald-*`; authored auth text link `#00b`.                                                                                                          | No shared secondary token. GORMS utility colors generally follow Tailwind's palette. ([personal CSS:17, 51](../../../amping-mamans/public/css/layouts/personal-pages.css), [modal CSS:167–178](../../../amping-mamans/public/css/components/overlays/modals.css), [form footer:2–14](../../../htcgsc-gorms/resources/views/components/molecules/forms/form-footer.blade.php))                                                                                                                                    |
| Success                     | Alert text `#2f5f2f`, background `#d4e9d4`, accent `#3f6b3f`; modal action `#28a745` → hover `#218838`.                                                                                 | Toast/action utilities use `emerald-500`, `emerald-600`, `emerald-400`; these are Tailwind palette names, not custom hex tokens.                                                                  | Semantic meaning is explicit; concrete colors vary across component families. ([alert CSS:94–115](../../../amping-mamans/public/css/components/feedback/alert.css), [modal CSS:193–200](../../../amping-mamans/public/css/components/overlays/modals.css), [toast:1–45](../../../htcgsc-gorms/resources/views/components/molecules/toast-notifications/template-tn.blade.php))                                                                                                                                   |
| Warning                     | Alert background `#fff8e6`, text `#7a5b1f`, border/icon accents `#9a7a2a`/`#8a6d2a`.                                                                                                    | Toast uses `orange-400`/`orange-500`; other views use `amber-*` or `orange-*`.                                                                                                                    | AMPING warning values are custom; GORMS utilities inherit framework shades. ([alert CSS:117–139](../../../amping-mamans/public/css/components/feedback/alert.css), [toast:1–45](../../../htcgsc-gorms/resources/views/components/molecules/toast-notifications/template-tn.blade.php))                                                                                                                                                                                                                           |
| Danger/error                | Theme token `hsl(0,70%,50%)` light and `hsl(0,75%,58%)` dark; feedback uses `#7b2222` on `#f7dede` and `#a82a2a` accent; modal button `#dc3545`.                                        | `red-500`/`red-600` for app feedback; auth danger gradient `#dc3545` → `#ff4d5a`.                                                                                                                 | Same semantic role recurs; implementation and shades are not normalized. ([personal CSS:6, 40](../../../amping-mamans/public/css/layouts/personal-pages.css), [alert CSS:141–162](../../../amping-mamans/public/css/components/feedback/alert.css), [modal CSS:181–190](../../../amping-mamans/public/css/components/overlays/modals.css), [auth CSS:21–45](../../../htcgsc-gorms/public/css/authentication-pages.css))                                                                                          |
| Information                 | Alert background `#c7e3fc`, text `#1f5e88`, accent `#2a6db0`; theme link blue varies by layout.                                                                                         | Toast uses `blue-500`; chart uses explicit indigo `#6366f1` stroke and `#4f46e5` point fill.                                                                                                      | Distinguish semantic information from chart/action accent. ([alert CSS:117–127](../../../amping-mamans/public/css/components/feedback/alert.css), [line chart:1–31](../../../htcgsc-gorms/resources/views/components/molecules/data-display/line-chart.blade.php), [toast:1–45](../../../htcgsc-gorms/resources/views/components/molecules/toast-notifications/template-tn.blade.php))                                                                                                                           |
| Page background, light/dark | Home: `#fff`/`#000`; authenticated: `#f5f7f9`/`#222`.                                                                                                                                   | Authored personal CSS: light RGB `255 255 255`, `249 250 251`; dark `17 24 39`, `31 41 55`. The unlinked Vite entry declares another dark set: `15 23 42`, `30 41 59`.                            | Separate AMPING page themes and separate GORMS CSS entry values; do not merge. GORMS Vite values are not confirmed runtime tokens. ([home.css:20–50](../../../amping-mamans/public/css/layouts/home.css), [personal CSS:7, 41–48](../../../amping-mamans/public/css/layouts/personal-pages.css), [GORMS personal CSS:12–21](../../../htcgsc-gorms/public/css/personal-pages.css), [GORMS app.css:13–27](../../../htcgsc-gorms/resources/css/app.css))                                                            |
| Surface/elevated surface    | Authenticated card `#fff`/`#2b2b2b`; modal `#fff`/`#2c3e50`; home `--card-bg` uses `rgba(..., 2)` in both modes, an unusual alpha declaration whose rendered treatment is not asserted. | Personal page custom CSS declares light surface `249 250 251`, dark `31 41 55`; utility cards use `white`/`slate-800`; auth card is white. Vite app CSS has separate values not confirmed served. | Card and surface values vary by page/component; GORMS white/slate card utilities are not project-owned hex tokens. ([personal CSS:11–14, 45–48, 595–614](../../../amping-mamans/public/css/layouts/personal-pages.css), [home.css:24, 41](../../../amping-mamans/public/css/layouts/home.css), [GORMS personal CSS:13–20](../../../htcgsc-gorms/public/css/personal-pages.css), [statistics card:1–20](../../../htcgsc-gorms/resources/views/components/molecules/data-display/statistics-card.blade.php))       |
| Primary/secondary text      | `#333` light, `#fff` dark; home form input `#000`/`#fff`.                                                                                                                               | Custom RGB text `17 24 39` light / `243 244 246` dark; many templates use `slate-*`/`gray-*`.                                                                                                     | Explicit AMPING CSS and GORMS CSS variables; GORMS utility shades remain framework values. ([home.css:21, 28, 38, 45](../../../amping-mamans/public/css/layouts/home.css), [personal CSS:8, 42](../../../amping-mamans/public/css/layouts/personal-pages.css), [GORMS personal CSS:15, 21](../../../htcgsc-gorms/public/css/personal-pages.css))                                                                                                                                                                 |
| Muted text and borders      | Muted text often uses opacity `.8`; light input border `#e0e0e0` or `#888`; dark border `rgba(255,255,255,.1)`.                                                                         | `slate-400/500/600`, `gray-300/400`, and dark `slate-700` border/text utilities are frequent.                                                                                                     | AMPING repeats custom opacity/border values; GORMS classes are utility palette conventions. ([personal CSS:15, 20, 32, 49, 54, 64](../../../amping-mamans/public/css/layouts/personal-pages.css), [field label:1](../../../htcgsc-gorms/resources/views/components/atoms/forms/field-label.blade.php), [table header:1–5](../../../htcgsc-gorms/resources/views/components/organisms/tables/table-column.blade.php))                                                                                             |
| Focus and overlay           | Form focus ring in custom modal: `rgba(0,0,255,.25)`; home `.form-control` focus border uses page background token. Modal overlay is black at `.7` opacity.                             | Inputs focus with `emerald-500` or `blue-500`; modal scrim `bg-slate-900/60` with backdrop blur.                                                                                                  | Focus mappings are not consistent even within AMPING; GORMS values are utility classes and runtime style resolution is unverified. ([modal CSS:131–136](../../../amping-mamans/public/css/components/overlays/modals.css), [home.css:155–165](../../../amping-mamans/public/css/layouts/home.css), [modal CSS:1–12](../../../amping-mamans/public/css/components/overlays/modals.css), [confirmation modal:1–4](../../../htcgsc-gorms/resources/views/components/molecules/modals/confirmation-modal.blade.php)) |

### Typography, spacing, dimensions, and effects inventory

| Category                                  | amping-mamans                                                                                                                                                                        | htcgsc-gorms                                                                                                                                                                                                              | Interpretation                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| ----------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Font family and fallback                  | Body declares `"Roboto", sans-serif`; home title declares `"MS UI Gothic", "MS Gothic", "Yu Gothic", sans-serif`. The inspected AMPING layouts do not link Roboto from Google Fonts. | Layouts link external Inter; CSS declares `"Inter", sans-serif`. Unlinked v4 CSS proposes `Inter`, `Instrument Sans`, system fallbacks.                                                                                   | AMPING's Roboto availability depends on system fallback; GORMS Inter depends on external font delivery. No local font files were found. ([home.css:79, 132–139](../../../amping-mamans/public/css/layouts/home.css), [personal CSS:95](../../../amping-mamans/public/css/layouts/personal-pages.css), [personal layout:18](../../../htcgsc-gorms/resources/views/layouts/personal-pages.blade.php), [app.css:9–11](../../../htcgsc-gorms/resources/css/app.css))                                                                                                                                                                                                                                                           |
| Font sizes/weights                        | Explicit examples: 13–16px tables/labels, 18px section headings, 22–28px dashboard headings/values, 32px statistics; weights 500–700. Home title fluid `clamp(1.6rem,4vw,2.2rem)`.   | Tailwind defaults appear as `text-xs`, `text-sm`, `text-base`, `text-lg`, `text-xl`, `text-2xl`, `text-3xl`; explicit arbitrary `text-[14px]`/`text-[18px]`; weights commonly `font-semibold`, `font-bold`, `font-black`. | AMPING includes authored sizes; GORMS mostly uses framework type scale, with selected arbitrary sizes. ([dashboard.css:49–50, 105–123, 165, 212–213, 285–286](../../../amping-mamans/public/css/layouts/dashboard.css), [home.css:132–139](../../../amping-mamans/public/css/layouts/home.css), [sidebar:7–14](../../../htcgsc-gorms/resources/views/components/organisms/layouts/sidebar.blade.php), [table header:1–5](../../../htcgsc-gorms/resources/views/components/organisms/tables/table-column.blade.php))                                                                                                                                                                                                        |
| Line height/letter spacing/transformation | `line-height:1.2`/`1.4`; `letter-spacing:.3px`, `.5px`, and home title `.2rem`; uppercase budget labels.                                                                             | `leading-tight`, `leading-[1.2]`, `tracking-tight`, `tracking-widest`, uppercase labels/badges.                                                                                                                           | Some explicit authored values in AMPING; GORMS mostly Tailwind utilities. ([dashboard.css:114–115, 204–208](../../../amping-mamans/public/css/layouts/dashboard.css), [home.css:132–139](../../../amping-mamans/public/css/layouts/home.css), [sidebar:7–14](../../../htcgsc-gorms/resources/views/components/organisms/layouts/sidebar.blade.php), [table header:1](../../../htcgsc-gorms/resources/views/components/organisms/tables/table-column.blade.php))                                                                                                                                                                                                                                                            |
| Spacing increments                        | Repeated authored values include 8, 12, 16, 20, 24, and 32px, alongside `.5rem`, `1rem`, `1.5rem`; Bootstrap spacing classes are also used.                                          | Tailwind spacing utilities include `p-4`, `px-6`, `py-3`, `gap-4`, `gap-6`, and arbitrary 9px/13px values.                                                                                                                | 4px-aligned values recur but are not a single documented scale; framework classes account for many GORMS instances. ([dashboard.css:67–76, 184–188, 246–248](../../../amping-mamans/public/css/layouts/dashboard.css), [modal CSS:41–53, 78–95](../../../amping-mamans/public/css/components/overlays/modals.css), [sidebar:1–14](../../../htcgsc-gorms/resources/views/components/organisms/layouts/sidebar.blade.php), [auth form:3–19](../../../htcgsc-gorms/resources/views/components/molecules/forms/auth-form.blade.php))                                                                                                                                                                                           |
| Containers/component dimensions           | Home container max 1200px; dashboard container max 1200px; sidebar 280/200/70px at desktop/tablet/mobile thresholds; header 80px and footer 100px tokens.                            | Sidebar toggles `w-72`/`w-20`; auth field `h-[3.5rem]` (56px) in enum, other controls 50px, search `h-[2.5rem]`; modal max-width `max-w-2xl`, max-height `90vh`.                                                          | Several distinct component sizes, not a shared global width/height token. ([home.css:93–101](../../../amping-mamans/public/css/layouts/home.css), [personal CSS:25, 35–36, 689–742](../../../amping-mamans/public/css/layouts/personal-pages.css), [sidebar:1](../../../htcgsc-gorms/resources/views/components/organisms/layouts/sidebar.blade.php), [AuthenticationStyling:12–18](../../../htcgsc-gorms/app/Enums/NonDB/AuthenticationStyling.php), [reschedule modal:21](../../../htcgsc-gorms/resources/views/components/molecules/modals/reschedule-appointment-modal.blade.php))                                                                                                                                     |
| Input/button heights                      | AMPING generally specifies padding rather than a fixed control height; home `.form-control` uses `12px 15px`, custom modal fields `12px`; the theme toggle is a 50px circle.         | Auth enum field `3.5rem`; password/date controls and some primary buttons `50px`; search `2.5rem`; OTP squares `w-12 h-14`.                                                                                               | Do not equate padded AMPING controls to fixed heights without browser metrics. ([home.css:141–149](../../../amping-mamans/public/css/layouts/home.css), [modal CSS:118–128](../../../amping-mamans/public/css/components/overlays/modals.css), [home theme toggle CSS:1–26](../../../amping-mamans/public/css/components/buttons/theme-toggler/theme-toggler-home.css), [AuthenticationStyling:12–18](../../../htcgsc-gorms/app/Enums/NonDB/AuthenticationStyling.php), [reschedule modal:39, 60](../../../htcgsc-gorms/resources/views/components/molecules/modals/reschedule-appointment-modal.blade.php), [auth form:13–19](../../../htcgsc-gorms/resources/views/components/molecules/forms/auth-form.blade.php))      |
| Radii                                     | Repeated 6px nav, 8px card, 10px alert, 12px dashboard card/modal, 15px home panel, 2rem pill.                                                                                       | Framework `rounded-lg/xl/2xl`; authored auth card `1rem`, auth CTA `.75rem`.                                                                                                                                              | Rounded treatment recurs, but values are multiple component conventions rather than one token. ([personal CSS:331](../../../amping-mamans/public/css/layouts/personal-pages.css), [dashboard.css:184, 246](../../../amping-mamans/public/css/layouts/dashboard.css), [alert CSS:21](../../../amping-mamans/public/css/components/feedback/alert.css), [home.css:98](../../../amping-mamans/public/css/layouts/home.css), [authentication-pages.css:9–12, 29](../../../htcgsc-gorms/public/css/authentication-pages.css))                                                                                                                                                                                                   |
| Borders and elevations                    | Borders range from 1px token border to 2px budget card; card shadow `0 2px 5px`, dashboard `0 2px 8px`, hover `0 4px 12px`; home panel `0 10px 30px`.                                | Utility borders usually 1–2px; auth card `0 25px 50px -12px rgba(0,0,0,.5)`; routine cards use `shadow-md`, modal `shadow-xl`, toast `shadow-2xl`.                                                                        | Both use elevation tiers; the precise levels and custom values differ. ([personal CSS:595–600](../../../amping-mamans/public/css/layouts/personal-pages.css), [dashboard.css:184–198, 246–248](../../../amping-mamans/public/css/layouts/dashboard.css), [home.css:98–101](../../../amping-mamans/public/css/layouts/home.css), [authentication-pages.css:9–12](../../../htcgsc-gorms/public/css/authentication-pages.css), [toast:1–4](../../../htcgsc-gorms/resources/views/components/molecules/toast-notifications/template-tn.blade.php))                                                                                                                                                                             |
| Gradients/opacity/overlays                | Sidebar/header/action gradients; modal scrim black `.7`; hover surfaces commonly white `.1`; alerts use pale solid backgrounds.                                                      | Auth gradient purple→blue and red gradient; modal `slate-900/60` scrim + blur; sidebar border `white/10`; toast progress gradient.                                                                                        | Gradients are selective, mostly branded/auth or high-emphasis surfaces. ([personal CSS:18, 52, 491](../../../amping-mamans/public/css/layouts/personal-pages.css), [dashboard.css:67–90](../../../amping-mamans/public/css/layouts/dashboard.css), [modals.css:1–12](../../../amping-mamans/public/css/components/overlays/modals.css), [auth CSS:17–45](../../../htcgsc-gorms/public/css/authentication-pages.css), [confirmation modal:1–4](../../../htcgsc-gorms/resources/views/components/molecules/modals/confirmation-modal.blade.php))                                                                                                                                                                             |
| Transitions/animation/z-order             | Common `.2s`–`.3s`; alert uses 450ms transform and 350ms opacity; sidebar/header z-index 1000/900, custom modal 1100, alerts 2100.                                                   | Common Tailwind `duration-300`; toast enter/leave 300ms and progress 5000ms; modal z-100, loader z-120, toast z-150, dropdown z-50.                                                                                       | Short transitions recur, but timing and z-index layers are not centralized. No project-authored reduced-motion override was found in inspected custom CSS; unlinked framework files contain their own rules. ([personal CSS:100, 140, 196](../../../amping-mamans/public/css/layouts/personal-pages.css), [alert CSS:7, 25](../../../amping-mamans/public/css/components/feedback/alert.css), [modals.css:11](../../../amping-mamans/public/css/components/overlays/modals.css), [toast:1–45](../../../htcgsc-gorms/resources/views/components/molecules/toast-notifications/template-tn.blade.php), [loading screen:1](../../../htcgsc-gorms/resources/views/components/molecules/loading-screens/template-ls.blade.php)) |

**Frequency and token status:** AMPING explicitly repeats its blue, neutral,
border, and shadow values across its page styles, but does not expose a single
global token file. GORMS has repeated Tailwind color/spacing utilities plus
two different authored theme-variable sets (`public/css/personal-pages.css`
and the unserved/unverified Vite entry). A class frequency is not treated as
an intentional token unless it is project-authored or repeatedly used for the
same semantic role.

## CSS Cascade and Override Analysis

| Component area                         | Source-order/specificity evidence                                                                                                                                                                                                                                                                                                                                                                      | What can be concluded statically                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                 |
| -------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| AMPING shared page styles              | Bootstrap CSS precedes `modals.css` and `personal-pages.css`; `@stack('styles')` follows them. Home CSS follows Bootstrap and precedes child styles.                                                                                                                                                                                                                                                   | Equal-specificity custom selectors later in source order can override Bootstrap declarations. `.card`, `.card-header`, and nav rules are explicit overrides; `!important` declarations also appear. Exact computed winners were not tested. ([personal layout:60–65](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php), [personal CSS:592–643](../../../amping-mamans/public/css/layouts/personal-pages.css), [home layout:57–60](../../../amping-mamans/resources/views/layouts/home.blade.php), [home CSS:141–198](../../../amping-mamans/public/css/layouts/home.css)) |
| AMPING alerts and modals               | `.alert-success`, `.alert-danger`, `.modal-content`, `.modal-header`, `.btn-*`, and `.dropdown-menu` overlap Bootstrap class names. The custom sheets are referenced after the CDN framework CSS in source/layout flow.                                                                                                                                                                                | The source intentionally customizes these patterns; body-rendered component links and browser parsing mean the final order/computed style is not asserted. `.modal-overlay` remains a custom overlay root distinct from Bootstrap `.modal`. ([alert CSS:94–162](../../../amping-mamans/public/css/components/feedback/alert.css), [modals.css:1–61, 145–200](../../../amping-mamans/public/css/components/overlays/modals.css), [alert Blade:1–6](../../../amping-mamans/resources/views/components/feedback/alert.blade.php))                                                                   |
| AMPING duplicate declarations          | `.alert-message` declares `display:flex` twice and `align-items:flex-start` before `align-items:center` in the same rule block.                                                                                                                                                                                                                                                                        | The later declarations win within that rule; this is a source-order fact, not a browser-computed style. The earlier alignment/display declarations are redundant unless overridden elsewhere. ([alert CSS:13–30](../../../amping-mamans/public/css/components/feedback/alert.css))                                                                                                                                                                                                                                                                                                               |
| AMPING inline declarations             | Home body has inline grid placement; background image and modal visibility are inline; some page views have inline `<style>` blocks.                                                                                                                                                                                                                                                                   | Normal inline declarations outrank normal stylesheet declarations on the same element/property; `!important` and more specific states can change that relationship. This is cascade reasoning, not measured output. ([home layout:12–14, 63–68](../../../amping-mamans/resources/views/layouts/home.blade.php), [sponsor modal:3–6](../../../amping-mamans/resources/views/components/overlays/modals/sponsors.blade.php), [text message create:5–16](../../../amping-mamans/resources/views/pages/dashboard/templates/text-messages/create.blade.php))                                          |
| GORMS local CSS and Tailwind utilities | The CDN script appears before local stylesheet links in head; auth/error inline `<style>` follows local auth CSS. The v4 Vite CSS input is not referenced by inspected Blade layouts.                                                                                                                                                                                                                  | The local auth CSS may override equal-specificity CDN-generated declarations if the CDN injects styles in this order; actual injection position and style output are runtime questions. Utility class order in HTML alone does not determine the CSS rule order. ([personal layout:10–20](../../../htcgsc-gorms/resources/views/layouts/personal-pages.blade.php), [authentication layout:10–30](../../../htcgsc-gorms/resources/views/layouts/authentication-pages.blade.php), [app.css:1–28](../../../htcgsc-gorms/resources/css/app.css))                                                     |
| Duplicate/conflicting style sources    | No `@vite` reference or built manifest was found for either source application. No AMPING `@import` chain was found; GORMS's Vite CSS entry imports Tailwind once. AMPING's separate home/personal CSS variable declarations are consumed by different layouts. GORMS's two authored CSS variable palettes differ, but only `public/css/personal-pages.css` is directly linked in the personal layout. | No same-page double-load of local and CDN framework assets is established. Conflicting theme values are source-level alternatives unless a route emits additional styles. No computed cascade is claimed. ([AMPING layouts](../../../amping-mamans/resources/views/layouts/home.blade.php), [AMPING personal layout](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php), [GORMS personal CSS:12–21](../../../htcgsc-gorms/public/css/personal-pages.css), [GORMS app.css:1–13](../../../htcgsc-gorms/resources/css/app.css))                                               |

## Responsive Design Findings

| Component/layout             | Explicit responsive behavior                                                                                                                                                                                                                                                                                            | Attribution and caveat                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    |
| ---------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| AMPING public/auth shell     | At `max-width:992px`, `.content-wrapper` changes from row to column; logo/title and container spacing use `clamp()` fluid values.                                                                                                                                                                                       | Authored Vanilla CSS; no additional mobile-specific typography rule is defined in that stylesheet. ([home.css:93–139, 209–213](../../../amping-mamans/public/css/layouts/home.css))                                                                                                                                                                                                                                                                                                                                                       |
| AMPING authenticated sidebar | Sidebar width is 280px by default, 200px at `max-width:992px`, and 70px at `max-width:768px`; main content reserves matching left margin. At 768px, nav content centers around icons and header switches to a column. Sidebar remains fixed rather than becoming an off-canvas drawer.                                  | Authored CSS breakpoints and explicit behavior. ([personal CSS:135–198, 689–768](../../../amping-mamans/public/css/layouts/personal-pages.css))                                                                                                                                                                                                                                                                                                                                                                                           |
| AMPING dashboard grids       | Three-column dashboard becomes one column at 1200px; budget four-column cards become two at 992px and one at 576px; two-column panels become one at 992px; stats grid becomes one at 576px. At widths ≤992px, both 992px and later 1200px blocks apply, so the later rule can still set the three-column section's gap. | Authored breakpoints; `max-width` queries overlap and are subject to CSS source order. ([dashboard.css:417–508](../../../amping-mamans/public/css/layouts/dashboard.css))                                                                                                                                                                                                                                                                                                                                                                 |
| AMPING alerts/tables/forms   | Alert container becomes inset 12px at ≤576px. Tariff tables use Bootstrap `.table-responsive`; Bootstrap grid columns such as `.col-md-*` provide framework breakpoints.                                                                                                                                                | Alert breakpoint is custom; table/grid breakpoints are framework conventions, not personalized tokens. ([alert CSS:166–174](../../../amping-mamans/public/css/components/feedback/alert.css), [tariff view:140–185](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-view.blade.php), [sponsor form:12–73](../../../amping-mamans/resources/views/components/overlays/modals/sponsors.blade.php))                                                                                                                     |
| GORMS workspace/sidebar      | Workspace uses a fixed `h-screen`/`overflow-hidden` shell; sidebar width toggles between `w-72` and `w-20` through persisted Alpine state. This is a user-controlled collapse, not a viewport breakpoint transformation.                                                                                                | Utility classes and Alpine state are in template; exact computed widths depend on the Tailwind runtime. ([personal layout:2, 25–37](../../../htcgsc-gorms/resources/views/layouts/personal-pages.blade.php), [sidebar:1–29](../../../htcgsc-gorms/resources/views/components/organisms/layouts/sidebar.blade.php), [theme-init.js:1–16](../../../htcgsc-gorms/public/js/theme-init.js))                                                                                                                                                   |
| GORMS forms/dashboard        | Several forms use `grid-cols-1 md:grid-cols-*`; dashboard uses one column then three at `md`; reschedule content uses one/two columns at `md`. No project breakpoint override is present in `tailwind.config.js`.                                                                                                       | `md:`/`lg:` are framework variants. Their default breakpoints are not customized in source; exact runtime version is unpinned. ([auth form:3–19](../../../htcgsc-gorms/resources/views/components/molecules/forms/auth-form.blade.php), [dashboard:1–16](../../../htcgsc-gorms/resources/views/livewire/pages/dashboard.blade.php), [reschedule modal:34–40](../../../htcgsc-gorms/resources/views/components/molecules/modals/reschedule-appointment-modal.blade.php), [tailwind config:1–20](../../../htcgsc-gorms/tailwind.config.js)) |
| GORMS tables/modals          | Reschedule modal constrains width to `max-w-2xl`, height to `90vh`, and scrolls the body; reusable table markup itself has no horizontal-overflow wrapper.                                                                                                                                                              | A parent may provide overflow behavior, but none is established by the table partial alone. No mobile browser rendering was inspected. ([reschedule modal:21, 34–35](../../../htcgsc-gorms/resources/views/components/molecules/modals/reschedule-appointment-modal.blade.php), [table:1–14](../../../htcgsc-gorms/resources/views/components/organisms/tables/table.blade.php))                                                                                                                                                          |

## Accessibility and Interaction Findings

These are source observations, not an accessibility conformance report.

| Area                              | Static evidence                                                                                                                                                                                                                                                                                                                                                                                                                     | Assessment                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                  |
| --------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Semantic layout/forms             | Layouts use `main`, `nav`, `aside`, and native forms/inputs. AMPING sponsor controls pair labels with `for`/`id`; GORMS's sampled `auth-input` renders a label without a visible `for` or matching input `id`.                                                                                                                                                                                                                      | Semantic elements are present, but not every label association is demonstrated by the sampled component. ([AMPING personal layout:69–90, 196–220](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php), [sponsor modal:18–79](../../../amping-mamans/resources/views/components/overlays/modals/sponsors.blade.php), [GORMS auth input:4–37](../../../htcgsc-gorms/resources/views/components/atoms/inputs/auth-input.blade.php))                                                                                                                                                                                                                                                                                                                       |
| Alert/toast announcements         | AMPING feedback has `aria-live="polite"`, `aria-atomic="true"`, `role="alert"`, hidden decorative icons, and labelled close buttons. GORMS toast markup creates Alpine notes but has no observed live-region/alert role; its icon-only close button has no accessible name in the template.                                                                                                                                         | AMPING has explicit announcement semantics in this component. GORMS screen-reader announcement behavior is not established. ([alert Blade:4–18](../../../amping-mamans/resources/views/components/feedback/alert.blade.php), [toast:1–45](../../../htcgsc-gorms/resources/views/components/molecules/toast-notifications/template-tn.blade.php))                                                                                                                                                                                                                                                                                                                                                                                                                            |
| Modal semantics/focus             | Sampled AMPING custom modal roots and GORMS confirmation modal do not declare `role="dialog"`/`aria-modal`; no focus-trap directive or focus-return handling was found in the inspected modal templates. GORMS reschedule modal listens for Escape; AMPING close controls and GORMS icon-only close controls lack visible accessible names in sampled markup.                                                                       | Static source identifies gaps/omissions in these samples; it cannot establish all runtime keyboard behavior or behavior supplied by other scripts/frameworks. ([sponsor modal:3–14](../../../amping-mamans/resources/views/components/overlays/modals/sponsors.blade.php), [confirmation modal:1–11](../../../htcgsc-gorms/resources/views/components/molecules/modals/confirmation-modal.blade.php), [reschedule modal:10–31](../../../htcgsc-gorms/resources/views/components/molecules/modals/reschedule-appointment-modal.blade.php))                                                                                                                                                                                                                                   |
| Focus and keyboard states         | AMPING modal inputs declare a blue focus shadow; authenticated nav declares `:focus-within`; application-list action buttons declare `:focus-visible`. GORMS fields declare emerald/blue focus-border states, but some password visibility buttons use `focus:outline-none` without a visible replacement in the same class list.                                                                                                   | Focus styling exists but is inconsistent. The linked Bootstrap CDN may also provide framework focus-visible defaults; only custom page evidence is cited here. Keyboard traversal and visible focus in actual browsers were not tested. ([modal CSS:131–136](../../../amping-mamans/public/css/components/overlays/modals.css), [personal CSS:684–687](../../../amping-mamans/public/css/layouts/personal-pages.css), [application-list CSS:132–135](../../../amping-mamans/public/css/pages/dashboard/landing/application-list.css), [auth input:34–40](../../../htcgsc-gorms/resources/views/components/atoms/inputs/auth-input.blade.php))                                                                                                                               |
| Validation descriptions/read-only | AMPING associates labels and fields in sampled sponsor controls; page validation often uses hidden error spans and `.is-invalid`, but no `aria-describedby` association was found in the inspected form samples. GORMS validation text is rendered adjacent to the field, but sampled `auth-input`/error markup has no `aria-describedby`; read-only Google Form fields use `readonly`, cursor styling, and focus-border utilities. | AMPING has explicit readonly styles for tariff/profile calculations; GORMS readonly presentation is component-specific. Neither sample establishes a consistent accessible description contract. ([sponsor modal:18–79](../../../amping-mamans/resources/views/components/overlays/modals/sponsors.blade.php), [tariff readonly CSS:8–22, 210–218](../../../amping-mamans/public/css/pages/dashboard/landing/tariff-list-view.css), [auth input:4–37](../../../htcgsc-gorms/resources/views/components/atoms/inputs/auth-input.blade.php), [validation error:1–5](../../../htcgsc-gorms/resources/views/components/atoms/feedback/validation-error.blade.php), [Google form:65–66](../../../htcgsc-gorms/resources/views/components/molecules/forms/google-form.blade.php)) |
| Disabled/loading/selected         | GORMS appointment slots and submit action bind real disabled states; utility classes add opacity/cursor changes. Livewire loading text appears while date availability updates. AMPING pages use Bootstrap `.disabled`, `.is-invalid`, `.active`, and JavaScript display toggles.                                                                                                                                                   | State styling is visibly authored in markup/classes, but actual state timing is runtime behavior. ([reschedule modal:39–45, 60–80](../../../htcgsc-gorms/resources/views/components/molecules/modals/reschedule-appointment-modal.blade.php), [tariff JS:54–64, 86–90](../../../amping-mamans/public/js/pages/tariff-list/tariff-list-view.js))                                                                                                                                                                                                                                                                                                                                                                                                                             |
| Reduced motion                    | No project-authored `prefers-reduced-motion` override was found in the inspected component/layout CSS. The unlinked local Bootstrap and Font Awesome CSS assets contain framework/library reduced-motion rules; their presence does not prove those local files are served.                                                                                                                                                         | No GORMS project-authored `prefers-reduced-motion` or `motion-reduce` rule was found in inspected custom CSS/templates. Browser/runtime behavior remains unverified. ([AMPING alert CSS:21–29](../../../amping-mamans/public/css/components/feedback/alert.css), [AMPING Bootstrap asset](../../../amping-mamans/public/css/bootstrap.min.css), [GORMS spinner:1–5](../../../htcgsc-gorms/resources/views/components/atoms/utility/spinner.blade.php))                                                                                                                                                                                                                                                                                                                      |
| Representative contrast           | For literal AMPING alert pairs, calculated foreground/background ratios are success `5.86:1`, info `5.25:1`, warning `5.93:1`, danger `7.86:1`; authored light body `#333` on `#f5f7f9` is `11.77:1`. These calculations use the declared solid colors only.                                                                                                                                                                        | These selected static pairs exceed 4.5:1 mathematically, but this is not a WCAG audit: framework-generated styles, opacity, focus indicators, images, all other component states, browser rendering, and actual text sizing were not evaluated. ([alert CSS:94–162](../../../amping-mamans/public/css/components/feedback/alert.css), [personal CSS:5–9](../../../amping-mamans/public/css/layouts/personal-pages.css))                                                                                                                                                                                                                                                                                                                                                     |

No WCAG conformance, keyboard-operability, focus-management, or
screen-reader-support claim is made from these static checks.

## Typography, Icons, and Asset Findings

- **External fonts:** GORMS personal/auth layouts reference Google Fonts Inter;
  a report component also references Inter. AMPING CSS declares Roboto for
  body text and uses Gothic system fallbacks for its home title, but its
  inspected layouts do not request Roboto. No local WOFF/TTF/OTF files were
  found in the checked public/resource paths. Font availability and fallback
  selection remain network/system dependent. ([AMPING home CSS:79, 132–139](../../../amping-mamans/public/css/layouts/home.css),
  [GORMS personal layout:18](../../../htcgsc-gorms/resources/views/layouts/personal-pages.blade.php),
  [GORMS auth layout:17](../../../htcgsc-gorms/resources/views/layouts/authentication-pages.blade.php),
  [GORMS report base:7](../../../htcgsc-gorms/resources/views/components/reports/base.blade.php))
- **Font Awesome:** AMPING layouts link Font Awesome 6.7.2; its local npm
  package locks to 7.0.1, but no layout links local `all.min.css`. GORMS uses
  6.5.1 on personal pages and 7.0.0 on authentication/error layouts, while
  its local npm package locks to 7.2.0. These versions are layout-specific;
  no evidence shows multiple versions on one rendered page. External icon
  font availability is unverified. ([AMPING layouts:57–61](../../../amping-mamans/resources/views/layouts/home.blade.php),
  [AMPING package lock:461–466](../../../amping-mamans/package-lock.json),
  [GORMS package lock:486–491](../../../htcgsc-gorms/package-lock.json),
  [GORMS personal layout:15–18](../../../htcgsc-gorms/resources/views/layouts/personal-pages.blade.php),
  [GORMS auth layout](../../../htcgsc-gorms/resources/views/layouts/authentication-pages.blade.php),
  [GORMS error layout](../../../htcgsc-gorms/resources/views/errors/errors.blade.php))
- **Icon implementation:** both projects use Font Awesome classes in Blade;
  AMPING custom modal close controls also use inline SVG. GORMS's line chart
  uses inline SVG strokes/points. No other icon package was confirmed as a
  rendered stylesheet source. ([sponsor modal:7–11](../../../amping-mamans/resources/views/components/overlays/modals/sponsors.blade.php),
  [GORMS dashboard chart:1–31](../../../htcgsc-gorms/resources/views/components/molecules/data-display/line-chart.blade.php))
- **Images:** referenced backgrounds/logos are local PNG assets. AMPING
  preloads its office image and uses cover positioning; GORMS preloads the
  campus image for auth, uses `background-size:cover`, and uses `object-fit`
  for avatars/logos. Actual image delivery and crop at each viewport were not
  browser-tested. ([AMPING home layout:54–55, 64](../../../amping-mamans/resources/views/layouts/home.blade.php),
  [home CSS:5–13](../../../amping-mamans/public/css/layouts/home.css),
  [GORMS auth layout:13–15, 21–28](../../../htcgsc-gorms/resources/views/layouts/authentication-pages.blade.php),
  [user avatar:1–8](../../../htcgsc-gorms/resources/views/components/atoms/images/user-avatar.blade.php))

## JavaScript-Generated UI Findings

| Project/behavior                   | Generated or changed UI                                                                                                                                                                                                                 | Styling/state source and limitation                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    |
| ---------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| AMPING alerts                      | Blade renders semantic alert variants; JavaScript adds `.show`, later `.slide-out`, removes after transition, and schedules dismissal after about five seconds with per-item stagger.                                                   | Custom `alert.css`, Bootstrap `.alert` classes, and `aria-live` markup combine. Styles are referenced from the alert partial; appearance/timing was not run. ([alert Blade:1–18](../../../amping-mamans/resources/views/components/feedback/alert.blade.php), [alert JS:1–34](../../../amping-mamans/public/js/components/feedback/alert.js), [alert CSS:1–29](../../../amping-mamans/public/css/components/feedback/alert.css))                                                                                                                                       |
| AMPING dropdowns/tabs/tariff rows  | Date items are inserted with `.dropdown-item` and selected `.active`; tariff editing scripts create `.nav-item`, `.nav-link`, `.tab-pane`, row and form markup with Bootstrap classes, plus inline display changes.                     | Styling depends on referenced Bootstrap CSS/JS plus page custom CSS. Dynamic markup alone does not prove a plugin initialized or final computed appearance. ([date JS:13–124](../../../amping-mamans/public/js/components/utility/date.js), [tariff view JS:14–18, 415–458](../../../amping-mamans/public/js/pages/tariff-list/tariff-list-view.js), [edit-services JS:195–285](../../../amping-mamans/public/js/pages/tariff-list/tariff-list-edit-services.js))                                                                                                      |
| AMPING custom management dialogs   | Affiliate-partner scripts create overlay containers using `.modal-overlay`, inject HTML, apply inline `display`, and initialize dropdown/event state; other static modal fragments load component-specific CSS/JS.                      | Custom Vanilla CSS overlays with Bootstrap buttons/dropdowns. Sample modal markup lacks dialog role/focus hooks noted above. ([affiliate JS:31–100, 220–225, 446–481](../../../amping-mamans/public/js/components/overlays/modals/affiliate-partners.js), [overlay CSS:1–31](../../../amping-mamans/public/css/components/overlays/modals.css))                                                                                                                                                                                                                        |
| AMPING SMS preview                 | Script writes preview HTML dynamically, toggles `.active`, `.is-invalid`, success and placeholder classes, and updates a character count/undo states.                                                                                   | Page CSS plus Bootstrap cards/forms; dynamic preview's full rendered behavior was not verified. ([SMS JS:214–259, 273–300, 356–368](../../../amping-mamans/public/js/pages/dashboard/templates/text-messages.js), [SMS Blade:30–35, 125–147](../../../amping-mamans/resources/views/pages/dashboard/templates/text-messages/create.blade.php), [SMS CSS:1–120](../../../amping-mamans/public/css/pages/dashboard/templates/text-messages.css))                                                                                                                         |
| GORMS theme/sidebar initialization | `theme-init.js` reads persisted dark/sidebar values, sets `.dark` before page content, and inserts a style element for `[x-cloak]` and a temporary `.sidebar-lock` width/transition. Alpine state later controls the sidebar and theme. | This is deliberate anti-flash/initial state behavior; it does not prove Tailwind styles are available before first paint. ([theme-init.js:1–16](../../../htcgsc-gorms/public/js/theme-init.js), [personal layout:2, 10–11](../../../htcgsc-gorms/resources/views/layouts/personal-pages.blade.php), [sidebar:1–14](../../../htcgsc-gorms/resources/views/components/organisms/layouts/sidebar.blade.php))                                                                                                                                                              |
| GORMS toast/loading                | Alpine `x-for` renders each notification with conditional semantic classes, a 5-second timeout and inline progress-width updates. Livewire loading markup and spinner use utility classes/animations.                                   | `dark` utility variants inherit the root class if the runtime styles are active; CDN generated utilities and actual theme/transition behavior were not browser-verified. The toast wrapper has no observed live-region role. ([toast:1–45](../../../htcgsc-gorms/resources/views/components/molecules/toast-notifications/template-tn.blade.php), [loading screen](../../../htcgsc-gorms/resources/views/components/molecules/loading-screens/template-ls.blade.php), [spinner:1–5](../../../htcgsc-gorms/resources/views/components/atoms/utility/spinner.blade.php)) |

## Runtime Verification Results

Neither reference application was launched or reconfigured, and no
browser-computed style was collected for them. The third pass found the
target application already running and inspected selected public pages; its
limited browser observations and scope are documented in
[Third-Pass Audit: Implementation Readiness](#third-pass-audit-implementation-readiness).
Reference-project runtime loading, computed styles, and assistive-technology
behavior remain unverified.

## Expanded Cross-Project Styling Analysis

| Conclusion                                                                                                                                                                                                                                                 | Evidence type                                                                                                                                                                                                                                                                                                                                                     | Confidence                                                                                              |
| ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------- |
| Rounded surfaces, layered borders/shadows, semantic success/warning/error colors, and short transitions recur.                                                                                                                                             | Static custom CSS in AMPING and repeated component classes/utilities in GORMS; see token inventory and Tables 1–3. ([AMPING cards/alerts](../../../amping-mamans/public/css/layouts/dashboard.css), [GORMS cards/toasts](../../../htcgsc-gorms/resources/views/components/molecules/toast-notifications/template-tn.blade.php))                                   | High for recurrence; medium for a personal preference because some GORMS values are framework defaults. |
| Both projects use neutral page/surface bases and support light/dark presentation, but their dark palettes and state mechanisms differ.                                                                                                                     | Static CSS tokens and theme-toggle/init code. ([AMPING themes](../../../amping-mamans/public/css/layouts/personal-pages.css), [GORMS theme CSS](../../../htcgsc-gorms/public/css/personal-pages.css), [theme initializer](../../../htcgsc-gorms/public/js/theme-init.js))                                                                                         | High for implementation; medium for transferable design intent.                                         |
| Blue-family actions recur, but GORMS's green sidebar and AMPING's blue/navy navigation are distinct brand choices.                                                                                                                                         | Authored AMPING variables and GORMS literal `#006134`; utility blues/emeralds separately attributed to Tailwind. ([AMPING tokens](../../../amping-mamans/public/css/layouts/personal-pages.css), [GORMS sidebar:1–14](../../../htcgsc-gorms/resources/views/components/organisms/layouts/sidebar.blade.php))                                                      | High for observed values; medium for personal design preference.                                        |
| Component patterns are not fully consistent: AMPING has multiple versions of theme colors, radii, modal/button rules, and style inclusion; GORMS mixes CDN Tailwind, utility classes, local Vanilla CSS, and a configured-but-unreferenced Vite CSS entry. | Static source comparison; no browser cascade. ([AMPING home CSS](../../../amping-mamans/public/css/layouts/home.css), [AMPING personal CSS](../../../amping-mamans/public/css/layouts/personal-pages.css), [GORMS layout](../../../htcgsc-gorms/resources/views/layouts/personal-pages.blade.php), [GORMS Vite CSS](../../../htcgsc-gorms/resources/css/app.css)) | High for source inconsistency; low for claims about the visual result.                                  |
| Good reusable candidates are semantic color roles, explicit theme tokens, responsive content grids, labeled form fields with validation, compact table states, and scoped overlay/toast layers.                                                            | Repeated component implementations and static customizations across both projects.                                                                                                                                                                                                                                                                                | Medium: they are repeated useful patterns, not necessarily required for a novel-writing product.        |
| Keep exact brand palettes, font choices, fixed sidebar widths, alert/toast placement, and framework-specific utilities project-specific unless product decisions and runtime checks support adoption.                                                      | Cross-project differences plus unverified CDN/build output.                                                                                                                                                                                                                                                                                                       | High as a caution; recommendations remain nonbinding.                                                   |

## Preliminary Design-System Extraction

The existing recommendation categories above remain nonbinding. This second
pass sharpens the evidence basis:

- **Preserve:** semantic action/feedback roles, explicit theme-aware surfaces,
  compact responsive grids, and rounded components with restrained elevation
  are supported across both source projects. Evidence is static; transferring
  them is a medium-confidence design choice, not a mandate.
- **Adapt:** consolidate the multiple blues/greens, input focus treatments,
  radii, shadows, and z-index values into chosen project-owned roles only
  after reviewing `novel-book-maker`'s current UI. Potential token candidates
  are exact values in the inventory, not values to copy wholesale.
- **Framework-specific:** do not adopt Bootstrap defaults or Tailwind palette
  utilities as personal tokens. Do not equate Tailwind 4 package presence with
  the unversioned CDN runtime or assume GORMS's `tailwind.config.js` affects
  the v4 Vite build.
- **Unverified:** browser-computed cascade, exact CDN Tailwind version/config
  effect, CDN font/icon delivery, accessible focus and modal behavior, reduced
  motion, and actual mobile table overflow need runtime or further source
  evidence before adoption.
- **Potential component conventions:** document primary/secondary/destructive
  buttons; pair labels and validation with fields; provide visible keyboard
  focus and real disabled/loading states; use responsive table wrappers;
  provide dialog names/focus management; and expose transient notifications
  to assistive technology. These are audit-derived design recommendations,
  not claims that either legacy implementation satisfies them.

## Limitations and unverified findings

- Neither reference application was run; their rendered appearance,
  browser-specific computed styles, external CDN availability/version, and
  actual network font delivery remain unverified. The target application's
  sampled public pages were browser-inspected in the third pass, but those
  observations do not cover every route or authenticated state.
- Bootstrap's loaded CDN version (5.3.7) and the locked npm package (5.3.8)
  differ. The exact visual defaults therefore depend on runtime network
  loading; only authored declarations and markup classes are treated as
  directly observed.
- GORMS has a Tailwind 4 package/Vite configuration, but the inspected
  layouts use an unversioned CDN script and no Blade `@vite` reference was
  found. Which Tailwind runtime styles production pages was not verified.
- Inline styles and page-specific CSS exist in addition to shared component
  styles. The inventory consolidates repeated variants and cites representative
  sources; it is not a computed-style export for every route/data state.
- No dependencies were installed, no setup/application/database commands
  were run, and no Git commands were used. Both source projects remained
  read-only throughout this audit.

## Third-Pass Audit: Implementation Readiness

This pass adds browser evidence for the target project only. Findings from
`amping-mamans` and `htcgsc-gorms` remain static-source findings unless
otherwise noted in the earlier sections.

### Runtime scope and reference-project availability

**Finding:** The target application was already available locally; neither
reference application had an identified running web process.

- **Evidence and source:** The existing PHP listener on port 8000 served
  `novel-book-maker`; its Vite development server was already listening on
  port 5173. The other inspected listeners were unrelated (phpMyAdmin on
  8080 and system services). No reference-project server was launched.
- **Verification method:** Read-only listener/process inspection and HTTP GET
  checks, followed by browser inspection of target routes `/`, `/login`, and
  `/register`. No form was submitted or authenticated account created.
- **Confidence:** High for the processes and routes observed at inspection
  time; this does not establish that the reference applications cannot be
  run in another environment.
- **Relevance to novel-book-maker:** Target runtime behavior can now inform
  implementation readiness; visual behavior of either comparison project
  still cannot be compared in a browser.
- **Recommended action:** Retain the reference findings as static evidence.
  Use browser comparison only if those applications are later made available
  without setup or configuration changes.

### Target stylesheet pipeline and runtime cascade

**Finding:** The target's configured Tailwind/Vite pipeline is active in the
observed development session, unlike the unverified Vite paths documented
for the reference projects.

- **Evidence and source:** The browser loaded
  `http://[::1]:5173/resources/css/app.css`; `document.styleSheets` showed
  that Vite stylesheet, inline styles, and the Laravel Debugbar stylesheet
  in that order. The target layouts reference both `resources/css/app.css`
  and `resources/js/app.js`; the stylesheet imports Tailwind CSS, Font
  Awesome, and Google Fonts. The lockfile resolves Tailwind and its Vite
  plugin to 4.3.5. ([app layout:10–24](../../resources/views/layouts/app.blade.php),
  [guest layout:11–25](../../resources/views/layouts/guest.blade.php),
  [app.css:1–13](../../resources/css/app.css),
  [vite.config.js:5–14](../../vite.config.js),
  [package-lock.json:1102–1105, 3101–3104](../../package-lock.json))
- **Verification method:** Browser inspection of loaded stylesheet links and
  `document.styleSheets`, plus static inspection of the Vite entry and lock.
  No CSS asset was built or modified for this audit.
- **Confidence:** High for this development session; production asset
  ordering and production-only styles were not tested.
- **Relevance to novel-book-maker:** The current Tailwind v4 pipeline and
  existing component layer are the appropriate integration point; importing
  reference-project framework CSS would create unnecessary cascade risk.
- **Recommended action:** Keep future styling within the existing Vite/Tailwind
  entry and scoped component patterns. Recheck stylesheet ordering in the
  production build before adopting any new global rules.

### Computed typography, themes, and surfaces

**Finding:** The sampled target pages rendered the declared interface fonts
and distinct light/dark page surfaces.

- **Evidence and source:** Computed body text used
  `Inter, "Segoe UI", sans-serif`; the landing-page hero used
  `"Bodoni Moda", Georgia, serif`. Browser FontFace records included loaded
  Inter and Bodoni Moda faces, and no failed font/resource requests were
  recorded in the sample. In the dark state, the landing body background was
  `rgb(18, 21, 24)` and auth pages were `rgb(15, 23, 34)`; the light-state
  computed backgrounds were `rgb(246, 243, 238)` and `rgb(244, 239, 230)`,
  respectively. ([app.css:1–13, 20–65, 83–89](../../resources/css/app.css),
  [guest layout:28–30](../../resources/views/layouts/guest.blade.php))
- **Verification method:** Browser computed-style and FontFace inspection
  on `/`, `/login`, and `/register`. Light values were sampled by temporarily
  removing the root `.dark` class in the browser, not by using the theme
  control; the previously observed dark theme cookie was restored afterward.
- **Confidence:** High for the sampled pages and browser session; this does
  not verify every font weight, route, or external network condition.
- **Relevance to novel-book-maker:** These are currently rendered target
  choices, not values inferred from the two legacy projects. The separate
  guest/auth background values are a potential consolidation decision.
- **Recommended action:** Preserve the existing semantic tokens as the
  baseline. Consider normalizing the guest/auth page backgrounds only as a
  deliberate product decision after reviewing those surfaces together.

### Responsive landing and authentication pages

**Finding:** No horizontal overflow was observed on the sampled routes at the
five requested nominal viewport sizes; the public landing page remains
vertically scrollable, while the login and registration forms contract on
mobile.

- **Evidence and source:** Fifteen route/viewport combinations were inspected
  (`/`, `/login`, `/register` at 1440×900, 1280×800, 1024×768, 768×1024, and
  390×844). The browser reported the requested dimensions except for
  1024×768 (measured 1025×768) and 768×1024 (measured 768×1025), due to its
  0.9 device scale and integer viewport rounding. Root `scrollWidth` did not
  exceed `innerWidth` in any sample. At 390×844, login and registration
  forms measured 316px wide; at desktop widths they measured 462px. The
  registration form measured 387px high and login 251px high at the
  sampled mobile width. The landing hero heading wrapped from 603×240px at
  1440/1280 widths to 341×160px at 390px. The landing page had expected
  vertical overflow (document height 2139px at 390×844). ([login page](../../resources/views/pages/login.blade.php),
  [register page](../../resources/views/pages/register.blade.php),
  [app.css:115–137, 501–510](../../resources/css/app.css))
- **Verification method:** Playwright viewport sizing and in-browser
  measurements of `innerWidth`, document dimensions, and element
  `getBoundingClientRect()` values. The actual measured dimensions above are
  reported rather than treating the two one-pixel deviations as exact.
- **Confidence:** High for these three public routes and sampled viewport
  sizes; no dashboard, editor, table, or authenticated modal was rendered.
- **Relevance to novel-book-maker:** Existing public authentication
  components have measured mobile widths and no observed horizontal
  overflow. This does not establish responsive readiness for the main writing
  workspace.
- **Recommended action:** Before changing responsive tokens, test the
  authenticated shell, editor, tables, and modal layouts at the same
  viewport set in an authorized test account.

### Form labels, keyboard navigation, and focus visibility

**Finding:** Sampled login/registration fields had associated labels and
accessible names; keyboard navigation reached their controls, but one
icon-only password control lacked a visible focus treatment in the observed
state.

- **Evidence and source:** Browser inspection matched each app form label's
  `for` to its input `id`; the registration page exposed Full name, Email
  address, Password, and Confirm password. Theme and password-visibility
  buttons exposed state-dependent accessible names and `aria-pressed`.
  Tab moved through fields, password toggles, submit action, and navigation
  links. The input's focus ring was visible, as were the theme and submit
  button outlines. The password visibility button was `:focus-visible`, but
  its computed outline was `none` and it had no box shadow. Its class
  explicitly includes `focus:outline-none`. ([input group:18–36](../../resources/views/components/molecules/input-group.blade.php),
  [theme toggle:19–35](../../resources/views/components/atoms/theme-toggle.blade.php),
  [login page](../../resources/views/pages/login.blade.php),
  [register page](../../resources/views/pages/register.blade.php))
- **Verification method:** Accessibility snapshots, label/id comparison,
  sequential Tab navigation, `:focus-visible`, and computed outline/shadow
  inspection. The login/register pages have no dialog, so modal focus
  trapping was not exercised.
- **Confidence:** High for the observed controls and focus styling; keyboard
  results are browser-specific and do not replace assistive-technology
  testing.
- **Relevance to novel-book-maker:** The existing labels and input ring are
  reusable strengths. The password toggle is a concrete keyboard-focus
  exception to address if that component is being styled.
- **Recommended action:** Add or verify an explicit `focus-visible` indicator
  on the password visibility button before treating the form's keyboard
  focus styling as consistent. Re-test focus order after any markup changes.

### Reduced motion and notification semantics

**Finding:** The target honors reduced-motion preferences in the sampled
browser; notification semantics are present in markup, but announcement
behavior was not verified with assistive technology.

- **Evidence and source:** With `prefers-reduced-motion: reduce` emulated,
  the sampled theme-toggle transition and body animation durations computed
  to `1e-05s`, consistent with the CSS `0.01ms` override. The toast
  component declares a Notifications region, a polite `status` live region,
  and an assertive `alert` live region for errors. No toast was triggered
  during this pass. ([app.css:68–76, 202–219](../../resources/css/app.css),
  [toast component](../../resources/views/components/atoms/toast.blade.php))
- **Verification method:** Browser media emulation plus computed duration
  inspection; source/DOM inspection for live-region roles and labels.
- **Confidence:** High for the computed reduced-motion rule and declared
  markup; low for actual announcement timing or screen-reader behavior.
- **Relevance to novel-book-maker:** Reduced-motion and semantic notification
  behavior are existing conventions worth retaining rather than copying
  from the reference projects.
- **Recommended action:** Keep reduced-motion behavior in future animation
  work and test actual toast announcements with a screen reader before
  claiming accessible notification behavior.

### Development instrumentation and unverified accessibility

**Finding:** The development Debugbar contributed a late stylesheet and
zero-sized controls to the inspected DOM; complete accessibility and
authenticated interaction coverage remains unavailable.

- **Evidence and source:** The browser recorded the Debugbar CSS after the
  app stylesheet and injected controls with zero-sized bounds. No console
  errors or failed requests were recorded during the three-route sample.
  The app layout statically defines a mobile navigation dialog with
  `role="dialog"`, `aria-modal`, `aria-labelledby`, Escape handling, and an
  Alpine focus-trap directive, but that authenticated drawer was not opened.
  ([app layout:71–94](../../resources/views/layouts/app.blade.php))
- **Verification method:** Browser stylesheet/DOM inspection and console
  error/request-failure capture; static source inspection for the gated
  navigation drawer.
- **Confidence:** High for the current development session; Debugbar is not
  evidence of production styling. No browser contrast ratio was calculated
  for the target, and no full keyboard, modal, or screen-reader audit was
  performed.
- **Relevance to novel-book-maker:** Development instrumentation can distort
  style and focus observations; authenticated navigation and modal behavior
  still need real runtime review.
- **Recommended action:** Repeat visual and keyboard checks in the intended
  production-like environment without Debugbar, and evaluate contrast on
  final composited surfaces and interaction states. Do not infer WCAG
  conformance from these findings.

### Third-pass design-system and implementation-readiness assessment

**Finding:** The target already has a more coherent implementation base than
either reference project's mixed or uncertain runtime styling paths.

- **Evidence and source:** The target owns light/dark semantic variables,
  `@theme` font tokens, surface components, shared field styles, focus
  treatment, and reduced-motion rules in one Vite-loaded Tailwind 4 entry.
  AMPING's Bootstrap/custom CSS and GORMS's CDN/local Tailwind split remain
  useful pattern evidence, not drop-in dependencies. ([app.css:1–76, 115–137, 501–592](../../resources/css/app.css),
  [AMPING personal layout](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php),
  [GORMS personal layout](../../../htcgsc-gorms/resources/views/layouts/personal-pages.blade.php),
  [Styling Architecture and Loading Verification](#styling-architecture-and-loading-verification))
- **Verification method:** Cross-reference of existing static audit findings
  with target source and the sampled target runtime.
- **Confidence:** High that these patterns exist in source and the observed
  Vite session; medium for their suitability across uninspected routes.
- **Relevance to novel-book-maker:** Existing target tokens and component
  primitives should remain the source of truth when adding styling.
- **Recommended action:** Use semantic color roles, the current light/dark
  token pairs, shared surface and form patterns, explicit focus states, and
  reduced-motion behavior as implementation inputs. Adapt legacy ideas
  rather than importing Bootstrap or a separate Tailwind runtime.

#### Implementation readiness

1. **Can inform implementation now:** preserve the target's semantic theme
   tokens, Vite/Tailwind 4 pipeline, shared surface and field patterns, and
   reduced-motion handling. The sampled public pages show the font stack and
   responsive auth widths in a live development session.
2. **Requires further verification:** inspect authenticated dashboard and
   writing workspace at the five viewports; test table overflow, mobile
   navigation, dialogs, validation/error states, disabled/loading states,
   toast announcements, and contrast in both themes. These routes were not
   visited because no authenticated test account was available.
3. **Potential conflicts and risks:** adding legacy Bootstrap CSS or GORMS's
   unversioned Tailwind CDN would duplicate or bypass the target's loaded
   Tailwind Vite entry. Global selectors can also collide with the target's
   semantic component classes; development Debugbar CSS is an additional
   source-order variable.
4. **Defer:** adopting either legacy palette verbatim, choosing one of their
   fixed sidebar widths, adding decorative gradients/shadows globally, or
   making accessibility claims from source alone. Those choices require
   product review and authenticated browser verification.
