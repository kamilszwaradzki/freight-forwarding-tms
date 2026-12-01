# Architecture overview

## Context

```mermaid
flowchart LR
    F[Forwarder] --> FF[Freight Forwarding TMS]
    A[Accounting] --> FF
    M[Manager] --> FF
    FF -->|search offers, publish loads| EX[Freight exchange<br/>mock adapter now]
    FF -->|exchange rates| NBP[NBP rates API<br/>later]
    C[Carrier] -.->|POD, documents<br/>portal later| FF
```

## Containers

```mermaid
flowchart LR
    B[Browser] -->|:8080| N[nginx]
    N -->|/| V[Vue SPA]
    N -->|/api| P[Symfony API<br/>php-fpm]
    P --> DB[(PostgreSQL)]
    P -->|messages, Doctrine transport| DB
    DB --> W[Messenger worker]
    W -->|HTTP with timeout, retry| EX[Freight exchange adapter]
```

## Modules and the main flow

```mermaid
flowchart LR
    Orders[Orders<br/>CustomerOrder] --> Offers[Offers<br/>CarrierOffer, Assignment]
    Integrations[Integrations<br/>exchange port] --> Offers
    Offers --> Execution[Execution<br/>TransportExecution]
    Execution --> Documents[Documents<br/>POD review]
    Documents --> Finance[Finance<br/>revenue, cost, margin]
    Execution --> Finance
    Identity[Identity<br/>tenant, roles] -.-> Orders & Offers & Execution & Documents & Finance
    Orders & Offers & Execution & Documents & Finance -.->|events| Audit[Audit log]
```

## Key decisions

See [ADRs](../adr): modular monolith, tenant isolation, money, exchange adapter, session auth.
