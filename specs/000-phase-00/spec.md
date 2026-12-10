# Feature Specification: P00 Environment and Project Bootstrap

**Feature Branch**: `phase/00-environment-bootstrap`
**Created**: 2026-12-10
**Status**: Draft; independent review pending

## User Scenarios & Testing

### User Story 1 - Inspect the existing environment safely (Priority: P1)

As the owner, I need an accurate inventory of the local site and supplied references so later work starts from the real environment without changing existing site data.

**Independent test**: Re-run the documented read-only checks and compare their redacted results with `docs/environment.md` and `docs/reference-inventory.md`.

1. **Given** an existing local site, **when** it is inspected, **then** the site root, active theme, versions, database status, URLs and relevant WooCommerce configuration are reported without secrets or site mutations.
2. **Given** the supplied references and fonts, **when** they are inventoried, **then** their roles, hashes, missing assets and unresolved redistribution rights are recorded without publishing originals.

### User Story 2 - Prepare shared, verifiable development tooling (Priority: P1)

As a developer using Codex or Antigravity, I need shared phase artifacts and tested local tools so either agent can resume from the same contract and distinguish working integrations from unverified ones.

**Independent test**: Resolve Spec Kit artifacts, execute the documented isolated tool checks and inspect the named skill files; client-specific unverified results remain explicit.

1. **Given** the existing repository, **when** Spec Kit is initialized, **then** the constitution, phase specification, plan, tasks and canonical agent instructions share one source of truth.
2. **Given** installed development tools and skills, **when** their checks run, **then** actual versions, results, scope and client-specific gaps are recorded.

### User Story 3 - Review a safe P00 handoff (Priority: P1)

As an independent reviewer, I need a draft change with acceptance evidence so I can decide whether P00 is complete before any later phase starts.

**Independent test**: Inspect the branch, draft PR, tracked files, report and commit history; compare each acceptance status to evidence.

1. **Given** a completed logical task, **when** it is committed and pushed, **then** the public change excludes secrets, private references and unauthorized assets.
2. **Given** an incomplete check, **when** the phase report is prepared, **then** the check is marked blocked or not run and no review approval is implied.

### Edge Cases

- Preserve existing uncommitted work and stop Git mutations on conflicting histories.
- When a client or tool is unavailable or cannot be verified, record the failure and continue independent P00 work; do not claim success.
- Font use permission does not establish permission to redistribute binaries or embedded fonts in a public repository.
- A combined cart/checkout prototype is visual input only; the approved eventual flows use separate pages.

## Requirements

### Functional Requirements

- **FR-001**: Discover and record the actual theme root, local site, environment and safe scope. (A01, A02; P00-T01)
- **FR-002**: Inventory the nine references, supplied assets, missing inputs, rights and high-level external dependencies without publishing originals. (A03; P00-T02)
- **FR-003**: Establish a safe Git base, phase branch, reviewed commits and draft PR, or document an access blocker. (A04; P00-T03)
- **FR-004**: Provide the Spec Kit constitution and shared P00 spec, plan, tasks and agent handoff. (A05, A11; P00-T04)
- **FR-005**: Install relevant design, WordPress and WooCommerce skills and honestly record discovery and compatibility for both clients. (A06; P00-T05)
- **FR-006**: Configure Serena and jscpd with bounded project scope and verify actual symbol and duplicate detection or record exact blockers. (A07; P00-T05)
- **FR-007**: Verify available PHP and browser quality tools and document an appropriate future CI plan. (A08; P00-T06)
- **FR-008**: Audit tracked changes for secrets, unauthorized assets, private inputs and out-of-scope site changes. (A09, A10; P00-T07)
- **FR-009**: Record reproducible evidence, acceptance results, commits, remote and PR in a Persian report and stop for independent review. (A11; P00-T07)

### Key Entities

- **Environment evidence**: observed versions, URLs, status and redacted command results.
- **Reference inventory**: private relative input identifiers, hashes, intended roles and rights status.
- **Acceptance record**: criterion, actual status, evidence and unresolved work.

## Success Criteria

### Measurable Outcomes

- **SC-001**: All 11 acceptance criteria A01–A11 have a status and supporting evidence or explicit blocker.
- **SC-002**: All nine supplied HTML inputs and eight supplied font weights appear in the private-reference inventory with hashes.
- **SC-003**: Each installed required tool has a recorded version and an actual check, or a specific documented blocker.
- **SC-004**: Every published phase commit is traceable to the draft PR, with no private reference or unlicensed font binary in tracked files.
- **SC-005**: Zero storefront templates, product features, real transactions or later-phase implementations are added in P00.

## Assumptions

- Branch-per-phase and lightweight CI remain provisional workflow choices.
- Font use is owner-authorized; public redistribution remains unresolved and is not inferred.
- Later-phase requirements in the permanent contract are recorded as boundaries, not P00 implementation permission.
