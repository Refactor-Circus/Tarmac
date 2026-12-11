import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import DocumentPage from '../src/pages/documents/[document].vue'
import DocumentsPage from '../src/pages/documents/index.vue'
import ExtractionPage from '../src/pages/extractions/[extraction].vue'
import ParsePage from '../src/pages/parses/[parse].vue'
import { toBase64 } from '../src/components/api'
import { analysis, callsTo, document, extraction, mockTarmac, page, parse, screenFor, shownParse } from './tarmac'
import { clearAtriumData, mockAtriumApi, mockNavigateTo, mountIntegration, reply, resetPackageApis, settle, useRouter, type PackageCall } from '@refactor-circus/atrium/testing'

/*
 * Tarmac's four screens, each against the API it calls.
 */

const { api, navigate } = vi.hoisted(() => ({
  api: vi.fn<(path: string, options?: { query?: Record<string, unknown>, method?: string, body?: unknown }) => Promise<unknown>>(),
  navigate: vi.fn()
}))

mockAtriumApi(api)
mockNavigateTo(navigate)

beforeEach(() => {
  clearAtriumData()
  api.mockReset()
  api.mockImplementation(async (path, options) => screenFor(path, options?.query?.record))
  navigate.mockReset()
})

afterEach(async () => {
  resetPackageApis()
  await useRouter().replace('/')
})

describe('the tarmac.documents screen', () => {
  it('lists the documents, each opening its own page', async () => {
    mockTarmac({ 'GET /documents': page([document(), document({ id: 'document-2', name: 'po.png', mime_type: 'image/png' })]) })

    const wrapper = await mountIntegration(DocumentsPage, 'tarmac', { route: '/tarmac/documents' })
    await settle()

    const first = wrapper.find('[data-testid="tarmac-document-document-1"]')

    expect(first.text()).toContain('invoice.pdf')
    expect(first.text()).toContain('application/pdf')
    expect(first.find('[data-testid="tarmac-document-open"]').attributes('href')).toBe('/tarmac/documents/document-1')
    expect(wrapper.find('[data-testid="tarmac-document-document-2"]').exists()).toBe(true)
  })

  it('says so when nothing was uploaded, and loads the next page on demand', async () => {
    mockTarmac({ 'GET /documents': page([]) })

    const empty = await mountIntegration(DocumentsPage, 'tarmac', { route: '/tarmac/documents' })
    await settle()

    expect(empty.find('[data-testid="tarmac-documents-empty"]').exists()).toBe(true)

    resetPackageApis()

    const calls = mockTarmac({
      'GET /documents': (call: PackageCall) => call.query.cursor === 'next-1' ? page([document({ id: 'document-2' })]) : page([document()], 'next-1')
    })

    const wrapper = await mountIntegration(DocumentsPage, 'tarmac', { route: '/tarmac/documents' })
    await settle()
    await wrapper.find('[data-testid="tarmac-documents-more"]').trigger('click')
    await settle()

    expect(callsTo(calls, 'GET', '/documents')).toHaveLength(2)
    expect(wrapper.find('[data-testid="tarmac-document-document-2"]').exists()).toBe(true)
  })

  it('uploads a file as its name and its bytes in base64, and opens the document', async () => {
    const calls = mockTarmac({ 'GET /documents': page([]), 'POST /documents': reply(201, { data: document({ id: 'document-9' }) }) })

    const wrapper = await mountIntegration(DocumentsPage, 'tarmac', { route: '/tarmac/documents' })
    await settle()

    await (wrapper.vm as unknown as { upload: (file: File) => Promise<void> }).upload(new File(['%PDF-1.4'], 'scan.pdf', { type: 'application/pdf' }))
    await settle()

    expect(callsTo(calls, 'POST', '/documents')[0]?.body).toEqual({ name: 'scan.pdf', content: btoa('%PDF-1.4') })
    expect(navigate).toHaveBeenCalledWith('/tarmac/documents/document-9')
  })

  it('shows why an upload was refused', async () => {
    mockTarmac({ 'GET /documents': page([]), 'POST /documents': reply(422, { message: 'Invalid.', errors: { content: ['A [text/plain] file is not a document Tarmac reads.'] } }) })

    const wrapper = await mountIntegration(DocumentsPage, 'tarmac', { route: '/tarmac/documents' })
    await settle()

    await (wrapper.vm as unknown as { upload: (file: File) => Promise<void> }).upload(new File(['words'], 'notes.txt'))
    await settle()

    expect(wrapper.find('[data-testid="tarmac-upload-failed"]').text()).toContain('is not a document Tarmac reads')
    expect(navigate).not.toHaveBeenCalled()
  })

  it('encodes bytes past one chunk', async () => {
    const bytes = new Uint8Array(0x8000 + 3).fill(65)

    expect(atob(await toBase64(new Blob([bytes])))).toHaveLength(0x8000 + 3)
  })
})

describe('the tarmac.document screen', () => {
  it('shows the document with its parses, and starts a parse with the parser named', async () => {
    const calls = mockTarmac({
      'GET /documents/{document}': { data: document() },
      'GET /documents/{document}/parses': page([parse(), parse({ id: 'parse-2', status: 'failed', parser: 'vision', page_count: null })]),
      'POST /documents/{document}/parses': reply(202, { data: parse({ id: 'parse-3', status: 'pending' }) })
    })

    const wrapper = await mountIntegration(DocumentPage, 'tarmac', { route: '/tarmac/documents/document-1' })
    await settle()

    expect(wrapper.find('[data-testid="tarmac-parse-parse-1"]').text()).toContain('textract')
    expect(wrapper.find('[data-testid="tarmac-parse-parse-2"]').text()).toContain('Failed')
    expect(wrapper.find('[data-testid="tarmac-parse-parse-1"] [data-testid="tarmac-parse-open"]').attributes('href')).toBe('/tarmac/parses/parse-1')

    await wrapper.find('[data-testid="tarmac-parse-parser"]').setValue('textract')
    await wrapper.find('[data-testid="tarmac-parse-form"]').trigger('submit')
    await settle()

    expect(callsTo(calls, 'POST', '/documents/{document}/parses')[0]?.body).toEqual({ parser: 'textract' })
    expect(navigate).toHaveBeenCalledWith('/tarmac/parses/parse-3')
  })

  it('deletes the document and goes back to the list', async () => {
    const calls = mockTarmac({ 'GET /documents/{document}': { data: document() }, 'GET /documents/{document}/parses': page([]), 'DELETE /documents/{document}': reply(204, null) })

    const wrapper = await mountIntegration(DocumentPage, 'tarmac', { route: '/tarmac/documents/document-1' })
    await settle()

    expect(wrapper.find('[data-testid="tarmac-parses-empty"]').exists()).toBe(true)

    await wrapper.find('[data-testid="tarmac-document-delete"]').trigger('click')
    await settle()

    expect(callsTo(calls, 'DELETE', '/documents/{document}')).toHaveLength(1)
    expect(navigate).toHaveBeenCalledWith('/tarmac/documents')
  })

  it('says so when the document is gone', async () => {
    mockTarmac({ 'GET /documents/{document}': reply(404, { message: 'Not found.' }) })

    const wrapper = await mountIntegration(DocumentPage, 'tarmac', { route: '/tarmac/documents/nope' })
    await settle()

    expect(wrapper.find('[data-testid="tarmac-document-missing"]').exists()).toBe(true)
  })
})

describe('the tarmac.parse screen', () => {
  const routes = (overrides: Record<string, unknown> = {}): Record<string, unknown> => ({
    'GET /parses/{parse}': { data: shownParse() },
    'GET /parses/{parse}/extractions': page([extraction()]),
    'GET /parses/{parse}/analyses': page([analysis()]),
    ...overrides
  })

  it('draws each block where it sits, page by page, and marks the one picked', async () => {
    mockTarmac(routes())

    const wrapper = await mountIntegration(ParsePage, 'tarmac', { route: '/tarmac/parses/parse-1' })
    await settle()

    const box = wrapper.find('[data-testid="tarmac-box-p1-b2"]')

    expect(wrapper.find('[data-testid="tarmac-page-1"]').exists()).toBe(true)
    expect(wrapper.find('[data-testid="tarmac-page-2"]').exists()).toBe(true)
    expect(box.attributes('style')).toContain('left: 60%')
    expect(box.attributes('style')).toContain('top: 60%')
    expect(wrapper.find('[data-testid="tarmac-box-p2-b1"]').exists()).toBe(false)
    expect(wrapper.find('[data-testid="tarmac-block-p1-b2"]').text()).toContain('55% confidence')
    expect(wrapper.find('[data-testid="tarmac-block-p2-b1"]').text()).toContain('Placed by the model')

    await wrapper.find('[data-testid="tarmac-block-p1-b2"] [data-testid="tarmac-block-pick"]').trigger('click')

    expect(box.attributes('data-chosen')).toBe('true')
    expect(wrapper.find('[data-testid="tarmac-box-p1-b1"]').attributes('data-chosen')).toBe('false')
  })

  it('says the document is being read while the parse runs, and why it failed', async () => {
    mockTarmac(routes({ 'GET /parses/{parse}': { data: parse({ status: 'running' }) } }))

    const running = await mountIntegration(ParsePage, 'tarmac', { route: '/tarmac/parses/parse-1' })
    await settle()

    expect(running.find('[data-testid="tarmac-parse-working"]').exists()).toBe(true)
    expect(running.find('[data-testid="tarmac-extract-form"]').exists()).toBe(false)

    // Unmounting stops the page asking again.
    running.unmount()

    resetPackageApis()
    mockTarmac(routes({ 'GET /parses/{parse}': { data: parse({ status: 'failed', failure: 'The scan is blank.' }) } }))

    const failed = await mountIntegration(ParsePage, 'tarmac', { route: '/tarmac/parses/parse-1' })
    await settle()

    expect(failed.find('[data-testid="tarmac-parse-failure"]').text()).toContain('The scan is blank.')
  })

  it('extracts the fields of a schema from some pages, and opens the extraction', async () => {
    const calls = mockTarmac(routes({ 'POST /parses/{parse}/extractions': reply(202, { data: extraction({ id: 'extraction-7', status: 'pending' }) }) }))

    const wrapper = await mountIntegration(ParsePage, 'tarmac', { route: '/tarmac/parses/parse-1' })
    await settle()

    await wrapper.find('[data-testid="tarmac-extract-schema"]').setValue('not json')
    await wrapper.find('[data-testid="tarmac-extract-form"]').trigger('submit')
    await settle()

    expect(wrapper.find('[data-testid="tarmac-extract-failed"]').text()).toContain('not JSON')
    expect(callsTo(calls, 'POST', '/parses/{parse}/extractions')).toHaveLength(0)

    await wrapper.find('[data-testid="tarmac-use-schema"]').trigger('click')
    await wrapper.find('[data-testid="tarmac-extract-instructions"]').setValue('USD.')
    await wrapper.find('[data-testid="tarmac-extract-first"]').setValue('1')
    await wrapper.find('[data-testid="tarmac-extract-form"]').trigger('submit')
    await settle()

    expect(callsTo(calls, 'POST', '/parses/{parse}/extractions')[0]?.body).toEqual({
      schema: { type: 'object', properties: { invoice_number: { type: 'string' } } },
      instructions: 'USD.',
      first_page: 1
    })
    expect(navigate).toHaveBeenCalledWith('/tarmac/extractions/extraction-7')
  })

  it('lists the extractions and the analyses, and asks for an outline and a split', async () => {
    const calls = mockTarmac(routes({
      'POST /parses/{parse}/outlines': reply(202, { data: analysis({ id: 'analysis-2', kind: 'outline', result: { sections: [] } }) }),
      'POST /parses/{parse}/splits': reply(202, { data: analysis({ id: 'analysis-3', kind: 'split', result: { pages: [], segments: [] } }) })
    }))

    const wrapper = await mountIntegration(ParsePage, 'tarmac', { route: '/tarmac/parses/parse-1' })
    await settle()

    expect(wrapper.find('[data-testid="tarmac-extraction-extraction-1"]').text()).toContain('Needs review')
    expect(wrapper.find('[data-testid="tarmac-extraction-extraction-1"] [data-testid="tarmac-extraction-open"]').attributes('href')).toBe('/tarmac/extractions/extraction-1')
    expect(wrapper.find('[data-testid="tarmac-analysis-analysis-1"]').text()).toContain('Proposed schema')

    await wrapper.find('[data-testid="tarmac-outline"]').trigger('click')
    await settle()
    await wrapper.find('[data-testid="tarmac-split-types"]').setValue('invoice, packing_slip ,')
    await wrapper.find('[data-testid="tarmac-split"]').trigger('click')
    await settle()

    expect(callsTo(calls, 'POST', '/parses/{parse}/outlines')).toHaveLength(1)
    expect(callsTo(calls, 'POST', '/parses/{parse}/splits')[0]?.body).toEqual({ types: [{ name: 'invoice' }, { name: 'packing_slip' }] })
    expect(callsTo(calls, 'GET', '/parses/{parse}/analyses').length).toBeGreaterThanOrEqual(3)
  })
})

describe('the tarmac.extraction screen', () => {
  it('shows each field with what it cites and why it needs review', async () => {
    mockTarmac({ 'GET /extractions/{extraction}': { data: extraction() } })

    const wrapper = await mountIntegration(ExtractionPage, 'tarmac', { route: '/tarmac/extractions/extraction-1' })
    await settle()

    const total = wrapper.find('[data-testid="tarmac-field-total"]')

    expect(wrapper.find('[data-testid="tarmac-extraction-review"]').exists()).toBe(true)
    expect(total.find('[data-testid="tarmac-field-value"]').text()).toBe('1250')
    expect(total.text()).toContain('p1-b2')
    expect(total.text()).toContain('55% confidence')
    expect(total.find('[data-testid="tarmac-reason-low_confidence"]').text()).toContain('Read with low confidence')
    expect(wrapper.find('[data-testid="tarmac-field-invoice_number"]').find('[data-testid="tarmac-reason-low_confidence"]').exists()).toBe(false)
    expect(wrapper.find('[data-testid="tarmac-extraction-result"]').text()).toContain('"invoice_number": "1234"')
  })

  it('shows a required field the document did not give, and a failed extraction', async () => {
    mockTarmac({ 'GET /extractions/{extraction}': { data: extraction({ fields: [{ path: 'total', value: null, blocks: [], grounding: null, confidence: null, needs_review: true, reasons: ['missing_required'] }] }) } })

    const missing = await mountIntegration(ExtractionPage, 'tarmac', { route: '/tarmac/extractions/extraction-1' })
    await settle()

    expect(missing.find('[data-testid="tarmac-field-total"]').text()).toContain('No value')
    expect(missing.find('[data-testid="tarmac-field-total"]').text()).toContain('Cites nothing')

    resetPackageApis()
    mockTarmac({ 'GET /extractions/{extraction}': { data: extraction({ status: 'failed', failure: 'Its parse failed: The scan is blank.', fields: null, result: null, needs_review: false }) } })

    const failed = await mountIntegration(ExtractionPage, 'tarmac', { route: '/tarmac/extractions/extraction-1' })
    await settle()

    expect(failed.find('[data-testid="tarmac-extraction-failure"]').text()).toContain('The scan is blank.')
  })
})
