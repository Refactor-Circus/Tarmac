# References

| Reference | Relevance | Pattern to borrow |
| --- | --- | --- |
| `src/Tarmac.php` `adopt()` / `store()` | Entry-point methods wrapping an action | Resolve the action from the container, `execute()`, return the model; facade `@method` line |
| `src/Domains/Document/Actions/DeleteDocumentAction.php` | The action `Tarmac::delete()` wraps | Already keeps adopted files and dispatches its event pair |
| `database/migrations/2026_01_01_000001_add_adopted_to_tarmac_documents_table.php` | Column added after the create migration | Same shape for `level` on blocks |
| `src/Domains/Parse/Services/MarkdownAssembler.php` | The parse's Markdown | Extend with levels and a per-page variant |
| `../Keen--2026-12-18-1750-history-is-opt-in-per-package/UPGRADE.md` | Keen 4 opt-in steps | Config flags, `historyRoutes()` in the route group, `historyTools()` in `createContext()` |
| `../Almanac--2026-12-18-1321-almanac-v0-1-document-library-with-hybri/src/Domains/Ingest/Actions/PurgeDocumentAction.php` | The consumer of the delete | Holds uuids; deletes many documents in a loop |
