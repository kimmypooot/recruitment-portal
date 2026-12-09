// @vitest-environment jsdom
import { flushPromises, shallowMount } from '@vue/test-utils'
import axios from 'axios'
import { createPinia } from 'pinia'
import { expect, test, vi } from 'vitest'
import Applicants from '../Pages/Hrmpsb/Applicants.vue'

vi.mock('axios', () => ({
  default: { get: vi.fn(), create: () => ({ get: vi.fn(), interceptors: { request: { use() {} }, response: { use() {} } } }) },
}))

// Node's built-in localStorage hides jsdom's.
vi.stubGlobal('localStorage', { getItem: () => null, setItem() {}, removeItem() {} })

test('loads the applicants and the board role together', async () => {
  axios.get.mockImplementation((url) => Promise.resolve({
    data: url.includes('my-role')
      ? { user: { id: 1, role: 'hrmpsb' }, composition: { hrmpsb_role: 'secretariat' } }
      : url.includes('applicants') ? { vacancy: { id: 5, position_title: 'Clerk' }, applicants: [] } : {},
  }))

  const wrapper = shallowMount(Applicants, {
    props: { vacancyId: 5 },
    global: { plugins: [createPinia()], stubs: { HrmpsbLayout: { template: '<div><slot /></div>' } } },

  })
  await flushPromises()

  expect(wrapper.text()).not.toContain('Failed to load applicants')
  expect(wrapper.vm.user.is_secretariat).toBe(true)

  expect(wrapper.find('table').exists()).toBe(true)
  await wrapper.findAll('button').find((b) => b.text() === 'Card View').trigger('click')
  expect(wrapper.find('table').exists()).toBe(false)
})
