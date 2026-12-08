# REST API

Base URL: `/api` · JSON only (`Accept: application/json`) · Authentication: `Authorization: Bearer <token>` (Laravel Sanctum).

Status codes: `200/201` success · `401` not authenticated · `403` not allowed · `404` not found · `422` validation or business-rule error · `429` throttled · `500` server error (generic message).
Error body: `{ "message": "...", "code": "...", "errors": { "field": ["..."] } }`.
Lists are paginated (`?page=`, `?per_page=` up to 100) and return `data`, `links`, `meta`.

| Method | Endpoint | Who | Notes |
|---|---|---|---|
| POST | `/register` | public | Always creates a **customer**; returns `token` |
| POST | `/login` | public | `401 invalid_credentials`, `403 account_inactive`; returns `token` |
| POST | `/logout` | auth | Revokes the current token |
| GET | `/user` | auth | Current user |
| GET | `/shipments` | auth | Customers: own only. Filters: `q, status, carrier_id, origin_id, destination_id, date_from, date_to, delay=delayed\|on_time, sort, direction, per_page` |
| POST | `/shipments` | admin, operator | Creates in `CREATED`; `status`, delay fields, `shipment_number` in the body are ignored |
| GET | `/shipments/{id}` | owner, staff | Includes `delay_evaluation` (reason + values used) |
| PUT/PATCH | `/shipments/{id}` | admin, managing operator | Status cannot be changed here; finalised shipments → 422 |
| DELETE | `/shipments/{id}` | admin | Only `CREATED`/`CANCELLED`; soft delete |
| POST | `/shipments/{id}/reopen` | admin | `reason` required; `DELIVERED → IN_TRANSIT` |
| GET | `/shipments/{id}/tracking` | owner, staff | Chronological events + `meta` (origin, destination, `current_location`, `delay_evaluation`) |
| POST | `/shipments/{id}/tracking` | admin, managing operator | `event_type` `STATUS_CHANGE` (needs `status`) or `CHECKPOINT`; optional `location_id`, `latitude/longitude`, `estimated_arrival_at` |
| GET | `/shipments/{id}/exceptions` | owner, staff | |
| POST | `/shipments/{id}/exceptions` | admin, managing operator | `type, severity, description, detected_at?` |
| PATCH | `/exceptions/{id}` | admin, managing operator | `OPEN→INVESTIGATING→RESOLVED`; `resolution_notes` required to resolve |
| GET/POST | `/carriers` (+ `GET/PUT/DELETE /carriers/{id}`) | read: staff · write: admin | |
| GET/POST | `/locations` (+ `GET/PUT/DELETE /locations/{id}`) | read: staff · write: admin | |
| GET | `/dashboard` | auth | Aggregates computed from the DB (scoped for customers) |
| GET | `/shipments/{id}/weather` | owner, staff | Open-Meteo at the current location; `502` + `ok:false` if the provider fails |
| GET | `/geocode?q=` | staff | Nominatim search; `502` + `ok:false` on provider failure |
| GET | `/notifications`, POST `/notifications/{id}/read`, POST `/notifications/read-all` | auth | Own notifications |
| GET | `/audit-logs` | admin | |

Example:

```bash
TOKEN=$(curl -s -X POST localhost:8000/api/login -H 'Accept: application/json' \
  -d email=operator1@cargotrace.test -d 'password=Password123!' | jq -r .token)

curl -s localhost:8000/api/shipments?status=IN_TRANSIT\&delay=delayed -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json'

curl -s -X POST localhost:8000/api/shipments/5/tracking -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' \
  -d event_type=CHECKPOINT -d location_id=7 -d "occurred_at=$(date -u +%FT%TZ)" -d 'description=Passed Suez'
```

Import `docs/postman/CargoTrace.postman_collection.json` into Postman; the *Login* requests store the token in the `token` collection variable automatically.
