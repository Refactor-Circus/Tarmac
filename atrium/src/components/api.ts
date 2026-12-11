import type { components } from '../../../client/src/schema'
import { AtriumIntegrationError } from '@refactor-circus/atrium'

/*
 * The shapes Tarmac's API answers with, and the small things every screen
 * needs to read them.
 */

export type Document = components['schemas']['DocumentResource']
export type Parse = components['schemas']['ParseResource']
export type Block = NonNullable<Parse['blocks']>[number]
export type Extraction = components['schemas']['ExtractionResource']
export type Field = NonNullable<Extraction['fields']>[number]
export type Analysis = components['schemas']['AnalysisResource']

/** How often a page asks again while its record is still being worked on. */
export const POLL_MS = 2000

/** Whether a parse, an extraction or an analysis has settled, so polling can stop. */
export function isSettled(status: string | null | undefined): boolean {
  return status === 'completed' || status === 'failed'
}

/** The badge color of a status. */
export function statusColor(status: string | null | undefined): 'neutral' | 'info' | 'success' | 'error' {
  switch (status) {
    case 'completed': return 'success'
    case 'failed': return 'error'
    case 'running': return 'info'
    default: return 'neutral'
  }
}

/** The field errors of a 422 from Tarmac's API, by field; none for any other failure. */
export function fieldErrors(error: unknown): Record<string, string[]> {
  if (!(error instanceof AtriumIntegrationError) || error.status !== 422) {
    return {}
  }

  const errors = (error.body as { errors?: unknown } | null | undefined)?.errors

  return typeof errors === 'object' && errors !== null ? errors as Record<string, string[]> : {}
}

/** The first field error of a failure, when it has one. */
export function firstError(error: unknown): string | null {
  return Object.values(fieldErrors(error))[0]?.[0] ?? null
}

/** A file's bytes as base64, as `tarmac.documents.store` takes them. */
export async function toBase64(file: Blob): Promise<string> {
  const bytes = new Uint8Array(await file.arrayBuffer())
  let binary = ''

  for (let at = 0; at < bytes.length; at += 0x8000) {
    binary += String.fromCharCode(...bytes.subarray(at, at + 0x8000))
  }

  return btoa(binary)
}

/** A value as text: JSON for what is not a string, nothing for null. */
export function shown(value: unknown): string {
  if (value === null || value === undefined) {
    return ''
  }

  return typeof value === 'string' ? value : JSON.stringify(value)
}

/** The blocks of a parse by page, pages in order. */
export function byPage(blocks: readonly Block[]): Array<{ page: number, blocks: Block[] }> {
  const pages = new Map<number, Block[]>()

  for (const block of blocks) {
    pages.set(block.page, [...(pages.get(block.page) ?? []), block])
  }

  return [...pages.entries()].sort(([a], [b]) => a - b).map(([page, blocks]) => ({ page, blocks }))
}
