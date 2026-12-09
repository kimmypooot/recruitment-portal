import { flushPromises } from '@vue/test-utils'
import axios from 'axios'
import { beforeEach, expect, test, vi } from 'vitest'
import { useDocumentViewer } from '../composables/useDocumentViewer'

vi.mock('axios', () => ({ default: { get: vi.fn() } }))
vi.stubGlobal('localStorage', { getItem: () => 'token' })

const { state, open, close } = useDocumentViewer()
const reply = (type) => axios.get.mockResolvedValue({ data: 'x', headers: { 'content-type': type } })

beforeEach(() => {
  URL.createObjectURL = vi.fn(() => 'blob:doc')
  URL.revokeObjectURL = vi.fn()
  close()
})

test('shows a PDF and releases it on close', async () => {
  reply('application/pdf')
  await open('/api/doc', 'PDS')
  expect([state.show, state.src, state.error]).toEqual([true, 'blob:doc', ''])
  close()
  expect(URL.revokeObjectURL).toHaveBeenCalledWith('blob:doc')
})

test('never renders a file that could run script', async () => {
  reply('text/html')
  await open('/api/doc')
  await flushPromises()
  expect(state.src).toBe('')
  expect(state.error).not.toBe('')
})
