// @vitest-environment jsdom
import { flushPromises, shallowMount } from '@vue/test-utils'
import { createPinia } from 'pinia'
import { expect, test, vi } from 'vitest'
import BeiRating from '../Pages/Hrmpsb/BeiRating.vue'
import CbweRating from '../Pages/Hrmpsb/CbweRating.vue'
import QsEvaluation from '../Pages/Hrmpsb/QsEvaluation.vue'

const data = (url) => {
  if (url.includes('/profile')) return { education: [], experience: [], trainings: [], documents: {}, document_links: {} }
  const app = { id: 7, token: 'ADA6-1', status: 'submitted', display_code: 'ADA6-1', applicant: {}, evaluations: [] }
  return { vacancy: { id: 1 }, applications: [app], competencies: { integrity: { name: 'Integrity' } }, is_secretariat: false }
}
const get = vi.hoisted(() => ({ fn: null }))
vi.mock('axios', () => ({
  default: {
    get: (url) => get.fn(url),
    create: () => ({ get: (url) => get.fn(url), interceptors: { request: { use() {} }, response: { use() {} } } }),
  },
}))
vi.mock('@inertiajs/vue3', () => ({ router: { on: () => () => {} }, Link: { render: () => null }, usePage: () => ({ props: {} }) }))
vi.stubGlobal('localStorage', { getItem: () => null, setItem() {}, removeItem() {} })
get.fn = (url) => Promise.resolve({ data: data(url) })

test.each([['QS', QsEvaluation], ['CBWE', CbweRating], ['BEI', BeiRating]])('%s shows the applicant list', async (_name, Page) => {
  const wrapper = shallowMount(Page, {
    props: { vacancyId: 1 },
    global: { plugins: [createPinia()], stubs: { HrmpsbLayout: { template: '<div><slot /></div>' } } },
  })
  await flushPromises()

  const list = wrapper.findComponent({ name: 'ApplicantList' })
  expect(list.exists()).toBe(true)
  expect(list.props('items')).toHaveLength(1)
  expect(list.props('items')[0].dirty).toBe(false)
})
