// @vitest-environment jsdom
import { mount } from '@vue/test-utils'
import { expect, test, vi } from 'vitest'
import { nextTick } from 'vue'
import BaseSheet from '../Components/UI/BaseSheet.vue'
import CredentialsDrawer from '../Pages/Admin/Applications/CredentialsDrawer.vue'
import VacancyDetailModal from '../Components/Vacancy/VacancyDetailModal.vue'

vi.mock('axios', () => ({ default: { get: vi.fn(() => Promise.resolve({ data: {} })) } }))

const settle = async () => { await nextTick(); await new Promise((r) => setTimeout(r, 20)) }
const escape = () => document.activeElement.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }))

test.each([
  [BaseSheet, { show: true, title: 'x' }],
  [CredentialsDrawer, { app: { applicant: {} } }],
  [VacancyDetailModal, { vacancy: { id: 1, position_title: 'Clerk' } }],
])('overlay opens as a dialog and closes on Escape', async (component, props) => {
  const wrapper = mount(component, { props, attachTo: document.body })
  await settle()
  expect(document.querySelector('[role="dialog"]')).not.toBeNull()
  escape()
  expect(wrapper.emitted('close')).toBeTruthy()
  wrapper.unmount()
  document.body.innerHTML = ''
})
