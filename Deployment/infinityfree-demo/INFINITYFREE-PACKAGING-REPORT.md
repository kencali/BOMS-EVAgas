# InfinityFree Demo Packaging Report

## Scope and outcome

A separate demo deployment package was assembled at `deployment/infinityfree-demo/` without editing the source application's runtime files or using the original project folder as an FTP source. The uploadable site is under `deployment/infinityfree-demo/htdocs/`; the accompanying SQL and instructions remain outside that upload folder.

### Post-package synchronization — 2026-11-24

The package and `BOMS-InfinityFree-Demo.zip` were synchronized with the later customer-portal redesign/security work and the focused UI fixes completed on 2026-11-24:

- Customer header/map stacking isolation.
- Shared light-theme contrast corrections for legacy Employee and Rider module selectors.
- Local CSS-based numbered route pin shapes for the Rider dashboard and route page.

The ZIP remains a deployment artifact only; its contents are not used by the local development site.

## Included

- Required PHP API endpoints, configuration loader, helpers, frontend pages, styles, scripts, images, and favicon.
- Root `.htaccess`, `index.php` redirect, `.env.example`, and access-denial `.htaccess` files for `api/config` and `api/helpers`.
- `database-demo.sql`: a schema-only snapshot generated from the current local schema plus intentional fictional demonstration records.
- `DEPLOYMENT-README.md` and `config/production.env.example`.

## Excluded

- `.git/`, the local `.env`, local database data, backups, logs, source documentation, the original project ZIP, development test `public/test-osrm.php`, and the old `api/sales/index.old` file.
- The SQL import and documentation are not placed under `htdocs` and must not be uploaded there.

## Hosted layout

```text
htdocs/
  .htaccess
  .env.example
  index.php
  api/
  assets/
  public/
```

The business login is `/public/index.html`, the customer portal is `/public/customer/`, and frontend API calls resolve to `/api/`. The source-only `/BOMS-EVAgas/` URL prefix was removed **only inside the deployment copy**.

## Configuration and security

- `.env` is not included. `BOMS_JWT_SECRET`, database credentials, allowed origin, and demo environment values must be set after upload.
- The PHP configuration loader reads `.env` from the package root. The root `.htaccess` blocks `.env`; direct web access to `api/config` and `api/helpers` is also denied.
- Directory listing is disabled, and defense-in-depth rules deny common backup, SQL, archive, documentation, and log extensions if they are accidentally uploaded.
- All environment placeholders are intentionally nonfunctional until replaced. The database host must be taken from InfinityFree's control panel, not assumed to be localhost.

## Database requirements

Import `database-demo.sql` into a newly created empty InfinityFree database through phpMyAdmin. It contains the current tables, constraints, indexes, and the four schema-migration identifiers, so applying the repository migrations again is unnecessary and may fail or duplicate structures.

The import is a clean demo fixture, not a copy of the current local data. It includes dummy Admin, Employee, Rider, products, two active deliveries, one completed delivery with one linked delivery sale, a planned rider route, and simple sales/expense/payroll records.

## Compatibility review

- The code uses PHP 8 syntax and PDO MySQL. InfinityFree free hosting uses a current single PHP version, but the actual account must be checked after upload. PDO/MySQL availability is a required validation step.
- `.htaccess` is used for headers, rewrite behavior, Authorization forwarding, and protection. Verify it is honored by the assigned free-hosting server.
- No CLI, cron, queue worker, WebSocket, or local process is required for the included application behavior.
- Maps/routing depend on Leaflet via unpkg, OpenStreetMap tiles, Nominatim, and public OSRM. Those third-party services can fail or rate-limit independently of the host.
- HTTPS must be active before the public demonstration; the package only forces HTTPS when a server-level `BOMS_FORCE_HTTPS=1` variable is available, so do not enable a redirect that the host cannot support.

## Verification performed

- Local source Git status inspected before packaging; the pre-existing deletion of `BOMS-EVAgas.zip` was preserved.
- Package path scan: zero `/BOMS-EVAgas/`, `localhost`, and `127.0.0.1` references remain under `htdocs`.
- PHP syntax check: 22 package PHP files passed.
- JavaScript syntax check: 33 package JavaScript files passed.
- SQL compatibility check: `database-demo.sql` imported into a newly created temporary local database and returned `users=3, products=3, deliveries=3, routes=1, sales=2`; that temporary database was removed immediately after the check.
- Sensitive-file scan: zero `.env`, SQL, archive, log, Git, or backup files exist under the uploadable `htdocs` folder.
- ZIP integrity check: the ZIP contains 110 entries and all required package files. `database-demo.sql` is deliberately at ZIP root, outside `htdocs`, and is not an uploadable site file.
- `git diff --check` passed.
- No InfinityFree account, FTP server, production database, or live URL was accessed.

## Required manual work and blockers

1. Create the hosting database and import the demo SQL.
2. Set the hosting-specific `.env` values and generate a unique JWT secret.
3. Upload only `htdocs` contents through FTP.
4. Verify HTTPS, database connection, `.htaccess` protection, PHP/PDO/cURL availability, login, role access, customer request flow, route planning, and maps on the actual hosting account.
5. Change or remove publicly documented demo accounts before sharing the URL beyond the intended evaluation.

This package is appropriate for a controlled public capstone demonstration only. It is **not** a production-ready deployment for real EVA Gas Trading records.

## Post-package route update (2026-11-24)

- The packaged route planner now uses OSRM's road-network trip optimizer with the branch fixed as the starting point, rather than the previous greedy stop-order heuristic.
- Admin and Rider route pages show the saved coordinates for each stop and let the user focus that exact pin on the map.
- Admin receives a non-blocking warning when OSRM must snap a confirmed location more than 100 metres to a drivable road. The pin should then be reconfirmed before relying on the route.
- The source and `htdocs` copies of the seven route-related files were verified byte-for-byte after this update, and the ZIP was recreated.
