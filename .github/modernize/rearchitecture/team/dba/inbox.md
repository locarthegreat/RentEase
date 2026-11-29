## 2026-11-26T02:53:29Z — t1 [architect]

Architecture handoff: the standalone target must preserve role/status gates, invitation and OTP session flows, and idempotent PayMongo processing. Obtain authoritative core-table DDL and choose whether PHP or MySQL triggers own payment-credit side effects before implementing writes.

## 2026-11-26T02:58:05Z — coordinator

Do not attempt recovery, reset, or deletion of the existing XAMPP MySQL data directory. The new target will prefer an isolated, empty SQLite database via PDO if the XAMPP PHP runtime supports it; derive schema from source migrations/models only, and document uncertainty where definitions are absent. Payment settlement will be implemented exclusively in PHP/PDO transactions; do not copy unverified MySQL triggers. If SQLite is unavailable, report the environment blocker without changing global runtimes or MySQL data.

## 2026-11-26T03:13:46Z — t1 [architect]

The approved fresh SQLite schema and PHP-owned payment settlement resolve two earlier implementation blockers. Webhook signature verification remains a HIGH implementation/runtime proof gate. Keep all work products and logs inside `C:\xampp\htdocs\rentease\.workflow`; do not modify the source checkout.

## 2026-11-26T03:21:14Z — t1 [architect]

Native target boundary confirmed: keep the Laravel checkout read-only; implement against the approved fresh SQLite schema, leave room occupancy effects to SQLite triggers, and let PHP/PDO exclusively own PayMongo settlement.

## 2026-11-26T03:31:31Z — t1 [architect]

Webhook foundation tests pass, but no front controller/router exists yet. The router must mount only `POST /webhooks/paymongo`, narrowly exempt it from CSRF, enforce the body-size limit before buffering, pass exact raw bytes and the signature header to the handler, preserve replay-safe settlement, and enable SQLite foreign keys for every PDO connection. Unit tests alone do not complete the endpoint/runtime gate.

## 2026-11-26T03:36:02Z — t1.6 [backend]

The webhook connection factory uses `RENTEASE_DB_PATH`, defaulting to `storage/rentease.sqlite`, and requires an initialized SQLite file. Please have t4 provision the approved schema there, or specify the environment variable.
