# Tasks: P00 Environment and Project Bootstrap

Tasks use Spec Kit IDs and retain the owner's P00-T01–T07 grouping. A checked item denotes the specific evidence listed, not phase approval. One writer owns the branch.

## Setup and foundation

- [x] T001 Inspect root, existing Git and remote safely; record base in `docs/environment.md` (P00-T01/T03; FR-001/003).
- [x] T002 Seed the empty main branch with safe files and create the phase branch in `README.md` and `.gitignore` (P00-T03; FR-003).
- [x] T003 Initialize Spec Kit and resolve its templates; establish `.specify/memory/constitution.md` and `AGENTS.md` (P00-T04; FR-004).

## User Story 1: Safe discovery

**Independent test**: Compare the redacted site and reference inventories with read-only command results.

- [x] T004 [US1] Record local WP, WooCommerce, PHP, database and URL checks in `docs/environment.md` (P00-T01; FR-001).
- [x] T005 [US1] Inventory nine HTML files and eight WOFF weights with hashes and distribution limits in `docs/reference-inventory.md` (P00-T02; FR-002).
- [x] T006 [US1] Classify high-level external resources, repeated component cues and prototype interactions in `docs/reference-inventory.md` (P00-T02; FR-002).

## User Story 2: Shared tooling

**Independent test**: Resolve the phase artifacts, inspect the installed skills and run isolated tool smoke tests.

- [x] T007 [US2] Record shared requirements and implementation boundaries in `docs/project-contract.md` and `specs/000-phase-00/spec.md` (P00-T04; FR-004).
- [x] T008 [US2] Record the scope-limited execution plan in `specs/000-phase-00/plan.md` (P00-T04; FR-004).
- [x] T009 [US2] Install selected pinned official skills and verify Codex discovery in `docs/toolchain.md` (P00-T05; FR-005).
- [ ] T010 [US2] Verify actual Antigravity skill discovery and MCP connection or record the exact client limitation in `docs/toolchain.md` (P00-T05; FR-005/006).
- [x] T011 [US2] Configure Serena and test a PHP symbol via Codex MCP in `.codex/config.toml` and `docs/toolchain.md` (P00-T05; FR-006).
- [x] T012 [US2] Configure and test a deliberate duplicate with `.jscpd.json` and `docs/toolchain.md` (P00-T05; FR-006).
- [x] T013 [US2] Install and smoke-test PHP and browser tools with configs and lockfiles in `composer.lock`, `package-lock.json` and `docs/quality-gates.md` (P00-T06; FR-007).
- [x] T014 [US2] Record a lightweight future CI and network-audit plan in `docs/quality-gates.md` (P00-T06; FR-007).

## User Story 3: Reviewer handoff

**Independent test**: Verify the draft PR, commit ancestry, tracked-file audit and acceptance evidence.

- [x] T015 [US3] Publish logical task commits and a draft PR from the phase branch; record the base and PR in `docs/handoff.md` (P00-T03/T07; FR-003/009).
- [x] T016 [US3] Audit tracked paths and common credential patterns; record the limits in `docs/reports/phase-00.md` (P00-T07; FR-008).
- [x] T017 [US3] Update all A01–A11 evidence, known gaps, tests and handoff in `docs/reports/phase-00.md` and `docs/handoff.md` (P00-T07; FR-009).
- [x] T018 [US3] Commit and push P00 evidence, verify remote SHA and stop for independent review using `docs/handoff.md` (P00-T07; FR-003/009).

## Dependencies and delivery

T001–T003 precede the story work. US1 supplies environment and rights evidence used by US2 and US3; US2's smoke results feed US3. T016–T018 follow all independent checks. Independent read-only inventory and tool investigations can be performed separately, but no parallel writers alter the branch. No later product phase is included.

## Reviewer correction 01

- [x] C01 Protect existing theme-local development files with Apache rules and verify actual GET markers and site baseline; see `docs/reports/phase-00.md`.
- [x] C02 Replace the incompatible active project skill selection with validated Pousta-specific classic theme guidance and document the versioned source check; see `docs/toolchain.md`.
- [ ] C03 Verify actual Antigravity IDE skill discovery and Serena connection only when the owner supplies authenticated access; deferred by owner. T010 remains open.
- [x] C04 Record correction evidence and review gate in `docs/reports/phase-00.md` and `docs/handoff.md`; final commit SHA is verified externally to avoid self-reference.
