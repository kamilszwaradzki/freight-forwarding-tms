# ADR 0006: Vuetify as the UI component library

Date: 2026-12-02
Status: accepted

## Context

The frontend started on PrimeVue. From version 5 PrimeVue is no longer MIT: it is under the PrimeUI License, needs a license key and shows an "Invalid PrimeUI License" notice without one. The free Community License depends on revenue and team size limits and has to be renewed every year. The last MIT version (4.5.5) gets no further updates.

This TMS is meant to be sold to forwarding companies, so a UI dependency whose license terms change with the vendor's or our own size is a business risk, not only a technical one.

The screens we need are data-heavy: order list with server-side pagination and filters, a multi-step order wizard, detail view with tabs, forms with validation.

## Options

1. PrimeVue 5 with a Community License key. Good components, but a license key, yearly renewal and eligibility limits.
2. PrimeVue 4.5.5 pinned. MIT, but a dead end without security updates.
3. Vuetify. MIT, mature, Material Design, has a server-side data table, stepper, tabs and form validation built in.
4. Element Plus. MIT, also complete, smaller ecosystem in the Vue 3 + TypeScript space.

## Decision

Vuetify (option 3).

- Components are imported on demand by `vite-plugin-vuetify`, so the bundle only contains what is used.
- Icons: `@mdi/js` (SVG paths), not the full icon font.

## Consequences

- No license keys, no runtime license checks, no eligibility to track.
- The look is Material Design unless themed; a custom theme is a later, separate task.
- Switching cost was low because the frontend had a single view when this was decided.
