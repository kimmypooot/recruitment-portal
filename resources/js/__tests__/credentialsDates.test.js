// @vitest-environment jsdom
import { mount } from '@vue/test-utils'
import { expect, test } from 'vitest'
import CredentialsDrawer from '../Pages/Admin/Applications/CredentialsDrawer.vue'

test('credential dates are readable, not raw timestamps', async () => {
  const stamp = (d) => `${d}T00:00:00.000000Z`
  const wrapper = mount(CredentialsDrawer, {
    attachTo: document.body,
    props: { app: { applicant: {} }, profile: { work_experiences: [{ id: 1, date_from: stamp('2017-08-02'), date_to: stamp('2017-12-31') }] } },
  })
  await new Promise((r) => setTimeout(r, 20))

  expect(document.body.textContent).toContain('Aug. 2 - Dec. 31, 2017')
  expect(document.body.textContent).not.toContain('T00:00')
  wrapper.unmount()
})
