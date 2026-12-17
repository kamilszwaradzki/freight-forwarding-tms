**English** | [Polski](README.pl.md) | [Deutsch](README.de.md)
# Freight Forwarding TMS

TMS (transport management system) for small asset-light freight forwarders: the company sells transport, an external carrier drives the truck.

It covers one order end to end: customer order, carrier offers, assignment, execution statuses, proof of delivery (POD), revenue, carrier cost and margin, with a full audit trail.

> **Status: early development.** What exists today: Docker setup, CI pipeline, QA configs (PHPStan, Deptrac, PHP CS Fixer), Vue skeleton, design docs (ADRs, domain model, threat model) and the first domain code: shared value objects (Money, Email, typed ids) and the Identity module (organizations, users) persisted in PostgreSQL through Doctrine, with session login (`json_login`), login throttling and tenant isolation covered by cross-tenant tests, and the Customers module (customers with contacts) with a JSON API to create, update, view and list customers with pagination, scoped to the logged-in user's organization. The Orders module has its domain model (customer orders with multi-stop routes, time windows and cargo) persisted in PostgreSQL, with a JSON API to create and view orders; an order can only reference a customer of the same organization. Everything below describes the target, not the current state, unless marked otherwise.

## Demo scenario

The demo walks through one real case, not a set of CRUD screens:

1. A forwarder registers a customer order Warszawa → Berlin (2 stops, 18 pallets, tilt trailer, loading window).
2. The system pulls carrier offers from a freight exchange (mock provider behind an adapter).
3. The forwarder compares offers (ranked with an explained score) and assigns a carrier.
4. The transport goes through backend-controlled statuses: assigned, planned, pickup, in transit, delivered.
5. The carrier's POD is uploaded and accepted; without it the transport cannot be closed.
6. Revenue 2,000 EUR, carrier cost 1,550 EUR, extra cost 100 EUR: result 350 EUR, margin 17.5%.
7. Every change is in the audit log: who, when, from what to what.

Details: [docs/domain/demo-scenario.md](docs/domain/demo-scenario.md)

## Stack

| Area | Choice |
| --- | --- |
| Backend | PHP 8.4, Symfony 7.4 LTS, Doctrine ORM (XML mapping), Symfony Messenger (Doctrine transport) |
| Database | PostgreSQL 17 |
| Frontend | Vue 3, TypeScript, Vuetify, Pinia, Vite |
| Quality | PHPUnit (unit / integration / security suites), PHPStan, Deptrac, PHP CS Fixer |
| Security in CI | Semgrep, gitleaks, Trivy, composer audit, npm audit, Dependabot |
| Runtime | Docker Compose, nginx as single origin for SPA and API |

Why these choices: [docs/adr](docs/adr)

## Architecture

Modular monolith with hexagonal layers inside each module. Deptrac checks two things in CI: layer direction inside a module ([deptrac.yaml](backend/deptrac.yaml)) and which module may depend on which ([deptrac.modules.yaml](backend/deptrac.modules.yaml)).

```
backend/src/
├── Shared/        shared kernel: Money, Currency, ids, clock
├── Identity/      organizations (tenants), users, roles
├── Customers/     customers, contacts
├── Carriers/      carriers, contacts, drivers, vehicles, documents
├── Orders/        CustomerOrder, route stops, cargo
├── Offers/        CarrierOffer, CarrierAssignment, ranking
├── Execution/     TransportExecution, status events, issues
├── Documents/     documents, versions, review (POD, CMR, invoices)
├── Finance/       charges, costs, receivables, payables, margin
├── Integrations/  FreightExchangeProvider port + adapters (mock first)
└── Audit/         append-only audit log
```

Each module: `Domain` (pure PHP) → `Application` (use cases) → `Infrastructure` (Doctrine, adapters) and `UI` (HTTP controllers).

More: [docs/architecture/overview.md](docs/architecture/overview.md)

## Security

A forwarder's prices and carrier costs are its commercial secret, so these controls are part of the design from the start. Status of each control is tracked in the docs below.

- Tenant isolation: one forwarding company never sees another one's data, tested with cross-tenant abuse tests.
- RBAC with Symfony Voters (forwarder, accounting, manager, admin).
- Session cookie auth over a single origin, no tokens in localStorage, login throttling, CSRF token header on state-changing requests.
- Document uploads: type and size validation, storage outside the web root, short-lived download links.
- Append-only audit log of status changes and financial edits.
- Integrations: timeouts, retries with backoff, idempotency keys.

Documented in [docs/security](docs/security): threat model (STRIDE), OWASP ASVS checklist and a mapping of controls to ISO/IEC 27001:2022 Annex A.

## Running locally

Requirements: Docker with Compose, make.

```bash
make init      # one time: bootstraps Symfony 7.4 into backend/ and installs packages
make up        # app on http://localhost:8080
make migrate
make qa        # coding standard, PHPStan, Deptrac, tests
```

## License

Not decided yet. All rights reserved until a license file is added.
