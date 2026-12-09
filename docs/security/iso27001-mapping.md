# Mapping to ISO/IEC 27001:2022 Annex A

How this TMS's technical controls support Annex A controls. This is the developer's view of the product, not a certification statement: an ISMS also needs policies, risk assessment and organizational controls owned by the company that runs the system.

Status:

- `planned`: decided, nothing in the repo yet.
- `configured`: config or document is in the repo, but no passing test or CI run proves it works yet.
- `tested`: an automated test or a green CI check proves it.

A line moves to `tested` only together with the commit that adds the proof.

| Annex A control | What the TMS does | Evidence | Status |
| --- | --- | --- | --- |
| 5.15 Access control | RBAC: forwarder, accounting, manager, admin; deny by default on `/api` | `security.yaml`, Voters | configured |
| 5.17 Authentication information | Passwords hashed with Symfony `auto` (bcrypt/argon2), never logged | `security.yaml` | configured |
| 5.18 Access rights | Admin manages users and roles inside own organization only | Identity module, tests | planned |
| 5.33 Protection of records | Append-only audit log, POD versions kept | Audit module | planned |
| 5.34 Privacy and protection of PII | Driver and contact data limited to what a transport needs; retention rules | data model, retention job | planned |
| 8.2 Privileged access rights | Admin role separated, admin actions audited | Voters, audit log | planned |
| 8.3 Information access restriction | Tenant isolation by organization; object-level checks | ADR 0002, `tests/Security` | tested |
| 8.5 Secure authentication | Session cookie (HttpOnly, Secure, SameSite), login throttling | ADR 0005, `AuthControllerTest` | tested |
| 8.7 Protection against malware | Upload allow-list and MIME sniffing; AV scan as later option | Documents module | planned |
| 8.8 Management of technical vulnerabilities | composer audit, npm audit, Trivy, Dependabot | `.github/` | configured |
| 8.9 Configuration management | Config in code, env vars for secrets, `.env.example` without real secrets | repo | configured |
| 8.10 Information deletion | Document and personal data retention, deletion job | Documents, Carriers | planned |
| 8.13 Information backup | Nightly DB backup + restore test on the demo instance | runbook | planned |
| 8.15 Logging | Structured logs (Monolog), security events logged, no personal data in logs | `monolog.yaml` | planned |
| 8.16 Monitoring activities | Failed logins and failed queue monitored | later | planned |
| 8.24 Use of cryptography | TLS in prod, signed download links with expiry | Documents module | planned |
| 8.25 Secure development life cycle | Threat model, ADRs, CI gates; code review via PR once branch protection is on | `docs/`, CI | configured |
| 8.26 Application security requirements | Requirements from OWASP ASVS checklist | `asvs-checklist.md` | planned |
| 8.27 Secure system architecture | Hexagonal layers enforced, single origin, least privilege containers | Deptrac, ADRs | configured |
| 8.28 Secure coding | PHPStan level 8, coding standard, Semgrep rules | CI | configured |
| 8.29 Security testing | Abuse test suite, ZAP baseline scan | `tests/Security`, CI | planned |
| 8.31 Separation of environments | dev / test / prod configs, separate test database | Symfony envs | planned |
| 8.32 Change management | Changes through pull requests with green CI | GitHub | planned |
