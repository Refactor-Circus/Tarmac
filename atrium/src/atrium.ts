// Tarmac's Atrium module: the documents list with its upload
// (`tarmac.documents.*`), one document with its parses (`tarmac.parses.*`),
// one parse with its blocks drawn on their pages, its extractions and its
// analyses (`tarmac.extractions.*`, `tarmac.analyses.*`), and one extraction
// with what backs each field.
import './atrium.css'
import { defineAtriumModule } from '@refactor-circus/atrium'
import tarmac_en from './locales/tarmac.en.json'
import { routes } from './routes'

/** Each screen the integration manifest declares, and the page that renders it. */
export const screens: Record<string, string> = {
  'tarmac.documents': 'tarmac-documents',
  'tarmac.document': 'tarmac-documents-document',
  'tarmac.parse': 'tarmac-parses-parse',
  'tarmac.extraction': 'tarmac-extractions-extraction'
}

/** Tarmac's Atrium module, registered while the tarmac integration is active. */
export default defineAtriumModule({
  key: 'tarmac',
  routes,
  screens,
  messages: { en: tarmac_en }
})
