# OWASP ASVS checklist (target: level 2)

Selected requirements that matter for this TMS, grouped by ASVS area. Fill in the exact requirement ids from the ASVS version you verify against, and link the test or config that proves each line. Statuses as in the [ISO mapping](iso27001-mapping.md): `planned`, `configured`, `tested`.

| Area | Requirement (short) | Where | Status |
| --- | --- | --- | --- |
| Authentication | Passwords stored with an adaptive hash | `security.yaml` (`auto`: bcrypt or argon2) | configured |
| Authentication | Brute force protection on login | login throttling, 429 after 5 failures (AuthControllerTest) | tested |
| Authentication | Generic error on failed login (no user enumeration) | same 401 body for wrong password and unknown email (AuthControllerTest) | tested |
| Session | Cookie HttpOnly, Secure, SameSite | framework session config | configured |
| Session | Session invalidated on logout and password change | logout tested (AuthControllerTest); password change not built yet | planned |
| Authorization | Deny by default | `access_control` (`^/api` needs `ROLE_USER`), `AuthControllerTest` | tested |
| Authorization | Object-level checks on every resource (no IDOR) | tenant check in repositories + Doctrine tenant filter, `tests/Security` (users so far); voters planned | tested |
| Authorization | Function-level checks per role | role matrix tests | planned |
| Validation | Server-side validation of all input, allow-lists for enums | Application DTOs | planned |
| Validation | No mass assignment: input DTOs, never entities | Application layer | planned |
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
