# BOMS Source Code Audit

**Audit scope:** Complete workspace source under `C:\xampp\htdocs\BOMS-EVAgas`

**Audit date:** 2026-12-11

**Mode:** Read-only analysis

**Final role model:** Super Admin, Branch Operator, Customer

## Follow-up Cleanup Status

The findings below describe the source as inspected before cleanup. The requested cleanup was subsequently applied on 2026-12-11; no live database schema or records were changed.

Completed:

- Removed legacy `public/admin/`, `public/employee/`, and `public/deliverer/` pages and their unused page scripts, role sidebars, and role-only styles.
- Preserved shared `admin-*` stylesheets still directly loaded by Operator or Super Admin pages.
- Removed `api/sales/index.old` and `public/test-osrm.php`.
- Moved the historical single-rider SQL and superseded price correction out of active migration discovery into `database/archive/`.
- Updated migration filename validation to accept the repository's existing eight- and fourteen-digit timestamps.
- Rejected retired staff roles at login; corrected dashboard/operator terminology; enforced branch access for direct single-sale reads.
- Created `Deployment/infinityfree/` with a cleaned `htdocs/` copy, package-specific environment template, protected package root, managed migrations, and fictional-data `database/schema.sql`.
- Updated the main overview and technical reference for the final roles.

Still requires manual verification:

- External bookmarks or deployment integrations that might depend on removed legacy URLs.
- Browser-level parity, branch authorization, customer request, payroll, and deployment-host tests.
- Importing `Deployment/infinityfree/database/schema.sql` into a fresh empty MySQL/MariaDB database and smoke-testing it; no local database import was performed.
- Production hosting credentials, HTTPS behavior, PHP extensions, and third-party routing/geocoding availability.
- Other historical SQL and the old deployment snapshot were retained for review; do not replay/upload them as part of the new package.

## Executive Summary

The repository has two generations of implementation coexisting:

1. Finalized Super Admin and Branch Operator areas under `public/superadmin/` and `public/operator/`, backed primarily by modern role checks and dedicated API modules.
2. Legacy Employee, Deliverer, and Admin areas under `public/employee/`, `public/deliverer/`, and `public/admin/`, plus old JavaScript, CSS, API comments, and database artifacts.

The finalized navigation is clear: Super Admin login redirects to `/public/superadmin/dashboard.html`, and Branch Operator login redirects to `/public/operator/dashboard.html`. The legacy directories are not in the final sidebars or login redirect maps. Several legacy pages still work by direct URL and may appear as orphaned alternate interfaces rather than deployed navigation.

No cleanup had been performed at the time of this initial audit.

## Definitely Redundant

### Archived sales implementation

- **Path:** `api/sales/index.old`
- **Purpose/current contents:** An obsolete copy of the older sales API that uses legacy `admin`/`employee` authorization and the old `price` product column.
- **Evidence:** It is not a PHP entrypoint; PHP dispatches to `api/sales/index.php`. The deployment packaging report explicitly excludes `index.old` as an old file.
- **Dependencies/references:** No source file references `api/sales/index.old`; it contains includes for old shared helpers.
- **Recommended action:** Archive outside the live source or delete only after confirming no external deployment script explicitly copies it.

### Development OSRM test endpoint

- **Path:** `public/test-osrm.php`
- **Purpose/current contents:** Calls an external OSRM Berlin route and returns raw cURL diagnostics.
- **Evidence:** It is a development connectivity test and is named as a test endpoint. It does not participate in local route planning. The deployment report explicitly excludes it from the deployable package.
- **Dependencies/references:** No application page or API calls it.
- **Recommended action:** Remove from production source and move to a separate diagnostic/test workspace if needed.

### Legacy Admin UI pages

- **Paths:**
  - `public/admin/dashboard.html`
  - `public/admin/products.html`
  - `public/admin/inventory.html`
  - `public/admin/sales.html`
  - `public/admin/deliveries.html`
  - `public/admin/routes.html`
  - `public/admin/pos.html`
  - `public/admin/employees.html`
  - `public/admin/users.html`
  - `public/admin/payroll.html`
  - `public/admin/expenses.html`
  - `public/admin/reports.html`
- **Purpose/current contents:** Legacy “admin” page implementations for business operations.
- **Evidence:** Login does not redirect to these paths. The final Super Admin sidebar is `assets/js/components/sidebar_superadmin.js`, which links only `/public/superadmin/*`. Final Super Admin pages are complete replacements.
- **Dependencies/references:** The pages load the legacy `assets/js/admin/*` modules and `assets/js/components/sidebar.js`.
- **Recommended action:** Remove after final-URL and bookmark compatibility checks; preserve Super Admin equivalents first.

### Legacy Admin JavaScript modules

- **Paths:**
  - `assets/js/admin/dashboard.js`
  - `assets/js/admin/product.js`
  - `assets/js/admin/inventory.js`
  - `assets/js/admin/sales.js`
  - `assets/js/admin/deliveries.js`
  - `assets/js/admin/routes.js`
  - `assets/js/admin/pos.js`
  - `assets/js/admin/employees.js`
  - `assets/js/admin/users.js`
  - `assets/js/admin/payroll.js`
  - `assets/js/admin/expenses.js`
  - `assets/js/admin/reports.js`
- **Purpose/current contents:** Legacy Admin page behavior, including old role guards and duplicate business workflows.
- **Evidence:** These modules are referenced by the legacy `/public/admin/` pages, not by `/public/superadmin/` or `/public/operator/`.
- **Dependencies/references:** Legacy HTML pages and, where applicable, shared API endpoints.
- **Recommended action:** Remove with the matching legacy HTML/CSS set after the final Super Admin pages are verified.

### Legacy Admin stylesheets

- **Paths:**
  - `assets/css/pages/admin-employees.css`
  - `assets/css/pages/admin-expenses.css`
  - `assets/css/pages/admin-payroll.css`
  - `assets/css/pages/admin-products.css`
  - `assets/css/pages/admin-users.css`
- **Purpose/current contents:** Styling for the legacy Admin HTML pages.
- **Evidence:** References exist only from legacy `/public/admin/` HTML files. Final `/public/superadmin/` pages use `superadmin.css` and shared styles.
- **Dependencies/references:** The legacy Admin HTML pages.
- **Recommended action:** Remove after removing the legacy Admin pages.

The files above have been removed. The following similarly named stylesheets were deliberately kept because current pages still load them: `assets/css/pages/admin-dashboard.css` (Operator dashboard), `admin-deliveries.css` (Operator and Super Admin deliveries), `admin-inventory.css`, `admin-pos.css`, `admin-sales.css` (Operator pages), and `admin-reports.css` (Super Admin reports). Their names are stale, but they are not currently redundant.

### Legacy Employee UI and scripts

- **Paths:**
  - `public/employee/dashboard.html`
  - `public/employee/pos.html`
  - `public/employee/orders.html`
  - `public/employee/deliveries.html`
  - `public/employee/inventory.html`
  - `assets/js/employee/dashboard.js`
  - `assets/js/employee/pos.js`
  - `assets/js/employee/orders.js`
  - `assets/js/employee/deliveries.js`
  - `assets/js/employee/inventory.js`
  - `assets/css/pages/employee-dashboard.css`
  - `assets/css/pages/employee-pos.css`
  - `assets/css/pages/employee-orders.css`
  - `assets/css/pages/employee-deliveries.css`
  - `assets/css/pages/employee-inventory.css`
- **Purpose/current contents:** Former employee dashboard, POS, sales, deliveries, and inventory UI.
- **Evidence:** Final Branch Operator navigation uses `/public/operator/*`; the login redirect no longer uses `/public/employee/*`. Some legacy HTML even loads `sidebar_operator.js`, showing that it is not a separate Employee implementation.
- **Dependencies/references:** Internal links between the legacy Employee pages and legacy page scripts.
- **Recommended action:** Remove after migration/compatibility verification. Preserve final `/public/operator/` equivalents.

### Legacy Deliverer/Rider UI and scripts

- **Paths:**
  - `public/deliverer/dashboard.html`
  - `public/deliverer/deliveries.html`
  - `public/deliverer/route.html`
  - `assets/js/deliverer/dashboard.js`
  - `assets/js/deliverer/deliveries.js`
  - `assets/js/deliverer/route.js`
  - `assets/css/pages/deliverer-dashboard.css`
  - `assets/css/pages/deliverer-deliveries.css`
- **Purpose/current contents:** Former Deliverer/Rider pages and scripts.
- **Evidence:** Deliveries and route planning are now combined into Branch Operator navigation, with `/public/operator/deliveries.html`, `/public/operator/routes.html`, and `/public/operator/my-route.html`. The legacy pages are not in login redirect or final sidebar links.
- **Dependencies/references:** Legacy self-links and `rider-route-map.js`.
- **Recommended action:** Remove after route/delivery workflow parity is confirmed.

### Legacy role-specific sidebars

- **Paths:**
  - `assets/js/components/sidebar.js`
  - `assets/js/components/sidebar_employee.js`
  - `assets/js/components/sidebar_deliverer.js`
- **Purpose/current contents:** Old Admin, Employee, and Deliverer navigation builders.
- **Evidence:** `sidebar.js` is used by legacy `/public/admin/*` pages. `sidebar_employee.js` and `sidebar_deliverer.js` are referenced only by legacy paths, while final pages use `sidebar_superadmin.js` or `sidebar_operator.js`.
- **Dependencies/references:** Legacy HTML and shared mobile/navigation/icon scripts.
- **Recommended action:** Remove with the legacy UI or retain temporarily only for direct-URL compatibility.

### Historical rider route SQL

- **Original path:** `database/20261106_vrp_single_rider.sql`
- **Current path:** `database/archive/20261106_vrp_single_rider.sql`
- **Purpose/current contents:** Single-rider/VRP database changes for the old delivery model.
- **Evidence:** The finalized role model merges rider duties into Branch Operator and uses the later role restructuring/multi-route implementation. No migration runner automatically references this named historical file.
- **Dependencies/references:** Historical route/location fields and docs; no active application include or migration manifest was found.
- **Recommended action:** Retain only as historical reference; do not replay against an already migrated database.

## Potentially Redundant

### Legacy employee API

- **Path:** `api/employees/index.php`
- **Purpose/current contents:** CRUD for the old `employees` table.
- **Evidence:** The final Super Admin UI does not expose an Employees module. Search results find no active final HTML/JS call to this endpoint. The `employees` table is still used internally for payroll profile synchronization and dashboard counts.
- **Dependencies/references:** `assets/js/admin/employees.js` and outdated technical reference text. It does not appear to be called by Super Admin or Operator pages.
- **Recommended action:** Keep until the Super Admin payroll/profile workflow is verified to fully replace employee-record CRUD; otherwise migrate the final UI to this endpoint or retire the endpoint and employee records with a proper replacement.

### Legacy employee payroll records

- **Path:** `database/prompts_results_dump_sql/employees_update.sql`
- **Purpose/current contents:** Prompt-generated employee-table update/dump data.
- **Evidence:** The file is outside the migration folder and appears to be a manual SQL dump. It may still be useful for payroll profile setup, but no migration script or application code references it.
- **Dependencies/references:** `employees` table, payroll API, payroll reports, operator payroll synchronization.
- **Recommended action:** Manual verification of whether it contains required seed data or only historical setup SQL.

### Manual SQL artifacts

- **Paths:**
  - `database/20260905_dev002_delivery_sale_unique.sql`
  - `database/20261106_sec002_auth_hardening.sql`
  - `database/20261203_branch_b_route_location.sql`
  - `database/prompts_results_dump_sql/database_update.sql`
  - `database/prompts_results_dump_sql/deliveries_update.sql`
  - `database/prompts_results_dump_sql/expenses_update.sql`
  - `database/prompts_results_dump_sql/payroll_update.sql`
  - `database/prompts_results_dump_sql/products_update.sql`
  - `database/prompts_results_dump_sql/sales_update.sql`
  - `database/prompts_results_dump_sql/users_update.sql`
- **Purpose/current contents:** Historical/manual schema and data update statements.
- **Evidence:** Managed migrations exist in `database/migrations/`, and no active application include or migration manifest references these files.
- **Dependencies/references:** May describe current table structures or seed assumptions.
- **Recommended action:** Classify only after comparing them to the live schema; do not replay them automatically. Archive once their changes are represented in managed migrations.

### Deployment duplicate source

- **Path:** `Deployment/infinityfree-demo/htdocs/`
- **Purpose/current contents:** Copied deployment snapshot containing old Admin, Employee, Deliverer, and API files.
- **Evidence:** It duplicates the live source and may predate the final role restructuring.
- **Dependencies/references:** It is not referenced by runtime PHP/HTML under the main workspace, but it may be the source for a published InfinityFree package.
- **Recommended action:** Verify deployment process and package generation before removal; preferably regenerate a clean package from the current source.

- **Path:** `Deployment/BOMS-InfinityFree-Demo.zip`
- **Purpose/current contents:** Packaged deployment archive.
- **Evidence:** It may be a release/deployment artifact rather than application source.
- **Dependencies/references:** No application runtime reference found.
- **Recommended action:** Keep at least one known-good release copy until a fresh deployment package is approved.

### Legacy deployment documentation and reports

- **Paths:**
  - `boms.md`
  - `boms technical reference.md`
  - `Deployment/INFINITYFREE-PACKAGING-REPORT.md`
  - `Deployment/infinityfree-demo/INFINITYFREE-PACKAGING-REPORT.md`
  - `Deployment/infinityfree-demo/CUSTOMER-SECURITY-REPORT.md`
- **Purpose/current contents:** Technical snapshots and deployment/security reports.
- **Evidence:** Some describe old `admin`, `employee`, and `deliverer` structures and are not runtime dependencies.
- **Dependencies/references:** Documentation only.
- **Recommended action:** Update or replace stale role descriptions; archive rather than delete until the team approves documentation cleanup.

### Rider-route component naming

- **Path:** `assets/js/components/rider-route-map.js`
- **Purpose/current contents:** Leaflet route map used by Branch Operator and legacy Deliverer route views.
- **Evidence:** It is still referenced by active `/public/operator/my-route.html` and legacy `/public/deliverer/route.html`. The filename is outdated but the implementation is required.
- **Dependencies/references:** Operator and Deliverer route HTML, Leaflet.
- **Recommended action:** Rename or retain a compatibility wrapper after all routes are migrated; do not mark it redundant by filename alone.

### Legacy employee/employee-table labels in active modules

- **Paths:**
  - `api/dashboard/index.php`
  - `assets/js/operator/dashboard.js`
  - `assets/js/admin/dashboard.js`
  - `public/operator/dashboard.html`
  - `public/admin/dashboard.html`
- **Purpose/current contents:** Dashboard “Active Employees” KPI and employee-table count.
- **Evidence:** The active role model has Branch Operators rather than Employees, but the dashboard still counts `employees.status='Active'` and labels it “Active Employees.”
- **Dependencies/references:** `employees` table and dashboard API/JS.
- **Recommended action:** Verify operator profiles are synchronized to `employees`; if so, rename to “Active Branch Operators,” or replace with `users.role='branch_operator'`.

## Keep / Required

### Final authentication and role routing

- **Paths:**
  - `api/auth/login.php`
  - `api/auth/logout.php`
  - `assets/js/auth.js`
  - `assets/js/login.js`
  - `assets/js/api.js`
  - `api/helpers/auth_check.php`
  - `api/helpers/jwt.php`
  - `api/helpers/login_rate_limit.php`
- **Purpose/current contents:** Staff/customer authentication support, JWT validation, role redirects, API authorization, and logout.
- **Evidence:** The main login page loads these scripts and login uses the modern role map.
- **Dependencies/references:** `public/index.html`, all protected API endpoints and protected final frontend pages.
- **Recommended action:** Keep. Update stale comments and legacy role examples.

### Final Super Admin workspace

- **Paths:**
  - `public/superadmin/dashboard.html`
  - `public/superadmin/branches.html`
  - `public/superadmin/products.html`
  - `public/superadmin/inventory.html`
  - `public/superadmin/transfers.html`
  - `public/superadmin/deliveries.html`
  - `public/superadmin/payroll.html`
  - `public/superadmin/reports.html`
  - `public/superadmin/users.html`
  - `public/superadmin/activity.html`
  - `assets/js/superadmin/*.js`
  - `assets/js/components/sidebar_superadmin.js`
  - `api/superadmin/index.php`
  - `api/users/index.php`
- **Purpose/current contents:** Centralized business owner workspace and user/branch management.
- **Evidence:** Login redirects Super Admin here; the dedicated sidebar uses these routes and the JS guards use `super_admin`.
- **Dependencies/references:** `api/superadmin/index.php`, `api/users/index.php`, shared API/auth components.
- **Recommended action:** Keep and treat as the canonical Super Admin implementation.

### Final Branch Operator workspace

- **Paths:**
  - `public/operator/dashboard.html`
  - `public/operator/pos.html`
  - `public/operator/sales.html`
  - `public/operator/inventory.html`
  - `public/operator/deliveries.html`
  - `public/operator/routes.html`
  - `public/operator/my-route.html`
  - `public/operator/payroll.html`
  - `public/operator/expenses.html`
  - `assets/js/operator/*.js`
  - `assets/js/components/sidebar_operator.js`
  - `api/operator/operations.php`
- **Purpose/current contents:** Unified walk-in sales, sales history, inventory, customer orders, routing/delivery, payroll, and expense operations.
- **Evidence:** Login redirects to it; `sidebar_operator.js` is the final Branch Operator navigation; page JS guards use `branch_operator`.
- **Dependencies/references:** Shared protected APIs plus `operator/operations.php`.
- **Recommended action:** Keep and treat as the canonical Branch Operator implementation.

### Customer portal

- **Paths:**
  - `public/customer/index.html`
  - `public/customer/login.html`
  - `public/customer/register.html`
  - `public/customer/about.html`
  - `public/customer/privacy.html`
  - `public/customer/terms.html`
  - `assets/js/customer/*.js`
  - `api/customer/index.php`
  - `api/customer/accounts.php`
  - `database/migrations/20261108120000_customer_delivery_requests.sql`
  - `database/migrations/20261204_customer_accounts.sql`
- **Purpose/current contents:** Public store/request/registration/login/status workflow.
- **Evidence:** Customer pages are linked by each other and call the customer APIs.
- **Dependencies/references:** Shared auth, icons, customer CSS, and customer delivery tables/API actions.
- **Recommended action:** Keep.

### Shared core files

- **Paths:**
  - `assets/js/components/icons.js`
  - `assets/js/components/mobile-navigation.js`
  - `assets/js/components/date-display.js`
  - `assets/js/components/datepicker.js`
  - `assets/js/theme.js`
  - `assets/js/chart.js`
  - `assets/css/light-theme.css`
  - `assets/css/responsive.css`
  - `assets/css/components/role-sidebar.css`
  - `assets/css/pages/operator-shell.css`
  - `assets/css/pages/superadmin.css`
- **Purpose/current contents:** Shared icons, navigation, date controls, themes, charting, and final role layouts.
- **Evidence:** Referenced by current Super Admin, Branch Operator, login, and/or customer pages.
- **Dependencies/references:** Final pages and legacy compatibility pages.
- **Recommended action:** Keep. `rider-route-map.js` is also required despite its legacy filename.

### Core business APIs

- **Paths:**
  - `api/products/index.php`
  - `api/inventory/index.php`
  - `api/sales/index.php`
  - `api/deliveries/index.php`
  - `api/routes/index.php`
  - `api/expenses/index.php`
  - `api/payroll/index.php`
  - `api/reports/index.php`
  - `api/dashboard/index.php`
- **Purpose/current contents:** Product, inventory, POS, delivery, route, expense, payroll, report, and dashboard operations.
- **Evidence:** Referenced by final Super Admin or Operator JavaScript.
- **Dependencies/references:** Shared database/auth/response/location helpers and final pages.
- **Recommended action:** Keep. Review endpoint-specific branch and role logic as noted below.

### Managed role migrations

- **Paths:**
  - `database/migrations/20261130_batch1_role_restructuring.sql`
  - `database/migrations/20261201_super_admin_operations.sql`
  - `database/migrations/20261211_branch_operator_payroll_rate.sql`
  - `database/migrations/20261211_operator_attendance.sql`
  - `database/migrations/20261209_customer_product_pricing.sql`
  - `database/migrations/20261210_50kg_towngaz_price_options.sql`
  - `database/migrations/20261211_explicit_product_price_columns.sql`
- **Purpose/current contents:** Role restructuring, centralized operations, operator payroll/attendance, and current pricing schema.
- **Evidence:** These correspond to active endpoint checks and final UI features.
- **Dependencies/references:** `auth_check.php`, `users/index.php`, `superadmin/index.php`, `operator/operations.php`, and POS/product APIs.
- **Recommended action:** Keep and include in release/deployment migration sequence.

## Code Inconsistencies

### Legacy role names remain in comments and compatibility code

- **Paths:**
  - `api/auth/login.php`
  - `api/helpers/auth_check.php`
  - `api/helpers/jwt.php`
  - `api/sales/index.old`
  - `boms technical reference.md`
- **Evidence:** Comments and JWT documentation still describe `admin`, `employee`, and `deliverer`. `auth_check.php` also repeats `requireAuth('admin')`, `employee`, and `deliverer` examples.
- **Dependencies/references:** Modern code uses `super_admin` and `branch_operator`; stale comments do not change runtime behavior.
- **Recommended action:** Update documentation/comments to the three-role model. Do not change runtime token role strings unless migrating old accounts first.

### Legacy POS logic differs from finalized POS pricing

- **Paths:**
  - `assets/js/employee/pos.js`
  - `assets/js/admin/pos.js`
  - `public/employee/pos.html`
  - `public/admin/pos.html`
- **Evidence:** Legacy POS code uses `p.price` or older price fields. The active `assets/js/operator/pos.js` and `api/sales/index.php` use `with_tank_price`, `exchange_price`, accessory behavior, and exchange restrictions.
- **Dependencies/references:** Shared `products/index.php` and `sales/index.php`.
- **Recommended action:** Do not expose or reuse legacy POS. Remove or clearly mark it as compatibility-only.

### Dashboard naming is inconsistent with the Branch Operator role

- **Paths:**
  - `api/dashboard/index.php`
  - `public/operator/dashboard.html`
  - `assets/js/operator/dashboard.js`
- **Evidence:** The UI/API query says “Active Employees” and counts `employees`, although the operating role is Branch Operator.
- **Dependencies/references:** `employees` table and operator employee-profile synchronization.
- **Recommended action:** Rename UI to “Active Branch Operators” and use `users.role='branch_operator'`, or document that the employee-table row is a payroll profile.

### Operator dashboard branch switcher is contradictory

- **Paths:**
  - `public/operator/dashboard.html`
  - `assets/js/operator/dashboard.js`
- **Evidence:** The HTML includes Branch A/Branch B controls, but `operator/dashboard.js` removes `.branch-switcher` on DOM load and the API is branch-restricted unless a temporary assignment exists.
- **Dependencies/references:** `dashboard/index.php` and `requireBranchAccess()`.
- **Recommended action:** Remove the dead HTML controls or render them only when temporary authorization is active.

### Legacy employee pages retain branch/role-copy mismatches

- **Paths:**
  - `public/employee/dashboard.html`
  - `assets/js/employee/dashboard.js`
  - `assets/js/employee/inventory.js`
  - `assets/js/employee/orders.js`
- **Evidence:** Some employee pages guard `branch_operator`; other legacy UI text still calls the user an employee and links among old Employee routes.
- **Dependencies/references:** Modern shared APIs and legacy HTML navigation.
- **Recommended action:** Retire these routes or replace their copy and navigation with the Branch Operator workspace.

### Legacy and final sidebars duplicate navigation

- **Paths:**
  - `assets/js/components/sidebar.js`
  - `assets/js/components/sidebar_superadmin.js`
  - `assets/js/components/sidebar_employee.js`
  - `assets/js/components/sidebar_deliverer.js`
  - `assets/js/components/sidebar_operator.js`
- **Evidence:** Multiple sidebar builders implement overlapping navigation.
- **Dependencies/references:** Legacy and final role pages.
- **Recommended action:** Keep only `sidebar_superadmin.js` and `sidebar_operator.js` after legacy routes are removed.

### Legacy Admin and Super Admin modules duplicate business logic

- **Paths:**
  - `assets/js/admin/*`
  - `assets/js/superadmin/*`
  - `public/admin/*`
  - `public/superadmin/*`
- **Evidence:** Both sets implement dashboard, inventory, deliveries, payroll, sales, and reports.
- **Dependencies/references:** Shared APIs plus separate UI implementations.
- **Recommended action:** Remove legacy modules only after feature-by-feature confirmation against Super Admin pages.

### Employee endpoint uses incorrect Super Admin branch for writes

- **Path:** `api/employees/index.php`
- **Evidence:** POST and PUT associate or validate records using `$user['branch_id']`, while Super Admin is centralized and may need to manage both branches. GET already accepts a branch filter.
- **Dependencies/references:** `assets/js/admin/employees.js`, `employees` table.
- **Recommended action:** If this endpoint is retained, require an explicit branch ID and enforce Super Admin cross-branch write access consistently.

### Super Admin single-sale lookup does not support centralized branch access

- **Path:** `api/sales/index.php`
- **Evidence:** The `GET ?id=` query requires `s.branch_id = ?` where the user branch is used. Super Admin currently has default branch ID 1, even though the role is centralized.
- **Dependencies/references:** Final Sales/Reports/Delivery flows and `sales` table.
- **Recommended action:** For single-sale lookup, validate the sale’s branch through `requireBranchAccess()` or add explicit branch authorization. Super Admin should be allowed across branches.

### Legacy account fallback leaves old active accounts unactionable

- **Paths:**
  - `api/auth/login.php`
  - `api/users/index.php`
  - `database/migrations/20261130_batch1_role_restructuring.sql`
- **Evidence:** The login redirect map recognizes only `super_admin` and `branch_operator`. Legacy `admin`, `employee`, and `deliverer` accounts can still authenticate and receive JWTs if preserved as Active, but redirect to the login page and are rejected by modern role checks.
- **Dependencies/references:** `users.role`, JWT claims, migration fallback logic.
- **Recommended action:** Add an approved migration/deactivation process or explicitly reject legacy roles at login. Prevent accidental active legacy accounts.

### Outdated technical reference

- **Paths:**
  - `boms technical reference.md`
  - `boms.md`
- **Evidence:** They describe `admin`, `employee`, `deliverer`, old Admin folders, and old dashboard architecture.
- **Dependencies/references:** No runtime dependency.
- **Recommended action:** Update or mark as superseded by the current role restructuring and implementation reports.

## Security Concerns

### Staff and customer JWTs are stored in browser localStorage

- **Paths:**
  - `assets/js/auth.js`
  - `assets/js/api.js`
  - `assets/js/customer/auth.js`
  - `api/helpers/jwt.php`
- **Purpose/current contents:** Staff/customer JWT persistence and bearer-token sending.
- **Evidence:** Tokens are read/written through localStorage. Any successful XSS can expose them. The technical reports also identify this as a remaining limitation.
- **Dependencies/references:** All protected API calls.
- **Recommended action:** Prioritize CSP/XSS hardening. A future migration to HttpOnly secure cookies requires CSRF protection and a coordinated frontend change.

### Legacy active accounts must not remain in login-eligible state

- **Paths:**
  - `database/migrations/20261130_batch1_role_restructuring.sql`
  - `api/auth/login.php`
  - `api/users/index.php`
- **Purpose/current contents:** Additive migration preserves old role values and passwords.
- **Evidence:** Legacy roles remain in the `users.role` ENUM and may remain Active. Login does not provide a final-role dashboard for them, but the account can authenticate before authorization rejects operations.
- **Dependencies/references:** JWT verification and role-specific APIs.
- **Recommended action:** Complete account migration and deactivate legacy users after replacement accounts are tested. Add server-side rejection or no-redirect handling.

### Branch isolation is not consistently centralized for item-level reads

- **Paths:**
  - `api/sales/index.php`
  - `api/employees/index.php`
  - `api/deliveries/index.php`
  - `api/routes/index.php`
- **Purpose/current contents:** Item/list and branch-access operations.
- **Evidence:** Several list operations use `authorizedRequestBranch()` or `requireBranchAccess()`, but item-level queries can bind directly to `$user['branch_id']`, and legacy/centralized behavior is inconsistent.
- **Dependencies/references:** `requireBranchAccess()`, temporary branch assignments, Super Admin central access.
- **Recommended action:** Audit every `SELECT/UPDATE/DELETE` endpoint for explicit branch ownership and test Super Admin cross-branch reads plus Operator cross-branch denial/temporary assignment behavior.

### Public customer request endpoint lacks business authentication

- **Paths:**
  - `api/customer/index.php`
  - `public/customer/index.html`
- **Purpose/current contents:** Public delivery request submission and status lookup.
- **Evidence:** The endpoint is intentionally public, and status lookup depends on reference/phone fields. It can expose or allow enumeration of request data if validation is weak.
- **Dependencies/references:** `deliveries` table and customer request schema.
- **Recommended action:** Retain public submission but review rate limiting, request-token handling, phone/reference masking, and status lookup enumeration protections.

### Development test endpoint should not be internet-accessible

- **Path:** `public/test-osrm.php`
- **Purpose/current contents:** External routing diagnostic endpoint.
- **Evidence:** Deployment report excludes it for production; no application route uses it.
- **Dependencies/references:** cURL and public router-proxy service.
- **Recommended action:** Remove or restrict to local development.

### `.env` and deployment secrets require deployment verification

- **Paths:**
  - `api/config/env.php`
  - `api/config/database.php`
  - `api/helpers/jwt.php`
- **Purpose/current contents:** Environment loading, database credentials, and JWT secret checks.
- **Evidence:** Runtime configuration depends on environment variables and rejects missing/short JWT secrets in a controlled way. The packaging copy must not include a real `.env`.
- **Dependencies/references:** Deployment package, database, all authenticated APIs.
- **Recommended action:** Keep `.env.example`/deployment instructions; verify production secrets are not included in the ZIP or extracted deployment snapshot.

## Recommended Cleanup Order

1. **Check external URLs** — Still pending: verify no external bookmarks/integrations depend on the removed legacy URLs.
2. **Verify final role parity** — Code-level replacements remain in place; complete browser-level testing before relying on the cleanup.
3. **Fix role and branch authorization** — Completed for retired-role login rejection and direct sale reads; test all endpoint/temporary-assignment combinations manually.
4. **Preserve payroll profiles** — Kept `employees` as a payroll/history table; it is not treated as an obsolete table.
5. **Remove legacy runtime modules** — Completed for Admin, Employee, and Deliverer pages/scripts/sidebars and unused stylesheets.
6. **Remove archived sales API** — Completed: `api/sales/index.old` removed.
7. **Remove development test endpoint** — Completed: `public/test-osrm.php` removed.
8. **Regenerate deployment package** — Completed at `Deployment/infinityfree/`; the old `Deployment/infinityfree-demo/` snapshot remains untouched for reference and should not be used as the new upload source.
9. **Retire historical SQL** — The rider and superseded price SQL were moved to `database/archive/`; other manual SQL remains for verification and must not be replayed blindly.
10. **Update documentation** — Completed for `boms.md` and `boms technical reference.md`; historical feature reports remain as records.
11. **Run cleanup smoke tests** — Static syntax/reference checks are required; real browser, database import, and host tests remain deployment prerequisites.
