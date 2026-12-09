import { beforeEach, expect, test, vi } from 'vitest'

const toast = Object.assign(vi.fn(), { success: vi.fn(() => 7), error: vi.fn(), warning: vi.fn(), info: vi.fn(), dismiss: vi.fn() })
vi.mock('vue-sonner', () => ({ toast }))

const { useToast } = await import('@/composables/useToast')

beforeEach(() => vi.clearAllMocks())

test('a toast is raised with Sonner and keeps its id', () => {
  expect(useToast().success('Saved')).toBe(7)
  expect(toast.success).toHaveBeenCalledWith('Saved', {})
})

test('a custom duration is passed on, and 0 means until closed', () => {
  useToast().error('Failed', 8000)
  useToast().warning('Careful', 0)
  expect(toast.error).toHaveBeenCalledWith('Failed', { duration: 8000 })
  expect(toast.warning).toHaveBeenCalledWith('Careful', { duration: Infinity })
})

test('a toast can be dismissed by id', () => {
  useToast().removeToast(7)
  expect(toast.dismiss).toHaveBeenCalledWith(7)
})
