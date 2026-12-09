// @vitest-environment jsdom
import { mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'

vi.mock('@inertiajs/vue3', async (original) => ({ ...(await original()), router: { visit: vi.fn() } }))
vi.mock('@/stores/auth', () => ({ useAuthStore: () => ({ user: { role: 'admin' } }) }))

import ConflictBlocked from '@/Components/Hrmpsb/ConflictBlocked.vue'
import { useConflictBlock } from '@/composables/useConflictBlock'

describe('ConflictBlocked', () => {
    it('explains the refusal with the server message and offers a way out', () => {
        useConflictBlock().message.value = 'You have applied for this vacancy, so you cannot take part in evaluating it.'
        const wrapper = mount(ConflictBlocked)
        expect(wrapper.text()).toContain("You can't evaluate this vacancy")
        expect(wrapper.text()).toContain('You have applied for this vacancy')
        expect(wrapper.text()).toContain('Back to Vacancies')
        expect(wrapper.text()).toContain('HRMPSB Dashboard')
        expect(wrapper.text()).toContain('My Applications')
    })
})
