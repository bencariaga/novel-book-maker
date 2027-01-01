# Phase 5 — Import & Export Engine Implementation Plan

## 1. Baseline & Current Architecture Audit

- **Manuscript Export:** Currently exports all chapters/scenes to MD, TXT, HTML, and Word XML (`exportDocx()`).
    - _Gaps to fulfill:_ Selective export (all chapters vs selected chapters vs selected scenes), chapter numbering option, title page & document metadata options, real `.docx` packaging or clean standard formatting.
- **Manuscript Import:** Currently imports TXT/MD files, splitting on headings and `* * *`.
    - _Gaps to fulfill:_ Preview before committing (showing extracted chapters, scenes, word count estimate, filename/format info), validation, user-controlled chapter/scene creation (e.g. append to existing vs replace vs preview confirmation), malformed file handling, and temporary upload cleanup.
- **Novel Project Export (Backup):**
    - Needs structured, versioned JSON archive (`novel-book-maker-project-v1.json` or bundled ZIP).
    - Contains: Novel core fields, premise stages, narrative settings, metadata, chapters & scenes (including scene storylines, pov character, setting/location, status, word counts, sort orders), novel characters & pivot info, storylines, plot points, story arcs, novel settings & worldbuilding references, novel-scoped timelines and timeline events, themes, genres.
    - Excludes: Sensitive user tokens, passwords, sessions, or records outside the novel's scope. Canonical franchise references mapped by name/identifier rather than raw database IDs.
    - Archive-local chapter references use zero-based indexes into the exported chapter list. Character first/last chapter assignments and story-arc boundaries are restored against the imported chapters.
    - Themes and genres preserve their names and descriptions; themes also retain the novel-specific description. Story arcs preserve name/type/description, character roles, and chapter boundaries.
- **Novel Project Import (Restoration):**
    - Upload JSON/ZIP file.
    - Validate schema, version compatibility, and size.
    - Parse and preview contents (novel title, chapter count, scene count, characters count, storylines count, worldbuilding count).
    - Conflict Handling & Options:
        - Target: Restore into current novel (merge/append/update) OR import as a new novel within the current franchise.
        - Canonical resolution: match existing franchise entities (characters, settings, storylines) by name/slug without duplicating or corrupting; create missing novel-specific records.
    - Atomic transaction: entire import runs in `DB::transaction()`; rolls back completely on any error.
    - Authorization: Strict enforcement of `NovelPolicy` and user ownership.
- **UI / Workspace Integration:**
    - Modernize Tab 9 (`activeTab === 'export'` / 'Import / Export') inside Novel Workspace.
    - Sub-views/Sections:
        1. **Manuscript Export:** Format selector (Markdown, Plain Text, HTML Book, MS Word), Scope (Full Novel vs Chapter/Scene Selection), Options (Include Scene Titles, Chapter Numbering, Title Page, Blurb).
        2. **Manuscript Import:** File upload, Instant Extraction Preview (detected chapters/scenes table), Action (Append to Novel vs Replace/Create).
        3. **Project Backup & Export:** Download Complete Project Archive (`.json`).
        4. **Project Restore / Import:** Upload Project JSON, Schema validation & Preview card, Confirmation with conflict resolution strategy.

## 2. Implementation Steps

1. Enhance `ExportService`:
    - Support selective chapters (`chapter_ids`) and scenes (`scene_ids`).
    - Add options: `chapter_numbering`, `include_title_page`, `include_metadata`.
    - Add `exportProjectJson(Novel $novel): array` and JSON string generation.
2. Enhance `ImportService`:
    - Add `previewContent(string $rawText, string $filename): array` for manuscript preview without writing to DB.
    - Add `validateProjectJson(array $data): array` (schema check, version check, entity stats).
    - Add `importProject(Novel $targetNovel, array $data, array $options = []): array` within a database transaction.
3. Update `Workspace.php` Livewire Component:
    - Properties for export selections: `exportScope` ('all' | 'selected'), `exportChapterIds`, `exportIncludeNumbering`, `exportIncludeTitlePage`.
    - Properties for manuscript import preview: `manuscriptPreview` array, `importMode` ('append' | 'replace').
    - Properties for project export/import: `projectImportFile`, `projectPreview` array, `projectImportMode` ('merge' | 'overwrite_novel' | 'create_new_novel').
    - Methods: `analyzeManuscriptFile()`, `commitManuscriptImport()`, `cancelManuscriptImport()`, `handleProjectExport()`, `analyzeProjectFile()`, `commitProjectImport()`, `cancelProjectImport()`.
4. Update `workspace.blade.php`:
    - Clean, cohesive 2-column or tabbed interface for Manuscript I/O and Project Backup/Restore.
    - Interactive preview modals or inline preview accordions.
5. Automated Tests:
    - Add comprehensive tests in `tests/Feature/ImportExportTest.php`:
        - TXT, Markdown, HTML, Word XML exports with custom options (selective chapters, numbering, title page).
        - Manuscript file analysis and preview.
        - Manuscript import appending and preserving existing manuscript data.
        - Complete project export JSON schema and relationship containment.
        - Complete project import with relationship reconstruction, atomic rollback on failure, cross-user authorization defense, and conflict avoidance.
6. Verification & Quality Gates:
    - Run `php artisan test` (100% pass).
    - Run `npm run build` (clean Vite asset build).
    - Run `.\vendor\bin\pint.bat`.
