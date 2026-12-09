import axios from 'axios'
import { describe, expect, it, vi } from 'vitest'
import { staffHome } from '../utils/staffHome'

describe('staffHome', () => {
  it('sends the Appointing Authority to their page even as an admin', async () => {
    const get = vi.spyOn(axios, 'get')
    get.mockResolvedValueOnce({ data: { composition: { hrmpsb_role: 'appointing-authority' } } })
    expect(await staffHome('t', 'admin')).toBe('/appointing-authority/dashboard')

    get.mockResolvedValueOnce({ data: { composition: null } })
    expect(await staffHome('t', 'admin')).toBe('/admin/dashboard')

    get.mockRejectedValueOnce(new Error('offline'))
    expect(await staffHome('t', 'hrmpsb')).toBe('/hrmpsb/dashboard')
  })
})
