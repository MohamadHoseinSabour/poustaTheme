# Implementation Plan: P00 Environment and Project Bootstrap

**Branch**: `phase/00-environment-bootstrap` | **Spec**: [spec.md](spec.md) | **Status**: Draft, review pending

## Summary

Discover the existing local environment and references, establish a safe Git and Spec Kit baseline, test development tools and prepare a truthful reviewer handoff. No storefront, product architecture or business feature is implemented.

## Technical Context

- Windows/WAMP, PowerShell, Git and an existing local WordPress/WooCommerce site; exact observed versions are in `docs/environment.md`.
- Spec Kit, project-local PHP and Node development dependencies, pinned lockfiles, Serena MCP and locally installed agent skills are development-only.
- Local reference originals remain outside the webroot and public Git. CI must not require private assets or secrets.
- A separate Antigravity application was found; its live discovery and MCP connection still need client-side verification.

## Constitution Check

Phase boundary, source-of-truth, privacy, native platform, local frontend and honest-test principles apply. No product schema, page design, production integration or extra architecture is authorized in P00. Research is confined to tooling and environment; the generic Spec Kit plan's product data-model and external-interface artifacts do not apply to this bootstrap phase.

## Project Structure

`AGENTS.md`, `docs/`, `.specify/`, `specs/000-phase-00/`, scoped tool configs and lockfiles. Installed dependencies, local skills and caches remain ignored. The full project contract is `docs/project-contract.md`.

## Execution Order and Verification

1. Inspect repo, site and reference inputs without site mutations (FR-001, FR-002).
2. Verify remote and publish a minimal base, then use the P00 branch (FR-003).
3. Resolve Spec Kit templates and prepare shared phase artifacts (FR-004).
4. Install and smoke-test relevant skills, MCP and quality tools; preserve explicit client gaps (FR-005–FR-007).
5. Audit tracked changes, report acceptance evidence and push the draft PR; stop at review (FR-008, FR-009).

## Known Gaps

The Antigravity process has not yet verified skill discovery or its actual MCP connection; the installed WooCommerce skill targets a newer WC extension environment. Product-specific plans, data models and later-phase implementation are deliberately excluded.
