import { describe, expect, it } from 'vitest'
import Tarmac, { screens } from '../src/atrium'
import { routes } from '../src/routes'
import { expectIntegrationManifest } from '@refactor-circus/atrium/testing'

/*
 * Tarmac's integration manifest (`src/integration.json`, built to
 * `dist/atrium/integration.json`): valid as Atrium checks it, and every
 * screen it declares is a page the module registers.
 */

const manifest = expectIntegrationManifest('src/integration.json', 'tarmac')

type Navigation = { path?: string }

describe('the Tarmac integration manifest', () => {
  it('declares the tarmac integration, version 1', () => {
    expect(manifest.key).toBe('tarmac')
    expect(manifest.version).toBe(1)
    expect(Tarmac.key).toBe('tarmac')
  })

  it('maps every declared screen to a module page, and no other', () => {
    expect(Object.keys(screens).sort()).toEqual((manifest.screens ?? []).map(screen => screen.key).sort())

    const names = routes.map(route => route.name)

    for (const name of Object.values(screens)) {
      expect(names, name).toContain(name)
    }
  })

  it('serves every declared screen and navigation path from a route', () => {
    const paths = routes.map(route => route.path)

    for (const screen of manifest.screens ?? []) {
      expect(paths, screen.key).toContain(screen.path)
    }

    for (const item of (manifest.navigation ?? []) as Navigation[]) {
      expect(paths).toContain(item.path)
    }
  })
})
