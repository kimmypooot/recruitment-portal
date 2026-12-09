// @vitest-environment jsdom
import { mount } from '@vue/test-utils'
import { afterEach, expect, test } from 'vitest'
import { nextTick } from 'vue'
import BaseModal from '../Components/UI/BaseModal.vue'
import ConfirmDialog from '../Components/UI/ConfirmDialog.vue'
import { useConfirm } from '../composables/useConfirm'

let wrapper
afterEach(() => { wrapper.unmount(); document.body.innerHTML = '' })

const settle = async () => { await nextTick(); await new Promise((r) => setTimeout(r, 10)) }
const escape = () => document.activeElement.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }))
const button = (text) => [...document.querySelectorAll('button')].find((b) => b.textContent.trim() === text)

test('confirm resolves true on the action button and false on Escape', async () => {
  wrapper = mount(ConfirmDialog, { attachTo: document.body })
  const { confirm } = useConfirm()

  const yes = confirm('Sync?', { confirmText: 'Sync' })
  await settle()
  button('Sync').click()
  expect(await yes).toBe(true)

  await settle()
  const no = confirm('Sync?')
  await settle()
  escape()
  expect(await no).toBe(false)
})

test('modal asks its parent to close on Escape', async () => {
  wrapper = mount(BaseModal, { props: { show: true, title: 'Add' }, slots: { default: '<button>Save</button>' }, attachTo: document.body })
  await settle()
  expect(document.querySelector('[role="dialog"]')).not.toBeNull()
  escape()
  expect(wrapper.emitted('close')).toHaveLength(1)
})

// The photo cropper attaches to its <img> one tick after the modal opens.
test('modal content exists one tick after it is opened', async () => {
  wrapper = mount({
    components: { BaseModal },
    data: () => ({ show: false }),
    template: '<BaseModal :show="show"><img ref="crop" /></BaseModal>',
  }, { attachTo: document.body })
  await settle()
  wrapper.vm.show = true
  await nextTick()
  expect(wrapper.vm.$refs.crop).toBeTruthy()
})
