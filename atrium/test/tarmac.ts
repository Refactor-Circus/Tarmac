import type { AtriumIntegrationScreenData } from '@refactor-circus/atrium'
import { mockPackageApi, type PackageCall } from '@refactor-circus/atrium/testing'
import type { Analysis, Document, Extraction, Parse } from '../src/components/api'

/*
 * Payloads for the Tarmac suites, typed against Tarmac's generated schema
 * (`client/src/schema.d.ts`), and the `atrium.screens.show` answer each
 * Tarmac page asks for.
 */

export function document(overrides: Partial<Document> = {}): Document {
  return { id: 'document-1', name: 'invoice.pdf', mime_type: 'application/pdf', bytes: 2048, sha256: 'a'.repeat(64), created_at: '2026-12-01T10:00:00Z', ...overrides }
}

export function parse(overrides: Partial<Parse> = {}): Parse {
  return {
    id: 'parse-1',
    document: 'document-1',
    parser: 'textract',
    status: 'completed',
    page_count: 2,
    failure: null,
    usage: { pages: 2 },
    created_at: '2026-12-01T10:00:05Z',
    finished_at: '2026-12-01T10:00:20Z',
    ...overrides
  }
}

export function shownParse(overrides: Partial<Parse> = {}): Parse {
  return parse({
    markdown: '# Invoice 1234',
    blocks: [
      { reference: 'p1-b1', page: 1, type: 'title', level: 1, text: 'Invoice 1234', box: { left: 0.1, top: 0.05, width: 0.4, height: 0.05 }, grounding: 'measured', confidence: 0.99 },
      { reference: 'p1-b2', page: 1, type: 'text', level: null, text: 'Total due: $1,250.00', box: { left: 0.6, top: 0.6, width: 0.3, height: 0.04 }, grounding: 'measured', confidence: 0.55 },
      { reference: 'p2-b1', page: 2, type: 'text', level: null, text: 'Terms: net 30', box: null, grounding: 'estimated', confidence: null }
    ],
    ...overrides
  })
}

export function extraction(overrides: Partial<Extraction> = {}): Extraction {
  return {
    id: 'extraction-1',
    parse: 'parse-1',
    status: 'completed',
    schema: { type: 'object', properties: { invoice_number: { type: 'string' }, total: { type: 'number' } } },
    instructions: null,
    first_page: null,
    last_page: null,
    result: { invoice_number: '1234', total: 1250 },
    fields: [
      { path: 'invoice_number', value: '1234', blocks: [{ reference: 'p1-b1', page: 1, box: { left: 0.1, top: 0.05, width: 0.4, height: 0.05 } }], grounding: 'measured', confidence: 0.99, needs_review: false, reasons: [] },
      { path: 'total', value: 1250, blocks: [{ reference: 'p1-b2', page: 1, box: null }], grounding: 'measured', confidence: 0.55, needs_review: true, reasons: ['low_confidence'] }
    ],
    needs_review: true,
    failure: null,
    usage: null,
    created_at: '2026-12-01T10:01:00Z',
    finished_at: '2026-12-01T10:01:10Z',
    ...overrides
  }
}

export function analysis(overrides: Partial<Analysis> = {}): Analysis {
  return {
    id: 'analysis-1',
    parse: 'parse-1',
    kind: 'schema',
    status: 'completed',
    input: null,
    result: { schema: { type: 'object', properties: { invoice_number: { type: 'string' } } } },
    needs_review: false,
    failure: null,
    usage: null,
    created_at: '2026-12-01T10:02:00Z',
    finished_at: '2026-12-01T10:02:05Z',
    ...overrides
  }
}

/** A cursor page, as every Tarmac list answers. */
export function page<T>(data: T[], next: string | null = null): { data: T[], links: Record<string, null>, meta: { path: string, per_page: number, next_cursor: string | null, prev_cursor: null } } {
  return { data, links: { first: null, last: null, prev: null, next: null }, meta: { path: '/api/tarmac', per_page: 25, next_cursor: next, prev_cursor: null } }
}

/** Mocks Tarmac's API loosely: suites answer with the fixtures above. */
export function mockTarmac(routes: Record<string, unknown>): PackageCall[] {
  return mockPackageApi('tarmac', routes as never)
}

/** The calls a mocked API received for one route. */
export function callsTo(calls: readonly PackageCall[], method: string, route: string): PackageCall[] {
  return calls.filter(call => call.method === method && call.route === route)
}

const SCREENS: Record<string, ['list' | 'detail', string]> = {
  'tarmac.documents': ['list', '/tarmac/documents'],
  'tarmac.document': ['detail', '/tarmac/documents/:document'],
  'tarmac.parse': ['detail', '/tarmac/parses/:parse'],
  'tarmac.extraction': ['detail', '/tarmac/extractions/:extraction']
}

/** The Tarmac screen `atrium.screens.show` would answer for `path` (`/screens/tarmac.parse`). */
export function screenFor(path: string, record: unknown): { data: AtriumIntegrationScreenData } {
  const key = decodeURIComponent(path.replace(/^\/screens\//, ''))
  const [kind, route] = SCREENS[key] ?? ['list', '/tarmac/documents']

  return {
    data: {
      key,
      kind,
      path: route,
      subject_type: null,
      record: typeof record === 'string' ? record : null,
      open_tab: 'overview',
      tabs: [{ key: 'overview', label: 'Overview', icon: null, built_in: true, component: null }],
      sections: { 'header.actions': [], 'before': [], 'after': [], 'aside': [] },
      rows: {}
    }
  }
}
