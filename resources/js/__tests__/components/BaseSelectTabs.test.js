// @vitest-environment jsdom
import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import BaseSelect from '@/Components/UI/BaseSelect.vue'
import BaseCheckbox from '@/Components/UI/BaseCheckbox.vue'
import BaseTabs from '@/Components/UI/BaseTabs.vue'
import { TabsContent } from 'reka-ui'

describe('BaseSelect', () => {
    const options = [{ value: '', label: 'All Salary Grades' }, { value: 1, label: 'SG-1' }]

    it('shows the label of a numeric value and of an empty "All" option', async () => {
        const wrapper = mount(BaseSelect, { props: { options, modelValue: 1 } })
        expect(wrapper.text()).toContain('SG-1')
        await wrapper.setProps({ modelValue: '' })
        expect(wrapper.text()).toContain('All Salary Grades')
    })

    it('shows the placeholder when nothing is chosen', () => {
        const wrapper = mount(BaseSelect, { props: { options: ['Draft', 'Closed'], placeholder: 'Change status to', modelValue: '' } })
        expect(wrapper.text()).toContain('Change status to')
    })

    it('finds a label inside a group', () => {
        const grouped = [{ label: 'Final', options: [{ value: 'appointed', label: 'Appointed' }] }]
        expect(mount(BaseSelect, { props: { options: grouped, modelValue: 'appointed' } }).text()).toContain('Appointed')
    })
})

describe('BaseTabs', () => {
    const tabs = [{ value: '', label: 'All', count: 5 }, { value: 'draft', label: 'Draft', count: 2 }]

    it('marks the active tab and shows counts', () => {
        const wrapper = mount(BaseTabs, { props: { tabs, modelValue: 'draft' } })
        const triggers = wrapper.findAll('[role="tab"]')
        expect(triggers[1].attributes('data-state')).toBe('active')
        expect(triggers[0].text()).toContain('5')
    })

    it('emits the tab value, and an empty string for "All"', async () => {
        const wrapper = mount(BaseTabs, { props: { tabs, modelValue: 'draft' } })
        await wrapper.findAll('[role="tab"]')[0].trigger('mousedown', { button: 0 })
        expect(wrapper.emitted('update:modelValue')[0]).toEqual([''])
    })
})

describe('BaseSelect with option tags', () => {
    it('reads <option> and <optgroup> tags, including v-for ones', () => {
        const wrapper = mount({
            components: { BaseSelect },
            data: () => ({ value: 'b', items: ['a', 'b'] }),
            template: `<BaseSelect v-model="value"><option value="" disabled>Pick one</option><optgroup label="G"><option v-for="i in items" :key="i" :value="i">Item {{ i }}</option></optgroup></BaseSelect>`,
        })
        expect(wrapper.text()).toContain('Item b')
    })

    it('uses a disabled empty option as the placeholder', () => {
        const wrapper = mount({
            components: { BaseSelect },
            template: `<BaseSelect model-value=""><option value="" disabled>Pick one</option><option value="x">X</option></BaseSelect>`,
        })
        expect(wrapper.text()).toContain('Pick one')
    })

    it('marks an invalid select red from the page-supplied aria-invalid', () => {
        const wrapper = mount(BaseSelect, { props: { options: ['a'], modelValue: 'a' }, attrs: { 'aria-invalid': true } })
        expect(wrapper.find('[role="combobox"]').classes()).toContain('border-red-300')
    })
})

describe('BaseTabs slots', () => {
    it('lets a page draw the tab and shows the matching panel', () => {
        const wrapper = mount({
            components: { BaseTabs, TabsContent },
            template: `<BaseTabs model-value="b" fill :tabs="[{ value: 'a', label: 'A' }, { value: 'b', label: 'B' }]">
                <template #tab="{ tab }"><b class="mark">{{ tab.label }}!</b></template>
                <TabsContent value="a" force-mount>first</TabsContent><TabsContent value="b" force-mount>second</TabsContent>
            </BaseTabs>`,
        })
        expect(wrapper.findAll('.mark').map((m) => m.text())).toEqual(['A!', 'B!'])
        const panels = wrapper.findAll('[role="tabpanel"]')
        expect(panels[0].attributes('data-state')).toBe('inactive')
        expect(panels[1].attributes('data-state')).toBe('active')
    })
})

describe('BaseCheckbox', () => {
    it('toggles through v-model and shows the partly selected state', async () => {
        const wrapper = mount(BaseCheckbox, { props: { modelValue: false } })
        await wrapper.find('button').trigger('click')
        expect(wrapper.emitted('update:modelValue')[0]).toEqual([true])
        await wrapper.setProps({ modelValue: 'indeterminate' })
        expect(wrapper.find('button').attributes('data-state')).toBe('indeterminate')
    })

    it('passes a click handler through, for shift-click ranges', async () => {
        let shift = null
        const wrapper = mount(BaseCheckbox, { props: { modelValue: false }, attrs: { onClick: (e) => { shift = e.shiftKey } } })
        await wrapper.find('button').trigger('click', { shiftKey: true })
        expect(shift).toBe(true)
    })
})
