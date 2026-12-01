# Demo scenario: Warszawa → Berlin

The seed data and the public demo follow this exact case. All companies and people are fictional.

| Step | Who | What happens | What it proves |
| --- | --- | --- | --- |
| 1 | Forwarder | Creates a customer order for "Polmeble Sp. z o.o.": loading Warszawa (02-305), unloading Berlin (10115), 18 EUR pallets, 9.6 t, tilt trailer, loading window 08:00-12:00 | Multi-stop route, cargo, time windows |
| 2 | System | Fetches 4 offers from the mock exchange | Port + adapter, async with retry |
| 3 | Forwarder | Compares offers ranked by score (route fit, trailer, capacity, price, carrier history) and sees why each scored as it did | Deterministic ranking, no fake "AI" |
| 4 | Forwarder | Assigns "TransKam" for 1,550 EUR | Offer → assignment, one active carrier |
| 5 | Forwarder | Moves the transport: Planned, Pickup, InTransit, Delivered | Backend-controlled state machine |
| 6 | Forwarder | Tries to close: blocked, no POD | Business guard |
| 7 | Forwarder | Uploads the POD (PDF), accounting accepts it | Document upload + review |
| 8 | Accounting | Registers revenue 2,000 EUR, carrier cost 1,550 EUR, extra cost 100 EUR (tolls) | Separate financial concepts |
| 9 | Manager | Sees result 350 EUR, margin 17.5%, and the full event history | Margin + audit trail |
| 10 | Forwarder of another company | Opens the order URL: 404 | Tenant isolation |

Demo logins (seeded, reset nightly): forwarder, accounting, manager, plus one user of a second company for step 10.
