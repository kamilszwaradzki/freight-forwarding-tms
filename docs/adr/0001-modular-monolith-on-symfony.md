# ADR 0001: Modular monolith on Symfony 7.4 LTS

Date: 2026-12-01
Status: accepted

## Context

The TMS targets small forwarding companies (10-20 people, 300-500 transports a month). One developer builds and maintains it. The customer cares that the system works and that someone else can take it over later.

## Decision

- One deployable application, split into modules with hexagonal layers. No microservices.
- Symfony 7.4 LTS: long support window, large pool of PHP developers in Poland, cheap hosting.
- Doctrine with XML mapping, so domain models stay free of framework attributes.
- Symfony Messenger for async work (integrations) on the Doctrine transport: the queue lives in PostgreSQL, so there is no extra broker to run. RabbitMQ is an option once one queue is not enough (throughput, routing, several consumers); switching is a DSN change, not a code change.
- No Redis: rate limiter and cache use the default stores until a measured need appears.
- Deptrac checks layer rules and module dependencies in CI.

## Consequences

- Simple deploy and debugging, one database transaction per use case.
- Module boundaries must be guarded by rules (Deptrac), because nothing physical stops a shortcut.
- If one area ever needs separate scaling (for example AI document import), it can be extracted behind a queue, possibly in Python.
