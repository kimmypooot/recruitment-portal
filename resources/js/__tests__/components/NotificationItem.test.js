// @vitest-environment jsdom
import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import NotificationItem from '@/Components/UI/NotificationItem.vue'

const base = { id: 'a', kind: 'status', read_at: null, created_at: '2026-12-01T08:00:00Z', data: { message: 'Screened' } }

describe('NotificationItem', () => {
    it('is a button that opens when it has a link', async () => {
        const wrapper = mount(NotificationItem, { props: { notification: { ...base, url: '/applicant/applications' } } })
        expect(wrapper.text()).toContain('Status update')
        await wrapper.find('button').trigger('click')
        expect(wrapper.emitted('open')[0][0].id).toBe('a')
    })

    it('is plain text when there is nowhere to go', () => {
        const wrapper = mount(NotificationItem, { props: { notification: { ...base, url: null } } })
        expect(wrapper.find('button').exists()).toBe(false)
    })
})
