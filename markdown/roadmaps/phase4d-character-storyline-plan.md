# Phase 4D — Character Development & Storyline Integration Roadmap

**Target Project:** `C:\code-projects\novel-book-maker`
**Stack:** Laravel 13, Livewire 4, PHP 8.3+, Tailwind CSS 4, Alpine.js, Vite 8
**Reference Application:** Manuskript (`C:\code-projects\manuskript`)
**Baseline Test Status:** 23 tests passing, 76 assertions (100% clean baseline).

---

## 1. Existing Architecture & Relationships Audit

### A. Core Models & Tables Verified

1. **`Character` (`characters`)**
    - Belongs to `Franchise` (`franchise_id`).
    - Fields: `name`, `full_name`, `alias`, `summary`, `cover_photo`, `status` (enum: `active`, `inactive`, `deceased`, `unknown`).
    - Has many: `goals`, `fears`, `desires`, `values`, `strengths`, `flaws`, `arcs`, `relationships`, `relatedRelationships`, `roles`, `abilities`, `histories`, `traits` (via `character_traits`).
    - Has one: `profile` (`character_profiles`), `personality` (`character_personalities`).
    - Belongs to many: `novels` (via `novel_characters` pivot with `role`, `significance`, `description`, `first_chapter_id`, `last_chapter_id`).
2. **`NovelCharacter` (`novel_characters`)**
    - Pivot table connecting `Novel` and `Character`.
    - Casts: `significance` -> `CharacterSignificance` (`Main`, `Supporting`, `Minor`, `Background`).
    - Attributes: `role`, `significance`, `description`, `first_chapter_id`, `last_chapter_id`.
3. **`CharacterArc` (`character_arcs`)**
    - Belongs to `Character` (`character_id`).
    - Attributes: `title`, `description`, `stage` (e.g., Introduction, Inciting Change, Conflict, Development, Crisis, Climax, Resolution).
4. **`CharacterGoal`, `CharacterFear`, `CharacterDesire`, `CharacterValue`, `CharacterStrength`, `CharacterFlaw`**
    - Belongs to `Character` (`character_id`).
    - Attributes: `title`, `description`.
5. **`CharacterRelationship` (`character_relationships`)**
    - Belongs to `character_id` and `related_character_id`.
    - Attributes: `type` (e.g. ally, rival, mentor, family, enemy), `description`.
6. **`CharacterPersonality` (`character_personalities`)**
    - Belongs to `Character` (`character_id`).
    - Attributes: `overview`, `temperament`, `mannerisms`.
7. **`Storyline` (`storylines`)**
    - Belongs to `Novel` (`novel_id`).
    - Attributes: `title`, `color`, `description`, `sort_order`.
    - Belongs to many `Scene` (`scene_storylines`).
8. **`StoryArc` & `PlotPoint` (`story_arcs`, `plot_points`)**
    - `StoryArc`: Belongs to `Novel`, belongs to many `Character` (`arc_characters` pivot with `role`).
    - `PlotPoint`: Belongs to `Novel`, `Chapter` (nullable), `Scene` (nullable), `StoryArc` (nullable).
9. **`Scene` (`scenes`)**
    - Belongs to `Chapter`.
    - Has `pov_character_id` (belongs to `Character`).
    - Belongs to many `Storyline` (`scene_storylines`).

---

## 2. Existing Functionality vs Missing Functionality

### What Exists

- Full database schemas and relationships exist for characters, novel-character pivot, motivations (goals, fears, desires, values, strengths, flaws), arcs, personalities, relationships, storylines, scenes, and POV connections.
- Basic Character index and show pages outside the novel workspace (`/characters`, `/characters/{character}`).
- Rudimentary "Add Character" modal in Workspace that merely attaches or creates a character with name and role.
- Basic Storyline creation modal in Workspace and color pill assignment in Manuscript Editor.

### What is Missing for Phase 4D

1. **Interactive In-Workspace Character Inspector / Development Suite:**
    - Selecting a character in the Novel Workspace to view and edit multidimensional profile data directly without leaving the workspace.
    - Managing character personality (`overview`, `temperament`, `mannerisms`).
    - Managing character motivations: goals, desires, fears, values, strengths, flaws.
    - Managing character arcs: stage-by-stage progression (Introduction, Inciting Change, Conflict, Development, Crisis, Climax, Resolution).
    - Managing character relationships: links with other novel/franchise characters.
2. **Character–Storyline Progression Matrix Tab:**
    - Dedicated matrix tab (`matrix`) showing a cross-grid: Characters as rows, Storylines as columns.
    - Inspecting character involvement in each storyline (via scenes where the character is POV or storylines connected to scenes).
    - Displaying active character arcs and unresolved plot/arc developments.
3. **Comprehensive Storyline Management:**
    - Managing storyline details, editing existing storylines, reordering, deleting, and reviewing scene distribution.
4. **Enhanced Scene-Level Character & Storyline Integration:**
    - Clear distinction between POV character, appearing characters/arc involvement, and storylines in scenes.

---

## 3. Data Ownership & Relationship Boundaries

- Characters belong to `Franchise` (`franchise_id`), which belongs to `User`.
- Characters are attached to a specific `Novel` via `novel_characters` (`novel_id`, `character_id`).
- When attaching an existing franchise character to a novel, we must verify that `character->franchise_id === novel->franchise_id`.
- When updating character arcs, motivations, or profiles, authorization checks verify the character belongs to the current novel/franchise owned by the authenticated user.
- Storylines belong to `novel_id`.
- Modifying character or storyline details does not touch scene prose or delete unrelated records.

---

## 4. UI Architecture & Navigation

In `Workspace.php` and `workspace.blade.php`:

- **Workspace Tabs:**
    - `editor`: Manuscript Editor (retains POV character & storyline selectors).
    - `corkboard`: Visual Corkboard.
    - `outline`: Hierarchical Outline.
    - `premise`: 4-stage Snowflake premise development.
    - `characters`: **Phase 4D Overhaul** — Master-detail view. Left sidebar lists novel characters (with search, filter by role/significance, and "Add Character" / "Attach Existing Franchise Character"). Main panel provides tabbed/accordion sub-sections:
        1. _Overview & Identity:_ Name, alias, role in novel, significance, status, summary.
        2. _Personality:_ Temperament, mannerisms, overview.
        3. _Motivations & Traits:_ Goals, desires, fears, values, strengths, flaws.
        4. _Arcs:_ Arc progression stages (Introduction -> Resolution).
        5. _Relationships:_ Interactions with other cast members.
        6. _Scene Appearances:_ Scenes where character is POV or referenced.
    - `storylines`: **Phase 4D Overhaul** — Grid/List of storylines with scene counts, character associations, editing modal, and plot points.
    - `matrix`: **New Phase 4D Tab** — Character–Storyline Matrix view mapping character arcs and POV scenes across parallel storylines.
    - `world`, `infos`, `export`.

---

## 5. Security & Validation Requirements

- All operations check `$this->authorize('update', $this->novel);`.
- All character lookups verify `franchise_id === $this->novel->franchise_id`.
- Foreign key injections are rejected by strictly querying through `$this->novel->characters()` or `$this->novel->storylines()`.
- Inputs validated: string limits, valid enums, non-empty titles.

---

## 6. Implementation Plan & Steps

1. **Workspace Backend (`Workspace.php`):**
    - Character selection state: `public ?int $selectedCharacterId = null;`.
    - Character sub-tab state: `public string $characterSubTab = 'identity';` (`identity`, `personality`, `motivations`, `arcs`, `relationships`, `scenes`).
    - Character search and filter: `public string $characterSearch = '';`, `public string $characterRoleFilter = 'all';`.
    - Character form state: profile fields, personality fields, new goal/desire/fear/arc inputs.
    - Methods to create/update character identity, personality, motivation items, arcs, and relationships.
    - Storyline editing and management methods.
    - Matrix data assembly in `render()`.
2. **Workspace Blade (`workspace.blade.php`):**
    - Overhaul `TAB 5: CHARACTERS` into a responsive master-detail character workstation.
    - Overhaul `TAB 6: PLOTS & STORYLINES` with storyline details and scene connections.
    - Add `TAB 7 (Matrix)` in tab list and body for the Character-Storyline Matrix.
3. **Automated Tests (`NovelWorkspaceTest.php`):**
    - Add tests for character creation, attachment, profile saving, personality, motivation, arc creation, relationship management, storyline management, matrix rendering, and unauthorized security rejections.
4. **Verification & Quality Checks:**
    - `php artisan test`
    - `.\vendor\bin\pint.bat`
    - `npm run build`
