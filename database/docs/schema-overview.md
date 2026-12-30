# TalentSpread Schema Overview

## 1. Scope

- **16 tables:** 10 core application tables and 6 subscription-related tables.
- **MySQL 8.4**, InnoDB, `utf8mb4` with `utf8mb4_0900_ai_ci`.
- Every primary key is `BIGINT UNSIGNED AUTO_INCREMENT`.
- No seed data, plan prices, or feature rows are included.
- No private-messaging tables are included.
- Cross-table business rules are enforced in PHP inside transactions; four single-table/row rules are additionally enforced with virtual generated columns and unique indexes (see section 6).

## 2. Naming and SQL conventions

- Tables and columns use `snake_case`.
- Every table declares `PRIMARY KEY (id)` inline. The MySQL primary index name is therefore `PRIMARY`; there are no separately named `pk_<table>` constraints.
- Foreign keys: `fk_<table>_<column>`, all with `ON UPDATE CASCADE`; `ON DELETE` actions are listed in section 5.
- Unique indexes: `uq_<table>_<description>`.
- Non-unique query indexes: `idx_<table>_<description>`.
- Check constraints: `chk_<table>_<rule>`.
- Generated columns are `VIRTUAL`, have no default value, and are named so their purpose is explicit. They are maintained by MySQL and must not be written by PHP.
- Mutable tables have `created_at` and `updated_at` (`DATETIME`, UTC). `application_media` and `application_status_history` are append-oriented and have `created_at` only.
- All `DATETIME` values are UTC wall-clock values. Every database connection must execute `SET time_zone = '+00:00';` before reads or writes; see README for details.
- Each table file uses `CREATE TABLE IF NOT EXISTS` so re-running cannot duplicate tables, but re-running does not migrate an existing table's structure.
- `CREATE DATABASE IF NOT EXISTS` sets `utf8mb4` / `utf8mb4_0900_ai_ci` only for a new database; it does not alter the default character set or collation of an already-existing database.

## 3. Table inventory

### Core tables

| # | Table | Purpose |
|---:|---|---|
| 1 | `users` | Login identity for talent, company, and admin users |
| 2 | `production_houses` | Production-house/company record and accountable owner |
| 3 | `production_members` | User membership and `member_role` inside a production house |
| 4 | `talent_profiles` | Talent-specific profile, one per talent user |
| 5 | `portfolio_media` | Talent portfolio items |
| 6 | `openings` | Production-house job/role openings |
| 7 | `applications` | Talent applications to openings |
| 8 | `application_media` | Media submitted with an application, optionally linked to portfolio media |
| 9 | `application_status_history` | Append-only application status transition log |
| 10 | `notifications` | One-way system/user notifications |

### Subscription-related tables

| # | Table | Purpose |
|---:|---|---|
| 11 | `subscription_plans` | Subscription plan catalog |
| 12 | `plan_features` | Features belonging to each plan |
| 13 | `subscriptions` | Production-house subscription periods |
| 14 | `payments` | Payment records for subscriptions |
| 15 | `company_settings` | One settings row per production house |
| 16 | `company_features` | Effective feature entitlements per production house |

“Company” in the subscription tables refers to a `production_houses` record.

## 4. Relationship map

```text
CORE
users
 ├──1:0..1── talent_profiles ──1:0..*── portfolio_media (CASCADE)
 ├──1:0..*── production_houses (owner_user_id, RESTRICT)
 ├──1:0..*── production_members (CASCADE) ──*:1── production_houses
 ├──1:0..*── openings (created_by_user_id, nullable, SET NULL)
 ├──1:0..*── application_status_history (changed_by_user_id, nullable, SET NULL)
 ├──1:0..*── notifications (user_id recipient, CASCADE)
 └──1:0..*── notifications (actor_user_id actor, nullable, SET NULL)

production_houses
 ├──1:0..*── production_members (CASCADE)
 ├──1:0..*── openings ([RESTRICT]) ──1:0..*── applications ([RESTRICT])
 │                                                ├──1:0..*── application_media ([RESTRICT])
 │                                                │                 └──0..1── portfolio_media (SET NULL)
 │                                                ├──1:0..*── application_status_history ([RESTRICT])
 │                                                └──[RESTRICT]*:1── talent_profiles
 ├──1:0..1── company_settings (CASCADE)
 ├──1:0..*── subscriptions ([RESTRICT]) ──1:0..*── payments ([RESTRICT])
 └──1:0..*── company_features (CASCADE)

SUBSCRIPTION CATALOG AND ENTITLEMENTS
subscription_plans
 ├──1:0..*── plan_features (CASCADE)
 └──1:0..*── subscriptions (plan_id, RESTRICT)

company_features
 ├──0..1── subscriptions (subscription_id, nullable, SET NULL)
 └──0..1── plan_features (plan_feature_id, nullable, SET NULL)
```

Key points:

- `[RESTRICT]` marks foreign keys whose parent row cannot be deleted while child rows exist. The restricted relationship pairs are:
  - `production_houses` → `openings`
  - `openings` → `applications`
  - `talent_profiles` → `applications`
  - `applications` → `application_media`
  - `applications` → `application_status_history`
  - `production_houses` → `subscriptions`
  - `subscriptions` → `payments`
- `company_features.subscription_id` is an optional link to `subscriptions.id`; `company_features.plan_feature_id` is an optional link to `plan_features.id`.
- `production_houses.owner_user_id` and `subscriptions.plan_id` are also `RESTRICT` parent links (see section 5).

## 5. Foreign-key action matrix

All 23 foreign keys use `ON UPDATE CASCADE`.

| Child column | Parent | On delete |
|---|---|---|
| `production_houses.owner_user_id` | `users.id` | `RESTRICT` |
| `production_members.production_house_id` | `production_houses.id` | `CASCADE` |
| `production_members.user_id` | `users.id` | `CASCADE` |
| `talent_profiles.user_id` | `users.id` | `CASCADE` |
| `portfolio_media.talent_profile_id` | `talent_profiles.id` | `CASCADE` |
| `openings.production_house_id` | `production_houses.id` | `RESTRICT` |
| `openings.created_by_user_id` | `users.id` | `SET NULL` |
| `applications.opening_id` | `openings.id` | `RESTRICT` |
| `applications.talent_profile_id` | `talent_profiles.id` | `RESTRICT` |
| `application_media.application_id` | `applications.id` | `RESTRICT` |
| `application_media.portfolio_media_id` | `portfolio_media.id` | `SET NULL` |
| `application_status_history.application_id` | `applications.id` | `RESTRICT` |
| `application_status_history.changed_by_user_id` | `users.id` | `SET NULL` |
| `notifications.user_id` | `users.id` | `CASCADE` |
| `notifications.actor_user_id` | `users.id` | `SET NULL` |
| `plan_features.plan_id` | `subscription_plans.id` | `CASCADE` |
| `subscriptions.production_house_id` | `production_houses.id` | `RESTRICT` |
| `subscriptions.plan_id` | `subscription_plans.id` | `RESTRICT` |
| `payments.subscription_id` | `subscriptions.id` | `RESTRICT` |
| `company_settings.production_house_id` | `production_houses.id` | `CASCADE` |
| `company_features.production_house_id` | `production_houses.id` | `CASCADE` |
| `company_features.subscription_id` | `subscriptions.id` | `SET NULL` |
| `company_features.plan_feature_id` | `plan_features.id` | `SET NULL` |

### Deletion guidance

- Prefer status changes or soft deletion over hard deletes:
  - users: `status = 'deleted'`
  - production houses: `status = 'closed'` or `'suspended'`
  - openings: `status = 'closed'` or `'archived'`
  - talent profiles: `status = 'hidden'` or `'suspended'`
  - applications: `status = 'withdrawn'` or `'rejected'`
  - subscriptions: `status = 'canceled'` or `'expired'`
- `production_houses` cannot be hard-deleted while `openings` or `subscriptions` reference them (`RESTRICT`). Close or suspend the production house instead when subscription records exist.
- `openings` cannot be deleted while applications reference them.
- `talent_profiles` cannot be deleted while applications reference them.
- `applications` should be withdrawn or transitioned through statuses instead of hard-deleted. Both `application_media.application_id` and `application_status_history.application_id` are `ON DELETE RESTRICT`, so a direct delete fails while either child exists.
- `subscriptions` cannot be deleted while payments reference them. If a subscription with no payments is deleted, `company_features.subscription_id` is set to `NULL`, and if a plan feature is deleted, `company_features.plan_feature_id` is set to `NULL`; PHP must then review, disable, or rebuild the affected entitlement rows.
- `company_settings` and `company_features` cascade only when a production house is hard-deleted, which is possible only when no openings and no subscriptions reference it.

## 6. Keys, generated columns, and indexes

### Primary keys

All 16 tables use `id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT` with inline `PRIMARY KEY (id)`.

### Generated columns (4)

| Table | Generated column | Expression | Purpose |
|---|---|---|---|
| `production_members` | `owner_production_house_id` `BIGINT UNSIGNED` | `CASE WHEN member_role = 'owner' THEN production_house_id ELSE NULL END` | At most one `owner` membership per production house |
| `portfolio_media` | `primary_talent_profile_id` `BIGINT UNSIGNED` | `CASE WHEN is_primary = 1 THEN talent_profile_id ELSE NULL END` | At most one primary portfolio item per talent profile |
| `applications` | `active_application_marker` `TINYINT UNSIGNED` | `1` for `submitted`, `under_review`, `shortlisted`, `interview`, `approved`; `NULL` otherwise | At most one active application per opening/talent pair |
| `subscriptions` | `current_house_id` `BIGINT UNSIGNED` | `CASE WHEN status IN ('trialing', 'active') THEN production_house_id ELSE NULL END` | At most one current (`trialing`/`active`) subscription per production house |

All four are `VIRTUAL`. A `NULL` generated value marks a row that is not subject to the uniqueness rule; MySQL unique indexes allow multiple `NULL` values, so any number of non-matching rows can coexist.

### Unique indexes (14)

| Index | Table and columns | Notes |
|---|---|---|
| `uq_users_email` | `users(email)` | |
| `uq_production_houses_slug` | `production_houses(slug)` | |
| `uq_production_members_house_user` | `production_members(production_house_id, user_id)` | One membership row per user per house |
| `uq_production_members_owner_house` | `production_members(owner_production_house_id)` | Generated column; one `owner` role row per house |
| `uq_talent_profiles_user_id` | `talent_profiles(user_id)` | One talent profile per user |
| `uq_portfolio_media_primary_talent_profile` | `portfolio_media(primary_talent_profile_id)` | Generated column; one primary item per talent |
| `uq_openings_house_slug` | `openings(production_house_id, slug)` | |
| `uq_applications_active_opening_talent` | `applications(opening_id, talent_profile_id, active_application_marker)` | Generated column; active-only uniqueness, allows reapplication after `rejected`/`withdrawn` |
| `uq_subscription_plans_code` | `subscription_plans(code)` | |
| `uq_plan_features_plan_key` | `plan_features(plan_id, feature_key)` | |
| `uq_subscriptions_current_house` | `subscriptions(current_house_id)` | Generated column; one current subscription per house |
| `uq_payments_provider_reference` | `payments(provider, provider_payment_id)` | Multiple rows with `NULL` provider reference are allowed |
| `uq_company_settings_production_house_id` | `company_settings(production_house_id)` | One settings row per house |
| `uq_company_features_house_key` | `company_features(production_house_id, feature_key)` | One current entitlement row per house and feature key |

### Query indexes (35 non-unique `KEY` indexes)

- `users(role, status)` — `idx_users_role_status`
- `users(created_at)` — `idx_users_created_at`
- `production_houses(owner_user_id)` — `idx_production_houses_owner_user_id`
- `production_houses(status)` — `idx_production_houses_status`
- `production_members(user_id)` — `idx_production_members_user_id`
- `production_members(production_house_id, member_role)` — `idx_production_members_house_role`
- `talent_profiles(category)` — `idx_talent_profiles_category`
- `talent_profiles(location_country, location_city)` — `idx_talent_profiles_location`
- `talent_profiles(status)` — `idx_talent_profiles_status`
- `portfolio_media(talent_profile_id, sort_order)` — `idx_portfolio_media_profile_sort`
- `portfolio_media(media_type)` — `idx_portfolio_media_type`
- `openings(production_house_id, status)` — `idx_openings_house_status`
- `openings(status, published_at)` — `idx_openings_status_published`
- `openings(closes_at)` — `idx_openings_closes_at`
- `openings(created_by_user_id)` — `idx_openings_created_by_user_id`
- `applications(opening_id, status)` — `idx_applications_opening_status`
- `applications(talent_profile_id, status)` — `idx_applications_talent_status`
- `applications(applied_at)` — `idx_applications_applied_at`
- `application_media(application_id, sort_order)` — `idx_application_media_application_sort`
- `application_media(portfolio_media_id)` — `idx_application_media_portfolio_media_id`
- `application_status_history(application_id, created_at)` — `idx_application_status_history_application_created`
- `application_status_history(changed_by_user_id)` — `idx_application_status_history_changed_by_user_id`
- `notifications(user_id, is_read, created_at)` — `idx_notifications_user_read_created`
- `notifications(actor_user_id)` — `idx_notifications_actor_user_id`
- `notifications(entity_type, entity_id)` — `idx_notifications_entity`
- `subscription_plans(is_active, sort_order)` — `idx_subscription_plans_active_sort`
- `plan_features(plan_id, sort_order)` — `idx_plan_features_plan_sort`
- `subscriptions(production_house_id, status)` — `idx_subscriptions_house_status`
- `subscriptions(plan_id)` — `idx_subscriptions_plan_id`
- `subscriptions(ends_at)` — `idx_subscriptions_ends_at`
- `payments(subscription_id, status)` — `idx_payments_subscription_status`
- `payments(paid_at)` — `idx_payments_paid_at`
- `company_features(subscription_id)` — `idx_company_features_subscription_id`
- `company_features(plan_feature_id)` — `idx_company_features_plan_feature_id`
- `company_features(production_house_id, is_enabled)` — `idx_company_features_house_enabled`

### CHECK constraints (26 total)

- `portfolio_media`: `is_primary` is `0` or `1`.
- `openings`: `positions_available >= 1`; budget range ordered; budgets non-negative; currency required when either budget is present; `closes_at >= published_at` when both present.
- `applications`: `expected_rate >= 0`; currency required when `expected_rate` is present.
- `application_status_history`: `from_status` is `NULL` or different from `to_status`.
- `notifications`: `is_read` is `0` or `1`; `read_at` may be set only when `is_read = 1` (so when `is_read = 0`, `read_at` must be `NULL`).
- `subscription_plans`: `price_amount >= 0`; currency required when `price_amount` is present; `trial_days <= 365`; `is_active` is `0` or `1`.
- `subscriptions`: `ends_at > starts_at` when `ends_at` is set; `trial_ends_at >= starts_at` when set; `canceled_at >= starts_at` when set; `auto_renew` is `0` or `1`.
- `payments`: `amount >= 0`; `provider_payment_id` requires `provider`; `paid_at` required for `succeeded`/`refunded` and must be `NULL` for `pending`/`failed`.
- `company_settings`: non-empty `timezone` and `locale`.
- `company_features`: `is_enabled` is `0` or `1`; `effective_to > effective_from` when both are present.

## 7. Application lifecycle, reapplication, and status history

- `applications.status` values: `submitted`, `under_review`, `shortlisted`, `interview`, `approved`, `rejected`, `withdrawn`.
- **Active statuses** (occupy the unique active slot): `submitted`, `under_review`, `shortlisted`, `interview`, `approved`.
- **Terminal statuses** (release the active slot): `rejected`, `withdrawn`.
- **Reapplication is allowed** after `rejected` or `withdrawn`. Historical applications and all `application_status_history` rows are preserved.
- Enforcement: generated column `applications.active_application_marker` is `1` for active statuses and `NULL` for `rejected`/`withdrawn`; unique index `uq_applications_active_opening_talent(opening_id, talent_profile_id, active_application_marker)` blocks a second active row for the same opening and talent while allowing multiple `NULL`-marker historical rows.
- Creating an application must insert its initial history row (`from_status = NULL`, `to_status = 'submitted'`) in the same transaction.
- Every application status update must insert the matching history row (`from_status`, `to_status`, `changed_by_user_id`, optional `note`) in the same transaction. If either operation fails, both must roll back. See README for example transactions.
- `application_status_history` is append-only. `application_media` and `application_status_history` use `ON DELETE RESTRICT` for `application_id`; applications should be withdrawn or transitioned through statuses instead of hard-deleted.

## 8. Application media ownership rule

`application_media.portfolio_media_id` is optional (`NULL` allowed). On **every `INSERT` and `UPDATE` write path**, PHP must verify:

```text
portfolio_media.talent_profile_id
    ==
applications.talent_profile_id
```

for the application referenced by `application_media.application_id`.

If the portfolio item does not belong to the applying talent, PHP must reject the link or store `NULL`. This rule spans two related tables, so it is enforced in the application layer. `application_media` stores snapshot fields (`media_type`, `title`, `url`, `thumbnail_url`) so application records remain accurate even if the original portfolio item is later edited or deleted. When the portfolio item is deleted, `portfolio_media_id` becomes `NULL` and the snapshot remains.

## 9. Production-house ownership and membership

- `production_members.member_role` values: `owner`, `admin`, `recruiter`, `member`.
- One primary owner per production house: `production_houses.owner_user_id` must match the user of the single `production_members` row with `member_role = 'owner'` and `status = 'active'`.
- The database enforces **at most one** `member_role = 'owner'` row per production house through the generated column `production_members.owner_production_house_id` and unique index `uq_production_members_owner_house`.
- Creating or changing ownership must update `production_houses.owner_user_id` and `production_members.member_role` consistently **in one transaction**, as shown in README. The database does not enforce the cross-table synchronization or the “at least one owner” part; PHP must do so and roll back on failure.

## 10. Tenant isolation and authorization

Tenant ownership is stored on parent tables only; no `production_house_id` columns are added to `applications`, `application_media`, `application_status_history`, or `payments`.

Mandatory PHP service/repository rules (details and SQL examples in README):

- Every production-house operation must validate active membership: `production_members.production_house_id = :production_house_id`, `user_id = :user_id`, `status = 'active'`. Non-active memberships (`invited`, `suspended`, `removed`) are denied.
- Application queries and updates must be scoped through `openings.production_house_id`.
- Payment queries must be scoped through `subscriptions.production_house_id`.
- `openings.created_by_user_id`, when not `NULL`, must be validated against an active `production_members` row belonging to the same production house.
- Other production-house tables (`production_members`, `openings`, `subscriptions`, `company_settings`, `company_features`) are scoped directly by `production_house_id` after the active-membership check.
- Authorization tests must cover non-members, inactive members, cross-house ID tampering for every resource, invalid `created_by_user_id`, cross-house/cross-plan `company_features` writes, failed ownership transactions, concurrent writes against generated-column unique indexes, and direct HTTP access returning `403`.

## 11. Notifications versus private messaging

- `notifications` stores one-way system/user events (for example: application status changes, opening updates, subscription notices, payment events).
- Private messaging is a future feature and is intentionally out of scope.
- No `messages`, `conversations`, `conversation_participants`, `message_reads`, or `message_attachments` tables exist now.
- The portal-2 “Messages” screen remains UI-only until a separate messaging schema is approved.
- `notifications.entity_type` and `notifications.entity_id` are polymorphic references and intentionally have no foreign key.

## 12. Subscription model notes

- `subscription_plans` is the plan catalog; no plan rows or prices are seeded. `price_amount` requires `currency` when present.
- `plan_features` defines features available on a plan; no feature rows are seeded. `feature_type` is `boolean`, `limit`, or `text`; `feature_value` is free-text storage and must be validated by PHP as documented in README.
- `subscriptions` links a production house to a plan for a billing period. Statuses are `trialing`, `active`, `past_due`, `canceled`, and `expired`.
- **At most one current subscription** (`trialing` or `active`) per production house is enforced by generated column `subscriptions.current_house_id` and unique index `uq_subscriptions_current_house`. Concurrency protection uses this database constraint plus a transaction that locks the `production_houses` row for multi-step changes.
- `payments` stores payment attempts and outcomes. Full refunds only: statuses are `pending`, `succeeded`, `failed`, and `refunded`; `partially_refunded` is not valid. Valid transitions: `pending → succeeded | failed`; `succeeded → refunded`; `failed` and `refunded` are terminal. `paid_at` is required for `succeeded` and `refunded` and must be `NULL` for `pending` and `failed`.
- `company_settings` is one row per production house.
- `company_features` stores one current feature entitlement per `(production_house_id, feature_key)`. Changes update the existing row; historical entitlement versioning is not in current scope. `effective_from` and `effective_to` are optional validity bounds for that single current row, not a history mechanism.
- `company_features.subscription_id` and `plan_feature_id` are optional traceability links. Validation required in PHP in the same transaction as every insert/update:
  - `subscription_id` must belong to the same `production_house_id`.
  - `plan_feature_id` must belong to the referenced subscription's `plan_id`, and its `feature_key` must equal `company_features.feature_key`.
  - When `source = 'plan'`, both `subscription_id` and `plan_feature_id` are required.
  - For `addon`, `override`, and `trial`, both links may be `NULL`; a non-`NULL` `plan_feature_id` requires `subscription_id` so plan ownership can be verified.
  - Feature values and numeric limits must conform to `plan_features.feature_type` as documented in README.

## 13. Future migration candidates (not in current scope)

- Lifecycle timestamps such as `users.deleted_at`, `production_houses.closed_at` / `suspended_at`, and `production_members.suspended_at` / `removed_at`.
- Historical entitlement versioning for `company_features`.
- Database triggers for cross-table invariants (tenant/plan consistency, owner synchronization, status-history pairing) if application-layer enforcement is not sufficient.

## 14. Execution order

See `../README.md` for the full execution table and example commands. The required order is:

`00_database.sql` → core `01`–`10` → subscriptions `11`–`16`.
