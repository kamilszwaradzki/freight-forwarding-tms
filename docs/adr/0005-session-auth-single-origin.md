# ADR 0005: Session cookie auth over a single origin

Date: 2026-12-01
Status: accepted

## Context

The Vue SPA and the Symfony API need authentication. A common default is a JWT kept in localStorage, which any XSS can read.

## Decision

- nginx serves the SPA and `/api` from one origin.
- Symfony `json_login` with a session cookie: `HttpOnly`, `Secure` (prod), `SameSite=Lax`.
- Login throttling (5 attempts / 15 minutes).
- CSRF protection on state-changing requests: the SPA fetches a token from `GET /api/csrf-token` and sends it in the `X-CSRF-Token` header on every unsafe `/api` request. Two requests are exempt:
  - `POST /api/login`, because there is no session to protect yet; it accepts only JSON and is throttled.
  - `POST /api/logout`, because the firewall handles it before the CSRF check runs; a forged request can at most log the user out.
- No CORS configuration needed.

## Consequences

- No auth token handling in the frontend; it keeps only the CSRF token in memory and fetches it again after login and page reload.
- A future mobile app or carrier API would get its own token-based firewall.
