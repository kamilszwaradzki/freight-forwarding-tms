[English](README.md) | **Polski** | [Deutsch](README.de.md)
# System TMS dla spedytorów (Freight Forwarding TMS)

System TMS (ang. *Transport Management System*) przeznaczony dla małych firm spedycyjnych typu „asset-light” (nieposiadających własnej floty): firma sprzedaje usługę transportową, a realizuje ją zewnętrzny przewoźnik.

System obsługuje pełny cykl pojedynczego zlecenia: od zamówienia klienta, przez oferty przewoźników, przypisanie wykonawcy, śledzenie statusów realizacji i potwierdzenie dostawy (POD), aż po rozliczenie przychodów, kosztów przewoźnika i marży – z zachowaniem pełnej historii zmian (audytowalności).

> **Status: wczesna faza rozwoju.** Obecnie dostępne są: konfiguracja środowiska Docker, potok CI, narzędzia do kontroli jakości (PHPStan, Deptrac, PHP CS Fixer), podstawowa struktura aplikacji w Vue, dokumentacja projektowa (ADR, model domenowy, model zagrożeń) oraz pierwszy kod domenowy: współdzielone value objecty (Money, Email, typowane identyfikatory) i moduł Identity (organizacje, użytkownicy) zapisywany w PostgreSQL przez Doctrine, z logowaniem na sesji (`json_login`), limitem nieudanych prób logowania i izolacją danych firm sprawdzaną testami dostępu między firmami, oraz moduł Customers (klienci z kontaktami) z API JSON do tworzenia, edycji, podglądu i stronicowanej listy klientów, ograniczonym do organizacji zalogowanego użytkownika. Moduł Orders ma model domenowy (zlecenia klientów z trasą wielopunktową, oknami czasowymi i ładunkiem) zapisywany w PostgreSQL, z API JSON do tworzenia i podglądu zleceń; zlecenie może wskazywać tylko klienta z tej samej organizacji. Wszystkie poniższe informacje opisują docelowy kształt systemu, a nie jego obecny stan (chyba że zaznaczono inaczej).

## Scenariusz demonstracyjny

Prezentacja obejmuje rzeczywisty proces biznesowy, a nie tylko zestaw prostych formularzy typu CRUD:

1. Spedytor rejestruje zlecenie klienta na trasie Warszawa – Berlin (2 punkty obsługi, 18 palet, naczepa typu plandeka, określone okno czasowe załadunku).
2. System pobiera oferty od przewoźników za pośrednictwem giełdy transportowej (w wersji demonstracyjnej wykorzystano symulowany dostawca danych zintegrowany przez adapter).
3. Spedytor porównuje oferty (uporządkowane według ocen z uzasadnieniem) i wybiera przewoźnika.
4. Transport przechodzi przez kolejne statusy zarządzane w systemie: przypisano, zaplanowano, załadowano, w transporcie, dostarczono.
5. Przewoźnik przesyła potwierdzenie dostawy (POD), które musi zostać zatwierdzone – bez tego kroku nie można zamknąć zlecenia transportowego.
6. Rozliczenie: przychód 2000 EUR, koszt przewoźnika 1550 EUR, koszty dodatkowe 100 EUR; wynik finansowy 350 EUR, marża 17,5%.
7. Każda zmiana jest rejestrowana w dzienniku audytu: kto, kiedy i jakie dane zmienił.

Szczegóły: [docs/domain/demo-scenario.md](docs/domain/demo-scenario.md)

## Stack technologiczny

| Obszar | Wybór |
| --- | --- |
| Backend | PHP 8.4, Symfony 7.4 LTS, Doctrine ORM (XML mapping), Symfony Messenger (Doctrine transport) |
| Database | PostgreSQL 17 |
| Frontend | Vue 3, TypeScript, Vuetify, Pinia, Vite |
| Quality | PHPUnit (unit / integration / security suites), PHPStan, Deptrac, PHP CS Fixer |
| Security in CI | Semgrep, gitleaks, Trivy, composer audit, npm audit, Dependabot |
| Runtime | Docker Compose, nginx dla SPA i API |

Dlaczego tak: [docs/adr](docs/adr)

## Architektura

Monolit modularny, w którym każdy moduł posiada wewnętrzną strukturę warstwową (architektura heksagonalna). Narzędzie Deptrac w ramach procesu CI weryfikuje dwa aspekty: kierunki zależności między warstwami wewnątrz modułu ([deptrac.yaml](backend/deptrac.yaml)) oraz dopuszczalne zależności pomiędzy poszczególnymi modułami ([deptrac.modules.yaml](backend/deptrac.modules.yaml)).

```
backend/src/
├── Shared/        wspólne jądro systemu (shared kernel): Money, Currency, identyfikatory, obsługa czasu
├── Identity/      organizacje (tenanty), użytkownicy, role
├── Customers/     klienci, kontakty
├── Carriers/      przewoźnicy, kontakty, kierowcy, pojazdy, dokumenty
├── Orders/        zamówienia klientów (CustomerOrder), punkty trasy, ładunki
├── Offers/        oferty przewoźników, przypisania przewoźników, rankingi
├── Execution/     realizacja transportu, zdarzenia dotyczące statusu, zgłoszenia problemów
├── Documents/     dokumenty, wersje, weryfikacja (POD, CMR, faktury)
├── Finance/       opłaty, koszty, należności, zobowiązania, marża
├── Integrations/  porty i adaptery dla zewnętrznych giełd transportowych (początkowo implementacje typu mock)
└── Audit/         dziennik zdarzeń (audit log) z możliwością wyłącznie dopisywania danych
```

Każdy moduł: `Domain` (czysty PHP) → `Application` (przypadki użycia) → `Infrastructure` (Doctrine, adaptery) i `UI` (kontrolery HTTP).

Więcej: [docs/architecture/overview.md](docs/architecture/overview.md)

## Bezpieczeństwo

Ceny spedytora oraz koszty przewoźników stanowią tajemnicę handlową, dlatego odpowiednie mechanizmy kontrolne zostały uwzględnione w projekcie od samego początku. Status poszczególnych zabezpieczeń opisano w dokumentacji poniżej.

- Izolacja najemców (tenant isolation): dane jednego spedytora są całkowicie niedostępne dla innych; rozwiązanie zweryfikowano za pomocą testów sprawdzających odporność na dostęp nieuprawniony między najemcami.
- Kontrola dostępu oparta na rolach (RBAC) z wykorzystaniem komponentu Symfony Voters (role: spedytor, księgowość, menedżer, administrator).
- Uwierzytelnianie za pomocą plików cookie sesji w ramach jednej domeny (single origin); brak tokenów w pamięci lokalnej przeglądarki (localStorage); mechanizm ograniczania liczby prób logowania (throttling); token CSRF w nagłówku przy żądaniach zmieniających dane.
- Przesyłanie dokumentów: walidacja typu i rozmiaru pliku, przechowywanie plików poza katalogiem głównym serwera WWW (web root), generowanie tymczasowych linków do pobierania.
- Dziennik zdarzeń (audit log) typu „tylko do dopisywania” (append-only), rejestrujący zmiany statusów oraz edycje danych finansowych.
- Integracje: limity czasu oczekiwania (timeouts), ponawianie prób z mechanizmem stopniowego zwiększania odstępów czasowych (backoff), stosowanie kluczy idempotentności.

Szczegóły zawarto w [docs/security](docs/security): model zagrożeń (STRIDE), lista kontrolna OWASP ASVS oraz zestawienie zabezpieczeń z wymaganiami normy ISO/IEC 27001:2022 (załącznik A).

## Uruchamianie lokalne

Wymagania: Docker z narzędziem Compose, make.

```bash
make init      # jednorazowo: inicjalizacja Symfony 7.4 w katalogu backend/ i instalacja pakietów
make up        # uruchomienie aplikacji pod adresem http://localhost:8080
make migrate
make qa        # weryfikacja standardów kodu, PHPStan, Deptrac, testy
```

## Licencja

Jeszcze nieustalona. Wszelkie prawa zastrzeżone do momentu dodania pliku z licencją.
