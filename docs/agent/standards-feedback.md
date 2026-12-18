# Standards feedback

| Date | Spec | Standard | What was done instead | Why |
| --- | --- | --- | --- | --- |
| 2026-12-18 | 2026-12-18-1307-landingai-parser | actions/actions-events | `AdoptDocumentAction` writes inside `DB::transaction()`, not `Tables::db()->transaction()` | Tarmac has no `tarmac.database.connection` yet and every Tarmac action uses `DB::transaction()`; moving to a package connection is its own change |
