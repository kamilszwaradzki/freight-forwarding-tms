# ADR 0002: Tenant isolation by organization id

Date: 2026-12-01
Status: accepted

## Context

Several forwarding companies may share one installation (the public demo at least). A forwarder reading another company's orders, carriers or prices is the worst possible bug: it leaks commercial data.

## Options

1. Database per tenant. Strongest isolation, heavy to operate for a small product.
2. Schema per tenant (PostgreSQL schemas). Good isolation, migrations get complicated.
3. Shared tables with `organization_id` on every tenant-owned row.

## Decision

Option 3, with three layers of defence:

1. Every tenant-owned model has `organizationId`, set at creation from the logged-in user, never from request input.
2. Repositories always filter by the current organization (plus a Doctrine SQL filter as a safety net).
3. Voters check ownership on every single-object access, so a guessed id returns 404, not someone else's data.

Ids are UUID v7, not sequential integers, so they are not enumerable.

## Consequences

- Cross-tenant abuse tests in `tests/Security` are mandatory for every new endpoint.
- Doctrine ORM SQL filters provide an additional layer of tenant isolation for entities containing an `organizationId` field.
- SQL filters do not apply to entities already loaded into the Doctrine identity map or queries executed through DBAL.
- Code running outside HTTP requests, including Messenger workers and console commands, must establish the tenant context explicitly.
- Tenant context must be propagated through Messenger message payloads when processing tenant-specific data asynchronously.
- Later option: PostgreSQL row-level security as an additional layer.
