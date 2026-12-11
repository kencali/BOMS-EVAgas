# BOMS InfinityFree Deployment Package

This package contains the cleaned Super Admin, Branch Operator, and Customer application plus a fictional demo database snapshot. It contains no local `.env` file or local business/customer records.

## Package layout

- `htdocs/` — upload the **contents** to the InfinityFree account's `htdocs` directory.
- `database/schema.sql` — import into a newly created, empty InfinityFree database using phpMyAdmin. It contains fictional demo records and the complete current schema.
- `database/migrations/` — managed migration source files for reference. The schema snapshot already contains these migrations; do not replay them after importing it.
- `htdocs/.env.example` — copy to `htdocs/.env` after upload and replace every placeholder.

The package root is denied over HTTP by its `.htaccess`; keep the database and README outside the uploaded `htdocs` folder.

## Setup

1. Select PHP 8.1 or newer in the hosting control panel.
2. Create a new MySQL database and user. Use the exact database host/name/user/password from the control panel.
3. Import `database/schema.sql` into the empty database. Do not import it into a real EVA Gas database.
4. Upload the contents of `htdocs/` into the hosting `htdocs/` directory, preserving `api/`, `assets/`, and `public/`.
5. Copy `.env.example` to `.env` in the uploaded `htdocs/` folder. Set a unique secret of at least 32 characters, the hosting database settings, and the exact HTTPS origin.
6. Visit the site's HTTPS root. It redirects to `/public/index.html`.
7. Test every role and customer workflow on the assigned hosting account before sharing the site.

## Fictional demo accounts

| Role | Username | Password |
|---|---|---|
| Super Admin | `demo.superadmin` | `DemoSuperAdmin!2026` |
| Branch Operator (Branch A) | `demo.operator.a` | `DemoOperatorA!2026` |
| Branch Operator (Branch B) | `demo.operator.b` | `DemoOperatorB!2026` |

These are public demonstration credentials. Change them or deactivate the accounts before sharing beyond a controlled evaluation. No customer account is pre-created.

## Important

- Do not upload `.env.example` as `.env` without replacing all placeholders. Never upload the development `.env`.
- This snapshot is for a clean, empty demo database only. It is not a backup or copy of the live business database.
- The database snapshot records the exact managed migration checksums. The schema already includes those changes.
- The SQL import has not been exercised against a local MySQL/MariaDB server. Import and smoke-test it against a fresh empty database before public use.
- Confirm Apache honors `.htaccess`, particularly environment-file protection and Authorization header forwarding.
- The map and routing workflows depend on third-party Leaflet, OpenStreetMap, Nominatim, and OSRM services and may be limited by host connectivity or provider policies.
- InfinityFree host details, HTTPS behavior, PHP extensions, outbound requests, quotas, and database availability must be verified in the target account. This is not a production hosting recommendation.
