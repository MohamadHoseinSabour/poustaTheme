---
name: pousta-session-handoff
description: Resume, pause, or transfer Pousta project work across agent sessions while preserving phase authorization and a verified checkpoint.
---

# Pousta session handoff

## Start or resume

1. Locate the theme Git root. Read `AGENTS.md`, `docs/handoff.md`, `docs/project-contract.md`, `.specify/memory/constitution.md` and the active Spec Kit spec, plan and tasks. Read relevant skill, toolchain and quality documentation as needed.
2. Compare `git status --short --branch`, `git diff`, `git diff --cached` and recent log with the checkpoint. Verify only the tools needed for the authorized task. Preserve unknown changes; never reset, stash or blindly pull.
3. Report the phase, last completed and active task, authorized next action and missing prerequisites. A review gate or absent authorization means stop. READY FOR REVIEW is not approval.
4. Search for existing capabilities with Serena or `rg` before adding symbols; implement only the authorized scope and run meaningful checks.

## Pause or finish

Record actual progress, interruptions, blockers and test results in `docs/handoff.md`; reconcile Spec Kit task checks with evidence. Update other docs only when relevant. Review staged paths and content for secrets and licensing, then commit and push only authorized work. Record local-only state if this cannot be done safely. Never merge, self-approve or start a later phase without explicit approval. Keep the checkpoint current on every correction and transfer.
