## 2026-11-26T02:53:29Z — t1 [architect]

Architecture handoff: the standalone target must preserve role/status gates, invitation and OTP session flows, and idempotent PayMongo processing. Obtain authoritative core-table DDL and choose whether PHP or MySQL triggers own payment-credit side effects before implementing writes.

## 2026-11-26T02:58:05Z — coordinator

Do not attempt recovery, reset, or deletion of the existing XAMPP MySQL data directory. The target will use an isolated SQLite PDO database if supported. Derive only a fresh empty schema from source migrations/models and document uncertainty for missing definitions. Implement payment settlement in PHP/PDO transactions with idempotent callbacks; do not copy unverified MySQL triggers. Missing SMTP/PayMongo credentials must fail closed with clear UI states.

## 2026-11-26T03:03:56Z — t1.1.1 [dba]

Use `C:\xampp\htdocs\rentease\.workflow\t1.1.1-dba-schema.sql` for a fresh SQLite target. Enable `PRAGMA foreign_keys` on every connection; SQLite triggers own room occupancy fields, while PHP exclusively owns PayMongo settlement. This schema does not support migrating source database contents.

## 2026-11-26T03:07:54Z — t1.1.1.1 [dba]

Use `C:\xampp\htdocs\rentease\.workflow\t1.1.1-dba-schema.sql` for fresh-target initialization only. Enable SQLite foreign keys on every PDO connection; maintain `tenant accounts.username = tenants.tenant_email` transactionally; occupancy triggers own room counts/status; PHP alone owns PayMongo settlement. Use exact decimal/minor-unit handling rather than float arithmetic.

## 2026-11-26T03:13:46Z — t1 [architect]

The approved fresh SQLite schema and PHP-owned payment settlement resolve two earlier implementation blockers. Webhook signature verification remains a HIGH implementation/runtime proof gate. Keep all work products and logs inside `C:\xampp\htdocs\rentease\.workflow`; do not modify the source checkout.

## 2026-11-26T03:21:14Z — t1 [architect]

Native target boundary confirmed: keep the Laravel checkout read-only; implement against the approved fresh SQLite schema, leave room occupancy effects to SQLite triggers, and let PHP/PDO exclusively own PayMongo settlement.

## 2026-11-26T03:31:31Z — t1 [architect]

Webhook foundation tests pass, but no front controller/router exists yet. The router must mount only `POST /webhooks/paymongo`, narrowly exempt it from CSRF, enforce the body-size limit before buffering, pass exact raw bytes and the signature header to the handler, preserve replay-safe settlement, and enable SQLite foreign keys for every PDO connection. Unit tests alone do not complete the endpoint/runtime gate.
