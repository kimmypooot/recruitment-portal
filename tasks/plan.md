# Implementation Plan: HRMPSB Pipeline UI Enhancements

## Overview
This plan covers all 10 major enhancements to enrich the HRMPSB recruitment pipeline UI:
1. Pipeline Kanban Board — drag-and-drop applicant cards across stages
2. Applicant Heatmap Matrix — visual grid of applicants × stages with pass/fail/pending
3. Unified Applicant Context Drawer — available on every stage page
4. Bulk Actions Toolbar — multi-select operations for Secretariat
5. Real-Time Presence — WebSocket-based collaborator awareness
6. Keyboard-First Evaluation Forms — full accessibility polish
7. Stage Transition Toasts — broadcast notifications on stage locks
8. Mobile Card View — responsive table ↔ card toggle
9. Breadcrumbs + Deep Linking — navigational context
10. Export Buttons — CSV/Excel/PDF on every results page

Plus visual polish: semantic color tokens, interactive timeline, animated progress rings, toggle chips, expandable deliberation rows.

## Architecture Decisions
- **Incremental delivery**: Each enhancement is a vertical slice (backend API + frontend component + integration)
- **Reuse existing patterns**: Follow `VacancyBanner`, `ApplicantProfileDrawer`, `HrmpsbLayout` conventions
- **Pinia stores**: New stores for `pipelineBoard`, `heatmap`, `presence`, `toast-broadcast`
- **WebSocket**: Use Laravel Echo/Pusher for real-time presence and broadcasts (fallback to polling)
- **Semantic CSS variables**: Define in `resources/css/app.css` for stage theming
- **Component library**: New components in `resources/js/Components/Hrmpsb/` and `resources/js/Components/UI/`

## Task List

### Phase 1: Foundation & Infrastructure

#### Task 1: Semantic Color Token System for Pipeline Stages
**Description:** Define CSS custom properties for each pipeline stage (pre-assessment, qs, twe, cbwe, bei, eopt, background, deliberation, appointing-authority) with consistent light/dark mode support. Replace ad-hoc color classes across all HRMPSB pages.

**Acceptance criteria:**
- [ ] CSS variables defined in `resources/css/app.css` for `--stage-{key}-primary`, `--stage-{key}-light`, `--stage-{key}-dark`, `--stage-{key}-text`
- [ ] All HRMPSB pages use semantic tokens instead of hardcoded colors
- [ ] Light/dark mode works correctly
- [ ] Build succeeds: `npm run build`

**Dependencies:** None
**Files:** `resources/css/app.css`, all HRMPSB Vue pages
**Scope:** Medium

#### Task 2: Pipeline Stage API Enhancement — Single Endpoint for Full Pipeline Data
**Description:** Create `/api/hrmpsb/vacancies/{vacancy}/pipeline-full` returning all stage data for all applicants in one response (for Kanban/Heatmap). Include: stage flags, applicant list with all scores, evaluator status, lock status.

**Acceptance criteria:**
- [ ] New endpoint in `HrmpsbController::pipelineFull()`
- [ ] Returns structured data: `{ vacancy, stages[], applicants[], flags }`
- [ ] Includes all evaluation scores per applicant per stage
- [ ] Respects conflict-of-interest and role authorization
- [ ] Tests pass: `php artisan test --filter PipelineFull`

**Dependencies:** None
**Files:** `app/Http/Controllers/HrmpsbController.php`, `routes/api.php`
**Scope:** Medium

#### Task 3: Pinia Store for Pipeline Board State
**Description:** Create `stores/pipelineBoard.js` managing: selected vacancy, applicants with stage positions, drag state, filters, column order.

**Acceptance criteria:**
- [ ] Store with actions: `load(vacancyId)`, `moveApplicant(applicantId, fromStage, toStage)`, `setFilters()`, `refresh()`
- [ ] Reactive computed: `columns` (stage definitions), `applicantsByStage`
- [ ] Persists column order to localStorage
- [ ] Unit tests for store logic

**Dependencies:** Task 2
**Files:** `resources/js/stores/pipelineBoard.js`
**Scope:** Small

### Checkpoint: Foundation
- [ ] All tests pass
- [ ] Build succeeds
- [ ] CSS tokens working across pages

---

### Phase 2: Core Visualizations

#### Task 4: Pipeline Kanban Board Page
**Description:** New page `/hrmpsb/pipeline/{vacancy}` with drag-and-drop columns for each pipeline stage. Applicant cards show token, current stage badge, key scores, document completeness. Click card → opens unified context drawer.

**Acceptance criteria:**
- [ ] Route in `web.php`: `/hrmpsb/pipeline/{vacancy}` with `pipeline-stage:pre-assessment` middleware (accessible from start)
- [ ] Page component `Pages/Hrmpsb/PipelineBoard.vue`
- [ ] Uses `@vueuse/core` `useDraggable` or `vuedraggable` for DnD
- [ ] Columns: Pre-Assessment, QS, TWE, CBWE, BEI, EOPT, Background, Deliberation, AA Decision
- [ ] Cards: blind token, status chip, top scores, document icons, conflict indicator
- [ ] Drag between columns updates backend via `PATCH /api/hrmpsb/applications/{id}/stage` (new endpoint)
- [ ] Real-time updates via broadcast (Task 9)
- [ ] Keyboard accessible: Tab to card, Enter to open drawer, Arrow keys to move

**Dependencies:** Task 2, Task 3
**Files:** `resources/js/Pages/Hrmpsb/PipelineBoard.vue`, `routes/web.php`, `app/Http/Controllers/HrmpsbController.php`
**Scope:** Large

#### Task 5: Applicant Heatmap Matrix Component
**Description:** Reusable component `Components/Hrmpsb/ApplicantHeatmap.vue` showing grid: rows = applicants, columns = stages. Cells colored: green (pass), red (fail), amber (pending), gray (not reached). Hover tooltip with score details. Click cell → navigate to stage page for that applicant.

**Acceptance criteria:**
- [ ] Component accepts `applicants[]`, `stages[]`, `scores[][]` props
- [ ] Responsive: horizontal scroll on mobile, sticky first column (applicant token)
- [ ] Color legend with counts
- [ ] Filter by stage, status, evaluator
- [ ] Export button (CSV) — delegates to Task 14
- [ ] Used in: PipelineBoard (summary view), Deliberation page, AA Decisions page

**Dependencies:** Task 2
**Files:** `resources/js/Components/Hrmpsb/ApplicantHeatmap.vue`
**Scope:** Medium

#### Task 6: Unified Applicant Context Drawer
**Description:** Enhanced `ApplicantProfileDrawer` available on ALL stage pages via header button. Shows: documents, profile, ALL stage scores history, remarks, conflict status, evaluator assignments. Tabbed interface: Documents | Profile | Scores | History | Conflicts.

**Acceptance criteria:**
- [ ] Refactored `Components/Hrmpsb/ApplicantProfileDrawer.vue` with tabbed layout
- [ ] New API endpoint: `/api/hrmpsb/applications/{id}/full-context` returning all data
- [ ] Button in `VacancyBanner` slot and stage page headers
- [ ] Keyboard focus trap, ESC to close, focus return to trigger
- [ ] Loads progressively: header → documents → scores → profile
- [ ] "Open in new tab" for each stage page

**Dependencies:** Task 2
**Files:** `resources/js/Components/Hrmpsb/ApplicantProfileDrawer.vue`, `app/Http/Controllers/HrmpsbController.php`
**Scope:** Medium

### Checkpoint: Core Visualizations
- [ ] Kanban board loads and drag-drop works
- [ ] Heatmap renders correctly on multiple pages
- [ ] Context drawer opens from all stage pages
- [ ] All tests pass

---

### Phase 3: Productivity Features

#### Task 7: Bulk Actions Toolbar (Secretariat)
**Description:** Multi-select checkboxes on Applicants, QS Evaluation, Exam Results, BEI Rating pages. Floating toolbar appears with: Lock All, Schedule All, Remind All, Export All, Download Requirements. Role-gated to secretariat/hr-chief/admin.

**Acceptance criteria:**
- [ ] Selection state in Pinia store `stores/bulkActions.js`
- [ ] Toolbar component `Components/Hrmpsb/BulkActionsToolbar.vue`
- [ ] API endpoints: `POST /api/hrmpsb/bulk/lock-qs`, `/bulk/schedule-exam`, `/bulk/remind`, `/bulk/export`
- [ ] Progress modal for long-running operations
- [ ] Toast notifications on completion
- [ ] Integrated into: Applicants, QsEvaluation, ExamResults, BeiRating, CbweRating pages

**Dependencies:** Task 2
**Files:** `resources/js/stores/bulkActions.js`, `resources/js/Components/Hrmpsb/BulkActionsToolbar.vue`, `app/Http/Controllers/HrmpsbController.php`
**Scope:** Large

#### Task 8: Real-Time Presence & Collaboration
**Description:** WebSocket (Laravel Echo + Pusher) showing: who's viewing which applicant, who's editing which evaluation, live cursor positions in textareas. Presence badges in Kanban cards, drawer header, evaluation forms.

**Acceptance criteria:**
- [ ] Echo setup in `bootstrap.js` / `resources/js/app.js`
- [ ] Presence channel: `hrmpsb.vacancy.{vacancyId}`
- [ ] Events: `EvaluatorJoined`, `EvaluatorLeft`, `EvaluationStarted`, `EvaluationSaved`
- [ ] Component `Components/Hrmpsb/PresenceIndicators.vue` — avatar stack with tooltips
- [ ] "J. Dela Cruz is rating this applicant" banner in evaluation forms
- [ ] Fallback to 30s polling if WebSocket unavailable
- [ ] Admin can see all presence in dashboard

**Dependencies:** Task 4 (Kanban for presence UI)
**Files:** `resources/js/app.js`, `resources/js/Components/Hrmpsb/PresenceIndicators.vue`, `app/Events/`, `routes/channels.php`
**Scope:** Large

#### Task 9: Stage Transition Broadcasts
**Description:** When Secretariat locks a stage (QS, CBWE, BEI, Background, Deliberation), broadcast event to all evaluators on that vacancy. Toast notification: "QS Locked — CBWE Rating now available" with link to next stage.

**Acceptance criteria:**
- [ ] Events: `StageLocked { stage, vacancyId, lockedBy }`
- [ ] Listener in `HrmpsbLayout` / `usePipelineStage` composable
- [ ] Toast with action button: "Go to CBWE Rating"
- [ ] Auto-refresh stage flags in sidebar navigation
- [ ] Works across browser tabs

**Dependencies:** Task 8 (WebSocket infrastructure)
**Files:** `app/Events/StageLocked.php`, `resources/js/composables/usePipelineStage.js`, `resources/js/stores/auth.js`
**Scope:** Medium

### Checkpoint: Productivity Features
- [ ] Bulk actions work on all relevant pages
- [ ] Presence indicators visible
- [ ] Stage lock toasts appear in real-time
- [ ] All tests pass

---

### Phase 4: Accessibility & Mobile

#### Task 10: Keyboard-First Evaluation Forms Audit & Fix
**Description:** Full accessibility pass on: QsEvaluation, CbweRating, BeiRating, ExamResults, Deliberation, Eopt pages. Ensure: logical Tab order, arrow key navigation for radio groups, Enter/Space activation, focus indicators, ARIA labels, focus traps in modals/drawers, screen reader announcements for dynamic content.

**Acceptance criteria:**
- [ ] All interactive elements reachable via keyboard
- [ ] Radio groups: Arrow Up/Down to navigate, Enter to select
- [ ] Score buttons (1-5): Arrow Left/Right, Enter to select
- [ ] Modals/drawers: focus trap, ESC closes, focus returns to trigger
- [ ] Live regions for: validation errors, save confirmations, lock warnings
- [ ] axe-core scan passes (WCAG 2.2 AA)
- [ ] Documented in `ACCESSIBILITY.md`

**Dependencies:** None (can start anytime)
**Files:** All HRMPSB evaluation Vue pages, `resources/js/Components/UI/BaseModal.vue`
**Scope:** Large

#### Task 11: Mobile Card View for Data Tables
**Description:** Responsive table ↔ card toggle on: Applicants, ExamResults, Deliberation, QsResults, BeiRating (secretariat view), AaDecisions. Cards show same data in stacked layout with primary actions.

**Acceptance criteria:**
- [ ] Composable `useTableCardToggle()` managing viewport + user preference
- [ ] Component `Components/UI/ResponsiveTable.vue` with slot-based rows
- [ ] Card layout: token/name, status, key metrics, action buttons
- [ ] Persists preference to localStorage per page
- [ ] Smooth transition between modes

**Dependencies:** None
**Files:** `resources/js/composables/useTableCardToggle.js`, `resources/js/Components/UI/ResponsiveTable.vue`, affected pages
**Scope:** Medium

#### Task 12: Breadcrumbs + Deep Linking
**Description:** Breadcrumb component `Components/UI/Breadcrumbs.vue` showing: Home > HRMPSB > Dashboard > Vacancy AO II > QS Evaluation. Each segment clickable. URL structure supports deep linking: `/hrmpsb/qs-evaluation/123?applicant=456` opens drawer automatically.

**Acceptance criteria:**
- [ ] Breadcrumb component with dynamic segments from route meta
- [ ] Route meta `breadcrumb` defined in `web.php` for each HRMPSB route
- [ ] Deep link query params: `?applicant=`, `?stage=`, `?tab=`
- [ ] `useDeepLink` composable handles opening drawer/tab on mount
- [ ] Integrated in all stage pages and Kanban board

**Dependencies:** None
**Files:** `resources/js/Components/UI/Breadcrumbs.vue`, `resources/js/composables/useDeepLink.js`, `routes/web.php`, all HRMPSB pages
**Scope:** Medium

### Checkpoint: Accessibility & Mobile
- [ ] axe-core passes on all pages
- [ ] Mobile card view works
- [ ] Breadcrumbs navigate correctly
- [ ] Deep links open correct context

---

### Phase 5: Export & Reporting

#### Task 13: Export Buttons on All Results Pages
**Description:** Add "Export" dropdown (CSV, Excel, PDF) to: QsResults, ExamResults, CbweRating, BeiRating, Eopt, BackgroundCheck, Deliberation, AaDecisions. Uses `maatwebsite/excel` (already installed) for Excel, DomPDF for PDF.

**Acceptance criteria:**
- [ ] Component `Components/Hrmpsb/ExportDropdown.vue`
- [ ] API endpoints: `GET /api/hrmpsb/vacancies/{vacancy}/export/{stage}?format=csv|xlsx|pdf`
- [ ] Exports respect filters, column selection, anonymization settings
- [ ] PDF uses existing form views (`resources/views/forms/`)
- [ ] CSV/Excel include all visible columns + metadata
- [ ] Loading state with progress for large exports

**Dependencies:** Task 2
**Files:** `resources/js/Components/Hrmpsb/ExportDropdown.vue`, `app/Http/Controllers/HrmpsbController.php`, `app/Exports/`
**Scope:** Medium

#### Task 14: Comparative Assessment Result Enhancement
**Description:** Improve CAR generation at deliberation: richer PDF with heatmap, score distributions, rank justification, signature blocks. Add "Preview CAR" button before generating.

**Acceptance criteria:**
- [ ] Enhanced PDF template in `resources/views/forms/comparative-assessment.blade.php`
- [ ] Preview modal shows rendered HTML before PDF generation
- [ ] Includes: heatmap mini-chart, score distribution charts (Chart.js), individual score breakdowns
- [ ] Digital signature placeholder (PNPKI stub)

**Dependencies:** Task 13
**Files:** `resources/views/forms/comparative-assessment.blade.php`, `app/Services/FormGeneratorService.php`
**Scope:** Medium

### Checkpoint: Export & Reporting
- [ ] Export works on all pages
- [ ] CAR preview and generation enhanced
- [ ] All tests pass

---

### Phase 6: Visual Polish

#### Task 15: Interactive VacancyBanner Timeline
**Description:** Enhance `VacancyBanner` stepper: hover stage → tooltip with criteria/blurb, click → navigate, show "days in stage", animated progress rings per stage, current stage pulse animation.

**Acceptance criteria:**
- [ ] Tooltip with stage details on hover (replaces current title)
- [ ] Clickable stages navigate to that stage page
- [ ] "X days in stage" badge for current stage
- [ ] Animated progress ring (SVG stroke-dashoffset) per stage
- [ ] Pulse animation on current stage indicator
- [ ] Respects `prefers-reduced-motion`

**Dependencies:** Task 1 (color tokens)
**Files:** `resources/js/Components/Hrmpsb/VacancyBanner.vue`
**Scope:** Medium

#### Task 16: Toggle Chips for Evaluation Forms
**Description:** Replace radio buttons in QS Evaluation, CBWE Rating, BEI Rating with toggle chips: "Meets" / "Does Not Meet" with haptic-like click animation. Running score summary sticky at bottom.

**Acceptance criteria:**
- [ ] Component `Components/UI/ToggleChipGroup.vue`
- [ ] Used in: QsEvaluation, CbweRating, BeiRating
- [ ] Keyboard accessible (Arrow keys, Enter)
- [ ] Visual feedback: scale on press, color transition
- [ ] Running average/summary sticky footer

**Dependencies:** Task 1
**Files:** `resources/js/Components/UI/ToggleChipGroup.vue`, `Pages/Hrmpsb/QsEvaluation.vue`, `Pages/Hrmpsb/CbweRating.vue`, `Pages/Hrmpsb/BeiRating.vue`
**Scope:** Medium

#### Task 17: Expandable Deliberation Rows
**Description:** Deliberation table rows expand on click → side panel with full score history, documents, remarks, evaluator breakdown. Replaces need to open separate drawer.

**Acceptance criteria:**
- [ ] Click row → slides in right panel (like drawer but inline)
- [ ] Shows: all stage scores, evaluator details, document links, deliberation history
- [ ] Panel width: 50% on desktop, full on mobile
- [ ] Keyboard: Enter to expand, ESC to collapse
- [ ] Multiple rows can be expanded for comparison

**Dependencies:** Task 6 (context drawer data)
**Files:** `resources/js/Pages/Hrmpsb/Deliberation.vue`, `resources/js/Components/Hrmpsb/DeliberationExpansionPanel.vue`
**Scope:** Medium

### Checkpoint: Visual Polish
- [ ] All visual enhancements implemented
- [ ] Animations respect reduced motion
- [ ] Consistent theming across pages
- [ ] Build succeeds

---

## Risks and Mitigations

| Risk | Impact | Mitigation |
|------|--------|------------|
| WebSocket/Pusher not configured in production | High | Polling fallback implemented; feature flag to disable real-time |
| Drag-and-drop library conflicts with Inertia | Medium | Use `@vueuse/core` `useDraggable` (no external deps) |
| Large exports timeout | Medium | Queue exports, notify via email when ready |
| Accessibility audit reveals deep issues | High | Start Task 10 early; fix incrementally |
| Mobile performance with heatmap/kanban | Medium | Virtual scrolling, lazy load images |
| Breaking changes to existing API contracts | Medium | Version API endpoints; maintain backward compatibility |

## Open Questions
1. **Pusher credentials**: Are `PUSHER_APP_ID`, `PUSHER_KEY`, `PUSHER_SECRET`, `PUSHER_CLUSTER` configured in `.env`?
2. **Queue worker**: Is `queue:work` running in production for async exports/broadcasts?
3. **Chart.js**: Add as dependency for heatmap mini-charts in CAR?
4. **vuedraggable vs @vueuse/core**: Prefer zero-dep `@vueuse/core` for DnD?
5. **Stage transition API**: Should `PATCH /applications/{id}/stage` allow moving backward (re-open)? Currently pipeline is forward-only.

---

## Next Steps
1. Confirm Pusher/queue setup (Open Question 1, 2)
2. Start Task 1 (CSS tokens) — foundation for all visual work
3. Start Task 2 (pipeline-full API) — data layer for Kanban/Heatmap
4. Start Task 10 (accessibility audit) — can run in parallel