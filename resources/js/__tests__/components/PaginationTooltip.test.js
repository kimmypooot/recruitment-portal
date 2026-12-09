// @vitest-environment jsdom
import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import Pagination from '@/Components/UI/Pagination.vue'
import BaseTooltip from '@/Components/UI/BaseTooltip.vue'

describe('Pagination', () => {
    const props = { currentPage: 5, lastPage: 12, total: 120, from: 41, to: 50 }

    it('shows the edges and neighbours of the current page, marks it, and emits a page change', async () => {
        const wrapper = mount(Pagination, { props })
        const labels = wrapper.findAll('button[aria-label^="Page"]').map((b) => b.text())
        expect(labels).toEqual(['1', '4', '5', '6', '12'])
        expect(wrapper.find('[aria-label="Page 5"]').attributes('data-selected')).toBeDefined()
        await wrapper.find('[aria-label="Page 6"]').trigger('click')
        expect(wrapper.emitted('page-change')[0]).toEqual([6])
        await wrapper.find('[aria-label="Next page"]').trigger('click')
        expect(wrapper.emitted('page-change')[1]).toEqual([6])
    })

    it('renders nothing for a single page and disables Previous on the first', () => {
        expect(mount(Pagination, { props: { ...props, lastPage: 1 } }).find('button').exists()).toBe(false)
        const first = mount(Pagination, { props: { ...props, currentPage: 1 } })
        expect(first.find('[aria-label="Previous page"]').attributes('disabled')).toBeDefined()
    })
})

describe('BaseTooltip', () => {
    it('wraps its element when there is text and leaves it alone when there is none', () => {
        const withText = mount(BaseTooltip, { props: { text: 'Why' }, slots: { default: '<button id="b">x</button>' } })
        expect(withText.find('#b').attributes('data-state')).toBe('closed')
        const without = mount(BaseTooltip, { slots: { default: '<button id="b">x</button>' } })
        expect(without.find('#b').attributes('data-state')).toBeUndefined()
    })
})
