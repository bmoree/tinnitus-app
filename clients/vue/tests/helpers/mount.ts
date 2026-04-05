import { mount, VueWrapper } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import type { Component } from 'vue'

export function mountWithPlugins(component: Component, options: Record<string, any> = {}): VueWrapper {
  const pinia = createPinia()
  setActivePinia(pinia)

  return mount(component, {
    global: {
      plugins: [pinia],
      stubs: {
        'router-link': true,
        'router-view': true,
      },
      ...options.global,
    },
    ...options,
  })
}
