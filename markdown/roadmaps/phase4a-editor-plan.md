# Phase 4A: Manuscript Editor Audit, Plan, and Acceptance Criteria

**Date:** November 2026
**Scope:** Core Manuscript Editor, Chapter and Scene Management, Scene Selection & Auto-saving, Word & Character Counting, Scene Inspector & Continuity Metadata, Authorization & Boundary Validation.

---

## 1. Audit Findings (Current State)

### What Works

1. **Model Schema & Relationships:**
    - `Chapter` has `novel_id`, `parent_id`, `title`, `slug`, `summary`, `content`, `sort_order`, `is_visible`, `status`, `notes`.
    - `Scene` has `chapter_id`, `setting_id`, `pov_character_id`, `title`, `summary`, `content`, `notes`, `word_count`, `target_words`, `status`, `importance`, `sort_order`.
    - `Scene` has `storylines()` BelongsToMany via `scene_storylines`.
    - `Chapter` has `scenes()` HasMany ordered by `sort_order`.
2. **Authorization:**
    - `NovelPolicy` gates `view` and `update` ensuring ownership by checking `$novel->franchise->user_id === $user->id`.
3. **Existing UI Structure:**
    - 3-column layout exists in `resources/views/livewire/pages/novels/workspace.blade.php`.
    - Tab switching (`$activeTab = 'editor'`) supports Editor, Cards, Outline, etc.

### Identified Gaps & Vulnerabilities to Address in Phase 4A

1. **Unsaved Content Discarding on Scene/Chapter Switching:**
    - In `Workspace::selectScene($sceneId)` and `selectChapter($chapterId)`, when switching between scenes, the previously active unsaved buffer is not committed or validated before replacing component properties with the newly selected scene's data. If user typed without blurring or before debounce fires, changes could be lost.
2. **Lack of Chapter & Scene Renaming / Editing in Structure Panel:**
    - No inline or modal renaming of chapters or scenes from the structure tree. Users could only type into the main title field.
    - No modal/action to rename chapters directly without losing scene focus.
3. **Security Boundary Enforcement on Related Models:**
    - When updating a scene, `pov_character_id`, `setting_id`, and `editorStorylineIds` must be explicitly verified to ensure they belong to the current novel/franchise, preventing cross-tenant or cross-novel resource poisoning.
4. **Transaction Protection & Re-ordering:**
    - Deleting chapters/scenes should use database transactions to cleanly handle cascading soft-deletes or detachments and maintain correct `sort_order`.
5. **Autosave Reliability & Feedback:**
    - Real-time autosave needs explicit visual state: `idle`, `saving`, `saved`, `error`.
    - Pending changes must be persisted safely when changing selection.
6. **Accurate Word & Character Counting:**
    - Consistent counting using `mb_strlen` for characters and regex/`str_word_count` that handles unicode and strip tags cleanly.
    - Live updates to current scene counts and project total.

---

## 2. Implementation Scope (Backend-First, Frontend-Second)

### Step 1: Backend Hardening in `Workspace.php`

- **Robust Auto-save & Flush:**
    - Before switching scene (`selectScene`), flush any pending dirty content of the currently active scene if valid.
    - Implement `$saveState` property: `'idle'`, `'saving'`, `'saved'`, `'error'`.
    - Add explicit server-side validation on scene and chapter fields:
        - `editorTitle`: `required|string|max:255`
        - `editorStatus`: `in:idea,outline,draft,revised,finished`
        - `editorImportance`: `integer|between:1,5`
        - `editorPovCharacterId`: must exist in `novel_characters` for this novel or null.
        - `editorSettingId`: must exist in `novel_settings` or franchise settings for this novel or null.
        - `editorStorylineIds`: must belong to `storylines` where `novel_id === $this->novel->id`.
- **Chapter & Scene Management Methods:**
    - `updateChapter(int $chapterId, string $title)`
    - `updateScene(int $sceneId, string $title)`
    - `moveScene(int $sceneId, string $direction)` (up/down order within chapter)
    - `deleteSelectedScene(int $sceneId)` (with DB transaction)
    - `deleteSelectedChapter(int $chapterId)` (with DB transaction)

### Step 2: Frontend Polish in `workspace.blade.php`

- Structure panel:
    - Add chapter rename and scene rename quick action.
    - Show active scene indicator clearly.
    - Display scene word count and status badge in tree.
- Writing surface:
    - Clear save state indicator with icon (`Saving...`, `Saved at 20:05`, `Error saving`).
    - Word count, character count, and reading time estimation.
    - Target word progress bar.
    - Keyboard shortcut hints (e.g., Ctrl+S / Cmd+S).
- Inspector panel:
    - Validated select dropdowns scoped to current novel's characters, locations, storylines.
    - Validation error feedback.

### Step 3: Comprehensive Automated Tests

- Test ownership verification: user A cannot edit user B's scene or chapter.
- Test cross-novel relationship injection prevention (cannot attach character/location from novel B to scene in novel A).
- Test switching scenes saves pending content automatically.
- Test chapter and scene deletion transactions.
- Test word and character count calculations.
