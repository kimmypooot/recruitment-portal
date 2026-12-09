import { expect, test } from 'vitest'
import { nextTick, ref } from 'vue'
import { useRatingDrafts } from '../composables/useRatingDrafts'

test('a rating survives switching applicants, and submit moves to the next unrated one', async () => {
  const applications = ref([{ id: 1 }, { id: 2, my_rating: {} }, { id: 3 }])
  const selected = ref(null)
  const form = ref({ competency_scores: {}, remarks: '' })
  const drafts = useRatingDrafts(applications, selected, form, () => null)

  selected.value = 1
  await nextTick()
  form.value.competency_scores.integrity = 4
  selected.value = 3
  await nextTick()
  expect([drafts.isDirty(1), drafts.isDirty(3)]).toEqual([true, false])
  selected.value = 1
  await nextTick()
  expect(form.value.competency_scores).toEqual({ integrity: 4 })

  drafts.advance(1)
  expect(selected.value).toBe(3)
})
