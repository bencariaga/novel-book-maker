# Comparative UI Styling Audit

## Objective and scope

This audit records the visible UI styling authored in `amping-mamans` and
`htcgsc-gorms` as a reference for future design decisions in
`novel-book-maker`. It is an evidence-based source review, not a redesign.
Neither source application was run, changed, or repaired.

The audit covers Vanilla CSS (including inline CSS), Bootstrap, and Tailwind
CSS in the two named projects. It inventories 42 distinct component families;
same-purpose variants are grouped where their treatment is materially alike,
and visibly different variants are called out separately. Generated or
duplicated framework assets and empty/unreferenced component stubs are not
counted as independent implementations.

## Project and technology overview

- **amping-mamans:** Laravel 12.36.1 and Livewire 3.6.4 in the lockfile;
  Bootstrap 5.3.8 is declared/locked, while the rendered layouts load Bootstrap
  5.3.7 from jsDelivr. The Blade views use Bootstrap classes together with
  hand-authored CSS under `public/css/`. Reusable Blade fragments are under
  `resources/views/components/`; Livewire views and page views sit alongside
  them. The layouts load Font Awesome from a CDN; the local Bootstrap and Font
  Awesome CSS files are not the stylesheet links used by these layouts. The
  Vite entry is JavaScript-only.
  ([composer.lock](../../../amping-mamans/composer.lock),
  [package-lock.json](../../../amping-mamans/package-lock.json),
  [home layout:57–92](../../../amping-mamans/resources/views/layouts/home.blade.php),
  [personal layout:60–230](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php),
  [Vite config](../../../amping-mamans/vite.config.js))
- **htcgsc-gorms:** Laravel 13.0.0 and Livewire 3.8.0 in the lockfile; Tailwind
  CSS and `@tailwindcss/vite` resolve to 4.3.0. Rendered layouts load an
  unversioned `https://cdn.tailwindcss.com` script and then a separate
  `public/js/tailwind-config.js`. Reusable Blade components follow
  `resources/views/components/{atoms,molecules,organisms,...}`, with full-page
  Livewire views under `resources/views/livewire/`; custom page CSS is under
  `public/css/`. `vite.config.js` declares
  `resources/css/app.css`, but no `@vite` directive was found in the inspected
  Blade views. Therefore, the observed UI utilities are attributed to the
  included CDN runtime; the compiled CSS entry's runtime use is unverified.
  The CDN runtime version cannot be inferred from the package lockfile.
  Inter and Font Awesome are linked in the page layouts.
  ([composer.lock](../../../htcgsc-gorms/composer.lock),
  [package-lock.json](../../../htcgsc-gorms/package-lock.json),
  [personal layout:11–20](../../../htcgsc-gorms/resources/views/layouts/personal-pages.blade.php),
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

| GUI Component | amping-mamans | htcgsc-gorms |
|---|---|---|
| Global theme and body | `:root` / `[data-theme="dark"]` tokens; light `#f5f7f9`, text `#333`, primary `#0000bb`; dark `#222`/white and blue `#4a76d0`; body Roboto. [personal-pages.css:5–77](../../../amping-mamans/public/css/layouts/personal-pages.css) | Custom `personal-pages.css` sets Inter and RGB theme variables (light `255 255 255` / `249 250 251` / `17 24 39`; dark `17 24 39` / `31 41 55` / `243 244 246`). The Tailwind `resources/css/app.css` repeats a different palette but is not linked by inspected Blade views. [personal-pages.css:12–25](../../../htcgsc-gorms/public/css/personal-pages.css), [app.css:9–28](../../../htcgsc-gorms/resources/css/app.css) |
| Page background and auth surface | Full-screen cover image, translucent/glass-like panel, `max-width:1200px`, `15px` radius, `0 10px 30px` shadow, 5px backdrop blur; responsive flex column at 992px. [home.css:5–120, 209–213](../../../amping-mamans/public/css/layouts/home.css) | Authentication body has inline fixed cover image and dark gradient overlay; `.auth-card` white, `1rem` radius, `28px` padding, full width, `0 25px 50px -12px rgba(0,0,0,.5)` shadow. [authentication layout:19–27](../../../htcgsc-gorms/resources/views/layouts/authentication-pages.blade.php), [authentication-pages.css:9–15](../../../htcgsc-gorms/public/css/authentication-pages.css) |
| Auth typography and gradient text | Roboto is declared for the page; display title separately declares `MS UI Gothic`, `MS Gothic`, `Yu Gothic`; no matching Roboto font download was found in the page layout. [home.css:79, 132–139](../../../amping-mamans/public/css/layouts/home.css) | Inter is explicitly loaded; `.gradient-text` uses left-to-right `#6a11cb` → `#2575fc` with transparent clipped text. [authentication-pages.css:5–6, 34–40](../../../htcgsc-gorms/public/css/authentication-pages.css), [authentication layout:17](../../../htcgsc-gorms/resources/views/layouts/authentication-pages.blade.php) |
| Primary/destructive buttons | Home `.btn-primary`/`.btn-outline-primary` override: primary token background, white 1.5rem bold text, 0.5px letter spacing; hover blue, translateY(-3px), shadow. Custom modal `.btn` variants provide blue, gray, red, green. [home.css:171–198](../../../amping-mamans/public/css/layouts/home.css), [modals.css:145–212](../../../amping-mamans/public/css/components/overlays/modals.css) | `.btn-primary-gradient` purple-blue; `.btn-danger-gradient` red; both white, bold 600, `.75rem` radius, 300ms transition. Hover raises 2px and adds shadow. [authentication-pages.css:17–31, 41–45](../../../htcgsc-gorms/public/css/authentication-pages.css) |
| Theme-toggle buttons | Home: 50px circle, primary fill, 3px/10px shadow, 300ms; hover scale 1.1 + rotate 15°. Personal-page variant: 50px circle, blue gradient and larger hover shadow/scale. [home toggle CSS:1–26](../../../amping-mamans/public/css/components/buttons/theme-toggler/theme-toggler-home.css), [personal toggle CSS:1–27](../../../amping-mamans/public/css/components/buttons/theme-toggler/theme-toggler-personal-pages.css) | N/A — theme control is styled with Tailwind utilities in its component. |
| Auth form placeholders | N/A — the inspected authentication form styling uses Bootstrap and page CSS, but no matching authored placeholder rule was found. | Global `input`/`textarea::placeholder` override sets black at `0.6` opacity with `!important`; this is a narrow override, not the form's full control styling. [authentication-pages.css:47–50](../../../htcgsc-gorms/public/css/authentication-pages.css) |
| General form controls | `.form-control` custom background `#eee`, text/border tokens, `12px 15px` padding, `8px` radius, hover/focus background white; focus changes border. Custom modal text fields separately use 12px padding and `.375rem` radius with border/shadow focus. [home.css:141–165](../../../amping-mamans/public/css/layouts/home.css), [modals.css:118–142](../../../amping-mamans/public/css/components/overlays/modals.css) | N/A for the control canvas: auth inputs use Tailwind utility classes; only placeholder text has an authored Vanilla override (above). |
| Sidebar and navigation | Blue/navy gradient sidebar; 280px base width, 200px at 992px, 70px at 768px; white text, 6px nav-item radius, translucent hover, blue active background and shadow. [personal-pages.css:5–38, 135–182, 321–349, 689–768](../../../amping-mamans/public/css/layouts/personal-pages.css) | N/A — sidebar and navigation appearance is utility-class driven. |
| Header and footer bars | Dark navy header/footer token; top header gradient from `#1a4f8e` to `#2c3e50`, white title with text shadow; footer action buttons use blue gradient. [personal-pages.css:27–38, 474–519](../../../amping-mamans/public/css/layouts/personal-pages.css) | N/A — utility classes style the header and footer. |
| Cards and dashboard metrics | `.card` uses token surface, no border, 8px radius, subtle shadow; blue card header. Budget cards use 2px border, 12px radius, padding 20px/16px and lift 2px on hover; stats cards use 12px radius and 24px padding. [personal-pages.css:592–678](../../../amping-mamans/public/css/layouts/personal-pages.css), [dashboard.css:181–247](../../../amping-mamans/public/css/layouts/dashboard.css) | N/A — statistics cards use Tailwind classes; auth card is documented above. |
| Toast-style alerts | Fixed top-right stack (max-width 420px), 12px gap, 64px minimum, 10px radius, 6px semantic left border, shadow; 450ms slide + 350ms opacity; success/info/warning/danger each have explicit pale backgrounds and corresponding text/accent colors. At ≤576px, inset 12px. Markup also uses Bootstrap `.alert` classes. [alert.css:1–174](../../../amping-mamans/public/css/components/feedback/alert.css), [alert Blade](../../../amping-mamans/resources/views/components/feedback/alert.blade.php) | N/A — toast uses Tailwind utility classes and Alpine transitions. |
| Management modal overlay | Fixed full-screen black overlay at 70% opacity, flex-centered; 90% width, max 800px, max-height 90vh; modal uses themed surface, 12px radius and 10px/25px shadow. [modals.css:1–31](../../../amping-mamans/public/css/components/overlays/modals.css) | N/A — application modals use Tailwind utilities. |
| Modal fields and actions | Modal form groups, text inputs, focus ring, checkbox checklist, error message, and Bootstrap-like `.btn-*` classes are explicitly styled in custom CSS. [modals.css:78–212, 279–313](../../../amping-mamans/public/css/components/overlays/modals.css) | N/A — modal component styling is utility-class based. |
| Dashboard actions and tables | Blue gradient action tiles; metric cards; service table uses blue header, 13px header text, padded rows, token borders and card surface; responsive 3/2/1-column sections at 1200/992/576px. [dashboard.css:67–128, 181–247, 357–395, 417–495](../../../amping-mamans/public/css/layouts/dashboard.css) | N/A — table and dashboard elements use Tailwind classes. |
| Profile panels and filters | Profile form panel: max 1200px, 1rem radius, 32px padding, border and shadow. List filters define light/dark variables, 40px search height and 90/160px dropdown widths. [applicant.css:1–90](../../../amping-mamans/public/css/pages/sidebar/profiles/register/applicant.css), [applicant-list.css:1–127](../../../amping-mamans/public/css/pages/sidebar/profiles/list/applicant-list.css) | N/A — profile forms and filters are utility-class based. |
| Tariff data table | Explicit fixed-layout table, collapsed borders, shadow, rounded top corners, themed header/row colors; even rows use a separate surface. This is a page-specific CSS layer over Bootstrap table-responsive markup. [tariff-list-view.css:1–35, 146–185](../../../amping-mamans/public/css/pages/dashboard/landing/tariff-list-view.css), [view markup:140–185](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-view.blade.php) | N/A — table styling is Tailwind utility based. |
| SMS template editor and live preview | Cards and form layout use Bootstrap `.card`/`.card-header`; authored CSS adds 3-line clamping, preview whitespace preservation, muted/disabled treatment, two-column editor layout, and a character counter. Preview HTML is updated dynamically by JavaScript. [text-message view:30–35, 125–147](../../../amping-mamans/resources/views/pages/dashboard/templates/text-messages/create.blade.php), [text-messages.css:1–120](../../../amping-mamans/public/css/pages/dashboard/templates/text-messages.css), [text-messages.js:214–259](../../../amping-mamans/public/js/pages/dashboard/templates/text-messages.js) | N/A — no equivalent SMS editor implementation was identified. |
| Scrollbars and Livewire error layer | Custom thin page/sidebar scrollbars; page CSS also has modal-specific rules and dark-theme overrides. [personal-pages.css:109–129, 150–182](../../../amping-mamans/public/css/layouts/personal-pages.css) | Thin/hidden scrollbar rules, `body` Inter, and a full-width Livewire error-modal override. [personal-pages.css:24–47](../../../htcgsc-gorms/public/css/personal-pages.css) |
| Google-form preview | N/A | Inline page CSS sets preview font to Roboto; surrounding cards and input treatment are Tailwind classes, not Vanilla CSS. [base.blade.php:1–20](../../../htcgsc-gorms/resources/views/components/google-forms/base.blade.php) |

### Table 2: Bootstrap

This table records Bootstrap class usage in `amping-mamans`. Framework defaults
are distinguished from local overrides. The `htcgsc-gorms` column is `N/A` as
Bootstrap is outside that project's requested scope.

| GUI Component | amping-mamans | htcgsc-gorms |
|---|---|---|
| Buttons and action variants | Uses `.btn`, `.btn-primary`, `.btn-secondary`, `.btn-success`, `.btn-info`, `.btn-danger`, `.btn-sm`, `.btn-outline-secondary`; home and custom modal styles override selected button defaults. [modal-services.blade.php:35, 64–104](../../../amping-mamans/resources/views/livewire/modal/modal-services.blade.php), [home.css:171–198](../../../amping-mamans/public/css/layouts/home.css) | N/A |
| Inputs and form controls | `.form-control`, `.form-select`, `.form-check`, `.form-check-input`; common Bootstrap control defaults are customized by home, modal, and page-specific CSS. [sponsors.blade.php:14–79](../../../amping-mamans/resources/views/components/overlays/modals/sponsors.blade.php), [tariff view:126–185](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-view.blade.php) | N/A |
| Form labels, rows, and responsive columns | Bootstrap `.row`, `.col-md-*`, `.form-group`, `.fw-bold`, spacing utilities; two/three-column fields stack according to Bootstrap grid breakpoints. [sponsors.blade.php:12–73](../../../amping-mamans/resources/views/components/overlays/modals/sponsors.blade.php) | N/A |
| Dropdowns | `.dropdown`, `.dropdown-toggle`, `.dropdown-menu`, `.dropdown-item`; date and tariff filters use Bootstrap dropdown behavior, with custom colors/dimensions in page CSS. Date menu entries are generated in JavaScript and selected entries get `.active`. [date Blade:10–24](../../../amping-mamans/resources/views/components/utility/date.blade.php), [date.js:13–124](../../../amping-mamans/public/js/components/utility/date.js), [filter controls:14–46](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-filter-controls.blade.php), [applicant-list.css:79–127](../../../amping-mamans/public/css/pages/sidebar/profiles/list/applicant-list.css) | N/A |
| Navigation and sidebar | `.nav-link`, `.nav-item`, `.nav-tabs`; Bootstrap provides layout/interaction classes while personal-page CSS overrides sidebar nav link geometry and active/hover colors. [personal layout:89–155](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php), [personal-pages.css:321–452](../../../amping-mamans/public/css/layouts/personal-pages.css) | N/A |
| Header, footer, and layout utilities | `.d-flex`, `.flex-column`, `.justify-content-*`, `.align-items-*`, `.gap-*`, `.container`, `.row`, `.col-*`; custom CSS supplies the app-specific bars and grid. [personal layout:65–220](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php), [dashboard.css:128–180](../../../amping-mamans/public/css/layouts/dashboard.css) | N/A |
| Collapse/submenu | Bootstrap `.collapse` and `data-bs-toggle="collapse"` power the management submenu; its appearance is overridden by local sidebar rules. [personal layout:111–144](../../../amping-mamans/resources/views/layouts/personal-pages.blade.php), [personal-pages.css:393–468](../../../amping-mamans/public/css/layouts/personal-pages.css) | N/A |
| Breadcrumbs and links | Text uses Bootstrap text/color utilities and `.text-decoration-none`; component-specific CSS or markup sets contextual colors. [tariff view:15–17](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-view.blade.php) | N/A |
| Tabs | `.nav.nav-tabs`, `.nav-item`, `.nav-link.active`, `data-bs-toggle="tab"` for tariff service panes. JavaScript also creates tab controls and matching `.tab-pane` content dynamically. [tariff view:101–126](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-view.blade.php), [tariff-list-view.js:415–458](../../../amping-mamans/public/js/pages/tariff-list/tariff-list-view.js), [edit-services.js:214–285](../../../amping-mamans/public/js/pages/tariff-list/tariff-list-edit-services.js) | N/A |
| Pagination | Previous/next links use `.btn`, `.btn-outline-secondary`, `.active`, and `.disabled`; there is no separate custom pagination stylesheet. [filter controls:57–62](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-filter-controls.blade.php) | N/A |
| Alerts | The notification markup combines Bootstrap `.alert`, `.alert-success`, `.alert-danger`, `.alert-warning`, `.alert-info` with a separate custom toast-like visual system; Bootstrap alone does not define the observed slide animation. [alert Blade](../../../amping-mamans/resources/views/components/feedback/alert.blade.php), [alert.css:14–174](../../../amping-mamans/public/css/components/feedback/alert.css) | N/A |
| Dialogs | Tariff creation uses Bootstrap `.modal`, `.modal-dialog`, `.modal-content`, `.modal-header`, `.modal-body`, `.modal-footer`; separate management overlays and JavaScript-created alert/confirmation dialogs use custom `.modal-*` selectors while borrowing Bootstrap button/form classes. [tariff create:1–57](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-create.blade.php), [modal CSS:1–212](../../../amping-mamans/public/css/components/overlays/modals.css), [affiliate-partners.js:31–100](../../../amping-mamans/public/js/components/overlays/modals/affiliate-partners.js) | N/A |
| Cards | `.card`, `.card-header`, `.card-body`, `.card-footer` appear with explicit custom light/dark overrides in the authenticated stylesheet; card semantic color variants receive custom gradients. [personal-pages.css:592–643](../../../amping-mamans/public/css/layouts/personal-pages.css) | N/A |
| Data tables and responsive wrappers | `.table-responsive`, Bootstrap text/alignment utilities, and custom `expense-table` styles for tariff data; other service/dashboard tables have their own CSS. [tariff view:140–185](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-view.blade.php), [tariff CSS:146–185](../../../amping-mamans/public/css/pages/dashboard/landing/tariff-list-view.css) | N/A |
| Badges and status labels | `.badge`, `.rounded-pill`, `.bg-*`, `.text-*`, `.px-*`, `.py-*` render status labels; dynamic colors are selected by page data, not a bespoke badge stylesheet. [tariff view:88](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-view.blade.php), [version table:124–130](../../../amping-mamans/resources/views/pages/tariff-list/tariff-list-version-table.blade.php) | N/A |
| Modal form checklists | Bootstrap grid, text fields, dropdowns, checkboxes, and action buttons are combined with custom overlay and checklist styles. [sponsors modal](../../../amping-mamans/resources/views/components/overlays/modals/sponsors.blade.php), [modal CSS:78–313](../../../amping-mamans/public/css/components/overlays/modals.css) | N/A |
| Login and public page forms | `.form-control`, `.btn`, `.btn-primary`, width/spacing utilities; `home.css` explicitly changes Bootstrap control and button appearance on these pages. [login view:41–51](../../../amping-mamans/resources/views/pages/authentication/login.blade.php), [home.css:141–198](../../../amping-mamans/public/css/layouts/home.css) | N/A |
| SMS editor and preview cards | Bootstrap `.card`, `.card-header`, `.card-body`, `.row`, and form controls; custom page CSS adjusts the card stack and preview rather than replacing Bootstrap's layout utilities. [text-message view:30–35, 125–147](../../../amping-mamans/resources/views/pages/dashboard/templates/text-messages/create.blade.php), [text-messages.css:64–120](../../../amping-mamans/public/css/pages/dashboard/templates/text-messages.css) | N/A |

### Table 3: Tailwind CSS

The classes below are directly present in `htcgsc-gorms` Blade/enum source.
Colors and dimensions in square-bracket utilities are explicit; ordinary
palette utilities remain framework palette values. The `amping-mamans` column
is `N/A` because Tailwind is outside that project's requested scope.

| GUI Component | amping-mamans | htcgsc-gorms |
|---|---|---|
| App shell and surfaces | N/A | `bg-slate-50 dark:bg-slate-900`, `text-slate-800 dark:text-slate-100`, `bg-slate-100`, `overflow-hidden`, `duration-300`; classes set light/dark shell surfaces. [personal layout:25–37](../../../htcgsc-gorms/resources/views/layouts/personal-pages.blade.php) |
| Sidebar and navigation | N/A | Sidebar `bg-[#006134] text-white`, `w-72`/`w-20`, flex column, `shadow-xl`, 300ms ease; nav items use translucent active/hover states, emerald/yellow accents, and a collapsed-state tooltip (`bg-emerald-700`, `rounded-md`, opacity on group hover). [sidebar:1–29](../../../htcgsc-gorms/resources/views/components/organisms/layouts/sidebar.blade.php), [page button group:1–23](../../../htcgsc-gorms/resources/views/components/atoms/buttons/button-groups/page-button-group.blade.php) |
| Header and toolbar | N/A | `h-20`, white/slate dark surface, 2px border, flex alignment and `shadow-sm`; toolbar actions have fixed 140px widths, `rounded-xl`, icon scaling and transition utilities. [header:3–31](../../../htcgsc-gorms/resources/views/components/organisms/layouts/header.blade.php) |
| Primary, secondary, destructive buttons | N/A | Most app actions are text-color actions (`text-blue-600`, `text-emerald-600`, `text-red-600`) with pale hover backgrounds, `rounded-xl`, bold text and transitions; disabled states lower opacity and disable cursor. Authentication primary/destructive classes are separate Vanilla CSS gradients. [confirmation modal:27–34](../../../htcgsc-gorms/resources/views/components/molecules/modals/confirmation-modal.blade.php), [appointment actions](../../../htcgsc-gorms/resources/views/components/atoms/buttons/action-buttons/appointment-group.blade.php), [auth CSS](../../../htcgsc-gorms/public/css/authentication-pages.css) |
| Theme toggle | N/A | `text-lg`, `w-[160px]`, flex layout, `px-4 py-2`, `rounded-xl`; hover uses blue text/background, dark slate variant, icon scaling. [theme toggle:1](../../../htcgsc-gorms/resources/views/components/atoms/buttons/theme-toggler.blade.php) |
| Text links | N/A | Auth links use `text-[#00b]`, semibold, underline/blue hover; contextual links use blue/indigo and hover color changes. [form footer:2–14](../../../htcgsc-gorms/resources/views/components/molecules/forms/form-footer.blade.php), [Google form:25–28](../../../htcgsc-gorms/resources/views/components/google-forms/base.blade.php) |
| Authentication fields | N/A | Enum classes: `w-full h-[3.5rem] pl-12 py-3 border-2 border-gray-400 rounded-xl bg-gray-200/80`, focus emerald border/white background, `transition-all`; error border red, icons positioned at left. [AuthenticationStyling:12–18](../../../htcgsc-gorms/app/Enums/NonDB/AuthenticationStyling.php), [auth input:12–39](../../../htcgsc-gorms/resources/views/components/atoms/inputs/auth-input.blade.php) |
| OTP fields and form grid | N/A | OTP fields use `w-12 h-14`, gray fill, 2px border, `rounded-xl`, centered 2xl bold text, blue focus border; forms use responsive `grid-cols-1` plus `md:grid-cols-*`, `gap-x-6 gap-y-4`. [auth form:3–19](../../../htcgsc-gorms/resources/views/components/molecules/forms/auth-form.blade.php), [AuthenticationStyling:34–68](../../../htcgsc-gorms/app/Enums/NonDB/AuthenticationStyling.php) |
| Labels and validation | N/A | Labels `text-base font-semibold text-slate-700 dark:text-slate-200`; required asterisk red. Errors use `text-red-500 text-base font-semibold` and fade/timeout behavior. [field-label:1](../../../htcgsc-gorms/resources/views/components/atoms/forms/field-label.blade.php), [validation-error:1–5](../../../htcgsc-gorms/resources/views/components/atoms/feedback/validation-error.blade.php), [AuthenticationStyling:17–18](../../../htcgsc-gorms/app/Enums/NonDB/AuthenticationStyling.php) |
| Suffix dropdown | N/A | Absolute `z-50` menu, gray border/fill, `rounded-xl shadow-xl`, two-column grid; selected option is bold emerald on emerald-100, unselected options hover gray. [auth input:14–29](../../../htcgsc-gorms/resources/views/components/atoms/inputs/auth-input.blade.php) |
| Profile-photo editor | N/A | 8rem square, 2px gray border, `rounded-2xl`, shadow; floating 8×8 blue edit or red delete button, rounded corners and hover scale. [form header:9–28](../../../htcgsc-gorms/resources/views/components/molecules/forms/form-header.blade.php) |
| Radio controls | N/A | `h-5 w-5 appearance-none rounded-full border-2 border-gray-400`; a 2.5-unit indigo dot fades in with `peer-checked:opacity-100`. This explicit radio treatment is present in the Google-form preview; a custom checkbox treatment was not identified in the inspected GORMS views. [Google form:46–47, 75–76](../../../htcgsc-gorms/resources/views/components/molecules/forms/google-form.blade.php) |
| Profile avatars | N/A | `rounded-full bg-emerald-600`, centered white bold initials or `object-cover` image, 1px gray border and `shadow-md`; size is passed by caller. [user-avatar:1–8](../../../htcgsc-gorms/resources/views/components/atoms/images/user-avatar.blade.php), [user table row](../../../htcgsc-gorms/resources/views/components/organisms/tables/rows/user.blade.php) |
| Toast notifications | N/A | Fixed bottom-right, 25rem minimum width, white/slate card, `p-4 rounded-lg shadow-2xl`; emerald/red/orange/blue semantic border and icon; 300ms enter/leave translation and a 5s gradient progress strip. [toast template:1–45](../../../htcgsc-gorms/resources/views/components/molecules/toast-notifications/template-tn.blade.php) |
| Confirmation/password/reschedule modals | N/A | Fixed dark `bg-slate-900/60 backdrop-blur-sm` scrim; white/slate surface, `shadow-xl`, border, `rounded-2xl`; action footers use flex and colored hover backgrounds. Reschedule dialog max-width 2xl, max-height 90vh. [confirmation modal:1–36](../../../htcgsc-gorms/resources/views/components/molecules/modals/confirmation-modal.blade.php), [reschedule modal:17–81](../../../htcgsc-gorms/resources/views/components/molecules/modals/reschedule-appointment-modal.blade.php), [password modal:1–49](../../../htcgsc-gorms/resources/views/components/molecules/modals/user-password-modal.blade.php) |
| Search field | N/A | `h-[2.5rem]`, `pl-12 pr-4`, gray fill/white focus, dark slate fill, 2px gray/dark border, `rounded-lg`, small text; search icon is absolutely positioned. [search:1–6](../../../htcgsc-gorms/resources/views/components/organisms/navigation/search.blade.php) |
| Filter, sort, and rows-per-page controls | N/A | Selected filter: blue fill, white text, 2px blue border; unselected: white/dark gray fill, gray border, hover gray. Sort and rows-per-page menus use fixed widths, rounded bordered panels, shadow, and selected emerald options. [template sidebar](../../../htcgsc-gorms/resources/views/components/molecules/sidebars/template-sidebar.blade.php), [sort](../../../htcgsc-gorms/resources/views/components/organisms/navigation/sort.blade.php), [rows-per-page](../../../htcgsc-gorms/resources/views/components/organisms/navigation/rows-per-page.blade.php) |
| Pagination | N/A | Buttons 2.5rem square, white/dark fill, 2px border, `rounded-lg`, emerald hover and shadow; active page emerald fill/white bold/shadow-md; disabled opacity 50%. [pagination:5–30](../../../htcgsc-gorms/resources/views/components/organisms/navigation/pagination.blade.php) |
| Table header and rows | N/A | Header slate translucent light/dark, uppercase 14px, `font-black tracking-widest`, 2px border; rows use 2px dividers, alternating slate surfaces and emerald hover. [table-column:1–5](../../../htcgsc-gorms/resources/views/components/organisms/tables/table-column.blade.php), [table:1–14](../../../htcgsc-gorms/resources/views/components/organisms/tables/table.blade.php), [user row:1–22](../../../htcgsc-gorms/resources/views/components/organisms/tables/rows/user.blade.php) |
| Status badges and dots | N/A | Badge base `px-2 py-1 rounded-md text-xs font-bold uppercase border`; semantic colors are supplied per status. Status dots use `h-3 w-3 rounded-full`. [status badge:1–3](../../../htcgsc-gorms/resources/views/components/atoms/utility/status-badge.blade.php), [status dot:1–5](../../../htcgsc-gorms/resources/views/components/atoms/utility/status-dot.blade.php) |
| Statistics cards and dashboard panels | N/A | White/slate cards, `rounded-2xl shadow-md border-2 p-6`, hover shadow; metric `text-3xl font-extrabold`; icon tile has `rounded-xl` and hover scale. Dashboard grid changes 1→3 columns at `md`. [statistics card:1–20](../../../htcgsc-gorms/resources/views/components/molecules/data-display/statistics-card.blade.php), [dashboard:1–16](../../../htcgsc-gorms/resources/views/livewire/pages/dashboard.blade.php) |
| Charts | N/A | Line chart uses slate labels/grid, indigo `#6366f1` stroke and `#4f46e5` point fill in SVG; responsive flex width and 300px minimum component height. [line chart:1–31](../../../htcgsc-gorms/resources/views/components/molecules/data-display/line-chart.blade.php) |
| Empty state | N/A | Centered white/slate panel, 5rem circular icon field, muted icon/text; refresh link indigo with hover darkening/underline. [empty state:1–12](../../../htcgsc-gorms/resources/views/components/organisms/tables/empty-state.blade.php) |
| Loading overlay and spinner | N/A | Full-screen translucent white/dark backdrop with blur; spinner uses layered 4px blue border, `animate-spin` and `animate-pulse`; message chip indigo with rounded-xl. [loading screen](../../../htcgsc-gorms/resources/views/components/molecules/loading-screens/template-ls.blade.php), [spinner:1–5](../../../htcgsc-gorms/resources/views/components/atoms/utility/spinner.blade.php) |
| Date and appointment-slot controls | N/A | Date control is 50px high, 2px slate border, `rounded-xl`, light/dark color scheme; slot buttons distinguish selected (emerald border/fill/ring), available (blue hover border), and unavailable (gray fill/border, disabled cursor/opacity). [reschedule modal:37–80](../../../htcgsc-gorms/resources/views/components/molecules/modals/reschedule-appointment-modal.blade.php) |
| Google Form preview cards and controls | N/A | Centered 42.5rem form column on pale yellow background; white rounded cards and top 10px olive border; form controls use 5px radios with peer-checked indigo fill, Tailwind spacing and slate text. [Google form base:1–31](../../../htcgsc-gorms/resources/views/components/google-forms/base.blade.php) |
| Responsive form and page grids | N/A | `grid-cols-1 md:grid-cols-2/3`, `lg:grid-cols-2`, `gap-*`, flex and width utilities; no custom breakpoint extension was found in the Tailwind configuration. [auth form:3–10](../../../htcgsc-gorms/resources/views/components/molecules/forms/auth-form.blade.php), [Google form base](../../../htcgsc-gorms/resources/views/components/google-forms/base.blade.php), [tailwind config](../../../htcgsc-gorms/tailwind.config.js) |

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

### Preserve

- Keep action and feedback colors semantic, with a clear primary action and
  differentiated destructive/success states.
- Keep both theme modes intentional and testable, rather than relying on
  accidental framework defaults.
- Preserve the established use of rounded cards/controls, subtle borders,
  restrained elevation, and short state transitions where they improve
  feedback.
- Use responsive flex/grid for composed pages and allow dense content to
  collapse cleanly.

### Adapt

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

### Avoid assuming

- Bootstrap `.btn-*`, `.form-control`, `.card`, and `.nav-*` defaults are not
  personal styling preferences unless the custom overrides demonstrate one.
- Tailwind palette utilities such as `slate-*`, `emerald-*`, or `blue-*` are
  framework values unless repeatedly customized or used as brand accents.
- The previous projects' exact fonts, brand colors, fixed sidebar widths,
  gradient treatments, or toast positions are not automatically right for a
  novel-writing product.
- The unpinned Tailwind CDN runtime in GORMS should not be treated as proof
  that the Vite-compiled Tailwind 4 stylesheet is currently served.

### Potential design tokens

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

### Potential reusable components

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

## Limitations and unverified findings

- The applications were not run; rendered appearance, browser-specific
  computed styles, external CDN availability/version, and actual network font
  delivery were not verified.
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
