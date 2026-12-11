# Threat model (STRIDE)

Scope: the web app (SPA + API), worker, database, document storage, freight exchange adapter.
Method: STRIDE per asset. Updated whenever a module or integration is added.

## Assets

| Asset | Why it matters |
| --- | --- |
| Customer prices and carrier costs | Core commercial secret of a forwarder; margin leak = lost customers |
| Carrier and driver data | Personal data (GDPR): names, phones, plate numbers |
| Documents (POD, CMR, invoices) | Proof for billing and disputes |
| Status history and audit log | Evidence of who did what |
| Exchange credentials | Abuse = loads published in the company's name |

## Trust boundaries

Browser ↔ nginx ↔ API · API ↔ PostgreSQL · worker ↔ PostgreSQL (queue) · worker ↔ freight exchange · API ↔ document storage.

## Threats and controls

| # | STRIDE | Threat | Control | Test |
| --- | --- | --- | --- | --- |
| T1 | Information disclosure | Forwarder of company A reads company B's order by changing the id in the URL (IDOR) | organizationId filter in repositories, Doctrine SQL filter, Voter, UUID v7 ids | `tests/Security` cross-tenant tests per endpoint |
| T2 | Elevation of privilege | Forwarder changes revenue or accepts POD reserved for accounting | Voters per action, role hierarchy | role matrix tests |
| T3 | Tampering | Frontend sends `status: Completed` directly | No status field in input; transitions only via domain methods with guards | unit tests of state machine |
| T4 | Spoofing | Credential stuffing on login | Login throttling, strong hashing (auto), generic error message | throttling test |
| T5 | Tampering / EoP | Malicious file uploaded as POD (polyglot, script, huge file) | MIME sniffing + allow-list (PDF, JPG, PNG), size limit, random file names, storage outside web root, download via controller with `Content-Disposition: attachment` | upload abuse tests |
| T6 | Repudiation | User denies changing the carrier cost | Append-only audit log with user, time, old and new value | audit tests |
| T7 | Tampering | Same exchange response processed twice, duplicate offers | Idempotency key per external reference | integration test |
| T8 | Denial of service | Slow or failing exchange API blocks forwarders | Async via Messenger, timeouts, retry with backoff, failed queue | adapter test with forced timeout |
| T9 | Information disclosure | Secrets in git or logs | gitleaks in CI, env vars, no request bodies with personal data in logs | CI |
| T10 | Information disclosure | Vulnerable dependency | composer audit, npm audit, Trivy, Dependabot | CI |
| T11 | Tampering | CSRF on state-changing requests with session cookie | SameSite=Lax cookie + `X-CSRF-Token` header on every unsafe `/api` request except login | `tests/Security/CsrfProtectionTest` |
| T12 | Information disclosure | XSS stealing data in the SPA | Vue escaping by default, no `v-html` on user data, CSP header in prod | review + ZAP baseline |

## Open items

- Document storage in prod: local volume or S3-compatible.
- Backup and restore test for the demo instance.
