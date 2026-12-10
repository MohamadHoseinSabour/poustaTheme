# Pousta project instructions

Read `docs/project-contract.md` first, then the current phase spec, plan, tasks, and `docs/handoff.md`. The owner contract and explicit current phase override tool and skill advice. This is a classic WordPress / WooCommerce theme, not a second WordPress installation. English identifiers; concise Persian owner reports.

P00 is environment and tooling only. Do not implement theme pages, frontend components, product or checkout features, or enter P01+ without independent reviewer approval. Respect public-repository privacy, local asset licensing, security, native WP/WC APIs, visual fidelity, and self-hosted frontend requirements. Never commit secrets, proprietary references, unlicensed assets, dependency caches or local site data. Do not modify WordPress core, plugins or other themes. Preserve existing work. One writer per branch. Report actual test results and blockers; never self-approve.

Use shared `.specify/` and `specs/` for Codex and Antigravity. For resumption inspect `git status`, diff and log, current spec and handoff before changing anything. See `docs/toolchain.md` for verified tools and integration limits.

For P00 Spec Kit PowerShell commands in a fresh checkout, set `$env:SPECIFY_FEATURE_DIRECTORY = 'specs/000-phase-00'`; the generated `.specify/feature.json` pointer is machine-local and ignored. In Antigravity, verify Serena's active project is this theme root before using it.
