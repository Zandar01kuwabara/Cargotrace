# Requirements traceability (course brief → implementation)

Legend: ✅ implemented and covered by automated tests · 🟡 implemented, verified manually only · ⏳ must be done by you (cannot be produced by code).

## Roles and permissions (brief slides 5, 13)
| Requirement | Status | Where |
|---|---|---|
| Admin: manage users & configuration, carriers & locations, see all shipments/dashboard, audit log | ✅ | `Admin\UserController`, `SettingsController`, `AuditLogController`, `CarrierPolicy`, `LocationPolicy` · `AuthorizationTest` |
| Operator: create/update shipments, add tracking events, manage exceptions, view operational shipments | ✅ | `ShipmentPolicy` (`manage` = admin or assigned/creating operator) · `AuthorizationTest`, `TrackingTest`, `ExceptionTest` |
| Customer: own shipments only, status/ETA/timeline/map, relevant notifications & exceptions | ✅ | `Shipment::visibleTo()`, `ShipmentPolicy::view` · `AuthorizationTest`, `DashboardTest` |
| Server-side authorisation on every route/page/endpoint, not only hidden buttons | ✅ | middleware `role`, policies, Form Request `authorize()` · web **and** API tests assert 403 |

## Mandatory features
| Requirement | Status | Where |
|---|---|---|
| Lifecycle with backend-validated transitions; terminal status needs a special procedure | ✅ | `ShipmentStatus::allowedTransitions()`, `TrackingService`, admin `reopen` (reason + audit) · `ShipmentStatusTest`, `TrackingTest` |
| Minimal shipment data (number, customer, carrier, origin, destination, cargo type, weight/volume, expected dep/arr, status) | ✅ | `shipments` migration, `StoreShipmentRequest` |
| Tracking events: historical, never overwritten; type, time, location, lat/lng, description, creator; ordering + relation validation | ✅ | `TrackingEvent` (immutable), `TrackingService::assertTimeOrder` · `TrackingTest` |
| Timeline: chronological, status/time/location/description, exceptions distinguished, current location = latest valid event | ✅ | `shipments/show.blade.php`, `Shipment::currentLocationEvent()` · `TrackingTest` |
| ETA/delay: compare ETA vs expected, duration, configurable thresholds, show reason & values | ✅ | `EtaService`, Admin → Settings, `DelayResult::reason` · `EtaDelayTest` (boundaries 6 h / 24 h) |
| Exceptions: 6 types, severity, OPEN/INVESTIGATING/RESOLVED, detection & resolution time | ✅ | `ExceptionService`, `ExceptionStatus` · `ExceptionTest` |
| Map: Leaflet + OSM, origin/destination/tracking markers, popups, consistent coordinates, attribution | 🟡 | `resources/js/modules/map.js`; data from `/api/shipments/{id}/tracking` (API tested) — rendering in a browser verified manually |
| ≥ 1 external API (two provided), Laravel HTTP Client, timeout/error/empty handling, keys in env, weather not a delay claim | ✅ | `GeocodingService` (Nominatim), `WeatherService` (Open-Meteo) · `ExternalApiTest` |
| Dashboard from DB: totals, in transit/delivered/delayed, open exceptions, by status/carrier, delay & exception rate | ✅ | `DashboardService`, Chart.js · `DashboardTest` |
| Search/filter/sort/server-side pagination | ✅ | `Shipment::scopeFilter()` · `ShipmentApiTest` |
| In-app notifications (+ e-mail optional), audit log (actor, action, time, entity) | ✅ / 🟡 | `ShipmentNotifier`, `AuditLogger` · e-mail channel not tested against real SMTP |

## Data model (slide 11)
users ✅ · shipments ✅ · shipment_items ✅ · carriers ✅ · locations ✅ · tracking_events ✅ · shipment_exceptions ✅ · notifications ✅ · audit_logs ✅ (+ settings, personal_access_tokens).
FK, unique constraints, indexes and timestamps are in the migrations; soft delete only on `shipments` (reasoning in `docs/ERD.md`).
⏳ **You must draw your own ERD and be able to explain cardinality and design decisions** (`docs/ERD.md` describes the implemented schema).

## REST API (slides 12–13)
All required endpoints exist (`docs/API.md`): register, login, logout, user, shipments CRUD, tracking GET/POST, carriers GET/POST, locations GET/POST, exceptions GET/POST/PATCH ✅.
JSON; 200/201/401/403/404/422; pagination + filters; consistent error format without stack traces; Postman collection (`docs/postman`) ✅. Unauthorised access is covered by automated tests ✅.

## Tech stack (slide 14)
PHP 8.3 / Laravel 12 ✅ · Blade ✅ · Tailwind ✅ · vanilla JS + Fetch ✅ · MySQL 8 ✅ (migrations + seed + full test suite verified on MySQL 8.0) · Eloquent ✅ · Sanctum ✅ · HTTP Client ✅ · Leaflet + OSM ✅ · Chart.js ✅ · PHPUnit ✅ · Postman ✅ · Docker 🟡 (files provided, not executed) · GitHub Actions 🟡 (workflow provided, not executed) · cloud/VPS deployment ⏳ (`docs/DEPLOYMENT.md`).

## Architecture (slide 15)
Routes/middleware → controllers (thin) → services (`ShipmentService`, `TrackingService`, `EtaService`, `ExceptionService`, + dashboard, geocoding, weather, audit, notifier) → Eloquent ✅.

## Security (slide 16)
Password hashing ✅ · auth middleware ✅ · backend authorisation ✅ · Form Request validation ✅ · CSRF (web forms) ✅ · XSS (Blade escaping, DOM-API rendering; `test_user_generated_text_is_escaped_in_html`) ✅ · SQL injection (bound parameters, whitelisted sort; `test_search_is_safe_against_sql_injection_and_wildcards`) ✅ · mass assignment (`$fillable`, services filter input even when seeding unguards models) ✅ · `.env` ignored by git ✅.

## Deliverables (slide 18)
| Item | Status |
|---|---|
| Public GitHub repository with meaningful commit history | ⏳ push the project and commit in logical steps yourself |
| Live deployed application + demo account | ⏳ follow `docs/DEPLOYMENT.md`; demo accounts are seeded |
| English README, `.env.example`, seed data | ✅ |
| ERD + data dictionary, architecture diagram, Postman/API docs, tests + evidence, limitations, attribution | ✅ (`docs/`) |
| Screenshots / short demo video (optional) | ⏳ |

## Group scenario (slide 20, 23)
Delay thresholds, carriers, routes, exception cases and seed data are configuration (`README` → *Configuration*). ⏳ Apply **your group's** parameters (e.g. `DELAY_MEDIUM_MAX_HOURS=12`) and adapt `ReferenceDataSeeder` / `ShipmentDemoSeeder`. The dashboard shows all three example KPIs (on-time rate, average delay duration, average exception resolution time).

## Code-ownership interview (slides 19–20)
⏳ You must be able to explain every module. Suggested self-test questions are in `docs/DEPLOYMENT.md#be-ready-to-explain`.
