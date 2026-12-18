# References

| Location | Relevance | Pattern to borrow |
| --- | --- | --- |
| `src/Domains/Parse/Services/TextractParser.php` (Tarmac) | Sync for images, background job for PDFs | `begin()` answering `ParsedDocument` or `PendingParse`; `poll()` returning null while running |
| `src/Domains/Parse/Services/DataAutomationParser.php` + `DataAutomationBlocks.php` (Tarmac) | A background-only parser and its block mapper | Status mapping to null / result / `ParserException::forFailedJob`; a separate `*Blocks` mapper class tested on its own |
| `src/Domains/Parse/Contracts/TextractClient.php`, `Services/AwsTextractClient.php` (Tarmac) | Vendor client behind a contract | Contract returning plain arrays; one adapter; errors wrapped with `ParserException::forProvider` |
| `src/Domains/Parse/Flows/ParseDocumentFlow.php` (Tarmac) | How a pending parse is polled | `BeginParse` tried once, `PollParse` until done, sleeps via Impex; no change needed |
| `src/Domains/Document/Actions/StoreDocumentAction.php` (Tarmac) | The other way a document is registered | Limits, content-type detection with `finfo`, record creation; `adopt` mirrors it without writing the file |
| The legacy app `app/Domains/DocumentParsing/Services/LandingAiParseService.php` | LandingAI in production use | Bearer key, retry only 429/503 (Retry-After honoured), 422 "must not exceed" means over the limit, 401/403 fail loudly |
| The legacy app `app/Domains/DocumentParsing/config.php` | Config shape and defaults | `LANDINGAI_API_KEY`; DPT-2 at `https://api.va.landing.ai` with `dpt-2-latest` for resource indexing; connect timeout 10 s |
| an earlier internal app `app/Services/LandingAi/LandingAiClient.php` | Older client of the same API | Page-split parse by URL; confirms the Gen1 chunk / grounding shape |
| LandingAI OpenAPI (Gen1) <https://docs.landing.ai/ade/va_openapi_ade2.json> | Ground truth for endpoints and schemas | `ParseResponse` (`markdown`, `chunks[{id,type,markdown,grounding{box{left,top,right,bottom},page}}]`, `splits`, `grounding{id:{type,confidence,...}}`, `metadata{page_count,failed_pages,credit_usage,...}`); `JobCreationResponse{job_id}`; `JobStatusResponse{job_id,status,progress,data,output_url,failure_reason,metadata}`; statuses `pending`, `processing`, `completed`, `failed`, `cancelled` |
