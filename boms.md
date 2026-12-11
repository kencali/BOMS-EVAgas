# BOMS — Current System Overview

## EVA Gas Trading | Business Operation Management System

**Current stack:** HTML, CSS, vanilla JavaScript, PHP 8.x, MySQL/MariaDB, Leaflet, and OSRM.
**Local project path:** `C:\xampp\htdocs\BOMS-EVAgas`
**Current state:** Super Admin, Branch Operator, and public Customer interfaces. Legacy Admin, Employee, and Deliverer pages have been removed from the live source.

## What BOMS currently does

BOMS manages two EVA Gas Trading branches:

- **Branch A — Loyola, Malilipot, Albay**
- **Branch B — San Jose, Malilipot, Albay**

It supports products and inventory, walk-in POS sales, delivery lifecycle management, Branch Operator assignments, route planning, payroll profiles and records, expenses, reports, and customer delivery requests.

## User interfaces

| User | Current access |
|---|---|
| Super Admin | Centralized access to both branches, users, products, inventory, payroll, reports, and system activity. |
| Branch Operator | Assigned-branch operations, walk-in sales, customer orders, inventory, deliveries, route planning, expenses, and daily payroll entries. |
| Customer | Public LPG delivery request form, map location pinning, optional account, request reference, and status tracking. |

## Current business rules

### Walk-in POS

- Super Admin and Branch Operator can process walk-in sales within their authorized branch scope.
- A sale creates `sales` and `sale_items` records in one transaction.
- Stock is locked/rechecked and deducted atomically so stock cannot become negative through normal concurrent POS requests.
- A compact receipt can be printed or saved as PDF after a successful sale.

### Deliveries and delivery sales

- Creating a delivery checks available stock but **does not deduct stock** and **does not create a sale**.
- Pending or On-the-way deliveries can be cancelled before completion without stock deduction or a sale.
- Completion occurs only through the explicit **Mark Delivered** action.
- Completion rechecks stock in a transaction, creates one linked `delivery` sale and `sale_items`, deducts stock once, records `Delivered`, `delivered_at`, and `sale_confirmed = 1`.
- Delivered or sale-confirmed deliveries cannot be completed again, edited, or cancelled through the supported workflow.

### Customer delivery requests

- The customer portal creates a `Pending Review` request and stores the submitted map location separately.
- Customer submission does not create a sale, deduct stock, assign a rider, or complete a delivery.
- A Super Admin must approve the request before its delivery status can proceed or its location can be confirmed.
- Super Admin location confirmation validates Malilipot, Albay coordinates and saves the final approved point with `location_confirmed = 1`.
- Route planning requires an assigned rider, an approved request where applicable, a valid confirmed location, and at least two selected stops.

### Route planning

- Route planning is performed by a Branch Operator for an assigned operator and stores the recommended stop sequence and OSRM road geometry.
- Operators cannot change the optimized stop order from My Route.
- The Branch Operator dashboard and My Route page show the operator’s assigned route; no live operator GPS is claimed or implemented.

## Current visual and UI conventions

- Light-only interface with EVA orange/red as the primary accent.
- Locally generated Lucide-style SVG icons.
- Responsive shared sidebar/drawer behavior.
- A local BOMS flame favicon is used by all current entry pages.
- Super Admin Deliveries has a lightweight, non-real-time notification dot for newly submitted customer requests. Its seen state is stored per Super Admin and branch in that browser’s local storage.

## Security and operational state

- JWT signing and database credentials come from environment configuration, not source-code constants.
- JWTs expire after eight hours; protected API calls recheck the current account’s status, role, branch, and token version.
- API responses with authenticated business data use private no-store caching.
- CORS uses configured trusted origins rather than a wildcard.
- Login is rate-limited and uses generic invalid-credential messages.
- `.env` files are ignored by Git and must remain outside the public web root in production.

## Important files

```text
api/                    PHP JSON endpoints, auth, configuration, helpers
public/                 HTML entry pages by role
assets/css/             shared, component, and page-level styling
assets/js/              API/auth helpers, role components, and page logic
assets/images/          cylinder asset and BOMS favicon
database/migrations/    forward-only migrations
docs/                   operational and feature documentation
```

## Deployment status

**Deployment package:** `Deployment/infinityfree/` contains the cleaned source and a fictional-data schema snapshot for InfinityFree setup. It is not a production copy of the live business database.

**Live production status:** Do not publish real business/customer data until the target host, account credentials, migrations, HTTPS, and role-based workflows are verified.

Before deployment, configure a new hosting database and secret values, import the package schema, complete the manual browser and role test matrix, prove a separate-database backup restoration, and verify the target host can safely support the public/API/assets layout and external routing/geocoding dependencies.

For the detailed audit, see `docs/reports/POST-CUST-003-UI-PDF-DEPLOYMENT-READINESS.md`.
