import { useTestModule } from '@refactor-circus/atrium/testing'
import Tarmac from '../src/atrium'

// Tarmac's registrations, strings and routes, in every test file's app.
useTestModule(Tarmac)
