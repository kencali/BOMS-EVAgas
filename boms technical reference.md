# BOMS — Technical Reference

## Current implementation reference — EVA Gas Trading

**Project root:** `C:\xampp\htdocs\BOMS-EVAgas`
**Architecture:** PHP JSON APIs + static HTML/CSS/vanilla JavaScript frontend
**Last updated:** 2026-12-11

This document describes the code currently present in the repository. It intentionally does not list passwords, JWT values, database credentials, or production host settings.

## 1. Architecture

```text
BOMS-EVAgas/
├── api/
│   ├── auth/                 login and logout endpoints
│   ├── config/               environment loader and PDO connection
│   ├── customer/             public customer delivery-request API
│   ├── dashboard/            Branch-scoped dashboard statistics
│   ├── deliveries/           delivery lifecycle and completion transaction
│   ├── employees/            payroll-profile CRUD (Super Admin only)
│   ├── expenses/             expense records
│   ├── helpers/              auth, JWT, response, rate limit, location helpers
│   ├── inventory/            stock view and adjustments
│   ├── payroll/              payroll records
│   ├── products/             product records
│   ├── reports/              Super Admin report data
│   ├── routes/               route planning, location confirmation, Operator routes
│   └── sales/                POS sales and stock transaction
├── assets/
│   ├── css/                  shared, component, responsive, and page CSS
│   ├── images/               gas-cylinder image and local BOMS favicon
│   └── js/                   API/auth helpers, components, and role page scripts
├── database/
│   ├── migrations/           managed forward-only migrations
│   └── *.sql                 earlier/manual SQL artifacts; do not replay blindly
├── docs/                     operating, feature, and deployment documentation
└── public/
    ├── index.html            login page
    ├── customer/             public delivery-request portal
    ├── operator/             Branch Operator operations and deliveries
    └── superadmin/           centralized business-owner interface
```

The frontend uses `assets/js/api.js` for API requests. It derives the API base from the page path, supporting local XAMPP paths such as `/BOMS-EVAgas/public/...` and a production site served directly from `public/` when hosting is configured appropriately.

## 2. Authentication and authorization

### Login and JWT

1. `POST api/auth/login.php` accepts JSON credentials.
2. Login verifies the stored password hash, applies login throttling, and returns a JWT plus user role, branch, display name, and role redirect.
3. `assets/js/auth.js` stores the token locally and `assets/js/api.js` sends `Authorization: Bearer <token>` on protected requests.
4. `api/helpers/jwt.php` signs/verifies JWTs with `BOMS_JWT_SECRET`; token lifetime is eight hours.
5. `api/helpers/auth_check.php` validates the current `users` record on every protected request. A disabled account, changed role/branch, or changed `token_version` invalidates an earlier token.

### Roles and branch isolation

| Role | Scope |
|---|---|
| `super_admin` | Centralized access to both active branches, subject to endpoint policy. |
| `branch_operator` | Assigned-branch access; temporary branch assignments grant scoped access for their active period. |
| `customer` | Separate customer-account token, limited to customer account and matching delivery-request features. |

`requireBranchAccess()` enforces branch scope server-side. Super Admin can access either branch; Branch Operators can access their primary branch and any active temporary assignment. Customer accounts use a separate authentication flow.

## 3. Configuration and security

### Environment

Server-side values are loaded through `api/config/env.php`.

Required production configuration includes:

```text
BOMS_APP_ENV=production
BOMS_JWT_SECRET=<32+ character random secret>
BOMS_DB_HOST=<host>
BOMS_DB_PORT=<port>
BOMS_DB_NAME=<database>
BOMS_DB_USER=<least-privilege application account>
BOMS_DB_PASS=<non-empty password>
```

Local `.env` is Git-ignored. The tracked `.env.example` contains placeholders only. Replacing the JWT signing secret invalidates all issued tokens.

### HTTP behavior

- Authenticated JSON APIs send `Cache-Control: no-store, private, max-age=0`.
- CORS allows only configured origins; local development uses local origins when no configured list is supplied.
- `.htaccess` forwards the Authorization header, prevents direct `.env` access, sets security headers where Apache supports them, and enables HTTPS redirect only when production configuration opts in.
- CSP allows the project’s current external resources: Google Fonts, Leaflet CDN assets, and OpenStreetMap tiles. Do not weaken it simply to remove source-map console warnings.

### Remaining security limitation

JWT is stored in browser local storage. This keeps the current architecture working but means an XSS vulnerability could expose a token. Moving to HttpOnly cookies requires a separate CSRF-aware design and is not partially implemented.

## 4. API reference

All endpoints return the standard shape:

```json
{ "success": true, "data": {} }
```

Errors return:

```json
{ "success": false, "message": "..." }
```

### Auth

| Method | Endpoint | Access | Purpose |
|---|---|---|---|
| POST | `api/auth/login.php` | Public | Login and role redirect data. |
| POST | `api/auth/logout.php` | Authenticated client | Local logout workflow. |

### Operations

| Endpoint | Main operations |
|---|---|
| `api/products/index.php` | Product list for staff POS and Super Admin product management. |
| `api/inventory/index.php` | Branch stock view and authorized stock adjustments. |
| `api/sales/index.php` | Read sales, read a sale with items, create POS sale. |
| `api/deliveries/index.php` | List/create/edit/cancel deliveries, Operator updates, completion, customer-request review, branch-scoped operator lookup. |
| `api/routes/index.php` | Eligible stops, location search/confirmation, route planning; Operator `?mine=1` route retrieval. |
| `api/customer/index.php` | Customer request submission, products, and request status lookup. |
| `api/employees/index.php` | Super Admin payroll-profile CRUD; employee rows remain required by payroll history. |
| `api/payroll/index.php` | Super Admin payroll review and release workflow. |
| `api/expenses/index.php` | Branch-scoped expense operations. |
| `api/reports/index.php` | Super Admin summary, sales, expenses, payroll, and inventory data. |
| `api/dashboard/index.php` | Branch-scoped dashboard data for Super Admin and Branch Operator. |

## 5. Delivery-to-sale workflow

### Creation

- Super Admin or Branch Operator creates a `Pending` delivery.
- Current stock is checked.
- No sale, sale item, or stock deduction is created at this stage.

### Cancellation

- Pending/On-the-way delivery cancellation sets `Cancelled` through the existing flow.
- No sale or stock deduction is created.

### Completion

`completeDelivery()` in `api/deliveries/index.php` is the authoritative completion path:

1. Locks the delivery and validates branch, Operator assignment where relevant, state, and duplicate completion protection.
2. Locks the product, rechecks stock, and generates a unique `sales.reference_no`.
3. Creates one `sales` row with `sale_type = 'delivery'` and the original `delivery_id`.
4. Creates the matching `sale_items` row.
5. Deducts stock atomically.
6. Sets `Delivered`, `delivered_at`, and `sale_confirmed = 1`.
7. Commits all changes or rolls them back together.

## 6. Customer requests and location confirmation

The CUST-001 migration adds delivery request metadata including:

```text
customer_reference
request_source
request_status
submitted_latitude
submitted_longitude
customer_request_token
```

Customer requests begin in `Pending Review`. Super Admin approval is required before normal delivery progression and before `confirm_location` can save final coordinates. `confirm_location` requires:

- Super Admin authorization and access to the request branch
- `Pending` or `On the way` delivery state
- `Approved` customer request state when customer-request columns exist
- valid Malilipot, Albay coordinates

The final point is saved to `deliveries.latitude` and `deliveries.longitude` with `location_confirmed = 1`. The original customer point remains in `submitted_latitude`/`submitted_longitude` for review context.

## 7. Route planning and Operator maps

Branch Operator Route Planning is single-operator route ordering, not live navigation or GPS tracking.

- `branch_locations` supplies the route start.
- Eligible stops are assigned to the selected Branch Operator, approved where needed, active, and location-confirmed.
- OSRM provides road distance, duration, and geometry.
- A `delivery_routes` record and ordered `delivery_route_stops` records persist the recommendation.
- `api/routes/index.php?mine=1` returns only the authenticated Branch Operator’s latest planned route.
- `assets/js/components/rider-route-map.js` remains shared by the Operator dashboard and My Route; its filename is historical.

External OSRM, Nominatim, Leaflet CDN, and OpenStreetMap tiles are dependencies. Routing and location validation have explicit error responses when the providers are unavailable.

## 8. Frontend components

| Component | Purpose |
|---|---|
| `api.js` | Shared authenticated JSON request wrapper. |
| `auth.js` | Login state, guards, logout, role redirects. |
| `components/icons.js` | Local Lucide-style SVG icon registry. |
| `components/sidebar_operator.js` | Branch Operator navigation and responsive drawer integration. |
| `components/sidebar_superadmin.js` | Super Admin navigation and responsive drawer integration. |
| `components/mobile-navigation.js` | Mobile header/drawer behavior. |
| `components/rider-route-map.js` | Shared route map renderer (historical filename). |
| `light-theme.css` | Light-only theme variables, shared component styling, print rules. |
| `responsive.css` | Cross-role responsive layout rules. |

## 9. Reports and printing

The Reports API supplies filtered management data for sales, expenses, payroll, inventory, and summary views.

Implemented print output:

- Branch Operator POS receipt

These use browser print / Save as PDF and existing authoritative sale values. No generic PDF library is installed. Multi-page report PDFs remain planned work because they need pagination, filter preservation, strict permissions, and print-layout validation.

## 10. Database and migrations

- The application uses MySQL/MariaDB through PDO with real prepared statements.
- Managed migrations live in `database/migrations/`.
- `scripts/migrate.php --status` is read-only; `--apply` must be run only after a backup and review.
- Do not replay historical SQL files in `database/prompts_results_dump_sql/` against an existing database.
- Backups and recovery instructions are in `docs/SEC-004-operations.md`.

## 11. Development validation commands

From the project root:

```powershell
C:\xampp\php\php.exe -l api\deliveries\index.php
C:\xampp\php\php.exe -l api\routes\index.php
node --check assets\js\operator\dashboard.js
node --check assets\js\components\rider-route-map.js
git diff --check
```

Syntax checks do not replace real browser, role, route, print, or production-host testing.

## 12. Deployment status

**Deployment package:** `Deployment/infinityfree/` is a demo-ready upload package; see its README for configuration and database setup. Do not use it with real business data.

Before deployment, verify environment values, the imported package schema, external HTTP support, backups and a separate restore test, HTTPS/security-header behavior, and the complete Super Admin/Branch Operator/Customer manual test matrix.

See `docs/reports/POST-CUST-003-UI-PDF-DEPLOYMENT-READINESS.md` for the detailed evidence, remaining risks, and required deployment steps.
