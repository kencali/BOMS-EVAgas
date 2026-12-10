# BOMS InfinityFree Demo Deployment

This is a separate **demonstration-only** package for EVA Gas Trading's BOMS capstone. It is not a production package and contains no copy of the local `.env` file or local database records.

## Package contents

- `htdocs/` — upload the **contents** of this folder to InfinityFree's `htdocs` directory.
- `database-demo.sql` — schema snapshot plus intentional demo records only; import it with phpMyAdmin before opening the site.
- `config/production.env.example` — placeholder configuration reference. The same template is in `htdocs/.env.example` for the runtime loader.

## Expected URLs

Replace `YOUR-SUBDOMAIN.infinityfreeapp.com` with the free subdomain assigned to the hosting account.

| Interface | URL |
| --- | --- |
| Landing page / login redirect | `https://YOUR-SUBDOMAIN.infinityfreeapp.com/` |
| Business login | `https://YOUR-SUBDOMAIN.infinityfreeapp.com/public/index.html` |
| Customer delivery portal | `https://YOUR-SUBDOMAIN.infinityfreeapp.com/public/customer/` |
| API base used by the pages | `https://YOUR-SUBDOMAIN.infinityfreeapp.com/api/` |

This package is designed for installation directly in `htdocs`, not in a nested `BOMS-EVAgas` folder. Do not rename or move `api`, `assets`, or `public` after upload.

## 1. Create the InfinityFree database

1. In the InfinityFree control panel, create a MySQL database and database user.
2. Copy the database **hostname**, database name, username, and password exactly as supplied by the control panel. The host is not normally `localhost`.
3. Open the database's phpMyAdmin link in the control panel.
4. Select the new, empty database and import `database-demo.sql`.
5. Wait for phpMyAdmin to report a successful import. Do not run the project migration files after importing this complete schema snapshot.

`database-demo.sql` contains only fictional demo identities, fictional phone numbers, sample products, a route, sample sales/expenses/payroll, and a customer-request reference. Do not import it into a real EVA Gas database.

## 2. Configure the application

1. In `htdocs`, rename `.env.example` to `.env`.
2. Edit `.env` using the exact values from the hosting control panel:
   - `BOMS_APP_ENV=production`
   - a unique `BOMS_JWT_SECRET` of at least 32 random characters
   - `BOMS_DB_HOST`, `BOMS_DB_PORT`, `BOMS_DB_NAME`, `BOMS_DB_USER`, and `BOMS_DB_PASS`
   - `BOMS_CORS_ALLOWED_ORIGINS=https://YOUR-SUBDOMAIN.infinityfreeapp.com`
3. Do not use the placeholder values, local XAMPP credentials, or a real business secret from another deployment.
4. Keep `.env` private. The package `.htaccess` denies web access to it as defense in depth, but this is a free-hosting demo constraint—not a substitute for a secret manager.

Generate the JWT secret locally, for example with PHP:

```powershell
C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Changing the JWT secret invalidates all previously issued login tokens, which is expected for this new demo environment.

## 3. Upload with FTP

1. Extract `BOMS-InfinityFree-Demo.zip` locally.
2. Connect with the FTP host, username, password, and port shown in the InfinityFree control panel.
3. Open the account's `htdocs` directory.
4. Upload the **contents** of the extracted `htdocs/` folder: `api/`, `assets/`, `public/`, `.htaccess`, `.env`, and `index.php`.
5. Do **not** upload `database-demo.sql`, `DEPLOYMENT-README.md`, `config/`, Git files, backups, local `.env`, or source project documentation into `htdocs`.
6. Visit the root URL over HTTPS. It redirects to the business login.

## Initial demo accounts

These intentionally public, dummy accounts exist only in `database-demo.sql`. Change or remove them if the demonstration is exposed beyond the evaluation period.

| Role | Username | Password |
| --- | --- | --- |
| Admin | `demo.admin` | `DemoAdmin!2026` |
| Employee | `demo.employee` | `DemoEmployee!2026` |
| Rider | `demo.rider` | `DemoRider!2026` |

The sample customer request can be checked from the customer portal using reference `REQ-DEMO-0001` and mobile number `09170000102`.

## Post-upload checklist

- [ ] HTTPS root URL redirects to `/public/index.html`.
- [ ] Login works for Admin, Employee, and Rider.
- [ ] Customer portal loads its product list, location map, request submission, and status lookup.
- [ ] Admin can see deliveries and the Rider's planned demo route.
- [ ] Rider can see only the assigned route/deliveries.
- [ ] POS rejects insufficient stock and records a valid sale correctly.
- [ ] A delivery is completed only through the explicit delivery-completion action.
- [ ] `https://YOUR-SUBDOMAIN.infinityfreeapp.com/.env` is forbidden, not downloadable.
- [ ] `https://YOUR-SUBDOMAIN.infinityfreeapp.com/database-demo.sql` is not uploaded and must not be reachable.
- [ ] Browser DevTools has no failed same-origin `/api/` request.

## Known limitations

- This free-hosting package is for a capstone demo, not real operations or real personal data.
- Leaflet, OpenStreetMap tiles, Nominatim geocoding, and public OSRM routing require outbound internet access and their availability/rate limits. Routing and location search may be unavailable temporarily.
- InfinityFree service features, PHP version, `.htaccess` behavior, database hostname, quotas, and external outbound connections must be verified in the actual control panel after upload.
- No cron worker, queue worker, WebSocket, local filesystem backup job, or automatic database backup is included.
- Use a paid, controlled hosting environment with off-web-root secrets, backups, monitoring, and a private routing/geocoding plan before handling real business data.
