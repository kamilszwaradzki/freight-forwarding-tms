# TransportExecution statuses

Transitions are enforced by the backend (methods on `TransportExecution`). The frontend only asks for a transition; it never sets a status.

```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> PendingAssignment: submit
    PendingAssignment --> Assigned: assign carrier
    Assigned --> PendingAssignment: carrier withdraws
    Assigned --> Planned: confirm plan
    Planned --> Pickup: arrive at loading
    Pickup --> InTransit: loaded
    InTransit --> Delayed: report delay
    Delayed --> InTransit: resume
    InTransit --> Delivered: unloaded
    Delivered --> Completed: close
    Draft --> Cancelled
    PendingAssignment --> Cancelled
    Assigned --> Cancelled
    Planned --> Cancelled
    Completed --> [*]
    Cancelled --> [*]
```

## Guards

| Transition | Requires |
| --- | --- |
| assign carrier | an accepted `CarrierOffer`, carrier not blocked |
| carrier withdraws | reason; previous assignment becomes `cancelled`, offers can be searched again |
| report delay | reason, new ETA |
| close (Delivered → Completed) | accepted POD, carrier cost registered, customer charge registered |
| cancel | reason; not allowed after Pickup |

## Every transition records

Previous status, new status, user or system source, timestamp (UTC), reason if required. Stored as `StatusEvent` and in the audit log.
