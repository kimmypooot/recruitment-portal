// @vitest-environment jsdom
import { flushPromises, mount } from '@vue/test-utils'
import { expect, test, vi } from 'vitest'
import ReviewWorkspace from '../Components/Hrmpsb/PreAssessment/ReviewWorkspace.vue'

const row = (id, name) => ({
  id, applicant_no: `NO-${id}`, qs_evaluations: [], pre_assessment: null,
  applicant: { full_name: name, education: [], experience: [], trainings: [], document_urls: {} },
})
const mountWith = (save) => mount(ReviewWorkspace, {
  props: {
    rows: [row(1, 'Ana'), row(2, 'Ben')], drafts: {}, isMember: true, save,
    memberDrafts: { 1: { dirty: true }, 2: { dirty: false } },
  },
})
const click = async (wrapper) => {
  await wrapper.findAll('button').find((b) => b.text() === 'Save & next').trigger('click')
  await flushPromises()
}

test('Save & next moves on only when the save worked', async () => {
  const failing = mountWith(vi.fn().mockResolvedValue(false))
  await click(failing)
  expect(failing.find('h2').text()).toBe('Ana')

  const working = mountWith(vi.fn().mockResolvedValue(true))
  await click(working)
  expect(working.find('h2').text()).toBe('Ben')
})
