# TalentSpread Database

MySQL 8.4 schema for the TalentSpread multi-production-house talent recruitment portal.

## Scope

- **16 tables total:** 10 core application tables and 6 subscription-related tables.
- Schema-only folder: no application code is changed by these files.
- **No seed data is included** — no subscription prices, plans, plan features, users, or demo records.
- Every table file contains exactly one `CREATE TABLE` statement.
- Rules that span multiple tables or rows are enforced in PHP inside transactions and are documented below. Where MySQL 8.4 can enforce a rule with a generated column and unique index, that is done in the schema.

## Requirements

- MySQL 8.4
- InnoDB storage engine
- `utf8mb4` character set with `utf8mb4_0900_ai_ci` collation
- Every database connection must set the session time zone to UTC (`+00:00`); see [UTC session time zone](#utc-session-time-zone).

## Execution order

Run the files in the exact order below. The numbering is global across both schema folders.

| Step | File | Creates |
|---:|---|---|
| 0 | `schema/00_database.sql` | `talentspread_db` database only |
| 1 | `schema/01_core/01_users.sql` | `users` |
| 2 | `schema/01_core/02_production_houses.sql` | `production_houses` |
| 3 | `schema/01_core/03_production_members.sql` | `production_members` |
| 4 | `schema/01_core/04_talent_profiles.sql` | `talent_profiles` |
| 5 | `schema/01_core/05_portfolio_media.sql` | `portfolio_media` |
| 6 | `schema/01_core/06_openings.sql` | `openings` |
| 7 | `schema/01_core/07_applications.sql` | `applications` |
| 8 | `schema/01_core/08_application_media.sql` | `application_media` |
| 9 | `schema/01_core/09_application_status_history.sql` | `application_status_history` |
| 10 | `schema/01_core/10_notifications.sql` | `notifications` |
| 11 | `schema/02_subscriptions/11_subscription_plans.sql` | `subscription_plans` |
| 12 | `schema/02_subscriptions/12_plan_features.sql` | `plan_features` |
| 13 | `schema/02_subscriptions/13_subscriptions.sql` | `subscriptions` |
| 14 | `schema/02_subscriptions/14_payments.sql` | `payments` |
| 15 | `schema/02_subscriptions/15_company_settings.sql` | `company_settings` |
| 16 | `schema/02_subscriptions/16_company_features.sql` | `company_features` |

Example manual execution (run from the project root, using your own MySQL credentials):

```bash
mysql -u <user> -p < database/schema/00_database.sql
mysql -u <user> -p < database/schema/01_core/01_users.sql
mysql -u <user> -p < database/schema/01_core/02_production_houses.sql
mysql -u <user> -p < database/schema/01_core/03_production_members.sql
mysql -u <user> -p < database/schema/01_core/04_talent_profiles.sql
mysql -u <user> -p < database/schema/01_core/05_portfolio_media.sql
mysql -u <user> -p < database/schema/01_core/06_openings.sql
mysql -u <user> -p < database/schema/01_core/07_applications.sql
mysql -u <user> -p < database/schema/01_core/08_application_media.sql
mysql -u <user> -p < database/schema/01_core/09_application_status_history.sql
mysql -u <user> -p < database/schema/01_core/10_notifications.sql
mysql -u <user> -p < database/schema/02_subscriptions/11_subscription_plans.sql
mysql -u <user> -p < database/schema/02_subscriptions/12_plan_features.sql
mysql -u <user> -p < database/schema/02_subscriptions/13_subscriptions.sql
mysql -u <user> -p < database/schema/02_subscriptions/14_payments.sql
mysql -u <user> -p < database/schema/02_subscriptions/15_company_settings.sql
mysql -u <user> -p < database/schema/02_subscriptions/16_company_features.sql
```

Each table file also contains `USE talentspread_db;`, so the files can be run individually without passing a database name.

On Windows PowerShell, input redirection with `<` is not supported. Use `Get-Content` piped to `mysql` instead:

```powershell
Get-Content database/schema/00_database.sql | mysql -u <user> -p
Get-Content database/schema/01_core/01_users.sql | mysql -u <user> -p
# ...continue in the same order as the table above
```

## Database execution status

**Status: COMPLETE — all 16 tables created and verified on MySQL 8.4.9.**

Record of the initial schema rollout. This section records what actually ran; it does not change the approved schema, the execution order, or any design decision documented in this file.

- **Database:** `talentspread_db`
- **MySQL Server:** 8.4.9
- **Setup file `schema/00_database.sql`:** executed successfully
- **Schema execution:** complete — **16 of 16 tables**
- **Outstanding steps:** none; nothing is pending verification

| Step | Table | Group | Status |
|---:|---|---|---|
| 1 | `users` | Core | **Verified created** |
| 2 | `production_houses` | Core | **Verified created** |
| 3 | `production_members` | Core | **Verified created** |
| 4 | `talent_profiles` | Core | **Verified created** |
| 5 | `portfolio_media` | Core | **Verified created** |
| 6 | `openings` | Core | **Verified created** |
| 7 | `applications` | Core | **Verified created** |
| 8 | `application_media` | Core | **Verified created** |
| 9 | `application_status_history` | Core | **Verified created** |
| 10 | `notifications` | Core | **Verified created** |
| 11 | `subscription_plans` | Subscription | **Verified created** |
| 12 | `plan_features` | Subscription | **Verified created** |
| 13 | `subscriptions` | Subscription | **Verified created** |
| 14 | `payments` | Subscription | **Verified created** |
| 15 | `company_settings` | Subscription | **Verified created** |
| 16 | `company_features` | Subscription | **Verified created** |

### MySQL verification results

Verified against `talentspread_db` on MySQL 8.4.9. Every count matches the approved schema definition exactly.

| Object | Expected | Verified |
|---|---:|---:|
| Tables | 16 | **16** |
| PRIMARY KEY constraints | 16 | **16** |
| FOREIGN KEY constraints | 23 | **23** |
| CHECK constraints | 26 | **26** |
| UNIQUE constraints | 14 | **14** |
| VIRTUAL generated columns | 4 | **4** |
| Core tables (`01`–`10`) | 10 | **10** |
| Subscription tables (`11`–`16`) | 6 | **6** |

Execution produced no drift: no missing or extra table, key, constraint, or generated column relative to the files in this folder.

### Execution notes

- All tables were created with `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci`.
- The four generated columns are `VIRTUAL`: `production_members.owner_production_house_id`, `portfolio_media.primary_talent_profile_id`, `applications.active_application_marker`, and `subscriptions.current_house_id` (see [Generated columns](docs/schema-overview.md#generated-columns-4)). MySQL 8.4 requires that form where a generated column's base columns carry `CASCADE` foreign-key actions; the earlier `STORED` form was rejected with `ERROR 1215`.
- No seed data was loaded. The schema contains no `INSERT` statements, so there are no plan rows, prices, feature rows, users, or demo records.
- Re-running any file is a no-op: `CREATE TABLE IF NOT EXISTS` cannot duplicate or alter an existing table (see [Important safety notes](#important-safety-notes)).

### Re-verification (read-only)

These queries only read metadata and can be re-run at any time:

```sql
SELECT table_name
FROM information_schema.tables
WHERE table_schema = 'talentspread_db'
ORDER BY table_name;
```

```sql
SELECT
  (SELECT COUNT(*) FROM information_schema.tables
     WHERE table_schema = 'talentspread_db')                        AS tables,
  (SELECT COUNT(DISTINCT table_name, constraint_name)
     FROM information_schema.table_constraints
     WHERE table_schema = 'talentspread_db'
       AND constraint_type = 'PRIMARY KEY')                         AS primary_keys,
  (SELECT COUNT(DISTINCT table_name, constraint_name)
     FROM information_schema.table_constraints
     WHERE table_schema = 'talentspread_db'
       AND constraint_type = 'FOREIGN KEY')                         AS foreign_keys,
  (SELECT COUNT(DISTINCT table_name, constraint_name)
     FROM information_schema.table_constraints
     WHERE table_schema = 'talentspread_db'
       AND constraint_type = 'CHECK')                               AS check_constraints,
  (SELECT COUNT(DISTINCT table_name, index_name)
     FROM information_schema.statistics
     WHERE table_schema = 'talentspread_db'
       AND non_unique = 0 AND index_name <> 'PRIMARY')              AS unique_indexes;
```

```sql
SELECT table_name, column_name, extra
FROM information_schema.columns
WHERE table_schema = 'talentspread_db'
  AND extra LIKE '%GENERATED%'
ORDER BY table_name;
```

The third query should return exactly four rows, each with `extra` = `VIRTUAL GENERATED`.

## Important safety notes

- `CREATE TABLE IF NOT EXISTS` is used so re-running a file cannot create duplicate tables.
- `IF NOT EXISTS` does **not** migrate an existing table. If a table already exists with a different structure, it is left unchanged. This includes the generated columns, unique indexes, `CHECK` constraints, and foreign-key actions defined in these files; an existing installation with older tables needs a separate migration.
- `CREATE DATABASE IF NOT EXISTS` creates `talentspread_db` with `utf8mb4` / `utf8mb4_0900_ai_ci` only when the database does not exist. If the database already exists, its existing default character set and collation are **not** changed. Verify (and alter separately if needed) before relying on the database defaults.
- Back up any existing database before running these files.
- Do not run these files against a database that already contains unrelated tables unless that is intentional.
- This folder contains no credentials and makes no connection by itself.

## UTC session time zone

- All `DATETIME` values in this schema represent UTC wall-clock time. MySQL `DATETIME` has no time zone and performs no conversion.
- `CURRENT_TIMESTAMP` and `ON UPDATE CURRENT_TIMESTAMP` are evaluated using the session `time_zone`.
- **Every** database connection (web request, CLI, migration script, cron job, worker) must run this immediately after connecting, before any reads or writes:

```sql
SET time_zone = '+00:00';
```

- The numeric offset `+00:00` is used instead of a named time zone so MySQL time-zone tables are not required.
- PHP converts UTC values to the user's display time zone only when presenting them, and converts user input back to UTC before writing.

## Production-house ownership and membership transactions

Use the `member_role` column (not `role`) for the membership role. Its values are `owner`, `admin`, `recruiter`, and `member`.

Each production house has **one primary owner**:

- `production_houses.owner_user_id` records the owner user.
- The same user must have a `production_members` row for that production house with `member_role = 'owner'` and `status = 'active'`.
- At most one `member_role = 'owner'` row per production house is enforced in the database by the generated column `production_members.owner_production_house_id` and unique index `uq_production_members_owner_house`.
- Keeping `production_houses.owner_user_id` synchronized with that owner membership row, and ensuring at least one owner exists, is enforced by PHP in one transaction.

### Creating a production house

Creating a production house and its owner membership must happen in one database transaction:

```sql
BEGIN;

INSERT INTO production_houses (owner_user_id, name, slug, status)
VALUES (:owner_user_id, :name, :slug, 'active');

INSERT INTO production_members
    (production_house_id, user_id, member_role, status, joined_at)
VALUES
    (LAST_INSERT_ID(), :owner_user_id, 'owner', 'active', CURRENT_TIMESTAMP);

COMMIT;
```

If either insert fails, roll back the transaction. This prevents an ownerless production house and keeps `production_houses.owner_user_id` consistent with the owner row in `production_members`.

### Changing ownership

Ownership transfer must update `production_houses.owner_user_id` and `production_members.member_role` in one transaction. Demote the current owner row first so the one-owner unique index is never violated, then promote the new owner, then update the house row:

```sql
BEGIN;

-- Serialize ownership changes for this production house.
SELECT id FROM production_houses WHERE id = :production_house_id FOR UPDATE;

-- Demote the existing owner membership(s).
UPDATE production_members
SET member_role = 'admin'
WHERE production_house_id = :production_house_id
  AND member_role = 'owner'
  AND user_id <> :new_owner_user_id;

-- Promote or create the new owner membership.
INSERT INTO production_members
    (production_house_id, user_id, member_role, status, joined_at)
VALUES
    (:production_house_id, :new_owner_user_id, 'owner', 'active', CURRENT_TIMESTAMP)
ON DUPLICATE KEY UPDATE
    member_role = 'owner',
    status = 'active',
    joined_at = COALESCE(joined_at, CURRENT_TIMESTAMP);

UPDATE production_houses
SET owner_user_id = :new_owner_user_id
WHERE id = :production_house_id;

COMMIT;
```

If any statement fails, roll back. PHP must validate that the new owner is an eligible active user before running the transaction.

## Application lifecycle, reapplication, and status history

### Statuses and active-only uniqueness

`applications.status` has these values:

- **Active statuses:** `submitted`, `under_review`, `shortlisted`, `interview`, `approved`
- **Terminal statuses:** `rejected`, `withdrawn`

Reapplication rule:

- A talent may have **only one active application per opening**.
- `rejected` and `withdrawn` applications are preserved and **release the active slot**.
- A talent may submit a new application to the same opening after a previous application is `rejected` or `withdrawn`.
- Historical application rows and all `application_status_history` rows remain intact.

This is enforced in the database by the virtual generated column `applications.active_application_marker` (value `1` for the five active statuses, `NULL` for `rejected`/`withdrawn`) and the unique index `uq_applications_active_opening_talent (opening_id, talent_profile_id, active_application_marker)`. Because MySQL unique indexes allow multiple `NULL` values, any number of rejected/withdrawn rows may coexist for one opening/talent pair, while two active rows are rejected.

### Creation and status-change transactions

Application creation and its initial history row must be written in one transaction:

```sql
BEGIN;

INSERT INTO applications (opening_id, talent_profile_id, status)
VALUES (:opening_id, :talent_profile_id, 'submitted');

INSERT INTO application_status_history
    (application_id, from_status, to_status, changed_by_user_id, note)
VALUES
    (LAST_INSERT_ID(), NULL, 'submitted', :changed_by_user_id, :note);

COMMIT;
```

Every application status update and its corresponding history insertion must also happen in one transaction:

```sql
BEGIN;

SELECT status
FROM applications
WHERE id = :application_id
FOR UPDATE;

-- PHP validates the transition from the current status to :to_status here.

UPDATE applications
SET status = :to_status
WHERE id = :application_id
  AND status = :from_status;

INSERT INTO application_status_history
    (application_id, from_status, to_status, changed_by_user_id, note)
VALUES
    (:application_id, :from_status, :to_status, :changed_by_user_id, :note);

COMMIT;
```

If either the update or the history insert fails, roll back both. A duplicate-key error (MySQL error 1062) on `uq_applications_active_opening_talent` means an active application already exists; roll back and report that conflict. `application_status_history` is append-only: do not update or delete history rows in normal operation.

### Do not hard-delete applications

`application_media.application_id` and `application_status_history.application_id` both use `ON DELETE RESTRICT`. Applications should be **withdrawn or transitioned through statuses** instead of hard-deleted. Direct hard deletion is blocked while any submitted media or status history rows exist.

## Tenant isolation and authorization

The schema keeps tenant ownership on parent tables only: `openings.production_house_id`, `subscriptions.production_house_id`, and `production_house_id` on `production_members`, `company_settings`, and `company_features`. Child tables such as `applications`, `application_media`, `application_status_history`, and `payments` do not have a `production_house_id` column. Cross-table rules below are mandatory PHP service/repository requirements.

1. **Validate active membership for every production-house operation.** Before reading or mutating production-house data, verify the authenticated user has a `production_members` row with the same `production_house_id`, `user_id`, and `status = 'active'`. `invited`, `suspended`, and `removed` memberships must be denied. Apply any additional role checks required by policy (`owner`, `admin`, `recruiter`, `member`).

2. **Scope all application queries through `openings.production_house_id`:**

```sql
SELECT a.*
FROM applications a
JOIN openings o ON o.id = a.opening_id
WHERE a.id = :application_id
  AND o.production_house_id = :production_house_id;
```

The same join/`EXISTS` scope must be used for list queries and for updates, including status changes before inserting `application_status_history`.

3. **Scope all payment queries through `subscriptions.production_house_id`:**

```sql
SELECT p.*
FROM payments p
JOIN subscriptions s ON s.id = p.subscription_id
WHERE p.id = :payment_id
  AND s.production_house_id = :production_house_id;
```

4. **Validate `openings.created_by_user_id` against active membership in the same production house.** The foreign key only confirms the user exists. On every opening insert/update where `created_by_user_id` is not `NULL`, PHP must verify:

```sql
SELECT 1
FROM production_members
WHERE production_house_id = :production_house_id
  AND user_id = :created_by_user_id
  AND status = 'active';
```

If no row is returned, reject the write.

5. **Scope all other production-house tables directly by `production_house_id`.** `production_members`, `openings`, `subscriptions`, `company_settings`, and `company_features` reads and writes must filter by the already-authorized production-house ID. Do not trust a client-supplied ID without the active-membership check.

6. **Authorization test recommendations.** Add automated tests covering at least:
   - Non-members, `invited`, `suspended`, and `removed` users are denied all production-house reads and writes.
   - A member of production house A cannot read or mutate openings, applications, application media, status history, subscriptions, payments, settings, or features belonging to house B by changing IDs.
   - Application detail/status/list endpoints reject an application whose opening belongs to another production house.
   - Payment detail/list endpoints reject a payment whose subscription belongs to another production house.
   - Creating or updating an opening with a `created_by_user_id` who is not an active member of the same production house fails.
   - Creating or updating `company_features` with a cross-house subscription, a plan feature from another plan, or a mismatched `feature_key` fails and rolls back.
   - A failed ownership transfer or production-house creation rolls back both rows.
   - Concurrent requests cannot create two current subscriptions or two active applications for the same opening/talent pair.
   - Direct HTTP requests to any file under `/database/` return `403`.

## Application media ownership validation

`application_media.portfolio_media_id` is optional (`NULL` allowed). **Every `INSERT` and `UPDATE` write path** in PHP must verify that the referenced portfolio item belongs to the talent who owns the application:

```text
portfolio_media.talent_profile_id
    ==
applications.talent_profile_id
```

for the application identified by `application_media.application_id`.

If the portfolio item does not belong to the applying talent, reject the link or store `NULL`. `application_media` preserves snapshot fields (`media_type`, `title`, `url`, `thumbnail_url`) so submitted application media remains historically accurate even if the original portfolio item is later edited or deleted. When a portfolio item is deleted, the FK sets `portfolio_media_id` to `NULL` and the snapshot remains.

## Portfolio primary media

- At most one `portfolio_media` row per `talent_profile_id` may have `is_primary = 1`. This is enforced by the virtual generated column `primary_talent_profile_id` (equals `talent_profile_id` only when `is_primary = 1`, otherwise `NULL`) and unique index `uq_portfolio_media_primary_talent_profile`.
- To change the primary item, clear the old primary first, then set the new one, in one transaction:

```sql
BEGIN;

UPDATE portfolio_media
SET is_primary = FALSE
WHERE talent_profile_id = :talent_profile_id
  AND is_primary = TRUE;

UPDATE portfolio_media
SET is_primary = TRUE
WHERE id = :media_id
  AND talent_profile_id = :talent_profile_id;

COMMIT;
```

If either statement fails, roll back. A talent profile is not required to have a primary item; PHP decides whether one is needed for display.

## Company feature entitlement validation

`company_features` stores one current entitlement per `(production_house_id, feature_key)`.

- When a feature changes, **update the existing row**. Do not insert a new version row. Historical entitlement versioning is not part of the current scope.
- `effective_from` and `effective_to` are optional validity bounds for that single current entitlement row (for example a temporary override/add-on). They are **not** a history mechanism, and the existing `CHECK` only verifies `effective_to > effective_from` when both are present.
- Each `INSERT` or `UPDATE` must perform validation and the write in the **same transaction**; roll back on any failure:

1. `subscription_id`, when present, must reference a `subscriptions` row whose `production_house_id` equals `company_features.production_house_id`.
2. `plan_feature_id`, when present, must reference a `plan_features` row whose `plan_id` equals the referenced subscription's `plan_id`.
3. The referenced `plan_features.feature_key` must equal `company_features.feature_key`.
4. When `source = 'plan'`, both `subscription_id` and `plan_feature_id` must be present.
5. For `source` values `addon`, `override`, and `trial`, links are optional. If `plan_feature_id` is set, `subscription_id` must also be set so the plan ownership can be verified. A non-`plan` row with both links `NULL` is allowed.
6. For `source = 'plan'`, the effective limit/boolean must be derived from the referenced `plan_features` row unless a deliberate override row is stored. PHP must reject values that do not conform to `plan_features.feature_type`.

Example transactional validation:

```sql
BEGIN;

SELECT id, production_house_id, plan_id
FROM subscriptions
WHERE id = :subscription_id
FOR SHARE;

SELECT pf.id, pf.plan_id, pf.feature_key
FROM plan_features pf
WHERE pf.id = :plan_feature_id
FOR SHARE;

-- PHP checks:
--   subscription.production_house_id = :production_house_id
--   plan_features.plan_id = subscription.plan_id
--   plan_features.feature_key = :feature_key
--   source <> 'plan' OR (:subscription_id IS NOT NULL AND :plan_feature_id IS NOT NULL)

INSERT INTO company_features
    (production_house_id, subscription_id, plan_feature_id, feature_key,
     is_enabled, limit_value, source, effective_from, effective_to)
VALUES
    (:production_house_id, :subscription_id, :plan_feature_id, :feature_key,
     :is_enabled, :limit_value, :source, :effective_from, :effective_to);

COMMIT;
```

If validation or the write fails, roll back. These cross-table rules are enforced in PHP because MySQL foreign keys cannot compare columns across the two referenced tables.

### Feature types and value formats

| `plan_features.feature_type` | `plan_features.feature_value` | `company_features.is_enabled` / `limit_value` |
|---|---|---|
| `boolean` | Must be `'0'` or `'1'` | `is_enabled` carries the effective on/off state; `limit_value` must be `NULL` |
| `limit` | A base-10 non-negative integer string that fits in `INT UNSIGNED` (`0` to `4294967295`) | `limit_value` carries the effective non-negative integer limit when enabled and must be `NULL` when disabled |
| `text` | Any string up to 255 characters | `is_enabled` carries the effective on/off state; `limit_value` must be `NULL` |

`plan_features.feature_value` is stored as `VARCHAR(255)` for flexibility, so PHP must trim, validate, and parse it according to `feature_type` before inserting or updating either table. Invalid formats or out-of-range limits must be rejected; do not rely on implicit type conversion.

## Subscription statuses and concurrency protection

`subscriptions.status` values are `trialing`, `active`, `past_due`, `canceled`, and `expired`.

- **Current statuses:** `trialing` and `active`.
- The database allows **at most one current subscription per production house**. This is enforced by the virtual generated column `subscriptions.current_house_id`, which equals `production_house_id` when `status` is `trialing` or `active` and `NULL` otherwise, together with unique index `uq_subscriptions_current_house`.
- `past_due`, `canceled`, and `expired` rows generate `NULL`, so any number of historical non-current rows may coexist for one production house.
- The unique index is the final concurrency guard: if two concurrent transactions try to insert or leave two `trialing`/`active` rows for the same production house, MySQL rejects one with a duplicate-key error (1062). PHP must catch that error, roll back, and return a conflict response.
- For multi-step changes (plan switch, reactivation, replacement subscription), use a transaction and lock the production house parent row first to serialize operations for that house:

```sql
BEGIN;

SELECT id
FROM production_houses
WHERE id = :production_house_id
FOR UPDATE;

-- Move the existing current subscription out of trialing/active, or update it
-- in place. Then insert/update the new current subscription.

COMMIT;
```

If any step fails, roll back. Never leave a transaction half-applied, and always end with at most one `trialing`/`active` row. Updating a single existing current row's plan, dates, or status from `trialing` to `active` does not conflict with the unique index.

## Payments, refunds, and `paid_at`

`payments.status` values are `pending`, `succeeded`, `failed`, and `refunded`.

- **Full refunds only.** Partial refunds are not in the current implementation scope, so `partially_refunded` is not a valid status and no refund amount/timestamp columns are stored.
- Valid status transitions:

| From | Allowed to |
|---|---|
| `pending` | `succeeded`, `failed` |
| `succeeded` | `refunded` |
| `failed` | none (terminal for that attempt; a retry must create a new `payments` row) |
| `refunded` | none (terminal) |

- No other transitions are valid. In particular, a payment must not move back to `pending`, and `pending` cannot jump directly to `refunded`.
- `paid_at` rules:
  - `pending` and `failed`: `paid_at` must be `NULL`.
  - `succeeded`: `paid_at` is required and records when payment succeeded.
  - `refunded`: `paid_at` is required and keeps the original successful payment timestamp.
- The `paid_at` rules are enforced by `chk_payments_paid_at_status`. Status transition rules are enforced by PHP, ideally with the current status in the `UPDATE ... WHERE` condition and a check that exactly one row changed. If zero rows change, roll back and report a conflict.

## Monetary values and currency

- Monetary amounts cannot exist without a currency. This is enforced by `CHECK` constraints:
  - `openings`: `budget_min` or `budget_max` present requires `currency`.
  - `applications`: `expected_rate` present requires `currency`.
  - `subscription_plans`: `price_amount` present requires `currency`.
  - `payments`: `amount` and `currency` are both `NOT NULL`.
- `currency` columns are `CHAR(3)`. PHP must validate that any supplied currency is a 3-letter uppercase ISO 4217 code before writing; the database only enforces the required-presence rules and column length.

## Notifications and private messaging

- `notifications` is for one-way system/user events such as application status changes, opening updates, and subscription notices.
- Private messaging is **future scope**. No messaging tables exist in this schema.
- The portal-2 “Messages” screen remains a UI-only feature until a future messaging schema is approved.
- `notifications.entity_type` and `notifications.entity_id` are polymorphic references and intentionally have no foreign key.

## Web access protection

- `database/.htaccess` denies direct web access on Apache when `AllowOverride` permits the relevant access-control directives (`AuthConfig` for `Require`, `Limit` for the Apache 2.2 fallback, or `All`). If `AllowOverride` is `None` or excludes those directives, the deny rules are ignored.
- Verify protection after deployment: a direct request to any file under `/database/` (for example `/database/schema/01_core/01_users.sql` or `/database/README.md`) must return **HTTP 403**. If it returns `200`, add a server-level deny rule in the Apache virtual-host configuration or move the `database/` folder outside the web root.
- For Nginx, add an equivalent server rule:

```nginx
location ^~ /database/ {
    deny all;
}
```

- The PHP built-in web server does not read `.htaccess`; use a router script or keep `database/` outside the served document root when using it.

## Future migration candidates (not added now)

These are intentionally out of current scope and are recorded for future migration planning:

- Lifecycle timestamps for status changes: `users.deleted_at`, `production_houses.closed_at` / `suspended_at`, `production_members.suspended_at` / `removed_at`.
- Historical entitlement versioning for `company_features` if audit of past entitlements becomes required.
- Database triggers to enforce cross-table invariants (tenant/plan consistency, active owner synchronization, status-history pairing) if application-layer enforcement proves insufficient.

## Documentation

See `docs/schema-overview.md` for the relationship map, foreign-key action matrix, indexes, generated columns, and design rules.
