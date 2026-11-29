## User Input

> Implement the user's request: create a separate standalone project at `C:\xampp\htdocs\rentease`, based on the current RentEase Laravel project in the workspace, but remove Laravel/framework dependencies and implement with native PHP only. The source checkout has pre-existing worktree changes; do not modify any files in the source checkout or overwrite/delete any existing unrelated files. The target directory does not currently exist. Build the runnable target there, with a front controller/router, PHP templates, native PDO/database configuration, sessions/auth/CSRF as required, and no Composer/framework runtime. Preserve the app's primary existing user-facing flows and use the source app as the behavior reference. Avoid copying `.env`, secrets, `vendor`, `node_modules`, `public/hot`, generated caches or database contents. Reuse public UI assets only as appropriate. Do not write plans/docs unless needed by the user request. Inspect source routes, views, migrations/models/controllers as needed; work only in the target folder. Validate PHP syntax and that target starts locally; report implemented feature coverage and any limitations. Stop when the native PHP project is runnable at the requested destination.

**Project started**: 2026-11-26T02:43:10Z
**Execution mode**: all-at-once (user authorized proceeding with sensible defaults)
**Database default**: target-local SQLite via PDO if available; do not repair or modify the existing XAMPP MySQL data directory.
**Security gate**: user authorized proceeding with PayMongo signature verification and replay-safe settlement as required implementation and validation gates; no risk is waived.

## Tasks

### Phase: Source Analysis & Environment
- ✅ t1 [architect] Analyze Laravel behavior, structure, and migration risks (clean recheck 2026-11-26T03:37:34Z→2026-11-26T03:38:55Z, 1m 21s) [deps: t3, t1.1.1, t1.2.1, t1.3, t1.4, t1.5, t1.6]
- ✅ t2 [devops] Prepare and verify the native PHP/XAMPP target environment (2026-11-26T02:46:31Z→2026-11-26T02:49:00Z, 2m 29s)
- ✅ t3 [pm] Inventory primary user-facing flows and acceptance criteria (2026-11-26T02:50:30Z→2026-11-26T02:52:53Z, 2m 23s)
- ❌ t1.1 [dba] Resolve core-table schema from the running MySQL database — intentionally superseded by fresh SQLite target; source data/schema import out of scope [deps: t3]
- ❌ t1.2 [devops] Start and verify the XAMPP MySQL service — intentionally skipped; existing MySQL data directory left untouched, target uses verified PDO SQLite [deps: t2]
- ✅ t1.3 [backend] Define safe no-secret fallbacks for mail, PayMongo, and PDF flows (2026-11-26T02:55:20Z→2026-11-26T02:57:20Z, 2m 00s) [deps: t3]
- ✅ t1.1.1 [dba] Derive a fresh target schema from source migrations/models without database contents (clean recheck 2026-11-26T03:09:02Z→2026-11-26T03:10:57Z, 1m 55s) [deps: t3, t1.1.1.1]
- ✅ t1.2.1 [devops] Verify XAMPP PDO SQLite support for an isolated target database (2026-11-26T03:00:12Z→2026-11-26T03:01:28Z, 1m 16s) [deps: t2]
- ✅ t1.1.1.1 [dba] Resolve HIGH schema ambiguity for a fresh empty SQLite target (2026-11-26T03:05:39Z→2026-11-26T03:07:54Z, 2m 15s) [deps: t1.1.1, t3]
- ✅ t1.4 [backend] Define PayMongo webhook signature verification and idempotent event handling (2026-11-26T03:16:27Z→2026-11-26T03:18:42Z, 2m 15s) [deps: t1, t1.3, t3]

### Phase: Security Foundation
- ✅ t1.5 [backend] Implement signed PayMongo webhook and replay-safe settlement foundation (2026-11-26T03:24:02Z→2026-11-26T03:28:44Z, 4m 42s) [deps: t1, t1.4, t1.1.1, t1.2.1, t1.3, t3]
- ✅ t1.6 [backend] Mount and HTTP-probe signed webhook with CSRF and bounded-body guards (2026-11-26T03:32:43Z→2026-11-26T03:36:02Z, 3m 19s) [deps: t1, t1.5, t1.4, t1.1.1, t1.2.1, t2]

### Phase: Data & Test Design
- 🔄 t4 [dba] Provision fresh SQLite schema and map source model to PDO persistence [deps: t1, t1.1.1, t1.2.1, t1.3, t1.4, t1.5, t1.6, t3]
- 🔄 t5 [teamlead] Define native PHP test and validation strategy [deps: t1, t1.1.1, t1.2.1, t1.3, t1.4, t1.5, t1.6, t3]

### Phase: Scaffold
- ⏳ t6 [backend] Complete the native PHP routing scaffold and integrate application routes [deps: t1, t1.1.1, t1.2.1, t1.3, t1.4, t1.5, t1.6, t2, t4]

### Phase: Implementation
- ⏳ t7 [backend] Implement router, PDO, auth/session/CSRF, and business flows [deps: t3, t4, t5, t6]
- ⏳ t8 [frontend] Implement PHP templates and preserved user-facing UI [deps: t3, t5, t6, t7]

### Phase: Review & Smoke Test
- ⏳ t9 [security] Audit authentication, authorization, CSRF, input handling, and secrets [deps: t7, t8]
- ⏳ t10 [architect] Smoke-test target syntax, startup, and HTTP response [deps: t7, t8]

### Phase: Runtime Validation
- ⏳ t11 [tester] Validate target startup and primary user-facing flows [deps: t5, t9, t10]

### Phase: Sign-off
- ⏳ t12 [pm] Verify implemented feature coverage against source inventory [deps: t3, t11]
- ⏳ t13 [teamlead] Review validation evidence and record final conformance verdict [deps: t5, t11, t12]
