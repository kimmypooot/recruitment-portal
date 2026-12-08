// @vitest-environment jsdom
import { flushPromises, shallowMount } from '@vue/test-utils'
import { expect, test, vi } from 'vitest'
import Applications from '../Pages/Applicant/Applications.vue'

vi.mock('@/services/api', () => ({
  profileApi: { show: () => Promise.resolve({ data: { is_complete: true } }) },
  applicationApi: {
    myApplications: () => Promise.resolve({ data: [
      { id: 1, status: 'submitted', vacancy: { position_title: 'Clerk' } },
      { id: 2, status: 'interviewed', vacancy: { position_title: 'Driver' } },
    ] }),
  },
}))
vi.stubGlobal('localStorage', { getItem: () => 'token', setItem() {} })

test("a dashboard card's status filters the list", async () => {
  window.history.replaceState({}, '', '/applicant/applications?status=for_interview')
  const wrapper = shallowMount(Applications, {
    global: { stubs: { ApplicantLayout: { template: '<div><slot /></div>' } } },
  })
  await flushPromises()

  expect(wrapper.text()).toContain('Driver')
  expect(wrapper.text()).not.toContain('Clerk')
})
