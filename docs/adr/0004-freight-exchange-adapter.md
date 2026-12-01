# ADR 0004: Freight exchanges behind a port, mock first

Date: 2026-12-01
Status: accepted

## Context

Forwarders find carriers on freight exchanges (Trans.eu, TIMOCOM, Teleroute). Real API access usually requires a partnership contract between the exchange and the software vendor. We do not have one.

## Decision

- Port `FreightExchangeProvider` in Integrations/Domain: `searchOffers`, `publishLoad`, `getOffer`, `cancelOffer`.
- First adapter: `MockFreightExchangeProvider` with realistic demo data.
- Calls run async through Messenger: timeout, retry with exponential backoff, idempotency key per request, failed queue.
- The README never claims a working real integration until one exists.

## Consequences

- The demo works offline and deterministically.
- A real adapter is an Infrastructure class plus credentials, no change in Orders or Offers.
