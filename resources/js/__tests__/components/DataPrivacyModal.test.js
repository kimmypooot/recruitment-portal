// @vitest-environment jsdom
import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import DataPrivacyModal from '@/Components/DataPrivacyModal.vue'

describe('DataPrivacyModal', () => {
    it('opens until accepted and cannot be dismissed with Escape or the backdrop', async () => {
        sessionStorage.clear()
        const wrapper = mount(DataPrivacyModal, { attachTo: document.body })
        await new Promise((r) => setTimeout(r, 20))
        expect(document.body.querySelector('[role="dialog"]')).not.toBeNull()
        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }))
        document.body.querySelector('.dialog-overlay').dispatchEvent(new PointerEvent('pointerdown', { bubbles: true }))
        await new Promise((r) => setTimeout(r, 20))
        expect(document.body.querySelector('[role="dialog"]')).not.toBeNull()
        wrapper.unmount()
    })
})
