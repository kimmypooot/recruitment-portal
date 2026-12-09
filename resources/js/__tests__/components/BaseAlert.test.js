import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import BaseAlert from '@/Components/UI/BaseAlert.vue'

describe('BaseAlert', () => {
    it('announces danger at once and the rest politely, with its own colours', () => {
        const danger = mount(BaseAlert, { props: { variant: 'danger' }, slots: { default: 'Failed' } })
        expect(danger.attributes('role')).toBe('alert')
        expect(danger.classes()).toContain('bg-red-50')
        const warning = mount(BaseAlert, { props: { variant: 'warning', size: 'sm' }, slots: { default: 'Careful' }, attrs: { class: 'mt-3' } })
        expect(warning.attributes('role')).toBe('status')
        expect(warning.classes()).toEqual(expect.arrayContaining(['bg-amber-50', 'text-xs', 'mt-3']))
    })
})
