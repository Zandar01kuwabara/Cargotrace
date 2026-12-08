# ERD and data dictionary

```mermaid
erDiagram
    users ||--o{ shipments : "customer_id (owns)"
    users ||--o{ shipments : "operator_id (assigned)"
    users ||--o{ shipments : "created_by"
    carriers ||--o{ shipments : "carrier_id"
    locations ||--o{ shipments : "origin_id"
    locations ||--o{ shipments : "destination_id"
    shipments ||--o{ shipment_items : "has"
    shipments ||--o{ tracking_events : "has (history)"
    shipments ||--o{ shipment_exceptions : "has"
    locations ||--o{ tracking_events : "location_id (optional)"
    users ||--o{ tracking_events : "created_by"
    users ||--o{ shipment_exceptions : "reported_by / resolved_by"
    users ||--o{ audit_logs : "actor"
    users ||--o{ notifications : "notifiable (polymorphic)"
    users ||--o{ personal_access_tokens : "tokenable"
```

## Cardinality and design decisions

| Relation | Cardinality | Why |
|---|---|---|
| users → shipments (customer) | 1 : N | A customer owns many shipments; each shipment has exactly one customer. FK `RESTRICT` — a customer with shipments cannot be deleted (deactivate instead). |
| users → shipments (operator) | 1 : N (optional) | The assigned operator decides who may update/manage the shipment (`nullOnDelete`). |
| carriers → shipments | 1 : N | One carrier moves many shipments. `RESTRICT`; carriers are deactivated, not deleted, once used. |
| locations → shipments (origin, destination) | 1 : N twice | Two separate FKs to the same table; a shipment must have different origin and destination (validated). |
| shipments → shipment_items | 1 : N | Cargo detail lines; deleted with the shipment (`CASCADE`). |
| shipments → tracking_events | 1 : N | Append-only history. Events are never overwritten; the model forbids update/delete. |
| shipments → shipment_exceptions | 1 : N | A shipment can have several disruptions over time. |
| notifications | polymorphic N : 1 | Laravel's database notification channel (`notifiable_type/id`). |
| audit_logs | N : 1 users (nullable) | Keeps history even if the actor is removed (`nullOnDelete`). |

Other decisions: **soft delete only on `shipments`** (history, audit trail and events stay referable); statuses/types are stored as
strings and mapped to PHP enums (portable between MySQL and SQLite, no `ALTER` needed to add a value);
delay results (`is_delayed`, `delay_minutes`, `delay_severity`) are **denormalised** on `shipments` so list filters and the dashboard
are fast — they are always recomputed by `EtaService` whenever ETA, expected arrival, actual arrival or status changes;
`shipment_exceptions.resolution_minutes` is stored when resolving so the KPI "average resolution time" is a simple SQL `AVG`.

Indexes: unique `shipment_number`, `carriers.code/name`, `locations.code`, `users.email`; indexes on `shipments.status`, `is_delayed`,
`delay_severity`, `(customer_id,status)`, `expected_arrival_at`, `expected_departure_at`, `reference_number`; `tracking_events (shipment_id, occurred_at)`;
`shipment_exceptions (status)`, `(shipment_id,status)`; `audit_logs (entity_type, entity_id)`, `action`, `created_at`.

## Data dictionary

**users** — id, name, email (unique), password (hashed), role (`admin|operator|customer`), company, phone, is_active, remember_token, timestamps.
**carriers** — id, name (unique), code (unique), mode (`SEA|AIR|ROAD|RAIL`), contact_email, contact_phone, is_active, timestamps.
**locations** — id, name, code (unique), type (`PORT|AIRPORT|WAREHOUSE|CITY`), city, country (ISO-2), latitude decimal(10,7), longitude decimal(10,7), timestamps.
**shipments** — id, shipment_number (unique), reference_number, customer_id, carrier_id, origin_id, destination_id, operator_id, created_by, cargo_type, weight_kg, volume_cbm, expected_departure_at, expected_arrival_at, estimated_arrival_at (ETA), actual_departure_at, actual_arrival_at, status, is_delayed, delay_minutes, delay_severity, notes, deleted_at, timestamps.
**shipment_items** — id, shipment_id, description, quantity, unit, weight_kg, timestamps.
**tracking_events** — id, shipment_id, event_type (`STATUS_CHANGE|CHECKPOINT|EXCEPTION`), status (shipment status at that time), is_exception, occurred_at, location_id, latitude, longitude, description, created_by, timestamps.
**shipment_exceptions** — id, shipment_id, type, severity (`LOW|MEDIUM|HIGH`), status (`OPEN|INVESTIGATING|RESOLVED`), description, detected_at, resolved_at, resolution_minutes, resolution_notes, reported_by, resolved_by, timestamps.
**notifications** — Laravel standard (uuid id, type, notifiable_type/id, data JSON text, read_at, timestamps).
**audit_logs** — id, user_id, action, entity_type, entity_id, old_values JSON, new_values JSON, ip_address, created_at.
**settings** — id, key (unique), value, timestamps (admin-configurable delay thresholds).
**personal_access_tokens**, **sessions**, **cache**, **jobs** — framework tables.

> The assignment asks you to draw and explain **your own** ERD. This file is a faithful description of the implemented schema to
> help you do that — redraw it in your own tool and be ready to justify each relation.
