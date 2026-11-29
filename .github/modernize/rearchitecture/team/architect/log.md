## [t1] Rechecked native-PHP migration risks
- Codebase/domain discoveries: source checkout contains pre-existing modifications; inspected status and relevant changes without modifying them. Target `.workflow` already contains task artifacts; the fresh SQLite schema and explicit PHP-only PayMongo settlement decision resolve two prior implementation blockers.
- Wrong assumptions and corrections: missing source core-table DDL does not block the approved empty target-local SQLite build, but it still prevents any source-schema parity or existing-data migration claim.
- Debugging dead-ends and what actually worked: no source issue; risk disposition was resolved by reading the DBA schema/ownership artifacts alongside current routes, migration triggers, and controllers.
- Techniques/patterns worth reusing for future tasks: treat source routes/controllers as behavior references, use target-owned schema only for a fresh local DB, and keep webhook authentication/transaction/idempotency as implementation proof obligations.
- Learnings consumed: []
