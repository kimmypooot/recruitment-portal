// @vitest-environment jsdom
import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import BaseRadioGroup from '@/Components/UI/BaseRadioGroup.vue'
import BaseRadioItem from '@/Components/UI/BaseRadioItem.vue'
import BaseTimeField from '@/Components/UI/BaseTimeField.vue'
import BaseDatePicker from '@/Components/UI/BaseDatePicker.vue'

const tick = () => new Promise((r) => setTimeout(r, 30))

describe('BaseRadioGroup', () => {
    it('selects through v-model, also from the label text', async () => {
        const wrapper = mount({
            components: { BaseRadioGroup, BaseRadioItem },
            data: () => ({ v: 'a' }),
            template: `<BaseRadioGroup v-model="v"><label><BaseRadioItem value="a" /> A</label><label id="lb"><BaseRadioItem value="b" /> B</label></BaseRadioGroup>`,
        }, { attachTo: document.body })
        const items = wrapper.findAll('[role="radio"]')
        expect(items.map((i) => i.attributes('aria-checked'))).toEqual(['true', 'false'])
        await wrapper.find('#lb').trigger('click')
        expect(wrapper.vm.v).toBe('b')
        expect(wrapper.findAll('[role="radio"]').map((i) => i.attributes('data-state'))).toEqual(['unchecked', 'checked'])
        wrapper.unmount()
    })
})

describe('BaseTimeField', () => {
    it('shows an HH:mm value as 12-hour parts', () => {
        const wrapper = mount(BaseTimeField, { props: { modelValue: '14:30' } })
        const text = wrapper.text().replace(/\s+/g, ' ')
        expect(text).toContain('2')
        expect(text).toContain('30')
        expect(text).toMatch(/PM/i)
    })
})

describe('BaseDatePicker with time', () => {
    it('shows date and time, and keeps the time when another day is picked', async () => {
        const wrapper = mount(BaseDatePicker, { props: { modelValue: '2026-12-09T14:30', time: true }, attachTo: document.body })
        expect(wrapper.find('button').text()).toContain('Dec 9, 2026, 2:30 PM')
        await wrapper.find('button').trigger('click')
        await tick()
        const day = [...document.body.querySelectorAll('[data-reka-calendar-cell-trigger]')]
            .find((el) => el.textContent.trim() === '15' && !el.hasAttribute('data-outside-view'))
        day.click()
        await tick()
        expect(wrapper.emitted('update:modelValue')[0]).toEqual(['2026-12-15T14:30'])
        wrapper.unmount()
    })
})
