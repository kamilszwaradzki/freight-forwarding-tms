# ADR 0003: Money as decimal amount + currency

Date: 2026-12-01
Status: accepted

## Context

Forwarders sell in EUR and often pay carriers in PLN. Margin is calculated across currencies. Float rounding errors on money are unacceptable.

## Decision

- `Money` value object: amount as a decimal string (scale 2), ISO 4217 currency code. Arithmetic with `bcmath`.
- Database: `NUMERIC(14,2)` + `CHAR(3)` currency.
- Conversion is explicit: stored exchange rate, its source (for example NBP table) and the date it applied to.
- Revenue, carrier cost, financial document, receivable/payable and payment are separate concepts. An invoice is not a payment.

## Consequences

- No `float` anywhere near money; PHPStan and code review watch for it.
- Margin in a report is always shown in one reporting currency with the rate used.
