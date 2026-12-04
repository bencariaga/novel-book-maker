# Phase 4B: Outline & Corkboard Discovery Audit, Plan, and Acceptance Criteria

**Date:** November 2026
**Scope:** Outline & Corkboard Unified Manuscript Planning, Chapter & Scene Reordering, Cross-Chapter Movement, Card Editing, Filtering & Search, Editor Synchronization.

---

## 1. Audit Findings (Current Baseline)

### Existing Database State & Capabilities

1. **Ordering Columns:**
    - `chapters` has `sort_order` (unsigned integer, default 0, indexed with `novel_id`).
    - `scenes` has `sort_order` (integer, default 0, indexed with `chapter_id`).
2. **Scoping & Hierarchy:**
    - Chapters belong directly to `novel_id` (with optional `parent_id` for acts/parts).
    - Scenes belong to `chapter_id`. Ordering is scoped per chapter.
3. **Existing Sorting Methods in `Workspace.php`:**
    - `moveScene(int $sceneId, string $direction)` was introduced in Phase 4A for sequential up/down within a chapter.
    - Chapter ordering (`moveChapter(int $chapterId, string $direction)`) is needed.
    - Cross-chapter scene transfer (`moveSceneToChapter(int $sceneId, int $newChapterId, ?int $targetOrder = null)`) is needed.
    - Batch reordering methods (`reorderChapters(array $orderedIds)` and `reorderScenes(int $chapterId, array $orderedIds)`) will support drag-and-drop and manual repositioning seamlessly.
4. **Scene Metadata Availability:**
    - `Scene` model already possesses `title`, `summary`, `status` (`idea`, `outline`, `draft`, `revised`, `finished`), `importance` (1-5), `pov_character_id`, `setting_id`, `word_count`, `target_words`, and belongs-to-many `storylines`.
    - All fields are currently fetched and hydrated on demand.
5. **UI & Workspace State:**
    - Both `corkboard` and `outline` tabs exist in `resources/views/livewire/pages/novels/workspace.blade.php`.
    - Selecting any scene or card immediately sets `$selectedSceneId`, `$selectedChapterId`, sets `$activeTab = 'editor'`, and populates all editor fields without data loss.

---

## 2. Technical Decisions & Implementation Strategy

### A. Drag-and-Drop & Accessibility

- Leverage native HTML5 Drag and Drop attributes (`draggable="true"`, `@dragstart`, `@dragover.prevent`, `@drop`) combined with Alpine.js and Livewire calls (`$wire.reorderScenes(...)`, `$wire.moveSceneToChapter(...)`).
- This avoids adding external npm packages like SortableJS while remaining 100% lightweight, standard, reactive, and fully compatible with Livewire 4.
- Provide accessible alternatives on each card and outline row: direct up/down nudge buttons and quick chapter transfer dropdown.

### B. Security & Multi-Tenant Authorization

- Every reordering method must resolve models strictly through `$this->novel->chapters()` and ensure scenes belong to `$this->novel`.
- Cross-novel IDs in arrays or destination parameters will be rejected with an immediate exception or early return.
- Multi-row updates run inside `DB::transaction()` to ensure atomicity.

### C. Corkboard Inline Quick-Edit

- Support inline card editing for:
    - Scene title
    - Scene summary
    - Scene status
- Card editing saves directly to the existing `Scene` record and reflects immediately in the Outline and Manuscript Editor.

### D. Filtering & Search

- Add non-destructive client/server filters to Corkboard and Outline:
    - `$filterChapterId`: show only scenes for a specific chapter or all.
    - `$filterStatus`: filter by `idea`, `outline`, `draft`, `revised`, `finished`.
    - `$filterStorylineId`: filter scenes by storyline thread.
    - `$outlineSearch`: live search query matching scene titles and summaries.

---

## 3. Acceptance Criteria

1. Chapters can be reordered up/down or via explicit list, and order persists reliably in the database.
2. Scenes can be reordered within a chapter and moved between chapters without ID recreation or metadata loss.
3. Corkboard index cards reflect real-time scene data (title, summary, status, importance, POV, storylines, words).
4. Direct inline editing of scene summaries and titles on corkboard cards persists to the same database records.
5. Outline and Corkboard seamlessly navigate into the Manuscript Editor with matching selection.
6. Filtering by chapter, status, storyline, or search query works without mutating database data.
7. Authorization strictly blocks cross-novel or unauthorized manipulations.
8. Automated tests verify chapter reordering, scene reordering, cross-chapter movement, and filtering.
9. Vite builds cleanly and Pint formatting passes.
