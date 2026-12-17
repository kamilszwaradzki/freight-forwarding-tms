[English](README.md) | [Polski](README.pl.md) | **Deutsch**
# TMS für Speditionen (Freight Forwarding TMS)

TMS (Transportmanagementsystem) für kleine, „asset-light“ aufgestellte Speditionen: Das Unternehmen verkauft Transportleistungen, während ein externer Frachtführer den Lkw stellt und fährt.

Das System deckt einen Auftrag von Anfang bis Ende ab: Kundenauftrag, Angebote von Frachtführern, Auftragsvergabe, Statusverfolgung, Abliefernachweis (Proof of Delivery, POD), Erlöse, Frachtkosten und Marge – inklusive einer lückenlosen Historie (Audit Trail).

> **Status: Frühe Entwicklungsphase.** Aktuell vorhanden sind: Docker-Setup, CI-Pipeline, QA-Konfigurationen (PHPStan, Deptrac, PHP CS Fixer), ein Grundgerüst für das Vue-Frontend, Design-Dokumente (ADRs, Domänenmodell, Bedrohungsmodell) sowie der erste Domänencode: gemeinsame Value Objects (Money, Email, typisierte IDs) und das Identity-Modul (Organisationen, Benutzer), das über Doctrine in PostgreSQL gespeichert wird, mit sessionbasiertem Login (`json_login`), Begrenzung fehlgeschlagener Anmeldeversuche und Mandantentrennung, die durch mandantenübergreifende Tests abgesichert ist, sowie das Customers-Modul (Kunden mit Kontakten) mit einer JSON-API zum Anlegen, Bearbeiten, Anzeigen und seitenweisen Auflisten von Kunden, beschränkt auf die Organisation des angemeldeten Benutzers. Das Orders-Modul hat sein Domänenmodell (Kundenaufträge mit mehreren Stopps, Zeitfenstern und Ladung), das in PostgreSQL gespeichert wird, mit einer JSON-API zum Anlegen und Anzeigen von Aufträgen; ein Auftrag kann nur auf einen Kunden derselben Organisation verweisen. Sofern nicht anders angegeben, beschreiben alle folgenden Punkte den Zielzustand, nicht den aktuellen Stand.

## Demo-Szenario

Die Demo bildet einen konkreten Praxisfall ab – es handelt sich nicht um eine bloße Ansammlung von CRUD-Masken:

1. Eine Spedition erfasst einen Kundenauftrag für die Strecke Warschau → Berlin (2 Stopps, 18 Paletten, Planenauflieger, Zeitfenster für die Verladung).
2. Das System ruft Angebote von Frachtführern über eine Frachtenbörse ab (simuliert durch einen Mock-Anbieter hinter einem Adapter).
3. Die Spedition vergleicht die Angebote (bewertet anhand eines nachvollziehbaren Scores) und erteilt den Auftrag an einen Frachtführer.
4. Der Transport durchläuft verschiedene, vom Backend gesteuerte Status: vergeben, geplant, abgeholt, unterwegs, zugestellt.
5. Der vom Frachtführer bereitgestellte Abliefernachweis (POD) wird hochgeladen und bestätigt; ohne diesen Nachweis kann der Transport nicht abgeschlossen werden.
6. Erlös: 2.000 EUR, Frachtkosten: 1.550 EUR, Zusatzkosten: 100 EUR – Ergebnis: 350 EUR, Marge: 17,5 %.
7. Jede Änderung wird im Audit-Log festgehalten: Wer hat wann welche Änderung vorgenommen?

Details: [docs/domain/demo-scenario.md](docs/domain/demo-scenario.md)

## Stack

| Bereich | Wahl |
| --- | --- |
| Backend | PHP 8.4, Symfony 7.4 LTS, Doctrine ORM (XML-Mapping), Symfony Messenger (Doctrine-Transport) |
| Datenbank | PostgreSQL 17 |
| Frontend | Vue 3, TypeScript, Vuetify, Pinia, Vite |
| Qualität | PHPUnit (Unit-, Integrations- und Security-Tests), PHPStan, Deptrac, PHP CS Fixer |
| Sicherheit in der CI | Semgrep, gitleaks, Trivy, composer audit, npm audit, Dependabot |
| Laufzeitumgebung | Docker Compose, nginx als zentraler Einstiegspunkt für SPA und API |

Gründe für diese Auswahl: [docs/adr](docs/adr)

## Architektur

Modularer Monolith mit hexagonalen Schichten innerhalb jedes Moduls. Deptrac überprüft in der CI zwei Aspekte: die Schichten-Hierarchie innerhalb eines Moduls ([deptrac.yaml](backend/deptrac.yaml)) sowie die Abhängigkeiten zwischen den Modulen ([deptrac.modules.yaml](backend/deptrac.modules.yaml)).

```
backend/src/
├── Shared/        Shared Kernel: Money, Currency, IDs, Clock
├── Identity/      Organisationen (Tenants), Benutzer, Rollen
├── Customers/     Kunden, Kontakte
├── Carriers/      Frachtführer, Kontakte, Fahrer, Fahrzeuge, Dokumente
├── Orders/        Kundenaufträge, Routenstopps, Fracht
├── Offers/        Frachtführer-Angebote, Zuweisungen, Ranking
├── Execution/     Transportausführung, Statusereignisse, Probleme
├── Documents/     Dokumente, Versionen, Prüfung (POD, CMR, Rechnungen)
├── Finance/       Gebühren, Kosten, Forderungen, Verbindlichkeiten, Marge
├── Integrations/  FreightExchange-Provider (Ports & Adapter, initial als Mocks)
└── Audit/         Audit-Log (nur anhängend/append-only)
```

Jedes Modul ist unterteilt in: `Domain` (reines PHP) → `Application` (Use Cases) → `Infrastructure` (Doctrine, Adapter) sowie `UI` (HTTP-Controller).

Weitere Informationen: [docs/architecture/overview.md](docs/architecture/overview.md)

## Sicherheit

Die Preise eines Spediteurs sowie die Kosten der Transportunternehmen sind Geschäftsgeheimnisse; daher sind entsprechende Sicherheitsmaßnahmen von Beginn an fest in das System integriert. Der Status der einzelnen Maßnahmen ist in den unten aufgeführten Dokumenten einsehbar.

- Mandantentrennung (Tenant Isolation): Spediteure haben keinen Zugriff auf die Daten anderer Spediteure; dies wird durch spezielle Tests zur mandantenübergreifenden Datensicherheit (Cross-Tenant-Abuse-Tests) überprüft.
- Rollenbasierte Zugriffskontrolle (RBAC) mittels Symfony Voters (Rollen: Spediteur, Buchhaltung, Manager, Administrator).
- Authentifizierung über Session-Cookies (Single-Origin-Prinzip); keine Speicherung von Tokens im `localStorage`; Schutz vor Brute-Force-Angriffen durch Login-Drosselung (Throttling); CSRF-Token im Header bei zustandsändernden Anfragen.
- Dokumenten-Uploads: Validierung von Dateityp und -größe, Speicherung außerhalb des Web-Root-Verzeichnisses, zeitlich begrenzte Download-Links.
- „Append-only“-Audit-Log (nur erweiterbares Protokoll) für Statusänderungen und finanzielle Anpassungen.
- Integrationen: Timeouts, automatisierte Wiederholungsversuche (Retries) mit exponentiellem Backoff sowie Verwendung von Idempotenz-Schlüsseln.

Dokumentiert unter [docs/security](docs/security): Bedrohungsmodell (STRIDE), OWASP ASVS-Checkliste sowie eine Zuordnung der Sicherheitsmaßnahmen zu Anhang A der Norm ISO/IEC 27001:2022.

## Lokale Ausführung

Voraussetzungen: Docker (inkl. Compose) und `make`.

```bash
make init      # Einmalig: Initialisiert Symfony 7.4 im Verzeichnis `backend/` und installiert die erforderlichen Pakete.
make up        # Startet die Anwendung unter http://localhost:8080
make migrate
make qa        # Führt Coding-Standards-Prüfungen, PHPStan, Deptrac und Tests aus.
```

## Lizenz

Noch nicht festgelegt. Alle Rechte vorbehalten, bis eine Lizenzdatei hinzugefügt wird.
