# Phase 4C: Premise & Story Development Discovery Audit, Plan, and Acceptance Criteria

**Date:** November 2026
**Module:** Progressive Narrative Planning (The Snowflake Method Inspiration)
**Primary Components:**

- `app/Livewire/Pages/Novels/Workspace.php`
- `resources/views/livewire/pages/novels/workspace.blade.php`
- `app/Models/Novel.php`

---

## 1. Discovery Audit Findings

### Existing Data Model

- **`novels` table columns (from migration `2026_11_12_110214_enhance_novels_and_scenes_for_manuskript_workflows.php`):**
    - `premise_one_sentence` (TEXT, nullable) -> **Stage 1: Logline**
    - `premise_one_paragraph` (TEXT, nullable) -> **Stage 2: Story Summary**
    - `premise_one_page` (LONGTEXT, nullable) -> **Stage 3: One-Page Synopsis**
    - `full_synopsis` (LONGTEXT, nullable) -> **Stage 4: Full Story Breakdown**
    - `target_words`, `blurb`, `genre`, `series_name`, `volume_number`
- **Model Relationships:**
    - `Novel` is linked to `chapters()`, `characters()`, `storylines()`, `settings()`, `themes()`, `genres()`.
- **Authorization:**
    - `NovelPolicy` gates `view` and `update` by checking `$novel->franchise->user_id === $user->id`.

### Identified Gaps in Current Implementation

1. **Flat Stacked Textareas:**
    - The current `premise` tab simply displays 4 vertical textareas without progressive flow, stage navigation, side-by-side reference, or revision tracking.
2. **Missing Reference Side-by-Side Context:**
    - In Manuskript, when editing Stage 2 (Paragraph Summary), Stage 1 (Sentence) is pinned above or beside it for immediate reference. When editing Stage 3 (Page Synopsis), both the Sentence and Paragraph are accessible.
3. **Missing Word & Character Counts per Stage:**
    - None of the 4 premise stages currently show word counts or recommended guidance.
4. **Lack of Autosave and Stage Switching:**
    - Edits in premise currently only save if the user clicks the explicit "Save Premise" button. Auto-saving with debouncing and visual indicators (`saving`, `saved`, `error`) should match the editor experience.
5. **Entity Connection Context:**
    - Authors should be able to view and link core cast members (Protagonist, Antagonist) and central storylines directly while shaping the premise.

---

## 2. Technical Architecture & Design Decisions

### A. Progressive Stage Navigation (Sub-Tabs / Stepper)

- Introduce a clean 4-stage stepper inside the `premise` tab:
    1. **Logline (1 Sentence)**: Focus on Protagonist, Inciting Incident, Goal, and Stakes. Target: ~25-50 words.
    2. **Summary (1 Paragraph)**: Setup, Major Turning Points, Climax, and Resolution. Target: ~150-250 words.
    3. **One-Page Synopsis**: Beginning, Middle, Ending, Character Decisions, and Key Revelations. Target: ~500-1000 words.
    4. **Story Breakdown (Full Narrative Development)**: Expanded plot points, subplots, character motivations, and thematic resolution.
- Provide both a **Step-by-Step Focus Mode** (with previous stage referenced in a side-by-side or collapsible card) and a **Full Document Mode** (overview of all 4 stages combined).

### B. Live Word Counting & Real-time Persistence

- Add debounced autosaving for premise inputs (`wire:model.live.debounce.800ms="premiseOneSentence"`, etc.).
- Add real-time word counting for each individual stage.

### C. Reference Panel (Progressive Continuity)

- When working on Stage 2, display Stage 1 (Logline) as a pinned reference card.
- When working on Stage 3, display Stage 1 & 2 as reference cards.
- When working on Stage 4, display Stages 1, 2, & 3.
- Allow copying or referencing text easily.

### D. Security & Data Integrity

- Server-side validation of string lengths matching database column limits.
- Authorize all mutations via `NovelPolicy`.
- Ensure updating an earlier stage never overwrites downstream content.
- Ensure manuscript chapters and scenes are never modified by premise operations.

---

## 3. Acceptance Criteria

1. All four stages (Logline, Summary, Synopsis, Breakdown) load and persist independently.
2. Live word counts calculate accurately per stage.
3. Stepper navigation allows seamless switching between progressive stages and all-stages view.
4. Previous stages are presented cleanly as context/reference cards for subsequent stages.
5. Auto-save persists premise changes reliably with visual status indication.
6. Updating an earlier stage preserves later stages without destructive overwrites.
7. Authorization blocks unauthorized users from reading or editing novel premises.
8. Automated tests verify independence, persistence, word counts, and non-destruction.
9. Vite assets build cleanly and Pint formatting passes.
