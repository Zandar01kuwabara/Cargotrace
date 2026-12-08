# Architecture

```mermaid
flowchart LR
    B[Browser<br/>Blade + Tailwind + vanilla JS] -->|HTTP + session cookie| R
    X[API client / Postman<br/>Bearer token] -->|JSON| R
    R[Routes + Middleware<br/>auth, active, role, throttle, CSRF] --> C
    C[Controllers<br/>Web + Api - thin] --> FR[Form Requests<br/>validation + authorize]
    C --> P[Policies / Gate]
    C --> S
    subgraph S[Service layer - business rules and transactions]
      SS[ShipmentService]
      TS[TrackingService]
      ES[EtaService]
      XS[ExceptionService]
      DS[DashboardService]
      AL[AuditLogger]
      NT[ShipmentNotifier]
    end
    S --> M[Eloquent models] --> DB[(MySQL 8)]
    S --> G[GeocodingService] -->|Laravel HTTP Client| NOM[Nominatim]
    S --> W[WeatherService] -->|Laravel HTTP Client| OM[Open-Meteo]
    B -->|tiles| OSM[OpenStreetMap tiles]
```

**Request flow (add tracking event):** `POST /api/shipments/{id}/tracking` → `auth:sanctum`, `active` → `StoreTrackingEventRequest`
(validation + `manage` policy) → `TrackingController` → `TrackingService::addEvent()` (DB transaction + row lock: transition check,
time-order check, coordinates, status/timestamps, `EtaService::refresh()`, audit log, notifications) → JSON resource.

**Why this structure:** controllers only translate HTTP ↔ services, so the same rules protect the Blade UI and the REST API,
and the rules can be unit/feature tested without HTTP. Business rule violations raise `BusinessRuleException` which the API
maps to HTTP 422 `{message, code}` and web controllers show as form errors.

**UI ↔ API:** the Blade pages load map, charts, weather and geocoding data from the REST API using the session cookie
(Sanctum stateful mode, CSRF header). External clients use Bearer tokens against the same endpoints.

**Error format (API):** `{ "message": "...", "code": "validation_error|unauthenticated|forbidden|not_found|<business_code>|server_error", "errors": {...}? }` —
stack traces are never returned (unexpected errors are logged and answered with a generic 500).
