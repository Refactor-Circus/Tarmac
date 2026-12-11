/// <reference types="vite/client" />
import type { paths } from '../../client/src/schema'

// Types `useAtriumIntegration('tarmac')` and `mockPackageApi('tarmac', …)`
// by Tarmac's API.
declare module '@refactor-circus/atrium' {
  interface AtriumIntegrationPaths {
    tarmac: paths
  }
}
