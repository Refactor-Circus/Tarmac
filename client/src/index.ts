import createClient, { type Client, type ClientOptions } from 'openapi-fetch';

// `tsc` emits no output for the generated `schema.d.ts`, so the import goes
// through `../src/` and resolves the same way from `src/` and from `dist/`.
import type { components, paths } from '../src/schema.js';

export type { components, paths } from '../src/schema.js';

/** A typed fetch client for Tarmac's JSON API. */
export type TarmacClient = Client<paths>;

/** An uploaded document, as `tarmac.documents.*` answer it. */
export type Document = components['schemas']['DocumentResource'];

/** A parse of a document, with its Markdown and blocks when one is shown. */
export type Parse = components['schemas']['ParseResource'];

/** One block of a parse: its text, its page and where it sits. */
export type Block = NonNullable<Parse['blocks']>[number];

/** Where a block sits on its page, as fractions of the page from its top left corner. */
export type Box = NonNullable<Block['box']>;

/** An extraction: the values, and what in the document backs each. */
export type Extraction = components['schemas']['ExtractionResource'];

/** One extracted field, with the blocks it cites and why it needs review. */
export type Field = NonNullable<Extraction['fields']>[number];

/** A split, an outline or a proposed schema of a parse. */
export type Analysis = components['schemas']['AnalysisResource'];

/** The states a parse, an extraction and an analysis go through; the last two are final. */
export type Status = 'pending' | 'running' | 'completed' | 'failed';

/** Whether a parse, an extraction or an analysis has settled and polling can stop. */
export function isSettled(status: string | null | undefined): boolean {
  return status === 'completed' || status === 'failed';
}

/**
 * Create a client for Tarmac's JSON API.
 *
 * `baseUrl` is the host's `tarmac.routes.prefix` URL, for example
 * `https://app.test/api/tarmac`: the client assumes no prefix.
 */
export function createTarmacClient(options: ClientOptions & { baseUrl: string }): TarmacClient {
  return createClient<paths>(options);
}
