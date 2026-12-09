// @vitest-environment jsdom
import { mount } from '@vue/test-utils'
import { expect, test, vi } from 'vitest'
import RowMenu from '../Components/UI/RowMenu.vue'

test('a row menu runs the chosen action', async () => {
  const action = vi.fn()
  const wrapper = mount(RowMenu, { props: { label: 'Actions', items: [{ label: 'Remove', action }] }, attachTo: document.body })

  await wrapper.find('button').trigger('keydown', { key: 'Enter' })
  await new Promise((r) => setTimeout(r, 20))
  document.querySelector('[role="menuitem"]').click()

  expect(action).toHaveBeenCalled()
  wrapper.unmount()
})
