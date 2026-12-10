# Batch 1 — Role Restructuring

## Status

The code and migration foundation introduce `super_admin` and `branch_operator` while retaining all legacy users and historical links. The migration has **not** been applied automatically to any database.

## Existing structure assessed

The prior system used `admin`, `employee`, and `deliverer`, each with one primary `users.branch_id`. Employee POS/inventory/delivery workflows and Deliverer delivery/route workflows were separate. JWT validation already rechecked account status, role, branch, and token version on each protected API request.

## New structure

| Role | Access |
| --- | --- |
| `super_admin` | Both branches; existing administrative functions; user and temporary-assignment management. |
| `branch_operator` | Primary branch plus active temporary branch assignments; unified POS, sales history, inventory, delivery, and personal route workflows. |
| Customer | Public customer-request workflow only; unchanged. |

## Migration

Run `database/migrations/20261130_batch1_role_restructuring.sql` **once**, after a database backup. It expands the role enum and adds:

- `temporary_branch_assignments` — start/end-bound, revocable access to the other branch.
- `access_audit_log` — user-management and assignment audit events.

It does not delete or automatically deactivate any account. This is intentional: the owner must first create and test a replacement Super Admin and Branch Operators. Legacy accounts can then be made inactive through **Users & Access**, which increments `token_version` and invalidates their active tokens.

## Initial Super Admin provisioning

There is deliberately no seeded account or password. Create the first account directly in phpMyAdmin after the migration, using a bcrypt hash generated locally:

```powershell
C:\xampp\php\php.exe -r "echo password_hash('choose-a-strong-password', PASSWORD_DEFAULT), PHP_EOL;"
```

Insert the generated hash with a prepared/manual phpMyAdmin query using your chosen name and username:

```sql
INSERT INTO users (username, password, role, branch_id, full_name, status, token_version)
VALUES ('chosen_owner_username', 'PASTE_BCRYPT_HASH_HERE', 'super_admin', 1, 'Owner Name', 'Active', 0);
```

Log in with that account, create one Branch Operator for each branch from **Admin → Users & Access**, test both accounts, and only then deactivate the old `admin`, `employee`, and `deliverer` accounts.

## Authorization changes

- `api/helpers/auth_check.php` now treats `super_admin` as cross-branch and evaluates non-expired, non-revoked temporary assignments for `branch_operator` access.
- Login redirects `super_admin` to the administrative dashboard and `branch_operator` to the unified operator dashboard.
- Products, inventory, sales, deliveries, dashboard, and routes were updated to accept the new roles in their respective permitted workflows.
- Payroll, reports, expenses, employee records, and user administration remain Super Admin-only.
- The route endpoint keeps route ownership bound to the authenticated Branch Operator account.

## Temporary assignments

Only a Super Admin can create or revoke assignments through `api/users/index.php?action=assignment`. Assignments:

- do not alter the operator’s primary `branch_id`;
- become valid only between `starts_at` and `ends_at`;
- stop immediately when revoked;
- cannot overlap for the same operator and destination branch;
- are checked server-side by `requireBranchAccess`.

## Files added

- `database/migrations/20261130_batch1_role_restructuring.sql`
- `api/users/index.php`
- `api/helpers/access_audit.php`
- `public/admin/users.html`
- `assets/js/admin/users.js`
- `assets/css/pages/admin-users.css`
- `public/operator/dashboard.html`
- `assets/js/operator/dashboard.js`
- `assets/js/components/sidebar_operator.js`

## Operator page separation

The Branch Operator now has independent files under `public/operator/` and `assets/js/operator/` for Dashboard, Point of Sale, Sales History, Inventory, Customer Orders & Deliveries, Route Planning, and My Route. The pages reuse shared CSS, icons, API helpers, and map code, but the navigation no longer opens an Employee, Deliverer, or Admin page.

## Follow-up work before production activation

1. Apply the migration to a backed-up test copy first.
2. Create and test the new accounts before disabling legacy accounts.
3. Use separate Branch A and Branch B operator test accounts to verify every write endpoint under both normal and temporary assignments.
4. Add a dedicated active-branch switcher for temporary assignees before relying on temporary assignments operationally in the UI. The backend authorization foundation is present, but the legacy pages still default writes to the account’s primary branch.
5. Review the complete `api/deliveries`, `api/routes`, POS, and inventory write paths after the selected active-branch UI is introduced.

## Checks performed

- PHP syntax checks on the new authorization, user management, delivery, and route files.
- JavaScript syntax checks on the new Branch Operator sidebar and dashboard files.
- `git diff --check`.

No database migration, account deactivation, login test, or destructive sales/inventory test was performed automatically.
