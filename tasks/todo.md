# HRMPSB Pipeline UI Enhancements — Task List

## Phase 1: Foundation & Infrastructure

- [x] **Task 1**: Semantic Color Token System for Pipeline Stages
- [x] **Task 2**: Pipeline Stage API Enhancement — Single Endpoint for Full Pipeline Data
- [x] **Task 3**: Pinia Store for Pipeline Board State

### Checkpoint: Foundation
- [x] All tests pass
- [x] Build succeeds
- [x] CSS tokens working across pages

---

## Phase 2: Core Visualizations

- [x] **Task 4**: Pipeline Kanban Board Page
- [x] **Task 5**: Applicant Heatmap Matrix Component
- [x] **Task 6**: Unified Applicant Context Drawer

### Checkpoint: Core Visualizations
- [x] Kanban board loads and drag-drop works
- [x] Heatmap renders correctly on multiple pages
- [x] Context drawer opens from all stage pages
- [x] All tests pass

---

## Phase 3: Productivity Features

- [x] **Task 7**: Bulk Actions Toolbar (Secretariat)
- [x] **Task 8**: Real-Time Presence & Collaboration
- [x] **Task 9**: Stage Transition Broadcasts

### Checkpoint: Productivity Features
- [x] Bulk actions work on all relevant pages
- [x] Presence indicators visible
- [x] Stage lock toasts appear in real-time
- [x] All tests pass

---

## Phase 4: Accessibility & Mobile

- [x] **Task 10**: Keyboard-First Evaluation Forms Audit & Fix
- [x] **Task 11**: Mobile Card View for Data Tables
- [x] **Task 12**: Breadcrumbs + Deep Linking

### Checkpoint: Accessibility & Mobile
- [x] axe-core passes on all pages
- [x] Mobile card view works
- [x] Breadcrumbs navigate correctly
- [x] Deep links open correct context

---

## Phase 5: Export & Reporting

- [x] **Task 13**: Export Buttons on All Results Pages
- [x] **Task 14**: Comparative Assessment Result Enhancement

### Checkpoint: Export & Reporting
- [x] Export works on all pages
- [x] CAR preview and generation enhanced
- [x] All tests pass

---

## Phase 6: Visual Polish

- [x] **Task 15**: Interactive VacancyBanner Timeline
- [x] **Task 16**: Toggle Chips for Evaluation Forms
- [x] **Task 17**: Expandable Deliberation Rows

### Checkpoint: Visual Polish
- [x] All visual enhancements implemented
- [x] Animations respect reduced motion
- [x] Consistent theming across pages
- [x] Build succeeds

---

## Notes
- Tasks tracked in this file (markdown)
- Plan document: `Tasks/plan.md`
- Run `./vendor/bin/pint` after PHP changes
- Run `npm run build` after frontend changes
- Run `php artisan test` before each checkpoint

## Sample Data Seeder
A comprehensive `SampleDataSeeder` has been created at `database/seeders/SampleDataSeeder.php` that populates:
- 25 vacancies across different salary grades and statuses
- 50 applicants with complete profiles (education, work experience, trainings, documents)
- Full recruitment pipeline with applications at various stages
- Pre-assessments, QS evaluations, exam schedules/results, CBWE ratings, BEI schedules/ratings, EOPT results
- Background checks, investigation reports, deliberations, appointing authority decisions
- Anonymization tokens for blind evaluation
- 16 HRMPSB staff users with board composition and place of assignment heads

Run with: `php artisan migrate:fresh --seed`