// @vitest-environment jsdom
import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import BaseMenu from '@/Components/UI/BaseMenu.vue'
import BaseMenuItem from '@/Components/UI/BaseMenuItem.vue'

describe('BaseMenu', () => {
    it('opens from the trigger with the keyboard and lists its items', async () => {
        const wrapper = mount({
            components: { BaseMenu, BaseMenuItem },
            template: `<BaseMenu><template #trigger="{ open }"><button id="t">{{ open ? 'open' : 'closed' }}</button></template>
              <BaseMenuItem>Sign out</BaseMenuItem></BaseMenu>`,
        }, { attachTo: document.body })
        const trigger = wrapper.find('#t')
        expect(trigger.text()).toBe('closed')
        expect(trigger.attributes('aria-haspopup')).toBe('menu')
        await trigger.trigger('keydown', { key: 'Enter' })
        await new Promise((r) => setTimeout(r, 20))
        expect(trigger.text()).toBe('open')
        expect(document.body.querySelector('[role="menuitem"]').textContent).toContain('Sign out')
        wrapper.unmount()
    })
})
