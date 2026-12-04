# Phase 4F — Timeline & Chronology Sequencer Roadmap

**Target Project:** `C:\code-projects\novel-book-maker`
**Stack:** Laravel 13, Livewire 4, PHP 8.3+, Tailwind CSS 4, Alpine.js, Vite 8
**Baseline Test Status:** 34 tests passing, 125 assertions (100% clean baseline).

---

## 1. Existing Architecture & Relationships Audit

### A. Core Models & Tables Verified

1. **`Timeline` (`timelines`)**
    - Belongs to `Franchise` (`franchise_id`).
    - Enhanced with `novel_id` (nullable, foreign key to `novels`), and `scope` (`'novel'` or `'franchise'`).
    - Fields: `name`, `slug`, `description`, `scope`, `franchise_id`, `novel_id`.
    - Has many: `events` (`TimelineEvent`).
2. **`TimelineEvent` (`timeline_events`)**
    - Belongs to `Timeline` (`timeline_id`) and `Event` (`event_id`).
    - Enhanced with `scene_id` (nullable, foreign key to `scenes`), `storyline_id` (nullable, foreign key to `storylines`), `importance` (`'major'`, `'normal'`, `'minor'`), `notes`.
    - Fields: `timeline_id`, `event_id`, `date_label`, `sort_order`, `scene_id`, `storyline_id`, `importance`, `notes`.
    - Belongs to `Event`, `Timeline`, `Scene` (nullable), `Storyline` (nullable).
3. **`Event` (`events`)**
    - Belongs to `Franchise` (`franchise_id`).
    - Belongs to many: `characters` (`event_characters`), `locations` (`event_locations` -> `settings`).
    - Fields: `name`, `slug`, `description`, `franchise_id`.
4. **`Scene` (`scenes`)**
    - Enhanced with `event_id` (nullable, foreign key to `events`).
    - Belongs to `Chapter`.
    - Has `pov_character_id`, `setting_id`, and many-to-many `storylines`.
5. **Manuscript & Non-Linear Storytelling:**
    - In-universe chronological order is governed by `date_label` and `sort_order` in `timeline_events`.
    - Manuscript reading order is governed by chapter `sort_order` and scene `sort_order`.
    - Manipulating timeline events never modifies chapter or scene ordering.

---

## 2. Identified Capabilities & Scope Decisions

### What Exists

- Complete database schema and Eloquent models for timelines, timeline events, franchise events, event-characters, and event-locations.
- Safe, non-destructive migration `2026_11_13_003614_enhance_timelines_and_events_for_novel_chronology` connecting timelines to novels, timeline events to scenes & storylines, and scenes to events.
- All 34 existing automated tests continue passing with zero regressions.

### What Is Missing for Phase 4F

1. **Timeline Workspace Tab (`timeline`):**
    - Dedicated tab in the Novel Workspace tab bar with icon `fa-timeline` / `fa-clock-rotate-left`.
    - Responsive chronological view (visual interactive timeline axis + detailed card sequencer).
    - Real-time search by event title/description, and filter by timeline, importance, character, or storyline.
2. **Timeline Management:**
    - Create, edit, and delete timelines scoped to the novel (or franchise).
    - Selector to switch between novel-specific timelines and franchise-wide historical timelines.
3. **Event Management:**
    - Create new canonical events with title, date label, description, importance, and associations (characters, location).
    - Associate existing franchise events with the active timeline.
    - Adjust chronological position (`sort_order`, `date_label`).
    - Link timeline events to manuscript scenes and storylines.
4. **Two-Way Narrative Navigation:**
    - From Timeline: Click a linked scene to jump directly into the Manuscript Editor for that scene.
    - From Manuscript Editor: Display associated historical event with direct link to view in Timeline.

---

## 3. Data Ownership & Security Boundaries

- Timelines belong to `Franchise` (`franchise_id`) and optionally `Novel` (`novel_id`).
- All timeline and event mutations enforce `$this->authorize('update', $this->novel);`.
- All entity associations enforce `franchise_id === $this->novel->franchise_id`.
- Scene links verify that the scene belongs to the active novel.
- Removing an event from a timeline removes the `timeline_events` sequence record while keeping the canonical `Event` intact.

---

## 4. Implementation Plan

1. **Eloquent Model Relationships:**
    - Update `app/Models/Timeline.php` (add `novel()` relationship).
    - Update `app/Models/TimelineEvent.php` (add `event()`, `scene()`, `storyline()` relationships).
    - Update `app/Models/Scene.php` (add `event()` relationship).
    - Update `app/Models/Novel.php` (add `timelines()` relationship).
2. **Workspace Livewire Backend (`Workspace.php`):**
    - Public properties for timeline state:
        - `public ?int $selectedTimelineId = null;`
        - `public string $timelineSearch = '';`
        - `public string $timelineImportanceFilter = 'all';`
        - `public string $timelineSortDirection = 'asc';`
        - Modal states: `showNewTimelineModal`, `showEditTimelineModal`, `showNewEventModal`, `showAttachEventModal`.
        - Event form fields: `newEventTitle`, `newEventDateLabel`, `newEventDescription`, `newEventImportance`, `newEventSceneId`, `newEventStorylineId`, `newEventCharacterIds`, `newEventSettingId`.
    - Methods:
        - `selectTimeline(int $timelineId)`
        - `createTimeline()`
        - `updateTimeline()`
        - `deleteTimeline(int $timelineId)`
        - `createTimelineEvent()`
        - `deleteTimelineEvent(int $timelineEventId)`
        - `moveTimelineEvent(int $timelineEventId, string $direction)`
    - Assembly of timeline data in `render()`.
3. **Workspace Blade View (`workspace.blade.php`):**
    - Add Timeline tab button to the workspace tab bar.
    - Implement `TAB: TIMELINE & CHRONOLOGY SEQUENCER`.
    - Render horizontal/vertical chronological axis with importance badges, date tags, character avatars, and scene pills.
    - Modals for creating timelines and events.
4. **Automated Feature Tests (`NovelWorkspaceTest.php`):**
    - Test viewing timelines and events.
    - Test timeline creation and deletion.
    - Test event creation with custom date labels and scene linking.
    - Test chronological sorting and order manipulation.
    - Test non-linear chronology does not alter chapter/scene reading order.
    - Test unauthorized mutation rejections.
5. **Verification & Quality Gates:**
    - `php artisan test`
    - `npm run build`
    - `.\vendor\bin\pint.bat`
