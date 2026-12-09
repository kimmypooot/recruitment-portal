// @vitest-environment jsdom
import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import BaseDatePicker from '@/Components/UI/BaseDatePicker.vue'

const tick = () => new Promise((r) => setTimeout(r, 30))

describe('BaseDatePicker', () => {
    it('shows the date, opens a calendar and emits YYYY-MM-DD when a day is picked', async () => {
        const wrapper = mount(BaseDatePicker, { props: { modelValue: '2026-12-09', label: 'Deadline' }, attachTo: document.body })
        expect(wrapper.find('button').text()).toContain('Dec 9, 2026')
        await wrapper.find('button').trigger('click')
        await tick()
        const day = [...document.body.querySelectorAll('[role="gridcell"] [data-reka-calendar-cell-trigger]')]
            .find((el) => el.textContent.trim() === '15' && !el.hasAttribute('data-outside-view'))
        expect(day).toBeTruthy()
        day.click()
        await tick()
        expect(wrapper.emitted('update:modelValue')[0]).toEqual(['2026-12-15'])
        wrapper.unmount()
    })

    it('disables days outside min and max, and clears to an empty string', async () => {
        const wrapper = mount(BaseDatePicker, {
            props: { modelValue: '2026-12-09', min: '2026-12-05', max: '2026-12-20', clearable: true },
            attachTo: document.body,
        })
        await wrapper.find('button').trigger('click')
        await tick()
        const cell = (n) => [...document.body.querySelectorAll('[data-reka-calendar-cell-trigger]')]
            .find((el) => el.textContent.trim() === String(n) && !el.hasAttribute('data-outside-view'))
        expect(cell(3).hasAttribute('data-disabled')).toBe(true)
        expect(cell(25).hasAttribute('data-disabled')).toBe(true)
        expect(cell(10).hasAttribute('data-disabled')).toBe(false)
        await wrapper.find('button[aria-label="Clear date"]').trigger('click')
        expect(wrapper.emitted('update:modelValue')[0]).toEqual([''])
        wrapper.unmount()
    })
})
