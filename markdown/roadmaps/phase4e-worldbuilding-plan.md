# Phase 4E — Worldbuilding Wiki & Setting Manager Roadmap

**Target Project:** `C:\code-projects\novel-book-maker`
**Stack:** Laravel 13, Livewire 4, PHP 8.3+, Tailwind CSS 4, Alpine.js, Vite 8
**Baseline Test Status:** 30 tests passing, 105 assertions (100% clean baseline).

---

## 1. Existing Architecture & Relationships Audit

### A. Core Models & Tables Verified

1. **`Setting` (`settings`)**
    - Belongs to `Franchise` (`franchise_id`).
    - Self-referencing parent-child hierarchy: `parent_id` (belongs to `Setting`, has many `children`).
    - Fields: `name`, `slug`, `setting_type` (`SettingType` enum: `Universe`, `Galaxy`, `Star System`, `Planet`, `Continent`, `Country`, `Region`, `City`, `Town`, `Village`, `Neighborhood`, `Building`, `Room`, `Natural Location`, `Historical Location`, `Other`), `summary`, `description`.
    - Has many: `attributes` (`SettingAttribute`), `children` (`Setting`).
    - Belongs to many: `novels` (via `novel_settings` pivot), `cultures` (via `setting_cultures` pivot).
    - Referenced by: `scenes.setting_id` (`Scene` belongs to `Setting`).
2. **`NovelSetting` (`novel_settings`)**
    - Pivot table connecting `Novel` and `Setting`: `novel_id`, `setting_id`.
    - Links franchise-level canonical settings to novel-specific scope.
3. **`SettingAttribute` (`setting_attributes`)**
    - Belongs to `Setting` (`setting_id`).
    - Fields: `attribute_name`, `attribute_value`, `description`.
4. **Franchise Worldbuilding Entities (All belong to `Franchise` via `franchise_id`):**
    - **`Species` (`species`):** `name`, `slug`, `description`. Referenced by `CharacterProfile`.
    - **`Culture` (`cultures`):** `name`, `slug`, `description`. Connected to `Setting` via `setting_cultures`, and `Character` via `character_cultures`.
    - **`Language` (`languages`):** `name`, `slug`, `description`. Connected to `Character` via `character_languages`.
    - **`Religion` (`religions`):** `name`, `slug`, `description`. Connected to `Character` via `character_religions`.
    - **`Organization` (`organizations`):** `name`, `slug`, `description`. Connected to `Character` via `character_organizations`.
    - **`Item` (`items`):** `name`, `slug`, `description`. Connected to `Character` via `character_items`.
    - **`Technology` (`technologies`):** `name`, `slug`, `description`.
    - **`MagicSystem` (`magic_systems`):** `name`, `slug`, `description`.
5. **Manuscript Integration:**
    - `Scene` has `setting_id` foreign key referencing `Setting`.
    - `Workspace` editor already supports assigning and persisting `editorSettingId` to `scenes.setting_id`.
    - In Corkboard and Outline, setting presence is visible.

---

## 2. Identified Capabilities & Missing Elements

### What Exists

- Complete database schema and Eloquent models for settings, novel-setting pivot, setting attributes, setting cultures, species, languages, religions, organizations, items, technologies, and magic systems.
- Existing scene-to-setting assignment in Manuscript Editor (`editorSettingId` mapped to `scenes.setting_id`).
- Franchise-level worldbuilding view (`/franchises/{franchise}/worldbuilding`).
- Rudimentary read-only display in Novel Workspace Tab 7 (`$activeTab === 'world'`).

### What Is Missing for Phase 4E

1. **Interactive In-Workspace Worldbuilding Hub:**
    - Unified dashboard and explorer within Tab 7 (`world`) of the Novel Workspace.
    - Categorized entity selector: `Locations / Settings`, `Cultures`, `Species`, `Languages`, `Religions`, `Organizations`, `Items`, `Technologies`, `Magic Systems`.
    - Real-time search and category filtering.
    - Distinct badge indicators showing whether an entity is novel-linked (`novel_settings`) vs franchise-wide canon.
2. **Setting & Location Management:**
    - Creation of novel settings (either new or linking an existing franchise setting to this novel).
    - Hierarchical parent-child support (e.g. Kingdom -> Capital City -> Citadel -> Throne Room).
    - Setting type selector with standard `SettingType` values.
    - Key attributes editor (key-value pairs such as Climate, Population, Government, Defenses).
    - Cultural associations (`setting_cultures`).
    - Scene counter showing how many scenes in this novel are set in this location, with direct navigation to open the scene in the editor.
3. **Worldbuilding Encyclopedia Management:**
    - Create, edit, and delete support for other worldbuilding categories: Cultures, Species, Languages, Religions, Organizations, Items, Technologies, and Magic Systems.
    - Fast modal/form workflows with server-side validation.
4. **Scene & Setting Deep Cross-Referencing:**
    - In Setting detail view, display all scenes taking place at this location across chapters.
    - Ability to attach/detach franchise settings to the active novel without deleting canonical franchise records.

---

## 3. Data Ownership & Security Boundaries

- All worldbuilding entities belong to `Franchise` (`franchise_id`), which belongs to `User`.
- `Novel` belongs to `Franchise`.
- Mutations enforce `$this->authorize('update', $this->novel);`.
- All entity creations and lookups enforce `franchise_id === $this->novel->franchise_id`.
- Detaching a setting from a novel (`$this->novel->settings()->detach($id)`) removes the `novel_settings` pivot record while preserving the franchise canonical setting and its attributes.

---

## 4. Implementation Plan

1. **Workspace Backend (`Workspace.php`):**
    - Worldbuilding state properties:
        - `public string $worldCategory = 'settings';` (`settings`, `cultures`, `species`, `languages`, `religions`, `organizations`, `items`, `technologies`, `magic_systems`).
        - `public ?int $selectedSettingId = null;`
        - `public string $worldSearch = '';`
        - Setting editing/creation fields: `settingName`, `settingType`, `settingParentId`, `settingSummary`, `settingDescription`, `newAttributeName`, `newAttributeValue`, `attachSettingId`.
        - Generic worldbuilding creation modal state: `showNewWorldEntityModal`, `newWorldEntityType`, `newWorldEntityName`, `newWorldEntityDescription`.
    - Methods:
        - `selectSetting(int $settingId)`
        - `createSetting()`
        - `updateSetting()`
        - `deleteSetting(int $settingId)`
        - `attachExistingSetting()`
        - `detachSetting(int $settingId)`
        - `addSettingAttribute()`
        - `deleteSettingAttribute(int $attrId)`
        - `createWorldEntity()`
        - `deleteWorldEntity(string $category, int $id)`
    - Assembly of worldbuilding collections in `render()`.
2. **Workspace Blade View (`workspace.blade.php`):**
    - Overhaul `TAB 7: WORLD & SETTINGS` into a rich interactive Worldbuilding Wiki & Setting Manager.
    - Category switcher pills with entity counts.
    - Master-detail location explorer with hierarchy breadcrumbs, scene logs, attributes, and culture links.
    - Encyclopedia cards for species, cultures, factions, artifacts, and arcane systems.
    - Modals for creating new locations, linking existing franchise locations, and creating encyclopedia records.
3. **Automated Feature Tests (`NovelWorkspaceTest.php`):**
    - Test authorized access to worldbuilding hub.
    - Test creating, updating, and deleting settings with hierarchy (`parent_id`) and types.
    - Test setting attributes persistence.
    - Test linking and unlinking franchise settings from novels.
    - Test encyclopedia entity creation and deletion across categories (cultures, items, organizations, magic systems).
    - Test scene-to-setting navigation and filtering.
    - Test unauthorized mutation rejections.
4. **Verification:**
    - Execute `php artisan test`.
    - Execute `npm run build`.
    - Execute `.\vendor\bin\pint.bat`.
