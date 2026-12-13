# OWASP ASVS checklist (target: level 2)

Selected requirements that matter for this TMS, grouped by ASVS area. Fill in the exact requirement ids from the ASVS version you verify against, and link the test or config that proves each line. Statuses as in the [ISO mapping](iso27001-mapping.md): `planned`, `configured`, `tested`.

| Area | Requirement (short) | Where | Status |
| --- | --- | --- | --- |
| Authentication | Passwords stored with an adaptive hash | `security.yaml` (`auto`: bcrypt or argon2) | configured |
| Authentication | Brute force protection on login | login throttling, 429 after 5 failures (AuthControllerTest) | tested |
| Authentication | Generic error on failed login (no user enumeration) | same 401 body for wrong password and unknown email (AuthControllerTest) | tested |
| Session | Cookie HttpOnly, Secure, SameSite | framework session config | configured |
| Session | Session invalidated on logout and password change | logout tested (AuthControllerTest); password change not built yet | planned |
| Session | CSRF protection on state-changing requests | `CsrfHeaderListener`: `X-CSRF-Token` header required on unsafe `/api` requests, 403 otherwise; login exempt, logout handled by the firewall first (CsrfProtectionTest) | tested |
| Authorization | Deny by default | `access_control` (`^/api` needs `ROLE_USER`), `AuthControllerTest` | tested |
| Authorization | Object-level checks on every resource (no IDOR) | tenant check in repositories + Doctrine tenant filter, `tests/Security` (users, customers and contacts); voters planned | tested |
| Authorization | Function-level checks per role | `#[IsGranted]` on write endpoints, 403 for `ROLE_USER` (CustomerControllerTest); full role matrix planned | tested |
| Validation | Server-side validation of all input, allow-lists for enums | request DTOs with Symfony Validator (`#[MapRequestPayload]`, `#[MapQueryString]`), 422 on invalid input (CustomerControllerTest, customers so far) | tested |
| Validation | No mass assignment: input DTOs, never entities | request DTOs without id or organization fields, organization taken from `CurrentTenant` in handlers; `tests/Security/Customers/CustomerMassAssignmentTest` | tested |
| File handling | Type, size and content checks on upload | Documents | planned |
| File handling | Files stored outside web root, served with safe headers | Documents | planned |
| API | Consistent error format, no stack traces in prod | exception listener | planned |
| API | Rate limits on expensive endpoints | rate limiter | planned |
| Business logic | Status transitions enforced server side | state machine tests | planned |
| Business logic | Idempotent handling of external events | Integrations | planned |
| Logging | Security events logged without sensitive data | Monolog | planned |
| Configuration | Security headers (nosniff, frame deny, CSP in prod) | nginx: nosniff, frame deny, referrer policy set; CSP missing | configured |
| Configuration | Dependencies scanned for known vulnerabilities | CI, Dependabot | configured |
| Data protection | Personal data minimized and retained only as needed | retention job | planned |
