import type { RouteRecordRaw } from 'vue-router'

/**
 * Tarmac's pages, added to Atrium's router before its first navigation.
 * Names follow Nuxt's file-based ones, which the screen declarations name.
 */
export const routes: RouteRecordRaw[] = [
  { path: '/tarmac/documents/:document', name: 'tarmac-documents-document', component: () => import('./pages/documents/[document].vue') },
  { path: '/tarmac/documents', name: 'tarmac-documents', component: () => import('./pages/documents/index.vue') },
  { path: '/tarmac/parses/:parse', name: 'tarmac-parses-parse', component: () => import('./pages/parses/[parse].vue') },
  { path: '/tarmac/extractions/:extraction', name: 'tarmac-extractions-extraction', component: () => import('./pages/extractions/[extraction].vue') }
]
