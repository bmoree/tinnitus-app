// Global test setup for Vitest + Vue Test Utils
import { config } from '@vue/test-utils'

// Stub router-link and router-view globally for all component tests
config.global.stubs = {
  'router-link': true,
  'router-view': true,
}
