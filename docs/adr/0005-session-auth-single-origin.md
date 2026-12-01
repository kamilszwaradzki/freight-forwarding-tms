# ADR 0005: Session cookie auth over a single origin

Date: 2026-12-01
Status: accepted

## Context

The Vue SPA and the Symfony API need authentication. A common default is a JWT kept in localStorage, which any XSS can read.

## Decision

- nginx serves the SPA and `/api` from one origin.
- Symfony `json_login` with a session cookie: `HttpOnly`, `Secure` (prod), `SameSite=Lax`.
- Login throttling (5 attempts / 15 minutes), CSRF protection on state-changing requests.
- No CORS configuration needed.

## Consequences

- No token handling in the frontend.
- A future mobile app or carrier API would get its own token-based firewall.
