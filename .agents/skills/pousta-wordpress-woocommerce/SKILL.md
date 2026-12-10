---
name: pousta-wordpress-woocommerce
description: Guide authorized Pousta classic WordPress theme and WooCommerce development using native APIs, compatible hooks, security and project review gates.
---

# Pousta classic WordPress and WooCommerce workflow

This is project-owned guidance, not an official upstream skill. Read `AGENTS.md`, `docs/handoff.md`, `docs/project-contract.md` and the active phase specification first. Later features below require their own phase authorization.

- Use the [classic theme hierarchy](https://developer.wordpress.org/themes/classic-themes/basics/template-hierarchy/), WordPress template parts and hooks; search existing symbols first with Serena or `rg`.
- Follow the [WooCommerce classic theme handbook](https://developer.woocommerce.com/docs/theming/theme-development/classic-theme-developer-handbook/). Prefer hooks and declared theme support; override templates only when justified, compare against the installed WooCommerce template version and preserve extension hooks and notices. See [template structure](https://developer.woocommerce.com/docs/theming/theme-development/template-structure/).
- Use public WooCommerce product, order and cart APIs; verify HPOS compatibility against the installed versions. Preserve native cart, checkout, gateway, shipping, tax and extension flows; never implement a separate payment or shipping engine in the theme.
- For privileged operations enforce capability and nonce checks, validate and sanitize input, escape output by context and use prepared queries when necessary. Later consultation requests must be private; later mobile OTP must follow the contract's security and provider requirements. Do not implement either during P00.
- Maintain RTL, accessibility, reuse and local frontend assets; do not load remote assets by default. Consult `docs/quality-gates.md`, run meaningful scoped checks and record version-dependent assumptions. The installed local WooCommerce version is recorded in `docs/environment.md`; verify APIs and template versions again when implementing.
