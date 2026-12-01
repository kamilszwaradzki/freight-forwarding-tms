# Module conventions

Every module has the same four layers. Deptrac fails CI when a dependency goes the wrong way: `deptrac.yaml` checks layers, `deptrac.modules.yaml` checks which module may use which (today: every module may use only `Shared`; each new edge is added there on purpose).

| Layer | Holds | May depend on |
| --- | --- | --- |
| `Domain/Model` | Entities, value objects, domain exceptions, repository interfaces. Plain PHP, no Symfony, no Doctrine. | Domain only |
| `Application` | Use cases: commands, queries and their handlers, DTOs. Transaction boundary. | Domain |
| `Infrastructure` | Doctrine repositories and XML mapping, adapters to the outside world. | Domain, Application, vendor |
| `UI` | HTTP controllers (`UI/Http`), request/response mapping, Voters. | Application, Domain, vendor |

## Rules worth keeping

- Status changes go through methods on the model (`$execution->markDelivered(...)`), never through setters from a controller.
- Money is `Shared\Domain\Model\Money` (amount as decimal string + currency). Never float.
- Every tenant-owned model carries `organizationId`. Repositories always filter by the current organization.
- Modules talk to each other through Application services or domain events, not by reaching into another module's repository.
- Doctrine mapping: `Infrastructure/Persistence/Doctrine/Mapping/<ClassName>.orm.xml`.

## Module map

| Module | Main models (P0 in bold) |
| --- | --- |
| Shared | **Money**, **Currency**, ids, Clock |
| Identity | **Organization**, **User**, Role |
| Customers | **Customer**, CustomerContact |
| Carriers | **Carrier**, CarrierContact, CarrierDriver, CarrierVehicle, CarrierDocument |
| Orders | **CustomerOrder**, **RouteStop**, **CargoItem** |
| Offers | **CarrierOffer**, **CarrierAssignment** |
| Execution | **TransportExecution**, **StatusEvent**, TransportIssue |
| Documents | **Document**, DocumentVersion, **DocumentReview** |
| Finance | **CustomerCharge**, **CarrierCost**, **AdditionalCost**, Receivable, Payable, Payment |
| Integrations | **FreightExchangeProvider** (port), **MockFreightExchangeProvider**, ExternalReference, WebhookEvent |
| Audit | **AuditLog** |
