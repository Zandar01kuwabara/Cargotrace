# CargoTrace — Global Shipment Visibility & Tracking Platform

CargoTrace is a Laravel 12 web application that gives logistics companies and their customers one place to follow
shipments: lifecycle with enforced status rules, a chronological tracking timeline, a Leaflet map, deterministic
ETA/delay detection, exception management, a KPI dashboard, a REST API (Sanctum) and role-based access control.

> Web Programming 2 — final project (UAS). Demo data is synthetic. Carriers are fictional; port coordinates are approximate.

| | |
|---|---|
| **Live demo** | _add your deployed URL here_ |
| **Demo accounts** | see [Demo accounts](#demo-accounts) |
| **API docs** | [`docs/API.md`](docs/API.md) · [Postman collection](docs/postman/CargoTrace.postman_collection.json) |
| **Docs** | [ERD & data dictionary](docs/ERD.md) · [Architecture](docs/ARCHITECTURE.md) · [Requirements checklist](docs/REQUIREMENTS_CHECKLIST.md) · [Deployment](docs/DEPLOYMENT.md) · [Test evidence](docs/TEST_EVIDENCE.md) |

## Problem and solution

Shipment information is scattered, customers do not know the latest status, and delays or exceptions are not visible
in one place. CargoTrace centralises shipments, carriers, locations and tracking events, shows the journey on a map,
flags delays with a rule that can be explained and tested, and gives operators a dashboard to prioritise follow-up.

## Features

- **Roles** — Administrator, Logistics Operator, Customer. Every route, page and API endpoint is authorised on the server (policies + middleware), not just hidden in the UI.
- **Shipment lifecycle** — `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED` (+ `CANCELLED` before pickup). Transitions are validated in `ShipmentStatus` / `TrackingService`; terminal statuses can only be reopened by an admin with a mandatory reason (audited).
- **Tracking & timeline** — append-only tracking events (immutable at model level), chronological order and "no event in the future / before the latest event" validation, exception events highlighted, current location = latest event that has coordinates.
- **ETA / delay rule** — `EtaService`: arrival = actual → ETA → expected arrival; delayed if later than expected arrival; severity `LOW ≤ 6 h`, `MEDIUM ≤ 24 h`, `HIGH > 24 h`. Thresholds are configurable (`.env` or Admin → Settings). The UI shows the reason and the values used.
- **Exceptions** — `CUSTOMS_HOLD, WEATHER_DELAY, PORT_CONGESTION, DAMAGED, MISROUTED, DOCUMENTATION_ISSUE`; severity; `OPEN → INVESTIGATING → RESOLVED`; detection and resolution time stored.
- **Map** — Leaflet + OpenStreetMap: origin, destination, tracking points, route line, popups (status, time, location), attribution.
- **External APIs (Laravel HTTP Client)** — Nominatim geocoding (location form) and Open-Meteo weather (shipment page). Timeouts, error responses and empty data are handled; results cached. Weather is contextual only and never presented as a delay prediction.
- **Dashboard (Chart.js)** — all numbers computed from the database: totals, in transit / delivered / delayed, open exceptions, by status / carrier, delay rate, exception rate, on-time delivery rate, average delay duration, average exception resolution time.
- **Search, filter, sort, pagination** — shipment/reference number, status, carrier, origin, destination, departure date range, delay status; whitelisted sorting; server-side pagination.
- **Notifications & audit log** — in-app notifications (e-mail optional via `MAIL_NOTIFICATIONS_ENABLED`); audit log with actor, action, time, entity and old/new values.
- **REST API** — JSON, Sanctum tokens, consistent error format, pagination, filters. The Blade UI calls the same API with the session cookie (Sanctum stateful mode).

## Tech stack

PHP 8.3 · Laravel 12 · MySQL 8 · Eloquent (migrations/seeders) · Blade · Tailwind CSS 4 · Vanilla JS + Fetch API · Laravel Sanctum · Laravel HTTP Client · Leaflet · Chart.js · PHPUnit · Vite.

## Setup

Requirements: PHP ≥ 8.3 (extensions: mbstring, xml, curl, zip, pdo_mysql, intl), Composer 2, Node.js ≥ 20, MySQL 8.

```bash
git clone <your-repo-url> cargotrace && cd cargotrace
composer install
cp .env.example .env
php artisan key:generate

# create the database, then edit DB_* in .env
mysql -uroot -p -e "CREATE DATABASE cargotrace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"

php artisan migrate --seed       # schema + demo data (users, carriers, locations, 15 shipments)
npm install && npm run build     # or `npm run dev` while developing
php artisan serve                # http://localhost:8000
```

`APP_URL` and `SANCTUM_STATEFUL_DOMAINS` must contain the host:port you open in the browser — otherwise the map, charts and
weather box (which call `/api/...` with the session cookie) receive HTTP 401. Reset demo data at any time with
`php artisan migrate:fresh --seed`.

### Demo accounts

Password for all seeded accounts: `Password123!` (override with `DEMO_PASSWORD` before seeding).

| Role | E-mail |
|---|---|
| Administrator | `admin@cargotrace.test` |
| Operator | `operator1@cargotrace.test`, `operator2@cargotrace.test` |
| Customer | `customer1@cargotrace.test`, `customer2@cargotrace.test`, `customer3@cargotrace.test` |

Set `SHOW_DEMO_ACCOUNTS=true` to display these on the login page (demo deployments only).

## Running the tests

```bash
php artisan test            # or: vendor/bin/phpunit
```

Tests use an in-memory SQLite database (see `phpunit.xml`); external HTTP calls are always faked (`Http::fake`,
`Http::preventStrayRequests`). The suite also passes against MySQL 8 — set `DB_CONNECTION=mysql DB_DATABASE=cargotrace_test`.
What is covered: login (valid/invalid/inactive), access without login, role/ownership authorisation for web and API,
shipment CRUD + validation, status transitions (valid and invalid), tracking rules, ETA/delay boundaries, exceptions,
geocoding/weather success + failure, dashboard numbers, search/filter/sort, SQL-injection/XSS/mass-assignment checks,
and consistency of the seeded demo data. See [`docs/TEST_EVIDENCE.md`](docs/TEST_EVIDENCE.md).

## Configuration (group scenario)

Every group gets different parameters. All of them are configuration, not code:

| Parameter | Where | Default |
|---|---|---|
| Delay thresholds | `DELAY_LOW_MAX_HOURS`, `DELAY_MEDIUM_MAX_HOURS`, or Admin → Settings | 6 / 24 h |
| Carriers, locations | Admin UI, `database/seeders/ReferenceDataSeeder.php` | fictional carriers, SE Asia / Europe / Australia ports |
| Demo shipments, route lanes, exception cases | `database/seeders/ShipmentDemoSeeder.php` | 15 shipments, 6 exception cases |

Example: for a 12-hour group threshold set `DELAY_MEDIUM_MAX_HOURS=12` (HIGH above 12 h).

## Project structure

```
app/Enums                 ShipmentStatus (transition rules), Severity, ExceptionType, ...
app/Services              ShipmentService, TrackingService, EtaService, ExceptionService,
                          DashboardService, GeocodingService, WeatherService, AuditLogger, ShipmentNotifier
app/Http/Controllers      Web controllers (Blade) + Api/ controllers (JSON) — thin, delegate to services
app/Http/Requests         Form Requests (validation + request-level authorization)
app/Policies              ShipmentPolicy, ShipmentExceptionPolicy, CarrierPolicy, LocationPolicy
app/Models                Eloquent models, scopes (visibleTo, filter)
database/                 migrations, factories, seeders
resources/                Blade views, Tailwind CSS, JS modules (map, charts, weather, geocode)
tests/                    Unit + Feature tests
```

## Security notes

Password hashing (bcrypt) · session regeneration on login · login throttling · server-side authorisation on every route/endpoint ·
Form Request validation · CSRF tokens on web forms · Blade escaping and DOM-based rendering in JS (no `innerHTML` with user data) ·
Eloquent query binding with whitelisted sort columns · mass-assignment protection (`role`, `status`, delay fields are not fillable) ·
API errors never include stack traces · `.env` is git-ignored and only `.env.example` is committed.

## Known limitations and future work

- No real carrier/customs integration, payments or live GPS (out of scope by design).
- Times are stored and shown in UTC; no per-user timezone yet.
- Weather/geocoding rely on free public services (rate limits apply); the tile provider is the public OSM server — use a dedicated provider for heavy traffic.
- E-mail notifications are optional and untested against a real SMTP server.
- Docker and GitHub Actions files are provided but were not executed in the authoring environment.
- Possible next steps: queue-based notifications, CSV export, per-carrier SLA reports, webhook ingestion of tracking events.

## Attribution

See [`docs/ATTRIBUTION.md`](docs/ATTRIBUTION.md).

## License

Educational project. Third-party packages keep their own licenses.
